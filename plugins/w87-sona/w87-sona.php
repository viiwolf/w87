<?php
/**
 * Plugin Name:       W87 Sona (Experimental)
 * Description:       Experimental seamless audio player: a persistent, bottom-docked player that keeps playing while visitors move between pages. Includes the W87 WebP&M Converter 2.0.0 media converter.
 * Version:           0.2.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       w87-sona
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

define( 'W87_SONA_VERSION', '0.2.1' );
define( 'W87_SONA_FILE', __FILE__ );
define( 'W87_SONA_DIR', plugin_dir_path( __FILE__ ) );
define( 'W87_SONA_URL', plugin_dir_url( __FILE__ ) );

require_once W87_SONA_DIR . 'includes/class-w87-sona-settings.php';
require_once W87_SONA_DIR . 'includes/class-w87-sona-tracks.php';
require_once W87_SONA_DIR . 'includes/class-w87-sona-frontend.php';
require_once W87_SONA_DIR . 'includes/class-w87-sona-shortcode.php';
require_once W87_SONA_DIR . 'includes/class-w87-sona-block.php';
require_once W87_SONA_DIR . 'includes/class-w87-sona-converter.php';
require_once W87_SONA_DIR . 'includes/class-w87-sona.php';

// The converter must be included while plugins load, exactly as the
// standalone plugin would be, so its own plugins_loaded hooks register.
W87_Sona_Converter::maybe_load();

register_activation_hook( __FILE__, array( 'W87_Sona', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'W87_Sona', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'W87_Sona', 'instance' ) );
