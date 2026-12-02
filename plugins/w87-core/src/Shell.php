<?php
/**
 * The W87 admin shell (ported from the Wolf1987 Command Center 1.0.1 plugin).
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the shell code in shell/includes. The shell restyles all of wp-admin
 * without replacing any WordPress screen, and is off until turned on at
 * W87 Core > Admin Shell. Its settings stay in the w87cc_settings option, so a
 * site that ran the standalone Command Center plugin keeps its choices.
 */
final class Shell {

	const OPTION = 'w87cc_settings';

	/**
	 * Why the shell did not load, or empty when it did.
	 *
	 * @var string
	 */
	private static $skipped = '';

	/**
	 * Load the shell in wp-admin.
	 *
	 * @return void
	 */
	public static function load() {
		if ( ! is_admin() ) {
			return;
		}
		if ( defined( 'W87CC_VERSION' ) ) {
			// The standalone Command Center plugin is active and owns the admin design.
			self::$skipped = 'standalone';
			add_action( 'admin_notices', array( __CLASS__, 'standalone_notice' ) );
			return;
		}
		define( 'W87CC_VERSION', W87_CORE_VERSION );
		define( 'W87CC_FILE', W87_CORE_FILE );
		define( 'W87CC_PATH', W87_CORE_DIR . 'shell/' );
		define( 'W87CC_URL', W87_CORE_URL . 'shell/' );

		foreach ( array( 'settings', 'icons', 'data', 'menu', 'shell', 'list-tables', 'plugins-screen', 'toolbar' ) as $file ) {
			require_once W87CC_PATH . 'includes/' . $file . '.php';
		}
		// Core starts after plugins_loaded priority 1, so apply the per-browser switch now.
		w87cc_store_switch();
	}

	/**
	 * Whether the shell code is loaded.
	 *
	 * @return bool
	 */
	public static function loaded() {
		return '' === self::$skipped && function_exists( 'w87cc_enabled' );
	}

	/**
	 * Whether the shell is drawing wp-admin for this request.
	 *
	 * @return bool
	 */
	public static function active() {
		return self::loaded() && w87cc_enabled();
	}

	/**
	 * Tell administrators on W87 Core screens why the built-in shell is idle.
	 *
	 * @return void
	 */
	public static function standalone_notice() {
		if ( ! current_user_can( 'activate_plugins' ) || ! Assets::is_core_screen() ) {
			return;
		}
		echo '<div class="notice notice-info"><p>' . esc_html__( 'The standalone Wolf1987 Command Center plugin is active, so the admin shell built into W87 Core stays off. Deactivate the standalone plugin to use the built-in shell; its settings carry over.', 'w87-core' ) . '</p></div>';
	}
}
