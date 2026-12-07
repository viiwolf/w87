<?php
/**
 * W87 Forj package manifest.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

defined( 'ABSPATH' ) || exit;

/**
 * Describes a Forj package: what it holds, what it needs, and a SHA-256 for
 * every file. Pure functions only, so the whole class is unit tested.
 *
 * A package carries configuration and references, never software: plugins and
 * themes are listed as requirements and arrive through the normal update path.
 */
final class Manifest {

	const FORMAT  = 'w87-forj';
	const VERSION = 1;
	const FILE    = 'manifest.json';

	/**
	 * Sections a package can hold, in the order they are applied.
	 */
	const SECTIONS = array( 'profile', 'brand', 'tema', 'pages', 'media' );

	/**
	 * Every path a package may contain besides the manifest. Images only in
	 * media/, JSON everywhere else; no SVG (it can carry script), no code.
	 */
	const PATH = '#^(?:(?:profile|brand|tema)\.json|pages/[a-z0-9][a-z0-9-]{0,99}\.json|media/[a-z0-9][a-z0-9._-]{0,150}\.(?:jpe?g|png|webp|gif|avif))$#';

	/**
	 * Requirement keys a package may name: W87 Core, W87 Tema, and plugins by
	 * folder slug.
	 */
	const REQUIREMENT = '#^(?:w87-core|w87-tema|plugin:[a-z0-9][a-z0-9-]{0,99})$#';

	/**
	 * Whether a path may appear in a package.
	 *
	 * @param string $path Path inside the zip.
	 * @return bool
	 */
	public static function allowed_path( $path ) {
		$path = (string) $path;
		if ( '' === $path || false !== strpos( $path, '..' ) || false !== strpos( $path, '\\' ) || '/' === $path[0] ) {
			return false;
		}
		return 1 === preg_match( self::PATH, $path );
	}

	/**
	 * Whether a path is an image file.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	public static function is_media( $path ) {
		return 0 === strpos( (string) $path, 'media/' );
	}

	/**
	 * A package ID from its name: lowercase letters, digits and dashes.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function slug( $name ) {
		$slug = strtolower( (string) preg_replace( '/[^A-Za-z0-9]+/', '-', (string) $name ) );
		$slug = trim( substr( $slug, 0, 60 ), '-' );
		return '' !== $slug ? $slug : 'package';
	}

	/**
	 * Build a manifest. Pure.
	 *
	 * @param array                $meta     name, source, w87_core, built.
	 * @param array<string,string> $files    path => bytes.
	 * @param array<string,string> $requires key => minimum version.
	 * @return array<string,mixed>
	 */
	public static function build( array $meta, array $files, array $requires ) {
		ksort( $files );
		$list     = array();
		$sections = array();
		foreach ( $files as $path => $bytes ) {
			$list[]  = array(
				'path'   => (string) $path,
				'sha256' => hash( 'sha256', (string) $bytes ),
				'bytes'  => strlen( (string) $bytes ),
			);
			$section = self::section_of( (string) $path );
			if ( '' !== $section ) {
				$sections[ $section ] = true;
			}
		}
		$need = array();
		foreach ( $requires as $key => $min ) {
			if ( preg_match( self::REQUIREMENT, (string) $key ) && self::is_version( (string) $min ) ) {
				$need[ (string) $key ] = (string) $min;
			}
		}
		ksort( $need );
		$name = isset( $meta['name'] ) ? self::text( $meta['name'], 80 ) : '';
		return array(
			'format'   => self::FORMAT,
			'version'  => self::VERSION,
			'id'       => self::slug( '' !== $name ? $name : 'package' ),
			'name'     => '' !== $name ? $name : 'Forj package',
			'source'   => isset( $meta['source'] ) ? self::text( $meta['source'], 200 ) : '',
			'w87_core' => isset( $meta['w87_core'] ) ? self::text( $meta['w87_core'], 20 ) : '',
			'built'    => isset( $meta['built'] ) ? self::text( $meta['built'], 40 ) : '',
			'sections' => array_values( array_intersect( self::SECTIONS, array_keys( $sections ) ) ),
			'requires' => $need,
			'files'    => $list,
		);
	}

