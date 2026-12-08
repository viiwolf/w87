<?php
/**
 * Site Reporting, hub side: receives reports from W87 sites.
 *
 * Each site record (ws_site) can hold one connection key. Core keeps only a
 * SHA-256 hash of it. A report is accepted only when its key matches a site
 * record and its address has the same host as that record. Accepted numbers
 * are saved on the record (ws_updates, ws_health, ws_report, ws_reported_at),
 * where the Sites screen reads them. Approved design note, 2 Dec 2026.
 *
 * @package W87Core
 */

namespace W87\Core\Reporting;

use W87\Core\Admin\CommandCenter;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

/**
 * Receives and stores site reports.
 */
final class Hub {

	const META_HASH     = 'ws_report_key_hash';
	const META_REPORT   = 'ws_report';
	const META_AT       = 'ws_reported_at';
	const META_KEYED_AT = 'ws_report_key_at';

	/**
	 * Largest report body, in bytes.
	 */
	const MAX_BODY = 16384;

	/**
	 * Seconds a site must wait between reports.
	 */
	const MIN_GAP = 60;

	/**
	 * A report older than this is shown as late.
	 */
	const STALE_AFTER = 172800;

	/**
	 * Key prefix, so a key is recognisable when pasted.
	 */
	const KEY_PREFIX = 'w87k_';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * REST routes: the public report endpoint and the admin status read.
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			'w87/v1',
			'/report',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_receive' ),
				// The key in the Authorization header is checked in the callback.
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'w87/v1',
			'/sites/(?P<id>\d+)/report',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_status' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * Make a new key for a site record. The old key stops working at once.
	 *
	 * @param int $site_id Site record ID.
	 * @return string|\WP_Error The key, shown once.
	 */
	public function connect( $site_id ) {
		if ( Workspace::SITE !== get_post_type( (int) $site_id ) ) {
			return new \WP_Error( 'w87_report_site', __( 'That site could not be found.', 'w87-core' ) );
		}
		$key = self::KEY_PREFIX . bin2hex( random_bytes( 24 ) );
		update_post_meta( $site_id, self::META_HASH, self::hash( $key ) );
		update_post_meta( $site_id, self::META_KEYED_AT, (string) time() );
		return $key;
	}

	/**
	 * Remove a site's key and its reported numbers.
	 *
	 * @param int $site_id Site record ID.
	 * @return void
	 */
	public function disconnect( $site_id ) {
		$reported = (bool) get_post_meta( (int) $site_id, self::META_AT, true );
		foreach ( array( self::META_HASH, self::META_KEYED_AT, self::META_REPORT, self::META_AT ) as $key ) {
			delete_post_meta( (int) $site_id, $key );
		}
		// Clear the numbers only when they came from reports.
		if ( $reported ) {
			update_post_meta( (int) $site_id, 'ws_updates', '' );
			update_post_meta( (int) $site_id, 'ws_health', '' );
		}
	}

