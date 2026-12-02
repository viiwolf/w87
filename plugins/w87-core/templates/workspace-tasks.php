<?php
/**
 * Tasks screen. Built to the approved Tasks mockup (2 Dec 2026).
 *
 * Filters are links and a small form, so they work without JavaScript.
 * With JavaScript, picking a card fills the details panel in place and
 * saving goes through the W87 Core REST API.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from WorkspaceScreens::render_tasks().
 */

use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_icon     = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_labels   = Workspace::task_labels();
$w87_core_user     = $w87_core['user'];
$w87_core_today    = $w87_core['today'];
$w87_core_sites    = $w87_core['sites'];
$w87_core_projects = $w87_core['projects'];
$w87_core_page     = Workspace::list_url( Workspace::TASK );
$w87_core_date     = static function ( $ymd ) {
	return '' === $ymd ? '' : date_i18n( 'j M Y', strtotime( $ymd . ' 12:00:00' ) );
};
$w87_core_initials = static function ( $name ) {
	$out = '';
	foreach ( array_slice( (array) preg_split( '/\s+/', trim( (string) $name ) ), 0, 2 ) as $part ) {
		$out .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
	}
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out ) : strtoupper( $out );
};

// Site and project filters narrow everything; the chips then count within them.
$w87_core_site    = isset( $w87_core_sites[ $w87_core['site'] ] ) ? $w87_core['site'] : 0;
$w87_core_project = isset( $w87_core_projects[ $w87_core['project'] ] ) ? $w87_core['project'] : 0;
$w87_core_filter  = in_array( $w87_core['filter'], array( 'mine', 'overdue' ), true ) ? $w87_core['filter'] : '';
$w87_core_counts  = array(
	''        => 0,
	'mine'    => 0,
	'overdue' => 0,
);
$w87_core_board   = array();
$w87_core_by_id   = array();
$w87_core_names   = array();
foreach ( $w87_core['board'] as $w87_core_status => $w87_core_tasks ) {
	$w87_core_board[ $w87_core_status ] = array();
	foreach ( $w87_core_tasks as $w87_core_task ) {
		if ( '' !== $w87_core_task['assignee'] ) {
			$w87_core_names[ $w87_core_task['assignee'] ] = true;
		}
		if ( ( $w87_core_site && $w87_core_task['site'] !== $w87_core_site ) || ( $w87_core_project && $w87_core_task['project'] !== $w87_core_project ) ) {
			continue;
		}
		$w87_core_late          = 'done' !== $w87_core_status && (int) Workspace::days_late( $w87_core_task['due'], $w87_core_today ) > 0;
		$w87_core_mine          = Workspace::is_mine( $w87_core_task['assignee'], $w87_core_user );
		$w87_core_task['late']  = $w87_core_late;
		$w87_core_task['state'] = $w87_core_status;
		++$w87_core_counts[''];
		$w87_core_counts['mine']    += $w87_core_mine ? 1 : 0;
		$w87_core_counts['overdue'] += $w87_core_late ? 1 : 0;
		if ( ( 'mine' === $w87_core_filter && ! $w87_core_mine ) || ( 'overdue' === $w87_core_filter && ! $w87_core_late ) ) {
			continue;
		}
		$w87_core_board[ $w87_core_status ][]   = $w87_core_task;
		$w87_core_by_id[ $w87_core_task['id'] ] = $w87_core_task;
	}
}
$w87_core_names[ $w87_core_user->user_login ] = true;
ksort( $w87_core_names, SORT_NATURAL | SORT_FLAG_CASE );

// Query args that every link on the screen keeps.
$w87_core_keep  = array_filter(
	array(
		'filter'  => $w87_core_filter,
		'site'    => $w87_core_site,
		'project' => $w87_core_project,
		'view'    => 'list' === $w87_core['view'] ? 'list' : '',
	)
);
$w87_core_url   = static function ( array $changes ) use ( $w87_core_keep, $w87_core_page ) {
	return add_query_arg( array_filter( array_merge( $w87_core_keep, $changes ) ), $w87_core_page );
};
$w87_core_chips = array(
	''        => __( 'All', 'w87-core' ),
	'mine'    => __( 'Mine', 'w87-core' ),
	'overdue' => __( 'Overdue', 'w87-core' ),
);

