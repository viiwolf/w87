<?php
/**
 * Title: Header · transparent
 * Slug: w87-tema/header-transparent
 * Categories: w87-tema-global
 * Description: Sits over the first section (a photo hero) with white text, then turns solid on scroll. Best with a hero at the top of every page.
 * Keywords: header, navigation, menu, logo
 * Viewport Width: 1440
 * Block Types: core/template-part/header
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/inc/site.php';

$w87_tema_contact = w87_tema_contact_url();
?>
<!-- wp:group {"tagName":"header","className":"tema-header tema-header--overlay","style":{"spacing":{"padding":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<header class="wp-block-group tema-header tema-header--overlay" style="padding-top:0;padding-bottom:0"><!-- wp:group {"style":{"spacing":{"padding":{"top":"15px","bottom":"15px"}}},"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group" style="padding-top:15px;padding-bottom:15px"><!-- wp:group {"style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-logo {"width":54,"shouldSyncIcon":false} /-->

<!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group"><!-- wp:site-title {"level":0,"className":"tema-wordmark"} /-->

<!-- wp:site-tagline {"className":"tema-tagline"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"30px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:navigation {"overlayMenu":"mobile","layout":{"type":"flex","justifyContent":"right"},"style":{"spacing":{"blockGap":"30px"}}} /-->

<?php if ( '' !== $w87_tema_contact ) : ?>
<!-- wp:buttons {"className":"tema-header-cta"} -->
<div class="wp-block-buttons tema-header-cta"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $w87_tema_contact ); ?>"><?php echo esc_html_x( 'Get in touch →', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<?php endif; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
