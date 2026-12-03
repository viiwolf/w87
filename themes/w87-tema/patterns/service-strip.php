<?php
/**
 * Title: Service strip
 * Slug: w87-tema/service-strip
 * Categories: w87-tema-sections, featured
 * Description: Four services with icons on a white card. Place it right after a hero; it overlaps the hero edge.
 * Keywords: services, features, icons
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-group"><!-- wp:columns {"className":"tema-strip tema-reveal"} -->
<div class="wp-block-columns tema-strip tema-reveal"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-icon tema-icon--monitor","layout":{"type":"default"}} -->
<div class="wp-block-group tema-icon tema-icon--monitor"></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Web design', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Custom, high-performance WordPress websites that convert.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-icon tema-icon--layers","layout":{"type":"default"}} -->
<div class="wp-block-group tema-icon tema-icon--layers"></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Branding', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Cohesive brand identity, visual systems, and creative assets.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-icon tema-icon--brush","layout":{"type":"default"}} -->
<div class="wp-block-group tema-icon tema-icon--brush"></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Graphic design', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Print, digital, and marketing design that tells your story with impact.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-icon tema-icon--gear","layout":{"type":"default"}} -->
<div class="wp-block-group tema-icon tema-icon--gear"></div>
<!-- /wp:group -->

<!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'Site management', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Reliable updates, performance tuning, and ongoing support you can count on.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
