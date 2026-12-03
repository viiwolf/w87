<?php
/**
 * W87 Tema > Global Sections. The same infrastructure as everything else:
 * template parts for the header and footer, synced patterns for sections.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Tema;
use W87\Core\Tema\Sections;

defined( 'ABSPATH' ) || exit;

$w87_core_starters = Sections::not_parts( $w87_core['patterns'] );
require __DIR__ . '/tema-stats.php';
?>
<div class="w87-tema-grid">
	<div class="w87-tema-col">
		<section class="w87-noto-card">
			<header>
				<h2><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Your global sections', 'w87-core' ); ?> <small><?php esc_html_e( 'Edit once, updated on every page that uses it.', 'w87-core' ); ?></small></h2>
				<a class="w87-noto-btn is-sm is-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wp_block' ) ); ?>">+ <?php esc_html_e( 'Create new section', 'w87-core' ); ?></a>
			</header>
			<?php if ( ! $w87_core['synced'] ) : ?>
				<div class="w87-noto-empty"><strong><?php esc_html_e( 'No global sections yet', 'w87-core' ); ?></strong><p><?php esc_html_e( 'Turn any Tema section below into a global one, or create your own. In the editor they are called synced patterns.', 'w87-core' ); ?></p></div>
			<?php else : ?>
				<ul class="w87-tema-rows">
					<?php foreach ( $w87_core['synced'] as $w87_core_b ) : ?>
						<?php $w87_core_used = Sections::usage( $w87_core_b->ID ); ?>
						<li>
							<?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
							<span><b><?php echo esc_html( '' !== $w87_core_b->post_title ? $w87_core_b->post_title : __( '(untitled)', 'w87-core' ) ); ?></b>
							<small>
							<?php
							/* translators: %d: number of pages. */
							echo esc_html( $w87_core_used ? sprintf( _n( 'Used on %d published page', 'Used on %d published pages', $w87_core_used, 'w87-core' ), $w87_core_used ) : __( 'Not placed on a published page yet', 'w87-core' ) );
							?>
							</small></span>
							<a class="w87-noto-btn is-sm" href="<?php echo esc_url( (string) get_edit_post_link( $w87_core_b->ID ) ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit', 'w87-core' ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>

		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'cards' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Start from a Tema section', 'w87-core' ); ?></h2></header>
			<ul class="w87-tema-rows">
				<?php foreach ( $w87_core_starters as $w87_core_slug => $w87_core_p ) : ?>
					<li>
						<?php echo $w87_core_icon( 'cards' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span><b><?php echo esc_html( $w87_core_p['title'] ); ?></b><small><?php echo esc_html( $w87_core_p['description'] ); ?></small></span>
						<button type="button" class="w87-noto-btn is-sm"
						<?php
						$w87_core_pv(
							array(
								'type' => 'pattern',
								'id'   => $w87_core_slug,
							),
							$w87_core_p['title']
						);
						?>
																		><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Preview', 'w87-core' ); ?></button>
						<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
							<?php $w87_core_form( 'synced', $w87_core_slug, 'sections' ); ?>
							<button type="submit" class="w87-noto-btn is-sm is-cyan"><?php esc_html_e( 'Make global', 'w87-core' ); ?></button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	</div>

	<aside class="w87-tema-col is-side">
		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Site-wide parts', 'w87-core' ); ?></h2></header>
			<ul class="w87-tema-rows">
				<?php
				foreach ( array(
					'header' => __( 'Header', 'w87-core' ),
					'footer' => __( 'Footer', 'w87-core' ),
				) as $w87_core_area => $w87_core_label ) :
					?>
					<li>
							<?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span><b><?php echo esc_html( $w87_core_label ); ?></b><small>
							<?php
							$w87_core_in = Sections::used_in( $w87_core_area );
							/* translators: %d: number of templates. */
							echo esc_html( sprintf( _n( 'In %d template', 'In %d templates', count( $w87_core_in ), 'w87-core' ), count( $w87_core_in ) ) . ' · ' . ( $w87_core['parts'][ $w87_core_area ]['custom'] ? __( 'customised', 'w87-core' ) : __( 'Tema original', 'w87-core' ) ) );
							?>
						</small></span>
						<a class="w87-noto-btn is-sm" href="<?php echo esc_url( Tema::url( 'parts' ) . '#w87-tema-' . $w87_core_area ); ?>"><?php esc_html_e( 'Manage', 'w87-core' ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<section class="w87-noto-card w87-tema-safe is-card">
			<?php echo $w87_core_icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
			<p><b><?php esc_html_e( 'One system, no copies', 'w87-core' ); ?></b><?php esc_html_e( 'Global sections are standard WordPress synced patterns and template parts. They keep working in the block editor, and in Viza later.', 'w87-core' ); ?></p>
		</section>
	</aside>
</div>
