<?php
/**
 * Title: Service cards
 * Slug: w87-tema/service-cards
 * Categories: w87-tema-sections
 * Description: Two large service panels with a checklist, a price line (set in Alata) and a button. Replace the $X,XXX prices with yours.
 * Keywords: services, pricing, panels
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-group"><!-- wp:columns {"className":"tema-overlap"} -->
<div class="wp-block-columns tema-overlap"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-panel","layout":{"type":"default"}} -->
<div class="wp-block-group tema-panel"><!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:group {"className":"tema-icon tema-icon--monitor","layout":{"type":"default"}} -->
<div class="wp-block-group tema-icon tema-icon--monitor"></div>
<!-- /wp:group -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html_x( 'Web design', 'Pattern content', 'w87-tema' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'High-performance websites that drive results', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Custom WordPress websites built for credibility, visibility and growth.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"tema-checks"} -->
<ul class="wp-block-list tema-checks"><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Custom design, no templates', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Mobile-first and fast', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'SEO-ready structure', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Easy to update', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"tema-price"} -->
<p class="tema-price"><?php echo esc_html_x( 'Starting at', 'Pattern content', 'w87-tema' ); ?> <b>$X,XXX</b></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/"><?php echo esc_html_x( 'Talk to us', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-panel","layout":{"type":"default"}} -->
<div class="wp-block-group tema-panel"><!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:group {"className":"tema-icon tema-icon--brush","layout":{"type":"default"}} -->
<div class="wp-block-group tema-icon tema-icon--brush"></div>
<!-- /wp:group -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html_x( 'Graphic design', 'Pattern content', 'w87-tema' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'Visual brands that make an impact', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Logos, brand systems and marketing design that people remember.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"tema-checks"} -->
<ul class="wp-block-list tema-checks"><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Logo and identity', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Brand guidelines', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Print and social graphics', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'Packaging and signage', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"tema-price"} -->
<p class="tema-price"><?php echo esc_html_x( 'Starting at', 'Pattern content', 'w87-tema' ); ?> <b>$XXX</b></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/"><?php echo esc_html_x( 'Talk to us', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
