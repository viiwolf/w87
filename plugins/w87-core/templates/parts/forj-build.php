<?php
/**
 * Forj > Build package.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Forj;
use W87\Core\Forj\Packages;

defined( 'ABSPATH' ) || exit;

$w87_core_src  = $w87_core['sources'];
$w87_core_tema = $w87_core_src['tema'];
$w87_core_rows = array(
	'profile' => array( 'settings', __( 'Site profile', 'w87-core' ), __( 'Modules, Client view, appearance and contact email. Never redirect settings or keys.', 'w87-core' ), true ),
	'brand'   => array(
		'pen',
		__( 'Brand (Noto)', 'w87-core' ),
		/* translators: 1: brand name, 2: number of logos. */
		sprintf( _n( 'Active brand "%1$s": colours and %2$d logo file.', 'Active brand "%1$s": colours and %2$d logo files.', $w87_core_src['brand']['logos'], 'w87-core' ), $w87_core_src['brand']['name'], $w87_core_src['brand']['logos'] ),
		true,
	),
	'tema'    => array(
		'layers',
		__( 'Tema', 'w87-core' ),
		$w87_core_tema['installed']
			? sprintf(
				/* translators: %s: which parts are customised. */
				__( 'Theme settings%s. The theme itself is listed as a requirement, not packed.', 'w87-core' ),
				( $w87_core_tema['header'] || $w87_core_tema['footer'] ) ? __( ', plus this site\'s own header and footer', 'w87-core' ) : ''
			)
			: __( 'W87 Tema is not installed on this site.', 'w87-core' ),
		$w87_core_tema['installed'],
	),
);
?>
<form class="w87-forj-cols is-build" method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
	<?php $w87_core_form( 'build', '', 'build' ); ?>
	<section class="w87-noto-card">
		<header><h2><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'What goes in the package', 'w87-core' ); ?></h2></header>
		<?php foreach ( $w87_core_rows as $w87_core_key => $w87_core_r ) : ?>
			<label class="w87-forj-sec<?php echo $w87_core_r[3] ? '' : ' is-off'; ?>">
				<span class="w87-forj-sec__icon"><?php echo $w87_core_icon( $w87_core_r[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="w87-forj-sec__text"><b><?php echo esc_html( $w87_core_r[1] ); ?></b><small><?php echo esc_html( $w87_core_r[2] ); ?></small></span>
				<input type="checkbox" class="w87-forj-switch" name="sections[]" value="<?php echo esc_attr( $w87_core_key ); ?>"<?php checked( $w87_core_r[3] ); ?><?php disabled( ! $w87_core_r[3] ); ?>>
			</label>
		<?php endforeach; ?>
		<fieldset class="w87-forj-pages">
			<legend><?php esc_html_e( 'Pages to include', 'w87-core' ); ?></legend>
			<p class="w87-tema-note"><?php esc_html_e( 'They arrive on the next site as drafts. Links between them are kept, and their images come along.', 'w87-core' ); ?></p>
			<?php if ( ! $w87_core_src['pages'] ) : ?>
				<p class="w87-tema-note"><?php esc_html_e( 'This site has no pages yet.', 'w87-core' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $w87_core_src['pages'] as $w87_core_page ) : ?>
				<label class="w87-forj-chip">
					<input type="checkbox" name="pages[]" value="<?php echo esc_attr( $w87_core_page->ID ); ?>">
					<span><?php echo esc_html( '' !== $w87_core_page->post_title ? $w87_core_page->post_title : __( '(no title)', 'w87-core' ) ); ?><?php echo 'publish' !== $w87_core_page->post_status ? ' · ' . esc_html( $w87_core_page->post_status ) : ''; ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<label class="w87-forj-sec is-off">
			<span class="w87-forj-sec__icon"><?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="w87-forj-sec__text"><b><?php esc_html_e( 'Taso set-up', 'w87-core' ); ?></b><small><?php esc_html_e( 'Services and practitioners, never bookings or customers. Comes with Taso 1.0.', 'w87-core' ); ?></small></span>
			<input type="checkbox" class="w87-forj-switch" disabled>
		</label>
	</section>

	<section class="w87-noto-card">
		<header><h2><?php echo $w87_core_icon( 'rocket' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Build it', 'w87-core' ); ?></h2></header>
		<label class="w87-forj-field">
			<span><?php esc_html_e( 'Package name', 'w87-core' ); ?></span>
			<input type="text" name="name" maxlength="80" required placeholder="<?php esc_attr_e( 'e.g. Wellness studio starter', 'w87-core' ); ?>">
		</label>
		<ul class="w87-tema-checks">
			<li><?php esc_html_e( 'Building reads this site only. Nothing here changes.', 'w87-core' ); ?></li>
			<li><?php esc_html_e( 'Every file gets a SHA-256 checksum, checked again on deploy.', 'w87-core' ); ?></li>
			<li><?php esc_html_e( 'Requirements (W87 Core, Tema, WooCommerce…) are listed, never bundled.', 'w87-core' ); ?></li>
		</ul>
		<button class="w87-noto-btn is-primary w87-forj-wide" type="submit"<?php disabled( ! $w87_core['zip'] ); ?>><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Build package', 'w87-core' ); ?></button>
	</section>
</form>

<section class="w87-noto-card">
	<header><h2><?php echo $w87_core_icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Saved packages', 'w87-core' ); ?></h2><small class="w87-tema-note"><?php esc_html_e( 'The newest 30 are kept.', 'w87-core' ); ?></small></header>
	<?php if ( ! $w87_core['links'] && Forj::site_tabs() ) : ?>
		<p class="w87-tema-note">
			<?php esc_html_e( 'To send a package straight to another site running W87 Core, connect it first.', 'w87-core' ); ?>
			<a href="<?php echo esc_url( Forj::url( 'site-sites' ) ); ?>"><?php esc_html_e( 'Connected sites', 'w87-core' ); ?></a>
		</p>
	<?php endif; ?>
	<?php if ( ! $w87_core['packages'] ) : ?>
		<p class="w87-tema-note"><?php esc_html_e( 'No packages yet.', 'w87-core' ); ?></p>
	<?php else : ?>
		<table class="w87-forj-table">
			<thead><tr><th><?php esc_html_e( 'Package', 'w87-core' ); ?></th><th><?php esc_html_e( 'Contains', 'w87-core' ); ?></th><th><?php esc_html_e( 'Size', 'w87-core' ); ?></th><th><?php esc_html_e( 'Built', 'w87-core' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $w87_core['packages'] as $w87_core_p ) : ?>
				<tr>
					<td><b><?php echo esc_html( $w87_core_p['name'] ); ?></b>
						<?php
						$w87_core_to = Packages::delivered( $w87_core_p );
						if ( $w87_core_to ) :
							?>
							<small class="w87-forj-sent">
								<?php
								/* translators: %s: site names. */
								echo esc_html( sprintf( __( 'Sent to %s', 'w87-core' ), implode( ', ', wp_list_pluck( $w87_core_to, 'name' ) ) ) );
								?>
							</small>
						<?php endif; ?>
					</td>
					<td>
						<?php
						$w87_core_bits = array();
						foreach ( (array) $w87_core_p['sections'] as $w87_core_s ) {
							if ( 'pages' === $w87_core_s ) {
								/* translators: %d: pages. */
								$w87_core_bits[] = sprintf( _n( '%d page', '%d pages', (int) $w87_core_p['pages'], 'w87-core' ), (int) $w87_core_p['pages'] );
							} elseif ( 'media' === $w87_core_s ) {
								/* translators: %d: images. */
								$w87_core_bits[] = sprintf( _n( '%d image', '%d images', (int) $w87_core_p['images'], 'w87-core' ), (int) $w87_core_p['images'] );
							} else {
								$w87_core_bits[] = ucfirst( $w87_core_s );
							}
						}
						echo esc_html( implode( ' · ', $w87_core_bits ) );
						?>
					</td>
					<td><?php echo esc_html( $w87_core_size( $w87_core_p['bytes'] ) ); ?></td>
					<td><?php echo esc_html( $w87_core_when( $w87_core_p['built'] ) ); ?></td>
					<td class="w87-forj-row-acts">
						<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'download', $w87_core_p['id'], 'build' ); ?><button class="w87-noto-btn is-sm" type="submit"><?php echo $w87_core_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Download', 'w87-core' ); ?></button></form>
						<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'review_saved', $w87_core_p['id'], 'deploy' ); ?><button class="w87-noto-btn is-sm" type="submit"><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Review for this site', 'w87-core' ); ?></button></form>
						<?php if ( $w87_core['links'] ) : ?>
							<form class="w87-forj-send" method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
								<?php $w87_core_form( 'send', $w87_core_p['id'], 'build' ); ?>
								<label class="screen-reader-text" for="w87-forj-to-<?php echo esc_attr( $w87_core_p['id'] ); ?>"><?php esc_html_e( 'Connected site', 'w87-core' ); ?></label>
								<select id="w87-forj-to-<?php echo esc_attr( $w87_core_p['id'] ); ?>" name="site" required>
									<?php foreach ( $w87_core['links'] as $w87_core_lid => $w87_core_l ) : ?>
										<option value="<?php echo esc_attr( $w87_core_lid ); ?>"><?php echo esc_html( ! empty( $w87_core_l['name'] ) ? $w87_core_l['name'] : $w87_core_l['url'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<button class="w87-noto-btn is-sm" type="submit"><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Send', 'w87-core' ); ?></button>
							</form>
						<?php endif; ?>
						<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'delete', $w87_core_p['id'], 'build' ); ?><button class="w87-noto-btn is-sm is-danger" type="submit"><?php esc_html_e( 'Delete', 'w87-core' ); ?></button></form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</section>
