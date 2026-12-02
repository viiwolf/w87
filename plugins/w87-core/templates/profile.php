<?php
/**
 * Site profile template.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from ProfileTools::render().
 */

use W87\Core\Profile\Schema;

defined( 'ABSPATH' ) || exit;

$w87_core_post       = admin_url( 'admin-post.php' );
$w87_core_pending    = is_array( $w87_core['pending'] ) ? $w87_core['pending'] : null;
$w87_core_notices    = array(
	'imported'   => array( 'success', __( 'The profile was imported. The previous profile is kept below so you can restore it.', 'w87-core' ) ),
	'restored'   => array( 'success', __( 'The previous profile was restored.', 'w87-core' ) ),
	'cancelled'  => array( 'info', __( 'The import was cancelled. Nothing changed.', 'w87-core' ) ),
	'failed'     => array( 'error', __( 'The import failed. Nothing changed.', 'w87-core' ) ),
	'nothing'    => array( 'warning', __( 'There was nothing to apply.', 'w87-core' ) ),
	'appearance' => array( 'success', __( 'Appearance saved.', 'w87-core' ) ),
);
$w87_core_appearance = isset( $w87_core['profile']['branding']['appearance'] ) ? Schema::appearance( $w87_core['profile']['branding']['appearance'] ) : '';
$w87_core_appearance = '' === $w87_core_appearance ? 'light' : $w87_core_appearance;
?>
<div class="wrap w87-core-profile">
	<h1><?php esc_html_e( 'W87 Site Profile', 'w87-core' ); ?></h1>
	<p><?php esc_html_e( 'One settings document for every W87 product on this site: modules, client view, brand colors and integrations. It never holds passwords, keys or customer data, and it does not include the redirect settings.', 'w87-core' ); ?></p>

	<?php if ( isset( $w87_core_notices[ $w87_core['notice'] ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $w87_core_notices[ $w87_core['notice'] ][0] ); ?> inline"><p><?php echo esc_html( $w87_core_notices[ $w87_core['notice'] ][1] ); ?></p></div>
	<?php endif; ?>

	<?php if ( $w87_core_pending ) : ?>
		<h2><?php esc_html_e( 'Check the import', 'w87-core' ); ?></h2>
		<?php if ( empty( $w87_core_pending['ok'] ) ) : ?>
			<div class="notice notice-error inline"><p><?php echo esc_html( $w87_core_pending['error'] ); ?></p></div>
		<?php else : ?>
			<?php foreach ( (array) $w87_core_pending['warnings'] as $w87_core_warning ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $w87_core_warning ); ?></p></div>
			<?php endforeach; ?>
			<?php if ( empty( $w87_core_pending['changes'] ) ) : ?>
				<p><?php esc_html_e( 'This file matches the current profile. Importing it changes nothing.', 'w87-core' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Setting', 'w87-core' ); ?></th><th><?php esc_html_e( 'Now', 'w87-core' ); ?></th><th><?php esc_html_e( 'After import', 'w87-core' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $w87_core_pending['changes'] as $w87_core_change ) : ?>
						<tr><td><code><?php echo esc_html( $w87_core_change['path'] ); ?></code></td><td><?php echo esc_html( '' === $w87_core_change['from'] ? '—' : $w87_core_change['from'] ); ?></td><td><?php echo esc_html( '' === $w87_core_change['to'] ? '—' : $w87_core_change['to'] ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" style="display:inline-block;margin-top:12px">
				<input type="hidden" name="action" value="w87_core_profile_apply">
				<?php wp_nonce_field( 'w87_core_profile_apply' ); ?>
				<?php submit_button( __( 'Import these settings', 'w87-core' ), 'primary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" style="display:inline-block;margin-top:12px">
			<input type="hidden" name="action" value="w87_core_profile_cancel">
			<?php wp_nonce_field( 'w87_core_profile_cancel' ); ?>
			<?php submit_button( __( 'Cancel', 'w87-core' ), 'secondary', 'submit', false ); ?>
		</form>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Appearance', 'w87-core' ); ?></h2>
	<p><?php esc_html_e( 'Light, Dark or Auto (follows each person\'s system setting) for every W87 screen on this site. W87 Noto takes this over when it ships.', 'w87-core' ); ?></p>
	<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
		<input type="hidden" name="action" value="w87_core_profile_appearance">
		<?php wp_nonce_field( 'w87_core_profile_appearance' ); ?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Appearance', 'w87-core' ); ?></legend>
			<?php
			foreach ( array(
				'light' => __( 'Light', 'w87-core' ),
				'dark'  => __( 'Dark', 'w87-core' ),
				'auto'  => __( 'Auto', 'w87-core' ),
			) as $w87_core_key => $w87_core_label ) :
				?>
				<label style="margin-right:16px"><input type="radio" name="w87_appearance" value="<?php echo esc_attr( $w87_core_key ); ?>" <?php checked( $w87_core_appearance, $w87_core_key ); ?>> <?php echo esc_html( $w87_core_label ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php submit_button( __( 'Save appearance', 'w87-core' ), 'primary', 'submit', false ); ?>
	</form>

	<h2><?php esc_html_e( 'Export', 'w87-core' ); ?></h2>
	<p>
		<?php
		/* translators: %d: schema version */
		echo esc_html( sprintf( __( 'Downloads the profile as a JSON file (profile schema %d).', 'w87-core' ), Schema::VERSION ) );
		?>
	</p>
	<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
		<input type="hidden" name="action" value="w87_core_profile_export">
		<?php wp_nonce_field( 'w87_core_profile_export' ); ?>
		<?php submit_button( __( 'Download profile', 'w87-core' ), 'secondary', 'submit', false ); ?>
	</form>

	<h2><?php esc_html_e( 'Import', 'w87-core' ); ?></h2>
	<p><?php esc_html_e( 'Choose a profile file or paste its contents. You will see every change before anything is saved.', 'w87-core' ); ?></p>
	<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="w87_core_profile_preview">
		<?php wp_nonce_field( 'w87_core_profile_preview' ); ?>
		<p><input type="file" name="w87_profile_file" accept="application/json,.json"></p>
		<p><textarea name="w87_profile_json" rows="6" class="large-text code" aria-label="<?php esc_attr_e( 'Profile JSON', 'w87-core' ); ?>"></textarea></p>
		<?php submit_button( __( 'Check file', 'w87-core' ), 'secondary', 'submit', false ); ?>
	</form>

	<?php if ( $w87_core['checkpoint'] ) : ?>
		<h2><?php esc_html_e( 'Undo the last import', 'w87-core' ); ?></h2>
		<p>
			<?php
			/* translators: %s: date and time */
			echo esc_html( sprintf( __( 'The profile from before the last import (saved %s UTC) can be put back.', 'w87-core' ), $w87_core['checkpoint']['saved'] ) );
			?>
		</p>
		<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
			<input type="hidden" name="action" value="w87_core_profile_restore">
			<?php wp_nonce_field( 'w87_core_profile_restore' ); ?>
			<?php submit_button( __( 'Restore previous profile', 'w87-core' ), 'secondary', 'submit', false ); ?>
		</form>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Current profile', 'w87-core' ); ?></h2>
	<table class="widefat striped">
		<tbody>
		<?php foreach ( Schema::flatten( $w87_core['profile'] ) as $w87_core_path => $w87_core_value ) : ?>
			<tr><td><code><?php echo esc_html( $w87_core_path ); ?></code></td><td><?php echo esc_html( '' === $w87_core_value ? '—' : $w87_core_value ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