// The task shown in the details panel.
$w87_core_sel  = isset( $w87_core_by_id[ $w87_core['task'] ] ) ? $w87_core_by_id[ $w87_core['task'] ] : null;
$w87_core_json = static function ( $task ) {
	return wp_json_encode(
		array(
			'id'       => $task['id'],
			'title'    => $task['title'],
			'status'   => $task['state'],
			'site'     => $task['site'],
			'project'  => $task['project'],
			'assignee' => $task['assignee'],
			'due'      => $task['due'],
			'late'     => $task['late'],
			'notes'    => $task['content'],
			'checks'   => $task['checks'],
			'edit'     => $task['edit'],
		)
	);
};
?>
<div class="w87-core-app w87-cc w87-ws" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="tasks" data-w87-rest="<?php echo esc_attr( $w87_core['frame']['rest']['url'] ); ?>" data-w87-nonce="<?php echo esc_attr( $w87_core['frame']['rest']['nonce'] ); ?>">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<div class="w87-ws-bar">
				<nav class="w87-ws-chips" aria-label="<?php esc_attr_e( 'Filter tasks', 'w87-core' ); ?>">
					<?php foreach ( $w87_core_chips as $w87_core_key => $w87_core_chip ) : ?>
						<a class="w87-ws-chip<?php echo $w87_core_key === $w87_core_filter ? ' is-on' : ''; ?>" href="<?php echo esc_url( $w87_core_url( array( 'filter' => $w87_core_key ) ) ); ?>"<?php echo $w87_core_key === $w87_core_filter ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $w87_core_chip ); ?> <b><?php echo esc_html( number_format_i18n( $w87_core_counts[ $w87_core_key ] ) ); ?></b></a>
					<?php endforeach; ?>
				</nav>
				<form class="w87-ws-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="<?php echo esc_attr( Workspace::SCREENS[ Workspace::TASK ] ); ?>">
					<?php if ( $w87_core_filter ) : ?>
						<input type="hidden" name="filter" value="<?php echo esc_attr( $w87_core_filter ); ?>">
					<?php endif; ?>
					<?php if ( 'list' === $w87_core['view'] ) : ?>
						<input type="hidden" name="view" value="list">
					<?php endif; ?>
					<label class="w87-ws-select">
						<span class="screen-reader-text"><?php esc_html_e( 'Site', 'w87-core' ); ?></span>
						<select name="site" data-w87-autosubmit>
							<option value=""><?php esc_html_e( 'Site: All sites', 'w87-core' ); ?></option>
							<?php foreach ( $w87_core_sites as $w87_core_id => $w87_core_name ) : ?>
								<option value="<?php echo esc_attr( (string) $w87_core_id ); ?>"<?php selected( $w87_core_site, $w87_core_id ); ?>><?php echo esc_html( $w87_core_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="w87-ws-select">
						<span class="screen-reader-text"><?php esc_html_e( 'Project', 'w87-core' ); ?></span>
						<select name="project" data-w87-autosubmit>
							<option value=""><?php esc_html_e( 'Project: All', 'w87-core' ); ?></option>
							<?php foreach ( $w87_core_projects as $w87_core_id => $w87_core_name ) : ?>
								<option value="<?php echo esc_attr( (string) $w87_core_id ); ?>"<?php selected( $w87_core_project, $w87_core_id ); ?>><?php echo esc_html( $w87_core_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<button type="submit" class="w87-ws-btn w87-ws-nojs"><?php esc_html_e( 'Apply', 'w87-core' ); ?></button>
					<nav class="w87-cc-seg" aria-label="<?php esc_attr_e( 'Task views', 'w87-core' ); ?>">
						<?php if ( 'list' === $w87_core['view'] ) : ?>
							<a href="<?php echo esc_url( $w87_core_url( array( 'view' => '' ) ) ); ?>"><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Board', 'w87-core' ); ?></a>
							<span class="is-active" aria-current="page"><?php echo $w87_core_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'List', 'w87-core' ); ?></span>
						<?php else : ?>
							<span class="is-active" aria-current="page"><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Board', 'w87-core' ); ?></span>
							<a href="<?php echo esc_url( $w87_core_url( array( 'view' => 'list' ) ) ); ?>"><?php echo $w87_core_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'List', 'w87-core' ); ?></a>
						<?php endif; ?>
					</nav>
				</form>
				<?php
				$w87_core_find = __( 'Search tasks…', 'w87-core' );
				require __DIR__ . '/parts/workspace-find.php';
				?>
			</div>

			<div class="w87-ws-split w87-ws-split--tasks">
				<?php if ( 'list' === $w87_core['view'] ) : ?>
					<div class="w87-cc-panel w87-ws-list">
						<table>
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Task', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Column', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Site or project', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Assigned to', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Due', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Checklist', 'w87-core' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php $w87_core_rows = 0; ?>
								<?php foreach ( $w87_core_board as $w87_core_status => $w87_core_tasks ) : ?>
									<?php foreach ( $w87_core_tasks as $w87_core_task ) : ?>
										<?php ++$w87_core_rows; ?>
										<tr class="w87-ws-row w87-ws-row--<?php echo esc_attr( $w87_core_status ); ?><?php echo $w87_core_sel && $w87_core_sel['id'] === $w87_core_task['id'] ? ' is-selected' : ''; ?>" data-task="<?php echo esc_attr( (string) $w87_core_task['id'] ); ?>" data-w87-task="<?php echo esc_attr( $w87_core_json( $w87_core_task ) ); ?>" data-w87-text="<?php echo esc_attr( strtolower( $w87_core_task['title'] . ' ' . $w87_core_task['tag'] . ' ' . $w87_core_task['assignee'] ) ); ?>">
											<th scope="row"><a class="w87-cc-card__title" data-w87-open href="<?php echo esc_url( $w87_core_url( array( 'task' => $w87_core_task['id'] ) ) ); ?>"><?php echo esc_html( $w87_core_task['title'] ); ?></a></th>
											<td><span class="w87-ws-dot"></span><?php echo esc_html( $w87_core_labels[ $w87_core_status ] ); ?></td>
											<td><?php echo esc_html( $w87_core_task['tag'] ); ?></td>
											<td><?php echo esc_html( $w87_core_task['assignee'] ); ?></td>
											<td<?php echo $w87_core_task['late'] ? ' class="is-late"' : ''; ?>><?php echo esc_html( $w87_core_date( $w87_core_task['due'] ) ); ?></td>
											<td><?php echo $w87_core_task['checks'][1] ? esc_html( $w87_core_task['checks'][0] . '/' . $w87_core_task['checks'][1] ) : ''; ?></td>
										</tr>
									<?php endforeach; ?>
								<?php endforeach; ?>
								<?php if ( ! $w87_core_rows ) : ?>
									<tr><td colspan="6" class="w87-ws-note"><?php esc_html_e( 'No tasks match these filters.', 'w87-core' ); ?></td></tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				<?php else : ?>
					<div class="w87-cc-cols w87-ws-board">
						<?php foreach ( $w87_core_board as $w87_core_status => $w87_core_tasks ) : ?>
							<div class="w87-cc-col w87-cc-col--<?php echo esc_attr( $w87_core_status ); ?>" data-status="<?php echo esc_attr( $w87_core_status ); ?>">
								<h3 class="w87-ws-colhead"><span class="w87-cc-col__ring" aria-hidden="true"></span><?php echo esc_html( $w87_core_labels[ $w87_core_status ] ); ?><span class="w87-cc-col__count"><?php echo esc_html( number_format_i18n( count( $w87_core_tasks ) ) ); ?></span></h3>
								<ul class="w87-cc-cards">
									<?php foreach ( $w87_core_tasks as $w87_core_task ) : ?>
										<?php $w87_core_done = 'done' === $w87_core_status; ?>
										<li class="w87-cc-card<?php echo $w87_core_done ? ' is-done' : ''; ?><?php echo $w87_core_sel && $w87_core_sel['id'] === $w87_core_task['id'] ? ' is-selected' : ''; ?>" data-task="<?php echo esc_attr( (string) $w87_core_task['id'] ); ?>" data-w87-task="<?php echo esc_attr( $w87_core_json( $w87_core_task ) ); ?>" data-w87-text="<?php echo esc_attr( strtolower( $w87_core_task['title'] . ' ' . $w87_core_task['tag'] . ' ' . $w87_core_task['assignee'] ) ); ?>">
											<?php if ( $w87_core_task['edit'] ) : ?>
												<button type="button" class="w87-cc-check" aria-pressed="<?php echo $w87_core_done ? 'true' : 'false'; ?>" data-next="<?php echo esc_attr( $w87_core_done ? 'todo' : 'done' ); ?>" title="<?php echo $w87_core_done ? esc_attr__( 'Move back to To Do', 'w87-core' ) : esc_attr__( 'Mark as done', 'w87-core' ); ?>"><span class="screen-reader-text"><?php echo $w87_core_done ? esc_html__( 'Move back to To Do', 'w87-core' ) : esc_html__( 'Mark as done', 'w87-core' ); ?></span></button>
											<?php else : ?>
												<span class="w87-cc-check" aria-hidden="true"></span>
											<?php endif; ?>
											<span class="w87-cc-card__body">
												<a class="w87-cc-card__title" data-w87-open href="<?php echo esc_url( $w87_core_url( array( 'task' => $w87_core_task['id'] ) ) ); ?>"><?php echo esc_html( $w87_core_task['title'] ); ?></a>
												<?php if ( '' !== $w87_core_task['tag'] ) : ?>
													<span class="w87-cc-tag"><?php echo esc_html( $w87_core_task['tag'] ); ?></span>
												<?php endif; ?>
												<?php if ( '' !== $w87_core_task['due'] || $w87_core_task['checks'][1] ) : ?>
													<span class="w87-ws-cardmeta">
														<?php if ( '' !== $w87_core_task['due'] ) : ?>
															<span<?php echo $w87_core_task['late'] ? ' class="is-late"' : ''; ?>><?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $w87_core_date( $w87_core_task['due'] ) ); ?></span>
														<?php endif; ?>
														<?php if ( $w87_core_task['checks'][1] ) : ?>
															<span><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $w87_core_task['checks'][0] . '/' . $w87_core_task['checks'][1] ); ?></span>
														<?php endif; ?>
													</span>
												<?php endif; ?>
											</span>
											<?php if ( '' !== $w87_core_task['assignee'] ) : ?>
												<span class="w87-cc-avatar" title="<?php echo esc_attr( $w87_core_task['assignee'] ); ?>"><?php echo esc_html( $w87_core_initials( $w87_core_task['assignee'] ) ); ?></span>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
									<?php if ( ! $w87_core_tasks ) : ?>
										<li class="w87-cc-cards__empty"><?php esc_html_e( 'Nothing here yet', 'w87-core' ); ?></li>
									<?php endif; ?>
								</ul>
								<a class="w87-cc-col__add" href="<?php echo esc_url( Workspace::new_url( Workspace::TASK, $w87_core_status ) ); ?>"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Add Task', 'w87-core' ); ?></a>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<aside class="w87-cc-panel w87-ws-drawer" aria-labelledby="w87-ws-drawer-title" data-w87-drawer>
					<header class="w87-cc-panel__head">
						<h2 id="w87-ws-drawer-title"><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Task details', 'w87-core' ); ?></h2>
						<a class="w87-ws-x" href="<?php echo esc_url( $w87_core_url( array() ) ); ?>" data-w87-close<?php echo $w87_core_sel ? '' : ' hidden'; ?>><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Close', 'w87-core' ); ?></span></a>
					</header>
					<p class="w87-ws-note" data-w87-empty<?php echo $w87_core_sel ? ' hidden' : ''; ?>><?php esc_html_e( 'Pick a task to see and change its details here.', 'w87-core' ); ?></p>
					<form class="w87-ws-form" data-w87-error="<?php esc_attr_e( 'The task could not be saved. Try again.', 'w87-core' ); ?>" data-w87-form<?php echo $w87_core_sel ? '' : ' hidden'; ?><?php echo $w87_core_sel ? ' data-w87-initial="' . esc_attr( $w87_core_json( $w87_core_sel ) ) . '"' : ''; ?>>
						<label class="w87-ws-field"><span><?php esc_html_e( 'Title', 'w87-core' ); ?></span><input type="text" name="title" required value="<?php echo esc_attr( $w87_core_sel ? $w87_core_sel['title'] : '' ); ?>"></label>
						<div class="w87-ws-row2">
							<label class="w87-ws-field"><span><?php esc_html_e( 'Column', 'w87-core' ); ?></span>
								<select name="status">
									<?php foreach ( $w87_core_labels as $w87_core_key => $w87_core_label ) : ?>
										<option value="<?php echo esc_attr( $w87_core_key ); ?>"<?php selected( $w87_core_sel ? $w87_core_sel['state'] : '', $w87_core_key ); ?>><?php echo esc_html( $w87_core_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="w87-ws-field"><span><?php esc_html_e( 'Due date', 'w87-core' ); ?></span><input type="date" name="due" value="<?php echo esc_attr( $w87_core_sel ? $w87_core_sel['due'] : '' ); ?>"<?php echo $w87_core_sel && $w87_core_sel['late'] ? ' class="is-late"' : ''; ?>></label>
						</div>
						<div class="w87-ws-row2">
							<label class="w87-ws-field"><span><?php esc_html_e( 'Site', 'w87-core' ); ?></span>
								<select name="site">
									<option value="0"><?php esc_html_e( 'None', 'w87-core' ); ?></option>
									<?php foreach ( $w87_core_sites as $w87_core_id => $w87_core_name ) : ?>
										<option value="<?php echo esc_attr( (string) $w87_core_id ); ?>"<?php selected( $w87_core_sel ? $w87_core_sel['site'] : 0, $w87_core_id ); ?>><?php echo esc_html( $w87_core_name ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="w87-ws-field"><span><?php esc_html_e( 'Project', 'w87-core' ); ?></span>
								<select name="project">
									<option value="0"><?php esc_html_e( 'None', 'w87-core' ); ?></option>
									<?php foreach ( $w87_core_projects as $w87_core_id => $w87_core_name ) : ?>
										<option value="<?php echo esc_attr( (string) $w87_core_id ); ?>"<?php selected( $w87_core_sel ? $w87_core_sel['project'] : 0, $w87_core_id ); ?>><?php echo esc_html( $w87_core_name ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						</div>
						<label class="w87-ws-field"><span><?php esc_html_e( 'Assigned to', 'w87-core' ); ?></span><input type="text" name="assignee" list="w87-ws-people" value="<?php echo esc_attr( $w87_core_sel ? $w87_core_sel['assignee'] : '' ); ?>"></label>
						<datalist id="w87-ws-people">
							<?php foreach ( array_keys( $w87_core_names ) as $w87_core_name ) : ?>
								<option value="<?php echo esc_attr( (string) $w87_core_name ); ?>"></option>
							<?php endforeach; ?>
						</datalist>
						<div class="w87-ws-field" data-w87-checks<?php echo $w87_core_sel && $w87_core_sel['checks'][1] ? '' : ' hidden'; ?>>
							<span data-w87-checks-label>
								<?php
								$w87_core_c = $w87_core_sel ? $w87_core_sel['checks'] : array( 0, 0 );
								/* translators: 1: items done, 2: items in total. */
								echo esc_html( sprintf( __( 'Checklist %1$s of %2$s', 'w87-core' ), number_format_i18n( $w87_core_c[0] ), number_format_i18n( $w87_core_c[1] ) ) );
								?>
							</span>
							<div class="w87-ws-progress w87-ws-progress--sm"><span style="width: <?php echo esc_attr( (string) ( $w87_core_c[1] ? round( $w87_core_c[0] * 100 / $w87_core_c[1] ) : 0 ) ); ?>%;"></span></div>
						</div>
						<label class="w87-ws-field"><span><?php esc_html_e( 'Notes', 'w87-core' ); ?></span><textarea name="notes" rows="4" placeholder="<?php esc_attr_e( 'Add notes', 'w87-core' ); ?>"><?php echo esc_textarea( $w87_core_sel ? $w87_core_sel['content'] : '' ); ?></textarea></label>
						<p class="w87-ws-msg" role="status" data-w87-msg></p>
						<div class="w87-ws-actions">
							<button type="submit" class="w87-cc-btn"><?php esc_html_e( 'Save changes', 'w87-core' ); ?></button>
							<a class="w87-ws-btn w87-ws-btn--ghost" data-w87-edit href="<?php echo esc_url( $w87_core_sel ? $w87_core_sel['edit'] : '' ); ?>"><?php esc_html_e( 'Open full editor', 'w87-core' ); ?></a>
						</div>
					</form>
				</aside>
			</div>
			<p class="w87-ws-foot"><a href="<?php echo esc_url( Workspace::editor_url( Workspace::TASK ) ); ?>"><?php esc_html_e( 'Open the full list in WordPress', 'w87-core' ); ?></a></p>
		</main>
	</div>
</div>
