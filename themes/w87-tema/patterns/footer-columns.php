<?php
/**
 * Title: Footer · columns
 * Slug: w87-tema/footer-columns
 * Categories: w87-tema-global
 * Description: Site footer: logo, name and tagline, the site's own pages, the contact email and a Get in touch button, and a bottom bar. Only real pages and the email from Theme Settings are shown. A global section used by the footer template part.
 * Keywords: footer, links
 * Viewport Width: 1440
 * Block Types: core/template-part/footer
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/inc/site.php';

$w87_tema_pages   = w87_tema_footer_pages();
$w87_tema_email   = w87_tema_email();
$w87_tema_contact = w87_tema_contact_url();
$w87_tema_privacy = get_privacy_policy_url();
$w87_tema_tagline = get_bloginfo( 'description' );
?>
<!-- wp:group {"tagName":"footer","className":"tema-footer","backgroundColor":"night","textColor":"white","layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<footer class="wp-block-group tema-footer has-white-color has-text-color has-night-background-color has-background"><!-- wp:columns {"style":{"spacing":{"padding":{"top":"60px","bottom":"40px"}}}} -->
<div class="wp-block-columns" style="padding-top:60px;padding-bottom:40px"><!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":54,"shouldSyncIcon":false} /-->

<!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group"><!-- wp:site-title {"level":0,"className":"tema-wordmark"} /-->

<!-- wp:site-tagline {"className":"tema-tagline"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->
<?php if ( $w87_tema_pages ) : ?>

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'Explore', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><?php foreach ( $w87_tema_pages as $w87_tema_p ) : ?><!-- wp:list-item -->
<li><a href="<?php echo esc_url( $w87_tema_p['url'] ); ?>"><?php echo esc_html( $w87_tema_p['title'] ); ?></a></li>
<!-- /wp:list-item --><?php endforeach; ?></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->
<?php endif; ?>
<?php if ( '' !== $w87_tema_email || '' !== $w87_tema_contact ) : ?>

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading"><?php echo esc_html_x( 'Get in touch', 'Pattern content', 'w87-tema' ); ?></h4>
<!-- /wp:heading -->
<?php if ( '' !== $w87_tema_email ) : ?>

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( 'mailto:' . $w87_tema_email ); ?>"><?php echo esc_html( $w87_tema_email ); ?></a></p>
<!-- /wp:paragraph -->
<?php endif; ?>
<?php if ( '' !== $w87_tema_contact ) : ?>

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $w87_tema_contact ); ?>"><?php echo esc_html_x( 'Get in touch →', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<?php endif; ?></div>
<!-- /wp:column -->
<?php endif; ?></div>
<!-- /wp:columns -->

<!-- wp:group {"className":"tema-foot-bot","style":{"spacing":{"padding":{"top":"18px","bottom":"18px"}}},"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group tema-foot-bot" style="padding-top:18px;padding-bottom:18px"><!-- wp:paragraph -->
<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. <?php echo esc_html_x( 'All rights reserved.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->
<?php if ( '' !== $w87_tema_privacy ) : ?>

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( $w87_tema_privacy ); ?>"><?php echo esc_html_x( 'Privacy Policy', 'Pattern content', 'w87-tema' ); ?></a></p>
<!-- /wp:paragraph -->
<?php endif; ?></div>
<!-- /wp:group --></footer>
<!-- /wp:group -->
