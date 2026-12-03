<?php
/**
 * W87 Tema preview canvas: a kit page, a pattern or a header/footer, drawn
 * with the Tema theme for one administrator's preview request.
 *
 * @package W87Core
 */

use W87\Core\Tema\Library;
use W87\Core\Tema\Preview;

defined( 'ABSPATH' ) || exit;

$w87_core_pv = Preview::$current ? Preview::$current->canvas() : array(
	'header'  => true,
	'footer'  => true,
	'content' => '',
);

// In a kit preview the header menu shows the kit's own pages.
if ( ! empty( $w87_core_pv['kit'] ) ) {
	$w87_core_kit = $w87_core_pv['kit'];
	$w87_core_now = $w87_core_pv['page'];
	add_filter(
		'render_block',
		static function ( $html, $block ) use ( $w87_core_kit, $w87_core_now ) {
			if ( 'core/navigation' !== $block['blockName'] ) {
				return $html;
			}
			$token = Preview::$current ? Preview::$current->active()['token'] : '';
			$items = '';
			foreach ( $w87_core_kit['pages'] as $page ) {
				$url    = add_query_arg(
					array(
						Preview::QUERY  => $token,
						'w87_tema_page' => $page['slug'],
					),
					home_url( '/' )
				);
				$items .= '<li class="wp-block-navigation-item' . ( $page['slug'] === $w87_core_now ? ' current-menu-item' : '' ) . '"><a class="wp-block-navigation-item__content" href="' . esc_url( $url ) . '">' . esc_html( $page['title'] ) . '</a></li>';
			}
			return '<nav class="wp-block-navigation is-layout-flex tema-kit-nav" aria-label="' . esc_attr__( 'Kit pages', 'w87-core' ) . '"><ul class="wp-block-navigation__container is-layout-flex" style="gap:30px;list-style:none;margin:0;padding:0">' . $items . '</ul></nav>';
		},
		10,
		2
	);
}

// A kit with its own header and footer shows them, with links that stay in the preview.
$w87_core_parts = array();
if ( ! empty( $w87_core_pv['kit'] ) ) {
	$w87_core_link = static function ( $slug ) {
		return add_query_arg(
			array(
				Preview::QUERY  => Preview::$current ? Preview::$current->active()['token'] : '',
				'w87_tema_page' => $slug,
			),
			home_url( '/' )
		);
	};
	foreach ( array( 'header', 'footer' ) as $w87_core_area ) {
		$w87_core_parts[ $w87_core_area ] = Library::kit_part( $w87_core_pv['kit'], $w87_core_area, $w87_core_link );
	}
}
$w87_core_markup = '';
if ( $w87_core_pv['header'] ) {
	$w87_core_markup .= ! empty( $w87_core_parts['header'] ) ? $w87_core_parts['header'] : '<!-- wp:template-part {"slug":"header","theme":"' . Library::site_theme() . '","tagName":"div"} /-->';
}
$w87_core_markup .= '<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"0","bottom":"0"},"blockGap":"0"}},"layout":{"type":"default"}} --><main class="wp-block-group" style="padding-top:0;padding-bottom:0">' . $w87_core_pv['content'] . '</main><!-- /wp:group -->';
if ( $w87_core_pv['footer'] ) {
	$w87_core_markup .= ! empty( $w87_core_parts['footer'] ) ? $w87_core_parts['footer'] : '<!-- wp:template-part {"slug":"footer","theme":"' . Library::site_theme() . '","tagName":"div"} /-->';
}
// Render before wp_head, as WordPress does for block themes, so block styles load.
$w87_core_html = do_blocks( $w87_core_markup );
$w87_core_html = wptexturize( $w87_core_html );
$w87_core_html = convert_smilies( $w87_core_html );
$w87_core_html = wp_filter_content_tags( $w87_core_html, 'template' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'w87-tema-preview' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php echo $w87_core_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered blocks from the Tema theme. ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
