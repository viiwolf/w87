<?php
/**
 * Taso data storage setup.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Creates Taso's private booking record table.
 */
final class Installer {

	/**
	 * Create or update the booking table on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		global $wpdb;

		$post_types = new PostTypes();
		$post_types->register();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table           = $wpdb->prefix . 'w87_taso_bookings';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			booking_type varchar(20) NOT NULL DEFAULT 'appointment',
			service_id bigint(20) unsigned NOT NULL DEFAULT 0,
			practitioner_id bigint(20) unsigned NOT NULL DEFAULT 0,
			event_id bigint(20) unsigned NOT NULL DEFAULT 0,
			starts_at_utc datetime NOT NULL,
			ends_at_utc datetime NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			customer_name varchar(190) NOT NULL,
			customer_email varchar(190) NOT NULL,
			customer_phone varchar(60) NOT NULL DEFAULT '',
			party_size smallint(5) unsigned NOT NULL DEFAULT 1,
			created_at_utc datetime NOT NULL,
			updated_at_utc datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY practitioner_time (practitioner_id, starts_at_utc, ends_at_utc, status),
			KEY event_time (event_id, starts_at_utc, status),
			KEY customer_email (customer_email),
			KEY service_status (service_id, status)
		) {$charset_collate};";

		dbDelta( $sql );
		update_option( 'w87_taso_schema_version', '1', false );
		flush_rewrite_rules();
	}
}
