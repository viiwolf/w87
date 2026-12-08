<?php
/**
 * Site Updates screen (fleet updates, hub side): upload W87 plugin and
 * theme zips, choose the connected sites for each, update now.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from WorkspaceScreens::render_updates().
 */

use W87\Core\Admin\WorkspaceScreens;
use W87\Core\Fleet\Package;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_icon   = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_post   = static function () {
	wp_nonce_field( WorkspaceScreens::ACTION_FLEET );
	echo '<input type="hidden" name="action" value="' . esc_attr( WorkspaceScreens::ACTION_FLEET ) . '">';
};
$w87_core_states = array(
	'done'    => array( __( 'Up to date', 'w87-core' ), 'good' ),
	'waiting' => array( __( 'Waiting', 'w87-core' ), 'info' ),
	'missing' => array( __( 'Not installed', 'w87-core' ), 'muted' ),
	'off'     => array( __( 'Updates off on site', 'w87-core' ), 'warn' ),
	'old'     => array( __( 'Needs Core 0.25.0', 'w87-core' ), 'warn' ),
	'unknown' => array( __( 'No report yet', 'w87-core' ), 'muted' ),
);
$w87_core_modes  = array(
	'off'   => __( 'off', 'w87-core' ),
	'offer' => __( 'shows in Updates', 'w87-core' ),
	'auto'  => __( 'installs automatically', 'w87-core' ),
);
?>
<div class="w87-core-app w87-cc w87-ws" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="updates">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<?php foreach ( $w87_core['notes'] as $w87_core_note ) : ?>
				<?php if ( is_array( $w87_core_note ) && 2 === count( $w87_core_note ) ) : ?>
					<p class="w87-ws-flash<?php echo 'bad' === $w87_core_note[0] ? ' is-bad' : ''; ?>" role="status"><?php echo esc_html( $w87_core_note[1] ); ?></p>
				<?php endif; ?>
			<?php endforeach; ?>

			<section class="w87-cc-panel w87-fl-upload" aria-labelledby="w87-fl-up-title">
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="w87-ws-form">
					<?php $w87_core_post(); ?>
					<header class="w87-cc-panel__head"><h2 id="w87-fl-up-title"><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Add new versions', 'w87-core' ); ?></h2></header>
					<label class="w87-ws-field"><span><?php esc_html_e( 'W87 plugin or theme zips (the ones you downloaded)', 'w87-core' ); ?></span><input type="file" name="packages[]" accept=".zip,application/zip" multiple required></label>
					<div class="w87-ws-actions"><button type="submit" class="w87-cc-btn" name="do" value="upload"><?php esc_html_e( 'Upload', 'w87-core' ); ?></button></div>
					<p class="w87-ws-note"><?php esc_html_e( 'Only W87 plugins and themes (folders named w87-…) are accepted, up to 50 MB each. Uploading does not change any site until you choose its sites below. A site gets an update only for W87 items it already has, and only if its Reporting screen has "Updates from the hub" turned on.', 'w87-core' ); ?></p>
				</form>
			</section>

			<?php if ( ! $w87_core['sites'] ) : ?>
				<p class="w87-ws-note"><?php esc_html_e( 'No connected sites yet. Connect sites from Sites, then paste the key into each site\'s Reporting screen.', 'w87-core' ); ?></p>
			<?php endif; ?>

			<?php foreach ( $w87_core['releases'] as $w87_core_key => $w87_core_rel ) : ?>
				<?php $w87_core_id = 'w87-fl-' . sanitize_html_class( str_replace( ':', '-', $w87_core_key ) ); ?>
				<section class="w87-cc-panel w87-fl-release" aria-labelledby="<?php echo esc_attr( $w87_core_id ); ?>">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php $w87_core_post(); ?>
						<input type="hidden" name="release" value="<?php echo esc_attr( $w87_core_key ); ?>">
						<header class="w87-cc-panel__head">
							<h2 id="<?php echo esc_attr( $w87_core_id ); ?>"><?php echo esc_html( $w87_core_rel['name'] . ' ' . $w87_core_rel['version'] ); ?></h2>
							<span class="w87-ws-pill w87-ws-pill--muted"><?php echo esc_html( Package::THEME === $w87_core_rel['type'] ? __( 'Theme', 'w87-core' ) : __( 'Plugin', 'w87-core' ) ); ?></span>
						</header>
						<p class="w87-ws-note">
							<?php
							/* translators: 1: folder, 2: size, 3: time span. */
							echo esc_html( sprintf( __( '%1$s · %2$s · uploaded %3$s ago', 'w87-core' ), $w87_core_rel['slug'], size_format( $w87_core_rel['size'] ), human_time_diff( $w87_core_rel['added'] ) ) );
							?>
							<br><small><?php echo esc_html( 'SHA-256 ' . substr( $w87_core_rel['sha256'], 0, 16 ) . '…' ); ?></small>
						</p>
						<?php if ( $w87_core['sites'] ) : ?>
							<table class="w87-fl-table">
								<thead><tr>
									<th scope="col"><label><input type="checkbox" class="w87-fl-all" onclick="var b=this.checked;this.closest('form').querySelectorAll('input[name=&quot;sites[]&quot;]').forEach(function(c){c.checked=b;});"> <?php esc_html_e( 'All sites', 'w87-core' ); ?></label></th>
									<th scope="col"><?php esc_html_e( 'Has now', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Status', 'w87-core' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Hub updates on site', 'w87-core' ); ?></th>
								</tr></thead>
								<tbody>
								<?php foreach ( $w87_core['sites'] as $w87_core_site ) : ?>
									<?php
									$w87_core_on    = in_array( $w87_core_site['id'], array_map( 'intval', (array) $w87_core_rel['sites'] ), true );
									$w87_core_state = Package::site_state( $w87_core_site['report'], $w87_core_rel );
									$w87_core_has   = is_array( $w87_core_site['report'] ) && isset( $w87_core_site['report']['w87'][ $w87_core_key ] ) ? $w87_core_site['report']['w87'][ $w87_core_key ] : '—';
									$w87_core_mode  = is_array( $w87_core_site['report'] ) && isset( $w87_core_site['report']['fleet'] ) ? $w87_core_site['report']['fleet'] : '';
									if ( ! $w87_core_on && 'done' !== $w87_core_state ) {
										$w87_core_label = array( __( 'Not chosen', 'w87-core' ), 'muted' );
									} else {
										$w87_core_label = $w87_core_states[ $w87_core_state ];
									}
									?>
									<tr>
										<td><label><input type="checkbox" name="sites[]" value="<?php echo esc_attr( $w87_core_site['id'] ); ?>"<?php checked( $w87_core_on ); ?>> <strong><?php echo esc_html( $w87_core_site['title'] ); ?></strong> <small><?php echo esc_html( \W87\Core\Reporting\Hub::host( $w87_core_site['url'] ) ); ?></small></label></td>
										<td><?php echo esc_html( $w87_core_has ); ?></td>
										<td><span class="w87-ws-pill w87-ws-pill--<?php echo esc_attr( $w87_core_label[1] ); ?>"><?php echo esc_html( $w87_core_label[0] ); ?></span></td>
										<td><?php echo esc_html( isset( $w87_core_modes[ $w87_core_mode ] ) ? $w87_core_modes[ $w87_core_mode ] : '—' ); ?></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
						<div class="w87-ws-actions">
							<button type="submit" class="w87-cc-btn" name="do" value="now"><?php esc_html_e( 'Save and update now', 'w87-core' ); ?></button>
							<button type="submit" class="w87-ws-btn" name="do" value="target"><?php esc_html_e( 'Save sites only', 'w87-core' ); ?></button>
							<button type="submit" class="w87-ws-btn w87-ws-btn--ghost" name="do" value="remove"><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Remove release', 'w87-core' ); ?></button>
						</div>
						<p class="w87-ws-note"><?php esc_html_e( '"Update now" asks each chosen site to check straight away. Sites set to install automatically update within a minute; the others show it in Dashboard › Updates. Status refreshes when each site next reports.', 'w87-core' ); ?></p>
					</form>
				</section>
			<?php endforeach; ?>
		</main>
	</div>
</div>
