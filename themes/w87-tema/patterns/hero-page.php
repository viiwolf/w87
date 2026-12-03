<?php
/**
 * Title: Hero · page
 * Slug: w87-tema/hero-page
 * Categories: w87-tema-hero
 * Description: Shorter photo hero for inner pages.
 * Keywords: hero, page title
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"url":"<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/hero-neon-wolf.webp","dimRatio":50,"overlayColor":"night","minHeight":440,"align":"full","className":"tema-hero tema-hero--sub","layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-cover alignfull tema-hero tema-hero--sub" style="min-height:440px"><span aria-hidden="true" class="wp-block-cover__background has-night-background-color has-background-dim"></span><img class="wp-block-cover__image-background" alt="" src="<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/hero-neon-wolf.webp" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:group {"layout":{"type":"constrained","contentSize":"620px","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"tema-eyebrow"} -->
<p class="tema-eyebrow"><?php echo esc_html_x( 'Our services', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php echo esc_html_x( 'Design that', 'Pattern content', 'w87-tema' ); ?> <mark class="tema-accent-text"><?php echo esc_html_x( 'works.', 'Pattern content', 'w87-tema' ); ?></mark></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tema-lede"} -->
<p class="tema-lede"><?php echo esc_html_x( 'Websites, branding and graphic design for businesses that want to stand out.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->
