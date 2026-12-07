<?php
/**
 * Taso screens in wp-admin: Dashboard (built to the Taso mockup),
 * Bookings, Clients, Services (with calendars) and Settings.
 * Every number is counted from real bookings.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
final class W87_Taso_Admin {

	const CAP    = 'manage_options';
	const ACTION = 'w87_taso';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Menu.
	 *
	 * @return void
	 */
	public static function menu() {
		if ( ! current_user_can( self::CAP ) ) {
			if ( current_user_can( W87_Taso_Staff::CAP ) ) {
				add_menu_page( __( 'My Schedule', 'w87-taso' ), __( 'My Schedule', 'w87-taso' ), W87_Taso_Staff::CAP, 'w87-taso-me', array( 'W87_Taso_Admin_Team', 'me' ), 'dashicons-calendar-alt', 3 );
			}
			return;
		}
		add_menu_page( __( 'W87 Taso', 'w87-taso' ), __( 'W87 Taso', 'w87-taso' ), self::CAP, 'w87-taso', array( __CLASS__, 'dashboard' ), 'dashicons-calendar-alt', 3 );
		add_submenu_page( 'w87-taso', __( 'Dashboard', 'w87-taso' ), __( 'Dashboard', 'w87-taso' ), self::CAP, 'w87-taso', array( __CLASS__, 'dashboard' ) );
		add_submenu_page( 'w87-taso', __( 'Calendar', 'w87-taso' ), __( 'Calendar', 'w87-taso' ), self::CAP, 'w87-taso-calendar', array( 'W87_Taso_Admin_Team', 'calendar' ) );
		$pending = W87_Taso_Store::stats()['pending'];
		add_submenu_page( 'w87-taso', __( 'Bookings', 'w87-taso' ), __( 'Bookings', 'w87-taso' ) . ( $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '' ), self::CAP, 'w87-taso-bookings', array( __CLASS__, 'bookings' ) );
		add_submenu_page( 'w87-taso', __( 'Classes', 'w87-taso' ), __( 'Classes', 'w87-taso' ), self::CAP, 'w87-taso-classes', array( 'W87_Taso_Admin_Team', 'classes' ) );
		add_submenu_page( 'w87-taso', __( 'Clients', 'w87-taso' ), __( 'Clients', 'w87-taso' ), self::CAP, 'w87-taso-clients', array( __CLASS__, 'clients' ) );
		add_submenu_page( 'w87-taso', __( 'Staff', 'w87-taso' ), __( 'Staff', 'w87-taso' ), self::CAP, 'w87-taso-staff', array( 'W87_Taso_Admin_Team', 'staff' ) );
		add_submenu_page( 'w87-taso', __( 'Services', 'w87-taso' ), __( 'Services', 'w87-taso' ), self::CAP, 'w87-taso-services', array( __CLASS__, 'services' ) );
		add_submenu_page( 'w87-taso', __( 'Settings', 'w87-taso' ), __( 'Settings', 'w87-taso' ), self::CAP, 'w87-taso-settings', array( __CLASS__, 'settings' ) );
	}

	/**
	 * Styles and scripts on Taso screens.
	 *
	 * @param string $hook Screen hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 !== strpos( $page, 'w87-taso' ) ) {
			return;
		}
		if ( wp_style_is( 'w87-core-tokens', 'registered' ) ) {
			wp_enqueue_style( 'w87-core-tokens' );
		}
		wp_enqueue_style( 'w87-taso-admin', W87_TASO_URL . 'assets/admin.css', array(), W87_TASO_VERSION );
		wp_enqueue_media();
		wp_enqueue_script( 'w87-taso-admin', W87_TASO_URL . 'assets/admin.js', array( 'jquery' ), W87_TASO_VERSION, true );
		wp_localize_script(
			'w87-taso-admin',
			'w87TasoAdmin',
			array(
				'rest'  => esc_url_raw( rest_url( W87_Taso_Rest::NS ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'today' => wp_date( 'Y-m-d' ),
			)
		);
	}

	/* Helpers ------------------------------------------------------------ */

	/**
	 * Screen URL.
	 *
	 * @param string $page Page slug suffix ('' for the dashboard).
	 * @param array  $args Query args.
	 * @return string
	 */
	public static function url( $page = '', array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'w87-taso' . ( '' !== $page ? '-' . $page : '' ) ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Money.
	 *
	 * @param float $n Amount.
	 * @return string
	 */
	public static function money( $n ) {
		$s = W87_Taso_Store::settings();
		return $s['currency'] . number_format_i18n( (float) $n, (float) $n == (int) $n ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
	}

	/**
	 * Inline icon.
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	public static function icon( $name ) {
		$p = array(
			'calendar' => 'M4 6h16v14H4z M4 10h16 M8 3v5 M16 3v5',
			'check'    => 'M4 6h16v14H4z M4 10h16 M8 3v5 M16 3v5 M9 15l2 2 4-4',
			'grid'     => 'M4 4h7v7H4z M13 4h7v7h-7z M4 13h7v7H4z M13 13h7v7h-7z',
			'ticket'   => 'M4 6h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4z M10 6v2 M10 11v2 M10 16v2',
			'gear'     => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z M19 12l2-1-1-3-2 .2-1.3-1.3.2-2-3-1-1 2h-1.8l-1-2-3 1 .2 2L6.9 7.2l-2-.2-1 3 2 1v1.8l-2 1 1 3 2-.2 1.3 1.3-.2 2 3 1 1-2h1.8l1 2 3-1-.2-2 1.3-1.3 2 .2 1-3-2-1z',
			'search'   => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z M20 20l-4-4',
			'bell'     => 'M6 16v-5a6 6 0 0 1 12 0v5l2 2H4z M10 20a2 2 0 0 0 4 0',
			'rocket'   => 'M5 15c-1 1-2 4-2 6 2 0 5-1 6-2 M9 15l-3-3c1-4 5-9 13-9 0 8-5 12-9 13z M15 9h.01',
			'plus'     => 'M12 5v14 M5 12h14',
			'chevron'  => 'M6 9l6 6 6-6',
			'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21c0-4 4-6 8-6s8 2 8 6',
			'flag'     => 'M5 21V4 M5 4h11l-2 4 2 4H5',
			'users'    => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 21c0-4 3-6 7-6s7 2 7 6 M17 11a3 3 0 1 0 0-6 M22 21c0-3-2-5-5-5.5',
			'layers'   => 'M12 3 2 8l10 5 10-5-10-5z M2 13l10 5 10-5 M2 18l10 5 10-5',
			'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3 2',
			'trend'    => 'M3 17l6-6 4 4 8-8 M15 7h6v6',
			'bolt'     => 'M13 2 4 14h7l-1 8 9-12h-7z',
			'chart'    => 'M4 20V10 M10 20V4 M16 20v-7 M22 20H2',
			'lotus'    => 'M12 20c-4 0-8-2-9-6 3 0 6 1 9 4 3-3 6-4 9-4-1 4-5 6-9 6z M12 18c-2-3-2-7 0-11 2 4 2 8 0 11z M8 16c-2-2-3-5-2-8 2 1 4 3 4 6 M16 16c2-2 3-5 2-8-2 1-4 3-4 6',
			'logo'     => 'M5 7h14 M7 7v2a5 5 0 0 0 10 0V7 M6 14h12 M9 18h6',
			'arrow'    => 'M5 12h14 M13 6l6 6-6 6',
		);
		$d = isset( $p[ $name ] ) ? $p[ $name ] : $p['calendar'];
		$o = '<svg class="t-i" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
		foreach ( explode( ' M', $d ) as $i => $seg ) {
			$o .= '<path d="' . ( $i ? 'M' : '' ) . esc_attr( $seg ) . '"/>';
		}
		return $o . '</svg>';
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function labels() {
		return array(
			'pending'   => __( 'Pending', 'w87-taso' ),
			'confirmed' => __( 'Confirmed', 'w87-taso' ),
			'completed' => __( 'Completed', 'w87-taso' ),
			'cancelled' => __( 'Cancelled', 'w87-taso' ),
			'no_show'   => __( 'No-show', 'w87-taso' ),
			'waitlist'  => __( 'Waitlist', 'w87-taso' ),
		);
	}

	/**
	 * Open the screen frame.
	 *
	 * @param string $title Title.
	 * @param string $sub   Subtitle.
	 * @return void
	 */
	public static function open( $title, $sub ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$msg  = isset( $_GET['taso_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['taso_msg'] ) ) : '';
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:enable
		$admin = current_user_can( self::CAP );
		$user  = wp_get_current_user();
		$roles = wp_roles()->role_names;
		$role  = $user->roles ? reset( $user->roles ) : '';
		$set   = W87_Taso_Store::settings();
		$wait  = $admin ? W87_Taso_Store::stats()['pending'] : 0;
		$img   = $set['banner_image'] ? wp_get_attachment_image_url( (int) $set['banner_image'], 'large' ) : '';
		echo '<div class="wrap w87t w87t3">';
		// Top bar.
		echo '<header class="t3-top">' . W87_Taso_Art::skyline() . '<div class="t3-top__title"><h1>' . esc_html( '' !== $title ? $title : __( 'Dashboard', 'w87-taso' ) ) . '</h1><p>' . esc_html__( 'W87 Command Center', 'w87-taso' ) . ' <span>/</span> ' . esc_html__( 'Taso', 'w87-taso' ) . '</p></div><div class="t3-top__tools">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from integers.
		if ( $admin ) {
			echo '<form class="t3-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search"><input type="hidden" name="page" value="w87-taso-bookings"><input type="hidden" name="view" value="all">' . self::icon( 'search' ) . '<label class="screen-reader-text" for="t3-q">' . esc_html__( 'Search bookings and clients', 'w87-taso' ) . '</label><input id="t3-q" type="search" name="s" placeholder="' . esc_attr__( 'Search bookings, clients, services…', 'w87-taso' ) . '" autocomplete="off"><kbd>⌘K</kbd></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '<a class="t3-bell" href="' . esc_url( self::url( 'bookings', array( 'view' => 'pending' ) ) ) . '" title="' . esc_attr( $wait ? sprintf( /* translators: %d: requests. */ _n( '%d booking request waiting', '%d booking requests waiting', $wait, 'w87-taso' ), $wait ) : __( 'Nothing waiting for you', 'w87-taso' ) ) . '">' . self::icon( 'bell' ) . ( $wait ? '<b>' . (int) $wait . '</b>' : '' ) . '<span class="screen-reader-text">' . esc_html__( 'Booking requests', 'w87-taso' ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '<a class="t3-user" href="' . esc_url( get_edit_profile_url( $user->ID ) ) . '"><img src="' . esc_url( get_avatar_url( $user->ID, array( 'size' => 72 ) ) ) . '" alt=""><span><strong>' . esc_html( $user->display_name ) . '</strong><small>' . esc_html( isset( $roles[ $role ] ) ? translate_user_role( $roles[ $role ] ) : '' ) . '</small></span>' . self::icon( 'chevron' ) . '</a></div></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		// Banner.
		echo '<section class="t3-banner"><span class="t3-banner__mark">' . self::icon( 'calendar' ) . '</span><div class="t3-banner__name"><h2>W87 <span>Taso</span></h2><p>' . esc_html__( 'Booking & Scheduling Platform', 'w87-taso' ) . '</p></div><div class="t3-banner__art">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : W87_Taso_Art::spa() ) . '</div><p class="t3-banner__tag">' . esc_html__( 'Schedule.', 'w87-taso' ) . '<br>' . esc_html__( 'Book.', 'w87-taso' ) . '<br>' . esc_html__( 'Manage.', 'w87-taso' ) . '<br>' . esc_html__( 'Grow.', 'w87-taso' ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		// Tabs.
		$tabs = $admin ? array(
			''         => array( __( 'Dashboard', 'w87-taso' ), 'grid' ),
			'calendar' => array( __( 'Calendar', 'w87-taso' ), 'calendar' ),
			'bookings' => array( __( 'Bookings', 'w87-taso' ), 'ticket' ),
			'classes'  => array( __( 'Classes', 'w87-taso' ), 'lotus' ),
			'clients'  => array( __( 'Clients', 'w87-taso' ), 'users' ),
			'staff'    => array( __( 'Staff', 'w87-taso' ), 'user' ),
			'services' => array( __( 'Services', 'w87-taso' ), 'layers' ),
			'settings' => array( __( 'Settings', 'w87-taso' ), 'gear' ),
		) : array( 'me' => array( __( 'My Schedule', 'w87-taso' ), 'calendar' ) );
		echo '<nav class="t3-tabs" aria-label="' . esc_attr__( 'Taso', 'w87-taso' ) . '">';
		foreach ( $tabs as $k => $t ) {
			$on = 'w87-taso' . ( '' !== $k ? '-' . $k : '' ) === $page;
			echo '<a class="' . ( $on ? 'is-on' : '' ) . '" href="' . esc_url( self::url( $k ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . self::icon( $t[1] ) . esc_html( $t[0] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</nav>';
		if ( '' !== $title && '' !== $sub ) {
			echo '<p class="t3-sub">' . esc_html( $sub ) . '</p>';
		}
		if ( '' !== $msg ) {
			echo '<p class="t-flash" role="status">' . esc_html( $msg ) . '</p>';
		}
	}

	/**
	 * Hidden fields for a form post.
	 *
	 * @param string $do What.
	 * @return string
	 */
	public static function form( $do ) {
		return wp_nonce_field( self::ACTION, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
	}

	/* Dashboard ---------------------------------------------------------- */

	/**
	 * The dashboard.
	 *
	 * @return void
	 */
	public static function dashboard() {
		$s        = W87_Taso_Store::stats();
		$tz       = wp_timezone();
		$today    = new DateTimeImmutable( 'today', $tz );
		$utc      = new DateTimeZone( 'UTC' );
		$services = W87_Taso_Store::services();
		$user     = wp_get_current_user();
		$set      = W87_Taso_Store::settings();
		self::open( '', '' );
		$hour  = (int) wp_date( 'G' );
		$hello = $hour < 12 ? __( 'Good morning', 'w87-taso' ) : ( $hour < 18 ? __( 'Good afternoon', 'w87-taso' ) : __( 'Good evening', 'w87-taso' ) );

		echo '<div class="t3-dash"><div class="t3-main">';
		// Greeting.
		echo '<section class="t3-greet">' . W87_Taso_Art::wolf() . '<div><p class="t3-eyebrow">' . esc_html( wp_date( 'l · F j' ) ) . '</p><h2>' . esc_html( $hello . ', ' . ( $user->first_name ? $user->first_name : $user->display_name ) ) . '</h2></div>' . ( $services ? '<button type="button" class="t3-btn is-pink" data-t3-quick aria-expanded="false" aria-controls="t3-quick">' . self::icon( 'plus' ) . esc_html__( 'New booking', 'w87-taso' ) . '</button>' : '' ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		if ( $services ) {
			echo '<section class="t3-card t3-quick" id="t3-quick" hidden><header><h3>' . self::icon( 'bolt' ) . esc_html__( 'Quick Booking', 'w87-taso' ) . '</h3></header>' . self::quick( $services ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		}

		// Figures.
		$next  = W87_Taso_Store::next_free();
		$week  = W87_Taso_Classes::sessions(
			array(
				'from' => gmdate( 'Y-m-d H:i:s' ),
				'to'   => gmdate( 'Y-m-d H:i:s', time() + 7 * DAY_IN_SECONDS ),
			)
		);
		$seats = 0;
		foreach ( $week as $x ) {
			$seats += W87_Taso_Classes::left( $x['capacity'], $x['taken'] );
		}
		$change = W87_Taso_Store::change( $s['today'], $s['last_week'] );
		$vchg   = W87_Taso_Store::change( $s['value30'], $s['value_prev'] );
		$trend  = static function ( $c ) {
			return null === $c ? '' : '<b class="' . ( $c >= 0 ? 'is-up' : 'is-down' ) . '">' . ( $c >= 0 ? '▲ ' : '▼ ' ) . abs( (int) $c ) . '%</b>';
		};
		$nexttime = '—';
		$nextnote = __( 'Nothing free in the next two weeks', 'w87-taso' );
		if ( $next ) {
			$nd       = new DateTimeImmutable( $next['date'] . ' ' . $next['time'], $tz );
			$nexttime = wp_date( get_option( 'time_format' ), $nd->getTimestamp() );
			$nextnote = ( $next['date'] === $today->format( 'Y-m-d' ) ? __( 'Today', 'w87-taso' ) : wp_date( 'D, M j', $nd->getTimestamp() ) ) . ' · ' . $next['service'] . ( '' !== $next['staff'] ? ' · ' . $next['staff'] : '' );
		}
		$days  = W87_Taso_Store::daily( 30 );
		$cards = array(
			array( 'check', 'pink', __( "Today's Bookings", 'w87-taso' ), number_format_i18n( $s['today'] ), $trend( $change ), $s['pending'] ? sprintf( /* translators: %d: pending. */ _n( '%d waiting for you', '%d waiting for you', $s['pending'], 'w87-taso' ), $s['pending'] ) : __( 'vs. same day last week', 'w87-taso' ) ),
			array( 'clock', 'violet', __( 'Next Available Time', 'w87-taso' ), $nexttime, '', $nextnote ),
			array( 'users', 'teal', __( 'Class Seats This Week', 'w87-taso' ), number_format_i18n( $seats ), '', sprintf( /* translators: %d: sessions. */ _n( 'open across %d session', 'open across %d sessions', count( $week ), 'w87-taso' ), count( $week ) ) ),
			array( 'calendar', 'indigo', __( 'Upcoming', 'w87-taso' ), number_format_i18n( $s['upcoming'] ), '', __( 'Bookings from now on', 'w87-taso' ) ),
			array( 'trend', 'green', __( 'Booked Value (30 Days)', 'w87-taso' ), self::money( $s['value30'] ), $trend( $vchg ), __( 'Paid at the visit', 'w87-taso' ) ),
		);
		echo '<section class="t3-stats">';
		foreach ( $cards as $c ) {
			echo '<div class="t3-stat is-' . esc_attr( $c[1] ) . '"><span class="t3-stat__i">' . self::icon( $c[0] ) . '</span><div><span>' . esc_html( $c[2] ) . '</span><strong>' . esc_html( $c[3] ) . $c[4] . '</strong><small>' . esc_html( $c[5] ) . '</small></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG and escaped parts.
		}
		echo '<div class="t3-stat t3-stat--chart"><div><span>' . esc_html__( 'Bookings (30 Days)', 'w87-taso' ) . '</span><strong>' . esc_html( number_format_i18n( array_sum( $days ) ) ) . '</strong></div>' . W87_Taso_Art::spark( $days ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from numbers.

		// Get started, or the services.
		if ( ! $services ) {
			$img = $set['start_image'] ? wp_get_attachment_image_url( (int) $set['start_image'], 'large' ) : '';
			echo '<section class="t3-card t3-start"><div class="t3-start__text"><h3>' . self::icon( 'rocket' ) . esc_html__( 'Get Started with Taso', 'w87-taso' ) . '</h3><p>' . esc_html__( 'Add your services, or start with samples: rooms, two practitioners (Casey and Morgan), floats, massage, Reiki, a free call and a weekly class. Change them to yours afterwards.', 'w87-taso' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'samples' ) . '<button class="t3-btn is-pink">' . esc_html__( 'Add sample services', 'w87-taso' ) . ' ' . self::icon( 'arrow' ) . '</button><a class="t3-btn" href="' . esc_url( self::url( 'services', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add a service', 'w87-taso' ) . ' ' . self::icon( 'plus' ) . '</a></form></div><div class="t3-start__art">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : W87_Taso_Art::pod() ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields and fixed SVG.
		} else {
			echo '<section class="t3-card t3-svc"><header><h3>' . self::icon( 'lotus' ) . esc_html__( 'Your Services', 'w87-taso' ) . '</h3><a href="' . esc_url( self::url( 'services' ) ) . '">' . esc_html__( 'Manage', 'w87-taso' ) . ' →</a></header><div class="t-strip">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			foreach ( $services as $sv ) {
				$im = $sv['image_id'] ? wp_get_attachment_image_url( (int) $sv['image_id'], 'medium' ) : '';
				echo '<a class="t-tile' . ( $sv['active'] ? '' : ' is-off' ) . '" href="' . esc_url( self::url( 'services', array( 'edit' => (int) $sv['id'] ) ) ) . '" style="' . esc_attr( $im ? 'background-image:linear-gradient(180deg,transparent 30%,rgba(7,13,34,.9)),url(' . $im . ')' : '--c:' . ( $sv['color'] ? $sv['color'] : '#7751aa' ) ) . '"><strong>' . esc_html( $sv['name'] ) . '</strong><small>' . esc_html( $sv['duration'] . ' min · ' . ( (float) $sv['price'] > 0 ? self::money( $sv['price'] ) : __( 'Free', 'w87-taso' ) ) . ( 'class' === $sv['kind'] ? ' · ' . __( 'Class', 'w87-taso' ) : '' ) ) . '</small></a>';
			}
			echo '</div></section>';
		}
		echo '</div><aside class="t3-side">';

		// Schedule.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$month = isset( $_GET['month'] ) && preg_match( '/^\d{4}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['month'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : $today->format( 'Y-m' );
		echo '<section class="t3-card t3-cal">' . self::month( $month ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.

		// Upcoming bookings: appointments and class sessions together.
		$now  = ( new DateTimeImmutable( 'now', $tz ) )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
		$list = array();
		foreach (
			W87_Taso_Store::bookings(
				array(
					'from'   => $now,
					'status' => '',
					'kind'   => 'appointment',
					'limit'  => 5,
				)
			) as $b
		) {
			if ( in_array( $b['status'], W87_Taso_Store::BUSY, true ) ) {
				$list[] = array( $b['starts_at'], $b['service'], $b['staff'] ? $b['staff'] : $b['client'], '' !== (string) $b['category'] ? $b['category'] : __( 'Booking', 'w87-taso' ), self::url( 'bookings', array( 'booking' => (int) $b['id'] ) ), 'pending' === $b['status'] );
			}
		}
		foreach ( W87_Taso_Classes::sessions( array( 'from' => $now, 'limit' => 5 ) ) as $x ) {
			/* translators: 1: taken, 2: seats. */
			$list[] = array( $x['starts_at'], $x['service'], sprintf( __( 'Open (%1$d/%2$d)', 'w87-taso' ), $x['taken'], $x['capacity'] ), __( 'Class', 'w87-taso' ), self::url( 'classes', array( 'session' => (int) $x['id'] ) ), false );
		}
		usort(
			$list,
			static function ( $a, $b ) {
				return strcmp( $a[0], $b[0] );
			}
		);
		echo '<section class="t3-card t3-up"><header><h3>' . self::icon( 'check' ) . esc_html__( 'Upcoming Bookings', 'w87-taso' ) . '</h3><a href="' . esc_url( self::url( 'bookings' ) ) . '">' . esc_html__( 'View All', 'w87-taso' ) . ' →</a></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		if ( ! $list ) {
			echo '<p class="t-empty">' . esc_html__( 'Nothing booked yet. New bookings show up here.', 'w87-taso' ) . '</p>';
		}
		foreach ( array_slice( $list, 0, 4 ) as $it ) {
			$d    = W87_Taso_Store::local( $it[0] );
			$when = ( $d->format( 'Y-m-d' ) === $today->format( 'Y-m-d' ) ? __( 'Today', 'w87-taso' ) : ( $d->format( 'Y-m-d' ) === $today->modify( '+1 day' )->format( 'Y-m-d' ) ? __( 'Tomorrow', 'w87-taso' ) : wp_date( 'D, M j', $d->getTimestamp() ) ) ) . ' · ' . wp_date( get_option( 'time_format' ), $d->getTimestamp() );
			echo '<a class="t3-up__row" href="' . esc_url( $it[4] ) . '"><span class="t3-up__i">' . self::icon( 'lotus' ) . '</span><span class="t3-up__what"><strong>' . esc_html( $it[1] ) . '</strong><small>' . esc_html( $when ) . '</small></span><span class="t3-up__who">' . esc_html( $it[2] ) . '</span><span class="t3-pill' . ( $it[5] ? ' is-pending' : '' ) . '">' . esc_html( $it[5] ? __( 'Pending', 'w87-taso' ) : $it[3] ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</section></aside></div>';

		// Bottom strip.
		echo '<nav class="t3-strip" aria-label="' . esc_attr__( 'Shortcuts', 'w87-taso' ) . '">';
		foreach (
			array(
				array( 'bookings', 'calendar', __( 'Manage Bookings', 'w87-taso' ), __( 'See and control your schedule', 'w87-taso' ) ),
				array( 'clients', 'users', __( 'Grow Clients', 'w87-taso' ), __( 'Build lasting relationships', 'w87-taso' ) ),
				array( 'services', 'layers', __( 'Run Services', 'w87-taso' ), __( 'Rooms, classes, floats and more', 'w87-taso' ) ),
				array( 'calendar', 'trend', __( 'Track Performance', 'w87-taso' ), __( 'Your week at a glance', 'w87-taso' ) ),
			) as $l
		) {
			echo '<a href="' . esc_url( self::url( $l[0] ) ) . '">' . self::icon( $l[1] ) . '<span><strong>' . esc_html( $l[2] ) . '</strong><small>' . esc_html( $l[3] ) . '</small></span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</nav><p class="t-foot">' . esc_html__( 'Put the booking form on any page with the shortcode', 'w87-taso' ) . ' <code>[w87_taso]</code>.</p></div>';
	}

	/**
	 * A service thumbnail (image, else its colour).
	 *
	 * @param array $b Booking row.
	 * @return string
	 */
	public static function thumb( array $b ) {
		$img = ! empty( $b['image_id'] ) ? wp_get_attachment_image_url( (int) $b['image_id'], 'thumbnail' ) : '';
		$c   = ! empty( $b['service_color'] ) ? $b['service_color'] : ( ! empty( $b['calendar_color'] ) ? $b['calendar_color'] : '#7751aa' );
		return $img ? '<img class="t-thumb" src="' . esc_url( $img ) . '" alt="">' : '<span class="t-thumb" style="--c:' . esc_attr( $c ) . '">' . self::icon( 'lotus' ) . '</span>';
	}

	/**
	 * A list of bookings for one day.
	 *
	 * @param array  $rows  Bookings.
	 * @param string $empty Empty text.
	 * @return string
	 */
	public static function schedule( array $rows, $empty ) {
		if ( ! $rows ) {
			return '<p class="t-empty">' . esc_html( $empty ) . '</p>';
		}
		$l   = self::labels();
		$out = '<ul class="t-sched">';
		foreach ( $rows as $b ) {
			$a    = W87_Taso_Store::local( $b['starts_at'] );
			$e    = W87_Taso_Store::local( $b['ends_at'] );
			$out .= '<li style="--c:' . esc_attr( $b['staff_color'] ? $b['staff_color'] : ( $b['calendar_color'] ? $b['calendar_color'] : '#c90078' ) ) . '"><a href="' . esc_url( self::url( 'bookings', array( 'booking' => (int) $b['id'] ) ) ) . '">' . self::thumb( $b ) .
				'<span class="t-sched__what"><strong>' . esc_html( $b['service'] ) . '</strong><small>' . esc_html( wp_date( get_option( 'time_format' ), $a->getTimestamp() ) . ' – ' . wp_date( get_option( 'time_format' ), $e->getTimestamp() ) ) . '</small></span>' .
				'<span class="t-sched__who">' . esc_html( $b['client'] . ( $b['staff'] ? ' · ' . $b['staff'] : '' ) ) . '</span><span class="t-pill is-' . esc_attr( $b['status'] ) . '">' . esc_html( $l[ $b['status'] ] ) . '</span></a></li>';
		}
		return $out . '</ul>';
	}

	/**
	 * Month calendar with a dot per day that has bookings.
	 *
	 * @param string $month Y-m.
	 * @return string
	 */
	private static function month( $month ) {
		$tz    = wp_timezone();
		$utc   = new DateTimeZone( 'UTC' );
		$first = new DateTimeImmutable( $month . '-01', $tz );
		$next  = $first->modify( '+1 month' );
		$start = $first->modify( '-' . (int) $first->format( 'w' ) . ' days' );
		$cells = (int) ceil( ( (int) $first->format( 'w' ) + (int) $first->format( 't' ) ) / 7 ) * 7;
		$rows  = W87_Taso_Store::bookings(
			array(
				'from'   => $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'to'     => $start->modify( '+' . $cells . ' days' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'active' => true,
				'limit'  => 2000,
			)
		);
		$count = array();
		foreach ( $rows as $b ) {
			$d           = W87_Taso_Store::local( $b['starts_at'] )->format( 'Y-m-d' );
			$count[ $d ] = isset( $count[ $d ] ) ? $count[ $d ] + 1 : 1;
		}
		$today = wp_date( 'Y-m-d' );
		$out   = '<header><h3>' . self::icon( 'calendar' ) . esc_html__( 'Schedule', 'w87-taso' ) . '</h3><span class="t3-cal__nav"><span>' . esc_html( wp_date( 'F Y', $first->getTimestamp() ) ) . '</span><a href="' . esc_url( self::url( '', array( 'month' => $first->modify( '-1 month' )->format( 'Y-m' ) ) ) ) . '" aria-label="' . esc_attr__( 'Previous month', 'w87-taso' ) . '">‹</a><a href="' . esc_url( self::url( '', array( 'month' => $next->format( 'Y-m' ) ) ) ) . '" aria-label="' . esc_attr__( 'Next month', 'w87-taso' ) . '">›</a></span></header><div class="t3-cal__grid">';
		for ( $w = 0; $w < 7; $w++ ) {
			$out .= '<em>' . esc_html( wp_date( 'D', gmmktime( 12, 0, 0, 1, 1 + (int) $w, 2023 ) ) ) . '</em>';
		}
		for ( $i = 0; $i < $cells; $i++ ) {
			$d    = $start->modify( '+' . $i . ' days' );
			$date = $d->format( 'Y-m-d' );
			$c    = isset( $count[ $date ] ) ? $count[ $date ] : 0;
			$cls  = array();
			if ( $date === $today ) {
				$cls[] = 'is-today';
			}
			if ( $d->format( 'Y-m' ) !== $month ) {
				$cls[] = 'is-out';
			}
			if ( $c ) {
				$cls[] = 'has-bookings';
			}
			$out .= '<a href="' . esc_url( self::url( 'calendar', array( 'view' => 'day', 'date' => $date ) ) ) . '" class="' . esc_attr( implode( ' ', $cls ) ) . '"' . ( $c ? ' title="' . esc_attr( sprintf( /* translators: %d: bookings. */ _n( '%d booking', '%d bookings', $c, 'w87-taso' ), $c ) ) . '"' : '' ) . '>' . (int) $d->format( 'j' ) . '</a>';
		}
		return $out . '</div>';
	}

	/**
	 * Quick Booking form.
	 *
	 * @param array $services Services.
	 * @return string
	 */
	private static function quick( array $services ) {
		if ( ! $services ) {
			return '<p class="t-empty">' . esc_html__( 'Add a service first.', 'w87-taso' ) . '</p>';
		}
		$out = '<form class="t-quickform" data-taso-quick><label><span>' . esc_html__( 'Service', 'w87-taso' ) . '</span><select name="service" required><option value="">' . esc_html__( 'Select service', 'w87-taso' ) . '</option>';
		foreach ( $services as $s ) {
			$out .= '<option value="' . (int) $s['id'] . '" data-kind="' . esc_attr( $s['kind'] ) . '" data-staff="' . esc_attr( implode( ',', wp_list_pluck( W87_Taso_Staff::for_service( (int) $s['id'] ), 'id' ) ) ) . '">' . esc_html( $s['name'] . ' · ' . $s['duration'] . ' min' . ( 'class' === $s['kind'] ? ' · ' . __( 'Class', 'w87-taso' ) : '' ) ) . '</option>';
		}
		$out .= '</select></label><label data-taso-staffpick><span>' . esc_html__( 'With', 'w87-taso' ) . '</span><select name="staff"><option value="0">' . esc_html__( 'Anyone available', 'w87-taso' ) . '</option>';
		foreach ( W87_Taso_Staff::all( true ) as $p ) {
			$out .= '<option value="' . (int) $p['id'] . '">' . esc_html( $p['name'] ) . '</option>';
		}
		$out .= '</select></label><label><span>' . esc_html__( 'Client', 'w87-taso' ) . '</span><select name="client"><option value="">' . esc_html__( 'New client…', 'w87-taso' ) . '</option>';
		foreach ( W87_Taso_Store::clients() as $c ) {
			$out .= '<option value="' . (int) $c['id'] . '">' . esc_html( $c['name'] . ' · ' . $c['email'] ) . '</option>';
		}
		$out .= '</select></label><div class="t-new" data-taso-new><input name="name" placeholder="' . esc_attr__( 'Name', 'w87-taso' ) . '"><input name="email" type="email" placeholder="' . esc_attr__( 'Email', 'w87-taso' ) . '"><input name="phone" type="tel" placeholder="' . esc_attr__( 'Phone (optional)', 'w87-taso' ) . '"></div>';
		$out .= '<label data-taso-appt><span>' . esc_html__( 'Date', 'w87-taso' ) . '</span><input type="date" name="date" value="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"></label>';
		$out .= '<label data-taso-appt><span>' . esc_html__( 'Time', 'w87-taso' ) . '</span><select name="time"><option value="">' . esc_html__( 'Select service and date', 'w87-taso' ) . '</option></select></label>';
		$out .= '<label data-taso-class hidden><span>' . esc_html__( 'Session', 'w87-taso' ) . '</span><select name="session"><option value="">' . esc_html__( 'Select a class', 'w87-taso' ) . '</option></select></label>';
		$out .= '<p class="t-err" hidden></p><button class="t-btn is-pink is-wide">' . esc_html__( 'Book Appointment', 'w87-taso' ) . ' →</button><small class="t-hint">' . esc_html__( 'Staff bookings are confirmed straight away and the client gets a confirmation email.', 'w87-taso' ) . '</small></form>';
		return $out;
	}

	/* Bookings ----------------------------------------------------------- */

	/**
	 * Bookings: one booking, a day, or the list (upcoming, past, by status).
	 *
	 * @return void
	 */
	public static function bookings() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$id     = isset( $_GET['booking'] ) ? absint( $_GET['booking'] ) : 0;
		$day    = isset( $_GET['day'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['day'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['day'] ) ) : '';
		$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'upcoming';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$who    = isset( $_GET['staff'] ) ? absint( $_GET['staff'] ) : 0;
		// phpcs:enable
		self::open( __( 'Bookings', 'w87-taso' ), __( 'Every appointment and class seat, in one place.', 'w87-taso' ) );
		$tz  = wp_timezone();
		$utc = new DateTimeZone( 'UTC' );
		if ( $id ) {
			self::booking_view( $id );
			echo '</div>';
			return;
		}
		$q = array(
			'search' => $search,
			'staff'  => $who,
		);
		if ( '' !== $day ) {
			$d       = new DateTimeImmutable( $day, $tz );
			$q      += array(
				'from' => $d->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
				'to'   => $d->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			);
			$heading = wp_date( 'l, ' . get_option( 'date_format' ), $d->getTimestamp() );
		} elseif ( 'past' === $view ) {
			$q      += array(
				'to'    => ( new DateTimeImmutable( 'now', $utc ) )->format( 'Y-m-d H:i:s' ),
				'order' => 'desc',
				'limit' => 200,
			);
			$heading = __( 'Past', 'w87-taso' );
		} elseif ( in_array( $view, W87_Taso_Store::STATUSES, true ) ) {
			$q      += array(
				'status' => $view,
				'order'  => 'desc',
				'limit'  => 200,
			);
			$heading = self::labels()[ $view ];
		} elseif ( 'all' === $view ) {
			$q      += array(
				'order' => 'desc',
				'limit' => 200,
			);
			$heading = '' !== $search ? sprintf( /* translators: %s: search. */ __( 'Results for "%s"', 'w87-taso' ), $search ) : __( 'All bookings', 'w87-taso' );
		} else {
			$q      += array(
				'from'   => ( new DateTimeImmutable( 'now', $utc ) )->format( 'Y-m-d H:i:s' ),
				'active' => true,
			);
			$heading = __( 'Upcoming', 'w87-taso' );
		}
		$rows = W87_Taso_Store::bookings( $q );
		echo '<section class="t-card"><header><h2>' . esc_html( $heading ) . ' <small>' . esc_html( number_format_i18n( count( $rows ) ) ) . '</small></h2><nav class="t-filter">';
		foreach ( array( 'upcoming' => __( 'Upcoming', 'w87-taso' ), 'pending' => __( 'Pending', 'w87-taso' ), 'waitlist' => __( 'Waitlist', 'w87-taso' ), 'past' => __( 'Past', 'w87-taso' ), 'cancelled' => __( 'Cancelled', 'w87-taso' ) ) as $k => $l ) {
			echo '<a class="' . ( '' === $day && $view === $k ? 'is-on' : '' ) . '" href="' . esc_url( self::url( 'bookings', array_filter( array( 'view' => $k, 'staff' => $who ) ) ) ) . '">' . esc_html( $l ) . '</a>';
		}
		echo '</nav><form method="get" class="t-searchrow"><input type="hidden" name="page" value="w87-taso-bookings"><input type="hidden" name="view" value="' . esc_attr( $view ) . '"><select name="staff" onchange="this.form.submit()"><option value="0">' . esc_html__( 'All staff', 'w87-taso' ) . '</option>';
		foreach ( W87_Taso_Staff::all() as $p ) {
			echo '<option value="' . (int) $p['id'] . '"' . selected( $who, (int) $p['id'], false ) . '>' . esc_html( $p['name'] ) . '</option>';
		}
		echo '</select><input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search client or service', 'w87-taso' ) . '"></form></header>';
		if ( ! $rows ) {
			echo '<p class="t-empty">' . esc_html__( 'No bookings here.', 'w87-taso' ) . '</p>';
		} else {
			$l    = self::labels();
			$last = '';
			echo '<table class="t-table"><thead><tr><th>' . esc_html__( 'When', 'w87-taso' ) . '</th><th>' . esc_html__( 'Service', 'w87-taso' ) . '</th><th>' . esc_html__( 'Client', 'w87-taso' ) . '</th><th>' . esc_html__( 'With', 'w87-taso' ) . '</th><th>' . esc_html__( 'Status', 'w87-taso' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $b ) {
				$a = W87_Taso_Store::local( $b['starts_at'] );
				$d = wp_date( 'l, ' . get_option( 'date_format' ), $a->getTimestamp() );
				if ( $d !== $last && '' === $day ) {
					echo '<tr class="t-dayrow"><th colspan="6">' . esc_html( $d ) . '</th></tr>';
					$last = $d;
				}
				echo '<tr><td>' . esc_html( wp_date( get_option( 'time_format' ), $a->getTimestamp() ) ) . '</td><td><strong>' . esc_html( $b['service'] ) . '</strong>' . ( $b['session_id'] ? '<small>' . esc_html__( 'Class seat', 'w87-taso' ) . '</small>' : '' ) . '</td><td>' . esc_html( $b['client'] ) . '<small>' . esc_html( $b['email'] ) . '</small></td><td>' . ( $b['staff'] ? '<i class="t-dot" style="--c:' . esc_attr( $b['staff_color'] ) . '"></i>' . esc_html( $b['staff'] ) : '' ) . '<small>' . esc_html( (string) $b['calendar'] ) . '</small></td><td><span class="t-pill is-' . esc_attr( $b['status'] ) . '">' . esc_html( $l[ $b['status'] ] ) . '</span></td><td>' . self::actions( $b, true ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
			}
			echo '</tbody></table>';
		}
		echo '</section></div>';
	}

	/**
	 * Status buttons for a booking.
	 *
	 * @param array $b       Booking.
	 * @param bool  $compact With an Open link.
	 * @return string
	 */
	public static function actions( array $b, $compact = false ) {
		$out  = '<form class="t-acts" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'status' ) . '<input type="hidden" name="id" value="' . (int) $b['id'] . '">';
		$next = array(
			'pending'   => array( 'confirmed', 'cancelled' ),
			'confirmed' => array( 'completed', 'no_show', 'cancelled' ),
			'completed' => array(),
			'cancelled' => array( 'confirmed' ),
			'no_show'   => array( 'completed' ),
			'waitlist'  => array( 'cancelled' ),
		);
		$text = array(
			'confirmed' => __( 'Confirm', 'w87-taso' ),
			'completed' => __( 'Done', 'w87-taso' ),
			'no_show'   => __( 'No-show', 'w87-taso' ),
			'cancelled' => __( 'Cancel', 'w87-taso' ),
		);
		foreach ( isset( $next[ $b['status'] ] ) ? $next[ $b['status'] ] : array() as $to ) {
			if ( ! current_user_can( self::CAP ) && ! in_array( $to, array( 'completed', 'no_show' ), true ) ) {
				continue;
			}
			if ( 'confirmed' === $to && 'cancelled' === $b['status'] ) {
				$text['confirmed'] = __( 'Restore', 'w87-taso' );
			}
			$out .= '<button name="status" value="' . esc_attr( $to ) . '" class="t-mini is-' . esc_attr( $to ) . '"' . ( 'cancelled' === $to ? ' data-taso-confirm="' . esc_attr__( 'Yes, cancel and email the client', 'w87-taso' ) . '"' : '' ) . '>' . esc_html( $text[ $to ] ) . '</button>';
		}
		if ( $compact && current_user_can( self::CAP ) ) {
			$out .= '<a class="t-mini" href="' . esc_url( self::url( 'bookings', array( 'booking' => (int) $b['id'] ) ) ) . '">' . esc_html__( 'Open', 'w87-taso' ) . '</a>';
		}
		return $out . '</form>';
	}

	/**
	 * One booking.
	 *
	 * @param int $id Booking.
	 * @return void
	 */
	private static function booking_view( $id ) {
		$b = W87_Taso_Store::booking( $id );
		if ( ! $b ) {
			echo '<p class="t-empty">' . esc_html__( 'That booking was not found.', 'w87-taso' ) . '</p>';
			return;
		}
		$l = self::labels();
		echo '<section class="t-card t-detail"><header><h2>' . esc_html( $b['service'] ) . ' <span class="t-pill is-' . esc_attr( $b['status'] ) . '">' . esc_html( $l[ $b['status'] ] ) . '</span></h2><a href="' . esc_url( self::url( 'bookings' ) ) . '">← ' . esc_html__( 'All bookings', 'w87-taso' ) . '</a></header><dl>';
		$rows = array(
			__( 'When', 'w87-taso' )     => W87_Taso_Mail::when( $b ),
			__( 'With', 'w87-taso' )     => (string) $b['staff'],
			__( 'Room', 'w87-taso' )     => (string) $b['calendar'],
			__( 'Client', 'w87-taso' )   => $b['client'],
			__( 'Email', 'w87-taso' )    => $b['email'],
			__( 'Phone', 'w87-taso' )    => $b['phone'],
			__( 'Price', 'w87-taso' )    => (float) $b['price'] > 0 ? self::money( $b['price'] ) . ' · ' . __( 'paid at the visit', 'w87-taso' ) : __( 'Free', 'w87-taso' ),
			__( 'Notes', 'w87-taso' )    => $b['notes'],
			__( 'Booked', 'w87-taso' )   => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), W87_Taso_Store::local( $b['created'] )->getTimestamp() ) . ' · ' . ( 'admin' === $b['source'] ? __( 'by staff', 'w87-taso' ) : __( 'on the site', 'w87-taso' ) ),
		);
		foreach ( $rows as $k => $v ) {
			if ( '' !== (string) $v ) {
				echo '<dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
			}
		}
		echo '</dl>' . self::actions( $b ) . '<p class="t-hint">' . ( $b['session_id'] ? '<a href="' . esc_url( self::url( 'classes', array( 'session' => (int) $b['session_id'] ) ) ) . '">' . esc_html__( 'Class session', 'w87-taso' ) . '</a> · ' : '' ) . '<a href="' . esc_url( self::url( 'clients', array( 'client' => (int) $b['client_id'] ) ) ) . '">' . esc_html__( 'Client history', 'w87-taso' ) . '</a> · <a href="' . esc_url( W87_Taso_Mail::manage_url( $b ) ) . '" target="_blank" rel="noopener">' . esc_html__( "The client's booking page", 'w87-taso' ) . '</a></p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
	}

	/* Clients ------------------------------------------------------------ */

	/**
	 * Clients list, or one client with their bookings.
	 *
	 * @return void
	 */
	public static function clients() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$id     = isset( $_GET['client'] ) ? absint( $_GET['client'] ) : 0;
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:enable
		self::open( __( 'Clients', 'w87-taso' ), __( 'Your clients are yours: they live on your site.', 'w87-taso' ) );
		if ( $id ) {
			$c = W87_Taso_Store::client( $id );
			if ( ! $c ) {
				echo '<p class="t-empty">' . esc_html__( 'That client was not found.', 'w87-taso' ) . '</p></div>';
				return;
			}
			$rows = W87_Taso_Store::bookings(
				array(
					'client' => $id,
					'order'  => 'desc',
				)
			);
			$l    = self::labels();
			echo '<section class="t-card t-detail"><header><h2>' . esc_html( $c['name'] ) . '</h2><a href="' . esc_url( self::url( 'clients' ) ) . '">← ' . esc_html__( 'All clients', 'w87-taso' ) . '</a></header>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-formgrid">' . self::form( 'client' ) . '<input type="hidden" name="id" value="' . (int) $id . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
			echo '<label><span>' . esc_html__( 'Name', 'w87-taso' ) . '</span><input name="name" value="' . esc_attr( $c['name'] ) . '"></label><label><span>' . esc_html__( 'Email', 'w87-taso' ) . '</span><input name="email" type="email" value="' . esc_attr( $c['email'] ) . '"></label><label><span>' . esc_html__( 'Phone', 'w87-taso' ) . '</span><input name="phone" value="' . esc_attr( $c['phone'] ) . '"></label>';
			echo '<label class="is-wide"><span>' . esc_html__( 'Private notes', 'w87-taso' ) . '</span><textarea name="notes" rows="3">' . esc_textarea( (string) $c['notes'] ) . '</textarea></label><button class="t-btn is-pink">' . esc_html__( 'Save client', 'w87-taso' ) . '</button></form>';
			echo '<h3>' . esc_html__( 'Bookings', 'w87-taso' ) . '</h3>';
			if ( ! $rows ) {
				echo '<p class="t-empty">' . esc_html__( 'No bookings yet.', 'w87-taso' ) . '</p>';
			}
			echo '<ul class="t-hist">';
			foreach ( $rows as $b ) {
				echo '<li><a href="' . esc_url( self::url( 'bookings', array( 'booking' => (int) $b['id'] ) ) ) . '">' . esc_html( W87_Taso_Mail::when( $b ) ) . ' · <strong>' . esc_html( $b['service'] ) . '</strong></a><span class="t-pill is-' . esc_attr( $b['status'] ) . '">' . esc_html( $l[ $b['status'] ] ) . '</span></li>';
			}
			echo '</ul></section></div>';
			return;
		}
		$rows = W87_Taso_Store::clients( $search );
		echo '<section class="t-card"><header><h2>' . esc_html__( 'Clients', 'w87-taso' ) . ' <small>' . esc_html( number_format_i18n( count( $rows ) ) ) . '</small></h2><form method="get"><input type="hidden" name="page" value="w87-taso-clients"><input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search name, email or phone', 'w87-taso' ) . '"></form></header>';
		if ( ! $rows ) {
			echo '<p class="t-empty">' . esc_html__( 'Clients appear here when they book.', 'w87-taso' ) . '</p>';
		} else {
			echo '<table class="t-table"><thead><tr><th>' . esc_html__( 'Name', 'w87-taso' ) . '</th><th>' . esc_html__( 'Email', 'w87-taso' ) . '</th><th>' . esc_html__( 'Phone', 'w87-taso' ) . '</th><th>' . esc_html__( 'Bookings', 'w87-taso' ) . '</th><th>' . esc_html__( 'Last visit', 'w87-taso' ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $c ) {
				echo '<tr><td><a href="' . esc_url( self::url( 'clients', array( 'client' => (int) $c['id'] ) ) ) . '"><strong>' . esc_html( '' !== $c['name'] ? $c['name'] : $c['email'] ) . '</strong></a></td><td>' . esc_html( $c['email'] ) . '</td><td>' . esc_html( $c['phone'] ) . '</td><td>' . esc_html( number_format_i18n( (int) $c['bookings'] ) ) . '</td><td>' . esc_html( $c['last_visit'] ? wp_date( get_option( 'date_format' ), W87_Taso_Store::local( $c['last_visit'] )->getTimestamp() ) : '—' ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section></div>';
	}

	/* Services and calendars --------------------------------------------- */

	/**
	 * Services and calendars.
	 *
	 * @return void
	 */
	public static function services() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$cal  = isset( $_GET['calendar'] ) ? sanitize_key( wp_unslash( $_GET['calendar'] ) ) : '';
		// phpcs:enable
		self::open( __( 'Services', 'w87-taso' ), __( 'What people can book, who offers it and which room it uses.', 'w87-taso' ) );
		$cals = W87_Taso_Store::calendars();
		if ( '' !== $edit ) {
			$s = 'new' === $edit ? array() : (array) W87_Taso_Store::service( (int) $edit );
			$v = static function ( $k, $d = '' ) use ( $s ) {
				return isset( $s[ $k ] ) ? $s[ $k ] : $d;
			};
			$img = $v( 'image_id', 0 ) ? wp_get_attachment_image_url( (int) $v( 'image_id' ), 'medium' ) : '';
			echo '<section class="t-card t-detail"><header><h2>' . esc_html( $s ? $v( 'name' ) : __( 'New service', 'w87-taso' ) ) . '</h2><a href="' . esc_url( self::url( 'services' ) ) . '">← ' . esc_html__( 'All services', 'w87-taso' ) . '</a></header>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-formgrid">' . self::form( 'service' ) . '<input type="hidden" name="id" value="' . esc_attr( $v( 'id' ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
			echo '<label class="is-wide"><span>' . esc_html__( 'Name', 'w87-taso' ) . '</span><input name="name" required value="' . esc_attr( $v( 'name' ) ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Category', 'w87-taso' ) . '</span><input name="category" value="' . esc_attr( $v( 'category' ) ) . '" placeholder="' . esc_attr__( 'Float, Massage…', 'w87-taso' ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Type', 'w87-taso' ) . '</span><select name="kind" data-taso-kind><option value="appointment">' . esc_html__( 'Appointment (one client at a time)', 'w87-taso' ) . '</option><option value="class"' . selected( $v( 'kind' ), 'class', false ) . '>' . esc_html__( 'Class or workshop (group, set seats)', 'w87-taso' ) . '</option></select></label>';
			echo '<label data-taso-cap' . ( 'class' === $v( 'kind' ) ? '' : ' hidden' ) . '><span>' . esc_html__( 'Seats per session', 'w87-taso' ) . '</span><input type="number" name="capacity" min="1" max="999" value="' . esc_attr( $v( 'capacity', 10 ) ? $v( 'capacity', 10 ) : 10 ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Room', 'w87-taso' ) . '</span><select name="calendar_id"><option value="0">' . esc_html__( 'No room needed (call, home visit…)', 'w87-taso' ) . '</option>';
			foreach ( $cals as $c ) {
				echo '<option value="' . (int) $c['id'] . '"' . selected( (int) $v( 'calendar_id' ), (int) $c['id'], false ) . '>' . esc_html( $c['name'] ) . '</option>';
			}
			echo '</select></label>';
			echo '<label><span>' . esc_html__( 'Length (minutes)', 'w87-taso' ) . '</span><input type="number" name="duration" min="5" max="720" step="5" value="' . esc_attr( $v( 'duration', 60 ) ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Price', 'w87-taso' ) . '</span><input type="number" name="price" min="0" step="0.01" value="' . esc_attr( $v( 'price', 0 ) ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Buffer before (minutes)', 'w87-taso' ) . '</span><input type="number" name="buffer_before" min="0" max="240" step="5" value="' . esc_attr( $v( 'buffer_before', 0 ) ) . '"></label>';
			echo '<label><span>' . esc_html__( 'Buffer after (minutes)', 'w87-taso' ) . '</span><input type="number" name="buffer_after" min="0" max="240" step="5" value="' . esc_attr( $v( 'buffer_after', 0 ) ) . '"></label>';
			echo '<label class="is-wide"><span>' . esc_html__( 'Description', 'w87-taso' ) . '</span><textarea name="description" rows="3">' . esc_textarea( wp_strip_all_tags( (string) $v( 'description' ) ) ) . '</textarea></label>';
			echo '<div class="t-image is-wide"><span>' . esc_html__( 'Image', 'w87-taso' ) . '</span><input type="hidden" name="image_id" value="' . esc_attr( $v( 'image_id', 0 ) ) . '" data-taso-image>' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : '' ) . '<button type="button" class="t-btn" data-taso-pick>' . esc_html__( 'Choose image', 'w87-taso' ) . '</button></div>';
			echo '<label><span>' . esc_html__( 'Colour', 'w87-taso' ) . '</span><input type="color" name="color" value="' . esc_attr( $v( 'color' ) ? $v( 'color' ) : '#7751aa' ) . '"></label>';
			$team = W87_Taso_Staff::all();
			echo '<fieldset class="t-pick is-wide"><legend>' . esc_html__( 'Who offers this', 'w87-taso' ) . '</legend><input type="hidden" name="staff[]" value="0">';
			if ( ! $team ) {
				echo '<p class="t-hint">' . esc_html__( 'No staff yet. Without staff, a service only needs its room to be free.', 'w87-taso' ) . ' <a href="' . esc_url( self::url( 'staff', array( 'edit' => 'new' ) ) ) . '">' . esc_html__( 'Add staff', 'w87-taso' ) . '</a></p>';
			}
			foreach ( $team as $p ) {
				echo '<label class="t-check"><input type="checkbox" name="staff[]" value="' . (int) $p['id'] . '"' . checked( $s && in_array( (int) $v( 'id' ), $p['services'], true ), true, false ) . '> <i class="t-dot" style="--c:' . esc_attr( $p['color'] ) . '"></i>' . esc_html( $p['name'] ) . '</label>';
			}
			echo '<p class="t-hint">' . esc_html__( 'Clients can choose who they see, or "anyone available". Leave everyone unticked when only the room matters, like a float.', 'w87-taso' ) . '</p></fieldset>';
			echo '<label class="t-check"><input type="checkbox" name="active" value="1"' . checked( ! $s || (int) $v( 'active' ), true, false ) . '> ' . esc_html__( 'Bookable on the site', 'w87-taso' ) . '</label>';
			echo '<button class="t-btn is-pink">' . esc_html__( 'Save service', 'w87-taso' ) . '</button></form></section></div>';
			return;
		}
		if ( '' !== $cal ) {
			$c = 'new' === $cal ? array( 'id' => '', 'name' => '', 'color' => '#c90078', 'hours' => W87_Taso_Store::default_hours() ) : W87_Taso_Store::calendar( (int) $cal );
			if ( ! $c ) {
				echo '<p class="t-empty">' . esc_html__( 'That room was not found.', 'w87-taso' ) . '</p></div>';
				return;
			}
			echo '<section class="t-card t-detail"><header><h2>' . esc_html( '' !== $c['name'] ? $c['name'] : __( 'New room', 'w87-taso' ) ) . '</h2><a href="' . esc_url( self::url( 'services' ) ) . '">← ' . esc_html__( 'Services', 'w87-taso' ) . '</a></header>';
			echo '<p class="t-hint">' . esc_html__( 'A room (or any shared resource) can hold one booking at a time. Set when it is open; staff hours are set on each person.', 'w87-taso' ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-formgrid">' . self::form( 'calendar' ) . '<input type="hidden" name="id" value="' . esc_attr( $c['id'] ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
			echo '<label><span>' . esc_html__( 'Name', 'w87-taso' ) . '</span><input name="name" required value="' . esc_attr( $c['name'] ) . '"></label><label><span>' . esc_html__( 'Colour', 'w87-taso' ) . '</span><input type="color" name="color" value="' . esc_attr( $c['color'] ) . '"></label>';
			echo '<div class="t-hours is-wide"><span>' . esc_html__( 'Opening hours', 'w87-taso' ) . '</span>';
			for ( $d = 0; $d < 7; $d++ ) {
				$r = isset( $c['hours'][ $d ] ) ? (array) $c['hours'][ $d ] : array();
				echo '<div class="t-day"><strong>' . esc_html( wp_date( 'l', gmmktime( 12, 0, 0, 1, 1 + (int) $d, 2023 ) ) ) . '</strong><div data-taso-ranges="' . (int) $d . '">';
				foreach ( $r as $i => $range ) {
					echo '<span class="t-range"><input type="time" name="hours[' . (int) $d . '][' . (int) $i . '][0]" value="' . esc_attr( $range[0] ) . '"> – <input type="time" name="hours[' . (int) $d . '][' . (int) $i . '][1]" value="' . esc_attr( $range[1] ) . '"><button type="button" data-taso-del aria-label="' . esc_attr__( 'Remove', 'w87-taso' ) . '">×</button></span>';
				}
				echo '</div><button type="button" class="t-mini" data-taso-add="' . (int) $d . '">+ ' . esc_html__( 'Hours', 'w87-taso' ) . '</button>' . ( $r ? '' : '<em>' . esc_html__( 'Closed', 'w87-taso' ) . '</em>' ) . '</div>';
			}
			echo '</div><button class="t-btn is-pink">' . esc_html__( 'Save room', 'w87-taso' ) . '</button></form></section></div>';
			return;
		}
		$services = W87_Taso_Store::services();
		echo '<section class="t-card"><header><h2>' . esc_html__( 'Services', 'w87-taso' ) . ' <small>' . esc_html( number_format_i18n( count( $services ) ) ) . '</small></h2><a class="t-btn is-pink" href="' . esc_url( self::url( 'services', array( 'edit' => 'new' ) ) ) . '">+ ' . esc_html__( 'Add service', 'w87-taso' ) . '</a></header>';
		if ( ! $services ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'samples' ) . '<p class="t-empty">' . esc_html__( 'No services yet.', 'w87-taso' ) . ' <button class="t-mini">' . esc_html__( 'Add sample services', 'w87-taso' ) . '</button></p></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		} else {
			$byc = array();
			foreach ( $cals as $c ) {
				$byc[ $c['id'] ] = $c;
			}
			echo '<table class="t-table"><thead><tr><th>' . esc_html__( 'Service', 'w87-taso' ) . '</th><th>' . esc_html__( 'Category', 'w87-taso' ) . '</th><th>' . esc_html__( 'Length', 'w87-taso' ) . '</th><th>' . esc_html__( 'Price', 'w87-taso' ) . '</th><th>' . esc_html__( 'Who', 'w87-taso' ) . '</th><th>' . esc_html__( 'Room', 'w87-taso' ) . '</th><th>' . esc_html__( 'On the site', 'w87-taso' ) . '</th></tr></thead><tbody>';
			foreach ( $services as $s ) {
				$c   = isset( $byc[ $s['calendar_id'] ] ) ? $byc[ $s['calendar_id'] ] : null;
				$who = wp_list_pluck( W87_Taso_Staff::for_service( (int) $s['id'] ), 'name' );
				echo '<tr><td><a href="' . esc_url( self::url( 'services', array( 'edit' => (int) $s['id'] ) ) ) . '"><strong>' . esc_html( $s['name'] ) . '</strong></a></td><td>' . esc_html( $s['category'] ) . ( 'class' === $s['kind'] ? '<small>' . esc_html( sprintf( /* translators: %d: seats. */ __( 'Class · %d seats', 'w87-taso' ), $s['capacity'] ) ) . '</small>' : '' ) . '</td><td>' . esc_html( $s['duration'] . ' min' . ( $s['buffer_before'] || $s['buffer_after'] ? ' (+' . $s['buffer_before'] . '/' . $s['buffer_after'] . ')' : '' ) ) . '</td><td>' . esc_html( (float) $s['price'] > 0 ? self::money( $s['price'] ) : __( 'Free', 'w87-taso' ) ) . '</td><td>' . esc_html( $who ? implode( ', ', $who ) : '—' ) . '</td><td>' . ( $c ? '<i class="t-dot" style="--c:' . esc_attr( $c['color'] ) . '"></i>' . esc_html( $c['name'] ) : '—' ) . '</td><td>' . ( $s['active'] ? '✓' : '<span class="t-muted">' . esc_html__( 'Hidden', 'w87-taso' ) . '</span>' ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section><section class="t-card"><header><h2>' . esc_html__( 'Rooms', 'w87-taso' ) . '</h2><a class="t-btn" href="' . esc_url( self::url( 'services', array( 'calendar' => 'new' ) ) ) . '">+ ' . esc_html__( 'Add room', 'w87-taso' ) . '</a></header><div class="t-cals">';
		foreach ( $cals as $c ) {
			$days = array();
			for ( $d = 0; $d < 7; $d++ ) {
				if ( ! empty( $c['hours'][ $d ] ) ) {
					$days[] = wp_date( 'D', gmmktime( 12, 0, 0, 1, 1 + (int) $d, 2023 ) );
				}
			}
			echo '<a class="t-calcard" style="--c:' . esc_attr( $c['color'] ) . '" href="' . esc_url( self::url( 'services', array( 'calendar' => (int) $c['id'] ) ) ) . '"><strong>' . esc_html( $c['name'] ) . '</strong><small>' . esc_html( $days ? implode( ' · ', $days ) : __( 'Closed every day', 'w87-taso' ) ) . '</small></a>';
		}
		echo '</div></section></div>';
	}

	/* Settings ----------------------------------------------------------- */

	/**
	 * Settings.
	 *
	 * @return void
	 */
	public static function settings() {
		$s = W87_Taso_Store::settings();
		self::open( __( 'Settings', 'w87-taso' ), __( 'How booking works on your site.', 'w87-taso' ) );
		echo '<section class="t-card"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="t-formgrid">' . self::form( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		echo '<label><span>' . esc_html__( 'Business name (in emails)', 'w87-taso' ) . '</span><input name="business" value="' . esc_attr( $s['business'] ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Send booking notices to', 'w87-taso' ) . '</span><input type="email" name="email" value="' . esc_attr( $s['email'] ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Currency symbol', 'w87-taso' ) . '</span><input name="currency" value="' . esc_attr( $s['currency'] ) . '" maxlength="4"></label>';
		echo '<label><span>' . esc_html__( 'Offer times every', 'w87-taso' ) . '</span><select name="step">';
		foreach ( array( 5, 10, 15, 20, 30, 60 ) as $n ) {
			echo '<option value="' . (int) $n . '"' . selected( (int) $s['step'], $n, false ) . '>' . esc_html( $n . ' min' ) . '</option>';
		}
		echo '</select></label>';
		echo '<label><span>' . esc_html__( 'Minimum notice (hours)', 'w87-taso' ) . '</span><input type="number" name="notice" min="0" max="168" value="' . esc_attr( $s['notice'] ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Book up to (days ahead)', 'w87-taso' ) . '</span><input type="number" name="horizon" min="1" max="365" value="' . esc_attr( $s['horizon'] ) . '"></label>';
		echo '<label class="t-check is-wide"><input type="checkbox" name="auto_confirm" value="1"' . checked( (int) $s['auto_confirm'], 1, false ) . '> ' . esc_html__( 'Confirm online bookings straight away (otherwise they wait for you as Pending)', 'w87-taso' ) . '</label>';
		echo '<label class="is-wide"><span>' . esc_html__( 'Closed days (YYYY-MM-DD, one per line)', 'w87-taso' ) . '</span><textarea name="closed" rows="3">' . esc_textarea( implode( "\n", (array) $s['closed'] ) ) . '</textarea></label>';
		foreach ( array( 'banner_image' => __( 'Banner picture (the top of every Taso screen)', 'w87-taso' ), 'start_image' => __( 'Get started picture (dashboard, before services exist)', 'w87-taso' ) ) as $k => $l ) {
			$im = $s[ $k ] ? wp_get_attachment_image_url( (int) $s[ $k ], 'medium' ) : '';
			echo '<div class="t-image"><span>' . esc_html( $l ) . '</span><input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $s[ $k ] ) . '" data-taso-image>' . ( $im ? '<img src="' . esc_url( $im ) . '" alt="">' : '' ) . '<button type="button" class="t-btn" data-taso-pick>' . esc_html__( 'Choose picture', 'w87-taso' ) . '</button> <button type="button" class="t-mini" data-taso-clear>' . esc_html__( 'Use the drawing', 'w87-taso' ) . '</button></div>';
		}
		echo '<label class="is-wide"><span>' . esc_html__( 'Cancellation policy (shown to clients)', 'w87-taso' ) . '</span><textarea name="policy" rows="2">' . esc_textarea( $s['policy'] ) . '</textarea></label>';
		echo '<button class="t-btn is-pink">' . esc_html__( 'Save settings', 'w87-taso' ) . '</button></form></section>';
		echo '<section class="t-card"><h2>' . esc_html__( 'Put booking on your site', 'w87-taso' ) . '</h2><p>' . esc_html__( 'Add the booking form to any page (in a Shortcode block, or a Text element in Viza):', 'w87-taso' ) . '</p><p><code>[w87_taso]</code> · <code>[w87_taso category="Massage Therapy"]</code> · <code>[w87_taso service="3"]</code></p></section></div>';
	}

	/* Form posts --------------------------------------------------------- */

	/**
	 * Every admin form.
	 *
	 * @return void
	 */
	public static function handle() {
		check_admin_referer( self::ACTION );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$post = wp_unslash( $_POST );
		// phpcs:enable
		if ( ! current_user_can( self::CAP ) ) {
			// Staff may only mark their own bookings done or no-show.
			$me = W87_Taso_Staff::for_user( get_current_user_id() );
			$b  = 'status' === $do && isset( $post['id'] ) ? W87_Taso_Store::booking( absint( $post['id'] ) ) : null;
			if ( ! current_user_can( W87_Taso_Staff::CAP ) || ! $me || ! $b || (int) $b['staff_id'] !== (int) $me['id'] || ! in_array( isset( $post['status'] ) ? $post['status'] : '', array( 'completed', 'no_show' ), true ) ) {
				wp_die( esc_html__( 'You do not have permission to do this.', 'w87-taso' ), 403 );
			}
		}
		W87_Taso_Store::flush();
		$back = wp_get_referer() ? wp_get_referer() : self::url();
		$msg  = '';
		switch ( $do ) {
			case 'status':
				W87_Taso_Store::set_status( absint( $post['id'] ), sanitize_key( $post['status'] ) );
				$msg = __( 'Booking updated.', 'w87-taso' );
				break;
			case 'service':
				$id   = W87_Taso_Store::save_service( $post );
				$back = self::url( 'services' );
				$msg  = __( 'Service saved.', 'w87-taso' );
				break;
			case 'calendar':
				W87_Taso_Store::save_calendar( $post );
				$back = self::url( 'services' );
				$msg  = __( 'Room saved.', 'w87-taso' );
				break;
			case 'samples':
				$n   = W87_Taso_Store::add_samples();
				/* translators: %d: services. */
				$msg = sprintf( __( '%d sample services added, with rooms, staff and a weekly class. Change them to yours under Services and Staff.', 'w87-taso' ), $n );
				break;
			case 'settings':
				W87_Taso_Store::save_settings( $post );
				$msg = __( 'Settings saved.', 'w87-taso' );
				break;
			case 'staff':
				$id   = W87_Taso_Staff::save( $post );
				$back = self::url( 'staff', array( 'edit' => $id ) );
				$msg  = __( 'Saved.', 'w87-taso' );
				if ( ! empty( $post['give_login'] ) ) {
					$r   = W87_Taso_Staff::give_login( $id );
					$msg = is_wp_error( $r ) ? $r->get_error_message() : __( 'Saved. They have a login now and an email to set their password.', 'w87-taso' );
				}
				break;
			case 'staff_logout':
				W87_Taso_Staff::remove_login( absint( $post['id'] ) );
				$msg = __( 'Their Taso access was removed. The WordPress account itself was kept.', 'w87-taso' );
				break;
			case 'schedule':
				$r    = W87_Taso_Classes::schedule( $post );
				$back = self::url( 'classes' );
				/* translators: %d: sessions. */
				$msg = sprintf( _n( '%d session scheduled.', '%d sessions scheduled.', $r['added'], 'w87-taso' ), $r['added'] );
				if ( $r['skipped'] ) {
					/* translators: %s: dates. */
					$msg .= ' ' . sprintf( __( 'Skipped (room or person busy): %s', 'w87-taso' ), implode( ', ', $r['skipped'] ) );
				}
				break;
			case 'cancel_session':
				$n   = W87_Taso_Classes::cancel_session( absint( $post['id'] ) );
				/* translators: %d: people. */
				$msg = sprintf( _n( 'Session cancelled. %d person was emailed.', 'Session cancelled. %d people were emailed.', $n, 'w87-taso' ), $n );
				break;
			case 'client':
				global $wpdb;
				$email = sanitize_email( isset( $post['email'] ) ? $post['email'] : '' );
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					W87_Taso_Store::t( 'clients' ),
					array_merge(
						array(
							'name'  => sanitize_text_field( $post['name'] ),
							'phone' => sanitize_text_field( $post['phone'] ),
							'notes' => sanitize_textarea_field( $post['notes'] ),
						),
						is_email( $email ) ? array( 'email' => $email ) : array()
					),
					array( 'id' => absint( $post['id'] ) )
				);
				$msg = __( 'Client saved.', 'w87-taso' );
				break;
		}
		wp_safe_redirect( add_query_arg( 'taso_msg', rawurlencode( $msg ), remove_query_arg( 'taso_msg', $back ) ) );
		exit;
	}
}
