<?php
/**
 * Title: Hero · photo
 * Slug: w87-tema/hero-photo
 * Categories: w87-tema-hero, featured
 * Description: Full-width photo hero with eyebrow, three-line headline, lead text and two buttons. Text sits on a night gradient.
 * Keywords: hero, banner, headline, cta
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"url":"<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/hero-neon-wolf.webp","dimRatio":50,"overlayColor":"night","minHeight":600,"align":"full","className":"tema-hero has-strip","layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-cover alignfull tema-hero has-strip" style="min-height:600px"><span aria-hidden="true" class="wp-block-cover__background has-night-background-color has-background-dim"></span><img class="wp-block-cover__image-background" alt="" src="<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/hero-neon-wolf.webp" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:group {"layout":{"type":"constrained","contentSize":"620px","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"tema-eyebrow"} -->
<p class="tema-eyebrow"><?php echo esc_html_x( 'Premium digital solutions', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php echo esc_html_x( 'Design.', 'Pattern content', 'w87-tema' ); ?><br><?php echo esc_html_x( 'Build.', 'Pattern content', 'w87-tema' ); ?><br><mark class="tema-accent-text"><?php echo esc_html_x( 'Elevate.', 'Pattern content', 'w87-tema' ); ?></mark></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tema-lede"} -->
<p class="tema-lede"><?php echo esc_html_x( 'Custom websites, brand design, and digital experiences for businesses ready to grow, compete, and lead.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/"><?php echo esc_html_x( 'Start a project →', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/portfolio/"><?php echo esc_html_x( 'View portfolio', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->
