<?php
/**
 * The Command Center dashboard and the not-yet-connected placeholder screens.
 *
 * Sites, projects and tasks come from the Connected Sites / Projects / Tasks
 * records saved on this site. Analytics has no data source yet, so it renders
 * as a clearly labelled empty state instead of sample numbers.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Header cards for the Command Center.
 *
 * @return array
 */
function w87cc_command_center_stats() {
	$updates = w87cc_update_counts();

	if ( ! w87cc_has_records() ) {
		$pages    = wp_count_posts( 'page' );
		$posts    = wp_count_posts( 'post' );
		$comments = wp_count_comments();
		return array(
			array( 'label' => __( 'Pages', 'w87-command-center' ), 'value' => number_format_i18n( (int) $pages->publish ), 'meta' => __( 'Published', 'w87-command-center' ), 'icon' => 'file', 'url' => admin_url( 'edit.php?post_type=page' ) ),
			array( 'label' => __( 'Posts', 'w87-command-center' ), 'value' => number_format_i18n( (int) $posts->publish ), 'meta' => __( 'Published', 'w87-command-center' ), 'icon' => 'pen', 'url' => admin_url( 'edit.php' ) ),
			array( 'label' => __( 'Comments', 'w87-command-center' ), 'value' => number_format_i18n( (int) $comments->moderated ), 'meta' => __( 'Awaiting moderation', 'w87-command-center' ), 'icon' => 'message', 'url' => admin_url( 'edit-comments.php?comment_status=moderated' ) ),
			array( 'label' => __( 'Updates', 'w87-command-center' ), 'value' => number_format_i18n( $updates['total'] ), 'meta' => __( 'On this site', 'w87-command-center' ), 'icon' => 'puzzle', 'url' => admin_url( 'update-core.php' ) ),
		);
	}

	$sites    = w87cc_records( 'ws_site' );
	$projects = w87cc_records( 'ws_project' );
	$tasks    = w87cc_records( 'ws_task', 500 );

	$live   = 0;
	$health = array();
	foreach ( $sites as $site ) {
		if ( isset( $site['ws_status'] ) && 'live' === $site['ws_status'] ) {
			$live++;
		}
		if ( ! empty( $site['ws_health'] ) && (int) $site['ws_health'] > 0 ) {
			$health[] = (int) $site['ws_health'];
		}
	}
	$active   = 0;
	$overdue  = 0;
	$week     = 0;
	$progress = array();
	foreach ( $projects as $project ) {
		$status = isset( $project['ws_project_status'] ) ? $project['ws_project_status'] : '';
		if ( 'completed' === $status ) {
			continue;
		}
		$active++;
		$progress[] = isset( $project['ws_progress'] ) ? (int) $project['ws_progress'] : 0;
		$due        = ! empty( $project['ws_due'] ) ? strtotime( $project['ws_due'] ) : 0;
		if ( $due && $due < strtotime( 'today' ) ) {
			$overdue++;
		} elseif ( $due && $due < strtotime( '+7 days' ) ) {
			$week++;
		}
	}
	$done = 0;
	foreach ( $tasks as $task ) {
		if ( isset( $task['ws_task_status'] ) && 'done' === $task['ws_task_status'] ) {
			$done++;
		}
	}
	$avg = $health ? (int) round( array_sum( $health ) / count( $health ) ) : null;

	return array(
		array(
			'label' => __( 'Connected Sites', 'w87-command-center' ),
			'value' => number_format_i18n( count( $sites ) ),
			/* translators: 1: live, 2: others */
			'meta'  => sprintf( __( '%1$d Live • %2$d Other', 'w87-command-center' ), $live, count( $sites ) - $live ),
			'icon'  => 'globe',
			'bar'   => $sites ? (int) round( $live / count( $sites ) * 100 ) : 0,
			'url'   => admin_url( 'edit.php?post_type=ws_site' ),
		),
		array(
			'label' => __( 'Active Projects', 'w87-command-center' ),
			'value' => number_format_i18n( $active ),
			/* translators: %d: count */
			'meta'  => $overdue ? sprintf( _n( '%d overdue', '%d overdue', $overdue, 'w87-command-center' ), $overdue ) : sprintf( __( '%d due this week', 'w87-command-center' ), $week ),
			'icon'  => 'layers',
			'bar'   => $progress ? (int) round( array_sum( $progress ) / count( $progress ) ) : 0,
			'url'   => admin_url( 'edit.php?post_type=ws_project' ),
		),
		array(
			'label' => __( 'Tasks', 'w87-command-center' ),
			'value' => number_format_i18n( count( $tasks ) ),
			/* translators: %d: count */
			'meta'  => sprintf( __( '%d Completed', 'w87-command-center' ), $done ),
			'icon'  => 'tasks',
			'bar'   => $tasks ? (int) round( $done / count( $tasks ) * 100 ) : 0,
			'url'   => admin_url( 'edit.php?post_type=ws_task' ),
		),
		array(
			'label' => __( 'Plugin Updates', 'w87-command-center' ),
			'value' => number_format_i18n( $updates['plugins'] ),
			'meta'  => __( 'On this site', 'w87-command-center' ),
			'icon'  => 'puzzle',
			'url'   => admin_url( 'update-core.php' ),
		),
		array(
			'label' => __( 'Avg Health Score', 'w87-command-center' ),
			'value' => null === $avg ? '—' : $avg . '%',
			/* translators: %d: count */
			'meta'  => null === $avg ? __( 'Not tracked yet', 'w87-command-center' ) : sprintf( _n( 'From %d site record', 'From %d site records', count( $health ), 'w87-command-center' ), count( $health ) ),
			'icon'  => 'heart',
			'bar'   => null === $avg ? null : $avg,
		),
	);
}

