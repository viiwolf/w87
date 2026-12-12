<?php
/**
 * W87 Tema > Theme Settings. Branding is shown from Noto and edited there
 * (one source of truth); layout and component settings are Tema's own and
 * work as a draft until published.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Noto;
use W87\Core\Tema\Settings;

defined( 'ABSPATH' ) || exit;

$w87_core_s      = $w87_core['settings'];
$w87_core_ch     = Settings::choices();
$w87_core_b      = $w87_core['brand'];
$w87_core_logo   = $w87_core_b['logos']['primary'] ? $w87_core_b['logos']['primary'] : $w87_core_b['logos']['dark'];
$w87_core_logo   = $w87_core_logo ? (string) wp_get_attachment_image_url( $w87_core_logo, 'medium' ) : '';
$w87_core_fav    = $w87_core_b['logos']['favicon'] ? (string) wp_get_attachment_image_url( $w87_core_b['logos']['favicon'], 'thumbnail' ) : '';
$w87_core_active = $w87_core['status']['active'];
$w87_core_layout = array(
	'boxed'     => __( 'Boxed', 'w87-core' ),
	'wide'      => __( 'Wide', 'w87-core' ),
	'full'      => __( 'Full Width', 'w87-core' ),
	'container' => __( 'Container', 'w87-core' ),
);
$w87_core_comp   = array(
	'buttons' => array( __( 'Button style', 'w87-core' ), __( 'Gradient buttons with glow', 'w87-core' ) ),
	'cards'   => array( __( 'Card style', 'w87-core' ), __( 'Shadows and lift on hover', 'w87-core' ) ),
	'forms'   => array( __( 'Form style', 'w87-core' ), __( 'Rounded inputs with brand focus', 'w87-core' ) ),
	'badges'  => array( __( 'Badges & tags', 'w87-core' ), __( 'Pill labels in the brand colour', 'w87-core' ) ),
);
$w87_core_bel    = array(
	'logo'   => __( 'Use the Noto logo in the header', 'w87-core' ),
	'colors' => __( 'Apply Noto brand colours to templates', 'w87-core' ),
	'fonts'  => __( 'Use Jost typography site-wide', 'w87-core' ),
);
$w87_core_roles  = Noto::roles();
?>
<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-tema-settings" id="w87-tema-settings-form" data-tema-settings>
	<?php $w87_core_form( 'settings_draft', '', 'settings' ); ?>
	<div class="w87-tema-grid">
		<div class="w87-tema-col">
			<section class="w87-noto-card w87-tema-noto">
				<header>
					<h2><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Noto Branding', 'w87-core' ); ?> <small><?php esc_html_e( 'Tema uses your active Noto brand. Change it in Noto and every template follows.', 'w87-core' ); ?></small></h2>
					<span class="w87-tema-pill is-good"><?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $w87_core_b['name'] ); ?></span>
				</header>
				<div class="w87-tema-brand">
					<figure>
					<?php
					if ( '' !== $w87_core_logo ) :
						?>
						<img src="<?php echo esc_url( $w87_core_logo ); ?>" alt="">
						<?php
else :
	?>
						<span><?php esc_html_e( 'No logo yet', 'w87-core' ); ?></span><?php endif; ?><figcaption><?php esc_html_e( 'Brand logo', 'w87-core' ); ?></figcaption></figure>
					<figure class="is-fav">
					<?php
					if ( '' !== $w87_core_fav ) :
						?>
						<img src="<?php echo esc_url( $w87_core_fav ); ?>" alt="">
						<?php
else :
	?>
						<span>—</span><?php endif; ?><figcaption><?php esc_html_e( 'Favicon', 'w87-core' ); ?></figcaption></figure>
					<dl class="w87-tema-facts">
						<dt><?php esc_html_e( 'Site name', 'w87-core' ); ?></dt><dd><?php echo esc_html( get_bloginfo( 'name' ) ); ?></dd>
						<dt><?php esc_html_e( 'Tagline', 'w87-core' ); ?></dt><dd><?php echo esc_html( get_bloginfo( 'description' ) ); ?></dd>
					</dl>
				</div>
				<ul class="w87-noto-swatches">
					<?php foreach ( $w87_core_roles as $w87_core_role => $w87_core_label ) : ?>
						<li><span style="background:<?php echo esc_attr( $w87_core_b['colors'][ $w87_core_role ] ); ?>"></span><b><?php echo esc_html( strtoupper( $w87_core_b['colors'][ $w87_core_role ] ) ); ?></b><small><?php echo esc_html( $w87_core_label ); ?></small></li>
					<?php endforeach; ?>
				</ul>
				<div class="w87-tema-type">
					<span class="aa">Aa</span><p><b>Jost</b><small><?php esc_html_e( 'Headings, body and buttons', 'w87-core' ); ?></small></p>
					<span class="aa is-num">123</span><p><b>Alata</b><small><?php esc_html_e( 'Numbers and prices', 'w87-core' ); ?></small></p>
				</div>
				<div class="w87-tema-actions is-row">
					<a class="w87-noto-btn" href="<?php echo esc_url( Noto::url( 'brand' ) ); ?>"><?php esc_html_e( 'Edit brand in Noto', 'w87-core' ); ?> →</a>
					<a class="w87-noto-btn" href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>"><?php esc_html_e( 'Site name & tagline', 'w87-core' ); ?></a>
				</div>
			</section>

			<div class="w87-tema-trio">
				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Spacing & Layout', 'w87-core' ); ?></h2></header>
					<fieldset class="w87-tema-seg is-wide">
						<legend class="screen-reader-text"><?php esc_html_e( 'Layout', 'w87-core' ); ?></legend>
						<?php foreach ( $w87_core_layout as $w87_core_k => $w87_core_l ) : ?>
							<label><input type="radio" name="tema[layout]" value="<?php echo esc_attr( $w87_core_k ); ?>" <?php checked( $w87_core_s['layout'], $w87_core_k ); ?>><span><?php echo esc_html( $w87_core_l ); ?></span></label>
						<?php endforeach; ?>
					</fieldset>
					<?php
					foreach (
						array(
							'container' => __( 'Container width', 'w87-core' ),
							'spacing'   => __( 'Section spacing', 'w87-core' ),
							'radius'    => __( 'Corner radius', 'w87-core' ),
						) as $w87_core_k => $w87_core_l
					) :
						?>
						<label class="w87-tema-field"><span><?php echo esc_html( $w87_core_l ); ?></span>
							<select name="tema[<?php echo esc_attr( $w87_core_k ); ?>]" class="w87-noto-select">
								<?php foreach ( $w87_core_ch[ $w87_core_k ] as $w87_core_v ) : ?>
									<option value="<?php echo esc_attr( $w87_core_v ); ?>" <?php selected( $w87_core_s[ $w87_core_k ], $w87_core_v ); ?>><?php echo esc_html( $w87_core_v . ' px' ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endforeach; ?>
				</section>

				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Header', 'w87-core' ); ?></h2></header>
					<?php
					foreach (
						array(
							'header' => array(
								__( 'While scrolling', 'w87-core' ),
								array(
									'sticky' => __( 'Stays on top', 'w87-core' ),
									'static' => __( 'Scrolls away', 'w87-core' ),
								),
							),
							'menu'   => array(
								__( 'Phone menu', 'w87-core' ),
								array(
									'fullscreen' => __( 'Full screen', 'w87-core' ),
									'dropdown'   => __( 'Simple list', 'w87-core' ),
								),
							),
						) as $w87_core_k => $w87_core_set
					) :
						?>
						<span class="w87-tema-field"><span><?php echo esc_html( $w87_core_set[0] ); ?></span></span>
						<fieldset class="w87-tema-seg">
							<legend class="screen-reader-text"><?php echo esc_html( $w87_core_set[0] ); ?></legend>
							<?php foreach ( $w87_core_set[1] as $w87_core_v => $w87_core_l ) : ?>
								<label><input type="radio" name="tema[<?php echo esc_attr( $w87_core_k ); ?>]" value="<?php echo esc_attr( $w87_core_v ); ?>" <?php checked( $w87_core_s[ $w87_core_k ], $w87_core_v ); ?>><span><?php echo esc_html( $w87_core_l ); ?></span></label>
							<?php endforeach; ?>
						</fieldset>
					<?php endforeach; ?>
				</section>

				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Components', 'w87-core' ); ?></h2></header>
					<?php foreach ( $w87_core_comp as $w87_core_k => $w87_core_l ) : ?>
						<label class="w87-tema-toggle"><span><b><?php echo esc_html( $w87_core_l[0] ); ?></b><small><?php echo esc_html( $w87_core_l[1] ); ?></small></span><input type="checkbox" name="tema[components][<?php echo esc_attr( $w87_core_k ); ?>]" value="1" <?php checked( $w87_core_s['components'][ $w87_core_k ] ); ?>><i aria-hidden="true"></i></label>
					<?php endforeach; ?>
				</section>

				<section class="w87-noto-card">
					<header><h2><?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Brand Elements', 'w87-core' ); ?></h2></header>
					<?php foreach ( $w87_core_bel as $w87_core_k => $w87_core_l ) : ?>
						<label class="w87-tema-check"><input type="checkbox" name="tema[brand][<?php echo esc_attr( $w87_core_k ); ?>]" value="1" <?php checked( $w87_core_s['brand'][ $w87_core_k ] ); ?>><span><?php echo esc_html( $w87_core_l ); ?></span></label>
					<?php endforeach; ?>
				</section>
			</div>

			<section class="w87-noto-card w87-tema-contact">
				<header><h2><?php echo $w87_core_icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Site contact', 'w87-core' ); ?> <small><?php esc_html_e( 'Shown in Tema\'s footer and contact sections, and filled into every kit you apply. Leave it empty to hide it.', 'w87-core' ); ?></small></h2></header>
				<label class="w87-tema-field"><span><?php esc_html_e( 'Contact email', 'w87-core' ); ?></span>
					<input type="email" name="contact_email" value="<?php echo esc_attr( $w87_core['email'] ); ?>" placeholder="hello@yoursite.com" autocomplete="email">
				</label>
			</section>
		</div>

		<aside class="w87-noto-card w87-tema-col is-side">
			<header><h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?> <small><?php esc_html_e( 'Your theme and brand, with the settings on this screen.', 'w87-core' ); ?></small></h2></header>
			<div class="w87-tema-pane is-tall" data-tema-pane="<?php echo esc_attr( wp_json_encode( array( 'type' => 'site' ) ) ); ?>" data-tema-device="desktop" data-tema-controls data-tema-with-settings></div>
		</aside>
	</div>

	<section class="w87-tema-bar is-actions" id="w87-tema-activate">
		<button type="button" class="w87-tema-bar__btn" data-tema-preview-settings data-tema-title="<?php esc_attr_e( 'Theme settings preview', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Preview Changes', 'w87-core' ); ?></b><small><?php esc_html_e( 'See your changes in a full preview (not public).', 'w87-core' ); ?></small></span></button>
		<button type="submit" class="w87-tema-bar__btn"><?php echo $w87_core_icon( 'file' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Save Draft', 'w87-core' ); ?></b><small>
		<?php
		echo esc_html( $w87_core['has_draft'] ? __( 'A draft is saved. Visitors still see the published settings.', 'w87-core' ) : __( 'Save your settings without going live.', 'w87-core' ) );
		?>
		</small></span></button>
		<?php if ( $w87_core_active ) : ?>
			<button type="submit" class="w87-tema-bar__btn is-go" name="do" value="settings_publish"><?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Publish Settings', 'w87-core' ); ?></b><small><?php esc_html_e( 'Apply to your live website. You can undo it.', 'w87-core' ); ?></small></span></button>
		<?php else : ?>
			<button type="button" class="w87-tema-bar__btn is-go" data-tema-activate><?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Activate Theme', 'w87-core' ); ?></b><small><?php esc_html_e( 'Publish and apply to your website.', 'w87-core' ); ?></small></span></button>
		<?php endif; ?>
	</section>
</form>

<?php if ( ! $w87_core_active ) : ?>
	<div class="w87-tema-dialog" id="w87-tema-activate-dialog" role="dialog" aria-modal="true" aria-labelledby="w87-tema-act-title" hidden>
		<div class="w87-tema-dialog__box">
			<button type="button" class="w87-tema-icon-btn" data-tema-dialog-close><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Cancel', 'w87-core' ); ?></span></button>
			<h2 id="w87-tema-act-title"><?php echo $w87_core_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Activate W87 Tema?', 'w87-core' ); ?></h2>
			<p>
				<?php
				/* translators: %s: current theme name. */
				echo esc_html( sprintf( __( 'This switches your live website from %s to W87 Tema, with your Noto branding and these settings. Save the draft first if you changed anything on this screen.', 'w87-core' ), $w87_core['theme']->get( 'Name' ) ) );
				?>
			</p>
			<ul class="w87-tema-checks">
				<li><?php esc_html_e( 'Visitors will see the new design right away', 'w87-core' ); ?></li>
				<li><?php esc_html_e( 'A restore point is created first', 'w87-core' ); ?></li>
				<li><?php esc_html_e( 'You can switch back any time from Tema > Overview', 'w87-core' ); ?></li>
				<li><?php esc_html_e( 'Your pages, posts and media are not changed', 'w87-core' ); ?></li>
			</ul>
			<div class="w87-tema-actions is-row">
				<button type="button" class="w87-noto-btn" data-tema-dialog-close><?php esc_html_e( 'Cancel', 'w87-core' ); ?></button>
				<button type="submit" form="w87-tema-settings-form" name="do" value="activate" class="w87-noto-btn is-green"><?php esc_html_e( 'Activate Theme', 'w87-core' ); ?></button>
			</div>
		</div>
	</div>
<?php endif; ?>
