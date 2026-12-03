<?php
/**
 * Title: Contact panel
 * Slug: w87-tema/contact-panel
 * Categories: w87-tema-contact
 * Description: Two panels: an inquiry area for your form plugin or form block, and contact details with what to expect. Tema adds no form engine of its own.
 * Keywords: contact, form, email
 * Viewport Width: 1440
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/inc/site.php';

$w87_tema_mail = '' !== w87_tema_email() ? w87_tema_email() : 'hello@example.com';
?>
<!-- wp:group {"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}} -->
<div class="wp-block-group"><!-- wp:columns {"className":"tema-overlap"} -->
<div class="wp-block-columns tema-overlap"><!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%"><!-- wp:group {"className":"tema-panel","layout":{"type":"default"}} -->
<div class="wp-block-group tema-panel"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html_x( 'Project inquiry', 'Pattern content', 'w87-tema' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html_x( 'Tell us about your project and how we can help. We reply within one business day.', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"tema-form-note"} -->
<p class="tema-form-note"><?php echo esc_html_x( 'Add your contact form here (WPForms, Fluent Forms, Contact Form 7 or a form block).', 'Pattern content', 'w87-tema' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( 'mailto:' . $w87_tema_mail ); ?>"><?php echo esc_html_x( 'Email us', 'Pattern content', 'w87-tema' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"tema-panel","layout":{"type":"default"}} -->
<div class="wp-block-group tema-panel"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html_x( 'Let\'s connect', 'Pattern content', 'w87-tema' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( 'mailto:' . $w87_tema_mail ); ?>"><?php echo esc_html( $w87_tema_mail ); ?></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html_x( 'What to expect', 'Pattern content', 'w87-tema' ); ?></h3>
<!-- /wp:heading -->

<!-- wp:list {"className":"tema-checks"} -->
<ul class="wp-block-list tema-checks"><!-- wp:list-item -->
<li><?php echo esc_html_x( 'A quick reply', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'A free first consultation', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><?php echo esc_html_x( 'A clear proposal and timeline', 'Pattern content', 'w87-tema' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
