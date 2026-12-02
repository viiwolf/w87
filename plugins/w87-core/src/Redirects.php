<?php
/**
 * Dashboard and login entry points.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Sends eligible users to the Command Center. Both redirects are off by default.
 *
 * Ways back to native WordPress, any one is enough:
 * 1. Add ?w87_native=1 to the Dashboard URL.
 * 2. The "WordPress Dashboard" link in the Command Center.
 * 3. "Use the classic WordPress Dashboard" on the user's profile.
 * 4. Turn the redirects off in W87 Core settings.
 * 5. define( 'W87_CORE_DISABLE_REDIRECTS', true ); in wp-config.php.
 * 6. Deactivate the plugin.
 */
final class Redirects {

	const NATIVE_ARG   = 'w87_native';
	const CLASSIC_META = 'w87_core_classic_dashboard';
	const PAGE_SLUG    = 'w87-core';
	const LEGACY_SLUG  = 'w87-command-center';

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Permissions.
	 *
	 * @var Permissions
	 */
	private $permissions;

	/**
	 * Constructor.
	 *
	 * @param Settings    $settings    Settings.
	 * @param Permissions $permissions Permissions.
	 */
	public function __construct( Settings $settings, Permissions $permissions ) {
		$this->settings    = $settings;
		$this->permissions = $permissions;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'load-index.php', array( $this, 'maybe_redirect_dashboard' ) );
		add_filter( 'login_redirect', array( $this, 'filter_login_redirect' ), 100, 3 );
		add_action( 'admin_menu', array( $this, 'forward_legacy_slug' ), PHP_INT_MAX );
	}

	/**
	 * Command Center URL.
	 *
	 * @return string
	 */
	public static function command_center_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Native Dashboard URL that always skips the redirect.
	 *
	 * @return string
	 */
	public static function native_dashboard_url() {
		return add_query_arg( self::NATIVE_ARG, '1', admin_url( 'index.php' ) );
	}

	/**
	 * Whether the wp-config kill switch is set.
	 *
	 * @return bool
	 */
	public static function killed() {
		return defined( 'W87_CORE_DISABLE_REDIRECTS' ) && W87_CORE_DISABLE_REDIRECTS;
	}

	/**
	 * Whether a redirect type is switched on.
	 *
	 * @param string $type dashboard or login.
	 * @return bool
	 */
	public function enabled( $type ) {
		if ( self::killed() ) {
			return false;
		}
		return (bool) $this->settings->get( 'dashboard' === $type ? 'redirect_dashboard' : 'redirect_login' );
	}

	/**
	 * Whether a user chose the classic Dashboard.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function prefers_classic( $user_id ) {
		return '1' === (string) get_user_meta( (int) $user_id, self::CLASSIC_META, true );
	}

	/**
	 * Redirect wp-admin/ and wp-admin/index.php to the Command Center.
	 *
	 * @return void
	 */
	public function maybe_redirect_dashboard() {
		$user_id = get_current_user_id();
		$args    = array(
			'enabled'    => $this->enabled( 'dashboard' ),
			'method'     => isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET',
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag, no state change.
			'native'     => isset( $_GET[ self::NATIVE_ARG ] ),
			'background' => wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ),
			'network'    => is_network_admin() || is_user_admin(),
			'classic'    => $user_id ? self::prefers_classic( $user_id ) : false,
			'experience' => $this->permissions->experience_for(),
		);
		if ( ! self::should_redirect_dashboard( $args ) || headers_sent() ) {
			return;
		}
		wp_safe_redirect( self::command_center_url() );
		exit;
	}

	/**
	 * Pure decision for the Dashboard redirect. Unit tested.
	 *
	 * @param array<string,mixed> $args Request facts.
	 * @return bool
	 */
	public static function should_redirect_dashboard( array $args ) {
		$args = array_merge(
			array(
				'enabled'    => false,
				'method'     => 'GET',
				'native'     => false,
				'background' => false,
				'network'    => false,
				'classic'    => false,
				'experience' => Permissions::NONE,
			),
			$args
		);
		if ( ! $args['enabled'] || $args['native'] || $args['background'] || $args['network'] || $args['classic'] ) {
			return false;
		}
		if ( 'GET' !== $args['method'] && 'HEAD' !== $args['method'] ) {
			return false;
		}
		return in_array( $args['experience'], array( Permissions::STUDIO, Permissions::CLIENT ), true );
	}

	/**
	 * After login, open the Command Center when no other destination was asked for.
	 *
	 * @param string             $redirect_to Destination WordPress chose.
	 * @param string             $requested   Destination requested with redirect_to.
	 * @param \WP_User|\WP_Error $user        Logged in user, or an error.
	 * @return string
	 */
	public function filter_login_redirect( $redirect_to, $requested, $user ) {
		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return $redirect_to;
		}
		$decision = self::login_destination(
			array(
				'enabled'     => $this->enabled( 'login' ),
				'redirect_to' => (string) $redirect_to,
				'requested'   => (string) $requested,
				'admin_urls'  => array( admin_url(), admin_url( 'index.php' ) ),
				'experience'  => $this->permissions->experience_for( $user ),
				'classic'     => self::prefers_classic( $user->ID ),
				'target'      => self::command_center_url(),
			)
		);
		return $decision;
	}

	/**
	 * Pure decision for the login destination. Unit tested.
	 *
	 * Only a request for the plain Dashboard (or no request at all) is changed. Links
	 * that carry their own destination, such as a page a user was sent from, a cPanel
	 * one-click login or a password reset flow, are left alone.
	 *
	 * @param array<string,mixed> $args Facts.
	 * @return string
	 */
	public static function login_destination( array $args ) {
		$redirect_to = isset( $args['redirect_to'] ) ? (string) $args['redirect_to'] : '';
		if ( empty( $args['enabled'] ) || ! empty( $args['classic'] ) ) {
			return $redirect_to;
		}
		$experience = isset( $args['experience'] ) ? $args['experience'] : Permissions::NONE;
		if ( ! in_array( $experience, array( Permissions::STUDIO, Permissions::CLIENT ), true ) ) {
			return $redirect_to;
		}
		$requested = isset( $args['requested'] ) ? trim( (string) $args['requested'] ) : '';
		if ( '' !== $requested ) {
			$normal = self::normalize_url( $requested );
			$match  = false;
			foreach ( (array) $args['admin_urls'] as $url ) {
				if ( self::normalize_url( (string) $url ) === $normal ) {
					$match = true;
					break;
				}
			}
			if ( ! $match ) {
				return $redirect_to;
			}
		}
		return isset( $args['target'] ) ? (string) $args['target'] : $redirect_to;
	}

	/**
	 * Compare URLs without scheme differences or a trailing slash.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function normalize_url( $url ) {
		$url = preg_replace( '#^https?://#i', '', trim( $url ) );
		return strtolower( untrailingslashit( (string) $url ) );
	}

	/**
	 * 0.1.0 used the page slug w87-command-center. Forward it, unless another plugin
	 * (such as the W87 Command Center admin theme) owns that page. Runs at the end of
	 * admin_menu because WordPress refuses unknown pages before admin_init.
	 *
	 * @return void
	 */
	public function forward_legacy_slug() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::LEGACY_SLUG !== $page || ! function_exists( 'get_plugin_page_hookname' ) ) {
			return;
		}
		global $_registered_pages;
		foreach ( array( '', 'index.php', 'admin.php' ) as $parent ) {
			if ( isset( $_registered_pages[ get_plugin_page_hookname( self::LEGACY_SLUG, $parent ) ] ) ) {
				return;
			}
		}
		if ( current_user_can( Permissions::CAP_ACCESS ) ) {
			wp_safe_redirect( self::command_center_url() );
			exit;
		}
	}
}