/**
 * Panel wrapper.
 *
 * @param string $icon  Icon.
 * @param string $title Title.
 * @param string $body  Inner HTML.
 * @param string $link  Optional header link HTML.
 * @param string $class Extra class.
 * @return string
 */
function w87cc_panel( $icon, $title, $body, $link = '', $class = '' ) {
	return sprintf(
		'<section class="w87cc-panel %5$s"><header class="w87cc-panel__head"><h2>%1$s<span>%2$s</span></h2>%3$s</header><div class="w87cc-panel__body">%4$s</div></section>',
		w87cc_icon( $icon ),
		esc_html( $title ),
		$link,
		$body,
		esc_attr( $class )
	);
}

/**
 * "View all" link.
 *
 * @param string $url   URL.
 * @param string $label Label.
 * @return string
 */
function w87cc_more( $url, $label ) {
	return '<a class="w87cc-more" href="' . esc_url( $url ) . '">' . esc_html( $label ) . w87cc_icon( 'arrow' ) . '</a>';
}

/**
 * Initials avatar.
 *
 * @param string $name Name.
 * @return string
 */
function w87cc_initials( $name ) {
	$name = trim( (string) $name );
	if ( '' === $name ) {
		return '';
	}
	$parts = preg_split( '/\s+/', $name );
	$ini   = strtoupper( substr( $parts[0], 0, 1 ) . ( isset( $parts[1] ) ? substr( $parts[1], 0, 1 ) : '' ) );
	return '<span class="w87cc-ini" title="' . esc_attr( $name ) . '">' . esc_html( $ini ) . '</span>';
}

/**
 * Connected websites panel.
 *
 * @return string
 */
