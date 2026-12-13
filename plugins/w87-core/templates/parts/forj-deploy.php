<?php
/**
 * Forj > Release review (Vincent's mockup 2): Package, Destination,
 * Preflight, Approval. Nothing changes until Deploy is pressed.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Forj;

defined( 'ABSPATH' ) || exit;

$w87_core_pend = $w87_core['pending'];
$w87_core_pv   = $w87_core_pend ? $w87_core_pend['preview'] : null;
$w87_core_ok   = $w87_core_pv && empty( $w87_core_pv['already'] );
$w87_core_req  = $w87_core_pv ? $w87_core_pv['requirements'] : array();
foreach ( $w87_core_req as $w87_core_r ) {
	if ( ! $w87_core_r['ok'] ) {
		$w87_core_ok = false;
	}
}
$w87_core_step     = ! $w87_core_pend ? 1 : ( $w87_core_ok ? 4 : 3 );
$w87_core_names    = array(
	'w87-core' => 'W87 Core',
	'w87-tema' => 'W87 Tema',
);
$w87_core_req_name = static function ( $key ) use ( $w87_core_names ) {
	return isset( $w87_core_names[ $key ] ) ? $w87_core_names[ $key ] : ucwords( str_replace( array( 'plugin:', '-' ), array( '', ' ' ), $key ) );
};
?>
<ol class="w87-forj-stepper">
	<?php
	$w87_core_st = array(
		array( __( 'Package', 'w87-core' ), __( 'Choose a package', 'w87-core' ) ),
		array( __( 'Destination', 'w87-core' ), __( 'This site', 'w87-core' ) ),
		array( __( 'Preflight', 'w87-core' ), __( 'Check compatibility', 'w87-core' ) ),
		array( __( 'Approval', 'w87-core' ), __( 'Deploy as drafts', 'w87-core' ) ),
	);
	foreach ( $w87_core_st as $w87_core_i => $w87_core_s ) :
		$w87_core_n = $w87_core_i + 1;
		?>
		<li class="<?php echo $w87_core_n === $w87_core_step ? 'is-current' : ( $w87_core_n < $w87_core_step ? 'is-done' : '' ); ?>">
			<i><?php echo esc_html( $w87_core_n ); ?></i><span><b><?php echo esc_html( $w87_core_s[0] ); ?></b><small><?php echo esc_html( $w87_core_s[1] ); ?></small></span>
		</li>
	<?php endforeach; ?>
</ol>

<?php if ( ! $w87_core_pend ) : ?>
	<?php if ( $w87_core['inbox'] ) : ?>
		<section class="w87-noto-card w87-forj-inbox">
			<header><h2><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Sent to this site', 'w87-core' ); ?></h2><small class="w87-tema-note"><?php esc_html_e( 'From your connected sites. Nothing is applied until you review and deploy it.', 'w87-core' ); ?></small></header>
			<?php foreach ( $w87_core['inbox'] as $w87_core_in ) : ?>
				<div class="w87-forj-pick<?php echo $w87_core_in['deployed'] ? ' is-done' : ''; ?>">
					<span><b><?php echo esc_html( $w87_core_in['name'] ); ?></b><small>
						<?php
						$w87_core_from = (string) wp_parse_url( '' !== $w87_core_in['from'] ? $w87_core_in['from'] : $w87_core_in['source'], PHP_URL_HOST );
						$w87_core_bits = array( $w87_core_from, $w87_core_when( $w87_core_in['received'] ), $w87_core_size( $w87_core_in['bytes'] ) );
						if ( $w87_core_in['deployed'] ) {
							/* translators: %s: date. */
							$w87_core_bits[] = sprintf( __( 'deployed %s', 'w87-core' ), $w87_core_when( $w87_core_in['deployed'] ) );
						}
						echo esc_html( implode( ' · ', array_filter( $w87_core_bits ) ) );
						?>
					</small></span>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'review_inbox', $w87_core_in['id'], 'deploy' ); ?><button class="w87-noto-btn is-sm<?php echo $w87_core_in['deployed'] ? '' : ' is-primary'; ?>" type="submit"><?php esc_html_e( 'Review', 'w87-core' ); ?></button></form>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'delete_inbox', $w87_core_in['id'], 'deploy' ); ?><button class="w87-noto-btn is-sm is-danger" type="submit"><?php esc_html_e( 'Remove', 'w87-core' ); ?></button></form>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>
	<div class="w87-forj-cols is-two">
		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Upload a package', 'w87-core' ); ?></h2></header>
			<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" enctype="multipart/form-data" class="w87-forj-drop">
				<?php $w87_core_form( 'upload', '', 'deploy' ); ?>
				<?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="file" name="package" accept=".forj,.zip" required>
				<button class="w87-noto-btn is-primary" type="submit"<?php disabled( ! $w87_core['zip'] ); ?>><?php esc_html_e( 'Check package', 'w87-core' ); ?></button>
			</form>
			<p class="w87-tema-note"><?php esc_html_e( 'Checking only reads the file: names, sizes, checksums and image types. Nothing on this site changes.', 'w87-core' ); ?></p>
		</section>
		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Or one built here', 'w87-core' ); ?></h2></header>
			<?php if ( ! $w87_core['packages'] ) : ?>
				<p class="w87-tema-note"><?php esc_html_e( 'No packages built on this site yet.', 'w87-core' ); ?></p>
			<?php endif; ?>
			<?php foreach ( array_slice( $w87_core['packages'], 0, 6 ) as $w87_core_p ) : ?>
				<form class="w87-forj-pick" method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
					<?php $w87_core_form( 'review_saved', $w87_core_p['id'], 'deploy' ); ?>
					<span><b><?php echo esc_html( $w87_core_p['name'] ); ?></b><small><?php echo esc_html( $w87_core_when( $w87_core_p['built'] ) . ' · ' . $w87_core_size( $w87_core_p['bytes'] ) ); ?></small></span>
					<button class="w87-noto-btn is-sm" type="submit"><?php esc_html_e( 'Review', 'w87-core' ); ?></button>
				</form>
			<?php endforeach; ?>
		</section>
	</div>
