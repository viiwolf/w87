<?php
/**
 * Media converter module.
 *
 * Sona grows out of W87 WebP&M Converter. The converter's 1.5.1 code ships
 * unchanged in modules/converter and is loaded here, unless the standalone
 * converter plugin is still active on the site. Both share the same option
 * names, post meta and converted files, so handing over from the standalone
 * plugin to Sona keeps every setting and every WebP/WebM copy.
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Converter {

	const MAIN_FILE   = 'wolfshark-webp.php';
	const RESYNC_FLAG = 'w87_sona_converter_resync';

	/** @var bool Whether Sona loaded its own copy of the converter. */
	private static $loaded = false;

	/** @var string Basename of the active standalone converter plugin, if any. */
	private static $standalone = '';

	/**
	 * Load the converter module unless the standalone plugin owns it.
	 */
	public static function maybe_load() {
		self::$standalone = self::find_standalone();

		if ( '' !== self::$standalone || class_exists( 'Wolfshark_WebP', false ) || defined( 'WSW_VERSION' ) ) {
			return;
		}
		if ( ! apply_filters( 'w87_sona_load_converter', true ) ) {
			return;
		}

		require_once W87_SONA_DIR . 'modules/converter/' . self::MAIN_FILE;
		self::$loaded = true;
	}

	/**
	 * Find the standalone W87 WebP&M Converter among active plugins.
	 * Matches on the main file name, so a renamed plugin folder is still found.
	 *
	 * @return string Plugin basename or ''.
	 */
	private static function find_standalone() {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		foreach ( $active as $basename ) {
			if ( self::MAIN_FILE === basename( (string) $basename ) ) {
				return (string) $basename;
			}
		}
		return '';
	}

	public static function loaded() {
		return self::$loaded;
	}

	public static function standalone() {
		return self::$standalone;
	}

	public static function version() {
		return defined( 'WSW_VERSION' ) ? WSW_VERSION : '';
	}

	/**
	 * Admin URL of the converter screen (registered by the converter itself).
	 */
	public static function screen_url() {
		return admin_url( 'upload.php?page=wolfshark-webp' );
	}

	public static function init() {
		if ( self::$loaded ) {
			add_action( 'admin_init', array( __CLASS__, 'maybe_resync' ) );
		}
		add_action( 'admin_post_w87_sona_converter_handover', array( __CLASS__, 'handover' ) );
	}

	public static function activate() {
		if ( self::$loaded && class_exists( 'Wolfshark_WebP', false ) ) {
			Wolfshark_WebP::activate();
		}
	}

	public static function deactivate() {
		// Only undo what Sona's own copy set up; never touch the standalone plugin's rules.
		if ( self::$loaded && class_exists( 'Wolfshark_WebP', false ) ) {
			Wolfshark_WebP::deactivate();
		}
	}

	/**
	 * After a hand-over, the standalone plugin's deactivation removed its
	 * .htaccess delivery rule. Sona's copy writes it back once.
	 */
	public static function maybe_resync() {
		if ( ! get_option( self::RESYNC_FLAG ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_option( self::RESYNC_FLAG );
		if ( class_exists( 'Wolfshark_WebP', false ) ) {
			Wolfshark_WebP::instance()->sync_htaccess();
		}
	}

	/**
	 * Deactivate the standalone converter so Sona's copy takes over.
	 */
	public static function handover() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'w87-sona' ), 403 );
		}
		check_admin_referer( 'w87_sona_converter_handover' );

		if ( '' !== self::$standalone ) {
			if ( ! function_exists( 'deactivate_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			deactivate_plugins( self::$standalone );
			update_option( self::RESYNC_FLAG, 1, false );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=w87-sona&tab=converter&handover=done' ) );
		exit;
	}
}
