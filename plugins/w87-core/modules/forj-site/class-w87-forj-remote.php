<?php
/**
 * Site to site. A destination makes a connection key (its address and a
 * secret); the source keeps it and signs every request with it. A
 * destination answers read-only questions (what it runs, how much room it
 * has, its latest backup and its content record) and, from W87 Core 0.26.0,
 * keeps W87 Forj setup packages sent to it for review. Nothing it receives
 * is applied until an administrator there approves it.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remote.
 */
final class W87_Forj_Remote {

	const NS = 'w87-forj/v1';

	/**
	 * Signature for a request. Pure.
	 *
	 * @param string $key   Secret.
	 * @param int    $time  Unix time.
	 * @param string $route Route.
	 * @return string
	 */
	public static function sign( $key, $time, $route ) {
		return hash_hmac( 'sha256', (int) $time . "\n" . $route, (string) $key );
	}

	/**
	 * Is a signature valid? Pure.
	 *
	 * @param string $key   Secret.
	 * @param int    $time  Claimed time.
	 * @param string $route Route.
	 * @param string $sig   Signature.
	 * @param int    $now   Now.
	 * @return bool
	 */
	public static function valid( $key, $time, $route, $sig, $now ) {
		return '' !== (string) $key && abs( (int) $now - (int) $time ) <= 300 && hash_equals( self::sign( $key, $time, $route ), (string) $sig );
	}

	/**
	 * Call a connected site.
	 *
	 * @param array  $site  Site (url, key).
	 * @param string $route Route under the namespace.
	 * @return array|WP_Error
	 */
	public static function call( array $site, $route ) {
		$t   = time();
		$url = add_query_arg( 'rest_route', '/' . self::NS . $route, trailingslashit( $site['url'] ) );
		$res = wp_remote_get(
			$url,
			array(
				'timeout' => 25,
				'headers' => array(
					'X-Forj-Time' => (string) $t,
					'X-Forj-Sign' => self::sign( $site['key'], $t, $route ),
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			/* translators: %s: error. */
			return new WP_Error( 'w87_forj_reach', sprintf( __( 'Could not reach the destination: %s', 'w87-core' ), $res->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			$msg = is_array( $body ) && ! empty( $body['message'] ) ? $body['message'] : sprintf( /* translators: %d: HTTP status. */ __( 'The destination answered %d. Is Forj installed and active there?', 'w87-core' ), $code );
			return new WP_Error( 'w87_forj_remote', $msg );
		}
		return $body;
	}

	/**
	 * Routes this site answers.
	 *
	 * @return void
	 */
	public static function routes() {
		foreach ( array( 'info', 'content' ) as $r ) {
			register_rest_route(
				self::NS,
				'/remote/' . $r,
				array(
					'methods'             => 'GET',
					'permission_callback' => array( __CLASS__, 'allowed' ),
					'callback'            => array( __CLASS__, $r ),
				)
			);
		}
		register_rest_route(
			self::NS,
			\W87\Core\Forj\Link::ROUTE,
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'allowed_package' ),
				'callback'            => array( __CLASS__, 'receive' ),
			)
		);
	}

	/**
	 * Check a sent package's signature, which covers its checksum.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return true|WP_Error
	 */
	public static function allowed_package( $r ) {
		$s = W87_Forj_Store::settings();
		if ( empty( $s['incoming'] ) || ! get_option( W87_Forj_Store::KEY ) ) {
			return new WP_Error( 'w87_forj_closed', __( 'This site does not accept Forj connections.', 'w87-core' ), array( 'status' => 403 ) );
		}
		if ( ! \W87\Core\Forj\Link::valid( W87_Forj_Store::key(), (int) $r->get_header( 'x_forj_time' ), \W87\Core\Forj\Link::ROUTE, hash( 'sha256', (string) $r->get_body() ), (string) $r->get_header( 'x_forj_sign' ), time() ) ) {
			return new WP_Error( 'w87_forj_sign', __( 'The connection key does not match. Make a new key on the destination and connect again.', 'w87-core' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Keep a sent package in the inbox for review.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function receive( $r ) {
		$entry = \W87\Core\Forj\Inbox::receive( (string) $r->get_body(), (string) $r->get_header( 'x_forj_from' ) );
		if ( is_wp_error( $entry ) ) {
			return $entry;
		}
		return array(
			'received' => true,
			'id'       => $entry['id'],
			'name'     => $entry['name'],
			'sha256'   => $entry['sha256'],
			'site'     => get_bloginfo( 'name' ),
			'existing' => ! empty( $entry['existing'] ),
			'deployed' => (int) $entry['deployed'],
		);
	}

	/**
	 * Check the signature.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return true|WP_Error
	 */
	public static function allowed( $r ) {
		$s = W87_Forj_Store::settings();
		if ( empty( $s['incoming'] ) || ! get_option( W87_Forj_Store::KEY ) ) {
			return new WP_Error( 'w87_forj_closed', __( 'This site does not accept Forj connections.', 'w87-core' ), array( 'status' => 403 ) );
		}
		if ( ! self::valid( W87_Forj_Store::key(), (int) $r->get_header( 'x_forj_time' ), substr( $r->get_route(), strlen( '/' . self::NS ) ), (string) $r->get_header( 'x_forj_sign' ), time() ) ) {
			return new WP_Error( 'w87_forj_sign', __( 'The connection key does not match. Make a new key on the destination and connect again.', 'w87-core' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * What this site runs, and its room for a release.
	 *
	 * @return array
	 */
	public static function info() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = array();
		foreach ( get_plugins() as $file => $p ) {
			$plugins[] = array(
				'file'    => $file,
				'name'    => $p['Name'],
				'version' => $p['Version'],
				'active'  => is_plugin_active( $file ),
			);
		}
		$dir    = W87_Forj_Store::dir();
		$free   = function_exists( 'disk_free_space' ) ? @disk_free_space( $dir ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$last   = W87_Forj_Store::packages( 'backup' );
		$last   = $last ? $last[0] : null;
		$theme  = wp_get_theme();
		$s      = W87_Forj_Store::settings();
		return array(
			'name'      => get_bloginfo( 'name' ),
			'url'       => home_url(),
			'wp'        => get_bloginfo( 'version' ),
			'db'        => (int) get_option( 'db_version' ),
			'php'       => PHP_VERSION,
			'zip'       => class_exists( 'ZipArchive' ),
			'free'      => false === $free ? false : (int) $free,
			'writable'  => wp_is_writable( $dir ),
			'theme'     => array(
				'name'    => $theme->get( 'Name' ),
				'version' => $theme->get( 'Version' ),
			),
			'plugins'   => $plugins,
			'backup'    => $last ? array(
				'created' => $last['created'],
				'size'    => isset( $last['size'] ) ? (int) $last['size'] : 0,
			) : null,
			'retention' => (int) $s['retention'],
			'forj'      => W87_CORE_VERSION,
		);
	}

	/**
	 * This site's content record.
	 *
	 * @return array
	 */
	public static function content() {
		return W87_Forj_Checks::fingerprints();
	}
}
