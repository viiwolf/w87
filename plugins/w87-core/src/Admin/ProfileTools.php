<?php
/**
 * Site profile screen: export, import with preview, restore.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\Profile\Schema;
use W87\Core\Settings;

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
	 * Register hooks. The screen itself is now the Backup tab of W87 Core >
	 * Settings (SettingsPage); these handlers stay the save path.
	 *
	 * @return void
	 */
	public function hooks() {
		foreach ( array( 'export', 'preview', 'apply', 'cancel', 'restore', 'appearance' ) as $action ) {
			add_action( 'admin_post_w87_core_profile_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	/**
	 * Where the handlers send the browser back to: Settings > Backup.
	 *
	 * @param array<string,string> $args Query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return SettingsPage::url( 'backup', $args );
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
	 * Save the shared appearance (light, dark or auto) in the profile, and the
	 * site-wide WordPress default appearance switch.
	 *
	 * @return void
	 */
	public function handle_appearance() {
		self::guard( 'w87_core_profile_appearance' );
		$value = isset( $_POST['w87_appearance'] ) ? Schema::appearance( sanitize_key( wp_unslash( $_POST['w87_appearance'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in guard().
		if ( '' === $value ) {
			wp_safe_redirect( SettingsPage::url( 'general', array( 'w87_notice' => 'nothing' ) ) );
			exit;
		}
		$profile  = $this->plugin->profile();
		$data     = $profile->get();
		$branding = isset( $data['branding'] ) && is_array( $data['branding'] ) ? $data['branding'] : array();

		$branding['appearance'] = $value;
		$data['branding']       = $branding;
		$profile->save( $data );
		$core               = get_option( Settings::OPTION, array() );
		$core               = is_array( $core ) ? $core : array();
		$core['wp_default'] = ! empty( $_POST['w87_wp_default'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in guard().
		update_option( Settings::OPTION, Settings::sanitize( $core ) );
		wp_safe_redirect( SettingsPage::url( 'general', array( 'w87_notice' => 'appearance' ) ) );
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
