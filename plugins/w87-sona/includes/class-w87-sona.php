<?php
/**
 * Bootstrap.
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona {

	/** @var W87_Sona|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		W87_Sona_Frontend::init();
		W87_Sona_Shortcode::init();
		W87_Sona_Block::init();
		W87_Sona_Converter::init();
		add_action( 'rest_api_init', array( 'W87_Sona_Tracks', 'register_rest' ) );

		if ( is_admin() ) {
			require_once W87_SONA_DIR . 'includes/admin/class-w87-sona-admin.php';
			W87_Sona_Admin::init();
		}
	}

	public static function logo_url( $size = 480 ) {
		return W87_SONA_URL . 'assets/img/w87-logo-' . ( 240 === (int) $size ? '240' : '480' ) . '.webp';
	}

	public static function asset_suffix() {
		return ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
	}

	public static function activate() {
		if ( false === get_option( W87_Sona_Settings::OPTION, false ) ) {
			add_option( W87_Sona_Settings::OPTION, W87_Sona_Settings::defaults() );
		}
		W87_Sona_Converter::activate();
	}

	public static function deactivate() {
		W87_Sona_Converter::deactivate();
	}
}
