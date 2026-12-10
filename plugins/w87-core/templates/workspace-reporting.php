<?php
/**
 * Reporting screen (Site Reporting, site side). Built to the approved
 * mockup (2 Dec 2026).
 *
 * @package W87Core
 *
 * @var array $w87_core Data from WorkspaceScreens::render_reporting().
 */

use W87\Core\Admin\WorkspaceScreens;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_icon = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_set  = $w87_core['settings'];
$w87_core_now  = time();
$w87_core_conn = $w87_core_set['enabled'] && '' !== $w87_core_set['key'];
$w87_core_msgs = array(
	'saved'         => array( __( 'Saved. Reporting is off.', 'w87-core' ), 'good' ),
	'sent'          => array( __( 'Report sent and accepted.', 'w87-core' ), 'good' ),
	'send-failed'   => array( __( 'The report was not accepted. See Status below.', 'w87-core' ), 'bad' ),
	'disconnected'  => array( __( 'Disconnected. This site no longer reports.', 'w87-core' ), 'good' ),
	'error'         => array( $w87_core['error'], 'bad' ),
	'fleet-saved'   => array( __( 'Saved. Updates from the hub are updated.', 'w87-core' ), 'good' ),
	'fleet-checked' => array( __( 'Checked the hub for updates.', 'w87-core' ), 'good' ),
	'fleet-failed'  => array( __( 'The hub could not be checked. See Updates from the hub.', 'w87-core' ), 'bad' ),
);
$w87_core_msg  = isset( $w87_core_msgs[ $w87_core['notice'] ] ) && '' !== $w87_core_msgs[ $w87_core['notice'] ][0] ? $w87_core_msgs[ $w87_core['notice'] ] : null;

