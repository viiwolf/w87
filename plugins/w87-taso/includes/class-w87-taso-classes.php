<?php
/**
 * Classes and workshops: scheduled sessions with a set number of seats.
 * People book a seat; when a session is full they join the waitlist, and
 * the first person waiting gets the seat when someone cancels.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Classes.
 */
final class W87_Taso_Classes {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'w87_taso_status', array( __CLASS__, 'on_status' ), 5, 3 );
	}

	/**
	 * Table SQL for dbDelta.
	 *
	 * @param string $c Charset.
	 * @return string
	 */
	public static function schema( $c ) {
		return 'CREATE TABLE ' . W87_Taso_Store::t( 'sessions' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			service_id bigint(20) unsigned NOT NULL DEFAULT 0,
			staff_id bigint(20) unsigned NOT NULL DEFAULT 0,
			calendar_id bigint(20) unsigned NOT NULL DEFAULT 0,
			starts_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			ends_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			block_start datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			block_end datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			capacity smallint(5) unsigned NOT NULL DEFAULT 10,
			status varchar(20) NOT NULL DEFAULT 'scheduled',
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY starts_at (starts_at),
			KEY service_id (service_id)
			) $c;";
	}

	/**
	 * Seats left. Pure.
	 *
	 * @param int $capacity Capacity.
	 * @param int $taken    Taken.
	 * @return int
	 */
	public static function left( $capacity, $taken ) {
		return max( 0, (int) $capacity - (int) $taken );
	}

	/**
	 * Does [a, b) overlap any block? Pure.
	 *
	 * @param int   $a      Start (minutes).
	 * @param int   $b      End.
	 * @param array $blocks Blocks.
	 * @return bool
	 */
	public static function clashes( $a, $b, array $blocks ) {
		foreach ( $blocks as $t ) {
			if ( $a < $t[1] && $t[0] < $b ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Schedule sessions of a class, repeating weekly. Dates where the room or
	 * the person is already busy are skipped.
	 *
	 * @param array $in service_id, staff_id, calendar_id (default: the class's room), date, time, repeat (weeks), capacity.
	 * @return array added (int), skipped (dates).
	 */
	public static function schedule( array $in ) {
		global $wpdb;
		$service = W87_Taso_Store::service( isset( $in['service_id'] ) ? (int) $in['service_id'] : 0 );
		$date    = isset( $in['date'] ) ? (string) $in['date'] : '';
		$time    = isset( $in['time'] ) ? (string) $in['time'] : '';
		$out     = array(
			'added'   => 0,
			'skipped' => array(),
		);
		if ( ! $service || 'class' !== $service['kind'] || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || W87_Taso_Slots::minutes( $time ) < 0 ) {
			return $out;
		}
		$staff = isset( $in['staff_id'] ) ? (int) $in['staff_id'] : 0;
		$room  = isset( $in['calendar_id'] ) && '' !== $in['calendar_id'] ? (int) $in['calendar_id'] : (int) $service['calendar_id'];
		$cap   = ! empty( $in['capacity'] ) ? max( 1, min( 999, (int) $in['capacity'] ) ) : max( 1, (int) $service['capacity'] );
		$weeks = max( 1, min( 26, isset( $in['repeat'] ) ? (int) $in['repeat'] : 1 ) );
		$tz    = wp_timezone();
		$start = W87_Taso_Slots::minutes( $time );
		$a     = $start - (int) $service['buffer_before'];
		$b     = $start + (int) $service['duration'] + (int) $service['buffer_after'];
		for ( $i = 0; $i < $weeks; $i++ ) {
			$d   = ( new DateTimeImmutable( $date . ' 00:00', $tz ) )->modify( '+' . ( 7 * $i ) . ' days' );
			$ymd = $d->format( 'Y-m-d' );
			$busy = $room ? W87_Taso_Store::blocks( 'calendar_id', $room, $d ) : array();
			if ( $staff ) {
				$busy = array_merge( $busy, W87_Taso_Store::blocks( 'staff_id', $staff, $d ) );
			}
			if ( self::clashes( $a, $b, $busy ) ) {
				$out['skipped'][] = $ymd;
				continue;
			}
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				W87_Taso_Store::t( 'sessions' ),
				array(
					'service_id'  => (int) $service['id'],
					'staff_id'    => $staff,
					'calendar_id' => $room,
					'starts_at'   => W87_Taso_Store::utc( $ymd, $time ),
					'ends_at'     => W87_Taso_Store::utc( $ymd, $time, (int) $service['duration'] ),
					'block_start' => W87_Taso_Store::utc( $ymd, $time, -(int) $service['buffer_before'] ),
					'block_end'   => W87_Taso_Store::utc( $ymd, $time, (int) $service['duration'] + (int) $service['buffer_after'] ),
					'capacity'    => $cap,
					'status'      => 'scheduled',
					'created'     => current_time( 'mysql', true ),
				)
			);
			++$out['added'];
		}
		return $out;
	}

	/**
	 * Sessions with their class, person, room and seat counts.
	 *
	 * @param array $q from, to (UTC), service, staff, id, status ('scheduled' default, 'any'), order, limit.
	 * @return array[]
	 */
	public static function sessions( array $q = array() ) {
		global $wpdb;
		$x     = W87_Taso_Store::t( 'sessions' );
		$where = array( '1=1' );
		if ( ! empty( $q['id'] ) ) {
			$where[] = $wpdb->prepare( 'x.id = %d', (int) $q['id'] );
		}
		if ( empty( $q['status'] ) || 'any' !== $q['status'] ) {
			$where[] = "x.status = 'scheduled'";
		}
		if ( ! empty( $q['from'] ) ) {
			$where[] = $wpdb->prepare( 'x.starts_at >= %s', $q['from'] );
		}
		if ( ! empty( $q['to'] ) ) {
			$where[] = $wpdb->prepare( 'x.starts_at < %s', $q['to'] );
		}
		if ( ! empty( $q['service'] ) ) {
			$where[] = $wpdb->prepare( 'x.service_id = %d', (int) $q['service'] );
		}
		if ( ! empty( $q['staff'] ) ) {
			$where[] = $wpdb->prepare( 'x.staff_id = %d', (int) $q['staff'] );
		}
		$order = ! empty( $q['order'] ) && 'desc' === $q['order'] ? 'DESC' : 'ASC';
		$limit = ! empty( $q['limit'] ) ? (int) $q['limit'] : 300;
		$sql   = 'SELECT x.*, s.name AS service, s.price, s.duration, s.color AS service_color, s.image_id, s.category, s.description, f.name AS staff, f.color AS staff_color, k.name AS calendar, k.color AS calendar_color,
			(SELECT COALESCE(SUM(b.seats),0) FROM ' . W87_Taso_Store::t( 'bookings' ) . " b WHERE b.session_id = x.id AND b.status IN ('pending','confirmed','completed')) AS taken,
			(SELECT COUNT(*) FROM " . W87_Taso_Store::t( 'bookings' ) . " b WHERE b.session_id = x.id AND b.status = 'waitlist') AS waiting
			FROM $x x LEFT JOIN " . W87_Taso_Store::t( 'services' ) . ' s ON s.id = x.service_id LEFT JOIN ' . W87_Taso_Store::t( 'staff' ) . ' f ON f.id = x.staff_id LEFT JOIN ' . W87_Taso_Store::t( 'calendars' ) . ' k ON k.id = x.calendar_id
			WHERE ' . implode( ' AND ', $where ) . " ORDER BY x.starts_at $order LIMIT $limit";
		return (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * One session.
	 *
	 * @param int $id Session.
	 * @return array|null
	 */
	public static function session( $id ) {
		$r = self::sessions(
			array(
				'id'     => (int) $id,
				'status' => 'any',
			)
		);
		return $r ? $r[0] : null;
	}

	/**
	 * Sessions the public can book: inside notice and horizon.
	 *
	 * @param int $service_id Class.
	 * @return array[]
	 */
	public static function open_sessions( $service_id ) {
		$s   = W87_Taso_Store::settings();
		$now = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		$out = array();
		foreach (
			self::sessions(
				array(
					'service' => (int) $service_id,
					'from'    => $now->modify( '+' . (int) $s['notice'] . ' hours' )->format( 'Y-m-d H:i:s' ),
					'to'      => $now->modify( '+' . (int) $s['horizon'] . ' days' )->format( 'Y-m-d H:i:s' ),
				)
			) as $x
		) {
			$local = W87_Taso_Store::local( $x['starts_at'] );
			if ( in_array( $local->format( 'Y-m-d' ), (array) $s['closed'], true ) ) {
				continue;
			}
			$out[] = $x;
		}
		return $out;
	}

	/**
	 * Book a seat (or a waitlist place when full).
	 *
	 * @param array $in         session_id, name, email, phone, notes, status, waitlist (allow).
	 * @param bool  $staff_mode Staff booking.
	 * @return int|WP_Error
	 */
	public static function book( array $in, $staff_mode = false ) {
		global $wpdb;
		$x = self::session( (int) $in['session_id'] );
		if ( ! $x || 'scheduled' !== $x['status'] ) {
			return new WP_Error( 'w87_taso_session', __( 'That session is not available.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		$service = W87_Taso_Store::service( (int) $x['service_id'] );
		if ( ! $service || ( ! $staff_mode && ! (int) $service['active'] ) ) {
			return new WP_Error( 'w87_taso_service', __( 'That class is not available.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		if ( ! $staff_mode ) {
			$open = wp_list_pluck( self::open_sessions( (int) $x['service_id'] ), 'id' );
			if ( ! in_array( (string) $x['id'], array_map( 'strval', $open ), true ) ) {
				return new WP_Error( 'w87_taso_session', __( 'That session can no longer be booked online.', 'w87-taso' ), array( 'status' => 400 ) );
			}
		}
		$client = W87_Taso_Store::client_for( isset( $in['name'] ) ? $in['name'] : '', isset( $in['email'] ) ? $in['email'] : '', isset( $in['phone'] ) ? $in['phone'] : '' );
		if ( ! $client ) {
			return new WP_Error( 'w87_taso_email', __( 'Enter a valid email address.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		W87_Taso_Store::lock( true );
		$already = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . W87_Taso_Store::t( 'bookings' ) . " WHERE session_id = %d AND client_id = %d AND status IN ('pending','confirmed','waitlist')", (int) $x['id'], $client ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		if ( $already ) {
			W87_Taso_Store::lock( false );
			return new WP_Error( 'w87_taso_twice', __( 'You already have a place in this session. Check your email for the details.', 'w87-taso' ), array( 'status' => 409 ) );
		}
		$x = self::session( (int) $x['id'] );
		$s = W87_Taso_Store::settings();
		if ( self::left( $x['capacity'], $x['taken'] ) > 0 ) {
			$status = isset( $in['status'] ) && in_array( $in['status'], W87_Taso_Store::STATUSES, true ) ? $in['status'] : ( $s['auto_confirm'] ? 'confirmed' : 'pending' );
		} elseif ( ! empty( $in['waitlist'] ) ) {
			$status = 'waitlist';
		} else {
			W87_Taso_Store::lock( false );
			return new WP_Error( 'w87_taso_full', __( 'Sorry, this session just filled up. You can join the waitlist.', 'w87-taso' ), array( 'status' => 409 ) );
		}
		$now = current_time( 'mysql', true );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			W87_Taso_Store::t( 'bookings' ),
			array(
				'service_id'  => (int) $x['service_id'],
				'calendar_id' => (int) $x['calendar_id'],
				'staff_id'    => (int) $x['staff_id'],
				'session_id'  => (int) $x['id'],
				'seats'       => 1,
				'client_id'   => $client,
				'starts_at'   => $x['starts_at'],
				'ends_at'     => $x['ends_at'],
				'block_start' => $x['block_start'],
				'block_end'   => $x['block_end'],
				'status'      => $status,
				'price'       => (float) $x['price'],
				'notes'       => sanitize_textarea_field( isset( $in['notes'] ) ? $in['notes'] : '' ),
				'token'       => wp_generate_password( 32, false ),
				'source'      => $staff_mode ? 'admin' : 'site',
				'created'     => $now,
				'updated'     => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		W87_Taso_Store::lock( false );
		do_action( 'w87_taso_booked', $id );
		return $id;
	}

	/**
	 * When a seat frees up, give it to the first person on the waitlist.
	 *
	 * @param int    $id  Booking.
	 * @param string $new New status.
	 * @param string $old Old status.
	 * @return void
	 */
	public static function on_status( $id, $new, $old ) {
		if ( in_array( $new, array( 'pending', 'confirmed', 'completed', 'waitlist' ), true ) || ! in_array( $old, array( 'pending', 'confirmed' ), true ) ) {
			return;
		}
		$b = W87_Taso_Store::booking( $id );
		if ( $b && (int) $b['session_id'] ) {
			self::promote( (int) $b['session_id'] );
		}
	}

	/**
	 * Fill free seats from the waitlist, oldest first.
	 *
	 * @param int $session_id Session.
	 * @return int People promoted.
	 */
	public static function promote( $session_id ) {
		global $wpdb;
		$x = self::session( $session_id );
		if ( ! $x || 'scheduled' !== $x['status'] || W87_Taso_Store::local( $x['starts_at'] ) < new DateTimeImmutable( 'now', wp_timezone() ) ) {
			return 0;
		}
		$n    = 0;
		$free = self::left( $x['capacity'], $x['taken'] );
		while ( $free > 0 ) {
			$next = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . W87_Taso_Store::t( 'bookings' ) . " WHERE session_id = %d AND status = 'waitlist' ORDER BY created, id LIMIT 1", (int) $session_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			if ( ! $next ) {
				break;
			}
			W87_Taso_Store::set_status( $next, 'confirmed' );
			--$free;
			++$n;
		}
		return $n;
	}

	/**
	 * Cancel a whole session: everyone booked or waiting is told.
	 *
	 * @param int $id Session.
	 * @return int Bookings cancelled.
	 */
	public static function cancel_session( $id ) {
		global $wpdb;
		$wpdb->update( W87_Taso_Store::t( 'sessions' ), array( 'status' => 'cancelled' ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$n = 0;
		foreach (
			W87_Taso_Store::bookings(
				array(
					'session' => (int) $id,
					'limit'   => 1000,
				)
			) as $b
		) {
			if ( in_array( $b['status'], array( 'pending', 'confirmed', 'waitlist' ), true ) ) {
				W87_Taso_Store::set_status( (int) $b['id'], 'cancelled' );
				++$n;
			}
		}
		return $n;
	}
}