function w87cc_sites_panel() {
	$sites = w87cc_records( 'ws_site' );
	if ( ! $sites ) {
		return w87cc_panel( 'globe', __( 'Connected Websites', 'w87-command-center' ), '<p class="w87cc-empty">' . esc_html__( 'No sites yet.', 'w87-command-center' ) . ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=ws_site' ) ) . '">' . esc_html__( 'Connect your first site', 'w87-command-center' ) . '</a></p>' );
	}
	$html = '<div class="w87cc-sites">';
	foreach ( array_slice( $sites, 0, 5 ) as $site ) {
		$url    = isset( $site['ws_url'] ) ? $site['ws_url'] : '';
		$domain = $url ? preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) ) : '';
		$status = isset( $site['ws_status'] ) ? $site['ws_status'] : 'offline';
		$health = ! empty( $site['ws_health'] ) && (int) $site['ws_health'] > 0 ? (int) $site['ws_health'] : null;
		$ups    = isset( $site['ws_updates'] ) && '' !== $site['ws_updates'] ? number_format_i18n( (int) $site['ws_updates'] ) : '—';
		$tile   = $site['thumb']
			? '<img src="' . esc_url( $site['thumb'] ) . '" alt="">'
			: '<span class="w87cc-site__mono">' . esc_html( strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $site['title'] ), 0, 2 ) ) ) . '</span>';
		$html  .= sprintf(
			'<article class="w87cc-site"><div class="w87cc-site__art">%1$s</div><div class="w87cc-site__name"><strong>%2$s</strong><span>%3$s</span><em class="w87cc-pill is-%4$s">%5$s</em></div><div class="w87cc-site__nums"><div>%6$s<small>%7$s</small></div><div><b>%8$s</b><small>%9$s</small></div></div><a class="w87cc-btn-ghost" href="%10$s">%11$s%12$s</a></article>',
			$tile,
			esc_html( $site['title'] ),
			esc_html( $domain ),
			'live' === $status ? 'ok' : ( 'warning' === $status ? 'warn' : 'bad' ),
			esc_html( strtoupper( $status ) ),
			w87cc_ring( $health, 'sm', null === $health ? __( 'No health score saved on this site record', 'w87-command-center' ) : '' ),
			esc_html__( 'Health', 'w87-command-center' ),
			esc_html( $ups ),
			esc_html__( 'Updates', 'w87-command-center' ),
			esc_url( $site['edit'] ),
			esc_html__( 'Manage Site', 'w87-command-center' ),
			w87cc_icon( 'arrow' )
		);
	}
	$html .= '</div><p class="w87cc-note">' . w87cc_icon( 'info' ) . esc_html__( 'Health and update numbers are the values saved on each site record. Live syncing from the sites is not connected yet.', 'w87-command-center' ) . '</p>';
	/* translators: %d: count */
	return w87cc_panel( 'globe', __( 'Connected Websites', 'w87-command-center' ), $html, w87cc_more( admin_url( 'edit.php?post_type=ws_site' ), sprintf( __( 'View all %d sites', 'w87-command-center' ), count( $sites ) ) ), 'w87cc-panel--sites' );
}

/**
 * Project overview panel.
 *
 * @return string
 */
