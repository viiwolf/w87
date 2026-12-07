<?php
/**
 * Personal data export and erasure for booking customers.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Connects Taso's bookings table to Tools > Export / Erase Personal Data.
 */
final class Privacy {

	/**
	 * Rows handled per batch.
	 */
	const PAGE_SIZE = 100;

	/**
	 * Register the exporter, eraser and suggested privacy policy text.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
	}

	/**
	 * Add the exporter.
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['w87-taso'] = array(
			'exporter_friendly_name' => __( 'W87 Taso bookings', 'w87-taso' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Add the eraser.
	 *
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['w87-taso'] = array(
			'eraser_friendly_name' => __( 'W87 Taso bookings', 'w87-taso' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export one page of a customer's bookings.
	 *
	 * @param string $email Customer email address.
	 * @param int    $page  Page number, from 1.
	 * @return array{data:array,done:bool}
	 */
	public static function export( $email, $page = 1 ) {
		$rows = self::rows( $email, (int) $page );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'          => 'w87-taso-bookings',
				'group_label'       => __( 'Bookings', 'w87-taso' ),
				'group_description' => __( 'Appointments and class bookings made with this email address.', 'w87-taso' ),
				'item_id'           => 'w87-taso-booking-' . (int) $row['id'],
				'data'              => array(
					array(
						'name'  => __( 'Booking type', 'w87-taso' ),
						'value' => $row['booking_type'],
					),
					array(
						'name'  => __( 'Booked item', 'w87-taso' ),
						'value' => self::title( $row ),
					),
					array(
						'name'  => __( 'Starts (UTC)', 'w87-taso' ),
						'value' => $row['starts_at_utc'],
					),
					array(
						'name'  => __( 'Ends (UTC)', 'w87-taso' ),
						'value' => $row['ends_at_utc'],
					),
					array(
						'name'  => __( 'Status', 'w87-taso' ),
						'value' => $row['status'],
					),
					array(
						'name'  => __( 'Name', 'w87-taso' ),
						'value' => $row['customer_name'],
					),
					array(
						'name'  => __( 'Email', 'w87-taso' ),
						'value' => $row['customer_email'],
					),
					array(
						'name'  => __( 'Phone', 'w87-taso' ),
						'value' => $row['customer_phone'],
					),
					array(
						'name'  => __( 'Party size', 'w87-taso' ),
						'value' => (string) (int) $row['party_size'],
					),
					array(
						'name'  => __( 'Booked on (UTC)', 'w87-taso' ),
						'value' => $row['created_at_utc'],
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => count( $rows ) < self::PAGE_SIZE,
		);
	}

	/**
	 * Anonymise one batch of a customer's bookings.
	 *
	 * The booking rows stay, so schedules and capacity counts remain correct,
	 * but the name, email and phone are replaced. Anonymised rows no longer
	 * match the address, so every call reads the first batch again.
	 *
	 * @param string $email Customer email address.
	 * @param int    $page  Page number (unused, see above).
	 * @return array{items_removed:bool,items_retained:bool,messages:array,done:bool}
	 */
	public static function erase( $email, $page = 1 ) {
		global $wpdb;
		unset( $page );
		$rows    = self::rows( $email, 1 );
		$removed = false;
		foreach ( $rows as $row ) {
			// Custom table; no WordPress API covers it.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				Installer::table(),
				array(
					'customer_name'  => wp_privacy_anonymize_data( 'text', $row['customer_name'] ),
					'customer_email' => wp_privacy_anonymize_data( 'email', $row['customer_email'] ),
					'customer_phone' => '',
					'updated_at_utc' => gmdate( 'Y-m-d H:i:s' ),
				),
				array( 'id' => (int) $row['id'] ),
				array( '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			$removed = $removed || (bool) $updated;
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $rows ) < self::PAGE_SIZE,
		);
	}

	/**
	 * Suggest text for the site's privacy policy.
	 *
	 * @return void
	 */
	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'W87 Taso', 'w87-taso' ),
			'<p>' . esc_html__( 'When you book an appointment or a class, we store your name, email address, phone number (if given), party size and the booking details so we can provide the service and contact you about it. Payments are handled by our checkout and Taso does not store card details. You can ask us for a copy of this information or ask us to erase it.', 'w87-taso' ) . '</p>'
		);
	}

	/**
	 * One page of booking rows for an email address.
	 *
	 * @param string $email Email address.
	 * @param int    $page  Page number, from 1.
	 * @return array<int,array<string,string>>
	 */
	private static function rows( $email, $page ) {
		global $wpdb;
		$email = sanitize_email( $email );
		if ( '' === $email || ! self::table_exists() ) {
			return array();
		}
		$offset = max( 0, $page - 1 ) * self::PAGE_SIZE;
		$table  = Installer::table();
		// Custom table; the table name comes from $wpdb->prefix.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE customer_email = %s ORDER BY id ASC LIMIT %d OFFSET %d",
				$email,
				self::PAGE_SIZE,
				$offset
			),
			ARRAY_A
		);
		// phpcs:enable
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Whether the bookings table exists on this site.
	 *
	 * @return bool
	 */
	private static function table_exists() {
		global $wpdb;
		$table = Installer::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Title of the booked service or class.
	 *
	 * @param array $row Booking row.
	 * @return string
	 */
	private static function title( $row ) {
		$post_id = 'event' === $row['booking_type'] || (int) $row['event_id'] > 0 ? (int) $row['event_id'] : (int) $row['service_id'];
		return $post_id > 0 ? get_the_title( $post_id ) : '';
	}
}
