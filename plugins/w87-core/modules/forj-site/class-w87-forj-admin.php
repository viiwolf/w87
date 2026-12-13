<?php
/**
 * Forj screens: Release review (the mockup), Packages, Backups, Sites.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
final class W87_Forj_Admin {

	const CAP    = 'manage_options';
	const ACTION = 'w87_forj_site';
	const SLUG   = 'w87-core-forj-site';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 13 );
		add_filter( 'submenu_file', array( __CLASS__, 'highlight' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_w87_forj_site_download', array( __CLASS__, 'download' ) );
	}

	/**
	 * Menu.
	 *
	 * @return void
	 */
	public static function menu() {
		// Hidden pages (no parent): they are reached from the tabs on Core's
		// Forj screen, and W87 Core > Forj stays highlighted on them.
		$pages = array(
			''         => array( __( 'Site release', 'w87-core' ), 'release' ),
			'packages' => array( __( 'Site packages', 'w87-core' ), 'packages' ),
			'backups'  => array( __( 'Backups', 'w87-core' ), 'backups' ),
			'sites'    => array( __( 'Connected sites', 'w87-core' ), 'sites' ),
		);
		foreach ( $pages as $k => $p ) {
			$slug = self::SLUG . ( '' !== $k ? '-' . $k : '' );
			add_submenu_page( '', $p[0], $p[0], self::CAP, $slug, array( __CLASS__, $p[1] ) );
		}
	}

	/**
	 * Open the W87 Core menu on these screens.
	 *
	 * @param string $file Parent file.
	 * @return string
	 */
	public static function parent( $file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return 0 === strpos( $page, self::SLUG ) ? 'w87-core' : $file;
	}

	/**
	 * Keep W87 Core > Forj highlighted on these screens.
	 *
	 * @param string|null $file Submenu file.
	 * @return string|null
	 */
	public static function highlight( $file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return 0 === strpos( $page, self::SLUG ) ? 'w87-core-forj' : $file;
	}

	/**
	 * Assets.
	 *
	 * @return void
	 */
	public static function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 !== strpos( $page, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'w87-forj-admin', W87_CORE_URL . 'assets/forj-site/admin.css', array(), W87_CORE_VERSION );
		wp_enqueue_script( 'w87-forj-admin', W87_CORE_URL . 'assets/forj-site/admin.js', array(), W87_CORE_VERSION, true );
		wp_localize_script(
			'w87-forj-admin',
			'w87Forj',
			array(
				'rest'  => esc_url_raw( rest_url( W87_Forj_Remote::NS ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'job'   => W87_Forj_Job::busy() ? W87_Forj_Job::current() : null,
			)
		);
	}

	/* Helpers ------------------------------------------------------------ */

	/**
	 * Screen URL.
	 *
	 * @param string $page Suffix.
	 * @param array  $args Args.
	 * @return string
	 */
	public static function url( $page = '', array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG . ( '' !== $page ? '-' . $page : '' ) ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Icon.
	 *
	 * @param string $n Name.
	 * @return string
	 */
	public static function icon( $n ) {
		$p = array(
			'swap'   => 'M7 4 3 8l4 4 M3 8h14 M17 20l4-4-4-4 M21 16H7',
			'box'    => 'M12 3 3 7.5v9L12 21l9-4.5v-9z M3 7.5 12 12l9-4.5 M12 12v9',
			'server' => 'M4 4h16v6H4z M4 14h16v6H4z M8 7h.01 M8 17h.01',
			'globe'  => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M3 12h18 M12 3c3 3 3 15 0 18 M12 3c-3 3-3 15 0 18',
			'shield' => 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z M9 12l2 2 4-4',
			'list'   => 'M9 6h11 M9 12h11 M9 18h11 M4 6l1 1 2-2 M4 12l1 1 2-2 M4 18h.01',
			'down'   => 'M12 4v11 M7 10l5 5 5-5 M4 20h16',
			'save'   => 'M5 4h11l3 3v13H5z M8 4v5h7V4 M8 20v-6h8v6',
			'eye'    => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
			'check'  => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M8 12l3 3 5-6',
			'warn'   => 'M12 3 2 20h20z M12 10v4 M12 17h.01',
			'x'      => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M9 9l6 6 M15 9l-6 6',
			'arrow'  => 'M5 12h14 M13 6l6 6-6 6',
			'link'   => 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1 M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1',
		);
		$d = isset( $p[ $n ] ) ? $p[ $n ] : $p['box'];
		$o = '<svg class="f-i" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
		foreach ( explode( ' M', $d ) as $i => $seg ) {
			$o .= '<path d="' . ( $i ? 'M' : '' ) . esc_attr( $seg ) . '"/>';
		}
		return $o . '</svg>';
	}

	/**
	 * Hidden form fields.
	 *
	 * @param string $do Action.
	 * @return string
	 */
	private static function form( $do ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.doFound -- Kept as merged.
		return wp_nonce_field( self::ACTION, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
	}

	/**
	 * Local time from UTC.
	 *
	 * @param string $utc    Y-m-d H:i:s.
	 * @param string $format Format.
	 * @return string
	 */
	public static function when( $utc, $format = '' ) {
		if ( ! $utc ) {
			return '—';
		}
		return wp_date( '' !== $format ? $format : get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), strtotime( $utc . ' UTC' ) );
	}

	/**
	 * Screen top.
	 *
	 * @param string $crumb Breadcrumb.
	 * @param string $right Header buttons.
	 * @return void
	 */
	private static function open( $crumb, $right = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['forj_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['forj_msg'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$err = isset( $_GET['forj_err'] );
		echo '<div class="wrap w87f"><header class="f-top"><span class="f-logo">W87</span><strong class="f-brand">FORJ</strong><span class="f-crumb">/ ' . esc_html( $crumb ) . '</span><nav class="f-nav">';
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=w87-core-forj' ) ) . '">' . esc_html__( 'Forj overview', 'w87-core' ) . '</a>';
		foreach ( array(
			''         => __( 'Site release', 'w87-core' ),
			'packages' => __( 'Site packages', 'w87-core' ),
			'backups'  => __( 'Backups', 'w87-core' ),
			'sites'    => __( 'Connected sites', 'w87-core' ),
		) as $k => $l ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$on = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ) === self::SLUG . ( '' !== $k ? '-' . $k : '' );
			echo '<a class="' . ( $on ? 'is-on' : '' ) . '" href="' . esc_url( self::url( $k ) ) . '">' . esc_html( $l ) . '</a>';
		}
		echo '</nav><span class="f-right">' . $right . '</span></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		if ( '' !== $msg ) {
			echo '<p class="f-flash' . ( $err ? ' is-err' : '' ) . '" role="status">' . esc_html( $msg ) . '</p>';
		}
		$u = W87_Forj_Job::undo_info();
		if ( $u ) {
			echo '<div class="f-note is-warn">' . self::icon( 'warn' ) . '<span>' . esc_html( sprintf( /* translators: %s: when. */ __( 'A restore was made on %s. If something looks wrong, put the database back how it was.', 'w87-core' ), self::when( $u['at'] ) ) ) . '</span><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'undo' ) . '<button class="f-btn is-small" data-forj-confirm="' . esc_attr__( 'Yes, undo the restore', 'w87-core' ) . '">' . esc_html__( 'Undo restore', 'w87-core' ) . '</button></form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'cleanup' ) . '<button class="f-btn is-small is-quiet" data-forj-confirm="' . esc_attr__( 'Yes, it all looks right', 'w87-core' ) . '">' . esc_html__( 'Keep it and clean up', 'w87-core' ) . '</button></form></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG and nonce fields.
		}
		echo '<div class="f-job" data-forj-job hidden><div class="f-job__bar"><i></i></div><p data-forj-msg></p></div>';
	}

	/**
	 * Status pill.
	 *
	 * @param string $s Status.
	 * @return string
	 */
	private static function status( $s ) {
		$l = array(
			'passed' => __( 'Passed', 'w87-core' ),
			'review' => __( 'Review', 'w87-core' ),
			'failed' => __( 'Failed', 'w87-core' ),
			'ready'  => __( 'Ready', 'w87-core' ),
		);
		return '<span class="f-st is-' . esc_attr( $s ) . '">' . esc_html( isset( $l[ $s ] ) ? $l[ $s ] : ucfirst( $s ) ) . '</span>';
	}

	/* Release review ----------------------------------------------------- */

	/**
	 * The release review (the mockup).
	 *
	 * @return void
	 */
	public static function release() {
		$plans = W87_Forj_Store::plans();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$id      = isset( $_GET['plan'] ) ? sanitize_key( wp_unslash( $_GET['plan'] ) ) : '';
		$summary = ! empty( $_GET['summary'] );
		$inspect = ! empty( $_GET['inspect'] );
		$change  = ! empty( $_GET['change'] ) || ! empty( $_GET['new'] );
		// phpcs:enable
		if ( '' === $id && $plans ) {
			$last = array_values( $plans );
			usort(
				$last,
				static function ( $a, $b ) {
					return strcmp( $b['updated'], $a['updated'] );
				}
			);
			$id = $last[0]['id'];
		}
		$plan = '' !== $id ? W87_Forj_Store::plan( $id ) : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['new'] ) ) {
			$plan = null;
		}
		$m     = $plan && ! empty( $plan['package'] ) ? W87_Forj_Store::manifest( $plan['package'] ) : null;
		$site  = $plan && ! empty( $plan['site'] ) ? W87_Forj_Store::site( $plan['site'] ) : null;
		$right = $plan ? '<button type="submit" form="f-plan" class="f-btn is-quiet">' . self::icon( 'save' ) . esc_html__( 'Save plan', 'w87-core' ) . '</button><a class="f-btn is-quiet" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . self::icon( 'eye' ) . esc_html__( 'Preview', 'w87-core' ) . '</a>' : '';
		self::open( __( 'Release review', 'w87-core' ), $right );

		echo '<div class="f-head"><div><h1>' . esc_html( $summary ? __( 'Approval summary', 'w87-core' ) : __( 'Review before you move', 'w87-core' ) ) . '</h1><p>' . esc_html( $summary ? __( 'Everything a reviewer needs to say yes or no to this release.', 'w87-core' ) : __( 'Check the package, destination, backup, and changes before preparing a release.', 'w87-core' ) ) . '</p></div>';
		if ( $plans ) {
			echo '<form method="get" class="f-project"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><label for="f-proj">' . esc_html__( 'Project', 'w87-core' ) . '</label><select id="f-proj" name="plan" onchange="if(this.value===\'__new\'){location.href=' . esc_attr( wp_json_encode( self::url( '', array( 'new' => 1 ) ) ) ) . '}else{this.form.submit()}">';
			foreach ( $plans as $p ) {
				echo '<option value="' . esc_attr( $p['id'] ) . '"' . selected( $plan ? $plan['id'] : '', $p['id'], false ) . '>' . esc_html( $p['name'] ) . '</option>';
			}
			echo '<option value="__new"' . selected( ! $plan, true, false ) . '>+ ' . esc_html__( 'New release plan', 'w87-core' ) . '</option></select></form>';
		}
		echo '</div>';

		if ( ! $plan || $change ) {
			self::plan_form( $plan );
			echo '</div>';
			return;
		}
		$checks   = (array) $plan['checks'];
		$reviewed = ! empty( $plan['reviewed'] );
		$ready    = W87_Forj_Checks::ready( $checks, $reviewed );
		$all      = 5 === count( $checks ) && 5 === $ready;
		$steps    = array(
			array( __( 'Package', 'w87-core' ), __( 'Choose a snapshot', 'w87-core' ), (bool) $m ),
			array( __( 'Destination', 'w87-core' ), __( 'Pick an environment', 'w87-core' ), (bool) $site ),
			array( __( 'Preflight', 'w87-core' ), __( 'Check compatibility', 'w87-core' ), $all ),
			array( __( 'Approval', 'w87-core' ), __( 'Prepare handoff', 'w87-core' ), ! empty( $plan['approved_at'] ) ),
		);
		$cur      = 3;
		foreach ( $steps as $i => $s ) {
			if ( ! $s[2] ) {
				$cur = $i;
				break;
			}
		}
		echo '<ol class="f-steps">';
		foreach ( $steps as $i => $s ) {
			echo '<li class="' . ( $i === $cur ? 'is-on' : ( $s[2] ? 'is-done' : '' ) ) . '"><b>' . ( $s[2] && $i !== $cur ? '✓' : (int) ( $i + 1 ) ) . '</b><span><strong>' . esc_html( $s[0] ) . '</strong><small>' . esc_html( $s[1] ) . '</small></span></li>';
		}
		echo '</ol>';
		echo '<form id="f-plan" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'plan' ) . '<input type="hidden" name="id" value="' . esc_attr( $plan['id'] ) . '"><input type="hidden" name="name" value="' . esc_attr( $plan['name'] ) . '"><input type="hidden" name="package" value="' . esc_attr( $plan['package'] ) . '"><input type="hidden" name="site" value="' . esc_attr( $plan['site'] ) . '"></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.

		if ( $summary ) {
			self::summary( $plan, $m, $site, $checks, $all );
			echo '</div>';
			return;
		}

		echo '<div class="f-grid">';
		// Source and destination.
		$info = $site && ! empty( $site['info'] ) ? $site['info'] : null;
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG icons; everything else is escaped.
		echo '<section class="f-card"><header><h2>' . self::icon( 'swap' ) . esc_html__( 'Source and destination', 'w87-core' ) . '</h2><a class="f-btn is-quiet" href="' . esc_url(
			self::url(
				'',
				array(
					'plan'   => $plan['id'],
					'change' => 1,
				)
			)
		) . '">' . self::icon( 'link' ) . esc_html__( 'Change', 'w87-core' ) . '</a></header><div class="f-pair">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<div class="f-env"><span class="f-env__i">' . self::icon( 'server' ) . '</span><small>' . esc_html__( 'Source · This site', 'w87-core' ) . '</small><strong>' . esc_html( $m ? $m['name'] : get_bloginfo( 'name' ) ) . '</strong><span>' . esc_html( $m ? sprintf( /* translators: 1: label, 2: when. */ __( 'Package · %1$s · %2$s', 'w87-core' ), $m['label'], self::when( $m['created'], 'M j, g:i a' ) ) : __( 'No package chosen', 'w87-core' ) ) . '</span><a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<span class="f-pair__arrow">' . self::icon( 'arrow' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<div class="f-env"><span class="f-env__i">' . self::icon( 'globe' ) . '</span><small>' . esc_html__( 'Destination', 'w87-core' ) . '</small><strong>' . esc_html( $site ? ( ! empty( $site['name'] ) ? $site['name'] : $site['url'] ) : __( 'None chosen', 'w87-core' ) ) . '</strong><span>' . esc_html( $info ? sprintf( /* translators: 1: WP, 2: theme, 3: version. */ __( 'WordPress %1$s · %2$s %3$s', 'w87-core' ), $info['wp'], $info['theme']['name'], $info['theme']['version'] ) : __( 'Run checks to read it', 'w87-core' ) ) . '</span>' . ( $site ? '<a href="' . esc_url( $site['url'] ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $site['url'], PHP_URL_HOST ) ) . '</a>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '</div><p class="f-note is-ok">' . self::icon( 'shield' ) . esc_html__( 'Before any live update, Forj makes a restore point on the destination. Rollback stays available.', 'w87-core' ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.

		// Package contents.
		echo '<section class="f-card"><header><h2>' . self::icon( 'box' ) . esc_html__( 'Package contents', 'w87-core' ) . '</h2>' . ( $m ? '<a class="f-btn is-quiet" href="' . esc_url( self::url( 'packages', array( 'view' => $m['id'] ) ) ) . '">' . esc_html__( 'View package', 'w87-core' ) . '</a>' : '' ) . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		if ( $m ) {
			$inc  = $m['include'];
			$diff = (array) $plan['diff'];
			$rows = array(
				array( __( 'Theme and W87 settings', 'w87-core' ), $inc['themes'] && $inc['db'] ),
				array( __( 'Pages and reusable layouts', 'w87-core' ), $inc['db'] ),
				array( __( 'Media library assets', 'w87-core' ), $inc['uploads'] ),
				array( __( 'Plugin settings and versions', 'w87-core' ), $inc['plugins'] && $inc['db'] ),
			);
			echo '<ul class="f-items">';
			foreach ( $rows as $r ) {
				echo '<li class="' . ( $r[1] ? 'is-in' : 'is-out' ) . '"><i>' . ( $r[1] ? '✓' : '–' ) . '</i>' . esc_html( $r[0] ) . '<em>' . esc_html( $r[1] ? __( 'Included', 'w87-core' ) : __( 'Not included', 'w87-core' ) ) . '</em></li>';
			}
			$dbrev = $inc['db'] && ! empty( $diff['lost'] ) && ! $reviewed;
			echo '<li class="' . ( $inc['db'] ? ( $dbrev ? 'is-review' : 'is-in' ) : 'is-out' ) . '"><i>' . ( $dbrev ? '!' : ( $inc['db'] ? '✓' : '–' ) ) . '</i>' . esc_html__( 'Database content changes', 'w87-core' ) . '<em>' . esc_html( ! $inc['db'] ? __( 'Not included', 'w87-core' ) : ( $dbrev ? __( 'Review', 'w87-core' ) : ( empty( $plan['checked'] ) ? __( 'Run checks', 'w87-core' ) : __( 'Included', 'w87-core' ) ) ) ) . '</em></li></ul>';
		} else {
			echo '<p class="f-empty">' . esc_html__( 'No package chosen.', 'w87-core' ) . '</p>';
		}
		$bk = $info && ! empty( $info['backup'] ) ? $info['backup'] : null;
		echo '<div class="f-backup">' . self::icon( 'down' ) . '<div><strong>' . esc_html__( 'Automatic backup · Before release', 'w87-core' ) . '</strong><small>' . esc_html( $bk ? sprintf( /* translators: 1: when, 2: size, 3: days. */ __( 'Last saved %1$s · %2$s · Retained for %3$d days', 'w87-core' ), self::when( $bk['created'], 'M j, Y · g:i a' ), W87_Forj_Store::bytes( $bk['size'] ), $info['retention'] ) : ( $info ? sprintf( /* translators: %d: days. */ __( 'No backup on the destination yet · Retained for %d days', 'w87-core' ), $info['retention'] ) : __( 'Run checks to see the destination\'s latest backup', 'w87-core' ) ) ) . '</small></div></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.

		// Preflight.
		$names = array(
			'integrity' => array( __( 'Package integrity', 'w87-core' ), __( 'Archive opens and manifest matches', 'w87-core' ) ),
			'compat'    => array( __( 'WordPress compatibility', 'w87-core' ), __( 'Versions and extensions look compatible', 'w87-core' ) ),
			'space'     => array( __( 'Destination space', 'w87-core' ), __( 'Room for the package and a backup', 'w87-core' ) ),
			'backup'    => array( __( 'Backup destination', 'w87-core' ), __( 'Restore point storage available', 'w87-core' ) ),
			'content'   => array( __( 'Content differences', 'w87-core' ), __( 'What the release would replace', 'w87-core' ) ),
		);
		echo '<section class="f-card f-checks"><header><h2>' . self::icon( 'list' ) . esc_html__( 'Preflight checks', 'w87-core' ) . '</h2><span class="f-count">' . esc_html( $checks ? sprintf( /* translators: %d: ready. */ __( '%d of 5 ready', 'w87-core' ), $ready ) : __( 'Not run yet', 'w87-core' ) ) . '</span></header><ul class="f-list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		foreach ( $names as $k => $n ) {
			$c  = isset( $checks[ $k ] ) ? $checks[ $k ] : null;
			$st = $c ? ( 'review' === $c['status'] && $reviewed ? 'passed' : $c['status'] ) : 'pending';
			echo '<li class="is-' . esc_attr( $st ) . '">' . self::icon( 'passed' === $st ? 'check' : ( 'failed' === $st ? 'x' : ( 'review' === $st ? 'warn' : 'check' ) ) ) . '<span><strong>' . esc_html( $n[0] ) . '</strong><small>' . esc_html( $c ? $c['detail'] . ( 'review' === $c['status'] && $reviewed ? ' · ' . __( 'reviewed', 'w87-core' ) : '' ) : $n[1] ) . '</small></span>' . ( $c ? self::status( $st ) : '<span class="f-st">' . esc_html__( 'Not run', 'w87-core' ) . '</span>' ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</ul><div class="f-actions">' . ( ! empty( $plan['diff'] ) ? '<a class="f-btn is-quiet" href="' . esc_url(
			self::url(
				'',
				array(
					'plan'    => $plan['id'],
					'inspect' => $inspect ? 0 : 1,
				)
			)
		) . '#f-diff">' . esc_html( $inspect ? __( 'Hide changes', 'w87-core' ) : __( 'Inspect changes', 'w87-core' ) ) . '</a>' : '' ) . '<button type="button" class="f-btn is-pink" data-forj-checks="' . esc_attr( $plan['id'] ) . '">' . esc_html( $checks ? __( 'Run checks again', 'w87-core' ) : __( 'Run checks', 'w87-core' ) ) . '</button></div>';
		if ( isset( $checks['content'] ) && 'review' === $checks['content']['status'] && ! $reviewed ) {
			echo '<p class="f-hint">' . esc_html__( 'Review content differences before continuing.', 'w87-core' ) . '</p>';
		}
		if ( ! empty( $plan['checked'] ) ) {
			echo '<p class="f-hint">' . esc_html( sprintf( /* translators: %s: when. */ __( 'Last run %s', 'w87-core' ), self::when( $plan['checked'] ) ) ) . '</p>';
		}
		echo '</section>';
		if ( $inspect && ! empty( $plan['diff'] ) ) {
			self::diff_card( $plan );
		}
		echo '</div>';

		// Approval bar.
		echo '<section class="f-bar"><div><strong>' . esc_html__( 'Nothing goes live without approval.', 'w87-core' ) . '</strong><small>' . esc_html__( 'Forj creates a backup and prepares a review summary before a production move.', 'w87-core' ) . '</small></div><a class="f-btn is-pink" href="' . esc_url(
			self::url(
				'',
				array(
					'plan'    => $plan['id'],
					'summary' => 1,
				)
			)
		) . '">' . esc_html__( 'Prepare approval summary', 'w87-core' ) . ' ' . self::icon( 'arrow' ) . '</a></section></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
	}

	/**
	 * Create or change a plan.
	 *
	 * @param array|null $plan Plan.
	 * @return void
	 */
	private static function plan_form( $plan ) {
		$pk = W87_Forj_Store::packages( 'package' );
		$pk = array_values(
			array_filter(
				$pk,
				static function ( $m ) {
					return 'ready' === $m['status'];
				}
			)
		);
		$st = W87_Forj_Store::sites();
		echo '<section class="f-card f-start"><header><h2>' . self::icon( 'box' ) . esc_html( $plan ? __( 'Change the release plan', 'w87-core' ) : __( 'New release plan', 'w87-core' ) ) . '</h2></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<p>' . esc_html__( 'A release plan pairs a package from this site with a destination site. Forj checks them together and prepares an approval summary.', 'w87-core' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="f-form">' . self::form( 'plan' ) . '<input type="hidden" name="id" value="' . esc_attr( $plan ? $plan['id'] : '' ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		echo '<label><span>' . esc_html__( 'Project name', 'w87-core' ) . '</span><input name="name" required value="' . esc_attr( $plan ? $plan['name'] : get_bloginfo( 'name' ) . ' · ' . __( 'Release', 'w87-core' ) ) . '"></label>';
		echo '<label><span>' . esc_html__( 'Package', 'w87-core' ) . '</span><select name="package"><option value="">' . esc_html__( 'Choose later', 'w87-core' ) . '</option>';
		foreach ( $pk as $m ) {
			echo '<option value="' . esc_attr( $m['id'] ) . '"' . selected( $plan ? $plan['package'] : '', $m['id'], false ) . '>' . esc_html( $m['label'] . ' · ' . self::when( $m['created'], 'M j, g:i a' ) . ' · ' . W87_Forj_Store::bytes( W87_Forj_Store::size( $m ) ) ) . '</option>';
		}
		echo '</select>' . ( $pk ? '' : '<small>' . esc_html__( 'No packages yet.', 'w87-core' ) . ' <a href="' . esc_url( self::url( 'packages' ) ) . '">' . esc_html__( 'Make one', 'w87-core' ) . '</a></small>' ) . '</label>';
		echo '<label><span>' . esc_html__( 'Destination', 'w87-core' ) . '</span><select name="site"><option value="">' . esc_html__( 'Choose later', 'w87-core' ) . '</option>';
		foreach ( $st as $s ) {
			echo '<option value="' . esc_attr( $s['id'] ) . '"' . selected( $plan ? $plan['site'] : '', $s['id'], false ) . '>' . esc_html( ( ! empty( $s['name'] ) ? $s['name'] . ' · ' : '' ) . wp_parse_url( $s['url'], PHP_URL_HOST ) ) . '</option>';
		}
		echo '</select>' . ( $st ? '' : '<small>' . esc_html__( 'No sites connected.', 'w87-core' ) . ' <a href="' . esc_url( self::url( 'sites' ) ) . '">' . esc_html__( 'Connect one', 'w87-core' ) . '</a></small>' ) . '</label>';
		echo '<p class="f-hint">' . esc_html__( 'Changing the package or destination clears earlier checks and approval.', 'w87-core' ) . '</p><div class="f-actions"><button class="f-btn is-pink">' . esc_html__( 'Save plan', 'w87-core' ) . '</button>' . ( $plan ? '<a class="f-btn is-quiet" href="' . esc_url( self::url( '', array( 'plan' => $plan['id'] ) ) ) . '">' . esc_html__( 'Cancel', 'w87-core' ) . '</a>' : '' ) . '</div></form>';
		if ( $plan ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="f-danger">' . self::form( 'delete_plan' ) . '<input type="hidden" name="id" value="' . esc_attr( $plan['id'] ) . '"><button class="f-btn is-small is-quiet" data-forj-confirm="' . esc_attr__( 'Yes, delete this plan', 'w87-core' ) . '">' . esc_html__( 'Delete plan', 'w87-core' ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</section>';
	}

	/**
	 * What would be replaced on the destination.
	 *
	 * @param array $plan Plan.
	 * @return void
	 */
	private static function diff_card( array $plan ) {
		$d = $plan['diff'];
		echo '<section class="f-card f-diff" id="f-diff"><header><h2>' . self::icon( 'warn' ) . esc_html__( 'Content differences', 'w87-core' ) . '</h2></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<p class="f-hint">' . esc_html( sprintf( /* translators: 1: added, 2: updated. */ __( 'The release adds %1$d items and updates %2$d that are older on the destination. Those are normal. Below is what would be lost on the destination:', 'w87-core' ), $d['added'], $d['updated'] ) ) . '</p>';
		$groups = array(
			array( __( 'Changed on the destination after this package was made', 'w87-core' ), $d['changed'] ),
			array( __( 'Only on the destination (would be removed)', 'w87-core' ), $d['only'] ),
		);
		foreach ( $groups as $g ) {
			if ( ! $g[1] ) {
				continue;
			}
			echo '<h3>' . esc_html( $g[0] ) . '</h3><ul class="f-dl">';
			foreach ( array_slice( $g[1], 0, 50 ) as $it ) {
				echo '<li><span class="f-tag">' . esc_html( $it[1] ) . '</span><strong>' . esc_html( '' !== (string) $it[2] ? $it[2] : '#' . $it[0] ) . '</strong><small>' . esc_html( sprintf( /* translators: %s: when. */ __( 'changed %s', 'w87-core' ), self::when( $it[3], 'M j, g:i a' ) ) ) . '</small></li>';
			}
			echo '</ul>' . ( count( $g[1] ) > 50 ? '<p class="f-hint">' . esc_html( sprintf( /* translators: %d: more. */ __( 'and %d more', 'w87-core' ), count( $g[1] ) - 50 ) ) . '</p>' : '' );
		}
		if ( $d['comments'] ) {
			echo '<h3>' . esc_html( sprintf( /* translators: %d: comments. */ _n( '%d comment only on the destination', '%d comments only on the destination', $d['comments'], 'w87-core' ), $d['comments'] ) ) . '</h3>';
		}
		if ( $d['users'] ) {
			echo '<h3>' . esc_html__( 'Users only on the destination', 'w87-core' ) . '</h3><ul class="f-dl">';
			foreach ( array_slice( $d['users'], 0, 30 ) as $u ) {
				echo '<li><span class="f-tag">' . esc_html__( 'user', 'w87-core' ) . '</span><strong>' . esc_html( $u[1] ) . '</strong></li>';
			}
			echo '</ul>';
		}
		if ( $d['lost'] ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="f-review">' . self::form( 'reviewed' ) . '<input type="hidden" name="id" value="' . esc_attr( $plan['id'] ) . '"><label class="f-check"><input type="checkbox" name="reviewed" value="1"' . checked( ! empty( $plan['reviewed'] ), true, false ) . ' onchange="this.form.submit()"> ' . esc_html__( 'I have reviewed these. They can be replaced by this release.', 'w87-core' ) . '</label></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</section>';
	}

	/**
	 * Approval summary.
	 *
	 * @param array      $plan   Plan.
	 * @param array|null $m      Manifest.
	 * @param array|null $site   Site.
	 * @param array      $checks Checks.
	 * @param bool       $all    All ready.
	 * @return void
	 */
	private static function summary( array $plan, $m, $site, array $checks, $all ) {
		$info = $site && ! empty( $site['info'] ) ? $site['info'] : null;
		echo '<section class="f-card f-summary"><dl>';
		$rows = array(
			__( 'Project', 'w87-core' )       => $plan['name'],
			__( 'Package', 'w87-core' )       => $m ? $m['label'] . ' · ' . self::when( $m['created'] ) . ' · ' . W87_Forj_Store::bytes( W87_Forj_Store::size( $m ) ) : '—',
			__( 'From', 'w87-core' )          => $m ? $m['site'] . ' · WordPress ' . $m['wp'] . ' · ' . $m['theme']['name'] . ' ' . $m['theme']['version'] : '—',
			__( 'To', 'w87-core' )            => $site ? $site['url'] . ( $info ? ' · WordPress ' . $info['wp'] . ' · ' . $info['theme']['name'] . ' ' . $info['theme']['version'] : '' ) : '—',
			__( 'Includes', 'w87-core' )      => $m ? implode( ', ', array_keys( array_filter( $m['include'] ) ) ) . ' · ' . sprintf( /* translators: 1: tables, 2: files. */ __( '%1$d tables, %2$d files', 'w87-core' ), count( $m['tables'] ), $m['files'] ) : '—',
			__( 'Checks', 'w87-core' )        => $checks ? sprintf( /* translators: %d: ready. */ __( '%d of 5 ready', 'w87-core' ), W87_Forj_Checks::ready( $checks, ! empty( $plan['reviewed'] ) ) ) . ' · ' . self::when( $plan['checked'] ) : __( 'Not run', 'w87-core' ),
			__( 'Would replace', 'w87-core' ) => ! empty( $plan['diff'] ) ? sprintf( /* translators: %d: items. */ __( '%d destination items', 'w87-core' ), $plan['diff']['lost'] ) . ( ! empty( $plan['reviewed'] ) ? ' · ' . __( 'reviewed', 'w87-core' ) : '' ) : '—',
			__( 'Safety', 'w87-core' )        => __( 'A restore point of the destination is made first; rollback stays available.', 'w87-core' ),
		);
		foreach ( $rows as $k => $v ) {
			echo '<dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
		}
		echo '</dl><ul class="f-list">';
		foreach ( $checks as $c ) {
			echo '<li class="is-' . esc_attr( $c['status'] ) . '"><span><small>' . esc_html( $c['detail'] ) . '</small></span>' . self::status( 'review' === $c['status'] && ! empty( $plan['reviewed'] ) ? 'passed' : $c['status'] ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		}
		echo '</ul>';
		if ( ! empty( $plan['approved_at'] ) ) {
			$u = get_userdata( (int) $plan['approved_by'] );
			echo '<p class="f-note is-ok">' . self::icon( 'shield' ) . esc_html( sprintf( /* translators: 1: person, 2: when. */ __( 'Approved by %1$s on %2$s.', 'w87-core' ), $u ? $u->display_name : '?', self::when( $plan['approved_at'] ) ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '<div class="f-actions"><a class="f-btn is-quiet" href="' . esc_url( self::url( '', array( 'plan' => $plan['id'] ) ) ) . '">← ' . esc_html__( 'Back to review', 'w87-core' ) . '</a><button type="button" class="f-btn is-quiet" onclick="window.print()">' . esc_html__( 'Print or save as PDF', 'w87-core' ) . '</button>';
		if ( empty( $plan['approved_at'] ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'approve' ) . '<input type="hidden" name="id" value="' . esc_attr( $plan['id'] ) . '"><button class="f-btn is-pink"' . ( $all ? '' : ' disabled title="' . esc_attr__( 'All five checks must be ready first.', 'w87-core' ) . '"' ) . '>' . esc_html__( 'Approve release', 'w87-core' ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '<button type="button" class="f-btn" disabled title="' . esc_attr__( 'Arrives in Forj 0.2', 'w87-core' ) . '">' . esc_html__( 'Push to destination', 'w87-core' ) . '</button></div>';
		echo '<p class="f-hint">' . esc_html( $all ? __( 'Pushing to the destination arrives in Forj 0.2. Until then, this summary is your handoff.', 'w87-core' ) : __( 'Approval opens once all five checks are ready.', 'w87-core' ) ) . '</p></section>';
	}

	/* Packages ----------------------------------------------------------- */

	/**
	 * Packages.
	 *
	 * @return void
	 */
	public static function packages() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) ? W87_Forj_Store::clean_id( sanitize_text_field( wp_unslash( $_GET['view'] ) ) ) : '';
		self::open( __( 'Packages', 'w87-core' ) );
		if ( '' !== $view ) {
			self::package_view( $view );
			echo '</div>';
			return;
		}
		echo '<div class="f-head"><div><h1>' . esc_html__( 'Packages', 'w87-core' ) . '</h1><p>' . esc_html__( 'A package is a snapshot of this site to release somewhere else: its database, theme, plugins and media.', 'w87-core' ) . '</p></div></div>';
		echo '<section class="f-card"><header><h2>' . self::icon( 'box' ) . esc_html__( 'Make a package', 'w87-core' ) . '</h2></header><form class="f-form f-inline" data-forj-package="package">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<label><span>' . esc_html__( 'Name', 'w87-core' ) . '</span><input name="label" placeholder="' . esc_attr( get_bloginfo( 'name' ) . ' ' . wp_date( 'M j' ) ) . '"></label><fieldset><legend>' . esc_html__( 'Include', 'w87-core' ) . '</legend>';
		foreach ( array(
			'db'      => __( 'Database (pages, settings, content)', 'w87-core' ),
			'themes'  => __( 'Themes', 'w87-core' ),
			'plugins' => __( 'Plugins', 'w87-core' ),
			'uploads' => __( 'Media library', 'w87-core' ),
		) as $k => $l ) {
			echo '<label class="f-check"><input type="checkbox" name="include[' . esc_attr( $k ) . ']" value="1" checked> ' . esc_html( $l ) . '</label>';
		}
		echo '</fieldset><button class="f-btn is-pink">' . esc_html__( 'Make package', 'w87-core' ) . '</button></form></section>';
		self::table( W87_Forj_Store::packages( 'package' ), 'package' );
		echo '</div>';
	}

	/**
	 * A list of packages or backups.
	 *
	 * @param array  $rows Manifests.
	 * @param string $kind package|backup.
	 * @return void
	 */
	private static function table( array $rows, $kind ) {
		echo '<section class="f-card"><header><h2>' . esc_html( 'backup' === $kind ? __( 'Restore points', 'w87-core' ) : __( 'Packages', 'w87-core' ) ) . ' <small>' . (int) count( $rows ) . '</small></h2></header>';
		if ( ! $rows ) {
			echo '<p class="f-empty">' . esc_html( 'backup' === $kind ? __( 'No backups yet.', 'w87-core' ) : __( 'No packages yet.', 'w87-core' ) ) . '</p></section>';
			return;
		}
		echo '<table class="f-table"><thead><tr><th>' . esc_html__( 'Name', 'w87-core' ) . '</th><th>' . esc_html__( 'Made', 'w87-core' ) . '</th><th>' . esc_html__( 'Size', 'w87-core' ) . '</th><th>' . esc_html__( 'Status', 'w87-core' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $m ) {
			echo '<tr><td><a href="' . esc_url( self::url( 'packages', array( 'view' => $m['id'] ) ) ) . '"><strong>' . esc_html( $m['label'] ) . '</strong></a>' . ( '' !== (string) $m['reason'] ? '<small>' . esc_html( $m['reason'] ) . '</small>' : '' ) . '</td><td>' . esc_html( self::when( $m['created'] ) ) . '</td><td>' . esc_html( W87_Forj_Store::bytes( W87_Forj_Store::size( $m ) ) ) . '</td><td>' . self::status( $m['status'] ) . '</td><td class="f-row-acts">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
			if ( 'backup' === $kind && 'ready' === $m['status'] ) {
				echo '<button type="button" class="f-btn is-small" data-forj-restore="' . esc_attr( $m['id'] ) . '" data-forj-confirm="' . esc_attr__( 'Yes, restore this site', 'w87-core' ) . '">' . esc_html__( 'Restore', 'w87-core' ) . '</button>';
			}
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'delete' ) . '<input type="hidden" name="id" value="' . esc_attr( $m['id'] ) . '"><button class="f-btn is-small is-quiet" data-forj-confirm="' . esc_attr__( 'Yes, delete', 'w87-core' ) . '">' . esc_html__( 'Delete', 'w87-core' ) . '</button></form></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</tbody></table></section>';
	}

	/**
	 * One package.
	 *
	 * @param string $id Package.
	 * @return void
	 */
	private static function package_view( $id ) {
		$m = W87_Forj_Store::manifest( $id );
		if ( ! $m ) {
			echo '<p class="f-empty">' . esc_html__( 'That package was not found.', 'w87-core' ) . '</p>';
			return;
		}
		$back = 'backup' === $m['kind'] ? self::url( 'backups' ) : self::url( 'packages' );
		echo '<div class="f-head"><div><h1>' . esc_html( $m['label'] ) . '</h1><p>' . esc_html( ( 'backup' === $m['kind'] ? __( 'Backup', 'w87-core' ) : __( 'Package', 'w87-core' ) ) . ' · ' . self::when( $m['created'] ) . ' · ' . W87_Forj_Store::bytes( W87_Forj_Store::size( $m ) ) ) . '</p></div><a class="f-btn is-quiet" href="' . esc_url( $back ) . '">← ' . esc_html__( 'Back', 'w87-core' ) . '</a></div>';
		$int = 'ready' === $m['status'] ? W87_Forj_Checks::integrity( $m ) : array(
			'status' => $m['status'],
			'detail' => isset( $m['error'] ) ? $m['error'] : '',
		);
		echo '<div class="f-grid"><section class="f-card"><header><h2>' . self::icon( 'box' ) . esc_html__( 'Contents', 'w87-core' ) . '</h2>' . self::status( $int['status'] ) . '</header><dl class="f-dlist">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
		$rows = array(
			__( 'From', 'w87-core' )      => $m['site'],
			__( 'WordPress', 'w87-core' ) => $m['wp'] . ' · PHP ' . $m['php'],
			__( 'Theme', 'w87-core' )     => $m['theme']['name'] . ' ' . $m['theme']['version'],
			__( 'Database', 'w87-core' )  => $m['include']['db'] ? sprintf( /* translators: 1: tables, 2: rows. */ __( '%1$d tables · %2$s rows', 'w87-core' ), count( $m['tables'] ), number_format_i18n( array_sum( wp_list_pluck( $m['tables'], 'rows' ) ) ) ) : __( 'Not included', 'w87-core' ),
			__( 'Files', 'w87-core' )     => sprintf(
				/* translators: 1: count, 2: parts. */                __( '%1$s files · %2$s', 'w87-core' ),
				number_format_i18n( $m['files'] ),
				implode(
					', ',
					array_keys(
						array_filter(
							array(
								'themes'  => $m['include']['themes'],
								'plugins' => $m['include']['plugins'],
								'media'   => $m['include']['uploads'],
							)
						)
					)
				)
			),
			__( 'Integrity', 'w87-core' ) => $int['detail'],
		);
		foreach ( $rows as $k => $v ) {
			echo '<dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
		}
		echo '</dl><div class="f-actions">';
		foreach ( array_keys( (array) $m['hash'] ) as $f ) {
			echo '<a class="f-btn is-quiet" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=w87_forj_site_download&id=' . rawurlencode( $m['id'] ) . '&file=' . rawurlencode( $f ) ), 'w87_forj_download' ) ) . '">' . self::icon( 'down' ) . esc_html( $f ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</div></section><section class="f-card"><header><h2>' . esc_html__( 'Plugins', 'w87-core' ) . ' <small>' . (int) count( $m['plugins'] ) . '</small></h2></header><ul class="f-plugins">';
		foreach ( $m['plugins'] as $p ) {
			echo '<li class="' . ( $p['active'] ? 'is-on' : '' ) . '"><strong>' . esc_html( $p['name'] ) . '</strong><small>' . esc_html( $p['version'] . ( $p['active'] ? '' : ' · ' . __( 'inactive', 'w87-core' ) ) ) . '</small></li>';
		}
		echo '</ul></section></div>';
	}

	/* Backups ------------------------------------------------------------ */

	/**
	 * Backups and restore points.
	 *
	 * @return void
	 */
	public static function backups() {
		$s = W87_Forj_Store::settings();
		self::open( __( 'Backups', 'w87-core' ) );
		echo '<div class="f-head"><div><h1>' . esc_html__( 'Backups', 'w87-core' ) . '</h1><p>' . esc_html__( 'Restore points of this whole site. Forj makes one before every restore, and before every release in a later version.', 'w87-core' ) . '</p></div><form data-forj-package="backup"><button class="f-btn is-pink">' . self::icon( 'down' ) . esc_html__( 'Back up now', 'w87-core' ) . '</button></form></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		self::table( W87_Forj_Store::packages( 'backup' ), 'backup' );
		echo '<p class="f-hint">' . esc_html__( 'Restoring replaces this site\'s database and writes the backup\'s themes, plugins and media back. A fresh backup is made first, and the database can be put back with Undo restore. You may need to sign in again afterwards.', 'w87-core' ) . '</p>';
		echo '<section class="f-card"><header><h2>' . esc_html__( 'Keeping backups', 'w87-core' ) . '</h2></header><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="f-form f-inline">' . self::form( 'settings' ) . '<label><span>' . esc_html__( 'Keep backups for (days)', 'w87-core' ) . '</span><input type="number" name="retention" min="1" max="365" value="' . esc_attr( $s['retention'] ) . '"></label><label><span>' . esc_html__( 'Always keep the newest', 'w87-core' ) . '</span><input type="number" name="keep" min="1" max="100" value="' . esc_attr( $s['keep'] ) . '"></label><input type="hidden" name="incoming" value="' . esc_attr( $s['incoming'] ) . '"><button class="f-btn">' . esc_html__( 'Save', 'w87-core' ) . '</button></form></section></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
	}

	/* Sites -------------------------------------------------------------- */

	/**
	 * Connected sites and this site's key.
	 *
	 * @return void
	 */
	public static function sites() {
		$s = W87_Forj_Store::settings();
		self::open( __( 'Sites', 'w87-core' ) );
		echo '<div class="f-head"><div><h1>' . esc_html__( 'Sites', 'w87-core' ) . '</h1><p>' . esc_html__( 'Connect the sites you release to. Each one needs W87 Core and gives you a connection key. Setup packages you send from Forj > Build package wait in that site\'s Release review until someone there deploys them.', 'w87-core' ) . '</p></div></div><div class="f-grid">';
		echo '<section class="f-card"><header><h2>' . self::icon( 'globe' ) . esc_html__( 'Destinations', 'w87-core' ) . '</h2></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		$sites = W87_Forj_Store::sites();
		if ( ! $sites ) {
			echo '<p class="f-empty">' . esc_html__( 'No sites connected yet.', 'w87-core' ) . '</p>';
		}
		echo '<ul class="f-sites">';
		foreach ( $sites as $site ) {
			$i = ! empty( $site['info'] ) ? $site['info'] : null;
			echo '<li><span><strong>' . esc_html( ! empty( $site['name'] ) ? $site['name'] : $site['url'] ) . '</strong><small>' . esc_html( $site['url'] . ( $i ? ' · WordPress ' . $i['wp'] . ' · PHP ' . $i['php'] . ' · Forj ' . $i['forj'] : '' ) ) . '</small><small data-forj-test-out="' . esc_attr( $site['id'] ) . '">' . esc_html( ! empty( $site['seen'] ) ? sprintf( /* translators: %s: when. */ __( 'Last reached %s', 'w87-core' ), self::when( $site['seen'] ) ) : '' ) . '</small></span><button type="button" class="f-btn is-small is-quiet" data-forj-test="' . esc_attr( $site['id'] ) . '">' . esc_html__( 'Test', 'w87-core' ) . '</button><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'remove_site' ) . '<input type="hidden" name="id" value="' . esc_attr( $site['id'] ) . '"><button class="f-btn is-small is-quiet" data-forj-confirm="' . esc_attr__( 'Yes, disconnect', 'w87-core' ) . '">' . esc_html__( 'Disconnect', 'w87-core' ) . '</button></form></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</ul><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="f-form">' . self::form( 'connect' ) . '<label><span>' . esc_html__( 'Paste a connection key from the other site', 'w87-core' ) . '</span><textarea name="key" rows="3" required placeholder="forj1.…"></textarea></label><button class="f-btn is-pink">' . esc_html__( 'Connect', 'w87-core' ) . '</button></form></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		echo '<section class="f-card"><header><h2>' . self::icon( 'link' ) . esc_html__( 'This site as a destination', 'w87-core' ) . '</h2></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="f-form">' . self::form( 'settings' ) . '<input type="hidden" name="retention" value="' . esc_attr( $s['retention'] ) . '"><input type="hidden" name="keep" value="' . esc_attr( $s['keep'] ) . '"><label class="f-check"><input type="checkbox" name="incoming" value="1"' . checked( (int) $s['incoming'], 1, false ) . ' onchange="this.form.submit()"> ' . esc_html__( 'Let other sites with the key connect to this one', 'w87-core' ) . '</label></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		if ( $s['incoming'] ) {
			$key = W87_Forj_Store::connection_key( home_url(), W87_Forj_Store::key() );
			echo '<p class="f-hint">' . esc_html__( 'Paste this key into Forj on the site you release from. Anyone with it can read this site\'s versions and content titles, so keep it private.', 'w87-core' ) . '</p><div class="f-key"><code data-forj-key>' . esc_html( $key ) . '</code><button type="button" class="f-btn is-small" data-forj-copy>' . esc_html__( 'Copy', 'w87-core' ) . '</button></div>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . self::form( 'new_key' ) . '<button class="f-btn is-small is-quiet" data-forj-confirm="' . esc_attr__( 'Yes, make a new key (old one stops working)', 'w87-core' ) . '">' . esc_html__( 'Make a new key', 'w87-core' ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Nonce fields.
		}
		echo '</section></div></div>';
	}

	/* Posts -------------------------------------------------------------- */

	/**
	 * Form posts.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$post = wp_unslash( $_POST );
		// phpcs:enable
		$back = wp_get_referer() ? wp_get_referer() : self::url();
		$msg  = '';
		$err  = false;
		switch ( $do ) {
			case 'plan':
				$id   = W87_Forj_Store::save_plan(
					array(
						'id'      => isset( $post['id'] ) ? sanitize_key( $post['id'] ) : '',
						'name'    => isset( $post['name'] ) ? $post['name'] : '',
						'package' => isset( $post['package'] ) ? W87_Forj_Store::clean_id( $post['package'] ) : '',
						'site'    => isset( $post['site'] ) ? sanitize_key( $post['site'] ) : '',
					)
				);
				$back = self::url( '', array( 'plan' => $id ) );
				$msg  = __( 'Plan saved.', 'w87-core' );
				break;
			case 'delete_plan':
				W87_Forj_Store::delete_plan( sanitize_key( $post['id'] ) );
				$back = self::url();
				$msg  = __( 'Plan deleted.', 'w87-core' );
				break;
			case 'reviewed':
				W87_Forj_Store::save_plan(
					array(
						'id'       => sanitize_key( $post['id'] ),
						'reviewed' => empty( $post['reviewed'] ) ? 0 : 1,
					)
				);
				$msg = empty( $post['reviewed'] ) ? __( 'Marked as not reviewed.', 'w87-core' ) : __( 'Differences marked as reviewed.', 'w87-core' );
				break;
			case 'approve':
				$plan = W87_Forj_Store::plan( sanitize_key( $post['id'] ) );
				if ( $plan && 5 === count( (array) $plan['checks'] ) && 5 === W87_Forj_Checks::ready( $plan['checks'], ! empty( $plan['reviewed'] ) ) ) {
					W87_Forj_Store::save_plan(
						array(
							'id'          => $plan['id'],
							'approved_by' => get_current_user_id(),
							'approved_at' => gmdate( 'Y-m-d H:i:s' ),
						)
					);
					$msg = __( 'Release approved.', 'w87-core' );
				} else {
					$msg = __( 'All five checks must be ready before approval.', 'w87-core' );
					$err = true;
				}
				break;
			case 'delete':
				W87_Forj_Store::delete( W87_Forj_Store::clean_id( $post['id'] ) );
				$msg = __( 'Deleted.', 'w87-core' );
				break;
			case 'connect':
				$k = W87_Forj_Store::parse_key( isset( $post['key'] ) ? $post['key'] : '' );
				if ( ! $k ) {
					$msg = __( 'That does not look like a Forj connection key.', 'w87-core' );
					$err = true;
					break;
				}
				if ( untrailingslashit( $k['url'] ) === untrailingslashit( home_url() ) ) {
					$msg = __( 'That key is this site\'s own key. Paste the key from the other site.', 'w87-core' );
					$err = true;
					break;
				}
				$info = W87_Forj_Remote::call( $k, '/remote/info' );
				if ( is_wp_error( $info ) ) {
					$msg = $info->get_error_message();
					$err = true;
					break;
				}
				W87_Forj_Store::save_site(
					array(
						'url'  => $k['url'],
						'key'  => $k['key'],
						'name' => $info['name'],
						'info' => $info,
						'seen' => gmdate( 'Y-m-d H:i:s' ),
					)
				);
				/* translators: %s: site. */
				$msg = sprintf( __( 'Connected to %s.', 'w87-core' ), $info['name'] );
				break;
			case 'remove_site':
				W87_Forj_Store::delete_site( sanitize_key( $post['id'] ) );
				$msg = __( 'Disconnected.', 'w87-core' );
				break;
			case 'new_key':
				W87_Forj_Store::key( true );
				$msg = __( 'New key made. Connect again from the other site with it.', 'w87-core' );
				break;
			case 'settings':
				W87_Forj_Store::save_settings( $post );
				$msg = __( 'Saved.', 'w87-core' );
				break;
			case 'undo':
				$r   = W87_Forj_Job::undo();
				$err = is_wp_error( $r );
				$msg = $err ? $r->get_error_message() : __( 'The restore was undone. The database is back how it was.', 'w87-core' );
				break;
			case 'cleanup':
				W87_Forj_Job::cleanup();
				$msg = __( 'Done. The tables kept for undo were removed.', 'w87-core' );
				break;
		}
		$url = add_query_arg( 'forj_msg', rawurlencode( $msg ), remove_query_arg( array( 'forj_msg', 'forj_err', 'change', 'new' ), $back ) );
		wp_safe_redirect( $err ? add_query_arg( 'forj_err', 1, $url ) : $url );
		exit;
	}

	/**
	 * Download a package file.
	 *
	 * @return void
	 */
	public static function download() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'w87-core' ), 403 );
		}
		check_admin_referer( 'w87_forj_download' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked above.
		$id   = isset( $_GET['id'] ) ? W87_Forj_Store::clean_id( sanitize_text_field( wp_unslash( $_GET['id'] ) ) ) : '';
		$file = isset( $_GET['file'] ) && in_array( $_GET['file'], array( 'database.sql', 'files.zip' ), true ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : '';
		// phpcs:enable
		$path = W87_Forj_Store::path( $id ) . '/' . $file;
		if ( '' === $id || '' === $file || ! is_readable( $path ) ) {
			wp_die( esc_html__( 'That file was not found.', 'w87-core' ), 404 );
		}
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="forj-' . $id . '-' . $file . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
