<?php
/**
 * W87 Forj: packages other sites sent here.
 *
 * A sent package is read and verified like an upload, then kept in Forj's
 * protected folder until someone reviews it. Receiving never changes the
 * site: deploying is the same Release review and approval as an upload.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

defined( 'ABSPATH' ) || exit;

/**
 * The inbox.
 */
final class Inbox {

	const OPTION = 'w87_forj_inbox';
	const KEEP   = 10;

	/**
	 * Packages waiting or reviewed, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? array_values( array_filter( $list, 'is_array' ) ) : array();
	}

	/**
	 * One package by ID.
	 *
	 * @param string $id ID.
	 * @return array<string,mixed>|null
	 */
	public static function get( $id ) {
		foreach ( self::all() as $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				return $p;
			}
		}
		return null;
	}

	/**
	 * Path of a kept package, when its file is still there.
	 *
	 * @param array $p Inbox entry.
	 * @return string
	 */
	public static function path( array $p ) {
		return Packages::path( $p );
	}

	/**
	 * Packages not yet deployed or deleted.
	 *
	 * @return int
	 */
	public static function waiting() {
		return count(
			array_filter(
				self::all(),
				static function ( $p ) {
					return empty( $p['deployed'] );
				}
			)
		);
	}

	/**
	 * Inbox entry for a verified package. Pure.
	 *
	 * @param array  $read   Archive::read() result (ok).
	 * @param string $sha256 Checksum of the file.
	 * @param int    $bytes  Size.
	 * @param string $from   Sending site's address.
	 * @param int    $now    Time.
	 * @return array<string,mixed>
	 */
	public static function entry( array $read, $sha256, $bytes, $from, $now ) {
		$m     = $read['manifest'];
		$paths = array_keys( $read['files'] );
		return array(
			'id'       => 'in-' . substr( (string) $sha256, 0, 16 ),
			'name'     => (string) $m['name'],
			'source'   => (string) $m['source'],
			'from'     => esc_url_raw( (string) $from ),
			'built'    => (string) $m['built'],
			'sha256'   => (string) $sha256,
			'bytes'    => (int) $bytes,
			'received' => (int) $now,
			'sections' => (array) $m['sections'],
			'pages'    => count(
				array_filter(
					$paths,
					static function ( $p ) {
						return 0 === strpos( $p, 'pages/' );
					}
				)
			),
			'images'   => count( array_filter( $paths, array( Manifest::class, 'is_media' ) ) ),
			'deployed' => 0,
		);
	}

	/**
	 * Keep a package another site sent. The same package twice is kept once;
	 * the entry then carries 'existing' => true.
	 *
	 * @param string $body Package bytes.
	 * @param string $from Sending site's address, as it says.
	 * @return array|\WP_Error The entry.
	 */
	public static function receive( $body, $from ) {
		$body = (string) $body;
		if ( '' === $body || strlen( $body ) > Archive::MAX_TOTAL ) {
			return new \WP_Error( 'w87_forj_size', __( 'The package is empty or larger than 100 MB.', 'w87-core' ), array( 'status' => 413 ) );
		}
		$sha = hash( 'sha256', $body );
		foreach ( self::all() as $p ) {
			if ( isset( $p['sha256'] ) && hash_equals( (string) $p['sha256'], $sha ) && '' !== self::path( $p ) ) {
				$p['existing'] = true;
				return $p;
			}
		}
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = wp_tempnam( 'w87-forj' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temporary file, read and deleted below.
		if ( ! $tmp || false === file_put_contents( $tmp, $body ) ) {
			return new \WP_Error( 'w87_forj_dir', __( 'The destination could not write the package.', 'w87-core' ), array( 'status' => 500 ) );
		}
		$read = Archive::read( $tmp );
		if ( ! $read['ok'] ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'w87_forj_read', implode( ' ', array_slice( $read['errors'], 0, 3 ) ), array( 'status' => 400 ) );
		}
		$kept = Packages::incoming( $tmp, 'inbox' );
		wp_delete_file( $tmp );
		if ( '' === $kept ) {
			return new \WP_Error( 'w87_forj_dir', __( 'The destination could not keep the package.', 'w87-core' ), array( 'status' => 500 ) );
		}
		$entry         = self::entry( $read, $sha, strlen( $body ), $from, time() );
		$entry['file'] = basename( $kept );
		$list          = self::all();
		array_unshift( $list, $entry );
		foreach ( array_slice( $list, self::KEEP ) as $old ) {
			$path = self::path( $old );
			if ( '' !== $path ) {
				wp_delete_file( $path );
			}
		}
		update_option( self::OPTION, array_slice( $list, 0, self::KEEP ), false );
		return $entry;
	}

	/**
	 * Note that a kept package was deployed.
	 *
	 * @param string $id ID.
	 * @return void
	 */
	public static function mark_deployed( $id ) {
		$list = self::all();
		foreach ( $list as $i => $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				$list[ $i ]['deployed'] = time();
			}
		}
		update_option( self::OPTION, $list, false );
	}

	/**
	 * Delete a kept package and its file.
	 *
	 * @param string $id ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		$keep = array();
		$done = false;
		foreach ( self::all() as $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				$path = self::path( $p );
				if ( '' !== $path ) {
					wp_delete_file( $path );
				}
				$done = true;
				continue;
			}
			$keep[] = $p;
		}
		update_option( self::OPTION, $keep, false );
		return $done;
	}
}
