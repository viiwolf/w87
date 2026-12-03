<?php
/**
 * Plugin Name:       W87 Taso
 * Plugin URI:        https://wolf1987.com
 * Description:       Booking, scheduling and reservations for WordPress.
 * Version:           0.1.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com
 * Text Domain:       w87-taso
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * W87 Product:       taso
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'W87_TASO_VERSION' ) ) {
	return;
}

define( 'W87_TASO_VERSION', '0.1.1' );
define( 'W87_TASO_FILE', __FILE__ );
define( 'W87_TASO_DIR', plugin_dir_path( __FILE__ ) );

if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'W87 Taso needs PHP 7.4 or newer. It has not been started.', 'w87-taso' ) . '</p></div>';
		}
	);
	return;
}

require_once W87_TASO_DIR . 'src/Money.php';
require_once W87_TASO_DIR . 'src/Capabilities.php';
require_once W87_TASO_DIR . 'src/PostTypes.php';
require_once W87_TASO_DIR . 'src/Installer.php';
require_once W87_TASO_DIR . 'src/Privacy.php';
require_once W87_TASO_DIR . 'src/Plugin.php';

register_activation_hook( __FILE__, array( '\W87\Taso\Installer', 'activate' ) );
add_action( 'plugins_loaded', array( '\W87\Taso\Plugin', 'boot' ), 20 );
