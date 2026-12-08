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
	<section class="w87-noto-card w87-set-card">
		<?php
		$w87_core_profile = \W87\Core\Plugin::instance()->profile()->get();
		$w87_core_tpls    = \W87\Core\ClientCenter::templates();
		$w87_core_tpl     = \W87\Core\ClientCenter::chosen( $w87_core_profile, array_keys( $w87_core_tpls ) );
		$w87_core_gd      = \W87\Core\ClientCenter::sanitize( isset( $w87_core_profile['client']['guided'] ) ? $w87_core_profile['client']['guided'] : array() );
		$w87_core_def     = \W87\Core\ClientCenter::default_text();
		?>
		<header><h2><?php echo $w87_core_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Client Command Center', 'w87-core' ); ?></h2></header>
		<p><?php esc_html_e( 'What site owners and editors see when they open the Command Center. Saved in the site profile: Settings > Backup can export it, and restore the version from before this save.', 'w87-core' ); ?></p>
		<?php if ( isset( $_GET['w87_notice'] ) && 'cc-saved' === $_GET['w87_notice'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
			<p class="w87-ws-flash is-good" role="status"><?php esc_html_e( 'Client Command Center saved. The previous profile is kept under Settings > Backup.', 'w87-core' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( \W87\Core\ClientCenter::ACTION ); ?>">
			<?php wp_nonce_field( \W87\Core\ClientCenter::ACTION ); ?>
			<fieldset class="w87-set-rows">
				<legend><?php esc_html_e( 'Template', 'w87-core' ); ?></legend>
				<?php foreach ( $w87_core_tpls as $w87_core_id => $w87_core_t ) : ?>
					<label>
						<input type="radio" name="w87_cc[template]" value="<?php echo esc_attr( $w87_core_id ); ?>" <?php checked( $w87_core_tpl, $w87_core_id ); ?>>
						<strong><?php echo esc_html( $w87_core_t['label'] ); ?></strong>
						<small><?php echo esc_html( 'v' . $w87_core_t['version'] . ' · ' . $w87_core_t['description'] ); ?></small>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<fieldset class="w87-set-rows">
				<legend><?php esc_html_e( 'Guided: show these parts', 'w87-core' ); ?></legend>
				<?php
				foreach ( array(
					'hero'     => __( 'Welcome banner', 'w87-core' ),
					'actions'  => __( 'Quick actions', 'w87-core' ),
					'guide'    => __( 'Page management guide', 'w87-core' ),
					'overview' => __( 'Website overview', 'w87-core' ),
					'tip'      => __( 'Tip', 'w87-core' ),
				) as $w87_core_w => $w87_core_wl ) :
					?>
					<label>
						<input type="checkbox" class="w87-cc-show" value="<?php echo esc_attr( $w87_core_w ); ?>" <?php checked( ! in_array( $w87_core_w, $w87_core_gd['hidden'], true ) ); ?> onchange="this.nextElementSibling.disabled=this.checked">
						<input type="hidden" name="w87_cc[hidden][]" value="<?php echo esc_attr( $w87_core_w ); ?>" <?php disabled( ! in_array( $w87_core_w, $w87_core_gd['hidden'], true ) ); ?>>
						<?php echo esc_html( $w87_core_wl ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<?php
			foreach ( array(
				'eyebrow'   => array( __( 'Banner label', 'w87-core' ), false ),
				'title'     => array( __( 'Banner title', 'w87-core' ), false ),
				'intro'     => array( __( 'Banner text', 'w87-core' ), true ),
				'tagline'   => array( __( 'Line under the logo (empty: the site tagline)', 'w87-core' ), false ),
				'important' => array( __( 'Important note', 'w87-core' ), true ),
				'tip_title' => array( __( 'Tip title (empty: "Before editing" and your main content)', 'w87-core' ), false ),
				'tip_text'  => array( __( 'Tip text', 'w87-core' ), true ),
			) as $w87_core_key => $w87_core_f ) :
				$w87_core_fid = 'w87-cc-' . $w87_core_key;
				$w87_core_ph  = $w87_core_def[ $w87_core_key ];
				?>
				<p class="w87-set-field">
					<label for="<?php echo esc_attr( $w87_core_fid ); ?>"><?php echo esc_html( $w87_core_f[0] ); ?></label>
					<?php if ( $w87_core_f[1] ) : ?>
						<textarea id="<?php echo esc_attr( $w87_core_fid ); ?>" class="w87-set-text" name="w87_cc[text][<?php echo esc_attr( $w87_core_key ); ?>]" rows="2" placeholder="<?php echo esc_attr( $w87_core_ph ); ?>"><?php echo esc_textarea( $w87_core_gd['text'][ $w87_core_key ] ); ?></textarea>
					<?php else : ?>
						<input id="<?php echo esc_attr( $w87_core_fid ); ?>" class="w87-set-text" type="text" name="w87_cc[text][<?php echo esc_attr( $w87_core_key ); ?>]" value="<?php echo esc_attr( $w87_core_gd['text'][ $w87_core_key ] ); ?>" placeholder="<?php echo esc_attr( $w87_core_ph ); ?>">
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
			<p class="description"><?php esc_html_e( 'Empty fields use the W87 wording shown in grey. Quick actions follow this site\'s content; a profile import can set them per client.', 'w87-core' ); ?></p>
			<div class="w87-set-foot">
				<?php $w87_core_link( add_query_arg( 'w87_view', 'client', $w87_core['cc_url'] ), __( 'Preview the client view', 'w87-core' ) ); ?>
				<button type="submit" class="w87-noto-btn is-green"><?php esc_html_e( 'Save changes', 'w87-core' ); ?></button>
			</div>
		</form>
	</section>
</div>
