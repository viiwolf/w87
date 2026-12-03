<?php
/**
 * Title: Footer · minimal
 * Slug: w87-tema/footer-minimal
 * Categories: w87-tema-global
 * Description: One slim row: site name, menu and copyright. For simple sites and landing pages.
 * Keywords: footer, links, copyright
 * Viewport Width: 1440
 * Block Types: core/template-part/footer
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"footer","className":"tema-footer tema-footer--minimal","backgroundColor":"night","textColor":"white","style":{"spacing":{"padding":{"top":"28px","bottom":"28px"}}},"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<footer class="wp-block-group tema-footer tema-footer--minimal has-white-color has-text-color has-night-background-color has-background" style="padding-top:28px;padding-bottom:28px"><!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group"><!-- wp:site-title {"level":0,"className":"tema-wordmark tema-wordmark--small"} /-->

<!-- wp:navigation {"overlayMenu":"never","layout":{"type":"flex"},"style":{"spacing":{"blockGap":"24px"}}} /-->

<!-- wp:paragraph {"className":"tema-foot-copy"} -->
<p class="tema-foot-copy">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></footer>
<!-- /wp:group -->