<?php
/**
 * Title: Featured work
 * Slug: w87-tema/featured-work
 * Categories: w87-tema-sections, featured
 * Description: Four portfolio cards with a framed screenshot, title and category link. Replace the placeholder images with your projects (from Medi or Lumi).
 * Keywords: portfolio, work, projects, cards
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"style":{"spacing":{"padding":{"top":"var(--wp--preset--spacing--70)","bottom":"var(--wp--preset--spacing--70)"}}},"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:paragraph {"align":"center","className":"tema-eyebrow"} -->
<p class="has-text-align-center tema-eyebrow"><?php echo esc_html_x( 'Featured work', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:columns {"className":"tema-cards"} -->
<div class="wp-block-columns tema-cards"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-card tema-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card tema-reveal"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tema-shot"} -->
<figure class="wp-block-image size-full tema-shot"><img src="<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/placeholder-project.svg" alt="<?php echo esc_html_x( 'Project image', 'Pattern content', 'w87-tema' ); ?>"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"tema-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card__body"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Project one', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tema-card__link"} -->
<p class="tema-card__link"><a href="#"><?php echo esc_html_x( 'Website design / Corporate', 'Pattern content', 'w87-tema' ); ?> →</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-card tema-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card tema-reveal"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tema-shot"} -->
<figure class="wp-block-image size-full tema-shot"><img src="<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/placeholder-project.svg" alt="<?php echo esc_html_x( 'Project image', 'Pattern content', 'w87-tema' ); ?>"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"tema-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card__body"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Project two', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tema-card__link"} -->
<p class="tema-card__link"><a href="#"><?php echo esc_html_x( 'E-commerce / Retail', 'Pattern content', 'w87-tema' ); ?> →</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-card tema-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card tema-reveal"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tema-shot"} -->
<figure class="wp-block-image size-full tema-shot"><img src="<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/placeholder-project.svg" alt="<?php echo esc_html_x( 'Project image', 'Pattern content', 'w87-tema' ); ?>"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"tema-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card__body"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Project three', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tema-card__link"} -->
<p class="tema-card__link"><a href="#"><?php echo esc_html_x( 'Website design / Travel', 'Pattern content', 'w87-tema' ); ?> →</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-card tema-reveal","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card tema-reveal"><!-- wp:image {"sizeSlug":"full","linkDestination":"none","className":"tema-shot"} -->
<figure class="wp-block-image size-full tema-shot"><img src="<?php echo esc_url( wp_get_theme( 'w87-tema' )->get_stylesheet_directory_uri() ); ?>/assets/images/placeholder-project.svg" alt="<?php echo esc_html_x( 'Project image', 'Pattern content', 'w87-tema' ); ?>"/></figure>
<!-- /wp:image -->

<!-- wp:group {"className":"tema-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group tema-card__body"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Project four', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"tema-card__link"} -->
<p class="tema-card__link"><a href="#"><?php echo esc_html_x( 'Website design / Wellness', 'Pattern content', 'w87-tema' ); ?> →</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
