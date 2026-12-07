<?php
/**
 * Taso screens for people and time: Staff, Classes, the week and day
 * Calendar, My Schedule (for staff logins), and the dashboard's
 * "Needs a look" and "Team today" cards.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Staff, classes and calendar screens.
 */
final class W87_Taso_Admin_Team {

	/**
	 * Photo or initials.
	 *
	 * @param array  $p    Staff.
	 * @param string $size CSS size class.
	 * @return string
	 */
	public static function face( array $p, $size = '' ) {
		$img = W87_Taso_Staff::photo( $p );
		return $img ? '<img class="t-face ' . esc_attr( $size ) . '" src="' . esc_url( $img ) . '" alt="">' : '<span class="t-face ' . esc_attr( $size ) . '" style="--c:' . esc_attr( $p['color'] ) . '">' . esc_html( W87_Taso_Staff::initials( $p['name'] ) ) . '</span>';
	}

	/**
	 * Weekly hours editor.
	 *
	 * @param array $hours Hours by weekday.
	 * @return string
	 */
	public static function hours_editor( array $hours ) {
		$out = '<div class="t-hours is-wide"><span>' . esc_html__( 'Weekly hours', 'w87-taso' ) . '</span>';
		foreach ( array( 1, 2, 3, 4, 5, 6, 0 ) as $d ) {
			$r    = isset( $hours[ $d ] ) ? (array) $hours[ $d ] : array();
			$out .= '<div class="t-day"><strong>' . esc_html( wp_date( 'l', gmmktime( 12, 0, 0, 1, 1 + (int) $d, 2023 ) ) ) . '</strong><div data-taso-ranges="' . (int) $d . '">';
			foreach ( $r as $i => $range ) {
				$out .= '<span class="t-range"><input type="time" name="hours[' . (int) $d . '][' . (int) $i . '][0]" value="' . esc_attr( $range[0] ) . '"> – <input type="time" name="hours[' . (int) $d . '][' . (int) $i . '][1]" value="' . esc_attr( $range[1] ) . '"><button type="button" data-taso-del aria-label="' . esc_attr__( 'Remove', 'w87-taso' ) . '">×</button></span>';
			}
			$out .= '</div><button type="button" class="t-mini" data-taso-add="' . (int) $d . '">+ ' . esc_html__( 'Hours', 'w87-taso' ) . '</button>' . ( $r ? '' : '<em>' . esc_html__( 'Not working', 'w87-taso' ) . '</em>' ) . '</div>';
		}
		return $out . '</div>';
	}

	/**
	 * Is this person working on a date (hours that weekday, not off)?
	 *
	 * @param array  $p    Staff.
	 * @param string $date Y-m-d.
	 * @return bool
	 */
	public static function working( array $p, $date ) {
		return ! W87_Taso_Staff::off_on( $p, $date ) && (bool) W87_Taso_Slots::ranges( $p['hours'], (int) ( new DateTimeImmutable( $date, wp_timezone() ) )->format( 'w' ) );
	}

	/* Dashboard cards ---------------------------------------------------- */

	/**
	 * "Needs a look": requests waiting for you and classes nearly full.
	 *
	 * @return string
	 */
	public static function needs_look() {
		$utc     = new DateTimeZone( 'UTC' );
		$now     = ( new DateTimeImmutable( 'now', $utc ) )->format( 'Y-m-d H:i:s' );
		$pending = W87_Taso_Store::bookings(
			array(
				'status' => 'pending',
				'from'   => $now,
				'limit'  => 4,
			)
		);
		$classes = array_filter(
			W87_Taso_Classes::sessions(
				array(
					'from' => $now,
					'to'   => gmdate( 'Y-m-d H:i:s', time() + 14 * DAY_IN_SECONDS ),
				)
			),
			static function ( $x ) {
				return (int) $x['waiting'] > 0 || W87_Taso_Classes::left( $x['capacity'], $x['taken'] ) <= 2;
			}
		);
		$out = '<section class="t-card t-look"><header><h2>' . W87_Taso_Admin::icon( 'flag' ) . esc_html__( 'Needs a Look', 'w87-taso' ) . '</h2></header>';
		if ( ! $pending && ! $classes ) {
			return $out . '<p class="t-empty">' . esc_html__( 'All clear. Nothing is waiting for you.', 'w87-taso' ) . '</p></section>';
		}
		foreach ( $pending as $b ) {
			$out .= '<a class="t-row" href="' . esc_url( W87_Taso_Admin::url( 'bookings', array( 'booking' => (int) $b['id'] ) ) ) . '"><span class="t-thumb" style="--c:#fbbf24">' . W87_Taso_Admin::icon( 'clock' ) . '</span><span><strong>' . esc_html__( 'Booking request', 'w87-taso' ) . '</strong><small>' . esc_html( $b['client'] . ' · ' . $b['service'] . ' · ' . W87_Taso_Mail::when( $b ) ) . '</small></span><i>›</i></a>';
		}
		foreach ( array_slice( $classes, 0, 3 ) as $x ) {
			$left  = W87_Taso_Classes::left( $x['capacity'], $x['taken'] );
			$what  = $left ? sprintf( /* translators: %d: seats. */ _n( '%d seat left', '%d seats left', $left, 'w87-taso' ), $left ) : __( 'Full', 'w87-taso' );
			$what .= (int) $x['waiting'] ? ' · ' . sprintf( /* translators: %d: people. */ _n( '%d waiting', '%d waiting', (int) $x['waiting'], 'w87-taso' ), (int) $x['waiting'] ) : '';
			$out  .= '<a class="t-row" href="' . esc_url( W87_Taso_Admin::url( 'classes', array( 'session' => (int) $x['id'] ) ) ) . '"><span class="t-thumb" style="--c:#c90078">' . W87_Taso_Admin::icon( 'users' ) . '</span><span><strong>' . esc_html( $x['service'] . ': ' . $what ) . '</strong><small>' . esc_html( wp_date( 'D, M j · ' . get_option( 'time_format' ), W87_Taso_Store::local( $x['starts_at'] )->getTimestamp() ) ) . '</small></span><i>›</i></a>';
		}
		return $out . '</section>';
	}