function w87cc_projects_panel() {
	$projects = w87cc_records( 'ws_project' );
	$labels   = array(
		'on-track'  => array( __( 'On Track', 'w87-command-center' ), 'cyan' ),
		'at-risk'   => array( __( 'At Risk', 'w87-command-center' ), 'magenta' ),
		'delayed'   => array( __( 'Delayed', 'w87-command-center' ), 'amber' ),
		'completed' => array( __( 'Completed', 'w87-command-center' ), 'green' ),
	);
	$counts   = array_fill_keys( array_keys( $labels ), 0 );
	$progress = array();
	$miles    = array();
	foreach ( $projects as $p ) {
		$status = isset( $p['ws_project_status'] ) && isset( $counts[ $p['ws_project_status'] ] ) ? $p['ws_project_status'] : 'on-track';
		$counts[ $status ]++;
		$progress[] = isset( $p['ws_progress'] ) ? (int) $p['ws_progress'] : 0;
		if ( 'completed' !== $status && ! empty( $p['ws_due'] ) && strtotime( $p['ws_due'] ) ) {
			$site    = ! empty( $p['ws_project_site'] ) ? get_the_title( (int) $p['ws_project_site'] ) : '';
			$miles[] = array( 'due' => strtotime( $p['ws_due'] ), 'title' => $p['title'], 'site' => $site, 'edit' => $p['edit'] );
		}
	}
	usort(
		$miles,
		function ( $a, $b ) {
			return $a['due'] - $b['due'];
		}
	);
	$avg = $progress ? (int) round( array_sum( $progress ) / count( $progress ) ) : 0;

	$legend = '';
	foreach ( $labels as $key => $label ) {
		$legend .= sprintf( '<li><i class="is-%1$s"></i>%2$s<b>%3$d</b></li>', esc_attr( $label[1] ), esc_html( $label[0] ), (int) $counts[ $key ] );
	}
	$list = '';
	foreach ( array_slice( $miles, 0, 3 ) as $m ) {
		$late  = $m['due'] < strtotime( 'today' );
		$list .= sprintf(
			'<li><span class="w87cc-cal"><small>%1$s</small><b>%2$s</b></span><a href="%3$s"><strong>%4$s</strong><span>%5$s%6$s</span></a></li>',
			esc_html( strtoupper( date_i18n( 'M', $m['due'] ) ) ),
			esc_html( date_i18n( 'd', $m['due'] ) ),
			esc_url( $m['edit'] ),
			esc_html( $m['title'] ),
			esc_html( $m['site'] ),
			$late ? ' <em class="w87cc-late">' . esc_html__( 'Overdue', 'w87-command-center' ) . '</em>' : ''
		);
	}
	if ( ! $list ) {
		$list = '<li class="w87cc-empty">' . esc_html__( 'No open milestones.', 'w87-command-center' ) . '</li>';
	}
	$body = sprintf(
		'<div class="w87cc-overview"><div class="w87cc-donut" style="--p:%1$d"><div><b>%1$d%%</b><small>%2$s</small></div></div><ul class="w87cc-legend">%3$s</ul><div class="w87cc-miles"><h3>%4$s%5$s</h3><ul>%6$s</ul></div></div>',
		$avg,
		esc_html__( 'Overall Progress', 'w87-command-center' ),
		$legend,
		w87cc_icon( 'calendar' ),
		esc_html__( 'Upcoming Milestones', 'w87-command-center' ),
		$list
	);
	return w87cc_panel( 'layers', __( 'Project Overview', 'w87-command-center' ), $body, w87cc_more( admin_url( 'edit.php?post_type=ws_project' ), __( 'View All Projects', 'w87-command-center' ) ), 'w87cc-panel--projects' );
}

/**
 * Quick actions panel.
 *
 * @return string
 */
function w87cc_actions_panel() {
	$updates = w87cc_update_counts();
	$actions = array();
	if ( w87cc_has_records() ) {
		$actions[] = array( 'folder-plus', __( 'New Project', 'w87-command-center' ), __( 'Create a new project', 'w87-command-center' ), admin_url( 'post-new.php?post_type=ws_project' ), 0 );
		$actions[] = array( 'link', __( 'Connect Site', 'w87-command-center' ), __( 'Add a WordPress site', 'w87-command-center' ), admin_url( 'post-new.php?post_type=ws_site' ), 0 );
	} else {
		$actions[] = array( 'file', __( 'New Page', 'w87-command-center' ), __( 'Start a new page', 'w87-command-center' ), admin_url( 'post-new.php?post_type=page' ), 0 );
		$actions[] = array( 'pen', __( 'New Post', 'w87-command-center' ), __( 'Write an article', 'w87-command-center' ), admin_url( 'post-new.php' ), 0 );
	}
	$actions[] = array( 'download', __( 'Deploy Updates', 'w87-command-center' ), __( 'Update plugins & themes', 'w87-command-center' ), admin_url( 'update-core.php' ), (int) $updates['total'] );
	$actions[] = array( 'headset', __( 'Get Support', 'w87-command-center' ), __( 'Open a support request', 'w87-command-center' ), w87cc_get( 'support_url' ), 0 );

	$html = '<div class="w87cc-actions">';
	foreach ( $actions as $a ) {
		$html .= sprintf(
			'<a class="w87cc-action" href="%1$s">%2$s<strong>%3$s</strong><span>%4$s</span>%5$s</a>',
			esc_url( $a[3] ),
			w87cc_icon( $a[0] ),
			esc_html( $a[1] ),
			esc_html( $a[2] ),
			$a[4] ? '<em class="w87cc-badge">' . (int) $a[4] . '</em>' : ''
		);
	}
	$html .= '</div>';
	return w87cc_panel( 'zap', __( 'Quick Actions', 'w87-command-center' ), $html, '', 'w87cc-panel--actions' );
}

