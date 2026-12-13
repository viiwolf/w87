<?php
/**
 * Forj > Overview: the Forj Command Center (Vincent's mockup 1).
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Forj;
use W87\Core\Admin\Noto;
use W87\Core\Admin\Tema;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_latest = $w87_core['packages'] ? $w87_core['packages'][0] : null;
$w87_core_steps  = array(
	array( 'monitor', __( 'Build', 'w87-core' ), __( 'Site & structure', 'w87-core' ), Tema::url() ),
	array( 'box', __( 'Package', 'w87-core' ), __( 'Theme, content, assets', 'w87-core' ), Forj::url( 'build' ) ),
	array( 'settings', __( 'Configure', 'w87-core' ), __( 'Settings & branding', 'w87-core' ), admin_url( 'admin.php?page=' . Noto::SLUG ) ),
	array( 'send', __( 'Deploy', 'w87-core' ), __( 'Reviewed, as drafts', 'w87-core' ), Forj::url( 'deploy' ) ),
	array( 'check', __( 'Deliver', 'w87-core' ), __( 'Client-ready', 'w87-core' ), Workspace::list_url( Workspace::PROJECT ) ),
);
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$w87_core_q      = isset( $_GET['queue'] ) && in_array( $_GET['queue'], array( 'active', 'queued', 'ready' ), true ) ? sanitize_key( wp_unslash( $_GET['queue'] ) ) : 'active';
$w87_core_counts = array_count_values( wp_list_pluck( $w87_core['projects'], 'queue' ) );
$w87_core_list   = array_filter(
	$w87_core['projects'],
	static function ( $p ) use ( $w87_core_q ) {
		return $p['queue'] === $w87_core_q;
	}
);
$w87_core_later  = __( 'Coming later', 'w87-core' );
?>
<ol class="w87-forj-steps">
	<?php foreach ( $w87_core_steps as $w87_core_i => $w87_core_s ) : ?>
		<li<?php echo 2 === $w87_core_i ? ' class="is-focus"' : ''; ?>>
			<a href="<?php echo esc_url( $w87_core_s[3] ); ?>">
				<span class="w87-forj-steps__icon"><?php echo $w87_core_icon( $w87_core_s[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span><b><?php echo esc_html( $w87_core_s[1] ); ?></b><small><?php echo esc_html( $w87_core_s[2] ); ?></small></span>
			</a>
		</li>
	<?php endforeach; ?>
</ol>

<div class="w87-forj-stats">
	<div class="w87-forj-stat">
		<small><?php esc_html_e( 'Active projects', 'w87-core' ); ?></small><?php echo $w87_core_icon( 'kanban' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<b><?php echo esc_html( number_format_i18n( count( $w87_core_active ) ) ); ?></b>
		<span><?php /* translators: %d: projects. */ echo esc_html( sprintf( _n( '%d ready for delivery', '%d ready for delivery', isset( $w87_core_counts['ready'] ) ? $w87_core_counts['ready'] : 0, 'w87-core' ), isset( $w87_core_counts['ready'] ) ? $w87_core_counts['ready'] : 0 ) ); ?></span>
	</div>
	<div class="w87-forj-stat">
		<small><?php esc_html_e( 'Saved packages', 'w87-core' ); ?></small><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<b><?php echo esc_html( number_format_i18n( count( $w87_core['packages'] ) ) ); ?></b>
		<span><?php esc_html_e( 'Built on this site', 'w87-core' ); ?></span>
	</div>
	<div class="w87-forj-stat">
		<small><?php esc_html_e( 'Deployments here', 'w87-core' ); ?></small><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<b><?php echo esc_html( number_format_i18n( count( $w87_core['history'] ) ) ); ?></b>
		<span><?php esc_html_e( 'All as drafts first', 'w87-core' ); ?></span>
	</div>
	<div class="w87-forj-stat">
		<small><?php esc_html_e( 'Restore points', 'w87-core' ); ?></small><?php echo $w87_core_icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<b><?php echo esc_html( number_format_i18n( count( $w87_core_live ) ) ); ?></b>
		<span><?php esc_html_e( 'Deploys you can undo', 'w87-core' ); ?></span>
	</div>
</div>

