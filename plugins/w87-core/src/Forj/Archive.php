<?php
/**
 * W87 Forj package files: write and safely read .forj archives.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

defined( 'ABSPATH' ) || exit;

/**
 * A .forj file is a zip with manifest.json plus the files it lists.
 *
 * Reading never extracts anything to disk: entries are read into memory, every
 * name is checked against Manifest::PATH, sizes are capped before reading,
 * every file must be listed with a matching SHA-256, and images must really be
 * images of the type their name says. Nothing from a package is ever executed.
 */
final class Archive {

	const EXT        = 'forj';
	const MAX_FILES  = 400;
	const MAX_TOTAL  = 104857600; // 100 MB unpacked.
	const MAX_JSON   = 2097152;   // 2 MB per JSON file.
	const MAX_IMAGE  = 20971520;  // 20 MB per image.
	const MAX_RATIO  = 200;       // Unpacked to packed, against zip bombs.
	const IMAGE_MIME = array(
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'webp' => 'image/webp',
		'gif'  => 'image/gif',
		'avif' => 'image/avif',
	);

	/**
	 * Write a package to a file.
	 *
	 * @param string               $target Zip path to create.
	 * @param array                $meta   Manifest meta (name, source, w87_core, built).
	 * @param array<string,string> $files  path => bytes.
	 * @param array<string,string> $requires Requirements.
	 * @return array{ok:bool,manifest:array,error:string}
	 */
	public static function write( $target, array $meta, array $files, array $requires ) {
		foreach ( array_keys( $files ) as $path ) {
			if ( ! Manifest::allowed_path( (string) $path ) ) {
				return self::fail( sprintf( 'Forj cannot pack "%s".', Manifest::text( $path, 120 ) ) );
			}
		}
		if ( ! $files ) {
			return self::fail( 'Choose at least one thing to put in the package.' );
		}
		if ( ! class_exists( '\ZipArchive' ) ) {
			return self::fail( 'This server has no zip support (PHP zip extension), so Forj cannot build packages here.' );
		}
		$manifest = Manifest::build( $meta, $files, $requires );
		$zip      = new \ZipArchive();
		if ( true !== $zip->open( $target, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			return self::fail( 'Forj could not create the package file.' );
		}
		$zip->addFromString( Manifest::FILE, (string) wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		ksort( $files );
		foreach ( $files as $path => $bytes ) {
			$zip->addFromString( (string) $path, (string) $bytes );
			if ( Manifest::is_media( (string) $path ) ) {
				$zip->setCompressionName( (string) $path, \ZipArchive::CM_STORE ); // Already compressed.
			}
		}
		if ( ! $zip->close() ) {
			return self::fail( 'Forj could not finish writing the package file.' );
		}
		return array(
			'ok'       => true,
			'manifest' => $manifest,
			'error'    => '',
		);
	}

	/**
	 * Read and verify a package.
	 *
	 * @param string $source Zip path (an upload's temporary file).
	 * @return array{ok:bool,manifest:array,files:array<string,string>,errors:string[]}
	 */
	public static function read( $source ) {
		$bad = static function ( array $errors ) {
			return array(
				'ok'       => false,
				'manifest' => array(),
				'files'    => array(),
				'errors'   => $errors,
			);
		};
		if ( ! class_exists( '\ZipArchive' ) ) {
			return $bad( array( 'This server has no zip support (PHP zip extension), so Forj cannot read packages here.' ) );
		}
		$zip = new \ZipArchive();
		if ( ! is_file( $source ) || true !== $zip->open( $source, \ZipArchive::RDONLY ) ) {
			return $bad( array( 'The file is not a readable Forj package.' ) );
		}
		$count = $zip->numFiles; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive property.
		if ( $count < 2 || $count > self::MAX_FILES + 1 ) {
			$zip->close();
			return $bad( array( sprintf( 'A Forj package holds 1 to %d files; this one has %d.', self::MAX_FILES, max( 0, $count - 1 ) ) ) );
		}

		// Look at every entry's name and size before reading any of them.
		$entries = array();
		$total   = 0;
		$errors  = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$stat = $zip->statIndex( $i );
			if ( ! is_array( $stat ) ) {
				$errors[] = 'The package has an unreadable entry.';
				continue;
			}
			$name = (string) $stat['name'];
			if ( '/' === substr( $name, -1 ) ) {
				continue; // A folder entry carries no data.
			}
			if ( Manifest::FILE !== $name && ! Manifest::allowed_path( $name ) ) {
				$errors[] = sprintf( 'The package contains a file Forj does not accept: "%s".', Manifest::text( $name, 120 ) );
				continue;
			}
			if ( isset( $entries[ $name ] ) ) {
				$errors[] = sprintf( 'The package contains "%s" twice.', $name );
				continue;
			}
			$size  = (int) $stat['size'];
			$limit = Manifest::is_media( $name ) ? self::MAX_IMAGE : self::MAX_JSON;
			if ( $size > $limit ) {
				$errors[] = sprintf( '"%s" is larger than Forj allows.', $name );
				continue;
			}
			$packed = max( 1, (int) $stat['comp_size'] );
			if ( $size > 1048576 && $size / $packed > self::MAX_RATIO ) {
				$errors[] = sprintf( '"%s" unpacks to an unusual size, so it was not read.', $name );
				continue;
			}
			$total           += $size;
			$entries[ $name ] = $i;
		}
		if ( $total > self::MAX_TOTAL ) {
			$errors[] = 'The package unpacks to more than 100 MB.';
		}
		if ( ! isset( $entries[ Manifest::FILE ] ) ) {
			$errors[] = 'The package has no manifest.';
		}
		if ( $errors ) {
			$zip->close();
			return $bad( $errors );
		}

		$manifest = json_decode( (string) $zip->getFromIndex( $entries[ Manifest::FILE ] ), true );
		$errors   = Manifest::validate( $manifest );
		if ( $errors ) {
			$zip->close();
			return $bad( $errors );
		}
		$listed = array();
		foreach ( $manifest['files'] as $f ) {
			$listed[ (string) $f['path'] ] = (string) $f['sha256'];
		}
		foreach ( array_keys( $entries ) as $name ) {
			if ( Manifest::FILE !== $name && ! isset( $listed[ $name ] ) ) {
				$errors[] = sprintf( '"%s" is in the package but not in its manifest.', $name );
			}
		}
		$files = array();
		foreach ( $listed as $path => $sha ) {
			if ( ! isset( $entries[ $path ] ) ) {
				$errors[] = sprintf( '"%s" is listed in the manifest but missing.', $path );
				continue;
			}
			$bytes = (string) $zip->getFromIndex( $entries[ $path ] );
			if ( ! hash_equals( $sha, hash( 'sha256', $bytes ) ) ) {
				$errors[] = sprintf( '"%s" does not match its checksum. The package may be damaged or changed.', $path );
				continue;
			}
			$problem = Manifest::is_media( $path ) ? self::image_problem( $path, $bytes ) : self::json_problem( $path, $bytes );
			if ( '' !== $problem ) {
				$errors[] = $problem;
				continue;
			}
			$files[ $path ] = $bytes;
		}
		$zip->close();
		if ( $errors ) {
			return $bad( $errors );
		}
		return array(
			'ok'       => true,
			'manifest' => $manifest,
			'files'    => $files,
			'errors'   => array(),
		);
	}

	/**
	 * Whether bytes are an image of the type the file name says. Pure.
	 *
	 * @param string $path  Path.
	 * @param string $bytes Bytes.
	 * @return string Problem, or ''.
	 */
	public static function image_problem( $path, $bytes ) {
		$ext  = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		$want = isset( self::IMAGE_MIME[ $ext ] ) ? self::IMAGE_MIME[ $ext ] : '';
		$have = self::sniff( $bytes );
		if ( '' === $want || $have !== $want ) {
			return sprintf( '"%s" is not the image its name says.', $path );
		}
		return '';
	}

	/**
	 * Image type from the first bytes. Pure.
	 *
	 * @param string $b Bytes.
	 * @return string MIME type or ''.
	 */
	public static function sniff( $b ) {
		if ( 0 === strncmp( $b, "\xFF\xD8\xFF", 3 ) ) {
			return 'image/jpeg';
		}
		if ( 0 === strncmp( $b, "\x89PNG\r\n\x1A\n", 8 ) ) {
			return 'image/png';
		}
		if ( 0 === strncmp( $b, 'GIF87a', 6 ) || 0 === strncmp( $b, 'GIF89a', 6 ) ) {
			return 'image/gif';
		}
		if ( 0 === strncmp( $b, 'RIFF', 4 ) && 'WEBP' === substr( $b, 8, 4 ) ) {
			return 'image/webp';
		}
		if ( 'ftyp' === substr( $b, 4, 4 ) && in_array( substr( $b, 8, 4 ), array( 'avif', 'avis' ), true ) ) {
			return 'image/avif';
		}
		return '';
	}

	/**
	 * Whether a JSON file decodes to an object or list. Pure.
	 *
	 * @param string $path  Path.
	 * @param string $bytes Bytes.
	 * @return string Problem, or ''.
	 */
	public static function json_problem( $path, $bytes ) {
		return is_array( json_decode( $bytes, true ) ) ? '' : sprintf( '"%s" is not valid JSON.', $path );
	}

	/**
	 * A failed write.
	 *
	 * @param string $error Error.
	 * @return array{ok:bool,manifest:array,error:string}
	 */
	private static function fail( $error ) {
		return array(
			'ok'       => false,
			'manifest' => array(),
			'error'    => $error,
		);
	}
}