/**
 * Kanban panel.
 *
 * @return string
 */
function w87cc_board_panel() {
	$tasks   = w87cc_records( 'ws_task', 500 );
	$columns = array(
		'todo'     => array( __( 'To Do', 'w87-command-center' ), 'blue', array() ),
		'progress' => array( __( 'In Progress', 'w87-command-center' ), 'cyan', array() ),
		'review'   => array( __( 'Review', 'w87-command-center' ), 'magenta', array() ),
		'done'     => array( __( 'Done', 'w87-command-center' ), 'green', array() ),
	);
	foreach ( $tasks as $task ) {
		$status = isset( $task['ws_task_status'] ) && isset( $columns[ $task['ws_task_status'] ] ) ? $task['ws_task_status'] : 'todo';
		$columns[ $status ][2][] = $task;
	}
	$html = '<div class="w87cc-board">';
	foreach ( $columns as $key => $col ) {
		$cards = '';
		foreach ( array_slice( $col[2], 0, 3 ) as $task ) {
			$site  = ! empty( $task['ws_task_site'] ) ? get_the_title( (int) $task['ws_task_site'] ) : '';
			$total = isset( $task['ws_check_total'] ) ? (int) $task['ws_check_total'] : 0;
			$doneN = isset( $task['ws_check_done'] ) ? (int) $task['ws_check_done'] : 0;
			$check = $total ? sprintf( '<span class="w87cc-check%3$s">%4$s%1$d/%2$d</span>', $doneN, $total, $doneN >= $total ? ' is-done' : '', w87cc_icon( 'tasks' ) ) : '';
			$cards .= sprintf(
				'<a class="w87cc-card" href="%1$s"><strong>%2$s</strong><span class="w87cc-card__site">%3$s</span><span class="w87cc-card__foot">%4$s%5$s</span></a>',
				esc_url( $task['edit'] ),
				esc_html( $task['title'] ),
				esc_html( $site ),
				w87cc_initials( isset( $task['ws_assignee'] ) ? $task['ws_assignee'] : '' ),
				$check
			);
		}
		if ( count( $col[2] ) > 3 ) {
			/* translators: %d: count */
			$cards .= '<a class="w87cc-card-more" href="' . esc_url( admin_url( 'edit.php?post_type=ws_task' ) ) . '">' . esc_html( sprintf( __( '+%d more', 'w87-command-center' ), count( $col[2] ) - 3 ) ) . '</a>';
		}
		$html .= sprintf(
			'<div class="w87cc-col is-%1$s"><h3><i></i>%2$s<b>%3$d</b></h3>%4$s<a class="w87cc-add" href="%5$s">%6$s%7$s</a></div>',
			esc_attr( $col[1] ),
			esc_html( $col[0] ),
			count( $col[2] ),
			$cards,
			esc_url( admin_url( 'post-new.php?post_type=ws_task' ) ),
			w87cc_icon( 'plus' ),
			esc_html__( 'Add Task', 'w87-command-center' )
		);
	}
	$html .= '</div>';
	return w87cc_panel( 'kanban', __( 'Project Management Hub', 'w87-command-center' ), $html, w87cc_more( admin_url( 'edit.php?post_type=ws_task' ), __( 'View All Tasks', 'w87-command-center' ) ), 'w87cc-panel--board' );
}

/**
 * Analytics panel. Totals only appear when site records hold real numbers;
 * there is no time series source, so the chart is an empty state.
 *
 * @return string
 */
