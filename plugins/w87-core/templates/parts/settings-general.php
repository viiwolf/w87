<?php
/**
 * Settings > General: start screen and appearance.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Redirects;

defined( 'ABSPATH' ) || exit;

$w87_core_opt = $w87_core['option'];
?>
<div class="w87-set-grid">
	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Start screen', 'w87-core' ); ?></h2></header>
		<div class="w87-set-flow" aria-hidden="true">
			<figure>
				<span class="w87-set-win is-wp"><i></i><b><em>W</em></b></span>
				<figcaption><?php esc_html_e( 'WordPress Dashboard', 'w87-core' ); ?></figcaption>
			</figure>
			<span class="w87-set-flow__arrow"><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
			<figure>
				<span class="w87-set-win is-cc"><i></i><b>W87</b></span>
				<figcaption><?php esc_html_e( 'W87 Command Center', 'w87-core' ); ?></figcaption>
			</figure>
		</div>
		<?php if ( $w87_core['killed'] ) : ?>
			<p class="w87-ws-flash is-bad"><?php esc_html_e( 'Redirects are switched off in wp-config.php (W87_CORE_DISABLE_REDIRECTS). These switches are saved but have no effect.', 'w87-core' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( $w87_core['group'] ); ?>
			<div class="w87-set-rows">
				<?php
				$w87_core_switch( $w87_core_opt . '[redirect_dashboard]', __( 'Open Command Center from Dashboard', 'w87-core' ), ! empty( $w87_core['settings']['redirect_dashboard'] ) );
				$w87_core_switch( $w87_core_opt . '[redirect_login]', __( 'Open Command Center after login', 'w87-core' ), ! empty( $w87_core['settings']['redirect_login'] ) );
				?>
			</div>
			<div class="w87-set-foot">
				<?php $w87_core_link( Redirects::native_dashboard_url(), __( 'Open WordPress Dashboard', 'w87-core' ) ); ?>
				<button type="submit" class="w87-noto-btn is-green"><?php esc_html_e( 'Save changes', 'w87-core' ); ?></button>
			</div>
		</form>
	</section>

	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Appearance', 'w87-core' ); ?></h2></header>
		<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
			<input type="hidden" name="action" value="w87_core_profile_appearance">
			<?php wp_nonce_field( 'w87_core_profile_appearance' ); ?>
			<fieldset class="w87-set-looks">
				<legend class="screen-reader-text"><?php esc_html_e( 'Appearance for every W87 screen', 'w87-core' ); ?></legend>
				<?php
				foreach ( array(
					'light' => array( __( 'Light', 'w87-core' ), __( 'Bright surfaces', 'w87-core' ) ),
					'dark'  => array( __( 'Dark', 'w87-core' ), __( 'Dim surfaces', 'w87-core' ) ),
					'auto'  => array( __( 'Auto', 'w87-core' ), __( 'Follows your device', 'w87-core' ) ),
				) as $w87_core_key => $w87_core_label ) :
					?>
					<label class="is-<?php echo esc_attr( $w87_core_key ); ?>">
						<input type="radio" name="w87_appearance" value="<?php echo esc_attr( $w87_core_key ); ?>" <?php checked( $w87_core['look'], $w87_core_key ); ?>>
						<span class="w87-set-win" aria-hidden="true"><i></i><b></b></span>
						<strong><?php echo esc_html( $w87_core_label[0] ); ?></strong>
						<small><?php echo esc_html( $w87_core_label[1] ); ?></small>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<div class="w87-set-rows">
				<?php $w87_core_switch( 'w87_wp_default', __( 'Use WordPress default appearance', 'w87-core' ), ! empty( $w87_core['settings']['wp_default'] ), __( 'For everyone: plain WordPress screens, with the Admin Shell off. W87 screens keep their design.', 'w87-core' ) ); ?>
			</div>
			<div class="w87-set-foot">
				<?php $w87_core_link( $w87_core['noto'], __( 'Edit branding in Noto', 'w87-core' ) ); ?>
				<button type="submit" class="w87-noto-btn is-green"><?php esc_html_e( 'Save changes', 'w87-core' ); ?></button>
			</div>
		</form>
	</section>
</div>
