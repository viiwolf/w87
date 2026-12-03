<?php
/**
 * Settings > Admin Shell: mode and switches. The brand belongs to W87 Noto.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="w87-set-grid">
	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Shell mode', 'w87-core' ); ?></h2></header>
		<?php if ( ! $w87_core['shell'] ) : ?>
			<p class="w87-set-note"><?php esc_html_e( 'The standalone Wolf1987 Command Center plugin is active, so the admin shell built into W87 Core stays off. Deactivate the standalone plugin to manage the shell here; its settings carry over.', 'w87-core' ); ?></p>
		<?php else : ?>
			<?php if ( ! empty( $w87_core['settings']['wp_default'] ) ) : ?>
				<p class="w87-ws-flash is-bad"><?php esc_html_e( 'The site uses the WordPress default appearance (General > Appearance), so the shell stays off whatever is chosen here.', 'w87-core' ); ?></p>
			<?php endif; ?>
			<?php $w87_core_mode = (string) w87cc_get( 'mode' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php settings_fields( 'w87cc_settings' ); ?>
				<fieldset class="w87-set-modes">
					<legend class="screen-reader-text"><?php esc_html_e( 'Shell mode', 'w87-core' ); ?></legend>
					<?php
					foreach ( array(
						'on'      => __( 'On for everyone', 'w87-core' ),
						'preview' => __( 'Preview only', 'w87-core' ),
						'off'     => __( 'Off', 'w87-core' ),
					) as $w87_core_key => $w87_core_label ) :
						?>
						<label><input type="radio" name="w87cc_settings[mode]" value="<?php echo esc_attr( $w87_core_key ); ?>" <?php checked( $w87_core_mode, $w87_core_key ); ?>><i aria-hidden="true"></i><span><?php echo esc_html( $w87_core_label ); ?></span></label>
					<?php endforeach; ?>
				</fieldset>
				<div class="w87-set-rows is-tight">
					<?php
					$w87_core_switch( 'w87cc_settings[hide_toolbar]', __( 'Hide WordPress toolbar', 'w87-core' ), (bool) w87cc_get( 'hide_toolbar' ) );
					$w87_core_switch( 'w87cc_settings[notice_inbox]', __( 'Gather notices behind the bell', 'w87-core' ), (bool) w87cc_get( 'notice_inbox' ) );
					$w87_core_switch( 'w87cc_settings[list_enhance]', __( 'Richer Pages and Posts lists', 'w87-core' ), (bool) w87cc_get( 'list_enhance' ) );
					$w87_core_switch( 'w87cc_settings[seo_column]', __( 'Basic SEO check', 'w87-core' ), (bool) w87cc_get( 'seo_column' ) );
					?>
				</div>
				<div class="w87-set-foot is-end">
					<button type="submit" class="w87-noto-btn is-green"><?php esc_html_e( 'Save changes', 'w87-core' ); ?></button>
				</div>
			</form>
		<?php endif; ?>
	</section>

	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Brand', 'w87-core' ); ?></h2></header>
		<div class="w87-set-brand">
			<span class="w87-set-brand__win" aria-hidden="true"><i></i><b><em></em>W87<s></s><s></s><s></s></b></span>
			<p><?php esc_html_e( 'Managed in W87 Noto', 'w87-core' ); ?></p>
			<?php $w87_core_link( $w87_core['noto'], __( 'Open Noto', 'w87-core' ) ); ?>
		</div>
	</section>
</div>
