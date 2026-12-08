<?php
/**
 * Site Reporting, site side: sends this site's report to a W87 hub.
 *
 * Off until someone saves a hub address and key. Then it sends a report on
 * save, twice a day on WordPress's scheduler, and on "Send report now". It
 * sends only over HTTPS (plain HTTP only to a local development host). When
 * the hub is this same site, the report is stored directly.
 *
 * @package W87Core
 */

namespace W87\Core\Reporting;

use W87\Core\Stats;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and sends reports.
 */
final class Reporter {

	const OPTION = 'w87_core_reporting';
	const EVENT  = 'w87_core_send_report';

	/**
	 * Stats service.
	 *
	 * @var Stats
	 */
	private $stats;

	/**
	 * Hub service, for reports to this same site.
	 *
	 * @var Hub
	 */
	private $hub;

	/**
	 * Constructor.
	 *
	 * @param Stats $stats Stats.
	 * @param Hub   $hub   Hub.
	 */
	public function __construct( Stats $stats, Hub $hub ) {
		$this->stats = $stats;
		$this->hub   = $hub;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( self::EVENT, array( $this, 'send' ) );
		add_action( 'init', array( $this, 'schedule' ) );
	}

	/**
	 * Saved settings with defaults.
	 *
	 * @return array{enabled:bool,hub:string,key:string,last_sent:int,last_ok:bool,last_error:string}
	 */
	public function settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'enabled'    => ! empty( $saved['enabled'] ),
			'hub'        => isset( $saved['hub'] ) ? (string) $saved['hub'] : '',
			'key'        => isset( $saved['key'] ) ? (string) $saved['key'] : '',
			'last_sent'  => isset( $saved['last_sent'] ) ? (int) $saved['last_sent'] : 0,
			'last_ok'    => ! empty( $saved['last_ok'] ),
			'last_error' => isset( $saved['last_error'] ) ? (string) $saved['last_error'] : '',
		);
	}

	/**
	 * Save settings. Not autoloaded: it holds the key.
	 *
	 * @param array $settings Settings.
	 * @return void
	 */
	private function store( array $settings ) {
		update_option( self::OPTION, $settings, false );
	}

	/**
	 * Save the connection from the Reporting screen.
	 *
	 * @param bool   $enabled Reporting on.
	 * @param string $hub     Hub address.
	 * @param string $key     Key; empty keeps the saved one.
	 * @return true|\WP_Error
	 */
	public function save( $enabled, $hub, $key ) {
		$settings = $this->settings();
		$hub      = untrailingslashit( esc_url_raw( trim( (string) $hub ) ) );
		if ( $enabled && ! self::allowed_hub( $hub ) ) {
			return new \WP_Error( 'w87_report_hub', __( 'Use the hub\'s https:// address.', 'w87-core' ) );
		}
		$key = trim( (string) $key );
		if ( '' !== $key && ! preg_match( '/^' . Hub::KEY_PREFIX . '[a-f0-9]{48}$/', $key ) ) {
			return new \WP_Error( 'w87_report_key', __( 'That key does not look right. Copy it again from the hub.', 'w87-core' ) );
		}
		$settings['enabled'] = (bool) $enabled;
		$settings['hub']     = $hub;
		if ( '' !== $key ) {
			$settings['key'] = $key;
		}
		if ( $settings['enabled'] && '' === $settings['key'] ) {
			return new \WP_Error( 'w87_report_key', __( 'Paste the key from the hub.', 'w87-core' ) );
		}
		$this->store( $settings );
		$this->schedule();
		return true;
	}

	/**
	 * Forget the hub and key and stop sending.
	 *
	 * @return void
	 */
	public function disconnect() {
		delete_option( self::OPTION );
		wp_clear_scheduled_hook( self::EVENT );
	}

	/**
	 * Keep the twice-daily event in step with the settings.
	 *
	 * @return void
	 */
	public function schedule() {
		$settings = $this->settings();
		$next     = wp_next_scheduled( self::EVENT );
		if ( $settings['enabled'] && ! $next ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::EVENT );
		} elseif ( ! $settings['enabled'] && $next ) {
			wp_clear_scheduled_hook( self::EVENT );
		}
	}

	/**
	 * Whether a hub address may receive the key: https, or http to a local
	 * development host only.
	 *
	 * @param string $url Hub address.
	 * @return bool
	 */
	public static function allowed_hub( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}
		if ( 'https' === $parts['scheme'] ) {
			return true;
		}
		$host = strtolower( $parts['host'] );
		return 'http' === $parts['scheme'] && ( in_array( $host, array( 'localhost', '127.0.0.1', '[::1]' ), true ) || '.localhost' === substr( $host, -10 ) || '.test' === substr( $host, -5 ) );
	}

	/**
	 * This site's report. Only what the design note lists.
	 *
	 * @return array<string,mixed>
	 */
	public function build() {
		$updates = $this->stats->updates();
		$plugins = array();
		$avail   = get_site_transient( 'update_plugins' );
		if ( is_object( $avail ) && ! empty( $avail->response ) ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$installed = get_plugins();
			foreach ( (array) $avail->response as $file => $offer ) {
				$plugins[] = array(
					'name' => isset( $installed[ $file ]['Name'] ) ? $installed[ $file ]['Name'] : (string) dirname( $file ),
					'from' => isset( $installed[ $file ]['Version'] ) ? $installed[ $file ]['Version'] : '',
					'to'   => is_object( $offer ) && isset( $offer->new_version ) ? (string) $offer->new_version : '',
				);
			}
		}
		return array(
			'url'     => home_url( '/' ),
			'sent_at' => gmdate( 'c' ),
			'wp'      => get_bloginfo( 'version' ),
			'php'     => PHP_VERSION,
			'core'    => W87_CORE_VERSION,
			'updates' => array(
				'core'    => $updates['core'],
				'plugins' => $updates['plugins'],
				'themes'  => $updates['themes'],
			),
			'plugins' => array_slice( $plugins, 0, 50 ),
			'health'  => $this->stats->site_health(),
			'w87'     => \W87\Core\Fleet\Client::installed(),
			'fleet'   => \W87\Core\Fleet\Client::mode(),
		);
	}

	/**
	 * Send the report now. Records the outcome for the Reporting screen.
	 *
	 * @return true|\WP_Error
	 */
	public function send() {
		$settings = $this->settings();
		if ( ! $settings['enabled'] || '' === $settings['key'] || ! self::allowed_hub( $settings['hub'] ) ) {
			return new \WP_Error( 'w87_report_off', __( 'Reporting is off.', 'w87-core' ) );
		}
		$report = $this->build();
		if ( Hub::host( $settings['hub'] ) === Hub::host( home_url() ) ) {
			// This site is its own hub: store it directly, no request needed.
			$site   = $this->hub->site_for_key( $settings['key'] );
			$result = $site ? $this->hub->accept( $site, $report ) : new \WP_Error( 'w87_report_key', __( 'This key is not connected.', 'w87-core' ) );
		} else {
			$result = $this->post( $settings, $report );
		}
		$settings['last_sent']  = time();
		$settings['last_ok']    = ! is_wp_error( $result );
		$settings['last_error'] = is_wp_error( $result ) ? $result->get_error_message() : '';
		$this->store( $settings );
		return $result;
	}

	/**
	 * Post the report to a remote hub.
	 *
	 * @param array $settings Settings.
	 * @param array $report   Report.
	 * @return true|\WP_Error
	 */
	private function post( array $settings, array $report ) {
		$response = wp_remote_post(
			$settings['hub'] . '/wp-json/w87/v1/report',
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $settings['key'],
					'Content-Type'  => 'application/json',
				),
				'body'        => wp_json_encode( $report ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'w87_report_send', __( 'The hub could not be reached.', 'w87-core' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		// Only a W87 hub answers this way; any other page is not a hub.
		if ( 200 === $code && is_array( $body ) && ! empty( $body['accepted'] ) ) {
			return true;
		}
		if ( 200 === $code ) {
			return new \WP_Error( 'w87_report_not_hub', __( 'That address did not answer like a W87 hub. Check the address and that W87 Core is active there.', 'w87-core' ) );
		}
		$message = is_array( $body ) && ! empty( $body['message'] ) ? sanitize_text_field( (string) $body['message'] ) : '';
		/* translators: %d: HTTP status code. */
		return new \WP_Error( 'w87_report_refused', '' !== $message ? $message : sprintf( __( 'The hub answered with error %d.', 'w87-core' ), $code ) );
	}
}