	/**
	 * Hash of a key, as stored.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function hash( $key ) {
		return hash( 'sha256', (string) $key );
	}

	/**
	 * A host without "www." and in lower case, for matching addresses.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	public static function host( $url ) {
		$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
		return (string) preg_replace( '/^www\./', '', $host );
	}

	/**
	 * Site record that holds this key, or 0.
	 *
	 * @param string $key Key.
	 * @return int
	 */
	public function site_for_key( $key ) {
		if ( 0 !== strpos( (string) $key, self::KEY_PREFIX ) || strlen( (string) $key ) > 128 ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'        => Workspace::SITE,
				'post_status'      => array( 'publish', 'private' ),
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One lookup per report, rate limited.
					array(
						'key'   => self::META_HASH,
						'value' => self::hash( $key ),
					),
				),
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Check and clean a report. Unknown fields are dropped.
	 *
	 * @param mixed $data Decoded report.
	 * @return array<string,mixed>|null Null when the report is not usable.
	 */
	public static function clean( $data ) {
		if ( ! is_array( $data ) || empty( $data['url'] ) ) {
			return null;
		}
		$count = static function ( $value ) {
			return null === $value || '' === $value ? null : max( 0, min( 9999, (int) $value ) );
		};
		$text  = static function ( $value, $max = 40 ) {
			return substr( sanitize_text_field( (string) $value ), 0, $max );
		};
		$upd   = isset( $data['updates'] ) && is_array( $data['updates'] ) ? $data['updates'] : array();
		$out   = array(
			'url'     => esc_url_raw( (string) $data['url'] ),
			'wp'      => isset( $data['wp'] ) ? $text( $data['wp'] ) : '',
			'php'     => isset( $data['php'] ) ? $text( $data['php'] ) : '',
			'core'    => isset( $data['core'] ) ? $text( $data['core'] ) : '',
			'updates' => array(
				'core'    => $count( isset( $upd['core'] ) ? $upd['core'] : null ),
				'plugins' => $count( isset( $upd['plugins'] ) ? $upd['plugins'] : null ),
				'themes'  => $count( isset( $upd['themes'] ) ? $upd['themes'] : null ),
			),
			'plugins' => array(),
			'health'  => null,
		);
		if ( isset( $data['plugins'] ) && is_array( $data['plugins'] ) ) {
			foreach ( array_slice( $data['plugins'], 0, 50 ) as $plugin ) {
				if ( is_array( $plugin ) && ! empty( $plugin['name'] ) ) {
					$out['plugins'][] = array(
						'name' => $text( $plugin['name'], 80 ),
						'from' => isset( $plugin['from'] ) ? $text( $plugin['from'], 20 ) : '',
						'to'   => isset( $plugin['to'] ) ? $text( $plugin['to'], 20 ) : '',
					);
				}
			}
		}
		if ( isset( $data['health'] ) && is_array( $data['health'] ) ) {
			$out['health'] = array(
				'good'        => (int) $count( isset( $data['health']['good'] ) ? $data['health']['good'] : 0 ),
				'recommended' => (int) $count( isset( $data['health']['recommended'] ) ? $data['health']['recommended'] : 0 ),
				'critical'    => (int) $count( isset( $data['health']['critical'] ) ? $data['health']['critical'] : 0 ),
			);
		}
		if ( isset( $data['w87'] ) && is_array( $data['w87'] ) ) {
			$out['w87'] = array();
			foreach ( array_slice( $data['w87'], 0, 40, true ) as $item => $version ) {
				if ( preg_match( '/^(plugin|theme):w87-[a-z0-9\-]{1,58}$/', (string) $item ) && \W87\Core\Fleet\Package::valid_version( (string) $version ) ) {
					$out['w87'][ (string) $item ] = (string) $version;
				}
			}
		}
		if ( isset( $data['fleet'] ) && in_array( $data['fleet'], array( 'off', 'offer', 'auto' ), true ) ) {
			$out['fleet'] = (string) $data['fleet'];
		}
		return '' === $out['url'] ? null : $out;
	}

	/**
	 * Total updates waiting, or null when the site has not checked yet.
	 *
	 * @param array<string,int|null> $updates Counts.
	 * @return int|null
	 */
	public static function total_updates( array $updates ) {
		if ( null === $updates['core'] && null === $updates['plugins'] && null === $updates['themes'] ) {
			return null;
		}
		return (int) $updates['core'] + (int) $updates['plugins'] + (int) $updates['themes'];
	}

	/**
	 * Accept a report for a site whose key has been checked.
	 *
	 * @param int   $site_id Site record ID.
	 * @param mixed $data    Decoded report.
	 * @return true|\WP_Error
	 */
	public function accept( $site_id, $data ) {
		$report = self::clean( $data );
		if ( null === $report ) {
			return new \WP_Error( 'w87_report_invalid', __( 'The report could not be read.', 'w87-core' ), array( 'status' => 400 ) );
		}
		$address = (string) get_post_meta( $site_id, 'ws_url', true );
		if ( '' === self::host( $address ) || self::host( $address ) !== self::host( $report['url'] ) ) {
			return new \WP_Error( 'w87_report_address', __( 'The report\'s address does not match this site.', 'w87-core' ), array( 'status' => 403 ) );
		}
		$gap = 'w87_core_report_gap_' . (int) $site_id;
		if ( get_transient( $gap ) ) {
			return new \WP_Error( 'w87_report_wait', __( 'Reports are limited to one a minute.', 'w87-core' ), array( 'status' => 429 ) );
		}
		set_transient( $gap, 1, self::MIN_GAP );

		$total  = self::total_updates( $report['updates'] );
		$health = CommandCenter::health_score( $report['health'] );
		update_post_meta( $site_id, 'ws_updates', null === $total ? '' : (string) $total );
		update_post_meta( $site_id, 'ws_health', null === $health ? '' : (string) $health );
		update_post_meta( $site_id, self::META_REPORT, wp_slash( wp_json_encode( $report ) ) );
		update_post_meta( $site_id, self::META_AT, (string) time() );
		return true;
	}

	/**
	 * POST /w87/v1/report.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rest_receive( $request ) {
		if ( strlen( (string) $request->get_body() ) > self::MAX_BODY ) {
			return new \WP_Error( 'w87_report_size', __( 'The report is too large.', 'w87-core' ), array( 'status' => 413 ) );
		}
		$header = (string) $request->get_header( 'authorization' );
		$key    = 0 === stripos( $header, 'Bearer ' ) ? trim( substr( $header, 7 ) ) : '';
		$site   = '' === $key ? 0 : $this->site_for_key( $key );
		if ( ! $site ) {
			// The same answer for a missing, wrong or revoked key.
			return new \WP_Error( 'w87_report_key', __( 'This key is not connected.', 'w87-core' ), array( 'status' => 401 ) );
		}
		$result = $this->accept( $site, $request->get_json_params() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( array( 'accepted' => true ) );
	}

	/**
	 * GET /w87/v1/sites/{id}/report: connection state for one card.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function rest_status( $request ) {
		return rest_ensure_response( self::state( (int) $request['id'], time() ) );
	}

	/**
	 * Connection state of a site record for the Sites screen.
	 *
	 * @param int $site_id Site record ID.
	 * @param int $now     Current time.
	 * @return array{state:string,at:int,keyed:int,report:array|null}
	 */
	public static function state( $site_id, $now ) {
		$hash  = (string) get_post_meta( $site_id, self::META_HASH, true );
		$at    = (int) get_post_meta( $site_id, self::META_AT, true );
		$keyed = (int) get_post_meta( $site_id, self::META_KEYED_AT, true );
		$raw   = (string) get_post_meta( $site_id, self::META_REPORT, true );
		$data  = '' === $raw ? null : json_decode( $raw, true );
		return array(
			'state'  => self::state_of( '' !== $hash, $at, $keyed, $now ),
			'at'     => $at,
			'keyed'  => $keyed,
			'report' => is_array( $data ) ? $data : null,
		);
	}

	/**
	 * Pure state rule: off, waiting, ok or stale.
	 *
	 * @param bool $has_key Whether a key exists.
	 * @param int  $at      Last report time, 0 for none.
	 * @param int  $keyed   When the key was made.
	 * @param int  $now     Current time.
	 * @return string
	 */
	public static function state_of( $has_key, $at, $keyed, $now ) {
		if ( ! $has_key ) {
			return 'off';
		}
		// A report from before the latest key does not count.
		if ( ! $at || $at < $keyed ) {
			return 'waiting';
		}
		return $now - $at > self::STALE_AFTER ? 'stale' : 'ok';
	}
}
