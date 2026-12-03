<?php
/**
 * Sites screen. Built to the approved Sites mockup (2 Dec 2026).
 *
 * @package W87Core
 *
 * @var array $w87_core Data from WorkspaceScreens::render_sites().
 */

use W87\Core\Admin\WorkspaceScreens;
use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_icon   = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_all    = $w87_core['sites'];
$w87_core_labels = array(
	'live'        => array( __( 'Live', 'w87-core' ), 'good' ),
	'staging'     => array( __( 'Staging', 'w87-core' ), 'warn' ),
	'development' => array( __( 'In development', 'w87-core' ), 'warn' ),
	'offline'     => array( __( 'Offline', 'w87-core' ), 'bad' ),
);

// Counts for the summary and the filter chips.
$w87_core_count = array_fill_keys( Workspace::SITE_STATUSES, 0 );
$w87_core_open  = 0;
$w87_core_with  = 0;
$w87_core_upd   = null;
$w87_core_hsum  = 0;
$w87_core_hnum  = 0;
$w87_core_unum  = 0;
foreach ( $w87_core_all as $w87_core_site ) {
	if ( isset( $w87_core_count[ $w87_core_site['status'] ] ) ) {
		++$w87_core_count[ $w87_core_site['status'] ];
	}
	$w87_core_open += $w87_core_site['open'];
	$w87_core_with += $w87_core_site['open'] ? 1 : 0;
	if ( null !== $w87_core_site['updates'] ) {
		$w87_core_upd = (int) $w87_core_upd + $w87_core_site['updates'];
		++$w87_core_unum;
	}
	if ( null !== $w87_core_site['health'] ) {
		$w87_core_hsum += $w87_core_site['health'];
		++$w87_core_hnum;
	}
}
$w87_core_total = count( $w87_core_all );
$w87_core_from  = static function ( $n ) use ( $w87_core_total ) {
	/* translators: 1: sites that report, 2: all sites. */
	return sprintf( __( 'from %1$s of %2$s sites', 'w87-core' ), number_format_i18n( $n ), number_format_i18n( $w87_core_total ) );
};
$w87_core_live  = $w87_core_count['live'];
$w87_core_stats = array(
	array( 'globe', __( 'Sites', 'w87-core' ), number_format_i18n( $w87_core_total ), $w87_core_total && $w87_core_live === $w87_core_total ? __( 'all live', 'w87-core' ) : sprintf( /* translators: %s: number of live sites. */ __( '%s live', 'w87-core' ), number_format_i18n( $w87_core_live ) ), 'magenta' ),
	array( 'tasks', __( 'Open tasks', 'w87-core' ), number_format_i18n( $w87_core_open ), sprintf( /* translators: %s: number of sites. */ _n( 'across %s site', 'across %s sites', $w87_core_with, 'w87-core' ), number_format_i18n( $w87_core_with ) ), 'magenta' ),
	array( 'puzzle', __( 'Updates', 'w87-core' ), null === $w87_core_upd ? '—' : number_format_i18n( $w87_core_upd ), null === $w87_core_upd ? __( 'connect to see', 'w87-core' ) : $w87_core_from( $w87_core_unum ), 'cyan' ),
	array( 'pulse', __( 'Health', 'w87-core' ), $w87_core_hnum ? round( $w87_core_hsum / $w87_core_hnum ) . '%' : '—', $w87_core_hnum ? $w87_core_from( $w87_core_hnum ) : __( 'connect to see', 'w87-core' ), 'cyan' ),
);

