<?php
/**
 * Plugin Name:       W87 Core
 * Plugin URI:        https://wolf1987.com
 * Description:       The Wolf 1987 Command Center and shared services for W87 products: site profile, integrations, design tokens, background jobs and product detection. Works with any theme.
 * Version:           0.22.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com
 * Text Domain:       w87-core
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'W87_CORE_VERSION' ) ) {
	return;
}

define( 'W87_CORE_VERSION', '0.22.1' );
define( 'W87_CORE_FILE', __FILE__ );
define( 'W87_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'W87_CORE_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'W87 Core needs PHP 7.4 or newer. It has not been started.', 'w87-core' ) . '</p></div>';
		}
	);
	return;
}

require_once W87_CORE_DIR . 'src/Autoloader.php';
\W87\Core\Autoloader::register( W87_CORE_DIR . 'src/' );

register_activation_hook( __FILE__, array( '\W87\Core\Installer', 'activate' ) );
register_deactivation_hook(
	__FILE__,
	static function () {
		// Site Reporting starts again on its own when the plugin is turned back on.
		wp_clear_scheduled_hook( 'w87_core_send_report' );
	}
);

add_action( 'plugins_loaded', array( '\W87\Core\Plugin', 'boot' ), 5 );

// Forj site tools (merged from the W87 Forj plugin). Loaded after every
// plugin file, so a still-active W87 Forj plugin is detected, not redeclared.
add_action(
	'plugins_loaded',
	static function () {
		require_once W87_CORE_DIR . 'modules/forj-site/load.php';
	},
	6
);

/**
 * Access the running W87 Core instance.
 *
 * @return \W87\Core\Plugin
 */
function w87_core() {
	return \W87\Core\Plugin::instance();
}
