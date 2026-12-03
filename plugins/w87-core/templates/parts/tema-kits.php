<?php
/**
 * W87 Tema > Site Kits.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Tema;
use W87\Core\Tema\Library;

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$w87_core_selected = isset( $_GET['kit'] ) ? sanitize_key( wp_unslash( $_GET['kit'] ) ) : '';
if ( ! isset( $w87_core['kits'][ $w87_core_selected ] ) ) {
	$w87_core_selected = $w87_core['kits'] ? (string) key( $w87_core['kits'] ) : '';
}
$w87_core_sk = '' !== $w87_core_selected ? $w87_core['kits'][ $w87_core_selected ] : null;
$w87_core_ss = $w87_core_sk ? $w87_core['states'][ $w87_core_selected ] : null;
require __DIR__ . '/tema-stats.php';
?>
<div class="w87-tema-grid">
	<section class="w87-noto-card w87-tema-col">
		<header>
			<h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Site Kits Library', 'w87-core' ); ?> <small><?php esc_html_e( 'Complete, industry-ready websites. Preview, then apply as drafts.', 'w87-core' ); ?></small></h2>
		</header>
		<div class="w87-tema-kits">
			<?php
			foreach ( $w87_core['kits'] as $w87_core_kit ) {
				$w87_core_state = $w87_core['states'][ $w87_core_kit['slug'] ];
				require __DIR__ . '/tema-kit-card.php';
			}
			require __DIR__ . '/tema-kit-planned.php';
			?>
		</div>
	</section>

	<?php if ( $w87_core_sk ) : ?>
		<aside class="w87-noto-card w87-tema-col is-side w87-tema-detail">
			<div class="w87-tema-pane" data-tema-pane="
			<?php
			echo esc_attr(
				wp_json_encode(
					array(
						'type' => 'kit',
						'id'   => $w87_core_sk['slug'],
					)
				)
			);
			?>
														" data-tema-device="desktop"></div>
			<h2><?php echo esc_html( $w87_core_sk['name'] ); ?> <span class="w87-tema-pill"><?php esc_html_e( 'Site Kit', 'w87-core' ); ?></span></h2>
			<p><?php echo esc_html( $w87_core_sk['description'] ); ?></p>
			<ul class="w87-tema-checks">
				<?php foreach ( $w87_core_sk['features'] as $w87_core_f ) : ?>
					<li><?php echo esc_html( $w87_core_f ); ?></li>
				<?php endforeach; ?>
			</ul>

			<h3><?php esc_html_e( 'Pages', 'w87-core' ); ?></h3>
			<ul class="w87-tema-pages">
				<?php foreach ( $w87_core_sk['pages'] as $w87_core_pg ) : ?>
					<?php $w87_core_pid = isset( $w87_core_ss['pages'][ $w87_core_pg['slug'] ] ) ? $w87_core_ss['pages'][ $w87_core_pg['slug'] ] : 0; ?>
					<li>
						<span><?php echo esc_html( $w87_core_pg['title'] ); ?><?php echo $w87_core_pg['front'] ? ' <small>' . esc_html__( 'Home page', 'w87-core' ) . '</small>' : ''; ?></span>
						<button type="button" class="w87-tema-link"
						<?php
						$w87_core_pv(
							array(
								'type' => 'kit',
								'id'   => $w87_core_sk['slug'],
								'page' => $w87_core_pg['slug'],
							),
							$w87_core_sk['name'] . ' · ' . $w87_core_pg['title']
						);
						?>
																	><?php esc_html_e( 'Preview', 'w87-core' ); ?></button>
						<?php if ( $w87_core_pid ) : ?>
							<?php if ( Tema::viza() ) : ?>
								<a class="w87-tema-link" href="<?php echo esc_url( Tema::builder_url( $w87_core_pid ) ); ?>"><?php esc_html_e( 'Edit in Viza', 'w87-core' ); ?></a>
							<?php else : ?>
								<a class="w87-tema-link" href="<?php echo esc_url( (string) get_edit_post_link( $w87_core_pid ) ); ?>"><?php esc_html_e( 'Edit', 'w87-core' ); ?></a>
							<?php endif; ?>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="w87-tema-actions">
				<button type="button" class="w87-noto-btn is-cyan"
				<?php
				$w87_core_pv(
					array(
						'type' => 'kit',
						'id'   => $w87_core_sk['slug'],
					),
					$w87_core_sk['name']
				);
				?>
																	><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?></button>
				<?php if ( 'new' === $w87_core_ss['state'] ) : ?>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
						<?php $w87_core_form( 'kit_apply', $w87_core_sk['slug'], 'kits' ); ?>
						<button type="submit" class="w87-noto-btn is-green"><?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Apply Site Kit', 'w87-core' ); ?></button>
					</form>
					<p class="w87-tema-note"><?php esc_html_e( 'Applying adds the kit’s pages as drafts and its images to Medi. Nothing becomes public until you publish.', 'w87-core' ); ?></p>
				<?php elseif ( 'draft' === $w87_core_ss['state'] ) : ?>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-tema-publish" id="w87-tema-publish">
						<?php $w87_core_form( 'kit_publish', $w87_core_sk['slug'], 'kits' ); ?>
						<label><input type="checkbox" name="front" value="1" checked> <?php esc_html_e( 'Use the kit’s Home page as my home page', 'w87-core' ); ?></label>
						<button type="submit" class="w87-noto-btn is-green"><?php echo $w87_core_icon( 'rocket' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Publish kit pages', 'w87-core' ); ?></button>
					</form>
					<?php if ( ! $w87_core['status']['active'] ) : ?>
						<p class="w87-tema-note"><?php esc_html_e( 'Tip: these pages are designed for W87 Tema. Activate Tema in Theme Settings before or after publishing.', 'w87-core' ); ?></p>
					<?php endif; ?>
				<?php else : ?>
					<p class="w87-tema-note is-good"><?php esc_html_e( 'This kit’s pages are live. Edit them like any page; undo from Overview > Restore points.', 'w87-core' ); ?></p>
				<?php endif; ?>
				<?php $w87_core_first = $w87_core_ss['pages'] ? (int) reset( $w87_core_ss['pages'] ) : 0; ?>
				<?php if ( Tema::viza() && $w87_core_first ) : ?>
					<a class="w87-noto-btn" href="<?php echo esc_url( Tema::builder_url( $w87_core_first ) ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit in Viza', 'w87-core' ); ?></a>
				<?php elseif ( Tema::viza() ) : ?>
					<span class="w87-noto-btn is-disabled" title="<?php esc_attr_e( 'Apply the kit first, then edit its pages in Viza.', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit in Viza', 'w87-core' ); ?></span>
				<?php else : ?>
					<span class="w87-noto-btn is-disabled" title="<?php esc_attr_e( 'W87 Viza is planned. Until then, edit pages in the WordPress editor.', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit in Viza', 'w87-core' ); ?> <small><?php esc_html_e( 'Planned', 'w87-core' ); ?></small></span>
				<?php endif; ?>
			</div>

			<div class="w87-tema-safe">
				<?php echo $w87_core_icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<p><b><?php esc_html_e( 'Safe preview (non-destructive)', 'w87-core' ); ?></b><?php esc_html_e( 'Previewing a kit never changes your live website.', 'w87-core' ); ?></p>
			</div>

			<?php if ( $w87_core_sk['images'] ) : ?>
				<details class="w87-tema-credits">
					<summary><?php esc_html_e( 'Image credits and licence', 'w87-core' ); ?></summary>
					<p><?php echo esc_html( $w87_core_sk['images'][0]['source'] . ' · ' . $w87_core_sk['images'][0]['licence'] ); ?></p>
				</details>
			<?php endif; ?>
		</aside>
	<?php endif; ?>
</div>