$w87_core_filter = isset( $w87_core_count[ $w87_core['filter'] ] ) ? $w87_core['filter'] : '';
$w87_core_chips  = array( '' => array( __( 'All', 'w87-core' ), $w87_core_total ) );
foreach ( array( 'live', 'staging', 'offline' ) as $w87_core_key ) {
	$w87_core_chips[ $w87_core_key ] = array( $w87_core_labels[ $w87_core_key ][0], $w87_core_count[ $w87_core_key ] );
}
if ( $w87_core_count['development'] ) {
	$w87_core_chips['development'] = array( $w87_core_labels['development'][0], $w87_core_count['development'] );
}
$w87_core_page = Workspace::list_url( Workspace::SITE );
?>
<div class="w87-core-app w87-cc w87-ws" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="sites">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<?php if ( 'disconnected' === $w87_core['notice'] ) : ?>
				<p class="w87-ws-flash" role="status"><?php esc_html_e( 'Site disconnected. Its key no longer works.', 'w87-core' ); ?></p>
			<?php endif; ?>

			<?php require __DIR__ . '/parts/workspace-stats.php'; ?>

			<div class="w87-ws-bar">
				<nav class="w87-ws-chips" aria-label="<?php esc_attr_e( 'Filter sites by status', 'w87-core' ); ?>">
					<?php foreach ( $w87_core_chips as $w87_core_key => $w87_core_chip ) : ?>
						<a class="w87-ws-chip<?php echo $w87_core_key === $w87_core_filter ? ' is-on' : ''; ?>" href="<?php echo esc_url( '' === $w87_core_key ? $w87_core_page : add_query_arg( 'status', $w87_core_key, $w87_core_page ) ); ?>"<?php echo $w87_core_key === $w87_core_filter ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $w87_core_chip[0] ); ?> <b><?php echo esc_html( number_format_i18n( $w87_core_chip[1] ) ); ?></b></a>
					<?php endforeach; ?>
				</nav>
				<?php
				$w87_core_find = __( 'Search sites…', 'w87-core' );
				require __DIR__ . '/parts/workspace-find.php';
				?>
			</div>

			<div class="w87-ws-sites">
				<?php foreach ( $w87_core_all as $w87_core_site ) : ?>
					<?php
					if ( '' !== $w87_core_filter && $w87_core_site['status'] !== $w87_core_filter ) {
						continue;
					}
					$w87_core_label = isset( $w87_core_labels[ $w87_core_site['status'] ] ) ? $w87_core_labels[ $w87_core_site['status'] ] : array( __( 'No status', 'w87-core' ), 'muted' );
					$w87_core_first = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $w87_core_site['title'], 0, 1 ) ) : strtoupper( substr( $w87_core_site['title'], 0, 1 ) );
					?>
					<article class="w87-ws-site" data-w87-text="<?php echo esc_attr( strtolower( $w87_core_site['title'] . ' ' . $w87_core_site['host'] ) ); ?>">
						<div class="w87-ws-site__head">
							<span class="w87-ws-site__logo" aria-hidden="true"><?php echo esc_html( $w87_core_first ); ?></span>
							<div>
								<h2><?php echo esc_html( $w87_core_site['title'] ); ?></h2>
								<?php if ( '' !== $w87_core_site['url'] ) : ?>
									<a href="<?php echo esc_url( $w87_core_site['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $w87_core_site['host'] ); ?><?php echo $w87_core_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
								<?php else : ?>
									<span class="w87-ws-muted"><?php esc_html_e( 'No address yet', 'w87-core' ); ?></span>
								<?php endif; ?>
							</div>
							<span class="w87-ws-pill w87-ws-pill--<?php echo esc_attr( $w87_core_label[1] ); ?>"><?php echo esc_html( $w87_core_label[0] ); ?></span>
						</div>
						<dl class="w87-ws-facts">
							<div><dt><?php esc_html_e( 'Open tasks', 'w87-core' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $w87_core_site['open'] ) ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Projects', 'w87-core' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $w87_core_site['projects'] ) ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Updates', 'w87-core' ); ?></dt><dd<?php echo null === $w87_core_site['updates'] ? ' class="is-muted"' : ''; ?>><?php echo esc_html( null === $w87_core_site['updates'] ? '—' : number_format_i18n( $w87_core_site['updates'] ) ); ?></dd></div>
							<div><dt><?php esc_html_e( 'Health', 'w87-core' ); ?></dt><dd<?php echo null === $w87_core_site['health'] ? ' class="is-muted"' : ''; ?>><?php echo esc_html( null === $w87_core_site['health'] ? '—' : $w87_core_site['health'] . '%' ); ?></dd></div>
						</dl>
						<?php require __DIR__ . '/parts/site-reporting.php'; ?>
						<div class="w87-ws-actions">
							<?php if ( '' !== $w87_core_site['url'] ) : ?>
								<a class="w87-ws-btn" href="<?php echo esc_url( $w87_core_site['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $w87_core_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Visit', 'w87-core' ); ?></a>
								<a class="w87-ws-btn" href="<?php echo esc_url( untrailingslashit( $w87_core_site['url'] ) . '/wp-admin/' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $w87_core_icon( 'WordPress' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'WP Admin', 'w87-core' ); ?></a>
							<?php endif; ?>
							<?php if ( $w87_core_site['edit'] ) : ?>
								<a class="w87-ws-btn w87-ws-btn--ghost" href="<?php echo esc_url( $w87_core_site['edit'] ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit', 'w87-core' ); ?></a>
							<?php endif; ?>
							<?php if ( 'off' === $w87_core_site['reporting']['state'] && $w87_core_site['edit'] && '' !== $w87_core_site['url'] ) : ?>
								<form class="w87-ws-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( WorkspaceScreens::ACTION_SITE ); ?>
									<input type="hidden" name="action" value="<?php echo esc_attr( WorkspaceScreens::ACTION_SITE ); ?>">
									<input type="hidden" name="site" value="<?php echo esc_attr( (string) $w87_core_site['id'] ); ?>">
									<button type="submit" class="w87-ws-btn w87-ws-connect" name="do" value="connect"><?php echo $w87_core_icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Connect', 'w87-core' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
				<a class="w87-ws-site w87-ws-add" href="<?php echo esc_url( Workspace::new_url( Workspace::SITE ) ); ?>">
					<?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<strong><?php esc_html_e( 'Add a site', 'w87-core' ); ?></strong>
					<span><?php esc_html_e( 'Name, address and status', 'w87-core' ); ?></span>
				</a>
			</div>
			<p class="w87-ws-foot"><a href="<?php echo esc_url( Workspace::editor_url( Workspace::SITE ) ); ?>"><?php esc_html_e( 'Open the full list in WordPress', 'w87-core' ); ?></a></p>
			<?php if ( ! empty( $w87_core['new_key'] ) ) : ?>
				<?php require __DIR__ . '/parts/site-connect.php'; ?>
			<?php endif; ?>
		</main>
	</div>
</div>
