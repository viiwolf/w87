<?php
/**
 * Projects screen. Built to the approved Projects mockup (2 Dec 2026).
 *
 * @package W87Core
 *
 * @var array $w87_core Data from WorkspaceScreens::render_projects().
 */

use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_icon   = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_all    = $w87_core['projects'];
$w87_core_cols   = Workspace::task_labels();
$w87_core_labels = array(
	'planning'  => array( __( 'Planning', 'w87-core' ), 'muted' ),
	'on-track'  => array( __( 'On track', 'w87-core' ), 'good' ),
	'at-risk'   => array( __( 'At risk', 'w87-core' ), 'bad' ),
	'on-hold'   => array( __( 'On hold', 'w87-core' ), 'warn' ),
	'completed' => array( __( 'Completed', 'w87-core' ), 'info' ),
);

$w87_core_count = array_fill_keys( Workspace::PROJECT_STATUSES, 0 );
$w87_core_late  = 0;
foreach ( $w87_core_all as $w87_core_project ) {
	++$w87_core_count[ $w87_core_project['status'] ];
	$w87_core_late += $w87_core_project['late'] ? 1 : 0;
}
$w87_core_total  = count( $w87_core_all );
$w87_core_active = $w87_core_total - $w87_core_count['completed'];
$w87_core_stats  = array(
	array( 'layers', __( 'Active', 'w87-core' ), number_format_i18n( $w87_core_active ), __( 'in progress', 'w87-core' ), 'magenta' ),
	array( 'check', __( 'On track', 'w87-core' ), number_format_i18n( $w87_core_count['on-track'] ), sprintf( /* translators: %s: number of active projects. */ __( 'of %s active', 'w87-core' ), number_format_i18n( $w87_core_active ) ), 'magenta' ),
	array( 'warn', __( 'Overdue', 'w87-core' ), number_format_i18n( $w87_core_late ), __( 'past due date', 'w87-core' ), 'cyan' ),
	array( 'check', __( 'Completed', 'w87-core' ), number_format_i18n( $w87_core_count['completed'] ), __( 'all time', 'w87-core' ), 'cyan' ),
);

