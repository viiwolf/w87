<?php
/**
 * Taso's data: calendars (a person or a room, with its own hours),
 * services, clients and bookings, in four tables; settings in one option.
 *
 * Booking times are stored in UTC. "block" times include the service's
 * buffers and are what other bookings on the same calendar must not overlap.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Store.
 */
final class W87_Taso_Store {

	const DB_VERSION = '2';
	const SETTINGS   = 'w87_taso_settings';
	const STATUSES   = array( 'pending', 'confirmed', 'completed', 'cancelled', 'no_show', 'waitlist' );
	const BUSY       = array( 'pending', 'confirmed' );

	/**
	 * Table name.
	 *
	 * @param string $t calendars|services|clients|bookings.
	 * @return string
	 */
	public static function t( $t ) {
		global $wpdb;
		return $wpdb->prefix . 'w87_taso_' . $t;
	}

	/**
	 * Create or update tables.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		// An earlier Taso prototype made a bookings table with another shape.
		// Replace it only when it holds no rows; never touch real bookings.
		$bt = self::t( 'bookings' );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $bt ) ) === $bt // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			&& ! $wpdb->get_var( "SHOW COLUMNS FROM $bt LIKE 'block_start'" ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			&& 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $bt" ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "DROP TABLE $bt" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
			delete_option( 'w87_taso_schema_version' );
		}
		dbDelta(
			'CREATE TABLE ' . self::t( 'calendars' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL DEFAULT '',
			color varchar(7) NOT NULL DEFAULT '#c90078',
			hours longtext NULL,
			sort int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::t( 'services' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			calendar_id bigint(20) unsigned NOT NULL DEFAULT 0,
			category varchar(80) NOT NULL DEFAULT '',
			name varchar(160) NOT NULL DEFAULT '',
			description text NULL,
			duration smallint(5) unsigned NOT NULL DEFAULT 60,
			buffer_before smallint(5) unsigned NOT NULL DEFAULT 0,
			buffer_after smallint(5) unsigned NOT NULL DEFAULT 0,
			price decimal(10,2) NOT NULL DEFAULT 0.00,
			color varchar(7) NOT NULL DEFAULT '',
			image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			kind varchar(12) NOT NULL DEFAULT 'appointment',
			capacity smallint(5) unsigned NOT NULL DEFAULT 0,
			active tinyint(1) NOT NULL DEFAULT 1,
			sort int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY calendar_id (calendar_id)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::t( 'clients' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(160) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			notes text NULL,
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::t( 'bookings' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			service_id bigint(20) unsigned NOT NULL DEFAULT 0,
			calendar_id bigint(20) unsigned NOT NULL DEFAULT 0,
			staff_id bigint(20) unsigned NOT NULL DEFAULT 0,
			session_id bigint(20) unsigned NOT NULL DEFAULT 0,
			seats smallint(5) unsigned NOT NULL DEFAULT 1,
			client_id bigint(20) unsigned NOT NULL DEFAULT 0,
			starts_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			ends_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			block_start datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			block_end datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			status varchar(20) NOT NULL DEFAULT 'pending',
			price decimal(10,2) NOT NULL DEFAULT 0.00,
			notes text NULL,
			token varchar(40) NOT NULL DEFAULT '',
			source varchar(20) NOT NULL DEFAULT 'site',
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY calendar_block (calendar_id, block_start),
			KEY staff_block (staff_id, block_start),
			KEY session_id (session_id),
			KEY starts_at (starts_at),
			KEY client_id (client_id),
			KEY token (token)
			) $c;"
		);
		dbDelta( W87_Taso_Staff::schema( $c ) );
		dbDelta( W87_Taso_Classes::schema( $c ) );
		W87_Taso_Staff::add_role();
		update_option( 'w87_taso_db', self::DB_VERSION, false );
		if ( ! self::calendars() ) {
			$wpdb->insert(
				self::t( 'calendars' ),
				array(
					'name'  => __( 'Main calendar', 'w87-taso' ),
					'color' => '#c90078',
					'hours' => wp_json_encode( self::default_hours() ),
				)
			);
		}
	}

	/**
	 * Tables are there and current.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( 'w87_taso_db' ) ) {
			self::install();
		}
	}

	/**
	 * Monday to Friday 9-5, Saturday 10-2, Sunday closed. Pure.
	 *
	 * @return array
	 */
	public static function default_hours() {
		$day = array( array( '09:00', '17:00' ) );
		return array( 0 => array(), 1 => $day, 2 => $day, 3 => $day, 4 => $day, 5 => $day, 6 => array( array( '10:00', '14:00' ) ) );
	}

