<?php
/**
 * Taso data storage setup and upgrades.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades Taso's private booking table, capabilities and stored data.
 */
final class Installer {

	/**
	 * Current database schema version. Raise it whenever install() must run again.
	 */
	const SCHEMA_VERSION = 2;

	/**
	 * Option holding the installed schema version.
	 */
	const SCHEMA_OPTION = 'w87_taso_schema_version';

	/**
	 * Option holding the address setup the rewrite rules were last built for.
	 */
	const REWRITE_OPTION = 'w87_taso_rewrite_state';

	/**
	 * Name of the bookings table for the current site.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'w87_taso_bookings';
	}

	/**
	 * Activation. On a network activation the other sites install on their
	 * next page load through maybe_upgrade().
	 *
	 * @return void
	 */
	public static function activate() {
		self::install();
	}

	/**
	 * Run install() when the stored schema is older than this code.
	 *
	 * Plugin replacement through Plugins > Upload does not fire the activation
	 * hook, so this runs on every load and costs one cached option read.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( (int) get_option( self::SCHEMA_OPTION, 0 ) < self::SCHEMA_VERSION ) {
			self::install();
		}
	}

	/**
	 * Create or update the table, grant capabilities and migrate stored data.
	 * Safe to run more than once.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		$from = (int) get_option( self::SCHEMA_OPTION, 0 );

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table           = self::table();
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
		Capabilities::grant();

		if ( $from > 0 && $from < 2 ) {
			self::migrate_prices_to_currency_units();
		}

		update_option( self::SCHEMA_OPTION, (string) self::SCHEMA_VERSION, true );
		update_option( 'w87_taso_version', W87_TASO_VERSION, false );
		// Forces sync_rewrite_rules() to rebuild addresses on this request.
		delete_option( self::REWRITE_OPTION );
		if ( did_action( 'init' ) ) {
			( new PostTypes() )->register();
			self::sync_rewrite_rules();
		}
	}

	/**
	 * Rebuild rewrite rules when the catalogue's public state or addresses change.
	 * Runs late on init, after the post types are registered.
	 *
	 * @return void
	 */
	public static function sync_rewrite_rules() {
		$state = md5( wp_json_encode( array( PostTypes::is_public(), PostTypes::slugs() ) ) );
		if ( get_option( self::REWRITE_OPTION ) === $state ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( self::REWRITE_OPTION, $state, true );
	}

	/**
	 * Taso 0.1.0 stored prices scaled by WooCommerce's display decimals. From
	 * 0.1.1 they are scaled by the currency's own minor unit. Convert each
	 * stored price once, rounding half up, and record its currency.
	 *
	 * @return void
	 */
	private static function migrate_prices_to_currency_units() {
		$old_decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : get_option( 'woocommerce_price_num_decimals', 2 );
		$old_decimals = max( 0, min( 4, (int) $old_decimals ) );
		$currency     = Money::currency();
		$exponent     = Money::exponent( $currency );

		$ids = get_posts(
			array(
				'post_type'        => array( PostTypes::SERVICE, PostTypes::EVENT ),
				'post_status'      => array_keys( get_post_stati() ),
				'numberposts'      => -1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				// One-time upgrade over a small catalogue.
				'meta_key'         => PostTypes::PRICE_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		foreach ( $ids as $post_id ) {
			if ( '' !== (string) get_post_meta( $post_id, PostTypes::CURRENCY_KEY, true ) ) {
				continue;
			}
			$amount = (int) get_post_meta( $post_id, PostTypes::PRICE_KEY, true );
			update_post_meta( $post_id, PostTypes::PRICE_KEY, Money::rescale( $amount, $old_decimals, $exponent ) );
			update_post_meta( $post_id, PostTypes::CURRENCY_KEY, $currency );
		}
	}
}
