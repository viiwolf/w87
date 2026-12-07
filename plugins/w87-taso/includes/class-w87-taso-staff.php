<?php
/**
 * Staff: the practitioners people book. Each has their own weekly hours,
 * time off, the services they offer and, if wanted, a WordPress login that
 * shows only their own schedule.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Staff.
 */
final class W87_Taso_Staff {

	const ROLE = 'w87_taso_staff';
	const CAP  = 'w87_taso_staff';

	/**
	 * Table SQL for dbDelta.
	 *
	 * @param string $c Charset.
	 * @return string
	 */
	public static function schema( $c ) {
		return 'CREATE TABLE ' . W87_Taso_Store::t( 'staff' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL DEFAULT '',
			title varchar(120) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			bio text NULL,
			image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			color varchar(7) NOT NULL DEFAULT '#7751aa',
			hours longtext NULL,
			services longtext NULL,
			off longtext NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			notify tinyint(1) NOT NULL DEFAULT 1,
			active tinyint(1) NOT NULL DEFAULT 1,
			sort int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY user_id (user_id)
			) $c;";
	}

	/**
	 * The staff role (reads its own schedule only).
	 *
	 * @return void
	 */
	public static function add_role() {
		if ( ! get_role( self::ROLE ) ) {
			add_role(
				self::ROLE,
				__( 'Taso Staff', 'w87-taso' ),
				array(
					'read'    => true,
					self::CAP => true,
				)
			);
		}
	}

	/**
	 * Decode a row.
	 *
	 * @param array $r Row.
	 * @return array
	 */
	private static function decode( array $r ) {
		$h          = json_decode( (string) $r['hours'], true );
		$r['hours'] = is_array( $h ) ? $h : W87_Taso_Store::default_hours();
		$s          = json_decode( (string) $r['services'], true );
		$r['services'] = is_array( $s ) ? array_values( array_map( 'intval', $s ) ) : array();
		$o          = json_decode( (string) $r['off'], true );
		$r['off']   = is_array( $o ) ? $o : array();
		return $r;
	}