	/* Settings ----------------------------------------------------------- */

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::SETTINGS, array() );
		return array_merge(
			array(
				'business'     => get_bloginfo( 'name' ),
				'email'        => get_option( 'admin_email' ),
				'currency'     => '$',
				'step'         => 15,
				'notice'       => 2,
				'horizon'      => 60,
				'auto_confirm' => 1,
				'closed'       => array(),
				'banner_image' => 0,
				'start_image'  => 0,
				'policy'       => __( 'Need to change your plans? Please cancel at least 24 hours before your appointment.', 'w87-taso' ),
			),
			is_array( $s ) ? $s : array()
		);
	}

	/**
	 * Save settings (cleaned).
	 *
	 * @param array $in Input.
	 * @return void
	 */
	public static function save_settings( array $in ) {
		$closed = array();
		foreach ( preg_split( '/[\s,]+/', isset( $in['closed'] ) ? (string) $in['closed'] : '' ) as $d ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
				$closed[] = $d;
			}
		}
		update_option(
			self::SETTINGS,
			array(
				'business'     => sanitize_text_field( isset( $in['business'] ) ? $in['business'] : '' ),
				'email'        => is_email( isset( $in['email'] ) ? $in['email'] : '' ) ? sanitize_email( $in['email'] ) : get_option( 'admin_email' ),
				'currency'     => mb_substr( sanitize_text_field( isset( $in['currency'] ) ? $in['currency'] : '$' ), 0, 4 ),
				'step'         => in_array( (int) ( isset( $in['step'] ) ? $in['step'] : 15 ), array( 5, 10, 15, 20, 30, 60 ), true ) ? (int) $in['step'] : 15,
				'notice'       => max( 0, min( 168, (int) ( isset( $in['notice'] ) ? $in['notice'] : 2 ) ) ),
				'horizon'      => max( 1, min( 365, (int) ( isset( $in['horizon'] ) ? $in['horizon'] : 60 ) ) ),
				'auto_confirm' => empty( $in['auto_confirm'] ) ? 0 : 1,
				'closed'       => array_values( array_unique( $closed ) ),
				'banner_image' => absint( isset( $in['banner_image'] ) ? $in['banner_image'] : 0 ),
				'start_image'  => absint( isset( $in['start_image'] ) ? $in['start_image'] : 0 ),
				'policy'       => sanitize_textarea_field( isset( $in['policy'] ) ? $in['policy'] : '' ),
			),
			false
		);
	}

	/* Calendars and services --------------------------------------------- */

	/**
	 * All calendars.
	 *
	 * @return array[]
	 */
	public static function calendars() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::t( 'calendars' ) . ' ORDER BY sort, id', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$out = array();
		foreach ( (array) $rows as $r ) {
			$r['hours'] = json_decode( (string) $r['hours'], true );
			if ( ! is_array( $r['hours'] ) ) {
				$r['hours'] = self::default_hours();
			}
			$out[] = $r;
		}
		return $out;
	}

	/**
	 * One calendar.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function calendar( $id ) {
		foreach ( self::calendars() as $c ) {
			if ( (int) $c['id'] === (int) $id ) {
				return $c;
			}
		}
		return null;
	}

	/**
	 * Save a calendar.
	 *
	 * @param array $in Input (id for an update).
	 * @return int ID.
	 */
	public static function save_calendar( array $in ) {
		global $wpdb;
		$hours = array();
		for ( $d = 0; $d < 7; $d++ ) {
			$hours[ $d ] = array();
			foreach ( isset( $in['hours'][ $d ] ) && is_array( $in['hours'][ $d ] ) ? $in['hours'][ $d ] : array() as $r ) {
				if ( is_array( $r ) && W87_Taso_Slots::minutes( isset( $r[0] ) ? $r[0] : '' ) >= 0 && W87_Taso_Slots::minutes( isset( $r[1] ) ? $r[1] : '' ) > W87_Taso_Slots::minutes( $r[0] ) ) {
					$hours[ $d ][] = array( $r[0], $r[1] );
				}
			}
		}
		$row = array(
			'name'  => sanitize_text_field( isset( $in['name'] ) ? $in['name'] : '' ),
			'color' => sanitize_hex_color( isset( $in['color'] ) ? $in['color'] : '' ) ? sanitize_hex_color( $in['color'] ) : '#c90078',
			'hours' => wp_json_encode( $hours ),
		);
		if ( '' === $row['name'] ) {
			$row['name'] = __( 'Calendar', 'w87-taso' );
		}
		if ( ! empty( $in['id'] ) ) {
			$wpdb->update( self::t( 'calendars' ), $row, array( 'id' => (int) $in['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return (int) $in['id'];
		}
		$wpdb->insert( self::t( 'calendars' ), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	/**
	 * Services.
	 *
	 * @param bool $active_only Only bookable ones.
	 * @return array[]
	 */
	public static function services( $active_only = false ) {
		global $wpdb;
		$where = $active_only ? ' WHERE active = 1' : '';
		return (array) $wpdb->get_results( 'SELECT * FROM ' . self::t( 'services' ) . $where . ' ORDER BY category, sort, name', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * One service.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function service( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'services' ) . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		return $row ? $row : null;
	}

	/**
	 * Save a service.
	 *
	 * @param array $in Input.
	 * @return int ID.
	 */
	public static function save_service( array $in ) {
		global $wpdb;
		$cals = wp_list_pluck( self::calendars(), 'id' );
		$cal  = isset( $in['calendar_id'] ) ? (int) $in['calendar_id'] : 0;
		$row  = array(
			'calendar_id'   => in_array( (string) $cal, array_map( 'strval', $cals ), true ) ? $cal : 0,
			'category'      => sanitize_text_field( isset( $in['category'] ) ? $in['category'] : '' ),
			'name'          => sanitize_text_field( isset( $in['name'] ) ? $in['name'] : '' ),
			'description'   => wp_kses_post( isset( $in['description'] ) ? $in['description'] : '' ),
			'duration'      => max( 5, min( 720, (int) ( isset( $in['duration'] ) ? $in['duration'] : 60 ) ) ),
			'buffer_before' => max( 0, min( 240, (int) ( isset( $in['buffer_before'] ) ? $in['buffer_before'] : 0 ) ) ),
			'buffer_after'  => max( 0, min( 240, (int) ( isset( $in['buffer_after'] ) ? $in['buffer_after'] : 0 ) ) ),
			'price'         => max( 0, round( (float) ( isset( $in['price'] ) ? $in['price'] : 0 ), 2 ) ),
			'color'         => sanitize_hex_color( isset( $in['color'] ) ? $in['color'] : '' ) ? sanitize_hex_color( $in['color'] ) : '',
			'image_id'      => absint( isset( $in['image_id'] ) ? $in['image_id'] : 0 ),
			'active'        => empty( $in['active'] ) ? 0 : 1,
			'kind'          => isset( $in['kind'] ) && 'class' === $in['kind'] ? 'class' : 'appointment',
			'capacity'      => max( 0, min( 999, (int) ( isset( $in['capacity'] ) ? $in['capacity'] : 0 ) ) ),
		);
		if ( 'class' === $row['kind'] && $row['capacity'] < 1 ) {
			$row['capacity'] = 10;
		}
		if ( '' === $row['name'] ) {
			$row['name'] = __( 'Service', 'w87-taso' );
		}
		if ( ! empty( $in['id'] ) ) {
			$wpdb->update( self::t( 'services' ), $row, array( 'id' => (int) $in['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$id = (int) $in['id'];
		} else {
			$wpdb->insert( self::t( 'services' ), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$id = (int) $wpdb->insert_id;
		}
		if ( isset( $in['staff'] ) ) {
			W87_Taso_Staff::set_for_service( $id, array_filter( array_map( 'intval', (array) $in['staff'] ) ) );
		}
		return $id;
	}

	/**
	 * Sample rooms, staff, services and a weekly class, from the Shades of
	 * Healing offering. Staff are only added when there are none yet.
	 *
	 * @return int Services added.
	 */
	public static function add_samples() {
		$room = array();
		foreach (
			array(
				'float'   => array( __( 'Float room', 'w87-taso' ), '#0a2e5c' ),
				'massage' => array( __( 'Massage room', 'w87-taso' ), '#1a84ee' ),
				'studio'  => array( __( 'Treatment room', 'w87-taso' ), '#6b4c7a' ),
			) as $k => $c
		) {
			$hours = self::default_hours();
			$hours[0] = array( array( '10:00', '14:00' ) );
			$room[ $k ] = self::save_calendar(
				array(
					'name'  => $c[0],
					'color' => $c[1],
					'hours' => $hours,
				)
			);
		}
		$ids = array();
		foreach (
			array(
				'float1'  => array( 'float', 'Float', '60-Minute Float', 'A full sensory-deprivation float for deep relaxation, stress relief and physical recovery.', 60, 15, 15, 90, 'appointment', 0 ),
				'float2'  => array( 'float', 'Float', '90-Minute Deep-Dive Float', 'An extended float for deeper meditation and recovery.', 90, 15, 15, 119, 'appointment', 0 ),
				'massage' => array( 'massage', 'Massage Therapy', 'Massage Therapy (60 minutes)', 'Therapeutic massage designed to melt tension and restore balance.', 60, 15, 15, 135, 'appointment', 0 ),
				'sports'  => array( 'massage', 'Massage Therapy', 'Sports Massage', 'Outcome-focused care for athletes and active guests.', 60, 15, 15, 125, 'appointment', 0 ),
				'reiki'   => array( 'studio', 'Reiki', 'Reiki / Biofield Session', 'A gentle energy session to balance, relax and restore.', 45, 15, 15, 100, 'appointment', 0 ),
				'call'    => array( '', 'Coaching', 'Free Alignment Call', 'A relaxed 30-minute conversation about where you are and where you want to go.', 30, 0, 15, 0, 'appointment', 0 ),
				'class'   => array( 'studio', 'Classes', 'Rest & Restore', 'A small-group session of breath work, gentle movement and sound to reset your nervous system.', 75, 0, 15, 35, 'class', 10 ),
			) as $k => $v
		) {
			$ids[ $k ] = self::save_service(
				array(
					'calendar_id'   => '' !== $v[0] ? $room[ $v[0] ] : 0,
					'category'      => $v[1],
					'name'          => $v[2],
					'description'   => $v[3],
					'duration'      => $v[4],
					'buffer_before' => $v[5],
					'buffer_after'  => $v[6],
					'price'         => $v[7],
					'kind'          => $v[8],
					'capacity'      => $v[9],
					'active'        => 1,
				)
			);
		}
		if ( ! W87_Taso_Staff::all() ) {
			$day   = array( array( '09:00', '17:00' ) );
			$casey = W87_Taso_Staff::save(
				array(
					'name'     => 'Casey',
					'title'    => __( 'Reiki practitioner & wellness coach', 'w87-taso' ),
					'bio'      => __( 'Casey brings calm, grounded energy work and coaching to every session.', 'w87-taso' ),
					'color'    => '#c90078',
					'hours'    => array( 1 => $day, 2 => $day, 3 => $day, 4 => $day, 6 => array( array( '09:00', '13:00' ) ) ),
					'services' => array( $ids['reiki'], $ids['call'], $ids['class'] ),
					'notify'   => 1,
					'active'   => 1,
				)
			);
			W87_Taso_Staff::save(
				array(
					'name'     => 'Morgan',
					'title'    => __( 'Licensed massage therapist', 'w87-taso' ),
					'bio'      => __( 'Morgan focuses on therapeutic and sports massage for recovery and relief.', 'w87-taso' ),
					'color'    => '#22d3ee',
					'hours'    => array( 2 => $day, 3 => $day, 4 => $day, 5 => $day, 6 => array( array( '10:00', '14:00' ) ) ),
					'services' => array( $ids['massage'], $ids['sports'] ),
					'notify'   => 1,
					'active'   => 1,
				)
			);
			// Four Saturday sessions of the sample class, with Casey.
			$sat = new DateTimeImmutable( 'next saturday', wp_timezone() );
			W87_Taso_Classes::schedule(
				array(
					'service_id' => $ids['class'],
					'staff_id'   => $casey,
					'date'       => $sat->format( 'Y-m-d' ),
					'time'       => '10:00',
					'repeat'     => 4,
				)
			);
		}
		return count( $ids );
	}

	/* Clients ------------------------------------------------------------ */

	/**
	 * Find or create a client by email (name and phone updated if given).
	 *
	 * @param string $name  Name.
	 * @param string $email Email.
	 * @param string $phone Phone.
	 * @return int Client ID, or 0.
	 */
	public static function client_for( $name, $email, $phone = '' ) {
		global $wpdb;
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return 0;
		}
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'clients' ) . ' WHERE email = %s', $email ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$row = array_filter(
			array(
				'name'  => sanitize_text_field( $name ),
				'phone' => sanitize_text_field( $phone ),
			)
		);
		if ( $id ) {
			if ( $row ) {
				$wpdb->update( self::t( 'clients' ), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
			return $id;
		}
		$wpdb->insert( self::t( 'clients' ), array_merge( $row, array( 'email' => $email, 'created' => current_time( 'mysql', true ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	/**
	 * Clients with their booking counts.
	 *
	 * @param string $search Search.
	 * @return array[]
	 */
	public static function clients( $search = '' ) {
		global $wpdb;
		$c   = self::t( 'clients' );
		$b   = self::t( 'bookings' );
		$sql = "SELECT c.*, COUNT(b.id) AS bookings, MAX(b.starts_at) AS last_visit FROM $c c LEFT JOIN $b b ON b.client_id = c.id AND b.status <> 'cancelled'";
		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$sql .= $wpdb->prepare( ' WHERE c.name LIKE %s OR c.email LIKE %s OR c.phone LIKE %s', $like, $like, $like );
		}
		return (array) $wpdb->get_results( $sql . ' GROUP BY c.id ORDER BY c.name LIMIT 500', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * One client.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function client( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'clients' ) . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		return $row ? $row : null;
	}

	/* Bookings ----------------------------------------------------------- */

	/**
	 * Local date + "HH:MM" to UTC MySQL datetime.
	 *
	 * @param string $date Y-m-d.
	 * @param string $time HH:MM.
	 * @param int    $add  Minutes to add.
	 * @return string
	 */
	public static function utc( $date, $time, $add = 0 ) {
		$dt = new DateTimeImmutable( $date . ' ' . $time, wp_timezone() );
		if ( $add ) {
			$dt = $dt->modify( ( $add > 0 ? '+' : '' ) . (int) $add . ' minutes' );
		}
		return $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * UTC MySQL datetime to a local DateTimeImmutable.
	 *
	 * @param string $utc Datetime.
	 * @return DateTimeImmutable
	 */
	public static function local( $utc ) {
		return ( new DateTimeImmutable( (string) $utc, new DateTimeZone( 'UTC' ) ) )->setTimezone( wp_timezone() );
	}

	/**
	 * Busy blocks on one room or one person around a local day, in minutes
	 * from that day's midnight: appointments that hold the time, and class
	 * sessions.
	 *
	 * @param string            $col    calendar_id or staff_id.
	 * @param int               $id     Room or person.
	 * @param DateTimeImmutable $day    Local midnight.
	 * @param int               $ignore Booking to leave out.
	 * @param int               $skip_session Session to leave out.
	 * @return array
	 */
	public static function blocks( $col, $id, DateTimeImmutable $day, $ignore = 0, $skip_session = 0 ) {
		global $wpdb;
		$col  = 'staff_id' === $col ? 'staff_id' : 'calendar_id';
		$utc  = new DateTimeZone( 'UTC' );
		$from = $day->setTimezone( $utc )->modify( '-6 hours' )->format( 'Y-m-d H:i:s' );
		$to   = $day->modify( '+1 day' )->setTimezone( $utc )->modify( '+6 hours' )->format( 'Y-m-d H:i:s' );
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT block_start, block_end FROM ' . self::t( 'bookings' ) . " WHERE $col = %d AND session_id = 0 AND status IN ('pending','confirmed') AND id <> %d AND block_end > %s AND block_start < %s", (int) $id, (int) $ignore, $from, $to ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$rows = array_merge( $rows, (array) $wpdb->get_results( $wpdb->prepare( 'SELECT block_start, block_end FROM ' . self::t( 'sessions' ) . " WHERE $col = %d AND status = 'scheduled' AND id <> %d AND block_end > %s AND block_start < %s", (int) $id, (int) $skip_session, $from, $to ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( $rows as $r ) {
			$out[] = array( (int) round( ( self::local( $r['block_start'] )->getTimestamp() - $day->getTimestamp() ) / 60 ), (int) round( ( self::local( $r['block_end'] )->getTimestamp() - $day->getTimestamp() ) / 60 ) );
		}
		return $out;
	}

	/**
	 * Earliest bookable minute on a date for the public, or -1 when the day
	 * cannot be booked (closed, too soon, too far). Staff: 0 unless closed.
	 *
	 * @param string $date  Y-m-d.
	 * @param bool   $staff Staff booking.
	 * @return int
	 */
	public static function earliest( $date, $staff = false ) {
		$s = self::settings();
		if ( in_array( $date, (array) $s['closed'], true ) ) {
			return -1;
		}
		if ( $staff ) {
			return 0;
		}
		$tz    = wp_timezone();
		$day   = new DateTimeImmutable( $date . ' 00:00', $tz );
		$now   = new DateTimeImmutable( 'now', $tz );
		$first = $now->modify( '+' . (int) $s['notice'] . ' hours' );
		if ( $date < $first->format( 'Y-m-d' ) || $day > $now->modify( '+' . (int) $s['horizon'] . ' days' ) ) {
			return -1;
		}
		return $date === $first->format( 'Y-m-d' ) ? (int) $first->format( 'G' ) * 60 + (int) $first->format( 'i' ) : 0;
	}

	/**
	 * Free start times for an appointment service on a local date, each with
	 * the staff free then: [ 'HH:MM' => [staff ids] ]. A service with nobody
	 * assigned needs only its room ([0]). Both a free person who offers it and
	 * a free room are needed when it has both.
	 *
	 * @param int    $service_id Service.
	 * @param string $date       Y-m-d (local).
	 * @param int    $ignore     Booking to leave out (when moving it).
	 * @param bool   $staff      Staff booking: no notice or horizon limits.
	 * @param int    $who        Only this person (0 = anyone).
	 * @return array
	 */
	public static function options( $service_id, $date, $ignore = 0, $staff = false, $who = 0 ) {
		$service = self::service( $service_id );
		if ( ! $service || 'class' === $service['kind'] || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $date ) ) {
			return array();
		}
		$cal = (int) $service['calendar_id'] ? self::calendar( (int) $service['calendar_id'] ) : null;
		if ( (int) $service['calendar_id'] && ! $cal ) {
			return array();
		}
		$earliest = self::earliest( $date, $staff );
		if ( $earliest < 0 ) {
			return array();
		}
		$s       = self::settings();
		$day     = new DateTimeImmutable( $date . ' 00:00', wp_timezone() );
		$w       = (int) $day->format( 'w' );
		$room    = $cal ? W87_Taso_Slots::ranges( $cal['hours'], $w ) : null;
		$r_taken = $cal ? self::blocks( 'calendar_id', (int) $cal['id'], $day, $ignore ) : array();
		$people  = W87_Taso_Staff::for_service( (int) $service['id'] );
		$args    = array( (int) $service['duration'], (int) $service['buffer_before'], (int) $service['buffer_after'], (int) $s['step'] );
		$out     = array();
		if ( ! $people ) {
			if ( ! $cal || $who ) {
				return array();
			}
			foreach ( W87_Taso_Slots::free( $room, $args[0], $args[1], $args[2], $args[3], $r_taken, $earliest ) as $t ) {
				$out[ $t ] = array( 0 );
			}
			return $out;
		}
		foreach ( $people as $p ) {
			if ( ( $who && (int) $p['id'] !== (int) $who ) || W87_Taso_Staff::off_on( $p, $date ) ) {
				continue;
			}
			$ranges = W87_Taso_Slots::ranges( $p['hours'], $w );
			if ( null !== $room ) {
				$ranges = W87_Taso_Slots::intersect( $ranges, $room );
			}
			$taken = array_merge( $r_taken, self::blocks( 'staff_id', (int) $p['id'], $day, $ignore ) );
			foreach ( W87_Taso_Slots::free( $ranges, $args[0], $args[1], $args[2], $args[3], $taken, $earliest ) as $t ) {
				$out[ $t ][] = (int) $p['id'];
			}
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Free start times ("HH:MM") for a service on a local date.
	 *
	 * @param int    $service_id Service.
	 * @param string $date       Y-m-d (local).
	 * @param int    $ignore     Booking to leave out.
	 * @param bool   $staff      Staff booking.
	 * @param int    $who        Only this person.
	 * @return string[]
	 */
	public static function free( $service_id, $date, $ignore = 0, $staff = false, $who = 0 ) {
		return array_map( 'strval', array_keys( self::options( $service_id, $date, $ignore, $staff, $who ) ) );
	}

	/**
	 * Of several free people, the one with the fewest bookings that day, so
	 * work spreads evenly.
	 *
	 * @param int[]  $ids  Staff.
	 * @param string $date Y-m-d.
	 * @return int
	 */
	public static function least_busy( array $ids, $date ) {
		global $wpdb;
		if ( count( $ids ) < 2 ) {
			return (int) reset( $ids );
		}
		$day  = new DateTimeImmutable( $date . ' 00:00', wp_timezone() );
		$utc  = new DateTimeZone( 'UTC' );
		$best = 0;
		$min  = PHP_INT_MAX;
		foreach ( $ids as $id ) {
			$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'bookings' ) . " WHERE staff_id = %d AND status IN ('pending','confirmed') AND starts_at >= %s AND starts_at < %s", (int) $id, $day->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $day->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			if ( $n < $min ) {
				$min  = $n;
				$best = (int) $id;
			}
		}
		return $best;
	}

	/**
	 * Lock for booking (one at a time across the site, so two people cannot
	 * take the same person, room or seat).
	 *
	 * @param bool $on Take or release.
	 * @return void
	 */
	public static function lock( $on ) {
		global $wpdb;
		$wpdb->get_var( $on ? "SELECT GET_LOCK('w87_taso_book', 8)" : "SELECT RELEASE_LOCK('w87_taso_book')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Book an appointment, or a seat in a class session.
	 *
	 * @param array $in service_id, date, time, staff_id (0 = anyone), session_id (classes), name, email, phone, notes, source, status.
	 * @return int|WP_Error Booking ID.
	 */
	public static function book( array $in ) {
		global $wpdb;
		$staff_mode = 'admin' === ( isset( $in['source'] ) ? $in['source'] : '' );
		if ( ! empty( $in['session_id'] ) ) {
			return W87_Taso_Classes::book( $in, $staff_mode );
		}
		$service = self::service( isset( $in['service_id'] ) ? (int) $in['service_id'] : 0 );
		if ( ! $service || 'class' === $service['kind'] || ( ! $staff_mode && ! (int) $service['active'] ) ) {
			return new WP_Error( 'w87_taso_service', __( 'That service is not available.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		$date = isset( $in['date'] ) ? (string) $in['date'] : '';
		$time = isset( $in['time'] ) ? (string) $in['time'] : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || W87_Taso_Slots::minutes( $time ) < 0 ) {
			return new WP_Error( 'w87_taso_time', __( 'Choose a day and a time.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		$client = self::client_for( isset( $in['name'] ) ? $in['name'] : '', isset( $in['email'] ) ? $in['email'] : '', isset( $in['phone'] ) ? $in['phone'] : '' );
		if ( ! $client ) {
			return new WP_Error( 'w87_taso_email', __( 'Enter a valid email address.', 'w87-taso' ), array( 'status' => 400 ) );
		}
		$who = isset( $in['staff_id'] ) ? (int) $in['staff_id'] : 0;
		self::lock( true );
		$opts = self::options( (int) $service['id'], $date, 0, $staff_mode, $who );
		if ( ! isset( $opts[ $time ] ) ) {
			self::lock( false );
			return new WP_Error( 'w87_taso_taken', __( 'Sorry, that time was just taken. Please choose another.', 'w87-taso' ), array( 'status' => 409 ) );
		}
		$staff_id = $who ? $who : self::least_busy( array_filter( $opts[ $time ] ), $date );
		$s        = self::settings();
		$status   = isset( $in['status'] ) && in_array( $in['status'], self::STATUSES, true ) ? $in['status'] : ( $s['auto_confirm'] ? 'confirmed' : 'pending' );
		$now      = current_time( 'mysql', true );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::t( 'bookings' ),
			array(
				'service_id'  => (int) $service['id'],
				'calendar_id' => (int) $service['calendar_id'],
				'staff_id'    => (int) $staff_id,
				'client_id'   => $client,
				'starts_at'   => self::utc( $date, $time ),
				'ends_at'     => self::utc( $date, $time, (int) $service['duration'] ),
				'block_start' => self::utc( $date, $time, -(int) $service['buffer_before'] ),
				'block_end'   => self::utc( $date, $time, (int) $service['duration'] + (int) $service['buffer_after'] ),
				'status'      => $status,
				'price'       => (float) $service['price'],
				'notes'       => sanitize_textarea_field( isset( $in['notes'] ) ? $in['notes'] : '' ),
				'token'       => wp_generate_password( 32, false ),
				'source'      => $staff_mode ? 'admin' : 'site',
				'created'     => $now,
				'updated'     => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		self::lock( false );
		do_action( 'w87_taso_booked', $id );
		return $id;
	}

	/**
	 * One booking with its service and client.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function booking( $id ) {
		$rows = self::bookings( array( 'id' => (int) $id ) );
		return $rows ? $rows[0] : null;
	}

	/**
	 * Booking by its client token.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function booking_by_token( $token ) {
		if ( ! preg_match( '/^[A-Za-z0-9]{32}$/', (string) $token ) ) {
			return null;
		}
		$rows = self::bookings( array( 'token' => (string) $token ) );
		return $rows ? $rows[0] : null;
	}

	/**
	 * Bookings with service, calendar and client.
	 *
	 * @param array $q from, to (UTC), status, client, id, token, search, limit, order.
	 * @return array[]
	 */
	public static function bookings( array $q = array() ) {
		global $wpdb;
		$b     = self::t( 'bookings' );
		$s     = self::t( 'services' );
		$c     = self::t( 'clients' );
		$k     = self::t( 'calendars' );
		$where = array( '1=1' );
		if ( ! empty( $q['id'] ) ) {
			$where[] = $wpdb->prepare( 'b.id = %d', (int) $q['id'] );
		}
		if ( ! empty( $q['token'] ) ) {
			$where[] = $wpdb->prepare( 'b.token = %s', (string) $q['token'] );
		}
		if ( ! empty( $q['from'] ) ) {
			$where[] = $wpdb->prepare( 'b.starts_at >= %s', $q['from'] );
		}
		if ( ! empty( $q['to'] ) ) {
			$where[] = $wpdb->prepare( 'b.starts_at < %s', $q['to'] );
		}
		if ( ! empty( $q['status'] ) && in_array( $q['status'], self::STATUSES, true ) ) {
			$where[] = $wpdb->prepare( 'b.status = %s', $q['status'] );
		} elseif ( ! empty( $q['active'] ) ) {
			$where[] = "b.status IN ('pending','confirmed','completed')";
		}
		if ( ! empty( $q['staff'] ) ) {
			$where[] = $wpdb->prepare( 'b.staff_id = %d', (int) $q['staff'] );
		}
		if ( ! empty( $q['session'] ) ) {
			$where[] = $wpdb->prepare( 'b.session_id = %d', (int) $q['session'] );
		}
		if ( ! empty( $q['kind'] ) ) {
			$where[] = 'appointment' === $q['kind'] ? 'b.session_id = 0' : 'b.session_id > 0';
		}
		if ( ! empty( $q['client'] ) ) {
			$where[] = $wpdb->prepare( 'b.client_id = %d', (int) $q['client'] );
		}
		if ( ! empty( $q['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( $q['search'] ) . '%';
			$where[] = $wpdb->prepare( '(c.name LIKE %s OR c.email LIKE %s OR s.name LIKE %s)', $like, $like, $like );
		}
		$order = ! empty( $q['order'] ) && 'desc' === $q['order'] ? 'DESC' : 'ASC';
		$limit = ! empty( $q['limit'] ) ? (int) $q['limit'] : 500;
		$f     = self::t( 'staff' );
		$sql   = "SELECT b.*, s.name AS service, s.color AS service_color, s.image_id, s.duration, s.kind, s.category, c.name AS client, c.email, c.phone, k.name AS calendar, k.color AS calendar_color, f.name AS staff, f.color AS staff_color, f.email AS staff_email, f.notify AS staff_notify
			FROM $b b LEFT JOIN $s s ON s.id = b.service_id LEFT JOIN $c c ON c.id = b.client_id LEFT JOIN $k k ON k.id = b.calendar_id LEFT JOIN $f f ON f.id = b.staff_id
			WHERE " . implode( ' AND ', $where ) . " ORDER BY b.starts_at $order LIMIT $limit";
		return (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Change a booking's status.
	 *
	 * @param int    $id     Booking.
	 * @param string $status Status.
	 * @return bool
	 */
	public static function set_status( $id, $status ) {
		global $wpdb;
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}
		$old = self::booking( $id );
		if ( ! $old ) {
			return false;
		}
		$wpdb->update( self::t( 'bookings' ), array( 'status' => $status, 'updated' => current_time( 'mysql', true ) ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $old['status'] !== $status ) {
			do_action( 'w87_taso_status', (int) $id, $status, $old['status'] );
		}
		return true;
	}

	/**
	 * Counts for the dashboard. Real figures only.
	 *
	 * @return array
	 */
	public static function stats() {
		global $wpdb;
		$tz    = wp_timezone();
		$today = new DateTimeImmutable( 'today', $tz );
		$utc   = new DateTimeZone( 'UTC' );
		$f     = static function ( DateTimeImmutable $d ) use ( $utc ) {
			return $d->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		};
		$b     = self::t( 'bookings' );
		$count = static function ( $from, $to ) use ( $wpdb, $b ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $b WHERE status IN ('pending','confirmed','completed') AND starts_at >= %s AND starts_at < %s", $from, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		};
		$value = static function ( $from, $to ) use ( $wpdb, $b ) {
			return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(price),0) FROM $b WHERE status IN ('confirmed','completed') AND starts_at >= %s AND starts_at < %s", $from, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		};
		$now = new DateTimeImmutable( 'now', $tz );
		return array(
			'today'      => $count( $f( $today ), $f( $today->modify( '+1 day' ) ) ),
			'last_week'  => $count( $f( $today->modify( '-7 days' ) ), $f( $today->modify( '-6 days' ) ) ),
			'clients'    => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::t( 'clients' ) ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			'services'   => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::t( 'services' ) . ' WHERE active = 1' ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			'upcoming'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $b WHERE status IN ('pending','confirmed') AND starts_at >= %s", $f( $now ) ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			'pending'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $b WHERE status = 'pending' AND starts_at >= %s", $f( $now ) ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			'value30'    => $value( $f( $today->modify( '-29 days' ) ), $f( $today->modify( '+1 day' ) ) ),
			'value_prev' => $value( $f( $today->modify( '-59 days' ) ), $f( $today->modify( '-29 days' ) ) ),
		);
	}

	/**
	 * Bookings per day for the last N days (oldest first), counted by the
	 * day they were made for. Cancelled ones are left out.
	 *
	 * @param int $days Days.
	 * @return int[]
	 */
	public static function daily( $days = 30 ) {
		global $wpdb;
		$tz    = wp_timezone();
		$first = ( new DateTimeImmutable( 'today', $tz ) )->modify( '-' . ( $days - 1 ) . ' days' );
		$utc   = new DateTimeZone( 'UTC' );
		$rows  = (array) $wpdb->get_col( $wpdb->prepare( 'SELECT starts_at FROM ' . self::t( 'bookings' ) . " WHERE status IN ('pending','confirmed','completed','no_show') AND starts_at >= %s AND starts_at < %s", $first->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $first->modify( '+' . $days . ' days' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$out   = array_fill( 0, $days, 0 );
		foreach ( $rows as $r ) {
			$i = (int) floor( ( self::local( $r )->setTime( 0, 0 )->getTimestamp() - $first->getTimestamp() ) / DAY_IN_SECONDS + 0.5 );
			if ( $i >= 0 && $i < $days ) {
				++$out[ $i ];
			}
		}
		return $out;
	}

	/**
	 * Change between two figures as a whole percentage, or null. Pure.
	 *
	 * @param float $now  Now.
	 * @param float $then Before.
	 * @return int|null
	 */
	public static function change( $now, $then ) {
		return $then > 0 ? (int) round( ( $now - $then ) / $then * 100 ) : null;
	}

	/**
	 * The next time a client could book anything, looking two weeks ahead.
	 * Cached for five minutes and cleared whenever bookings change.
	 *
	 * @return array|null date, time, service, staff.
	 */
	public static function next_free() {
		$c = get_transient( 'w87_taso_next' );
		if ( is_array( $c ) ) {
			return $c['v'];
		}
		$v   = null;
		$tz  = wp_timezone();
		$svc = array_filter(
			self::services( true ),
			static function ( $s ) {
				return 'class' !== $s['kind'];
			}
		);
		for ( $i = 0; $i < 14 && ! $v && $svc; $i++ ) {
			$date = ( new DateTimeImmutable( 'today', $tz ) )->modify( '+' . $i . ' days' )->format( 'Y-m-d' );
			foreach ( $svc as $s ) {
				$o = self::options( (int) $s['id'], $date );
				if ( ! $o ) {
					continue;
				}
				$t = (string) array_keys( $o )[0];
				if ( ! $v || $t < $v['time'] ) {
					$who = array_filter( $o[ $t ] );
					$p   = 1 === count( $who ) ? W87_Taso_Staff::get( (int) reset( $who ) ) : null;
					$v   = array(
						'date'    => $date,
						'time'    => $t,
						'service' => $s['name'],
						'staff'   => $p ? $p['name'] : ( count( $who ) > 1 ? __( 'any practitioner', 'w87-taso' ) : '' ),
					);
				}
			}
		}
		set_transient( 'w87_taso_next', array( 'v' => $v ), 5 * MINUTE_IN_SECONDS );
		return $v;
	}

	/**
	 * Forget cached figures (after any booking change).
	 *
	 * @return void
	 */
	public static function flush() {
		delete_transient( 'w87_taso_next' );
	}
}