$w87_core_filter = isset( $w87_core_count[ $w87_core['filter'] ] ) ? $w87_core['filter'] : '';
$w87_core_chips  = array( '' => array( __( 'All', 'w87-core' ), $w87_core_total ) );
foreach ( $w87_core_labels as $w87_core_key => $w87_core_label ) {
	$w87_core_chips[ $w87_core_key ] = array( $w87_core_label[0], $w87_core_count[ $w87_core_key ] );
}
$w87_core_page  = Workspace::list_url( Workspace::PROJECT );
$w87_core_tasks = Workspace::list_url( Workspace::TASK );
$w87_core_date  = static function ( $ymd, $format ) {
	return '' === $ymd ? '' : date_i18n( $format, strtotime( $ymd . ' 12:00:00' ) );
};
?>
<div class="w87-core-app w87-cc w87-ws" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="projects">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<?php require __DIR__ . '/parts/workspace-stats.php'; ?>

			<div class="w87-ws-bar">
				<nav class="w87-ws-chips" aria-label="<?php esc_attr_e( 'Filter projects by status', 'w87-core' ); ?>">
					<?php foreach ( $w87_core_chips as $w87_core_key => $w87_core_chip ) : ?>
						<a class="w87-ws-chip<?php echo $w87_core_key === $w87_core_filter ? ' is-on' : ''; ?>" href="<?php echo esc_url( '' === $w87_core_key ? $w87_core_page : add_query_arg( 'status', $w87_core_key, $w87_core_page ) ); ?>"<?php echo $w87_core_key === $w87_core_filter ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $w87_core_chip[0] ); ?> <b><?php echo esc_html( number_format_i18n( $w87_core_chip[1] ) ); ?></b></a>
					<?php endforeach; ?>
				</nav>
				<?php
				$w87_core_find = __( 'Search projects…', 'w87-core' );
				require __DIR__ . '/parts/workspace-find.php';
				?>
			</div>

			<div class="w87-ws-split">
				<div class="w87-ws-projects">
					<?php foreach ( $w87_core_all as $w87_core_project ) : ?>
						<?php
						if ( '' !== $w87_core_filter && $w87_core_project['status'] !== $w87_core_filter ) {
							continue;
						}
						$w87_core_label  = $w87_core_labels[ $w87_core_project['status'] ];
						$w87_core_linked = array_sum( $w87_core_project['columns'] );
						?>
						<article class="w87-ws-project" data-w87-text="<?php echo esc_attr( strtolower( $w87_core_project['title'] . ' ' . $w87_core_project['site'] ) ); ?>">
							<div class="w87-ws-project__top">
								<span class="w87-ws-pill w87-ws-pill--<?php echo esc_attr( $w87_core_label[1] ); ?>"><?php echo esc_html( $w87_core_label[0] ); ?></span>
								<?php if ( $w87_core_project['late'] ) : ?>
									<span class="w87-ws-pill w87-ws-pill--warn">
										<?php echo $w87_core_icon( 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
										<?php
										/* translators: %s: number of days. */
										echo esc_html( sprintf( _n( '%s day overdue', '%s days overdue', $w87_core_project['late'], 'w87-core' ), number_format_i18n( $w87_core_project['late'] ) ) );
										?>
									</span>
								<?php endif; ?>
							</div>
							<h2><?php echo esc_html( $w87_core_project['title'] ); ?></h2>
							<?php if ( '' !== $w87_core_project['site'] ) : ?>
								<span class="w87-cc-tag w87-ws-tag"><?php echo esc_html( $w87_core_project['site'] ); ?></span>
							<?php endif; ?>
							<div class="w87-ws-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) (int) $w87_core_project['progress'] ); ?>" aria-label="<?php esc_attr_e( 'Progress', 'w87-core' ); ?>"><span style="width: <?php echo esc_attr( (string) (int) $w87_core_project['progress'] ); ?>%;"></span></div>
							<div class="w87-ws-project__meta">
								<span>
									<?php if ( null === $w87_core_project['progress'] ) : ?>
										<?php esc_html_e( 'No progress set', 'w87-core' ); ?>
									<?php else : ?>
										<b><?php echo esc_html( $w87_core_project['progress'] . '%' ); ?></b> <?php esc_html_e( 'complete', 'w87-core' ); ?>
									<?php endif; ?>
								</span>
								<?php if ( '' !== $w87_core_project['due'] ) : ?>
									<span<?php echo $w87_core_project['late'] ? ' class="is-late"' : ''; ?>>
										<?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
										<?php
										/* translators: %s: due date. */
										echo esc_html( sprintf( __( 'Due %s', 'w87-core' ), $w87_core_date( $w87_core_project['due'], 'j M Y' ) ) );
										?>
									</span>
								<?php endif; ?>
							</div>
							<div class="w87-ws-project__tasks">
								<?php foreach ( $w87_core_cols as $w87_core_key => $w87_core_col ) : ?>
									<span><?php echo esc_html( $w87_core_col ); ?><b><?php echo esc_html( number_format_i18n( $w87_core_project['columns'][ $w87_core_key ] ) ); ?></b></span>
								<?php endforeach; ?>
							</div>
							<?php if ( ! $w87_core_linked ) : ?>
								<p class="w87-ws-note"><?php esc_html_e( 'No tasks are linked to this project yet. Link them from a task\'s Project field.', 'w87-core' ); ?></p>
							<?php endif; ?>
							<div class="w87-ws-actions">
								<a class="w87-ws-btn" href="<?php echo esc_url( add_query_arg( 'project', $w87_core_project['id'], $w87_core_tasks ) ); ?>"><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Open board', 'w87-core' ); ?></a>
								<?php if ( $w87_core_project['edit'] ) : ?>
									<a class="w87-ws-btn w87-ws-btn--ghost" href="<?php echo esc_url( $w87_core_project['edit'] ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit', 'w87-core' ); ?></a>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
					<a class="w87-ws-project w87-ws-add" href="<?php echo esc_url( Workspace::new_url( Workspace::PROJECT ) ); ?>">
						<?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<strong><?php esc_html_e( 'New project', 'w87-core' ); ?></strong>
						<span><?php esc_html_e( 'Site, status, progress and due date', 'w87-core' ); ?></span>
					</a>
				</div>

				<aside class="w87-cc-panel w87-ws-deadlines" aria-labelledby="w87-ws-deadlines-title">
					<header class="w87-cc-panel__head">
						<h2 id="w87-ws-deadlines-title"><?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Deadlines', 'w87-core' ); ?></h2>
					</header>
					<?php if ( ! $w87_core['deadlines'] ) : ?>
						<p class="w87-ws-note"><?php esc_html_e( 'No due dates set on open projects or tasks.', 'w87-core' ); ?></p>
					<?php else : ?>
						<ul>
							<?php foreach ( $w87_core['deadlines'] as $w87_core_item ) : ?>
								<li class="<?php echo $w87_core_item['late'] ? 'is-late' : ''; ?>">
									<b><?php echo esc_html( $w87_core_date( $w87_core_item['due'], 'j M' ) ); ?></b>
									<span>
										<?php if ( $w87_core_item['url'] ) : ?>
											<a href="<?php echo esc_url( $w87_core_item['url'] ); ?>"><?php echo esc_html( $w87_core_item['title'] ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $w87_core_item['title'] ); ?>
										<?php endif; ?>
										<small>
											<?php
											$w87_core_bits = array( 'project' === $w87_core_item['kind'] ? __( 'Project', 'w87-core' ) : __( 'Task', 'w87-core' ) );
											if ( '' !== $w87_core_item['where'] ) {
												$w87_core_bits[] = $w87_core_item['where'];
											}
											if ( $w87_core_item['late'] ) {
												$w87_core_bits[] = __( 'overdue', 'w87-core' );
											}
											echo esc_html( implode( ' · ', $w87_core_bits ) );
											?>
										</small>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</aside>
			</div>
			<p class="w87-ws-foot"><a href="<?php echo esc_url( Workspace::editor_url( Workspace::PROJECT ) ); ?>"><?php esc_html_e( 'Open the full list in WordPress', 'w87-core' ); ?></a></p>
		</main>
	</div>
</div>
