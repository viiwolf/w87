<?php
/**
 * Plugin Name:       Wolf1987 Command Center
 * Plugin URI:        https://wolf1987.com/
 * Description:       A branded WordPress admin: dark command sidebar, skyline header, live stat cards, enhanced Pages and Plugins screens, and a Command Center dashboard. Turn it off any time from Settings > Admin Theme, with ?w87cc=off, or by deactivating the plugin.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Wolf1987 Web & Graphic Design
 * Author URI:        https://wolf1987.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       w87-command-center
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;

// Never load twice (for example when a loader file also includes this one).
if ( defined( 'W87CC_VERSION' ) ) {
	return;
}

define( 'W87CC_VERSION', '1.0.1' );
define( 'W87CC_FILE', __FILE__ );
define( 'W87CC_PATH', plugin_dir_path( __FILE__ ) );

// A loader may point assets somewhere else; otherwise they ship with the plugin.
if ( ! defined( 'W87CC_URL' ) ) {
	define( 'W87CC_URL', plugin_dir_url( __FILE__ ) );
}

require_once W87CC_PATH . 'includes/settings.php';
require_once W87CC_PATH . 'includes/icons.php';
require_once W87CC_PATH . 'includes/data.php';
require_once W87CC_PATH . 'includes/menu.php';
require_once W87CC_PATH . 'includes/shell.php';
require_once W87CC_PATH . 'includes/list-tables.php';
require_once W87CC_PATH . 'includes/plugins-screen.php';
require_once W87CC_PATH . 'includes/command-center.php';
require_once W87CC_PATH . 'includes/compat.php';
