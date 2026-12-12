<?php
/**
 * Fleet updates, site side. When "Updates from the hub" is on, W87 plugins
 * and themes the hub releases to this site show in the normal WordPress
 * Updates screen; in automatic mode they also install as soon as the hub
 * asks. Only W87 items already installed here are ever updated, and every
 * zip is checked against the hub's SHA-256 before WordPress unpacks it.
 *
 * @package W87Core
 */

namespace W87\Core\Fleet;

use W87\Core\Reporting\Hub;
use W87\Core\Reporting\Reporter;

defined( 'ABSPATH' ) || exit;

/**
 * Receives releases from the hub.
 */
final class Client {

	const OPTION = 'w87_core_fleet_client';
	const EVENT  = 'w87_core_fleet_check';
	const MODES  = array( 'off', 'offer', 'auto' );

	/**
	 * Offers older than this are fetched again when the Updates screen opens.
	 */
	const FRESH = 3600;

	/**
	 * Reporter, for the hub address and key.
	 *
	 * @var Reporter
	 */
	private $reporter;

	/**
	 * Hub releases, for a site that is its own hub.
	 *
	 * @var Releases
	 */
	private $releases;

	/**
	 * Report hub.
	 *
	 * @var Hub
	 */
	private $hub;

	/**
	 * Constructor.
	 *
	 * @param Reporter $reporter Reporter.
	 * @param Releases $releases Releases.
	 * @param Hub      $hub      Hub.
	 */
	public function __construct( Reporter $reporter, Releases $releases, Hub $hub ) {
		$this->reporter = $reporter;
		$this->releases = $releases;
		$this->hub      = $hub;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( self::EVENT, array( $this, 'run' ) );
		add_action( Reporter::EVENT, array( $this, 'refresh' ), 5 );
		add_action( 'load-update-core.php', array( $this, 'maybe_refresh' ) );
		add_action( 'load-plugins.php', array( $this, 'maybe_refresh' ) );
		add_action( 'load-themes.php', array( $this, 'maybe_refresh' ) );
		add_filter( 'site_transient_update_plugins', array( $this, 'inject_plugins' ) );
		add_filter( 'site_transient_update_themes', array( $this, 'inject_themes' ) );
		add_filter( 'upgrader_pre_download', array( $this, 'pre_download' ), 10, 2 );
		add_filter( 'auto_update_plugin', array( $this, 'auto_plugin' ), 20, 2 );
		add_filter( 'auto_update_theme', array( $this, 'auto_theme' ), 20, 2 );
	}

