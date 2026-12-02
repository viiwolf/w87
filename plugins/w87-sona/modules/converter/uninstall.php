<?php
/**
 * Cleans up settings, tracking data and the uploads/.htaccess rule.
 * WebP files are left in place; use "Remove all WebP copies" before
 * deleting the plugin if you want them gone too.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wsw_settings' );

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ( '_wsw_status', '_wsw_orig_bytes', '_wsw_webp_bytes', '_wsw_note' )" ); // phpcs:ignore

if ( ! function_exists( 'insert_with_markers' ) ) {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
}
$wsw_htaccess = trailingslashit( wp_get_upload_dir()['basedir'] ) . '.htaccess';
if ( file_exists( $wsw_htaccess ) && wp_is_writable( $wsw_htaccess ) ) {
	insert_with_markers( $wsw_htaccess, 'Wolf Shark WebP', array() );
}
