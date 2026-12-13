<?php
/**
 * W87 Forj: send a package to a connected site.
 *
 * Uses the Forj site link (Forj > Connected sites): the destination makes a
 * connection key, the source keeps it and signs each request with it. The
 * key itself is never sent. A sent package is signed over its SHA-256, so
 * it cannot be swapped on the way, and the destination only keeps it in its
 * inbox: nothing changes there until someone reviews it and presses Deploy.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

defined( 'ABSPATH' ) || exit;

/**
 * Site-to-site sending.
 */
final class Link {

	/**
	 * Route on the destination, under w87-forj/v1.
	 */
	const ROUTE = '/remote/receive';

	/**
	 * First W87 Core that accepts sent packages.
	 */
	const MIN_CORE = '0.30.3';

	/**
	 * Signatures older or newer than this are refused.
	 */
	const WINDOW = 300;

	/**
	 * Signature over the time, route and package checksum. Pure.
	 *
	 * @param string $key    Connection secret.
	 * @param int    $time   Unix time.
	 * @param string $route  Route under the namespace.
	 * @param string $sha256 SHA-256 of the body.
	 * @return string
	 */
	public static function sign( $key, $time, $route, $sha256 ) {
		return hash_hmac( 'sha256', 'w87-forj-send|' . (int) $time . "\n" . (string) $route . "\n" . strtolower( (string) $sha256 ), (string) $key );
	}

	/**
	 * Whether a send request is genuine. The body's checksum is worked out
	 * by the receiver, never taken from the request. Pure.
	 *
	 * @param string $key    Connection secret.
	 * @param int    $time   Claimed time.
	 * @param string $route  Route.
	 * @param string $sha256 SHA-256 of the body received.
	 * @param string $sig    Signature sent.
	 * @param int    $now    Now.
	 * @return bool
	 */
	public static function valid( $key, $time, $route, $sha256, $sig, $now ) {
		return '' !== (string) $key && (int) $time > 0 && abs( (int) $now - (int) $time ) <= self::WINDOW
			&& hash_equals( self::sign( $key, $time, $route, $sha256 ), (string) $sig );
	}

	/**
	 * Whether packages may be sent to this address: HTTPS, or plain HTTP
	 * only to a machine on the same computer or a local test domain. Pure.
	 *
	 * @param string $url Site address.
	 * @return bool
	 */
	public static function allowed_url( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}
		$scheme = strtolower( (string) $parts['scheme'] );
		$host   = strtolower( (string) $parts['host'] );
		if ( 'https' === $scheme ) {
			return true;
		}
		return 'http' === $scheme && ( in_array( $host, array( 'localhost', '127.0.0.1', '[::1]' ), true ) || (bool) preg_match( '/\.(test|localhost)$/', $host ) );
	}

	/**
	 * Whether a destination's W87 Core can take a sent package. Unknown
	 * (never tested) counts as yes; the destination answers anyway. Pure.
	 *
	 * @param string $version Destination's W87 Core version, '' if unknown.
	 * @return bool
	 */
	public static function can_receive( $version ) {
		return '' === (string) $version || version_compare( (string) $version, self::MIN_CORE, '>=' );
	}

	/**
	 * Plain message for a destination's answer. Pure.
	 *
	 * @param int    $code    HTTP status, 0 when unreachable.
	 * @param string $message Destination's own message, if any.
	 * @return string
	 */
	public static function problem( $code, $message = '' ) {
		switch ( (int) $code ) {
			case 0:
				return __( 'Could not reach the destination.', 'w87-core' );
			case 404:
				/* translators: %s: version. */
				return sprintf( __( 'The destination cannot take packages yet. It needs W87 Core %s or later.', 'w87-core' ), self::MIN_CORE );
			case 413:
				return __( 'The package is larger than the destination accepts. Download it and upload it there, or ask the host to raise the upload limit.', 'w87-core' );
		}
		if ( '' !== $message ) {
			return $message;
		}
		/* translators: %d: HTTP status. */
		return sprintf( __( 'The destination answered with error %d.', 'w87-core' ), (int) $code );
	}

	/**
	 * Send a saved package to a connected site and record the outcome on it.
	 *
	 * @param array $site    Connected site (id, url, key, name, info).
	 * @param array $package Saved package.
	 * @return array|\WP_Error What the destination kept.
	 */
	public static function send( array $site, array $package ) {
		$url = isset( $site['url'] ) ? (string) $site['url'] : '';
		if ( ! self::allowed_url( $url ) || empty( $site['key'] ) ) {
			return new \WP_Error( 'w87_forj_url', __( 'Packages are only sent over HTTPS. Connect the destination with its https:// address.', 'w87-core' ) );
		}
		$have = isset( $site['info']['forj'] ) ? (string) $site['info']['forj'] : '';
		if ( ! self::can_receive( $have ) ) {
			/* translators: 1: needed version, 2: installed version. */
			return new \WP_Error( 'w87_forj_old', sprintf( __( 'The destination needs W87 Core %1$s or later to take packages; it has %2$s.', 'w87-core' ), self::MIN_CORE, $have ) );
		}
		$path = Packages::path( $package );
		if ( '' === $path ) {
			return new \WP_Error( 'w87_forj_file', __( 'That package file is no longer on this site.', 'w87-core' ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Our own package file.
		$body = (string) file_get_contents( $path );
		$sha  = hash( 'sha256', $body );
		$time = time();
		$res  = wp_remote_post(
			add_query_arg( 'rest_route', '/w87-forj/v1' . self::ROUTE, trailingslashit( $url ) ),
			array(
				'timeout'     => 120,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type' => 'application/octet-stream',
					'X-Forj-Time'  => (string) $time,
					'X-Forj-Sign'  => self::sign( $site['key'], $time, self::ROUTE, $sha ),
					'X-Forj-From'  => home_url( '/' ),
				),
				'body'        => $body,
			)
		);
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$ok   = 200 === $code && is_array( $data ) && ! empty( $data['received'] ) && isset( $data['sha256'] ) && hash_equals( $sha, (string) $data['sha256'] );
		$msg  = $ok ? '' : self::problem( $code, is_array( $data ) && ! empty( $data['message'] ) ? sanitize_text_field( (string) $data['message'] ) : '' );
		Packages::mark_sent(
			(string) $package['id'],
			array(
				'site' => (string) $site['id'],
				'name' => ! empty( $site['name'] ) ? (string) $site['name'] : $url,
				'url'  => $url,
				'time' => $time,
				'ok'   => $ok,
				'note' => $msg,
			)
		);
		if ( ! $ok ) {
			return new \WP_Error( 'w87_forj_send', $msg );
		}
		return $data;
	}
}
