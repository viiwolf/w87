<?php
/**
 * W87 Tema > Patterns.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Tema;
use W87\Core\Tema\Sections;

defined( 'ABSPATH' ) || exit;

$w87_core_pats = Sections::not_parts( $w87_core['patterns'] );
$w87_core_cats = array();
foreach ( $w87_core_pats as $w87_core_p ) {
	$w87_core_name                   = Tema::category( $w87_core_p['categories'] );
	$w87_core_cats[ $w87_core_name ] = isset( $w87_core_cats[ $w87_core_name ] ) ? $w87_core_cats[ $w87_core_name ] + 1 : 1;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$w87_core_sel = isset( $_GET['pattern'] ) ? sanitize_text_field( wp_unslash( $_GET['pattern'] ) ) : '';
if ( ! isset( $w87_core_pats[ $w87_core_sel ] ) ) {
	$w87_core_sel = isset( $w87_core_pats['w87-tema/hero-photo'] ) ? 'w87-tema/hero-photo' : (string) key( $w87_core_pats );
}
$w87_core_sp = $w87_core_pats[ $w87_core_sel ];
require __DIR__ . '/tema-stats.php';
?>
<div class="w87-tema-grid">
	<section class="w87-noto-card w87-tema-col" data-tema-filter>
		<header>
			<h2><?php echo $w87_core_icon( 'cards' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Patterns Library', 'w87-core' ); ?> <small><?php esc_html_e( 'Build pages faster with ready, responsive sections.', 'w87-core' ); ?></small></h2>
			<label class="w87-tema-search"><?php echo $w87_core_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"><?php esc_html_e( 'Search patterns', 'w87-core' ); ?></span><input type="search" placeholder="<?php esc_attr_e( 'Search patterns…', 'w87-core' ); ?>" data-tema-q></label>
		</header>
		<div class="w87-tema-chips" role="group" aria-label="<?php esc_attr_e( 'Categories', 'w87-core' ); ?>">
			<button type="button" class="is-on" data-tema-cat=""><?php esc_html_e( 'All patterns', 'w87-core' ); ?> <b><?php echo esc_html( number_format_i18n( count( $w87_core_pats ) ) ); ?></b></button>
			<?php foreach ( $w87_core_cats as $w87_core_name => $w87_core_n ) : ?>
				<button type="button" data-tema-cat="<?php echo esc_attr( $w87_core_name ); ?>"><?php echo esc_html( $w87_core_name ); ?> <b><?php echo esc_html( number_format_i18n( $w87_core_n ) ); ?></b></button>
			<?php endforeach; ?>
		</div>
		<div class="w87-tema-tiles is-patterns">
			<?php foreach ( $w87_core_pats as $w87_core_slug => $w87_core_p ) : ?>
				<?php $w87_core_cat = Tema::category( $w87_core_p['categories'] ); ?>
				<article class="w87-tema-tile<?php echo $w87_core_slug === $w87_core_sel ? ' is-selected' : ''; ?>" data-tema-item data-cat="<?php echo esc_attr( $w87_core_cat ); ?>" data-q="<?php echo esc_attr( strtolower( $w87_core_p['title'] . ' ' . implode( ' ', $w87_core_p['keywords'] ) . ' ' . $w87_core_p['description'] ) ); ?>">
					<a class="w87-tema-tile__thumb" href="<?php echo esc_url( Tema::url( 'patterns', array( 'pattern' => $w87_core_slug ) ) ); ?>" data-tema-thumb="
					<?php
					echo esc_attr(
						wp_json_encode(
							array(
								'type' => 'pattern',
								'id'   => $w87_core_slug,
							)
						)
					);
					?>
															"><span class="w87-tema-tag"><?php echo esc_html( $w87_core_cat ); ?></span></a>
					<b><?php echo esc_html( $w87_core_p['title'] ); ?></b>
					<div class="w87-tema-kit__acts">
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
							<?php $w87_core_form( 'insert', $w87_core_slug, 'patterns' ); ?>
							<button type="submit" class="w87-noto-btn is-sm is-cyan"><?php esc_html_e( '+ Insert', 'w87-core' ); ?></button>
						</form>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<p class="w87-tema-note" data-tema-empty hidden><?php esc_html_e( 'No patterns match.', 'w87-core' ); ?></p>
	</section>

	<aside class="w87-noto-card w87-tema-col is-side w87-tema-detail">
		<header><h2><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Pattern Preview', 'w87-core' ); ?></h2></header>
		<div class="w87-tema-pane" data-tema-pane="
		<?php
		echo esc_attr(
			wp_json_encode(
				array(
					'type' => 'pattern',
					'id'   => $w87_core_sel,
				)
			)
		);
		?>
		" data-tema-device="desktop" data-tema-controls></div>
		<h3><?php echo esc_html( $w87_core_sp['title'] ); ?> <span class="w87-tema-pill"><?php echo esc_html( Tema::category( $w87_core_sp['categories'] ) ); ?></span></h3>
		<p><?php echo esc_html( $w87_core_sp['description'] ); ?></p>
		<div class="w87-tema-actions">
			<button type="button" class="w87-noto-btn is-cyan"
			<?php
			$w87_core_pv(
				array(
					'type' => 'pattern',
					'id'   => $w87_core_sel,
				),
				$w87_core_sp['title']
			);
			?>
			><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?></button>
			<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
				<?php $w87_core_form( 'insert', $w87_core_sel, 'patterns' ); ?>
				<button type="submit" class="w87-noto-btn is-green"><?php esc_html_e( '+ Insert in a new page', 'w87-core' ); ?></button>
			</form>
			<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
				<?php $w87_core_form( 'synced', $w87_core_sel, 'patterns' ); ?>
				<button type="submit" class="w87-noto-btn"><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Make it a global section', 'w87-core' ); ?></button>
			</form>
		</div>
		<dl class="w87-tema-facts">
			<dt><?php esc_html_e( 'Category', 'w87-core' ); ?></dt><dd><?php echo esc_html( Tema::category( $w87_core_sp['categories'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Tags', 'w87-core' ); ?></dt><dd><?php echo esc_html( implode( ', ', $w87_core_sp['keywords'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Works in', 'w87-core' ); ?></dt><dd><?php esc_html_e( 'W87 Tema 1.0+, the WordPress block editor (and Viza when it arrives)', 'w87-core' ); ?></dd>
			<dt><?php esc_html_e( 'Also in the editor', 'w87-core' ); ?></dt><dd><?php esc_html_e( 'When Tema is active, every pattern is in the block inserter under “Tema”.', 'w87-core' ); ?></dd>
		</dl>
	</aside>
</div>
