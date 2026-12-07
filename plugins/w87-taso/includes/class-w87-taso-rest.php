<?php
/**
 * REST routes: public (services, free times, book, cancel by token) and
 * staff (free times without limits, book for a client, change status).
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST.
 */
final class W87_Taso_Rest {

	const NS = 'w87-taso/v1';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public static function routes() {
		$open  = '__return_true';
		$staff = static function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route( self::NS, '/services', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'services' ) ) );
		register_rest_route( self::NS, '/free', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'free' ) ) );
		register_rest_route( self::NS, '/days', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'days' ) ) );
		register_rest_route( self::NS, '/staff', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'staff' ) ) );
		register_rest_route( self::NS, '/sessions', array( 'methods' => 'GET', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'sessions' ) ) );
		register_rest_route( self::NS, '/book', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'book' ) ) );
		register_rest_route( self::NS, '/cancel', array( 'methods' => 'POST', 'permission_callback' => $open, 'callback' => array( __CLASS__, 'cancel' ) ) );
		register_rest_route( self::NS, '/admin/book', array( 'methods' => 'POST', 'permission_callback' => $staff, 'callback' => array( __CLASS__, 'admin_book' ) ) );
		register_rest_route( self::NS, '/admin/free', array( 'methods' => 'GET', 'permission_callback' => $staff, 'callback' => array( __CLASS__, 'admin_free' ) ) );
	}

	/**
	 * Bookable services.
	 *
	 * @return array
	 */
	public static function services() {
		$s   = W87_Taso_Store::settings();
		$out = array();
		foreach ( W87_Taso_Store::services( true ) as $row ) {
			$out[] = array(
				'id'          => (int) $row['id'],
				'name'        => $row['name'],
				'category'    => $row['category'],
				'description' => wp_strip_all_tags( (string) $row['description'] ),
				'duration'    => (int) $row['duration'],
				'price'       => (float) $row['price'],
				'priceText'   => (float) $row['price'] > 0 ? $s['currency'] . number_format_i18n( (float) $row['price'], (float) $row['price'] == (int) $row['price'] ? 0 : 2 ) : __( 'Free', 'w87-taso' ), // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
				'image'       => $row['image_id'] ? (string) wp_get_attachment_image_url( (int) $row['image_id'], 'medium_large' ) : '',
				'kind'        => $row['kind'],
				'capacity'    => (int) $row['capacity'],
				'staff'       => array_map( 'intval', wp_list_pluck( W87_Taso_Staff::for_service( (int) $row['id'] ), 'id' ) ),
			);
		}
		return $out;
	}

	/**
	 * Practitioners people can choose.
	 *
	 * @return array
	 */
	public static function staff() {
		$out = array();
		foreach ( W87_Taso_Staff::all( true ) as $p ) {
			$out[] = array(
				'id'       => (int) $p['id'],
				'name'     => $p['name'],
				'title'    => $p['title'],
				'bio'      => $p['bio'],
				'image'    => W87_Taso_Staff::photo( $p, 'medium' ),
				'initials' => W87_Taso_Staff::initials( $p['name'] ),
				'color'    => $p['color'],
			);
		}
		return $out;
	}

	/**
	 * Time labels in the site's time format.
	 *
	 * @param string[] $times "HH:MM".
	 * @return array
	 */
	public static function labels( array $times ) {
		$out = array();
		foreach ( $times as $t ) {
			$out[ $t ] = wp_date( get_option( 'time_format' ), ( new DateTimeImmutable( '2026-01-01 ' . $t, wp_timezone() ) )->getTimestamp() );
		}
		return $out;
	}

	/**
	 * Free times for a service on a day.
	 *
	 * @param WP_REST_Request $r service, date, staff.
	 * @return array
	 */
	public static function free( $r ) {
		$t = W87_Taso_Store::free( (int) $r['service'], (string) $r['date'], 0, false, (int) $r['staff'] );
		return array(
			'times'  => $t,
			'labels' => self::labels( $t ),
		);
	}

	/**
	 * Staff: free times without notice or horizon limits.
	 *
	 * @param WP_REST_Request $r service, date, staff.
	 * @return array
	 */
	public static function admin_free( $r ) {
		$service = W87_Taso_Store::service( (int) $r['service'] );
		if ( $service && 'class' === $service['kind'] ) {
			return array( 'sessions' => self::session_list( W87_Taso_Classes::sessions( array( 'service' => (int) $service['id'], 'from' => gmdate( 'Y-m-d H:i:s' ), 'limit' => 40 ) ) ) );
		}
		$t = W87_Taso_Store::free( (int) $r['service'], (string) $r['date'], 0, true, (int) $r['staff'] );
		return array(
			'times'  => $t,
			'labels' => self::labels( $t ),
		);
	}

	/**
	 * Sessions for the form.
	 *
	 * @param array $rows Sessions.
	 * @return array
	 */
	private static function session_list( array $rows ) {
		$out = array();
		foreach ( $rows as $x ) {
			$d     = W87_Taso_Store::local( $x['starts_at'] );
			$out[] = array(
				'id'      => (int) $x['id'],
				'date'    => $d->format( 'Y-m-d' ),
				'day'     => wp_date( 'l, ' . get_option( 'date_format' ), $d->getTimestamp() ),
				'time'    => wp_date( get_option( 'time_format' ), $d->getTimestamp() ),
				'staff'   => (string) $x['staff'],
				'left'    => W87_Taso_Classes::left( $x['capacity'], $x['taken'] ),
				'seats'   => (int) $x['capacity'],
				'waiting' => (int) $x['waiting'],
			);
		}
		return $out;
	}

	/**
	 * Bookable sessions of a class.
	 *
	 * @param WP_REST_Request $r service.
	 * @return array
	 */
	public static function sessions( $r ) {
		return array( 'sessions' => self::session_list( W87_Taso_Classes::open_sessions( (int) $r['service'] ) ) );
	}

	/**
	 * Which days of a month have at least one free time.
	 *
	 * @param WP_REST_Request $r service, month (Y-m).
	 * @return array
	 */
	public static function days( $r ) {
		$month = (string) $r['month'];
		if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) || ! W87_Taso_Store::service( (int) $r['service'] ) ) {
			return array( 'days' => array() );
		}
		$out = array();
		$n   = (int) ( new DateTimeImmutable( $month . '-01', wp_timezone() ) )->format( 't' );
		for ( $d = 1; $d <= $n; $d++ ) {
			$date = $month . '-' . sprintf( '%02d', $d );
			if ( W87_Taso_Store::free( (int) $r['service'], $date, 0, false, (int) $r['staff'] ) ) {
				$out[] = $date;
			}
		}
		return array( 'days' => $out );
	}

	/**
	 * A visitor books.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function book( $r ) {
		// A field people never see: bots fill it in.
		if ( '' !== (string) $r['website'] ) {
			return new WP_Error( 'w87_taso_spam', __( 'Something went wrong. Please try again.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'w87_taso_rate_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 8 ) {
			return new WP_Error( 'w87_taso_rate', __( 'Too many booking attempts. Please try again in an hour, or contact us.', 'w87-taso' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		if ( '' === trim( (string) $r['name'] ) ) {
			return new WP_Error( 'w87_taso_name', __( 'Enter your name.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		$id = W87_Taso_Store::book(
			array(
				'service_id' => (int) $r['service'],
				'date'       => (string) $r['date'],
				'time'       => (string) $r['time'],
				'staff_id'   => (int) $r['staff'],
				'session_id' => (int) $r['session'],
				'waitlist'   => (bool) $r['waitlist'],
				'name'       => (string) $r['name'],
				'email'      => (string) $r['email'],
				'phone'      => (string) $r['phone'],
				'notes'      => (string) $r['notes'],
				'source'     => 'site',
			)
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$b = W87_Taso_Store::booking( $id );
		return array(
			'id'     => $id,
			'status' => $b['status'],
			'when'   => W87_Taso_Mail::when( $b ),
			'staff'  => (string) $b['staff'],
			'manage' => W87_Taso_Mail::manage_url( $b ),
		);
	}

	/**
	 * A client cancels with their link.
	 *
	 * @param WP_REST_Request $r token.
	 * @return array|WP_Error
	 */
	public static function cancel( $r ) {
		$b = W87_Taso_Store::booking_by_token( (string) $r['token'] );
		if ( ! $b ) {
			return new WP_Error( 'w87_taso_token', __( 'That booking link is not valid.', 'w87-taso' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $b['status'], array( 'pending', 'confirmed', 'waitlist' ), true ) || W87_Taso_Store::local( $b['starts_at'] ) < new DateTimeImmutable( 'now', wp_timezone() ) ) {
			return new WP_Error( 'w87_taso_late', __( 'This booking can no longer be cancelled online. Please contact us.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		W87_Taso_Store::set_status( (int) $b['id'], 'cancelled' );
		return array( 'status' => 'cancelled' );
	}

	/**
	 * Staff books for a client (Quick Booking).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function admin_book( $r ) {
		$client = (int) $r['client'];
		$name   = (string) $r['name'];
		$email  = (string) $r['email'];
		if ( $client ) {
			$c = W87_Taso_Store::client( $client );
			if ( $c ) {
				$name  = $c['name'];
				$email = $c['email'];
			}
		}
		$id = W87_Taso_Store::book(
			array(
				'service_id' => (int) $r['service'],
				'date'       => (string) $r['date'],
				'time'       => (string) $r['time'],
				'staff_id'   => (int) $r['staff'],
				'session_id' => (int) $r['session'],
				'waitlist'   => true,
				'name'       => $name,
				'email'      => $email,
				'phone'      => (string) $r['phone'],
				'notes'      => (string) $r['notes'],
				'source'     => 'admin',
				'status'     => 'confirmed',
			)
		);
		return is_wp_error( $id ) ? $id : array( 'id' => $id );
	}
}
