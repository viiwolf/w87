<?php
/**
 * Site profile screen: export, import with preview, restore.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\Redirects;
use W87\Core\Profile\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Every action is a nonce-checked admin-post request limited to manage_options.
 * An import is never applied until the person has seen the list of changes.
 */
final class ProfileTools {

	const SLUG    = 'w87-core-profile';
	const PENDING = 'w87_core_profile_pending_';

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 11 );
		foreach ( array( 'export', 'preview', 'apply', 'cancel', 'restore', 'appearance' ) as $action ) {
			add_action( 'admin_post_w87_core_profile_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	/**
	 * Submenu.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Site Profile', 'w87-core' ), __( 'Site Profile', 'w87-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Screen URL.
	 *
	 * @param array<string,string> $args Query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		self::guard_view();
		$profile = $this->plugin->profile();
		CommandCenter::template(
			'profile',
			array(
				'profile'    => $profile->get(),
				'pending'    => get_transient( self::PENDING . get_current_user_id() ),
				'checkpoint' => $profile->checkpoint(),
				'notice'     => isset( $_GET['w87_notice'] ) ? sanitize_key( wp_unslash( $_GET['w87_notice'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			)
		);
	}

	/**
	 * Download the profile as JSON.
	 *
	 * @return void
	 */
	public function handle_export() {
		self::guard( 'w87_core_profile_export' );
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$name = 'w87-profile-' . sanitize_file_name( (string) $host ) . '-' . gmdate( 'Ymd' ) . '.json';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		echo wp_json_encode( $this->plugin->profile()->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Check an uploaded or pasted profile and keep it for confirmation.
	 *
	 * @return void
	 */
	public function handle_preview() {
		self::guard_view();
		check_admin_referer( 'w87_core_profile_preview' );
		$json = '';
		if ( ! empty( $_FILES['w87_profile_file']['tmp_name'] ) && is_uploaded_file( $_FILES['w87_profile_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Path from PHP's upload handler; contents are validated by Profile::parse().
			$json = (string) file_get_contents( $_FILES['w87_profile_file']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local upload, validated by Profile::parse().
		} elseif ( isset( $_POST['w87_profile_json'] ) ) {
			$json = (string) wp_unslash( $_POST['w87_profile_json'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is validated and cleaned by Profile::parse().
		}
		$result = $this->plugin->profile()->preview( $json );
		if ( $result['ok'] ) {
			$result['json'] = $json;
		}
		set_transient( self::PENDING . get_current_user_id(), $result, HOUR_IN_SECONDS );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Apply the previewed profile.
	 *
	 * @return void
	 */
	public function handle_apply() {
		self::guard( 'w87_core_profile_apply' );
		$key     = self::PENDING . get_current_user_id();
		$pending = get_transient( $key );
		delete_transient( $key );
		$notice = 'nothing';
		if ( is_array( $pending ) && ! empty( $pending['ok'] ) && isset( $pending['json'] ) ) {
			$result = $this->plugin->profile()->import( (string) $pending['json'] );
			$notice = $result['ok'] ? 'imported' : 'failed';
		}
		wp_safe_redirect( self::url( array( 'w87_notice' => $notice ) ) );
		exit;
	}

	/**
	 * Drop the previewed profile.
	 *
	 * @return void
	 */
	public function handle_cancel() {
		self::guard( 'w87_core_profile_cancel' );
		delete_transient( self::PENDING . get_current_user_id() );
		wp_safe_redirect( self::url( array( 'w87_notice' => 'cancelled' ) ) );
		exit;
	}

	/**
	 * Restore the profile from before the last import.
	 *
	 * @return void
	 */
	public function handle_restore() {
		self::guard( 'w87_core_profile_restore' );
		$notice = $this->plugin->profile()->restore() ? 'restored' : 'nothing';
		wp_safe_redirect( self::url( array( 'w87_notice' => $notice ) ) );
		exit;
	}

	/**
	 * Save the shared appearance (light, dark or auto) in the profile.
	 *
	 * @return void
	 */
	public function handle_appearance() {
		self::guard( 'w87_core_profile_appearance' );
		$value = isset( $_POST['w87_appearance'] ) ? Schema::appearance( sanitize_key( wp_unslash( $_POST['w87_appearance'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in guard().
		if ( '' === $value ) {
			wp_safe_redirect( self::url( array( 'w87_notice' => 'nothing' ) ) );
			exit;
		}
		$profile  = $this->plugin->profile();
		$data     = $profile->get();
		$branding = isset( $data['branding'] ) && is_array( $data['branding'] ) ? $data['branding'] : array();

		$branding['appearance'] = $value;
		$data['branding']       = $branding;
		$profile->save( $data );
		wp_safe_redirect( self::url( array( 'w87_notice' => 'appearance' ) ) );
		exit;
	}

	/**
	 * Capability check for the screen.
	 *
	 * @return void
	 */
	private static function guard_view() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage the W87 site profile.', 'w87-core' ), 403 );
		}
	}

	/**
	 * Capability and nonce check for an action.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private static function guard( $action ) {
		self::guard_view();
		check_admin_referer( $action );
	}
}