if ( ! $w87_core_conn ) {
	$w87_core_status = array( __( 'Not connected', 'w87-core' ), '' );
} elseif ( ! $w87_core_set['last_sent'] ) {
	$w87_core_status = array( __( 'Not sent yet', 'w87-core' ), '' );
} elseif ( $w87_core_set['last_ok'] ) {
	$w87_core_status = array( __( 'Connected', 'w87-core' ), 'is-good' );
} else {
	$w87_core_status = array( '' !== $w87_core_set['last_error'] ? $w87_core_set['last_error'] : __( 'Not accepted', 'w87-core' ), 'is-late' );
}
$w87_core_post = static function () {
	wp_nonce_field( WorkspaceScreens::ACTION_REPORT );
	echo '<input type="hidden" name="action" value="' . esc_attr( WorkspaceScreens::ACTION_REPORT ) . '">';
};
?>
<div class="w87-core-app w87-cc w87-ws" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="reporting">
	<div class="w87-cc-shell">
		<?php require __DIR__ . '/parts/studio-sidebar.php'; ?>

		<main class="w87-cc-main">
			<?php require __DIR__ . '/parts/studio-top.php'; ?>

			<?php if ( $w87_core_msg ) : ?>
				<p class="w87-ws-flash<?php echo 'bad' === $w87_core_msg[1] ? ' is-bad' : ''; ?>" role="status"><?php echo esc_html( $w87_core_msg[0] ); ?></p>
			<?php endif; ?>

			<div class="w87-ws-split w87-ws-split--reporting">
				<section class="w87-cc-panel w87-ws-form" aria-labelledby="w87-ws-rep-title">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="w87-ws-form">
						<?php $w87_core_post(); ?>
						<header class="w87-cc-panel__head">
							<h2 id="w87-ws-rep-title"><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Connection', 'w87-core' ); ?></h2>
							<label class="w87-ws-switch"><input type="checkbox" name="enabled" value="1"<?php checked( $w87_core_set['enabled'] ); ?>><span aria-hidden="true"></span><?php esc_html_e( 'Reporting on', 'w87-core' ); ?></label>
						</header>
						<label class="w87-ws-field"><span><?php esc_html_e( 'Hub address', 'w87-core' ); ?></span><input type="url" name="hub" placeholder="https://core.wolf1987.com" value="<?php echo esc_attr( $w87_core_set['hub'] ); ?>"></label>
						<label class="w87-ws-field"><span><?php esc_html_e( 'Connection key', 'w87-core' ); ?></span><input type="password" name="key" autocomplete="off" placeholder="<?php echo '' !== $w87_core_set['key'] ? esc_attr__( 'Saved. Paste a new key to replace it.', 'w87-core' ) : esc_attr__( 'Paste the key from the hub', 'w87-core' ); ?>"></label>
						<div class="w87-ws-status">
							<div><small><?php esc_html_e( 'Status', 'w87-core' ); ?></small><strong class="<?php echo esc_attr( $w87_core_status[1] ); ?>"><?php echo esc_html( $w87_core_status[0] ); ?></strong></div>
							<div><small><?php esc_html_e( 'Last report', 'w87-core' ); ?></small><strong>
								<?php
								/* translators: %s: time span. */
								echo esc_html( $w87_core_set['last_sent'] ? sprintf( __( '%s ago', 'w87-core' ), human_time_diff( $w87_core_set['last_sent'], $w87_core_now ) ) : '—' );
								?>
							</strong></div>
							<div><small><?php esc_html_e( 'Next report', 'w87-core' ); ?></small><strong>
								<?php
								/* translators: %s: time span. */
								echo esc_html( $w87_core_conn && $w87_core['next'] ? sprintf( __( 'in about %s', 'w87-core' ), human_time_diff( $w87_core_now, $w87_core['next'] ) ) : '—' );
								?>
							</strong></div>
						</div>
						<div class="w87-ws-actions">
							<button type="submit" class="w87-cc-btn" name="do" value="save"><?php esc_html_e( 'Save', 'w87-core' ); ?></button>
							<?php if ( $w87_core_conn ) : ?>
								<button type="submit" class="w87-ws-btn" name="do" value="send"><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Send report now', 'w87-core' ); ?></button>
							<?php endif; ?>
							<?php if ( '' !== $w87_core_set['key'] || '' !== $w87_core_set['hub'] ) : ?>
								<button type="submit" class="w87-ws-btn w87-ws-btn--ghost" name="do" value="disconnect"><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Disconnect', 'w87-core' ); ?></button>
							<?php endif; ?>
						</div>
						<p class="w87-ws-note"><?php esc_html_e( 'Reports go only to the hub address above, over HTTPS. The hub refuses a report whose address does not match this site. Saving with Reporting on sends a report straight away.', 'w87-core' ); ?></p>
					</form>
				</section>

				<aside class="w87-cc-panel" aria-labelledby="w87-ws-sent-title">
					<header class="w87-cc-panel__head"><h2 id="w87-ws-sent-title"><?php echo $w87_core_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'What is sent', 'w87-core' ); ?></h2></header>
					<ul class="w87-ws-ticks">
						<li><?php esc_html_e( 'Updates waiting: core, plugins, themes', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'Names and versions of plugins with updates', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'Site Health counts (good, recommended, critical)', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'WordPress, PHP and W87 Core versions', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'Versions of the W87 plugins and themes installed, and whether hub updates are on', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'This site\'s address and the time', 'w87-core' ); ?></li>
					</ul>
					<p class="w87-ws-note w87-ws-never-title"><?php esc_html_e( 'Never sent', 'w87-core' ); ?></p>
					<ul class="w87-ws-ticks is-never">
						<li><?php esc_html_e( 'Users, emails, customers or orders', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'Posts, pages or media', 'w87-core' ); ?></li>
						<li><?php esc_html_e( 'Settings, passwords or keys', 'w87-core' ); ?></li>
					</ul>
				</aside>
			</div>

			<?php $w87_core_fl = $w87_core['fleet']; ?>
			<section class="w87-cc-panel w87-fl-site" aria-labelledby="w87-fl-site-title">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="w87-ws-form">
					<?php $w87_core_post(); ?>
					<header class="w87-cc-panel__head"><h2 id="w87-fl-site-title"><?php echo $w87_core_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Updates from the hub', 'w87-core' ); ?></h2></header>
					<fieldset class="w87-fl-modes">
						<legend class="screen-reader-text"><?php esc_html_e( 'Updates from the hub', 'w87-core' ); ?></legend>
						<label><input type="radio" name="fleet_mode" value="off"<?php checked( 'off', $w87_core_fl['mode'] ); ?>> <strong><?php esc_html_e( 'Off', 'w87-core' ); ?></strong> — <?php esc_html_e( 'the hub cannot update this site.', 'w87-core' ); ?></label>
						<label><input type="radio" name="fleet_mode" value="offer"<?php checked( 'offer', $w87_core_fl['mode'] ); ?>> <strong><?php esc_html_e( 'Show in Updates', 'w87-core' ); ?></strong> — <?php esc_html_e( 'W87 versions the hub sends appear in Dashboard › Updates; you install them.', 'w87-core' ); ?></label>
						<label><input type="radio" name="fleet_mode" value="auto"<?php checked( 'auto', $w87_core_fl['mode'] ); ?>> <strong><?php esc_html_e( 'Install automatically', 'w87-core' ); ?></strong> — <?php esc_html_e( 'they install as soon as the hub sends them.', 'w87-core' ); ?></label>
					</fieldset>
					<div class="w87-ws-actions">
						<button type="submit" class="w87-cc-btn" name="do" value="fleet"><?php esc_html_e( 'Save', 'w87-core' ); ?></button>
						<?php if ( 'off' !== $w87_core_fl['mode'] ) : ?>
							<button type="submit" class="w87-ws-btn" name="do" value="fleet-check"><?php esc_html_e( 'Check now', 'w87-core' ); ?></button>
						<?php endif; ?>
					</div>
					<?php if ( 'off' !== $w87_core_fl['mode'] ) : ?>
						<p class="w87-ws-note">
							<?php
							if ( '' !== $w87_core_fl['last'] ) {
								echo esc_html( $w87_core_fl['last'] );
							} elseif ( $w87_core['offers'] ) {
								$w87_core_names = array();
								foreach ( $w87_core['offers'] as $w87_core_offer ) {
									$w87_core_names[] = $w87_core_offer['name'] . ' ' . $w87_core_offer['version'];
								}
								/* translators: %s: list of updates. */
								echo esc_html( sprintf( __( 'Waiting to install: %s', 'w87-core' ), implode( ', ', $w87_core_names ) ) );
							} else {
								/* translators: %s: time span. */
								echo esc_html( $w87_core_fl['checked'] ? sprintf( __( 'Nothing new. Last checked %s ago.', 'w87-core' ), human_time_diff( $w87_core_fl['checked'] ) ) : __( 'Not checked yet.', 'w87-core' ) );
							}
							?>
						</p>
						<?php foreach ( array_slice( $w87_core_fl['log'], 0, 3 ) as $w87_core_run ) : ?>
							<p class="w87-ws-note"><small><?php echo esc_html( wp_date( 'M j, H:i', (int) $w87_core_run[0] ) . ' — ' . implode( '; ', (array) $w87_core_run[1] ) ); ?></small></p>
						<?php endforeach; ?>
					<?php endif; ?>
					<p class="w87-ws-note"><?php esc_html_e( 'Only W87 plugins and themes already on this site are updated, only from the hub above, and each zip is checked against the hub\'s checksum first. WordPress keeps the old version and puts it back if an update fails.', 'w87-core' ); ?></p>
				</form>
			</section>
		</main>
	</div>
</div>