<div class="w87-forj-cols">
	<section class="w87-noto-card w87-forj-queue">
		<header>
			<h2><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Project queue', 'w87-core' ); ?></h2>
			<a class="w87-noto-btn is-sm" href="<?php echo esc_url( Workspace::list_url( Workspace::PROJECT ) ); ?>"><?php esc_html_e( 'View all', 'w87-core' ); ?><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</header>
		<nav class="w87-forj-seg">
			<?php
			foreach ( array(
				'active' => __( 'Active', 'w87-core' ),
				'queued' => __( 'Queued', 'w87-core' ),
				'ready'  => __( 'Ready', 'w87-core' ),
			) as $w87_core_k => $w87_core_l ) :
				?>
				<a class="<?php echo $w87_core_k === $w87_core_q ? 'is-on' : ''; ?>" href="<?php echo esc_url( Forj::url( 'overview', array( 'queue' => $w87_core_k ) ) ); ?>"><?php echo esc_html( $w87_core_l ); ?> · <?php echo esc_html( isset( $w87_core_counts[ $w87_core_k ] ) ? $w87_core_counts[ $w87_core_k ] : 0 ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( ! $w87_core_list ) : ?>
			<p class="w87-tema-note"><?php esc_html_e( 'No projects here yet.', 'w87-core' ); ?></p>
		<?php endif; ?>
		<?php foreach ( array_slice( $w87_core_list, 0, 5 ) as $w87_core_p ) : ?>
			<?php $w87_core_pct = $w87_core_p['tasks'] ? (int) round( 100 * $w87_core_p['done'] / $w87_core_p['tasks'] ) : 0; ?>
			<a class="w87-forj-project" href="<?php echo esc_url( $w87_core_p['link'] ); ?>">
				<b><?php echo esc_html( $w87_core_p['title'] ); ?></b>
				<small><?php echo esc_html( '' !== $w87_core_p['status'] ? ucfirst( str_replace( '-', ' ', $w87_core_p['status'] ) ) : __( 'No status', 'w87-core' ) ); ?> · <?php /* translators: 1: done, 2: total. */ echo esc_html( sprintf( __( '%1$d of %2$d tasks', 'w87-core' ), $w87_core_p['done'], $w87_core_p['tasks'] ) ); ?></small>
				<span class="w87-forj-bar"><i style="width:<?php echo esc_attr( $w87_core_pct ); ?>%"></i></span>
				<em><?php echo esc_html( $w87_core_pct ); ?>%</em>
			</a>
		<?php endforeach; ?>
	</section>

	<section class="w87-noto-card w87-forj-builder">
		<header>
			<div>
				<h2><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Package builder', 'w87-core' ); ?></h2>
				<p class="w87-tema-note"><?php esc_html_e( 'Bundle a proven site setup for a clean handoff.', 'w87-core' ); ?></p>
			</div>
			<a class="w87-noto-btn is-sm" href="<?php echo esc_url( Forj::url( 'build' ) ); ?>"><?php esc_html_e( 'Options', 'w87-core' ); ?></a>
		</header>
		<div class="w87-forj-builder__body">
			<div class="w87-forj-pack" aria-hidden="true"><span>W87</span></div>
			<ul class="w87-tema-checks">
				<?php foreach ( $w87_core_section_names as $w87_core_name ) : ?>
					<li><?php echo esc_html( $w87_core_name ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<p class="w87-tema-note"><?php esc_html_e( 'Never inside a package: plugin or theme code, users, passwords, orders, customers or bookings.', 'w87-core' ); ?></p>
		<div class="w87-forj-acts">
			<a class="w87-noto-btn is-primary" href="<?php echo esc_url( Forj::url( 'build' ) ); ?>"><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Build package', 'w87-core' ); ?></a>
			<?php if ( $w87_core_latest ) : ?>
				<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
					<?php $w87_core_form( 'download', $w87_core_latest['id'] ); ?>
					<button class="w87-noto-btn" type="submit"><?php echo $w87_core_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Export latest', 'w87-core' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</section>

	<section class="w87-noto-card w87-forj-move">
		<header><h2><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Move or deploy', 'w87-core' ); ?></h2></header>
		<a class="w87-forj-dest is-on" href="<?php echo esc_url( Forj::url( 'deploy' ) ); ?>">
			<?php echo $w87_core_icon( 'globe' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><b><?php esc_html_e( 'This site', 'w87-core' ); ?></b><small><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?> · <?php esc_html_e( 'upload a package', 'w87-core' ); ?></small></span>
			<?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
		<?php if ( Forj::site_tabs() ) : ?>
			<a class="w87-forj-dest is-on" href="<?php echo esc_url( $w87_core['links'] ? Forj::url( 'build' ) : Forj::url( 'site-sites' ) ); ?>">
				<?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><b><?php esc_html_e( 'A connected site', 'w87-core' ); ?></b><small><?php echo $w87_core['links'] ? esc_html__( 'Send a package; it waits there for review', 'w87-core' ) : esc_html__( 'Connect a destination with its Forj key', 'w87-core' ); ?></small></span>
				<?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<a class="w87-forj-dest is-on" href="<?php echo esc_url( Forj::url( 'site' ) ); ?>">
				<?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><b><?php esc_html_e( 'Site migration', 'w87-core' ); ?></b><small><?php esc_html_e( 'Package a whole site, check it, review changes, restore with undo', 'w87-core' ); ?></small></span>
				<?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		<?php else : ?>
			<div class="w87-forj-dest is-later">
				<?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><b><?php esc_html_e( 'A connected site', 'w87-core' ); ?></b><small><?php esc_html_e( 'Send over the Core site link. For now: download, then upload there.', 'w87-core' ); ?></small></span>
				<em><?php echo esc_html( $w87_core_later ); ?></em>
			</div>
			<div class="w87-forj-dest is-later">
				<?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><b><?php esc_html_e( 'Site migration', 'w87-core' ); ?></b><small><?php esc_html_e( 'Move an existing WordPress site', 'w87-core' ); ?></small></span>
				<em><?php echo esc_html( $w87_core_later ); ?></em>
			</div>
		<?php endif; ?>
		<a class="w87-noto-btn is-primary w87-forj-wide" href="<?php echo esc_url( Forj::url( 'deploy' ) ); ?>"><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Review next step', 'w87-core' ); ?></a>
		<p class="w87-tema-note w87-forj-center"><?php esc_html_e( 'Restore point and preflight review before every deploy.', 'w87-core' ); ?></p>
	</section>
</div>

<div class="w87-forj-cols is-two">
	<section class="w87-noto-card">
		<header><h2><?php echo $w87_core_icon( 'wrench' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Forj tools', 'w87-core' ); ?></h2><small class="w87-tema-note"><?php esc_html_e( 'One workflow · shared history', 'w87-core' ); ?></small></header>
		<div class="w87-forj-tools">
			<?php
			$w87_core_site  = (bool) Forj::site_tabs();
			$w87_core_tools = array(
				array( 'copy', __( 'Site cloner', 'w87-core' ), $w87_core_site ? Forj::url( 'site-packages' ) : '' ),
				array( 'refresh', __( 'Migration', 'w87-core' ), $w87_core_site ? Forj::url( 'site' ) : '' ),
				array( 'download', __( 'Backups', 'w87-core' ), $w87_core_site ? Forj::url( 'site-backups' ) : '' ),
				array( 'undo', __( 'Restore', 'w87-core' ), Forj::url( 'history' ) ),
				array( 'globe', __( 'Environments', 'w87-core' ), Workspace::list_url( Workspace::SITE ) ),
			);
			foreach ( $w87_core_tools as $w87_core_t ) :
				?>
				<?php if ( '' !== $w87_core_t[2] ) : ?>
					<a class="w87-forj-tool" href="<?php echo esc_url( $w87_core_t[2] ); ?>"><?php echo $w87_core_icon( $w87_core_t[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $w87_core_t[1] ); ?></span></a>
				<?php else : ?>
					<span class="w87-forj-tool is-later" title="<?php echo esc_attr( $w87_core_later ); ?>"><?php echo $w87_core_icon( $w87_core_t[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $w87_core_t[1] ); ?></span><em><?php echo esc_html( $w87_core_later ); ?></em></span>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="w87-noto-card">
		<header>
			<h2><?php echo $w87_core_icon( 'pulse' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Recent activity', 'w87-core' ); ?></h2>
			<a class="w87-noto-btn is-sm" href="<?php echo esc_url( Forj::url( 'history' ) ); ?>"><?php esc_html_e( 'View history', 'w87-core' ); ?><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</header>
		<?php if ( ! $w87_core['activity'] ) : ?>
			<p class="w87-tema-note"><?php esc_html_e( 'Nothing yet. Build your first package to start the history.', 'w87-core' ); ?></p>
		<?php else : ?>
			<ul class="w87-forj-activity">
				<?php foreach ( $w87_core['activity'] as $w87_core_a ) : ?>
					<li class="is-<?php echo esc_attr( $w87_core_a['kind'] ); ?>"><?php echo $w87_core_icon( 'good' === $w87_core_a['kind'] ? 'check' : 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $w87_core_a['text'] ); ?></span><time><?php echo esc_html( $w87_core_when( $w87_core_a['time'] ) ); ?></time></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
</div>

<section class="w87-noto-card">
	<header><h2><?php echo $w87_core_icon( 'health' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'System overview', 'w87-core' ); ?></h2></header>
	<div class="w87-forj-sys">
		<div><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><b><?php echo esc_html( number_format_i18n( count( $w87_core['packages'] ) ) ); ?></b><small><?php esc_html_e( 'Packages', 'w87-core' ); ?></small></div>
		<div><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><b><?php echo esc_html( number_format_i18n( count( $w87_core['history'] ) ) ); ?></b><small><?php esc_html_e( 'Deploys', 'w87-core' ); ?></small></div>
		<div><?php echo $w87_core_icon( 'globe' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><b><?php echo esc_html( number_format_i18n( $w87_core['sites'] ) ); ?></b><small><?php esc_html_e( 'Sites in Core', 'w87-core' ); ?></small></div>
	</div>
</section>