	/**
	 * All staff.
	 *
	 * @param bool $active_only Only active.
	 * @return array[]
	 */
	public static function all( $active_only = false ) {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . W87_Taso_Store::t( 'staff' ) . ( $active_only ? ' WHERE active = 1' : '' ) . ' ORDER BY sort, name', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[] = self::decode( $r );
		}
		return $out;
	}

	/**
	 * One person.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		foreach ( self::all() as $s ) {
			if ( (int) $s['id'] === (int) $id ) {
				return $s;
			}
		}
		return null;
	}

	/**
	 * The staff row linked to a WordPress user.
	 *
	 * @param int $user_id User.
	 * @return array|null
	 */
	public static function for_user( $user_id ) {
		if ( ! $user_id ) {
			return null;
		}
		foreach ( self::all() as $s ) {
			if ( (int) $s['user_id'] === (int) $user_id ) {
				return $s;
			}
		}
		return null;
	}

	/**
	 * Active staff who offer a service.
	 *
	 * @param int $service_id Service.
	 * @return array[]
	 */
	public static function for_service( $service_id ) {
		return array_values(
			array_filter(
				self::all( true ),
				static function ( $s ) use ( $service_id ) {
					return in_array( (int) $service_id, $s['services'], true );
				}
			)
		);
	}

	/**
	 * Set who offers a service (from the service screen).
	 *
	 * @param int   $service_id Service.
	 * @param int[] $ids        Staff IDs.
	 * @return void
	 */
	public static function set_for_service( $service_id, array $ids ) {
		global $wpdb;
		$ids = array_map( 'intval', $ids );
		foreach ( self::all() as $s ) {
			$has  = in_array( (int) $service_id, $s['services'], true );
			$want = in_array( (int) $s['id'], $ids, true );
			if ( $has === $want ) {
				continue;
			}
			$list = $want ? array_merge( $s['services'], array( (int) $service_id ) ) : array_diff( $s['services'], array( (int) $service_id ) );
			$wpdb->update( W87_Taso_Store::t( 'staff' ), array( 'services' => wp_json_encode( array_values( array_unique( $list ) ) ) ), array( 'id' => (int) $s['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/**
	 * Is this person off on a date? Pure.
	 *
	 * @param array  $s    Staff.
	 * @param string $date Y-m-d.
	 * @return bool
	 */
	public static function off_on( array $s, $date ) {
		foreach ( (array) $s['off'] as $o ) {
			if ( isset( $o[0], $o[1] ) && $date >= $o[0] && $date <= $o[1] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Clean time off from form rows [[from, to, note], ...]. Pure.
	 *
	 * @param mixed $rows Rows.
	 * @return array
	 */
	public static function clean_off( $rows ) {
		$out = array();
		foreach ( is_array( $rows ) ? $rows : array() as $r ) {
			$a = isset( $r[0] ) ? (string) $r[0] : '';
			$b = isset( $r[1] ) && '' !== $r[1] ? (string) $r[1] : $a;
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $a ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $b ) ) {
				continue;
			}
			if ( $b < $a ) {
				list( $a, $b ) = array( $b, $a );
			}
			$out[] = array( $a, $b, isset( $r[2] ) ? sanitize_text_field( (string) $r[2] ) : '' );
		}
		usort(
			$out,
			static function ( $x, $y ) {
				return strcmp( $x[0], $y[0] );
			}
		);
		return $out;
	}

	/**
	 * Save a person.
	 *
	 * @param array $in Input.
	 * @return int ID.
	 */
	public static function save( array $in ) {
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
		$email = sanitize_email( isset( $in['email'] ) ? $in['email'] : '' );
		$row   = array(
			'name'     => sanitize_text_field( isset( $in['name'] ) ? $in['name'] : '' ),
			'title'    => sanitize_text_field( isset( $in['title'] ) ? $in['title'] : '' ),
			'email'    => is_email( $email ) ? $email : '',
			'phone'    => sanitize_text_field( isset( $in['phone'] ) ? $in['phone'] : '' ),
			'bio'      => sanitize_textarea_field( isset( $in['bio'] ) ? $in['bio'] : '' ),
			'image_id' => absint( isset( $in['image_id'] ) ? $in['image_id'] : 0 ),
			'color'    => sanitize_hex_color( isset( $in['color'] ) ? $in['color'] : '' ) ? sanitize_hex_color( $in['color'] ) : '#7751aa',
			'hours'    => wp_json_encode( isset( $in['hours'] ) ? $hours : W87_Taso_Store::default_hours() ),
			'services' => wp_json_encode( array_values( array_unique( array_map( 'intval', isset( $in['services'] ) ? (array) $in['services'] : array() ) ) ) ),
			'off'      => wp_json_encode( self::clean_off( isset( $in['off'] ) ? $in['off'] : array() ) ),
			'notify'   => empty( $in['notify'] ) ? 0 : 1,
			'active'   => empty( $in['active'] ) ? 0 : 1,
		);
		if ( '' === $row['name'] ) {
			$row['name'] = __( 'Staff member', 'w87-taso' );
		}
		if ( ! empty( $in['id'] ) ) {
			$wpdb->update( W87_Taso_Store::t( 'staff' ), $row, array( 'id' => (int) $in['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return (int) $in['id'];
		}
		$wpdb->insert( W87_Taso_Store::t( 'staff' ), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	/**
	 * Give a person a login that shows their own schedule. Links an existing
	 * account with the same email, or creates one and emails them a link to
	 * set their password.
	 *
	 * @param int $id Staff.
	 * @return true|WP_Error
	 */
	public static function give_login( $id ) {
		global $wpdb;
		$s = self::get( $id );
		if ( ! $s || ! is_email( $s['email'] ) ) {
			return new WP_Error( 'w87_taso_email', __( 'Add an email address first.', 'w87-taso' ) );
		}
		$user = get_user_by( 'email', $s['email'] );
		if ( $user ) {
			if ( ! user_can( $user, 'manage_options' ) && ! user_can( $user, self::CAP ) ) {
				$user->add_role( self::ROLE );
			}
			$uid = (int) $user->ID;
		} else {
			$login = sanitize_user( strtolower( strtok( $s['email'], '@' ) ), true );
			while ( '' === $login || username_exists( $login ) ) {
				$login = sanitize_user( strtolower( strtok( $s['email'], '@' ) ), true ) . wp_rand( 10, 999 );
			}
			$uid = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $s['email'],
					'user_pass'    => wp_generate_password( 24 ),
					'display_name' => $s['name'],
					'first_name'   => strtok( $s['name'], ' ' ),
					'role'         => self::ROLE,
				)
			);
			if ( is_wp_error( $uid ) ) {
				return $uid;
			}
			wp_new_user_notification( $uid, null, 'user' );
		}
		$wpdb->update( W87_Taso_Store::t( 'staff' ), array( 'user_id' => $uid ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return true;
	}

	/**
	 * Take the login's Taso access away (the account itself stays).
	 *
	 * @param int $id Staff.
	 * @return void
	 */
	public static function remove_login( $id ) {
		global $wpdb;
		$s = self::get( $id );
		if ( ! $s || ! $s['user_id'] ) {
			return;
		}
		$user = get_user_by( 'id', (int) $s['user_id'] );
		if ( $user ) {
			$user->remove_role( self::ROLE );
			if ( ! $user->roles ) {
				$user->set_role( 'subscriber' );
			}
		}
		$wpdb->update( W87_Taso_Store::t( 'staff' ), array( 'user_id' => 0 ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Photo URL.
	 *
	 * @param array  $s    Staff.
	 * @param string $size Size.
	 * @return string
	 */
	public static function photo( array $s, $size = 'thumbnail' ) {
		return $s['image_id'] ? (string) wp_get_attachment_image_url( (int) $s['image_id'], $size ) : '';
	}

	/**
	 * Initials. Pure.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function initials( $name ) {
		$out = '';
		foreach ( preg_split( '/\s+/', trim( (string) $name ) ) as $w ) {
			if ( '' !== $w && strlen( $out ) < 2 && preg_match( '/^\p{L}/u', $w ) ) {
				$out .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
			}
		}
		return $out;
	}
}
