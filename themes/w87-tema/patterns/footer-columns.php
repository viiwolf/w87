<?php
/**
 * Title: Footer · columns
 * Slug: w87-tema/footer-columns
 * Categories: w87-tema-global
 * Description: Site footer: logo and name, two link columns, contact email and a button, and a bottom bar. A global section used by the footer template part.
 * Keywords: footer, links
 * Viewport Width: 1440
 * Block Types: core/template-part/footer
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"footer","className":"tema-footer","backgroundColor":"night","textColor":"white","layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<footer class="wp-block-group tema-footer has-white-color has-text-color has-night-background-color has-background"><!-- wp:columns {"style":{"spacing":{"padding":{"top":"60px","bottom":"40px"}}}} -->
<div class="wp-block-columns"><!-- wp:column {"width":"28%"} -->
<div class="wp-block-column" style="flex-basis:28%"><!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":54,"shouldSyncIcon":false} /-->

<!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group"><!-- wp:site-title {"className":"tema-wordmark"} /-->

<!-- wp:site-tagline {"className":"tema-tagline"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'Services', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><a href="/services/"><?php echo esc_html_x( 'Web design', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="/services/"><?php echo esc_html_x( 'Graphic design', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="/services/"><?php echo esc_html_x( 'Branding', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="/services/"><?php echo esc_html_x( 'Site management', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'Company', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><a href="/about/"><?php echo esc_html_x( 'About', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="/portfolio/"><?php echo esc_html_x( 'Portfolio', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="/insights/"><?php echo esc_html_x( 'Insights', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="/contact/"><?php echo esc_html_x( 'Contact', 'Pattern content', 'w87-tema' ); ?></a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'Let\'s connect', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="mailto:hello@example.com">hello@example.com</a></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/"><?php echo esc_html_x( 'Start a project →', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"className":"tema-foot-bot","style":{"spacing":{"padding":{"top":"18px","bottom":"18px"}}},"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group tema-foot-bot" style="padding-top:18px;padding-bottom:18px"><!-- wp:paragraph -->
<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. <?php echo esc_html_x( 'All rights reserved.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Design / Build / Elevate', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></footer>
<!-- /wp:group -->
