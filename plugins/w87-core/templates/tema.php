<?php
/**
 * W87 Tema screen. Built to Vincent's six Tema mockups (3 Dec 2026): one hero,
 * one tab bar, one Universal Preview dialog shared by every tab.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from Admin\Tema::render().
 */

use W87\Core\Admin\Tema;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_icon   = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_tab    = $w87_core['tab'];
$w87_core_status = $w87_core['status'];
$w87_core_c      = $w87_core['counts'];
$w87_core_post   = admin_url( 'admin-post.php' );

// One small helper for every form button on the screen.
$w87_core_form = static function ( $what, $id, $back, array $extra = array() ) {
	wp_nonce_field( Tema::ACTION );
	echo '<input type="hidden" name="action" value="' . esc_attr( Tema::ACTION ) . '">';
	echo '<input type="hidden" name="do" value="' . esc_attr( $what ) . '">';
	echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '">';
	echo '<input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
	foreach ( $extra as $k => $v ) {
		echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
};
// Preview trigger attributes: the Universal Preview reads these.
$w87_core_pv = static function ( array $req, $title ) {
	echo ' data-tema-preview="' . esc_attr( wp_json_encode( $req ) ) . '" data-tema-title="' . esc_attr( $title ) . '"';
};

$w87_core_heroes = array(
	'overview'  => array( __( 'Theme & Site Kit System', 'w87-core' ), __( 'The official W87 theme for professional websites.', 'w87-core' ) ),
	'builder'   => array( __( 'Theme Builder', 'w87-core' ), __( 'Build pages visually with W87 blocks. Powered by W87 Viza.', 'w87-core' ) ),
	'kits'      => array( __( 'Site Kits', 'w87-core' ), __( 'Professional website kits built for real businesses.', 'w87-core' ) ),
	'templates' => array( __( 'Template Library', 'w87-core' ), __( 'Page templates for every part of your site.', 'w87-core' ) ),
	'patterns'  => array( __( 'Patterns Library', 'w87-core' ), __( 'Reusable, professional sections for any page.', 'w87-core' ) ),
	'sections'  => array( __( 'Global Sections', 'w87-core' ), __( 'Sections you edit once and use everywhere.', 'w87-core' ) ),
	'parts'     => array( __( 'Header & Footer Manager', 'w87-core' ), __( 'Design, preview and manage your global header and footer.', 'w87-core' ) ),
	'settings'  => array( __( 'Theme Settings & Branding', 'w87-core' ), __( 'Layout, components and your Noto brand, in one place.', 'w87-core' ) ),
);
$w87_core_msgs   = array(
	'activate'         => __( 'W87 Tema is now your active theme. A restore point was saved: undo it any time from Overview.', 'w87-core' ),
	'undo'             => __( 'Change undone.', 'w87-core' ),
	'kit_apply'        => __( 'Kit applied as draft pages. Nothing is public yet: check the pages, then publish.', 'w87-core' ),
	'kit_publish'      => __( 'Kit pages published.', 'w87-core' ),
	'assign'           => __( 'Saved. A restore point was kept.', 'w87-core' ),
	'reset_part'       => __( 'Back to the W87 Tema original. A restore point was kept.', 'w87-core' ),
	'settings_draft'   => __( 'Draft saved. Visitors still see the published settings.', 'w87-core' ),
	'settings_publish' => __( 'Theme settings published. A restore point was kept.', 'w87-core' ),
	'discard'          => __( 'Draft discarded.', 'w87-core' ),
);
$w87_core_error  = 'error' === $w87_core['notice'] ? (string) get_transient( 'w87_tema_err_' . get_current_user_id() ) : '';
?>
<div class="w87-core-app w87-cc w87-ws w87-noto w87-tema" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="tema">
	<div class="w87-cc-shell<?php echo 'builder' === $w87_core_tab ? ' w87-cc-shell--viza-builder' : ''; ?>">
		<?php if ( 'builder' !== $w87_core_tab ) : ?>
			<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>
		<?php endif; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<header class="w87-noto-hero w87-tema-hero">
				<span class="w87-noto-hero__icon"><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
				<div class="w87-noto-hero__text">
					<h1>W87 <span>Tema</span></h1>
					<p class="w87-noto-hero__sub"><?php echo esc_html( $w87_core_heroes[ $w87_core_tab ][0] ); ?></p>
					<p class="w87-noto-hero__list"><?php echo esc_html( $w87_core_heroes[ $w87_core_tab ][1] ); ?></p>
				</div>
				<p class="w87-noto-hero__tag"><?php esc_html_e( 'Build.', 'w87-core' ); ?><br><?php esc_html_e( 'Customize.', 'w87-core' ); ?><br><?php esc_html_e( 'Launch.', 'w87-core' ); ?></p>
			</header>

			<nav class="w87-noto-tabs w87-tema-tabs" aria-label="<?php esc_attr_e( 'W87 Tema', 'w87-core' ); ?>">
				<?php foreach ( Tema::tabs() as $w87_core_key => $w87_core_t ) : ?>
					<a class="w87-noto-tab<?php echo $w87_core_key === $w87_core_tab ? ' is-current' : ''; ?>" href="<?php echo esc_url( Tema::url( $w87_core_key ) ); ?>"<?php echo $w87_core_key === $w87_core_tab ? ' aria-current="page"' : ''; ?>>
						<?php echo $w87_core_icon( $w87_core_t[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span><?php echo esc_html( $w87_core_t[1] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php if ( isset( $w87_core_msgs[ $w87_core['notice'] ] ) ) : ?>
				<p class="w87-ws-flash" role="status"><?php echo esc_html( $w87_core_msgs[ $w87_core['notice'] ] ); ?></p>
			<?php elseif ( '' !== $w87_core_error ) : ?>
				<p class="w87-ws-flash is-bad" role="alert"><?php echo esc_html( $w87_core_error ); ?></p>
			<?php endif; ?>

			<?php if ( ! $w87_core_status['installed'] ) : ?>
				<section class="w87-noto-card w87-tema-missing">
					<h2><?php echo $w87_core_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Install the W87 Tema theme', 'w87-core' ); ?></h2>
					<p><?php esc_html_e( 'These screens manage the W87 Tema theme. Upload w87-tema.zip under Appearance > Themes > Add New > Upload Theme. Do not activate it there: preview it here first, then use Activate in Theme Settings.', 'w87-core' ); ?></p>
					<a class="w87-noto-btn is-primary" href="<?php echo esc_url( admin_url( 'theme-install.php?upload' ) ); ?>"><?php esc_html_e( 'Upload theme', 'w87-core' ); ?></a>
				</section>
			<?php else : ?>
				<?php require __DIR__ . '/parts/tema-' . $w87_core_tab . '.php'; ?>
			<?php endif; ?>
		</main>
	</div>

	<?php // The Universal Preview: one dialog for kits, templates, patterns, sections, headers, footers and settings. ?>
	<div class="w87-tema-pv" id="w87-tema-pv" role="dialog" aria-modal="true" aria-labelledby="w87-tema-pv-title" hidden>
		<div class="w87-tema-pv__bar">
			<strong id="w87-tema-pv-title"><?php esc_html_e( 'Preview', 'w87-core' ); ?></strong>
			<span class="w87-tema-pv__safe"><?php echo $w87_core_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Preview only. Your live site is not changed.', 'w87-core' ); ?></span>
			<div class="w87-tema-seg" role="group" aria-label="<?php esc_attr_e( 'Styling', 'w87-core' ); ?>">
				<button type="button" data-tema-look="noto" class="is-on"><?php esc_html_e( 'Noto branding', 'w87-core' ); ?></button>
				<button type="button" data-tema-look="original"><?php esc_html_e( 'Original design', 'w87-core' ); ?></button>
			</div>
			<div class="w87-tema-seg" role="group" aria-label="<?php esc_attr_e( 'Device', 'w87-core' ); ?>">
				<button type="button" data-tema-device="desktop" class="is-on"><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Desktop', 'w87-core' ); ?></span></button>
				<button type="button" data-tema-device="tablet"><?php echo $w87_core_icon( 'tablet' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Tablet', 'w87-core' ); ?></span></button>
				<button type="button" data-tema-device="mobile"><?php echo $w87_core_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Mobile', 'w87-core' ); ?></span></button>
			</div>
			<a class="w87-tema-icon-btn" data-tema-open href="#" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Open in a new tab', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Open in a new tab', 'w87-core' ); ?></span></a>
			<button type="button" class="w87-tema-icon-btn" data-tema-close title="<?php esc_attr_e( 'Close preview', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Close preview', 'w87-core' ); ?></span></button>
		</div>
		<div class="w87-tema-pv__stage" data-tema-stage></div>
	</div>
</div>
