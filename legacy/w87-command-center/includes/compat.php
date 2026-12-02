<?php
/**
 * Coexistence with Wolf Shark Universal (the older Command Center plugin).
 *
 * While this admin theme is on, Universal's own admin skin, dashboard redirect
 * and Command Center menu step aside so the two designs never stack. Its data
 * (Connected Sites, Projects, Tasks) keeps working and feeds this dashboard.
 * Turning this plugin off restores Universal exactly as it was.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Universal's switches.
 */
function w87cc_universal_switches() {
	if ( ! w87cc_enabled() ) {
		return;
	}
	add_filter( 'wsc_brand_admin', '__return_false', 99 );
	add_filter( 'wsc_takeover_dashboard', '__return_false', 99 );
}
add_action( 'plugins_loaded', 'w87cc_universal_switches', 20 );

/**
 * Remove Universal's Command Center menu; this plugin provides it.
 */
function w87cc_universal_menu() {
	if ( ! w87cc_enabled() || ! defined( 'WSC_SLUG' ) ) {
		return;
	}
	remove_menu_page( WSC_SLUG );
}
add_action( 'admin_menu', 'w87cc_universal_menu', 99998 );

/**
 * Send old Command Center bookmarks to the new one.
 */
function w87cc_universal_redirect() {
	if ( ! w87cc_enabled() || ! defined( 'WSC_SLUG' ) || wp_doing_ajax() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( WSC_SLUG === $page && current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=w87-command-center' ) );
		exit;
	}
}
add_action( 'admin_init', 'w87cc_universal_redirect' );

/**
 * Keep the retired Enhancer and Universal's admin skin off the page.
 */
function w87cc_dequeue_legacy() {
	if ( ! w87cc_enabled() ) {
		return;
	}
	foreach ( array( 'wsc-admin-brand', 'wolfshark-command-center-enhancer' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'admin_enqueue_scripts', 'w87cc_dequeue_legacy', 100000 );

/**
 * Universal swaps the toolbar logo; the toolbar is hidden on desktop anyway,
 * but keep the WordPress logo menu out of the way on phones too.
 */
function w87cc_toolbar_cleanup( $bar ) {
	if ( ! w87cc_enabled() || ! is_admin() ) {
		return;
	}
	$bar->remove_node( 'wsc-brand' );
}
add_action( 'admin_bar_menu', 'w87cc_toolbar_cleanup', 999 );