function w87cc_analytics_panel() {
	$sums = array( 'ws_visits' => 0, 'ws_pageviews' => 0, 'ws_conversions' => 0 );
	if ( w87cc_has_records() ) {
		foreach ( w87cc_records( 'ws_site' ) as $site ) {
			foreach ( array_keys( $sums ) as $key ) {
				$sums[ $key ] += isset( $site[ $key ] ) ? (int) $site[ $key ] : 0;
			}
		}
	}
	$has  = array_sum( $sums ) > 0;
	$kpis = array(
		array( __( 'Visits', 'w87-command-center' ), $has ? number_format_i18n( $sums['ws_visits'] ) : '—' ),
		array( __( 'Pageviews', 'w87-command-center' ), $has ? number_format_i18n( $sums['ws_pageviews'] ) : '—' ),
		array( __( 'Uptime', 'w87-command-center' ), '—' ),
		array( __( 'Conversions', 'w87-command-center' ), $has ? number_format_i18n( $sums['ws_conversions'] ) : '—' ),
	);
	$grid = '';
	foreach ( array( 100, 75, 50, 25, 0 ) as $tick ) {
		$grid .= '<span><i>' . $tick . '</i></span>';
	}
	$body = sprintf(
		'<div class="w87cc-chart is-empty"><div class="w87cc-chart__grid">%1$s</div><div class="w87cc-chart__msg"><span class="w87cc-pill is-muted">%2$s</span><p>%3$s</p></div></div><div class="w87cc-kpis">',
		$grid,
		esc_html__( 'Not connected yet', 'w87-command-center' ),
		esc_html__( 'No analytics source feeds this chart yet. Connect Google Analytics (Site Kit), Jetpack Stats or an uptime monitor and the trend line will appear here.', 'w87-command-center' )
	);
	foreach ( $kpis as $kpi ) {
		$body .= sprintf( '<div class="w87cc-kpi"><small>%1$s</small><b>%2$s</b></div>', esc_html( $kpi[0] ), esc_html( $kpi[1] ) );
	}
	$body .= '</div>';
	return w87cc_panel( 'bars', __( 'Portfolio Analytics', 'w87-command-center' ), $body, '<span class="w87cc-select is-disabled">' . esc_html__( 'Last 30 Days', 'w87-command-center' ) . w87cc_icon( 'chevron' ) . '</span>', 'w87cc-panel--analytics' );
}

/**
 * Render the Command Center.
 */
function w87cc_render_command_center() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to view this screen.', 'w87-command-center' ) );
	}
	echo '<div class="wrap w87cc-cc"><h1 class="screen-reader-text">' . esc_html__( 'Command Center', 'w87-command-center' ) . '</h1><hr class="wp-header-end">';
	if ( w87cc_has_records() ) {
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- panels escape their own content.
		echo w87cc_sites_panel();
		echo '<div class="w87cc-row">' . w87cc_projects_panel() . w87cc_actions_panel() . '</div>';
		echo w87cc_board_panel();
		echo w87cc_analytics_panel();
		// phpcs:enable
	} else {
		echo '<div class="w87cc-row">' . w87cc_actions_panel() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo w87cc_analytics_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div>';
}

/**
 * Screens that have a place in the layout but no data source yet.
 */
function w87cc_render_placeholder() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$items = array(
		'w87cc-clients'   => array( 'user', __( 'Clients', 'w87-command-center' ), __( 'Client records, contacts and the sites attached to each will live here.', 'w87-command-center' ) ),
		'w87cc-reports'   => array( 'bars', __( 'Reports', 'w87-command-center' ), __( 'Scheduled client reports will live here.', 'w87-command-center' ) ),
		'w87cc-analytics' => array( 'trend', __( 'Portfolio Analytics', 'w87-command-center' ), __( 'Traffic, uptime and conversions across every site will live here.', 'w87-command-center' ) ),
	);
	$item  = isset( $items[ $page ] ) ? $items[ $page ] : $items['w87cc-reports'];
	printf(
		'<div class="wrap w87cc-cc"><h1 class="screen-reader-text">%2$s</h1><hr class="wp-header-end"><section class="w87cc-panel w87cc-placeholder"><div class="w87cc-placeholder__icon">%1$s</div><h2>%2$s</h2><span class="w87cc-pill is-muted">%3$s</span><p>%4$s</p><p>%5$s</p></section></div>',
		w87cc_icon( $item[0] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html( $item[1] ),
		esc_html__( 'Not connected yet', 'w87-command-center' ),
		esc_html( $item[2] ),
		esc_html__( 'The screen is ready; it needs a data source before it shows anything.', 'w87-command-center' )
	);
}
