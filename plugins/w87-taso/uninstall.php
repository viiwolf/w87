<?php
/**
 * Removes Taso's data when the plugin is deleted from Plugins.
 *
 * Runs only on Delete, never on Deactivate or on replacing the plugin through
 * Plugins > Upload. To keep the data while deleting the plugin, add
 * define( 'W87_TASO_KEEP_DATA', true ); to wp-config.php first.
 *
 * @package W87Taso
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( defined( 'W87_TASO_KEEP_DATA' ) && W87_TASO_KEEP_DATA ) {
	return;
}

/**
 * Remove Taso's bookings table, catalogue, options and capabilities from the current site.
 *
 * @return void
 */
function w87_taso_uninstall_site() {
	global $wpdb;

	$table = $wpdb->prefix . 'w87_taso_bookings';
	// Dropping the plugin's own table; no WordPress API covers it.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );

	$ids = get_posts(
		array(
			'post_type'        => array( 'w87_taso_service', 'w87_taso_practitioner', 'w87_taso_event' ),
			'post_status'      => array_keys( get_post_stati() ),
			'numberposts'      => -1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	foreach ( $ids as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	foreach ( array( 'w87_taso_schema_version', 'w87_taso_version', 'w87_taso_rewrite_state' ) as $option ) {
		delete_option( $option );
	}

	$caps = array(
		'edit_w87_taso_items',
		'edit_others_w87_taso_items',
		'edit_private_w87_taso_items',
		'edit_published_w87_taso_items',
		'publish_w87_taso_items',
		'read_private_w87_taso_items',
		'delete_w87_taso_items',
		'delete_others_w87_taso_items',
		'delete_private_w87_taso_items',
		'delete_published_w87_taso_items',
	);
	foreach ( array_keys( wp_roles()->roles ) as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}
		foreach ( $caps as $cap ) {
			$role->remove_cap( $cap );
		}
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $w87_taso_site_id ) {
		switch_to_blog( $w87_taso_site_id );
		w87_taso_uninstall_site();
		restore_current_blog();
	}
} else {
	w87_taso_uninstall_site();
}
