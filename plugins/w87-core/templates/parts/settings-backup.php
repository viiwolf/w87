<?php
/**
 * Settings > Backup: the W87 site profile (was W87 Core > Site Profile).
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

defined( 'ABSPATH' ) || exit;

$w87_core_pending = is_array( $w87_core['pending'] ) ? $w87_core['pending'] : null;
?>
<?php if ( $w87_core_pending ) : ?>
	<section class="w87-noto-card w87-set-card w87-set-block">
		<header><h2><?php echo $w87_core_icon( 'inspector' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Check the import', 'w87-core' ); ?></h2></header>
		<?php if ( empty( $w87_core_pending['ok'] ) ) : ?>
			<p class="w87-ws-flash is-bad"><?php echo esc_html( $w87_core_pending['error'] ); ?></p>
		<?php else : ?>
			<?php foreach ( (array) $w87_core_pending['warnings'] as $w87_core_warning ) : ?>
				<p class="w87-ws-flash is-bad"><?php echo esc_html( $w87_core_warning ); ?></p>
			<?php endforeach; ?>
			<?php if ( empty( $w87_core_pending['changes'] ) ) : ?>
				<p class="w87-set-note"><?php esc_html_e( 'This file matches the current profile. Importing it changes nothing.', 'w87-core' ); ?></p>
			<?php else : ?>
				<table class="w87-set-table">
					<thead><tr><th><?php esc_html_e( 'Setting', 'w87-core' ); ?></th><th><?php esc_html_e( 'Now', 'w87-core' ); ?></th><th><?php esc_html_e( 'After import', 'w87-core' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $w87_core_pending['changes'] as $w87_core_change ) : ?>
						<tr><td><code><?php echo esc_html( $w87_core_change['path'] ); ?></code></td><td><?php echo esc_html( '' === $w87_core_change['from'] ? '—' : $w87_core_change['from'] ); ?></td><td><?php echo esc_html( '' === $w87_core_change['to'] ? '—' : $w87_core_change['to'] ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>
		<div class="w87-set-save">
			<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
				<input type="hidden" name="action" value="w87_core_profile_cancel">
				<?php wp_nonce_field( 'w87_core_profile_cancel' ); ?>
				<button type="submit" class="w87-noto-btn"><?php esc_html_e( 'Cancel', 'w87-core' ); ?></button>
			</form>
			<?php if ( ! empty( $w87_core_pending['ok'] ) ) : ?>
				<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
					<input type="hidden" name="action" value="w87_core_profile_apply">
					<?php wp_nonce_field( 'w87_core_profile_apply' ); ?>
					<button type="submit" class="w87-noto-btn is-green"><?php esc_html_e( 'Import these settings', 'w87-core' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<div class="w87-set-grid is-backup">
	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Export site profile', 'w87-core' ); ?></h2></header>
		<div class="w87-set-export">
			<span class="w87-set-json" aria-hidden="true"><span><b>{ }</b><em>JSON</em></span><?php echo $w87_core_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
			<p><?php esc_html_e( 'Save your W87 settings as a JSON file', 'w87-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
				<input type="hidden" name="action" value="w87_core_profile_export">
				<?php wp_nonce_field( 'w87_core_profile_export' ); ?>
				<button type="submit" class="w87-noto-btn is-green w87-set-wide"><?php esc_html_e( 'Download profile', 'w87-core' ); ?></button>
			</form>
		</div>
	</section>

	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Import site profile', 'w87-core' ); ?></h2></header>
		<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" enctype="multipart/form-data" class="w87-set-import">
			<input type="hidden" name="action" value="w87_core_profile_preview">
			<?php wp_nonce_field( 'w87_core_profile_preview' ); ?>
			<label class="w87-set-file">
				<input type="file" name="w87_profile_file" accept="application/json,.json">
				<?php echo $w87_core_icon( 'clip' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<span data-empty="<?php esc_attr_e( 'Choose JSON file', 'w87-core' ); ?>"><?php esc_html_e( 'Choose JSON file', 'w87-core' ); ?></span>
			</label>
			<label class="w87-set-label" for="w87-profile-json"><?php esc_html_e( 'Or paste JSON', 'w87-core' ); ?></label>
			<textarea id="w87-profile-json" class="w87-set-text" name="w87_profile_json" rows="4" placeholder="<?php esc_attr_e( 'Paste JSON here...', 'w87-core' ); ?>"></textarea>
			<div class="w87-set-center">
				<button type="submit" class="w87-noto-btn is-green w87-set-wide"><?php esc_html_e( 'Check file', 'w87-core' ); ?></button>
				<p><?php esc_html_e( 'Review changes before applying', 'w87-core' ); ?></p>
			</div>
		</form>
	</section>
</div>

<section class="w87-noto-card w87-set-card w87-set-restore">
	<h2><?php echo $w87_core_icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Restore previous profile', 'w87-core' ); ?></h2>
	<?php if ( $w87_core['checkpoint'] ) : ?>
		<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
			<input type="hidden" name="action" value="w87_core_profile_restore">
			<?php wp_nonce_field( 'w87_core_profile_restore' ); ?>
			<span>
				<?php
				/* translators: %s: date and time */
				echo esc_html( sprintf( __( 'From before the last import, %s UTC', 'w87-core' ), $w87_core['checkpoint']['saved'] ) );
				?>
			</span>
			<button type="submit" class="w87-noto-btn"><?php esc_html_e( 'Restore', 'w87-core' ); ?></button>
		</form>
	<?php else : ?>
		<span><?php esc_html_e( 'Available after an import', 'w87-core' ); ?></span>
	<?php endif; ?>
</section>
<script>
document.querySelectorAll( '.w87-set-file input' ).forEach( function ( input ) {
	input.addEventListener( 'change', function () {
		var label = input.parentNode.querySelector( 'span' );
		label.textContent = input.files.length ? input.files[0].name : label.getAttribute( 'data-empty' );
	} );
} );
</script>