	/**
	 * Check a manifest read from a package. Pure.
	 *
	 * @param mixed $m Decoded manifest.
	 * @return string[] Problems; empty when it is valid.
	 */
	public static function validate( $m ) {
		if ( ! is_array( $m ) ) {
			return array( 'The package has no readable manifest.' );
		}
		if ( ! isset( $m['format'] ) || self::FORMAT !== $m['format'] ) {
			return array( 'This file is not a W87 Forj package.' );
		}
		$version = isset( $m['version'] ) ? (int) $m['version'] : 0;
		if ( $version < 1 ) {
			return array( 'The package has no format version.' );
		}
		if ( $version > self::VERSION ) {
			return array( sprintf( 'The package uses Forj format %d, which needs a newer W87 Core. This site reads format %d.', $version, self::VERSION ) );
		}
		$errors = array();
		if ( empty( $m['files'] ) || ! is_array( $m['files'] ) ) {
			$errors[] = 'The package lists no files.';
		} else {
			$seen = array();
			foreach ( $m['files'] as $f ) {
				$path = is_array( $f ) && isset( $f['path'] ) ? (string) $f['path'] : '';
				if ( ! self::allowed_path( $path ) ) {
					$errors[] = sprintf( 'The package lists a file Forj does not accept: "%s".', self::text( $path, 120 ) );
					continue;
				}
				if ( isset( $seen[ $path ] ) ) {
					$errors[] = sprintf( 'The package lists "%s" twice.', $path );
				}
				$seen[ $path ] = true;
				if ( ! isset( $f['sha256'] ) || ! preg_match( '/^[a-f0-9]{64}$/', (string) $f['sha256'] ) ) {
					$errors[] = sprintf( 'The package has no valid checksum for "%s".', $path );
				}
			}
		}
		if ( isset( $m['requires'] ) && ! is_array( $m['requires'] ) ) {
			$errors[] = 'The package requirements are not readable.';
		}
		return $errors;
	}

	/**
	 * Compare requirements with what the site has. Pure.
	 *
	 * @param array<string,string> $requires  key => minimum version.
	 * @param array<string,string> $installed key => installed version ('' when missing).
	 * @return array<int,array{key:string,need:string,have:string,ok:bool}>
	 */
	public static function check_requirements( array $requires, array $installed ) {
		$out = array();
		foreach ( $requires as $key => $min ) {
			$key   = (string) $key;
			$have  = isset( $installed[ $key ] ) ? (string) $installed[ $key ] : '';
			$out[] = array(
				'key'  => $key,
				'need' => (string) $min,
				'have' => $have,
				'ok'   => '' !== $have && version_compare( $have, (string) $min, '>=' ),
			);
		}
		return $out;
	}

	/**
	 * The section a path belongs to.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function section_of( $path ) {
		if ( 0 === strpos( $path, 'pages/' ) ) {
			return 'pages';
		}
		if ( 0 === strpos( $path, 'media/' ) ) {
			return 'media';
		}
		$name = preg_replace( '/\.json$/', '', $path );
		return in_array( $name, self::SECTIONS, true ) ? (string) $name : '';
	}

	/**
	 * A version like 1.0.0 (pre-release suffix allowed).
	 *
	 * @param string $v Version.
	 * @return bool
	 */
	public static function is_version( $v ) {
		return 1 === preg_match( '/^\d+(?:\.\d+){0,3}(?:-[a-z0-9.]+)?$/i', (string) $v );
	}

	/**
	 * Plain one-line text, cut to a length.
	 *
	 * @param mixed $v   Value.
	 * @param int   $max Max length.
	 * @return string
	 */
	public static function text( $v, $max ) {
		$v = trim( (string) preg_replace( '/[\x00-\x1F\x7F<>]+/', ' ', is_scalar( $v ) ? (string) $v : '' ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}
}
