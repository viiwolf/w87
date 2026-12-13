<?php
/**
 * Where Forj keeps things: packages and backups on disk (a private folder
 * with an unguessable name), settings, release plans and connected sites.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Store.
 */
final class W87_Forj_Store {

	const SETTINGS = 'w87_forj_settings';
	const PLANS    = 'w87_forj_plans';
	const SITES    = 'w87_forj_sites';
	const KEY      = 'w87_forj_key';
	const DIRKEY   = 'w87_forj_dir';

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::SETTINGS, array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array(
				'retention' => 30,
				'keep'      => 10,
				'incoming'  => 1,
			)
		);
	}

	/**
	 * Save settings.
	 *
	 * @param array $in Input.
	 * @return void
	 */
	public static function save_settings( array $in ) {
		update_option(
			self::SETTINGS,
			array(
				'retention' => max( 1, min( 365, (int) ( isset( $in['retention'] ) ? $in['retention'] : 30 ) ) ),
				'keep'      => max( 1, min( 100, (int) ( isset( $in['keep'] ) ? $in['keep'] : 10 ) ) ),
				'incoming'  => empty( $in['incoming'] ) ? 0 : 1,
			),
			false
		);
	}

	/* Storage ------------------------------------------------------------ */

	/**
	 * The private storage folder (created on first use, with deny rules).
	 *
	 * @return string Absolute path, no trailing slash.
	 */
	public static function dir() {
		$key = get_option( self::DIRKEY );
		if ( ! $key ) {
			$key = strtolower( wp_generate_password( 16, false ) );
			update_option( self::DIRKEY, $key, false );
		}
		$up  = wp_upload_dir( null, false );
		$dir = untrailingslashit( $up['basedir'] ) . '/w87-forj-' . $key;
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/web.config', '<configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $dir;
	}

	/**
	 * The storage folder's name (left out of packages).
	 *
	 * @return string
	 */
	public static function dir_name() {
		return basename( self::dir() );
	}

	/**
	 * Folder of one package.
	 *
	 * @param string $id Package ID.
	 * @return string
	 */
	public static function path( $id ) {
		return self::dir() . '/' . self::clean_id( $id );
	}

	/**
	 * Package IDs are date-random strings. Pure.
	 *
	 * @param string $id ID.
	 * @return string
	 */
	public static function clean_id( $id ) {
		return preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $id ) );
	}

	/**
	 * A new package ID. Pure apart from randomness.
	 *
	 * @return string
	 */
	public static function new_id() {
		return gmdate( 'Ymd-His' ) . '-' . strtolower( wp_generate_password( 6, false ) );
	}

	/**
	 * Read a manifest.
	 *
	 * @param string $id Package.
	 * @return array|null
	 */
	public static function manifest( $id ) {
		$f = self::path( $id ) . '/manifest.json';
		if ( '' === self::clean_id( $id ) || ! is_readable( $f ) ) {
			return null;
		}
		$m = json_decode( (string) file_get_contents( $f ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return is_array( $m ) ? $m : null;
	}

	/**
	 * Write a manifest.
	 *
	 * @param array $m Manifest.
	 * @return void
	 */
	public static function write_manifest( array $m ) {
		file_put_contents( self::path( $m['id'] ) . '/manifest.json', wp_json_encode( $m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * All packages and backups, newest first.
	 *
	 * @param string $kind package|backup|'' for both.
	 * @return array[]
	 */
	public static function packages( $kind = '' ) {
		$out = array();
		foreach ( (array) glob( self::dir() . '/*/manifest.json' ) as $f ) {
			$m = self::manifest( basename( dirname( $f ) ) );
			if ( $m && ( '' === $kind || $m['kind'] === $kind ) ) {
				$out[] = $m;
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $b['created'], $a['created'] );
			}
		);
		return $out;
	}

	/**
	 * Delete a package folder.
	 *
	 * @param string $id Package.
	 * @return bool
	 */
	public static function delete( $id ) {
		$id  = self::clean_id( $id );
		$dir = self::path( $id );
		if ( '' === $id || ! is_dir( $dir ) ) {
			return false;
		}
		foreach ( (array) glob( $dir . '/*' ) as $f ) {
			wp_delete_file( $f );
		}
		return @rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}

	/**
	 * Remove backups past the retention days, keeping the newest "keep".
	 *
	 * @return int Removed.
	 */
	public static function prune() {
		$s     = self::settings();
		$limit = gmdate( 'Y-m-d H:i:s', time() - (int) $s['retention'] * DAY_IN_SECONDS );
		$n     = 0;
		foreach ( array_slice( self::packages( 'backup' ), (int) $s['keep'] ) as $m ) {
			if ( $m['created'] < $limit && self::delete( $m['id'] ) ) {
				++$n;
			}
		}
		return $n;
	}

	/**
	 * Total bytes of a package's files.
	 *
	 * @param array $m Manifest.
	 * @return int
	 */
	public static function size( array $m ) {
		$n = 0;
		foreach ( array( 'database.sql', 'files.zip' ) as $f ) {
			$p  = self::path( $m['id'] ) . '/' . $f;
			$n += file_exists( $p ) ? (int) filesize( $p ) : 0;
		}
		return $n;
	}

	/* Plans -------------------------------------------------------------- */

	/**
	 * Release plans.
	 *
	 * @return array[]
	 */
	public static function plans() {
		$p = get_option( self::PLANS, array() );
		return is_array( $p ) ? $p : array();
	}

	/**
	 * One plan.
	 *
	 * @param string $id Plan.
	 * @return array|null
	 */
	public static function plan( $id ) {
		$p = self::plans();
		return isset( $p[ $id ] ) ? $p[ $id ] : null;
	}

	/**
	 * Save a plan (merged into what is stored).
	 *
	 * @param array $in Plan fields; id optional.
	 * @return string ID.
	 */
	public static function save_plan( array $in ) {
		$all = self::plans();
		$id  = ! empty( $in['id'] ) && isset( $all[ $in['id'] ] ) ? $in['id'] : 'p' . strtolower( wp_generate_password( 8, false ) );
		$old = isset( $all[ $id ] ) ? $all[ $id ] : array(
			'id'      => $id,
			'created' => gmdate( 'Y-m-d H:i:s' ),
		);
		$new = array_merge( $old, array_intersect_key( $in, array_flip( array( 'name', 'package', 'site', 'checks', 'checked', 'reviewed', 'approved_by', 'approved_at', 'diff' ) ) ) );
		// A new package or destination needs fresh checks and approval.
		if ( ( isset( $in['package'] ) && ( ! isset( $old['package'] ) || $old['package'] !== $in['package'] ) ) || ( isset( $in['site'] ) && ( ! isset( $old['site'] ) || $old['site'] !== $in['site'] ) ) ) {
			$new = array_merge(
				$new,
				array(
					'checks'      => array(),
					'checked'     => '',
					'reviewed'    => 0,
					'approved_by' => 0,
					'approved_at' => '',
					'diff'        => array(),
				)
			);
		}
		$new['name']    = sanitize_text_field( isset( $new['name'] ) && '' !== $new['name'] ? $new['name'] : __( 'Release', 'w87-core' ) );
		$new['id']      = $id;
		$new['updated'] = gmdate( 'Y-m-d H:i:s' );
		$all[ $id ]     = $new;
		update_option( self::PLANS, $all, false );
		return $id;
	}

	/**
	 * Delete a plan.
	 *
	 * @param string $id Plan.
	 * @return void
	 */
	public static function delete_plan( $id ) {
		$all = self::plans();
		unset( $all[ $id ] );
		update_option( self::PLANS, $all, false );
	}

	/* Sites -------------------------------------------------------------- */

	/**
	 * Connected destination sites.
	 *
	 * @return array[]
	 */
	public static function sites() {
		$s = get_option( self::SITES, array() );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * One site.
	 *
	 * @param string $id Site.
	 * @return array|null
	 */
	public static function site( $id ) {
		$s = self::sites();
		return isset( $s[ $id ] ) ? $s[ $id ] : null;
	}

	/**
	 * Save a site.
	 *
	 * @param array $site url, key, name, role.
	 * @return string ID.
	 */
	public static function save_site( array $site ) {
		$all        = self::sites();
		$id         = ! empty( $site['id'] ) ? $site['id'] : 's' . substr( md5( $site['url'] ), 0, 10 );
		$all[ $id ] = array_merge( isset( $all[ $id ] ) ? $all[ $id ] : array(), $site, array( 'id' => $id ) );
		update_option( self::SITES, $all, false );
		return $id;
	}

	/**
	 * Remove a site.
	 *
	 * @param string $id Site.
	 * @return void
	 */
	public static function delete_site( $id ) {
		$all = self::sites();
		unset( $all[ $id ] );
		update_option( self::SITES, $all, false );
	}

	/**
	 * This site's secret for incoming connections.
	 *
	 * @param bool $renew Make a new one.
	 * @return string
	 */
	public static function key( $renew = false ) {
		$k = get_option( self::KEY );
		if ( ! $k || $renew ) {
			$k = wp_generate_password( 48, false );
			update_option( self::KEY, $k, false );
		}
		return $k;
	}

	/**
	 * The connection key another site pastes in: this site's address and
	 * secret together. Pure apart from the inputs.
	 *
	 * @param string $url Home URL.
	 * @param string $key Secret.
	 * @return string
	 */
	public static function connection_key( $url, $key ) {
		return 'forj1.' . rtrim(
			strtr(
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encodes the connection key text.
				base64_encode(
					wp_json_encode(
						array(
							'u' => $url,
							'k' => $key,
						)
					)
				),
				'+/',
				'-_'
			),
			'='
		); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/**
	 * Read a pasted connection key. Pure.
	 *
	 * @param string $text Key.
	 * @return array|null url, key.
	 */
	public static function parse_key( $text ) {
		$text = trim( (string) $text );
		if ( 0 !== strpos( $text, 'forj1.' ) ) {
			return null;
		}
		$j = json_decode( (string) base64_decode( strtr( substr( $text, 6 ), '-_', '+/' ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		if ( ! is_array( $j ) || empty( $j['u'] ) || empty( $j['k'] ) || ! preg_match( '#^https?://#', $j['u'] ) || strlen( $j['k'] ) < 32 ) {
			return null;
		}
		return array(
			'url' => untrailingslashit( $j['u'] ),
			'key' => (string) $j['k'],
		);
	}

	/**
	 * Bytes for people. Pure.
	 *
	 * @param int $n Bytes.
	 * @return string
	 */
	public static function bytes( $n ) {
		$n = (float) $n;
		foreach ( array( 'B', 'KB', 'MB', 'GB', 'TB' ) as $u ) {
			if ( $n < 1024 || 'TB' === $u ) {
				return ( 'B' === $u ? (int) $n : round( $n, $n < 10 ? 1 : 0 ) ) . ' ' . $u;
			}
			$n /= 1024;
		}
		return '';
	}
}
