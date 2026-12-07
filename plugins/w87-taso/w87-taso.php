<?php
/**
 * Plugin Name:       W87 Taso
 * Plugin URI:        https://wolf1987.com/
 * Description:       Booking and scheduling for practitioners and studios. Your services, your calendars, your clients, on your own site. No monthly fee.
 * Version:           0.3.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       w87-taso
 * W87 Product:       taso
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

define( 'W87_TASO_VERSION', '0.3.0' );
define( 'W87_TASO_FILE', __FILE__ );
define( 'W87_TASO_DIR', plugin_dir_path( __FILE__ ) );
define( 'W87_TASO_URL', plugin_dir_url( __FILE__ ) );

require_once W87_TASO_DIR . 'includes/class-w87-taso-slots.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-store.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-staff.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-classes.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-mail.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-rest.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-front.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-art.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-admin.php';
require_once W87_TASO_DIR . 'includes/class-w87-taso-admin-team.php';

register_activation_hook( __FILE__, array( 'W87_Taso_Store', 'install' ) );

add_action( 'plugins_loaded', array( 'W87_Taso_Store', 'maybe_install' ) );
W87_Taso_Rest::hooks();
W87_Taso_Mail::hooks();
W87_Taso_Classes::hooks();
add_action( 'w87_taso_booked', array( 'W87_Taso_Store', 'flush' ) );
add_action( 'w87_taso_status', array( 'W87_Taso_Store', 'flush' ) );
W87_Taso_Front::hooks();
if ( is_admin() ) {
	W87_Taso_Admin::hooks();
}

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=w87-taso' ) ) . '">' . esc_html__( 'Dashboard', 'w87-taso' ) . '</a>' );
		return $links;
	}
);