	/**
	 * Who is working today and how full their day is.
	 *
	 * @return string
	 */
	public static function team_today() {
		$team = W87_Taso_Staff::all( true );
		if ( ! $team ) {
			return '<section class="t-card t-team"><header><h2>' . W87_Taso_Admin::icon( 'user' ) . esc_html__( 'Team Today', 'w87-taso' ) . '</h2></header><p class="t-empty">' . esc_html__( 'Add your practitioners so clients can choose who they see.', 'w87-taso' ) . ' <a href="' . esc_url( W87_Taso_Admin::url( 'staff', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add staff', 'w87-taso' ) . '</a></p></section>';
		}
		$tz    = wp_timezone();
		$utc   = new DateTimeZone( 'UTC' );
		$today = new DateTimeImmutable( 'today', $tz );
		$rows  = W87_Taso_Store::bookings(
			array(
				'from'   => $today->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'to'     => $today->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'active' => true,
			)
		);
		$count = array();
		foreach ( $rows as $b ) {
			$count[ $b['staff_id'] ] = isset( $count[ $b['staff_id'] ] ) ? $count[ $b['staff_id'] ] + 1 : 1;
		}
		$out = '<section class="t-card t-team"><header><h2>' . W87_Taso_Admin::icon( 'user' ) . esc_html__( 'Team Today', 'w87-taso' ) . '</h2><a href="' . esc_url( W87_Taso_Admin::url( 'calendar', array( 'view' => 'day' ) ) ) . '">' . esc_html__( 'Day view', 'w87-taso' ) . ' →</a></header>';
		foreach ( $team as $p ) {
			$n    = isset( $count[ $p['id'] ] ) ? $count[ $p['id'] ] : 0;
			$on   = self::working( $p, $today->format( 'Y-m-d' ) );
			$out .= '<a class="t-row" href="' . esc_url( W87_Taso_Admin::url( 'calendar', array( 'view' => 'day', 'staff' => (int) $p['id'] ) ) ) . '">' . self::face( $p ) . '<span><strong>' . esc_html( $p['name'] ) . '</strong><small>' . esc_html( $on ? sprintf( /* translators: %d: bookings. */ _n( '%d booking today', '%d bookings today', $n, 'w87-taso' ), $n ) : ( W87_Taso_Staff::off_on( $p, $today->format( 'Y-m-d' ) ) ? __( 'Time off', 'w87-taso' ) : __( 'Not working today', 'w87-taso' ) ) ) . '</small></span><i class="t-onoff' . ( $on ? ' is-on' : '' ) . '"></i></a>';
		}
		return $out . '</section>';
	}

	/* Staff -------------------------------------------------------------- */

	/**
	 * Staff list, or one person.
	 *
	 * @return void
	 */
	public static function staff() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		W87_Taso_Admin::open( __( 'Staff', 'w87-taso' ), __( 'Your practitioners: their hours, time off and what they offer.', 'w87-taso' ) );
		if ( '' !== $edit ) {
			self::staff_edit( 'new' === $edit ? null : W87_Taso_Staff::get( (int) $edit ) );
			echo '</div>';
			return;
		}
		$team  = W87_Taso_Staff::all();
		$today = wp_date( 'Y-m-d' );
		echo '<section class="t-card"><header><h2>' . esc_html__( 'Staff', 'w87-taso' ) . ' <small>' . esc_html( number_format_i18n( count( $team ) ) ) . '</small></h2><a class="t-btn is-pink" href="' . esc_url( W87_Taso_Admin::url( 'staff', array( 'edit' => 'new' ) ) ) . '">+ ' . esc_html__( 'Add staff', 'w87-taso' ) . '</a></header>';
		if ( ! $team ) {
			echo '<p class="t-empty">' . esc_html__( 'No staff yet. Add the people clients book with; each gets their own hours, time off and services.', 'w87-taso' ) . '</p>';
		}
		echo '<div class="t-people">';
		foreach ( $team as $p ) {
			$days = array();
			foreach ( array( 1, 2, 3, 4, 5, 6, 0 ) as $d ) {
				if ( ! empty( $p['hours'][ $d ] ) ) {
					$days[] = wp_date( 'D', gmmktime( 12, 0, 0, 1, 1 + (int) $d, 2023 ) );
				}
			}
			$names = array();
			foreach ( $p['services'] as $sid ) {
				$sv = W87_Taso_Store::service( $sid );
				if ( $sv ) {
					$names[] = $sv['name'];
				}
			}
			$off = '';
			foreach ( $p['off'] as $o ) {
				if ( $o[1] >= $today ) {
					$off = $o[0] === $o[1] ? wp_date( 'M j', strtotime( $o[0] ) ) : wp_date( 'M j', strtotime( $o[0] ) ) . ' – ' . wp_date( 'M j', strtotime( $o[1] ) );
					break;
				}
			}
			echo '<a class="t-person' . ( $p['active'] ? '' : ' is-off' ) . '" style="--c:' . esc_attr( $p['color'] ) . '" href="' . esc_url( W87_Taso_Admin::url( 'staff', array( 'edit' => (int) $p['id'] ) ) ) . '">' . self::face( $p, 'is-lg' ) . // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
				'<strong>' . esc_html( $p['name'] ) . '</strong>' . ( '' !== $p['title'] ? '<small>' . esc_html( $p['title'] ) . '</small>' : '' ) .
				'<span>' . esc_html( $days ? implode( ' · ', $days ) : __( 'No hours set', 'w87-taso' ) ) . '</span>' .
				'<span>' . esc_html( $names ? implode( ', ', $names ) : __( 'No services yet', 'w87-taso' ) ) . '</span>' .
				( '' !== $off ? '<em>' . esc_html( sprintf( /* translators: %s: dates. */ __( 'Off %s', 'w87-taso' ), $off ) ) . '</em>' : '' ) .
				( $p['user_id'] ? '<b class="t-pill is-confirmed">' . esc_html__( 'Has a login', 'w87-taso' ) . '</b>' : '' ) .
				( $p['active'] ? '' : '<b class="t-pill">' . esc_html__( 'Inactive', 'w87-taso' ) . '</b>' ) . '</a>';
		}
		echo '</div></section></div>';
	}

	/**
	 * Edit one person.
	 *
	 * @param array|null $p Staff, or null for new.
	 * @return void
	 */
	private static function staff_edit( $p ) {
		$v   = static function ( $k, $d = '' ) use ( $p ) {
			return $p && isset( $p[ $k ] ) ? $p[ $k ] : $d;
		};
		$img = $p ? W87_Taso_Staff::photo( $p, 'medium' ) : '';
		echo '<section class="t-card t-detail"><header><h2>' . ( $p ? self::face( $p ) : '' ) . esc_html( $p ? $p['name'] : __( 'New staff member', 'w87-taso' ) ) . '</h2><a href="' . esc_url( W87_Taso_Admin::url( 'staff' ) ) . '">← ' . esc_html__( 'All staff', 'w87-taso' ) . '</a></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-formgrid">' . W87_Taso_Admin::form( 'staff' ) . '<input type="hidden" name="id" value="' . esc_attr( $v( 'id' ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		echo '<label><span>' . esc_html__( 'Name', 'w87-taso' ) . '</span><input name="name" required value="' . esc_attr( $v( 'name' ) ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Title (shown to clients)', 'w87-taso' ) . '</span><input name="title" value="' . esc_attr( $v( 'title' ) ) . '" placeholder="' . esc_attr__( 'Licensed massage therapist', 'w87-taso' ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Email', 'w87-taso' ) . '</span><input type="email" name="email" value="' . esc_attr( $v( 'email' ) ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Phone', 'w87-taso' ) . '</span><input name="phone" value="' . esc_attr( $v( 'phone' ) ) . '"></label>';
		echo '<label class="is-wide"><span>' . esc_html__( 'Short bio (shown to clients)', 'w87-taso' ) . '</span><textarea name="bio" rows="3">' . esc_textarea( (string) $v( 'bio' ) ) . '</textarea></label>';
		echo '<div class="t-image"><span>' . esc_html__( 'Photo', 'w87-taso' ) . '</span><input type="hidden" name="image_id" value="' . esc_attr( $v( 'image_id', 0 ) ) . '" data-taso-image>' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : '' ) . '<button type="button" class="t-btn" data-taso-pick>' . esc_html__( 'Choose photo', 'w87-taso' ) . '</button></div>';
		echo '<label><span>' . esc_html__( 'Colour (calendar)', 'w87-taso' ) . '</span><input type="color" name="color" value="' . esc_attr( $v( 'color', '#7751aa' ) ) . '"></label>';
		echo '<fieldset class="t-pick is-wide"><legend>' . esc_html__( 'Services they offer', 'w87-taso' ) . '</legend>';
		$mine = (array) $v( 'services', array() );
		foreach ( W87_Taso_Store::services() as $s ) {
			echo '<label class="t-check"><input type="checkbox" name="services[]" value="' . (int) $s['id'] . '"' . checked( in_array( (int) $s['id'], $mine, true ), true, false ) . '> ' . esc_html( $s['name'] ) . ( 'class' === $s['kind'] ? ' <small>(' . esc_html__( 'class', 'w87-taso' ) . ')</small>' : '' ) . '</label>';
		}
		echo '</fieldset>';
		echo self::hours_editor( $p ? $p['hours'] : W87_Taso_Store::default_hours() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		echo '<div class="t-off is-wide"><span>' . esc_html__( 'Time off', 'w87-taso' ) . '</span><div data-taso-offs>';
		foreach ( (array) $v( 'off', array() ) as $i => $o ) {
			echo self::off_row( $i, $o ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		}
		echo '</div><button type="button" class="t-mini" data-taso-addoff>+ ' . esc_html__( 'Time off', 'w87-taso' ) . '</button><template data-taso-offrow>' . self::off_row( '__i__', array( '', '', '' ) ) . '</template></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		echo '<label class="t-check is-wide"><input type="checkbox" name="notify" value="1"' . checked( ! $p || (int) $v( 'notify' ), true, false ) . '> ' . esc_html__( 'Email them when they are booked or a booking is cancelled', 'w87-taso' ) . '</label>';
		echo '<label class="t-check is-wide"><input type="checkbox" name="active" value="1"' . checked( ! $p || (int) $v( 'active' ), true, false ) . '> ' . esc_html__( 'Active (can be booked)', 'w87-taso' ) . '</label>';
		if ( ! $p || ! $p['user_id'] ) {
			echo '<label class="t-check is-wide"><input type="checkbox" name="give_login" value="1"> ' . esc_html__( 'Give them a login to see their own schedule (they get an email to set a password; they see nothing else in WordPress)', 'w87-taso' ) . '</label>';
		}
		echo '<button class="t-btn is-pink">' . esc_html__( 'Save', 'w87-taso' ) . '</button></form>';
		if ( $p && $p['user_id'] ) {
			$u = get_user_by( 'id', (int) $p['user_id'] );
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-login">' . W87_Taso_Admin::form( 'staff_logout' ) . '<input type="hidden" name="id" value="' . (int) $p['id'] . '"><p>' . esc_html( sprintf( /* translators: %s: username. */ __( 'Login: %s. They see My Schedule only.', 'w87-taso' ), $u ? $u->user_login : '?' ) ) . ' <button class="t-mini is-cancelled" data-taso-confirm="' . esc_attr__( 'Yes, remove their access', 'w87-taso' ) . '">' . esc_html__( 'Remove access', 'w87-taso' ) . '</button></p></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</section>';
	}

	/**
	 * One time-off row.
	 *
	 * @param int|string $i Index.
	 * @param array      $o [from, to, note].
	 * @return string
	 */
	private static function off_row( $i, array $o ) {
		$n = 'off[' . esc_attr( $i ) . ']';
		return '<span class="t-range"><input type="date" name="' . $n . '[0]" value="' . esc_attr( $o[0] ) . '"> – <input type="date" name="' . $n . '[1]" value="' . esc_attr( $o[1] ) . '"><input name="' . $n . '[2]" value="' . esc_attr( isset( $o[2] ) ? $o[2] : '' ) . '" placeholder="' . esc_attr__( 'Note (holiday, training…)', 'w87-taso' ) . '"><button type="button" data-taso-del aria-label="' . esc_attr__( 'Remove', 'w87-taso' ) . '">×</button></span>';
	}

	/* Classes ------------------------------------------------------------ */

	/**
	 * Classes: schedule sessions, see seats, open a session.
	 *
	 * @return void
	 */
	public static function classes() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_GET['session'] ) ? absint( $_GET['session'] ) : 0;
		W87_Taso_Admin::open( __( 'Classes', 'w87-taso' ), __( 'Group sessions with set seats and a waitlist.', 'w87-taso' ) );
		if ( $id ) {
			self::session_view( $id );
			echo '</div>';
			return;
		}
		$kinds = array_filter(
			W87_Taso_Store::services(),
			static function ( $s ) {
				return 'class' === $s['kind'];
			}
		);
		echo '<section class="t-card"><header><h2>' . W87_Taso_Admin::icon( 'calendar' ) . esc_html__( 'Schedule a session', 'w87-taso' ) . '</h2></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		if ( ! $kinds ) {
			echo '<p class="t-empty">' . esc_html__( 'No classes yet. Make a service with the type "Class or workshop" first.', 'w87-taso' ) . ' <a href="' . esc_url( W87_Taso_Admin::url( 'services', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add a class', 'w87-taso' ) . '</a></p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-formgrid t-sched-form">' . W87_Taso_Admin::form( 'schedule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
			echo '<label><span>' . esc_html__( 'Class', 'w87-taso' ) . '</span><select name="service_id" required>';
			foreach ( $kinds as $s ) {
				echo '<option value="' . (int) $s['id'] . '">' . esc_html( $s['name'] . ' · ' . $s['duration'] . ' min · ' . $s['capacity'] . ' ' . __( 'seats', 'w87-taso' ) ) . '</option>';
			}
			echo '</select></label><label><span>' . esc_html__( 'Led by', 'w87-taso' ) . '</span><select name="staff_id"><option value="0">' . esc_html__( 'Nobody set', 'w87-taso' ) . '</option>';
			foreach ( W87_Taso_Staff::all( true ) as $p ) {
				echo '<option value="' . (int) $p['id'] . '">' . esc_html( $p['name'] ) . '</option>';
			}
			echo '</select></label><label><span>' . esc_html__( 'First date', 'w87-taso' ) . '</span><input type="date" name="date" required value="' . esc_attr( wp_date( 'Y-m-d', strtotime( '+1 day' ) ) ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Start time', 'w87-taso' ) . '</span><input type="time" name="time" required value="10:00"></label>';
			echo '<label><span>' . esc_html__( 'Repeat weekly for', 'w87-taso' ) . '</span><select name="repeat">';
			foreach ( array( 1, 2, 4, 6, 8, 12, 26 ) as $n ) {
				echo '<option value="' . (int) $n . '">' . esc_html( 1 === $n ? __( 'Just once', 'w87-taso' ) : sprintf( /* translators: %d: weeks. */ __( '%d weeks', 'w87-taso' ), $n ) ) . '</option>';
			}
			echo '</select></label><label><span>' . esc_html__( 'Seats (blank = the class default)', 'w87-taso' ) . '</span><input type="number" name="capacity" min="1" max="999"></label>';
			echo '<button class="t-btn is-pink">' . esc_html__( 'Schedule', 'w87-taso' ) . '</button></form>';
		}
		echo '</section>';
		$rows = W87_Taso_Classes::sessions( array( 'from' => gmdate( 'Y-m-d H:i:s' ) ) );
		echo '<section class="t-card"><header><h2>' . esc_html__( 'Upcoming sessions', 'w87-taso' ) . ' <small>' . esc_html( number_format_i18n( count( $rows ) ) ) . '</small></h2></header>';
		if ( ! $rows ) {
			echo '<p class="t-empty">' . esc_html__( 'No sessions scheduled.', 'w87-taso' ) . '</p>';
		} else {
			$last = '';
			echo '<table class="t-table"><thead><tr><th>' . esc_html__( 'When', 'w87-taso' ) . '</th><th>' . esc_html__( 'Class', 'w87-taso' ) . '</th><th>' . esc_html__( 'Led by', 'w87-taso' ) . '</th><th>' . esc_html__( 'Seats', 'w87-taso' ) . '</th><th>' . esc_html__( 'Waitlist', 'w87-taso' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $x ) {
				$a = W87_Taso_Store::local( $x['starts_at'] );
				$d = wp_date( 'l, ' . get_option( 'date_format' ), $a->getTimestamp() );
				if ( $d !== $last ) {
					echo '<tr class="t-dayrow"><th colspan="6">' . esc_html( $d ) . '</th></tr>';
					$last = $d;
				}
				$pct = $x['capacity'] ? min( 100, round( $x['taken'] / $x['capacity'] * 100 ) ) : 0;
				echo '<tr><td>' . esc_html( wp_date( get_option( 'time_format' ), $a->getTimestamp() ) ) . '</td><td><strong>' . esc_html( $x['service'] ) . '</strong><small>' . esc_html( (string) $x['calendar'] ) . '</small></td><td>' . esc_html( $x['staff'] ? $x['staff'] : '—' ) . '</td><td><span class="t-bar"><i style="width:' . (int) $pct . '%"></i></span>' . esc_html( (int) $x['taken'] . ' / ' . (int) $x['capacity'] ) . '</td><td>' . esc_html( (int) $x['waiting'] ? (int) $x['waiting'] : '—' ) . '</td><td><a class="t-mini" href="' . esc_url( W87_Taso_Admin::url( 'classes', array( 'session' => (int) $x['id'] ) ) ) . '">' . esc_html__( 'Open', 'w87-taso' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section></div>';
	}

	/**
	 * One session: who is coming, who is waiting.
	 *
	 * @param int $id Session.
	 * @return void
	 */
	private static function session_view( $id ) {
		$x = W87_Taso_Classes::session( $id );
		if ( ! $x ) {
			echo '<p class="t-empty">' . esc_html__( 'That session was not found.', 'w87-taso' ) . '</p>';
			return;
		}
		$a    = W87_Taso_Store::local( $x['starts_at'] );
		$l    = W87_Taso_Admin::labels();
		$rows = W87_Taso_Store::bookings( array( 'session' => (int) $id ) );
		echo '<section class="t-card t-detail"><header><h2>' . esc_html( $x['service'] ) . ( 'cancelled' === $x['status'] ? ' <span class="t-pill is-cancelled">' . esc_html__( 'Cancelled', 'w87-taso' ) . '</span>' : '' ) . '</h2><a href="' . esc_url( W87_Taso_Admin::url( 'classes' ) ) . '">← ' . esc_html__( 'All sessions', 'w87-taso' ) . '</a></header><dl>';
		echo '<dt>' . esc_html__( 'When', 'w87-taso' ) . '</dt><dd>' . esc_html( wp_date( 'l, ' . get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), $a->getTimestamp() ) ) . '</dd>';
		echo '<dt>' . esc_html__( 'Led by', 'w87-taso' ) . '</dt><dd>' . esc_html( $x['staff'] ? $x['staff'] : '—' ) . '</dd><dt>' . esc_html__( 'Room', 'w87-taso' ) . '</dt><dd>' . esc_html( $x['calendar'] ? $x['calendar'] : '—' ) . '</dd>';
		echo '<dt>' . esc_html__( 'Seats', 'w87-taso' ) . '</dt><dd>' . esc_html( sprintf( /* translators: 1: taken, 2: capacity, 3: left. */ __( '%1$d of %2$d taken · %3$d left', 'w87-taso' ), $x['taken'], $x['capacity'], W87_Taso_Classes::left( $x['capacity'], $x['taken'] ) ) ) . '</dd></dl>';
		echo '<h3>' . esc_html__( 'People', 'w87-taso' ) . '</h3>';
		if ( ! $rows ) {
			echo '<p class="t-empty">' . esc_html__( 'Nobody has booked yet. Book someone in with Quick Booking on the dashboard.', 'w87-taso' ) . '</p>';
		} else {
			echo '<table class="t-table"><tbody>';
			foreach ( $rows as $b ) {
				echo '<tr><td><a href="' . esc_url( W87_Taso_Admin::url( 'clients', array( 'client' => (int) $b['client_id'] ) ) ) . '"><strong>' . esc_html( $b['client'] ) . '</strong></a><small>' . esc_html( $b['email'] ) . '</small></td><td><span class="t-pill is-' . esc_attr( $b['status'] ) . '">' . esc_html( $l[ $b['status'] ] ) . '</span></td><td>' . W87_Taso_Admin::actions( $b ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
			}
			echo '</tbody></table>';
		}
		if ( 'scheduled' === $x['status'] ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-login">' . W87_Taso_Admin::form( 'cancel_session' ) . '<input type="hidden" name="id" value="' . (int) $id . '"><button class="t-mini is-cancelled" data-taso-confirm="' . esc_attr__( 'Yes, cancel the session and email everyone', 'w87-taso' ) . '">' . esc_html__( 'Cancel this session', 'w87-taso' ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</section>';
	}

	/* Calendar ----------------------------------------------------------- */

	/**
	 * Week view (a column per day) or day view (a column per person).
	 *
	 * @return void
	 */
	public static function calendar() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) && 'day' === $_GET['view'] ? 'day' : 'week';
		$who  = isset( $_GET['staff'] ) ? absint( $_GET['staff'] ) : 0;
		$date = isset( $_GET['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['date'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : wp_date( 'Y-m-d' );
		// phpcs:enable
		$tz   = wp_timezone();
		$utc  = new DateTimeZone( 'UTC' );
		$d    = new DateTimeImmutable( $date, $tz );
		$team = W87_Taso_Staff::all( true );
		W87_Taso_Admin::open( __( 'Calendar', 'w87-taso' ), __( 'Appointments and group sessions, by week or by day.', 'w87-taso' ) );
		if ( 'week' === $view ) {
			$start = $d->modify( '-' . ( ( (int) $d->format( 'w' ) + 6 ) % 7 ) . ' days' );
			$cols  = array();
			for ( $i = 0; $i < 7; $i++ ) {
				$c      = $start->modify( '+' . $i . ' days' );
				$cols[] = array(
					'key'   => $c->format( 'Y-m-d' ),
					'label' => wp_date( 'D j', $c->getTimestamp() ),
					'sub'   => '',
					'date'  => $c->format( 'Y-m-d' ),
				);
			}
			$from  = $start;
			$to    = $start->modify( '+7 days' );
			$prev  = $start->modify( '-7 days' )->format( 'Y-m-d' );
			$next  = $start->modify( '+7 days' )->format( 'Y-m-d' );
			$title = wp_date( 'M j', $start->getTimestamp() ) . ' – ' . wp_date( 'M j, Y', $start->modify( '+6 days' )->getTimestamp() );
		} else {
			$cols = array();
			foreach ( $team as $p ) {
				if ( ! $who || (int) $p['id'] === $who ) {
					$cols[] = array(
						'key'   => 's' . $p['id'],
						'label' => $p['name'],
						'sub'   => self::working( $p, $date ) ? '' : ( W87_Taso_Staff::off_on( $p, $date ) ? __( 'Time off', 'w87-taso' ) : __( 'Not working', 'w87-taso' ) ),
						'date'  => $date,
						'p'     => $p,
					);
				}
			}
			if ( ! $who ) {
				$cols[] = array(
					'key'   => 's0',
					'label' => $team ? __( 'Rooms only', 'w87-taso' ) : __( 'Bookings', 'w87-taso' ),
					'sub'   => '',
					'date'  => $date,
				);
			}
			$from  = $d;
			$to    = $d->modify( '+1 day' );
			$prev  = $d->modify( '-1 day' )->format( 'Y-m-d' );
			$next  = $d->modify( '+1 day' )->format( 'Y-m-d' );
			$title = wp_date( 'l, F j, Y', $d->getTimestamp() );
		}
		$q     = array(
			'from'   => $from->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'to'     => $to->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'active' => true,
			'kind'   => 'appointment',
			'staff'  => $who,
		);
		$items = array();
		foreach ( W87_Taso_Store::bookings( $q ) as $b ) {
			$a       = W87_Taso_Store::local( $b['starts_at'] );
			$items[] = array(
				'col'   => 'week' === $view ? $a->format( 'Y-m-d' ) : 's' . (int) $b['staff_id'],
				'start' => (int) $a->format( 'G' ) * 60 + (int) $a->format( 'i' ),
				'len'   => max( 15, (int) round( ( W87_Taso_Store::local( $b['ends_at'] )->getTimestamp() - $a->getTimestamp() ) / 60 ) ),
				'title' => $b['service'],
				'sub'   => wp_date( get_option( 'time_format' ), $a->getTimestamp() ) . ' · ' . $b['client'] . ( 'week' === $view && $b['staff'] ? ' · ' . $b['staff'] : '' ),
				'color' => $b['staff_color'] ? $b['staff_color'] : ( $b['calendar_color'] ? $b['calendar_color'] : '#c90078' ),
				'url'   => W87_Taso_Admin::url( 'bookings', array( 'booking' => (int) $b['id'] ) ),
				'cls'   => 'pending' === $b['status'] ? 'is-pending' : '',
			);
		}
		foreach (
			W87_Taso_Classes::sessions(
				array(
					'from'  => $q['from'],
					'to'    => $q['to'],
					'staff' => $who,
				)
			) as $x
		) {
			$a       = W87_Taso_Store::local( $x['starts_at'] );
			$items[] = array(
				'col'   => 'week' === $view ? $a->format( 'Y-m-d' ) : 's' . (int) $x['staff_id'],
				'start' => (int) $a->format( 'G' ) * 60 + (int) $a->format( 'i' ),
				'len'   => (int) $x['duration'],
				'title' => $x['service'],
				'sub'   => wp_date( get_option( 'time_format' ), $a->getTimestamp() ) . ' · ' . sprintf( /* translators: 1: taken, 2: seats. */ __( '%1$d of %2$d seats', 'w87-taso' ), $x['taken'], $x['capacity'] ),
				'color' => '#fbbf24',
				'url'   => W87_Taso_Admin::url( 'classes', array( 'session' => (int) $x['id'] ) ),
				'cls'   => 'is-class',
			);
		}
		// Hours shown: 8 to 18, widened to fit anything booked.
		$h0 = 8 * 60;
		$h1 = 18 * 60;
		foreach ( $items as $it ) {
			$h0 = min( $h0, (int) floor( $it['start'] / 60 ) * 60 );
			$h1 = max( $h1, (int) ceil( ( $it['start'] + $it['len'] ) / 60 ) * 60 );
		}
		$px   = 56;
		$base = array( 'view' => $view, 'staff' => $who );
		echo '<section class="t-card t-calendar"><header><div class="t-calnav"><a class="t-mini" href="' . esc_url( W87_Taso_Admin::url( 'calendar', $base + array( 'date' => $prev ) ) ) . '" aria-label="' . esc_attr__( 'Previous', 'w87-taso' ) . '">‹</a><h2>' . esc_html( $title ) . '</h2><a class="t-mini" href="' . esc_url( W87_Taso_Admin::url( 'calendar', $base + array( 'date' => $next ) ) ) . '" aria-label="' . esc_attr__( 'Next', 'w87-taso' ) . '">›</a><a class="t-mini" href="' . esc_url( W87_Taso_Admin::url( 'calendar', $base ) ) . '">' . esc_html__( 'Today', 'w87-taso' ) . '</a></div>';
		echo '<form method="get" class="t-searchrow"><input type="hidden" name="page" value="w87-taso-calendar"><input type="hidden" name="view" value="' . esc_attr( $view ) . '"><input type="hidden" name="date" value="' . esc_attr( $date ) . '"><select name="staff" onchange="this.form.submit()"><option value="0">' . esc_html__( 'All staff', 'w87-taso' ) . '</option>';
		foreach ( $team as $p ) {
			echo '<option value="' . (int) $p['id'] . '"' . selected( $who, (int) $p['id'], false ) . '>' . esc_html( $p['name'] ) . '</option>';
		}
		echo '</select></form><nav class="t-filter"><a class="' . ( 'week' === $view ? 'is-on' : '' ) . '" href="' . esc_url( W87_Taso_Admin::url( 'calendar', array( 'view' => 'week', 'staff' => $who, 'date' => $date ) ) ) . '">' . esc_html__( 'Week', 'w87-taso' ) . '</a><a class="' . ( 'day' === $view ? 'is-on' : '' ) . '" href="' . esc_url( W87_Taso_Admin::url( 'calendar', array( 'view' => 'day', 'staff' => $who, 'date' => $date ) ) ) . '">' . esc_html__( 'Day', 'w87-taso' ) . '</a></nav></header>';
		if ( ! $cols ) {
			echo '<p class="t-empty">' . esc_html__( 'Nothing to show.', 'w87-taso' ) . '</p></section></div>';
			return;
		}
		$today = wp_date( 'Y-m-d' );
		echo '<div class="t-wk" style="--cols:' . count( $cols ) . ';--h:' . (int) ( ( $h1 - $h0 ) / 60 * $px ) . 'px"><div class="t-wk__head"><span></span>';
		foreach ( $cols as $c ) {
			$link = 'week' === $view ? W87_Taso_Admin::url( 'calendar', array( 'view' => 'day', 'date' => $c['date'], 'staff' => $who ) ) : '';
			echo '<div class="' . ( 'week' === $view && $c['date'] === $today ? 'is-today' : '' ) . '">' . ( isset( $c['p'] ) ? self::face( $c['p'] ) : '' ) . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $c['label'] ) . '</a>' : '<strong>' . esc_html( $c['label'] ) . '</strong>' ) . ( '' !== $c['sub'] ? '<small>' . esc_html( $c['sub'] ) . '</small>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		}
		echo '</div><div class="t-wk__body"><div class="t-wk__hours">';
		for ( $m = $h0; $m < $h1; $m += 60 ) {
			echo '<span style="top:' . (int) ( ( $m - $h0 ) / 60 * $px ) . 'px">' . esc_html( wp_date( 'g A', ( new DateTimeImmutable( '2026-01-01', $tz ) )->modify( '+' . $m . ' minutes' )->getTimestamp() ) ) . '</span>';
		}
		echo '</div>';
		foreach ( $cols as $c ) {
			// Shade the hours this person (or, in week view with a filter, the chosen person) works.
			$shade = '';
			$p     = isset( $c['p'] ) ? $c['p'] : ( $who ? W87_Taso_Staff::get( $who ) : null );
			if ( $p && ! W87_Taso_Staff::off_on( $p, $c['date'] ) ) {
				foreach ( W87_Taso_Slots::ranges( $p['hours'], (int) ( new DateTimeImmutable( $c['date'], $tz ) )->format( 'w' ) ) as $r ) {
					$shade .= '<i class="t-wk__open" style="top:' . (int) ( ( $r[0] - $h0 ) / 60 * $px ) . 'px;height:' . (int) ( ( $r[1] - $r[0] ) / 60 * $px ) . 'px"></i>';
				}
			}
			echo '<div class="t-wk__col">' . $shade; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers.
			foreach ( $items as $it ) {
				if ( $it['col'] !== $c['key'] ) {
					continue;
				}
				echo '<a class="t-ev ' . esc_attr( $it['cls'] ) . '" href="' . esc_url( $it['url'] ) . '" style="--c:' . esc_attr( $it['color'] ) . ';top:' . (int) ( ( $it['start'] - $h0 ) / 60 * $px ) . 'px;height:' . (int) max( 26, $it['len'] / 60 * $px - 3 ) . 'px"><strong>' . esc_html( $it['title'] ) . '</strong><small>' . esc_html( $it['sub'] ) . '</small></a>';
			}
			echo '</div>';
		}
		echo '</div></div><p class="t-hint">' . esc_html__( 'Shaded: working hours. Yellow: group sessions. Dashed: waiting for confirmation.', 'w87-taso' ) . ' ' . esc_html( wp_timezone_string() ) . '</p></section></div>';
	}

	/* My Schedule -------------------------------------------------------- */

	/**
	 * A practitioner's own schedule (their login sees only this).
	 *
	 * @return void
	 */
	public static function me() {
		$p = W87_Taso_Staff::for_user( get_current_user_id() );
		W87_Taso_Admin::open( __( 'My Schedule', 'w87-taso' ), $p ? sprintf( /* translators: %s: name. */ __( 'Hi %s, here is what is coming up for you.', 'w87-taso' ), $p['name'] ) : '' );
		if ( ! $p ) {
			echo '<p class="t-empty">' . esc_html__( 'Your login is not linked to a staff profile yet. Ask the studio owner.', 'w87-taso' ) . '</p></div>';
			return;
		}
		$tz   = wp_timezone();
		$utc  = new DateTimeZone( 'UTC' );
		$from = new DateTimeImmutable( 'today', $tz );
		$rows = W87_Taso_Store::bookings(
			array(
				'staff'  => (int) $p['id'],
				'from'   => $from->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'to'     => $from->modify( '+15 days' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'active' => true,
				'kind'   => 'appointment',
			)
		);
		$sess = W87_Taso_Classes::sessions(
			array(
				'staff' => (int) $p['id'],
				'from'  => $from->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'to'    => $from->modify( '+15 days' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			)
		);
		$days = array();
		foreach ( $rows as $b ) {
			$days[ W87_Taso_Store::local( $b['starts_at'] )->format( 'Y-m-d' ) ][] = array( 'b', $b );
		}
		foreach ( $sess as $x ) {
			$days[ W87_Taso_Store::local( $x['starts_at'] )->format( 'Y-m-d' ) ][] = array( 'x', $x );
		}
		ksort( $days );
		$l = W87_Taso_Admin::labels();
		echo '<section class="t-card"><header><h2>' . W87_Taso_Admin::icon( 'calendar' ) . esc_html__( 'Next two weeks', 'w87-taso' ) . '</h2></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		if ( ! $days ) {
			echo '<p class="t-empty">' . esc_html__( 'Nothing booked with you in the next two weeks.', 'w87-taso' ) . '</p>';
		}
		foreach ( $days as $date => $list ) {
			usort(
				$list,
				static function ( $a, $b ) {
					return strcmp( $a[1]['starts_at'], $b[1]['starts_at'] );
				}
			);
			echo '<h3>' . esc_html( wp_date( 'l, F j', strtotime( $date . ' 12:00' ) ) ) . '</h3><table class="t-table"><tbody>';
			foreach ( $list as $it ) {
				$r = $it[1];
				$t = wp_date( get_option( 'time_format' ), W87_Taso_Store::local( $r['starts_at'] )->getTimestamp() );
				if ( 'x' === $it[0] ) {
					echo '<tr><td>' . esc_html( $t ) . '</td><td><strong>' . esc_html( $r['service'] ) . '</strong><small>' . esc_html( (string) $r['calendar'] ) . '</small></td><td>' . esc_html( sprintf( /* translators: 1: taken, 2: seats. */ __( '%1$d of %2$d seats booked', 'w87-taso' ), $r['taken'], $r['capacity'] ) ) . '</td><td></td></tr>';
				} else {
					echo '<tr><td>' . esc_html( $t ) . '</td><td><strong>' . esc_html( $r['service'] ) . '</strong><small>' . esc_html( (string) $r['calendar'] ) . '</small></td><td>' . esc_html( $r['client'] ) . ( '' !== (string) $r['notes'] ? '<small>' . esc_html( $r['notes'] ) . '</small>' : '' ) . '</td><td><span class="t-pill is-' . esc_attr( $r['status'] ) . '">' . esc_html( $l[ $r['status'] ] ) . '</span> ' . W87_Taso_Admin::actions( $r ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
				}
			}
			echo '</tbody></table>';
		}
		echo '</section>';
		$hours = array();
		foreach ( array( 1, 2, 3, 4, 5, 6, 0 ) as $d ) {
			if ( ! empty( $p['hours'][ $d ] ) ) {
				$hours[] = wp_date( 'D', gmmktime( 12, 0, 0, 1, 1 + (int) $d, 2023 ) ) . ' ' . implode(
					', ',
					array_map(
						static function ( $r ) {
							return $r[0] . '–' . $r[1];
						},
						$p['hours'][ $d ]
					)
				);
			}
		}
		echo '<section class="t-card"><h2>' . esc_html__( 'Your hours', 'w87-taso' ) . '</h2><p>' . esc_html( $hours ? implode( ' · ', $hours ) : __( 'No hours set.', 'w87-taso' ) ) . '</p><p class="t-hint">' . esc_html__( 'To change your hours or book time off, ask the studio owner.', 'w87-taso' ) . '</p></section></div>';
	}
}
