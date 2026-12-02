<?php
/**
 * Cleans up settings, tracking data and the uploads/.htaccess rule.
 * WebP files are left in place; use "Remove all WebP copies" before
 * deleting the plugin if you want them gone too.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'w87c_settings' );
delete_option( 'w87c_migrated' );
delete_option( 'w87c_backup_dir' );

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key IN ( '_w87c_status', '_w87c_orig_bytes', '_w87c_webp_bytes', '_w87c_note' )" ); // phpcs:ignore

if ( ! function_exists( 'insert_with_markers' ) ) {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
}
$w87c_htaccess = trailingslashit( wp_get_upload_dir()['basedir'] ) . '.htaccess';
if ( file_exists( $w87c_htaccess ) && wp_is_writable( $w87c_htaccess ) ) {
	insert_with_markers( $w87c_htaccess, 'W87 Converter', array() );
}
