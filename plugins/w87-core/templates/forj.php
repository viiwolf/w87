<?php
/**
 * W87 Forj screen. Built to Vincent's two Forj mockups (3 Dec 2026): the Forj
 * Command Center (Overview) and the Release review (Deploy). Every number is
 * real; tools that are not built yet say so.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from Admin\Forj::render().
 */

use W87\Core\Admin\Forj;
use W87\Core\Admin\Tema;
use W87\Core\Forj\Manifest;
use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_icon          = static function ( $name ) {
	return UI::icon( $name ); // Fixed SVG markup.
};
$w87_core_tab           = $w87_core['tab'];
$w87_core_post          = admin_url( 'admin-post.php' );
$w87_core_form          = static function ( $what, $id = '', $back = '' ) {
	wp_nonce_field( Forj::ACTION );
	echo '<input type="hidden" name="action" value="' . esc_attr( Forj::ACTION ) . '">';
	echo '<input type="hidden" name="do" value="' . esc_attr( $what ) . '">';
	echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '">';
	echo '<input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
};
$w87_core_when          = static function ( $time ) {
	return $time ? wp_date( get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), (int) $time ) : '';
};
$w87_core_size          = static function ( $bytes ) {
	return size_format( (int) $bytes, 1 );
};
$w87_core_section_names = array(
	'profile' => __( 'Site profile and W87 settings', 'w87-core' ),
	'brand'   => __( 'Noto brand and logos', 'w87-core' ),
	'tema'    => __( 'Tema settings, header and footer', 'w87-core' ),
	'pages'   => __( 'Pages and their layouts', 'w87-core' ),
	'media'   => __( 'Images the pages and logos use', 'w87-core' ),
);
$w87_core_msgs          = array(
	'build'        => __( 'Package built. Download it, or review it for a deploy.', 'w87-core' ),
	'delete'       => __( 'Package deleted.', 'w87-core' ),
	'upload'       => __( 'Package checked. Review it below before you deploy.', 'w87-core' ),
	'review_saved' => __( 'Package checked. Review it below before you deploy.', 'w87-core' ),
	'cancel'       => __( 'Review cancelled. Nothing changed.', 'w87-core' ),
	'deploy'       => __( 'Deployed. Pages are drafts and a restore point was kept: undo it any time below.', 'w87-core' ),
	'undo'         => __( 'Deploy undone. Its pages are in the trash for 30 days; images stay in Media.', 'w87-core' ),
	'send'         => __( 'Package sent. It waits for review on the other site; nothing changes there until someone deploys it.', 'w87-core' ),
	'review_inbox' => __( 'Package checked. Review it below before you deploy.', 'w87-core' ),
	'delete_inbox' => __( 'Package removed from the inbox.', 'w87-core' ),
);
if ( 'send' === $w87_core['notice'] ) {
	$w87_core_sent = (string) get_transient( 'w87_forj_sent_' . get_current_user_id() );
	if ( '' !== $w87_core_sent ) {
		$w87_core_msgs['send'] = $w87_core_sent;
	}
}
$w87_core_error  = 'error' === $w87_core['notice'] ? (string) get_transient( 'w87_forj_err_' . get_current_user_id() ) : '';
$w87_core_live   = array_filter(
	$w87_core['history'],
	static function ( $h ) {
		return empty( $h['undone'] );
	}
);
$w87_core_active = array_filter(
	$w87_core['projects'],
	static function ( $p ) {
		return 'active' === $p['queue'];
	}
);
?>
<div class="w87-core-app w87-cc w87-ws w87-noto w87-forj" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="forj">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<header class="w87-forj-head">
				<div>
					<?php if ( 'deploy' === $w87_core_tab ) : ?>
						<h1><?php esc_html_e( 'Review before you move', 'w87-core' ); ?></h1>
						<p><?php esc_html_e( 'Check the package, destination, restore point and changes before anything is deployed.', 'w87-core' ); ?></p>
					<?php else : ?>
						<h1><?php esc_html_e( 'Build. Package. Configure. Deploy.', 'w87-core' ); ?></h1>
						<p><?php esc_html_e( 'A clear launch desk for repeatable W87 builds: package a finished site setup and deploy it to the next site.', 'w87-core' ); ?></p>
					<?php endif; ?>
				</div>
				<div class="w87-forj-head__acts">
					<?php if ( post_type_exists( Workspace::PROJECT ) ) : ?>
						<a class="w87-noto-btn" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Workspace::PROJECT ) ); ?>"><?php echo $w87_core_icon( 'folder-plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'New project', 'w87-core' ); ?></a>
					<?php endif; ?>
					<a class="w87-noto-btn is-primary" href="<?php echo esc_url( Forj::url( 'build' ) ); ?>"><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Build package', 'w87-core' ); ?></a>
				</div>
			</header>

			<nav class="w87-noto-tabs w87-forj-tabs" aria-label="<?php esc_attr_e( 'W87 Forj', 'w87-core' ); ?>">
				<?php foreach ( Forj::tabs() as $w87_core_key => $w87_core_t ) : ?>
					<a class="w87-noto-tab<?php echo $w87_core_key === $w87_core_tab ? ' is-current' : ''; ?>" href="<?php echo esc_url( Forj::url( $w87_core_key ) ); ?>"<?php echo $w87_core_key === $w87_core_tab ? ' aria-current="page"' : ''; ?>>
						<?php echo $w87_core_icon( $w87_core_t[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $w87_core_t[1] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php if ( isset( $w87_core_msgs[ $w87_core['notice'] ] ) ) : ?>
				<p class="w87-ws-flash" role="status"><?php echo esc_html( $w87_core_msgs[ $w87_core['notice'] ] ); ?></p>
			<?php elseif ( '' !== $w87_core_error ) : ?>
				<p class="w87-ws-flash is-bad" role="alert"><?php echo esc_html( $w87_core_error ); ?></p>
			<?php endif; ?>
			<?php if ( ! $w87_core['zip'] ) : ?>
				<p class="w87-ws-flash is-bad" role="alert"><?php esc_html_e( 'This server has no PHP zip extension, so Forj cannot build or read packages here.', 'w87-core' ); ?></p>
			<?php endif; ?>

			<?php require __DIR__ . '/parts/forj-' . $w87_core_tab . '.php'; ?>
		</main>
	</div>
</div>
