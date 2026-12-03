<?php
/**
 * Title: Call to action band
 * Slug: w87-tema/cta-band
 * Categories: w87-tema-cta, featured
 * Description: Centred call to action on the dawn gradient.
 * Keywords: cta, call to action, contact
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"tema-band","style":{"spacing":{"padding":{"top":"72px","bottom":"72px"}}},"gradient":"dawn","textColor":"white","layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-group alignfull tema-band has-white-color has-text-color has-dawn-gradient-background has-background" style="padding-top:72px;padding-bottom:72px"><!-- wp:group {"className":"tema-cta","layout":{"type":"constrained"}} -->
<div class="wp-block-group tema-cta"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center"><?php echo esc_html_x( 'Ready to build something exceptional?', 'Pattern content', 'w87-tema' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><?php echo esc_html_x( 'Tell us about your project. We\'ll take it from there.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/"><?php echo esc_html_x( 'Start a project →', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
