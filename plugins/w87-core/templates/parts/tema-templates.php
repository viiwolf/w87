<?php
/**
 * W87 Tema > Templates.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Tema;
use W87\Core\Tema\Sections;

defined( 'ABSPATH' ) || exit;

$w87_core_tpls = $w87_core['templates'];
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$w87_core_sel = isset( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : '';
if ( ! isset( $w87_core_tpls[ $w87_core_sel ] ) ) {
	$w87_core_sel = isset( $w87_core_tpls['page'] ) ? 'page' : (string) key( $w87_core_tpls );
}
$w87_core_about = array(
	'index'       => __( 'Used when no other template fits. Lists your latest posts.', 'w87-core' ),
	'home'        => __( 'Your blog or journal page: a grid of posts with images.', 'w87-core' ),
	'front-page'  => __( 'Your home page.', 'w87-core' ),
	'page'        => __( 'Standard page with a title.', 'w87-core' ),
	'page-canvas' => __( 'Full-width page with no title, for designed pages built from sections. Site kits use it.', 'w87-core' ),
	'page-legal'  => __( 'Readable text page for privacy, terms and policies.', 'w87-core' ),
	'single'      => __( 'One blog post.', 'w87-core' ),
	'archive'     => __( 'Category, tag and date lists.', 'w87-core' ),
	'search'      => __( 'Search results.', 'w87-core' ),
	'404'         => __( 'Shown when a page is not found.', 'w87-core' ),
);
$w87_core_kind  = static function ( $slug ) {
	return 0 === strpos( $slug, 'page' ) || 'front-page' === $slug ? __( 'Page', 'w87-core' ) : __( 'Site', 'w87-core' );
};
require __DIR__ . '/tema-stats.php';
?>
<div class="w87-tema-grid">
	<section class="w87-noto-card w87-tema-col">
		<header><h2><?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Template Library', 'w87-core' ); ?> <small><?php esc_html_e( 'Every page type on your site. Preview with your brand or the original design.', 'w87-core' ); ?></small></h2></header>
		<div class="w87-tema-tiles">
			<?php foreach ( $w87_core_tpls as $w87_core_slug => $w87_core_title ) : ?>
				<a class="w87-tema-tile<?php echo $w87_core_slug === $w87_core_sel ? ' is-selected' : ''; ?>" href="<?php echo esc_url( Tema::url( 'templates', array( 'template' => $w87_core_slug ) ) ); ?>">
					<span class="w87-tema-tile__thumb" data-tema-thumb="
					<?php
					echo esc_attr(
						wp_json_encode(
							array(
								'type' => 'template',
								'id'   => $w87_core_slug,
							)
						)
					);
					?>
																		"></span>
					<b><?php echo esc_html( $w87_core_title ); ?></b>
					<span class="w87-tema-pill"><?php echo esc_html( $w87_core_kind( $w87_core_slug ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<aside class="w87-noto-card w87-tema-col is-side w87-tema-detail">
		<h2><?php echo esc_html( $w87_core_tpls[ $w87_core_sel ] ); ?> <span class="w87-tema-pill"><?php esc_html_e( 'Template', 'w87-core' ); ?></span></h2>
		<p><?php echo esc_html( isset( $w87_core_about[ $w87_core_sel ] ) ? $w87_core_about[ $w87_core_sel ] : '' ); ?></p>
		<div class="w87-tema-pane" data-tema-pane="
		<?php
		echo esc_attr(
			wp_json_encode(
				array(
					'type' => 'template',
					'id'   => $w87_core_sel,
				)
			)
		);
		?>
		" data-tema-device="desktop" data-tema-controls></div>
		<div class="w87-tema-safe">
			<?php echo $w87_core_icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
			<p><b><?php esc_html_e( 'Previewing never changes your live website.', 'w87-core' ); ?></b><?php esc_html_e( 'It shows a real page of your site in this template, with your Noto branding or the original design.', 'w87-core' ); ?></p>
		</div>
		<div class="w87-tema-actions">
			<button type="button" class="w87-noto-btn is-cyan"
			<?php
			$w87_core_pv(
				array(
					'type' => 'template',
					'id'   => $w87_core_sel,
				),
				$w87_core_tpls[ $w87_core_sel ]
			);
			?>
			><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?></button>
			<?php if ( $w87_core['status']['active'] ) : ?>
				<a class="w87-noto-btn is-primary" href="<?php echo esc_url( Sections::editor_url( 'wp_template', $w87_core_sel ) ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit in Site Editor', 'w87-core' ); ?></a>
			<?php else : ?>
				<span class="w87-noto-btn is-disabled" title="<?php esc_attr_e( 'WordPress edits templates of the active theme only.', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit after activating', 'w87-core' ); ?></span>
			<?php endif; ?>
			<span class="w87-noto-btn is-disabled" title="<?php echo esc_attr( \W87\Core\Admin\Tema::viza() ? __( 'Viza edits pages for now. Templates come in a later Viza release; until then use the Site Editor.', 'w87-core' ) : __( 'W87 Viza is planned. Until then, templates are edited in the WordPress Site Editor.', 'w87-core' ) ); ?>"><?php esc_html_e( 'Edit in Viza', 'w87-core' ); ?> <small><?php esc_html_e( 'Planned', 'w87-core' ); ?></small></span>
		</div>
	</aside>
</div>
