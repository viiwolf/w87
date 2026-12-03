<?php
/**
 * W87 Noto screen. Built to Vincent's Noto mockup (3 Dec 2026).
 *
 * @package W87Core
 *
 * @var array $w87_core Data from Admin\Noto::render().
 */

use W87\Core\Admin\Noto;
use W87\Core\Noto\Brands;
use W87\Core\Tokens;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_icon   = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_tab    = $w87_core['tab'];
$w87_core_all    = $w87_core['all'];
$w87_core_brand  = $w87_core['active'];
$w87_core_croles = Noto::roles();
$w87_core_slots  = Noto::slots();
$w87_core_tabs   = array(
	'brand'      => array( 'pen', __( 'Brand', 'w87-core' ) ),
	'colors'     => array( 'brush', __( 'Colors', 'w87-core' ) ),
	'typography' => array( 'page', __( 'Typography', 'w87-core' ) ),
	'assets'     => array( 'image', __( 'Assets', 'w87-core' ) ),
	'components' => array( 'layers', __( 'Components', 'w87-core' ) ),
	'templates'  => array( 'grid', __( 'Templates', 'w87-core' ) ),
	'themes'     => array( 'monitor', __( 'Themes', 'w87-core' ) ),
	'export'     => array( 'upload', __( 'Export', 'w87-core' ) ),
);
$w87_core_msgs   = array(
	'saved'     => __( 'Brand saved.', 'w87-core' ),
	'reset'     => __( 'Colours reset to the W87 palette.', 'w87-core' ),
	'created'   => __( 'Brand added.', 'w87-core' ),
	'activated' => __( 'Active brand changed. Every W87 screen now uses its colours.', 'w87-core' ),
	'deleted'   => __( 'Brand deleted. Its logos are still in the Media Library.', 'w87-core' ),
);
$w87_core_error  = 'error' === $w87_core['notice'] ? (string) get_transient( 'w87_noto_err_' . get_current_user_id() ) : '';
$w87_core_img    = static function ( $att, $size = 'medium' ) {
	$url = $att ? wp_get_attachment_image_url( (int) $att, $size ) : '';
	return $url ? $url : '';
};
$w87_core_form   = static function ( $what, $brand, $back ) {
	wp_nonce_field( Noto::ACTION );
	echo '<input type="hidden" name="action" value="' . esc_attr( Noto::ACTION ) . '">';
	echo '<input type="hidden" name="do" value="' . esc_attr( $what ) . '">';
	echo '<input type="hidden" name="brand" value="' . esc_attr( $brand ) . '">';
	echo '<input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
};
$w87_core_post   = admin_url( 'admin-post.php' );
$w87_core_banner = $w87_core_img( $w87_core_brand['logos']['banner'], 'large' );
if ( '' === $w87_core_banner ) {
	$w87_core_banner = $w87_core_img( $w87_core_brand['logos']['dark'], 'large' );
}
if ( '' === $w87_core_banner ) {
	$w87_core_banner = $w87_core_img( $w87_core_brand['logos']['primary'], 'large' );
}
$w87_core_soon = static function ( $title, $text ) {
	echo '<div class="w87-noto-empty"><strong>' . esc_html( $title ) . '</strong><p>' . esc_html( $text ) . '</p></div>';
};
?>
<div class="w87-core-app w87-cc w87-ws w87-noto" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="noto">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<header class="w87-noto-hero">
				<span class="w87-noto-hero__icon"><?php echo $w87_core_icon( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
				<div class="w87-noto-hero__text">
					<h1>W87 <span>Noto</span></h1>
					<p class="w87-noto-hero__sub"><?php esc_html_e( 'Branding & Design System', 'w87-core' ); ?></p>
					<p class="w87-noto-hero__list"><?php esc_html_e( 'Brand Identity', 'w87-core' ); ?> <i>•</i> <?php esc_html_e( 'Styles', 'w87-core' ); ?> <i>•</i> <?php esc_html_e( 'Assets', 'w87-core' ); ?> <i>•</i> <?php esc_html_e( 'Templates', 'w87-core' ); ?> <i>•</i> <?php esc_html_e( 'Site Themes', 'w87-core' ); ?></p>
				</div>
				<p class="w87-noto-hero__tag"><?php esc_html_e( 'Brand.', 'w87-core' ); ?><br><?php esc_html_e( 'Design.', 'w87-core' ); ?><br><?php esc_html_e( 'Standardize.', 'w87-core' ); ?></p>
			</header>

			<nav class="w87-noto-tabs" aria-label="<?php esc_attr_e( 'W87 Noto', 'w87-core' ); ?>">
				<?php foreach ( $w87_core_tabs as $w87_core_key => $w87_core_t ) : ?>
					<a class="w87-noto-tab<?php echo $w87_core_key === $w87_core_tab ? ' is-current' : ''; ?>" href="<?php echo esc_url( Noto::url( $w87_core_key ) ); ?>"<?php echo $w87_core_key === $w87_core_tab ? ' aria-current="page"' : ''; ?>>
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

			<?php if ( 'brand' === $w87_core_tab ) : ?>
				<div class="w87-noto-grid">
					<section class="w87-noto-card w87-noto-active">
						<header><h2><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Active Brand', 'w87-core' ); ?></h2>
							<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-noto-switch" data-noto-autosubmit>
								<?php $w87_core_form( 'activate', '', 'brand' ); ?>
								<label class="screen-reader-text" for="w87-noto-active"><?php esc_html_e( 'Active brand', 'w87-core' ); ?></label>
								<select id="w87-noto-active" name="brand" class="w87-noto-select">
									<?php foreach ( $w87_core_all['brands'] as $w87_core_b ) : ?>
										<option value="<?php echo esc_attr( $w87_core_b['id'] ); ?>" <?php selected( $w87_core_b['id'], $w87_core_all['active'] ); ?>><?php echo esc_html( $w87_core_b['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<noscript><button type="submit" class="w87-noto-btn"><?php esc_html_e( 'Switch', 'w87-core' ); ?></button></noscript>
							</form>
						</header>
						<div class="w87-noto-banner">
							<?php if ( '' !== $w87_core_banner ) : ?>
								<img src="<?php echo esc_url( $w87_core_banner ); ?>" alt="<?php echo esc_attr( $w87_core_brand['name'] ); ?>">
							<?php else : ?>
								<strong><?php echo esc_html( $w87_core_brand['name'] ); ?></strong>
								<small><?php esc_html_e( 'Add a logo or banner in Assets.', 'w87-core' ); ?></small>
							<?php endif; ?>
						</div>
						<div class="w87-noto-row">
							<a class="w87-noto-btn is-primary" href="<?php echo esc_url( Noto::url( 'assets' ) ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit Brand', 'w87-core' ); ?></a>
							<a class="w87-noto-btn" href="#w87-noto-brands"><?php echo $w87_core_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Manage Brands', 'w87-core' ); ?></a>
						</div>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'brush' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Brand Palette', 'w87-core' ); ?></h2><a class="w87-noto-more" href="<?php echo esc_url( Noto::url( 'colors' ) ); ?>"><?php esc_html_e( 'Edit Palette', 'w87-core' ); ?> →</a></header>
						<ul class="w87-noto-swatches">
							<?php foreach ( $w87_core_croles as $w87_core_role => $w87_core_label ) : ?>
								<li><span style="background:<?php echo esc_attr( $w87_core_brand['colors'][ $w87_core_role ] ); ?>"></span><b><?php echo esc_html( strtoupper( $w87_core_brand['colors'][ $w87_core_role ] ) ); ?></b><small><?php echo esc_html( $w87_core_label ); ?></small></li>
							<?php endforeach; ?>
						</ul>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Typography', 'w87-core' ); ?></h2><a class="w87-noto-more" href="<?php echo esc_url( Noto::url( 'typography' ) ); ?>"><?php esc_html_e( 'View', 'w87-core' ); ?> →</a></header>
						<ul class="w87-noto-fonts">
							<li><span class="aa">Aa</span><div><b>Jost</b><small>AaBbCcDdEeFfGg 0123456789</small></div><em><?php esc_html_e( 'Headings', 'w87-core' ); ?></em></li>
							<li><span class="aa is-light">Aa</span><div><b>Jost</b><small>AaBbCcDdEeFfGg 0123456789</small></div><em><?php esc_html_e( 'Body', 'w87-core' ); ?></em></li>
							<li><span class="aa is-num">12</span><div><b>Alata</b><small>0123456789 $ % +</small></div><em><?php esc_html_e( 'Numbers', 'w87-core' ); ?></em></li>
						</ul>
						<p class="w87-noto-note"><?php esc_html_e( 'Jost for text, Alata for numbers. Both are served from this site.', 'w87-core' ); ?></p>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Brand Assets', 'w87-core' ); ?></h2><a class="w87-noto-more" href="<?php echo esc_url( $w87_core['medi'] ); ?>"><?php esc_html_e( 'View All', 'w87-core' ); ?> →</a></header>
						<div class="w87-noto-tiles">
							<?php
							$w87_core_assets = array(
								array( 'cards', __( 'Logos', 'w87-core' ), $w87_core['logos'], Noto::url( 'assets' ) ),
								array( 'image', __( 'Images', 'w87-core' ), $w87_core['counts']['image'], $w87_core['medi'] ),
								array( 'video', __( 'Videos', 'w87-core' ), $w87_core['counts']['video'], $w87_core['medi'] ),
								array( 'music', __( 'Audio', 'w87-core' ), $w87_core['counts']['audio'], $w87_core['medi'] ),
								array( 'folder', __( 'Folder', 'w87-core' ), null, $w87_core['medi'] ),
							);
							foreach ( $w87_core_assets as $w87_core_a ) :
								?>
								<a class="w87-noto-tile" href="<?php echo esc_url( $w87_core_a[3] ); ?>"><?php echo $w87_core_icon( $w87_core_a[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b<?php echo null === $w87_core_a[2] ? ' class="is-word"' : ''; ?>><?php echo null === $w87_core_a[2] ? esc_html__( 'Open', 'w87-core' ) : esc_html( number_format_i18n( (int) $w87_core_a[2] ) ); ?></b><span><?php echo esc_html( $w87_core_a[1] ); ?></span></a>
							<?php endforeach; ?>
						</div>
						<?php if ( ! $w87_core_brand['folder'] ) : ?>
							<p class="w87-noto-note"><?php esc_html_e( 'Choose a Medi folder for this brand in Assets to count its images, videos and audio.', 'w87-core' ); ?></p>
						<?php endif; ?>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Style Kits', 'w87-core' ); ?></h2><a class="w87-noto-more" href="<?php echo esc_url( Noto::url( 'themes' ) ); ?>"><?php esc_html_e( 'All Kits', 'w87-core' ); ?> →</a></header>
						<div class="w87-noto-kits">
							<div class="w87-noto-kit is-on"><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b><?php esc_html_e( 'W87 Core', 'w87-core' ); ?></b><small><?php esc_html_e( 'Default system · in use', 'w87-core' ); ?></small></div>
							<div class="w87-noto-kit is-soon"><b><?php esc_html_e( 'More kits', 'w87-core' ); ?></b><small><?php esc_html_e( 'Arrive with W87 Tema', 'w87-core' ); ?></small></div>
						</div>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'zap' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Quick Actions', 'w87-core' ); ?></h2></header>
						<div class="w87-noto-tiles is-actions">
							<a class="w87-noto-tile" href="#w87-noto-brands"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'New Brand', 'w87-core' ); ?></span></a>
							<a class="w87-noto-tile" href="<?php echo esc_url( $w87_core['medi'] ); ?>"><?php echo $w87_core_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Import Assets', 'w87-core' ); ?></span></a>
							<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'export', $w87_core_brand['id'], 'brand' ); ?><button type="submit" class="w87-noto-tile"><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Export Kit', 'w87-core' ); ?></span></button></form>
							<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'duplicate', $w87_core_brand['id'], 'brand' ); ?><button type="submit" class="w87-noto-tile"><?php echo $w87_core_icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Duplicate', 'w87-core' ); ?></span></button></form>
						</div>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Templates', 'w87-core' ); ?></h2></header>
						<?php $w87_core_soon( __( 'No templates yet', 'w87-core' ), __( 'Page and section templates arrive with W87 Tema and Viza, built from this brand.', 'w87-core' ) ); ?>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Theme Presets', 'w87-core' ); ?></h2></header>
						<?php $w87_core_soon( __( 'No theme presets yet', 'w87-core' ), __( 'Site theme presets arrive with W87 Tema. They will take their colours and logos from Noto.', 'w87-core' ) ); ?>
					</section>

					<section class="w87-noto-card">
						<header><h2><?php echo $w87_core_icon( 'chart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'System Overview', 'w87-core' ); ?></h2></header>
						<div class="w87-noto-tiles is-stats">
							<div class="w87-noto-tile"><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b><?php echo esc_html( number_format_i18n( count( $w87_core_all['brands'] ) ) ); ?></b><span><?php echo esc_html( _n( 'Brand', 'Brands', count( $w87_core_all['brands'] ), 'w87-core' ) ); ?></span></div>
							<div class="w87-noto-tile"><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b><?php echo esc_html( number_format_i18n( (int) $w87_core['assets'] ) ); ?></b><span><?php esc_html_e( 'Brand assets', 'w87-core' ); ?></span></div>
							<div class="w87-noto-tile"><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b>0</b><span><?php esc_html_e( 'Templates', 'w87-core' ); ?></span></div>
							<div class="w87-noto-tile"><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b>1</b><span><?php esc_html_e( 'Style kit', 'w87-core' ); ?></span></div>
						</div>
					</section>
				</div>

				<section class="w87-noto-card w87-noto-brands" id="w87-noto-brands">
					<header><h2><?php echo $w87_core_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Manage Brands', 'w87-core' ); ?></h2></header>
					<ul class="w87-noto-list">
						<?php foreach ( $w87_core_all['brands'] as $w87_core_b ) : ?>
							<?php $w87_core_is = $w87_core_b['id'] === $w87_core_all['active']; ?>
							<li>
								<span class="w87-noto-dots">
								<?php
								foreach ( array( 'primary', 'secondary', 'accent', 'deep' ) as $w87_core_r ) :
									?>
									<i style="background:<?php echo esc_attr( $w87_core_b['colors'][ $w87_core_r ] ); ?>"></i><?php endforeach; ?></span>
								<b><?php echo esc_html( $w87_core_b['name'] ); ?></b>
								<?php if ( $w87_core_is ) : ?>
									<em class="w87-noto-chip is-good"><?php esc_html_e( 'Active', 'w87-core' ); ?></em>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'activate', $w87_core_b['id'], 'brand' ); ?><button type="submit" class="w87-noto-btn is-sm"><?php esc_html_e( 'Make active', 'w87-core' ); ?></button></form>
									<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" data-noto-confirm><?php $w87_core_form( 'delete', $w87_core_b['id'], 'brand' ); ?><button type="submit" class="w87-noto-btn is-sm is-danger"><?php esc_html_e( 'Delete', 'w87-core' ); ?></button></form>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-noto-new">
						<?php $w87_core_form( 'create', '', 'brand' ); ?>
						<label for="w87-noto-new"><?php esc_html_e( 'New brand', 'w87-core' ); ?></label>
						<input id="w87-noto-new" type="text" name="name" maxlength="60" required placeholder="<?php esc_attr_e( 'Client or product name', 'w87-core' ); ?>">
						<button type="submit" class="w87-noto-btn is-primary"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Add brand', 'w87-core' ); ?></button>
					</form>
					<p class="w87-noto-note"><?php esc_html_e( 'A new brand starts with the W87 palette and no logos. Only the active brand colours the W87 screens on this site.', 'w87-core' ); ?></p>
				</section>

			<?php elseif ( 'colors' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'brush' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( sprintf( /* translators: %s: brand name */ __( 'Colors · %s', 'w87-core' ), $w87_core_brand['name'] ) ); ?></h2></header>
					<p class="w87-noto-note"><?php esc_html_e( 'Five colours drive every W87 screen, plus an optional Highlight for badges and special accents. Each one shows the most readable text colour on it and its contrast ratio (4.5 : 1 or more passes for all text).', 'w87-core' ); ?></p>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
						<?php $w87_core_form( 'save', $w87_core_brand['id'], 'colors' ); ?>
						<div class="w87-noto-colors">
							<?php foreach ( $w87_core_croles as $w87_core_role => $w87_core_label ) : ?>
								<?php
								$w87_core_hex = $w87_core_brand['colors'][ $w87_core_role ];
								$w87_core_rd  = Brands::readable( $w87_core_hex );
								?>
								<div class="w87-noto-color">
									<label class="w87-noto-color__sw" style="background:<?php echo esc_attr( $w87_core_hex ); ?>">
										<span class="screen-reader-text"><?php echo esc_html( $w87_core_label ); ?></span>
										<input type="color" value="<?php echo esc_attr( $w87_core_hex ); ?>" data-noto-color="<?php echo esc_attr( $w87_core_role ); ?>">
									</label>
									<div>
										<b><?php echo esc_html( $w87_core_label ); ?></b>
										<input type="text" class="w87-noto-hex" name="colors[<?php echo esc_attr( $w87_core_role ); ?>]" value="<?php echo esc_attr( strtoupper( $w87_core_hex ) ); ?>" pattern="#[0-9A-Fa-f]{6}" maxlength="7" data-noto-hex="<?php echo esc_attr( $w87_core_role ); ?>" aria-label="<?php echo esc_attr( $w87_core_label ); ?>">
										<small class="is-<?php echo esc_attr( $w87_core_rd['grade'] ); ?>">
											<?php
											$w87_core_txt = '#ffffff' === $w87_core_rd['text'] ? __( 'White text', 'w87-core' ) : __( 'Navy text', 'w87-core' );
											$w87_core_g   = array(
												'aa'    => __( 'passes', 'w87-core' ),
												'large' => __( 'large text only', 'w87-core' ),
												'fail'  => __( 'too low for text', 'w87-core' ),
											);
											echo esc_html( sprintf( '%1$s: %2$s : 1 · %3$s', $w87_core_txt, number_format_i18n( $w87_core_rd['ratio'], 1 ), $w87_core_g[ $w87_core_rd['grade'] ] ) );
											?>
										</small>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="w87-noto-grad" style="background:linear-gradient(90deg,<?php echo esc_attr( $w87_core_brand['colors']['primary'] ); ?>,<?php echo esc_attr( $w87_core_brand['colors']['accent'] ); ?>)"></div>
						<p class="w87-noto-note"><?php esc_html_e( 'Primary to Accent makes the button and highlight gradient. Deep is the dark base; Light is the page colour in light mode.', 'w87-core' ); ?></p>
						<div class="w87-noto-row">
							<button type="submit" class="w87-noto-btn is-primary"><?php esc_html_e( 'Save colours', 'w87-core' ); ?></button>
						</div>
					</form>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-noto-row">
						<?php $w87_core_form( 'reset_colors', $w87_core_brand['id'], 'colors' ); ?>
						<button type="submit" class="w87-noto-btn"><?php esc_html_e( 'Reset to the W87 palette', 'w87-core' ); ?></button>
					</form>
				</section>

			<?php elseif ( 'typography' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Typography', 'w87-core' ); ?></h2></header>
					<div class="w87-noto-specimen">
						<p class="is-display">Jost</p>
						<p class="is-h"><?php esc_html_e( 'Build. Manage. Create. Deliver.', 'w87-core' ); ?></p>
						<p class="is-body"><?php esc_html_e( 'The quick brown fox jumps over the lazy dog. 0123456789', 'w87-core' ); ?></p>
						<ul class="w87-noto-weights">
							<li style="font-weight:300">Light 300</li><li style="font-weight:400">Regular 400</li><li style="font-weight:500">Medium 500</li><li style="font-weight:600">Semibold 600</li><li style="font-weight:700">Bold 700</li>
						</ul>
					</div>
					<p class="w87-noto-note"><?php esc_html_e( 'W87 uses Jost for headings and body text and Alata for numbers (prices, stats, counters). Both are bundled with W87 Core and served from this site, so no font requests leave it.', 'w87-core' ); ?></p>
				</section>

			<?php elseif ( 'assets' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Brand and logos', 'w87-core' ); ?></h2></header>
					<p class="w87-noto-note"><?php esc_html_e( 'Pick logos from the Media Library. Noto uses them exactly as uploaded: it never crops, recolours or edits a logo.', 'w87-core' ); ?></p>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
						<?php $w87_core_form( 'save', $w87_core_brand['id'], 'assets' ); ?>
						<div class="w87-noto-fields">
							<label><span><?php esc_html_e( 'Brand name', 'w87-core' ); ?></span><input type="text" name="name" maxlength="60" value="<?php echo esc_attr( $w87_core_brand['name'] ); ?>" required></label>
							<label><span><?php esc_html_e( 'Medi folder for this brand', 'w87-core' ); ?></span>
								<select name="folder">
									<option value="0"><?php esc_html_e( 'None', 'w87-core' ); ?></option>
									<?php foreach ( $w87_core['folders'] as $w87_core_fid => $w87_core_fpath ) : ?>
										<option value="<?php echo esc_attr( $w87_core_fid ); ?>" <?php selected( $w87_core_fid, $w87_core_brand['folder'] ); ?>><?php echo esc_html( $w87_core_fpath ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						</div>
						<div class="w87-noto-logos">
							<?php foreach ( $w87_core_slots as $w87_core_slot => $w87_core_s ) : ?>
								<?php
								$w87_core_att = (int) $w87_core_brand['logos'][ $w87_core_slot ];
								$w87_core_src = $w87_core_img( $w87_core_att );
								?>
								<div class="w87-noto-logo" data-noto-slot>
									<div class="w87-noto-logo__pv is-<?php echo esc_attr( $w87_core_slot ); ?>" data-noto-preview>
									<?php
									if ( '' !== $w87_core_src ) :
										?>
										<img src="<?php echo esc_url( $w87_core_src ); ?>" alt=""><?php endif; ?></div>
									<b><?php echo esc_html( $w87_core_s[0] ); ?></b>
									<small><?php echo esc_html( $w87_core_s[1] ); ?></small>
									<small class="w87-noto-file" data-noto-file><?php echo $w87_core_att ? esc_html( wp_basename( (string) get_attached_file( $w87_core_att ) ) ) : esc_html__( 'No file chosen', 'w87-core' ); ?></small>
									<input type="hidden" name="logos[<?php echo esc_attr( $w87_core_slot ); ?>]" value="<?php echo esc_attr( $w87_core_att ); ?>" data-noto-input>
									<div class="w87-noto-row">
										<button type="button" class="w87-noto-btn is-sm" data-noto-pick><?php echo $w87_core_att ? esc_html__( 'Replace', 'w87-core' ) : esc_html__( 'Choose', 'w87-core' ); ?></button>
										<button type="button" class="w87-noto-link" data-noto-clear<?php echo $w87_core_att ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'w87-core' ); ?></button>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="w87-noto-row">
							<button type="submit" class="w87-noto-btn is-primary"><?php esc_html_e( 'Save brand', 'w87-core' ); ?></button>
							<a class="w87-noto-btn" href="<?php echo esc_url( $w87_core['medi'] ); ?>"><?php esc_html_e( 'Open in Medi', 'w87-core' ); ?></a>
						</div>
					</form>
				</section>

			<?php elseif ( 'components' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Components', 'w87-core' ); ?></h2></header>
					<div class="w87-noto-comp">
						<span class="w87-noto-btn is-primary"><?php esc_html_e( 'Primary button', 'w87-core' ); ?></span>
						<span class="w87-noto-btn"><?php esc_html_e( 'Secondary button', 'w87-core' ); ?></span>
						<em class="w87-noto-chip is-good"><?php esc_html_e( 'Success', 'w87-core' ); ?></em>
						<em class="w87-noto-chip"><?php esc_html_e( 'Neutral', 'w87-core' ); ?></em>
						<span class="w87-noto-switchdemo" aria-hidden="true"><i></i></span>
					</div>
					<p class="w87-noto-note"><?php esc_html_e( 'These are the shared W87 Core components every admin screen already uses, in the active brand colours. Front-end blocks arrive with W87 Viza.', 'w87-core' ); ?></p>
				</section>

			<?php elseif ( 'templates' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Templates', 'w87-core' ); ?></h2></header>
					<?php $w87_core_soon( __( 'No templates yet', 'w87-core' ), __( 'Page and section templates arrive with W87 Tema and Viza. They will be built from the active brand, so a brand change updates them all.', 'w87-core' ) ); ?>
				</section>

			<?php elseif ( 'themes' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Style Kits and Theme Presets', 'w87-core' ); ?></h2></header>
					<div class="w87-noto-kits">
						<div class="w87-noto-kit is-on"><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b><?php esc_html_e( 'W87 Core', 'w87-core' ); ?></b><small><?php esc_html_e( 'Default system · in use on every W87 admin screen', 'w87-core' ); ?></small></div>
					</div>
					<?php $w87_core_soon( __( 'More kits and site theme presets', 'w87-core' ), __( 'They arrive with W87 Tema, the W87 block theme, and take their colours, type and logos from Noto.', 'w87-core' ) ); ?>
				</section>

			<?php elseif ( 'export' === $w87_core_tab ) : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Export', 'w87-core' ); ?></h2></header>
					<p class="w87-noto-note"><?php esc_html_e( 'A brand kit is a small JSON file with the brand name, its five colours, the typeface and the addresses of its logos. No passwords, keys or customer data.', 'w87-core' ); ?></p>
					<ul class="w87-noto-list">
						<?php foreach ( $w87_core_all['brands'] as $w87_core_b ) : ?>
							<li>
								<span class="w87-noto-dots">
								<?php
								foreach ( array( 'primary', 'secondary', 'accent', 'deep' ) as $w87_core_r ) :
									?>
									<i style="background:<?php echo esc_attr( $w87_core_b['colors'][ $w87_core_r ] ); ?>"></i><?php endforeach; ?></span>
								<b><?php echo esc_html( $w87_core_b['name'] ); ?></b>
								<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'export', $w87_core_b['id'], 'export' ); ?><button type="submit" class="w87-noto-btn is-sm"><?php esc_html_e( 'Download kit', 'w87-core' ); ?></button></form>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="w87-noto-note"><?php esc_html_e( 'To move every W87 setting to another site, use W87 Core > Settings > Backup > Export.', 'w87-core' ); ?></p>
				</section>

			<?php else : ?>
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Settings', 'w87-core' ); ?></h2></header>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-noto-fields">
						<?php $w87_core_form( 'settings', $w87_core_brand['id'], 'settings' ); ?>
						<label><span><?php esc_html_e( 'Appearance of W87 screens', 'w87-core' ); ?></span>
							<select name="appearance">
								<option value="auto" <?php selected( $w87_core['look'], 'auto' ); ?>><?php esc_html_e( 'Auto (follow the device)', 'w87-core' ); ?></option>
								<option value="light" <?php selected( in_array( $w87_core['look'], array( '', 'light' ), true ) ); ?>><?php esc_html_e( 'Light', 'w87-core' ); ?></option>
								<option value="dark" <?php selected( $w87_core['look'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'w87-core' ); ?></option>
							</select>
						</label>
						<?php $w87_core_fav = (int) $w87_core_brand['logos']['favicon']; ?>
						<label class="w87-noto-check"><input type="checkbox" name="site_icon" value="1" <?php disabled( ! $w87_core_fav ); ?> <?php checked( $w87_core_fav && $w87_core_fav === (int) $w87_core['icon'] ); ?>>
							<span><?php esc_html_e( 'Use the brand favicon as the browser tab icon (WordPress Site Icon)', 'w87-core' ); ?>
							<?php
							if ( ! $w87_core_fav ) :
								?>
								<small><?php esc_html_e( 'Choose a favicon in Assets first.', 'w87-core' ); ?></small><?php endif; ?></span>
						</label>
						<div class="w87-noto-row"><button type="submit" class="w87-noto-btn is-primary"><?php esc_html_e( 'Save settings', 'w87-core' ); ?></button></div>
					</form>
					<p class="w87-noto-note"><?php esc_html_e( 'Noto saves the active brand into the W87 Site Profile. Lumi and Sona read it through W87 Core, and keep their own colours on sites without Core.', 'w87-core' ); ?></p>
				</section>
			<?php endif; ?>
		</main>
	</div>
</div>