<?php elseif ( ! $w87_core_pv ) : ?>
	<section class="w87-noto-card">
		<header><h2><?php echo $w87_core_icon( 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'This package did not pass its checks', 'w87-core' ); ?></h2></header>
		<ul class="w87-forj-list">
			<?php foreach ( $w87_core_pend['read']['errors'] as $w87_core_e ) : ?>
				<li class="is-bad"><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $w87_core_e ); ?></span></li>
			<?php endforeach; ?>
		</ul>
		<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'cancel', '', 'deploy' ); ?><button class="w87-noto-btn" type="submit"><?php esc_html_e( 'Choose another package', 'w87-core' ); ?></button></form>
	</section>
<?php else : ?>
	<div class="w87-forj-cols is-review">
		<div>
			<section class="w87-noto-card">
				<header><h2><?php echo $w87_core_icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Source and destination', 'w87-core' ); ?></h2>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'cancel', '', 'deploy' ); ?><button class="w87-noto-btn is-sm" type="submit"><?php esc_html_e( 'Change', 'w87-core' ); ?></button></form>
				</header>
				<div class="w87-forj-route">
					<div class="w87-forj-end">
						<?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<small><?php esc_html_e( 'Source · package', 'w87-core' ); ?></small>
						<b><?php echo esc_html( $w87_core_pv['name'] ); ?></b>
						<span><?php echo esc_html( '' !== $w87_core_pv['built'] ? wp_date( get_option( 'date_format' ), (int) strtotime( $w87_core_pv['built'] ) ) : '' ); ?></span>
						<em><?php echo esc_html( (string) wp_parse_url( $w87_core_pv['source'], PHP_URL_HOST ) ); ?></em>
					</div>
					<span class="w87-forj-route__arrow"><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<div class="w87-forj-end">
						<?php echo $w87_core_icon( 'globe' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<small><?php esc_html_e( 'Destination · this site', 'w87-core' ); ?></small>
						<b><?php echo esc_html( get_bloginfo( 'name' ) ); ?></b>
						<span><?php /* translators: %s: version. */ echo esc_html( sprintf( __( 'W87 Core %s', 'w87-core' ), W87_CORE_VERSION ) ); ?></span>
						<em><?php echo esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></em>
					</div>
				</div>
				<p class="w87-forj-safe"><?php echo $w87_core_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'A restore point is saved before anything changes. Undo stays available under History.', 'w87-core' ); ?></p>
			</section>

			<section class="w87-noto-card">
				<header><h2><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Preflight checks', 'w87-core' ); ?></h2></header>
				<ul class="w87-forj-list">
					<li class="is-good"><?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php esc_html_e( 'Package integrity', 'w87-core' ); ?></b><small><?php esc_html_e( 'Every file matches its checksum; only JSON and images inside, no code.', 'w87-core' ); ?></small></span><em><?php esc_html_e( 'Passed', 'w87-core' ); ?></em></li>
					<?php foreach ( $w87_core_req as $w87_core_r ) : ?>
						<li class="<?php echo $w87_core_r['ok'] ? 'is-good' : 'is-bad'; ?>">
							<?php echo $w87_core_icon( $w87_core_r['ok'] ? 'check' : 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><b><?php echo esc_html( $w87_core_req_name( $w87_core_r['key'] ) ); ?></b><small>
								<?php
								echo esc_html(
									'0' === $w87_core_r['need']
										/* translators: %s: installed version. */
										? ( '' !== $w87_core_r['have'] ? sprintf( __( 'Needed; %s is active here', 'w87-core' ), $w87_core_r['have'] ) : __( 'Needed, and not active here', 'w87-core' ) )
										/* translators: 1: needed version, 2: installed version. */
										: sprintf( __( 'Needs %1$s or later; this site has %2$s', 'w87-core' ), $w87_core_r['need'], '' !== $w87_core_r['have'] ? $w87_core_r['have'] : __( 'none', 'w87-core' ) )
								);
								?>
							</small></span>
							<em><?php echo $w87_core_r['ok'] ? esc_html__( 'Passed', 'w87-core' ) : esc_html__( 'Blocked', 'w87-core' ); ?></em>
						</li>
					<?php endforeach; ?>
					<?php if ( $w87_core_pv['already'] ) : ?>
						<li class="is-bad"><?php echo $w87_core_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php esc_html_e( 'Already deployed', 'w87-core' ); ?></b><small><?php esc_html_e( 'This exact package is already on this site. Undo that deploy under History first.', 'w87-core' ); ?></small></span><em><?php esc_html_e( 'Blocked', 'w87-core' ); ?></em></li>
					<?php endif; ?>
					<?php
					$w87_core_moved = array_filter(
						$w87_core_pv['pages'],
						static function ( $p ) {
							return $p['moved'];
						}
					);
					?>
					<?php if ( $w87_core_moved ) : ?>
						<li class="is-warn"><?php echo $w87_core_icon( 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php esc_html_e( 'Page addresses', 'w87-core' ); ?></b><small>
						<?php
						/* translators: %s: list of slugs. */
						echo esc_html( sprintf( __( 'Some addresses are taken here, so these drafts get new ones: %s', 'w87-core' ), implode( ', ', wp_list_pluck( $w87_core_moved, 'slug' ) ) ) );
						?>
						</small></span><em><?php esc_html_e( 'Review', 'w87-core' ); ?></em></li>
					<?php endif; ?>
					<?php if ( $w87_core_pv['tema'] && $w87_core_pv['tema_active'] && $w87_core_pv['tema']['parts'] ) : ?>
						<li class="is-warn"><?php echo $w87_core_icon( 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php esc_html_e( 'Header and footer', 'w87-core' ); ?></b><small><?php esc_html_e( 'W87 Tema is live here, so the live header and footer are left alone. Pick them in Tema > Header & Footer.', 'w87-core' ); ?></small></span><em><?php esc_html_e( 'Review', 'w87-core' ); ?></em></li>
					<?php endif; ?>
					<?php foreach ( $w87_core_pv['warnings'] as $w87_core_w ) : ?>
						<li class="is-warn"><?php echo $w87_core_icon( 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php echo esc_html( $w87_core_w ); ?></small></span><em><?php esc_html_e( 'Review', 'w87-core' ); ?></em></li>
					<?php endforeach; ?>
				</ul>
			</section>
		</div>

		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Package contents', 'w87-core' ); ?></h2></header>
			<ul class="w87-forj-list is-contents">
				<?php if ( in_array( 'profile', $w87_core_pv['sections'], true ) ) : ?>
					<li class="<?php echo $w87_core_pv['profile'] ? 'is-warn' : 'is-good'; ?>"><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php esc_html_e( 'Site profile', 'w87-core' ); ?></b><small>
						<?php
						/* translators: %d: settings. */
						echo esc_html( $w87_core_pv['profile'] ? sprintf( _n( '%d setting changes', '%d settings change', count( $w87_core_pv['profile'] ), 'w87-core' ), count( $w87_core_pv['profile'] ) ) : __( 'Same as this site', 'w87-core' ) );
						?>
					</small></span><em><?php echo $w87_core_pv['profile'] ? esc_html__( 'Review', 'w87-core' ) : esc_html__( 'Included', 'w87-core' ); ?></em></li>
					<?php if ( $w87_core_pv['profile'] ) : ?>
						<li class="is-sub"><details><summary><?php esc_html_e( 'Show the setting changes', 'w87-core' ); ?></summary>
							<table class="w87-forj-table"><thead><tr><th><?php esc_html_e( 'Setting', 'w87-core' ); ?></th><th><?php esc_html_e( 'Now', 'w87-core' ); ?></th><th><?php esc_html_e( 'After', 'w87-core' ); ?></th></tr></thead><tbody>
							<?php foreach ( $w87_core_pv['profile'] as $w87_core_c ) : ?>
								<tr><td><?php echo esc_html( $w87_core_c['path'] ); ?></td><td><?php echo esc_html( '' !== $w87_core_c['from'] ? $w87_core_c['from'] : '–' ); ?></td><td><?php echo esc_html( '' !== $w87_core_c['to'] ? $w87_core_c['to'] : '–' ); ?></td></tr>
							<?php endforeach; ?>
							</tbody></table>
						</details></li>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( $w87_core_pv['brand'] ) : ?>
					<li class="is-good"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php echo esc_html( sprintf( /* translators: %s: brand. */ __( 'Brand "%s"', 'w87-core' ), $w87_core_pv['brand']['name'] ) ); ?></b><small class="w87-forj-dots">
						<?php foreach ( $w87_core_pv['brand']['colors'] as $w87_core_hex ) : ?>
							<?php if ( '' !== $w87_core_hex ) : ?>
								<i style="background:<?php echo esc_attr( $w87_core_hex ); ?>"></i>
							<?php endif; ?>
						<?php endforeach; ?>
						<?php /* translators: %d: logos. */ echo esc_html( sprintf( _n( '%d logo', '%d logos', $w87_core_pv['brand']['logos'], 'w87-core' ), $w87_core_pv['brand']['logos'] ) ); ?>
					</small></span><em><?php esc_html_e( 'Added to Noto', 'w87-core' ); ?></em></li>
				<?php endif; ?>
				<?php if ( $w87_core_pv['tema'] ) : ?>
					<li class="<?php echo $w87_core_pv['tema']['installed'] ? 'is-good' : 'is-warn'; ?>"><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php esc_html_e( 'Tema settings', 'w87-core' ); ?></b><small><?php echo $w87_core_pv['tema']['installed'] ? esc_html__( 'Saved as a Tema draft; visitors see nothing until you publish it in Tema.', 'w87-core' ) : esc_html__( 'Skipped: W87 Tema is not installed here.', 'w87-core' ); ?></small></span><em><?php esc_html_e( 'Draft', 'w87-core' ); ?></em></li>
				<?php endif; ?>
				<?php if ( $w87_core_pv['pages'] ) : ?>
					<li class="is-good"><?php echo $w87_core_icon( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php /* translators: %d: pages. */ echo esc_html( sprintf( _n( '%d page', '%d pages', count( $w87_core_pv['pages'] ), 'w87-core' ), count( $w87_core_pv['pages'] ) ) ); ?></b><small><?php echo esc_html( implode( ', ', wp_list_pluck( $w87_core_pv['pages'], 'title' ) ) ); ?></small></span><em><?php esc_html_e( 'Drafts', 'w87-core' ); ?></em></li>
				<?php endif; ?>
				<?php if ( $w87_core_pv['images'] ) : ?>
					<li class="is-good"><?php echo $w87_core_icon( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><b><?php /* translators: %d: images. */ echo esc_html( sprintf( _n( '%d image', '%d images', $w87_core_pv['images'], 'w87-core' ), $w87_core_pv['images'] ) ); ?></b><small><?php echo esc_html( sprintf( /* translators: %s: package. */ __( 'Into the Medi folder "Forj: %s"', 'w87-core' ), $w87_core_pv['name'] ) ); ?></small></span><em><?php esc_html_e( 'Included', 'w87-core' ); ?></em></li>
				<?php endif; ?>
			</ul>
		</section>
	</div>

	<form class="w87-noto-card w87-forj-approve" method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
		<?php $w87_core_form( 'deploy', '', 'deploy' ); ?>
		<div>
			<b><?php esc_html_e( 'Nothing goes live without approval.', 'w87-core' ); ?></b>
			<small><?php esc_html_e( 'Forj saves a restore point, then adds everything as drafts. Publishing stays your call.', 'w87-core' ); ?></small>
			<?php if ( $w87_core_pv['brand'] ) : ?>
				<label class="w87-forj-check"><input type="checkbox" name="activate_brand" value="1"<?php checked( ! $w87_core_pv['tema_active'] ); ?>> <?php esc_html_e( 'Make the package brand the active brand', 'w87-core' ); ?><?php echo $w87_core_pv['tema_active'] ? ' ' . esc_html__( '(visitors will see its colours)', 'w87-core' ) : ''; ?></label>
			<?php endif; ?>
		</div>
		<button class="w87-noto-btn is-primary" type="submit"<?php disabled( ! $w87_core_ok ); ?>><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Deploy as drafts', 'w87-core' ); ?></button>
	</form>
<?php endif; ?>