	/**
	 * Saved state with defaults.
	 *
	 * @return array{mode:string,offers:array,checked:int,last:string,log:array}
	 */
	public static function state() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'mode'    => isset( $saved['mode'] ) && in_array( $saved['mode'], self::MODES, true ) ? $saved['mode'] : 'off',
			'offers'  => isset( $saved['offers'] ) && is_array( $saved['offers'] ) ? $saved['offers'] : array(),
			'checked' => isset( $saved['checked'] ) ? (int) $saved['checked'] : 0,
			'last'    => isset( $saved['last'] ) ? (string) $saved['last'] : '',
			'log'     => isset( $saved['log'] ) && is_array( $saved['log'] ) ? $saved['log'] : array(),
		);
	}

	/**
	 * Save state.
	 *
	 * @param array $state State.
	 * @return void
	 */
	private static function store( array $state ) {
		update_option( self::OPTION, $state, false );
	}

	/**
	 * Mode: off, offer (show in Updates) or auto (install when released).
	 *
	 * @return string
	 */
	public static function mode() {
		return self::state()['mode'];
	}

	/**
	 * Change the mode from the Reporting screen.
	 *
	 * @param string $mode Mode.
	 * @return void
	 */
	public function set_mode( $mode ) {
		$state         = self::state();
		$state['mode'] = in_array( $mode, self::MODES, true ) ? $mode : 'off';
		if ( 'off' === $state['mode'] ) {
			$state['offers'] = array();
		}
		self::store( $state );
		if ( 'off' !== $state['mode'] ) {
			$this->refresh();
		}
	}

	/**
	 * Installed W87 plugins and themes, "type:slug" => version.
	 *
	 * @return array<string,string>
	 */
	public static function installed() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$slug = dirname( $file );
			if ( '.' !== $slug && Package::allowed_slug( $slug ) ) {
				$out[ 'plugin:' . $slug ] = (string) $data['Version'];
			}
		}
		foreach ( wp_get_themes() as $slug => $theme ) {
			if ( Package::allowed_slug( $slug ) ) {
				$out[ 'theme:' . $slug ] = (string) $theme->get( 'Version' );
			}
		}
		ksort( $out );
		return array_slice( $out, 0, 40, true );
	}

	/**
	 * Plugin file of an installed W87 plugin folder, or ''.
	 *
	 * @param string $slug Folder.
	 * @return string
	 */
	private static function plugin_file( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( dirname( $file ) === $slug ) {
				return $file;
			}
		}
		return '';
	}

	/**
	 * Offers worth showing: on, installed here, and newer.
	 *
	 * @param string $type plugin or theme.
	 * @return array<string,array> slug => offer
	 */
	public static function current( $type ) {
		$state = self::state();
		if ( 'off' === $state['mode'] ) {
			return array();
		}
		$installed = self::installed();
		$out       = array();
		foreach ( $state['offers'] as $offer ) {
			$key = $type . ':' . $offer['slug'];
			if ( $type === $offer['type'] && Package::should_offer( isset( $installed[ $key ] ) ? $installed[ $key ] : null, $offer['version'] ) ) {
				$out[ $offer['slug'] ] = $offer;
			}
		}
		return $out;
	}

	/**
	 * Check offers at most once an hour when an update screen opens.
	 *
	 * @return void
	 */
	public function maybe_refresh() {
		$state = self::state();
		if ( 'off' !== $state['mode'] && time() - $state['checked'] > self::FRESH ) {
			$this->refresh();
		}
	}

	/**
	 * Fetch this site's offers from the hub.
	 *
	 * @return true|\WP_Error
	 */
	public function refresh() {
		$state = self::state();
		if ( 'off' === $state['mode'] ) {
			return true;
		}
		$settings = $this->reporter->settings();
		if ( ! $settings['enabled'] || '' === $settings['key'] || ! Reporter::allowed_hub( $settings['hub'] ) ) {
			return $this->finish( $state, array(), __( 'Reporting is off, so the hub cannot be asked.', 'w87-core' ) );
		}
		if ( Hub::host( $settings['hub'] ) === Hub::host( home_url() ) ) {
			$site = $this->hub->site_for_key( $settings['key'] );
			return $this->finish( $state, $site ? Releases::offers_for( $site ) : array(), $site ? '' : __( 'This key is not connected.', 'w87-core' ) );
		}
		// A fresh address each time, so a page cache on the hub's host cannot answer with old offers.
		$response = wp_remote_get(
			add_query_arg( 'w87t', time(), $settings['hub'] . '/wp-json/w87/v1/fleet/offers' ),
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $settings['key'],
					'Cache-Control' => 'no-cache',
					'Pragma'        => 'no-cache',
				),
			)
		);
		$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$body     = is_wp_error( $response ) ? null : json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) || empty( $body['fleet'] ) ) {
			/* translators: %d: HTTP status code. */
			$error = 0 === $code ? __( 'The hub could not be reached.', 'w87-core' ) : sprintf( __( 'The hub did not offer updates (error %d). It may need W87 Core 0.25.0.', 'w87-core' ), $code );
			return $this->finish( $state, $state['offers'], $error );
		}
		return $this->finish( $state, self::clean_offers( isset( $body['offers'] ) ? $body['offers'] : array(), $settings['hub'] ), '' );
	}

	/**
	 * Keep only well-formed offers whose package lives on the hub itself.
	 *
	 * @param mixed  $offers Offers from the hub.
	 * @param string $hub    Hub address.
	 * @return array<int,array>
	 */
	public static function clean_offers( $offers, $hub ) {
		$out    = array();
		$prefix = untrailingslashit( (string) $hub ) . '/wp-json/w87/v1/fleet/package/';
		foreach ( is_array( $offers ) ? array_slice( $offers, 0, 40 ) : array() as $offer ) {
			if ( ! is_array( $offer ) || ! isset( $offer['type'], $offer['slug'], $offer['version'], $offer['sha256'], $offer['package'] ) ) {
				continue;
			}
			$type    = (string) $offer['type'];
			$slug    = (string) $offer['slug'];
			$package = (string) $offer['package'];
			// The hub's rest_url() may use ?rest_route=; accept both shapes on the same host.
			$same = 0 === strpos( $package, $prefix ) || ( Hub::host( $package ) === Hub::host( $hub ) && false !== strpos( $package, 'w87/v1/fleet/package/' ) );
			if ( in_array( $type, array( Package::PLUGIN, Package::THEME ), true ) && Package::allowed_slug( $slug ) && Package::valid_version( (string) $offer['version'] )
				&& preg_match( '/^[a-f0-9]{64}$/', (string) $offer['sha256'] ) && $same ) {
				$out[] = array(
					'type'    => $type,
					'slug'    => $slug,
					'name'    => isset( $offer['name'] ) ? substr( sanitize_text_field( (string) $offer['name'] ), 0, 80 ) : $slug,
					'version' => (string) $offer['version'],
					'sha256'  => (string) $offer['sha256'],
					'size'    => isset( $offer['size'] ) ? (int) $offer['size'] : 0,
					'package' => esc_url_raw( $package ),
				);
			}
		}
		return $out;
	}

	/**
	 * Save fetched offers and drop WordPress's cached update lists so they show.
	 *
	 * @param array  $state  State.
	 * @param array  $offers Offers.
	 * @param string $error  Error, '' for none.
	 * @return true|\WP_Error
	 */
	private function finish( array $state, array $offers, $error ) {
		$state['offers']  = $offers;
		$state['checked'] = time();
		$state['last']    = $error;
		self::store( $state );
		return '' === $error ? true : new \WP_Error( 'w87_fleet_check', $error );
	}

	/**
	 * Add hub releases to the plugin update list.
	 *
	 * @param mixed $value Transient.
	 * @return mixed
	 */
	public function inject_plugins( $value ) {
		$offers = self::current( Package::PLUGIN );
		if ( ! $offers ) {
			return $value;
		}
		$value = is_object( $value ) ? $value : (object) array(
			'response'  => array(),
			'no_update' => array(),
			'checked'   => array(),
		);
		foreach ( $offers as $slug => $offer ) {
			$file = self::plugin_file( $slug );
			if ( '' === $file ) {
				continue;
			}
			$value->response          = isset( $value->response ) ? (array) $value->response : array();
			$value->response[ $file ] = (object) array(
				'id'          => 'w87/' . $slug,
				'slug'        => $slug,
				'plugin'      => $file,
				'new_version' => $offer['version'],
				'package'     => $offer['package'],
				'url'         => '',
				'w87_fleet'   => true,
			);
			if ( isset( $value->no_update[ $file ] ) ) {
				unset( $value->no_update[ $file ] );
			}
		}
		return $value;
	}

	/**
	 * Add hub releases to the theme update list.
	 *
	 * @param mixed $value Transient.
	 * @return mixed
	 */
	public function inject_themes( $value ) {
		$offers = self::current( Package::THEME );
		if ( ! $offers ) {
			return $value;
		}
		$value = is_object( $value ) ? $value : (object) array(
			'response'  => array(),
			'no_update' => array(),
			'checked'   => array(),
		);
		foreach ( $offers as $slug => $offer ) {
			$value->response          = isset( $value->response ) ? (array) $value->response : array();
			$value->response[ $slug ] = array(
				'theme'       => $slug,
				'new_version' => $offer['version'],
				'package'     => $offer['package'],
				'url'         => '',
				'w87_fleet'   => true,
			);
			if ( isset( $value->no_update[ $slug ] ) ) {
				unset( $value->no_update[ $slug ] );
			}
		}
		return $value;
	}

	/**
	 * Offer whose package URL this is, or null.
	 *
	 * @param string $package URL.
	 * @return array|null
	 */
	private static function offer_for( $package ) {
		foreach ( self::state()['offers'] as $offer ) {
			if ( $offer['package'] === $package ) {
				return $offer;
			}
		}
		return null;
	}

	/**
	 * Download a hub package with the key and check its SHA-256 before
	 * WordPress unpacks it. Other downloads are left alone.
	 *
	 * @param mixed  $reply   False, or an earlier filter's answer.
	 * @param string $package Package URL.
	 * @return mixed File path, WP_Error, or $reply untouched.
	 */
	public function pre_download( $reply, $package ) {
		if ( false !== $reply || 'off' === self::mode() ) {
			return $reply;
		}
		$offer = self::offer_for( (string) $package );
		if ( null === $offer ) {
			return $reply;
		}
		$settings = $this->reporter->settings();
		$tmp      = wp_tempnam( $offer['slug'] . '.zip' );
		if ( Hub::host( $settings['hub'] ) === Hub::host( home_url() ) ) {
			$release = Releases::all();
			$key     = $offer['type'] . ':' . $offer['slug'];
			$ok      = isset( $release[ $key ] ) && @copy( Releases::path( $release[ $key ] ), $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Checked below.
		} else {
			$response = wp_remote_get(
				$package,
				array(
					'timeout'     => 300,
					'redirection' => 0,
					'stream'      => true,
					'filename'    => $tmp,
					'headers'     => array( 'Authorization' => 'Bearer ' . $settings['key'] ),
				)
			);
			$ok       = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );
		}
		if ( ! $ok || ! hash_equals( $offer['sha256'], (string) hash_file( 'sha256', $tmp ) ) ) {
			wp_delete_file( $tmp );
			return new \WP_Error( 'w87_fleet_download', __( 'The update from your W87 hub could not be downloaded or did not match its checksum. Nothing was changed.', 'w87-core' ) );
		}
		return $tmp;
	}

	/**
	 * Automatic mode: let WordPress's own auto-updates install hub releases.
	 *
	 * @param bool|null $update Current decision.
	 * @param object    $item   Update item.
	 * @return bool|null
	 */
	public function auto_plugin( $update, $item ) {
		return 'auto' === self::mode() && is_object( $item ) && ! empty( $item->w87_fleet ) ? true : $update;
	}

	/**
	 * Automatic mode for themes.
	 *
	 * @param bool|null $update Current decision.
	 * @param object    $item   Update item.
	 * @return bool|null
	 */
	public function auto_theme( $update, $item ) {
		return 'auto' === self::mode() && is_object( $item ) && ! empty( $item->w87_fleet ) ? true : $update;
	}

	/**
	 * REST route the hub calls for "Update now".
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			'w87/v1',
			'/fleet/check',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_check' ),
				// Signed by the hub; checked in the callback.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * POST /w87/v1/fleet/check: verify the hub's signature, then check in the
	 * background. A forged request could at most make this site ask its own
	 * hub early, and is refused anyway.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rest_check( $request ) {
		$settings = $this->reporter->settings();
		$time     = (int) $request->get_header( 'x_w87_time' );
		$sig      = (string) $request->get_header( 'x_w87_signature' );
		$expect   = '' === $settings['key'] ? '' : Package::nudge_signature( Hub::hash( $settings['key'] ), $time, Hub::host( home_url() ) );
		if ( '' === $expect || abs( time() - $time ) > 300 || ! hash_equals( $expect, $sig ) ) {
			return new \WP_Error( 'w87_fleet_sig', __( 'Not signed by this site\'s hub.', 'w87-core' ), array( 'status' => 403 ) );
		}
		if ( get_transient( 'w87_core_fleet_nudge' ) ) {
			return new \WP_Error( 'w87_fleet_wait', __( 'Already checked in the last minute.', 'w87-core' ), array( 'status' => 429 ) );
		}
		set_transient( 'w87_core_fleet_nudge', 1, MINUTE_IN_SECONDS );
		if ( 'off' === self::mode() ) {
			return new \WP_Error( 'w87_fleet_off', __( 'Updates from the hub are off on this site.', 'w87-core' ), array( 'status' => 409 ) );
		}
		wp_schedule_single_event( time(), self::EVENT );
		spawn_cron();
		return rest_ensure_response(
			array(
				'queued' => true,
				'mode'   => self::mode(),
			)
		);
	}

	/**
	 * Check now; in automatic mode, install what is offered; then report so
	 * the hub sees the new versions.
	 *
	 * @return void
	 */
	public function run() {
		$this->refresh();
		if ( 'auto' === self::mode() ) {
			$this->install();
		}
		wp_schedule_single_event( time() + 20, Reporter::EVENT );
	}

	/**
	 * Install every current offer with WordPress's own upgraders.
	 *
	 * @return array<int,string> Lines for the log.
	 */
	public function install() {
		$plugins = self::current( Package::PLUGIN );
		$themes  = self::current( Package::THEME );
		if ( ! $plugins && ! $themes ) {
			return array();
		}
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$lines = array();
		// Themes first: after Core itself has been replaced in this request, WordPress skipped the
		// theme upgrade and still reported success (0.30.1). The theme list is also set explicitly.
		if ( $themes ) {
			set_site_transient( 'update_themes', $this->inject_themes( get_site_transient( 'update_themes' ) ) );
			$up = new \Theme_Upgrader( new \Automatic_Upgrader_Skin() );
			$up->bulk_upgrade( array_keys( $themes ) );
			wp_clean_themes_cache();
			foreach ( $themes as $slug => $offer ) {
				$now     = (string) wp_get_theme( $slug )->get( 'Version' );
				$lines[] = sprintf( '%s %s: %s', $offer['name'], $offer['version'], version_compare( $now, $offer['version'], '>=' ) ? 'installed' : 'failed' );
			}
		}
		if ( $plugins ) {
			$files = array_filter( array_map( array( __CLASS__, 'plugin_file' ), array_keys( $plugins ) ) );
			$up    = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
			$done  = $up->bulk_upgrade( array_values( $files ) );
			foreach ( $plugins as $slug => $offer ) {
				$file    = self::plugin_file( $slug );
				$ok      = is_array( $done ) && ! empty( $done[ $file ] ) && ! is_wp_error( $done[ $file ] );
				$lines[] = sprintf( '%s %s: %s', $offer['name'], $offer['version'], $ok ? 'installed' : 'failed' );
			}
		}
		$state        = self::state();
		$state['log'] = array_slice( array_merge( array( array( time(), $lines ) ), $state['log'] ), 0, 10 );
		self::store( $state );
		return $lines;
	}
}
