<?php
/**
 * Settings > Products: one card per W87 product on this site.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\SettingsPage;

defined( 'ABSPATH' ) || exit;
?>
<section class="w87-set-panel">
	<div class="w87-set-cards">
		<?php foreach ( $w87_core['products'] as $w87_core_p ) : ?>
			<article class="w87-set-product">
				<header>
					<span class="w87-set-product__icon"><?php echo $w87_core_icon( $w87_core_p['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
					<h2><?php echo esc_html( $w87_core_p['name'] ); ?></h2>
				</header>
				<?php if ( null !== $w87_core_p['switch'] ) : ?>
					<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-set-autosave">
						<input type="hidden" name="action" value="<?php echo esc_attr( SettingsPage::ACTION ); ?>">
						<input type="hidden" name="product" value="<?php echo esc_attr( $w87_core_p['slug'] ); ?>">
						<?php wp_nonce_field( SettingsPage::ACTION ); ?>
						<?php $w87_core_switch( 'enabled', __( 'On for this site (optional)', 'w87-core' ), $w87_core_p['switch'] ); ?>
						<noscript><button type="submit" class="w87-noto-btn is-sm"><?php esc_html_e( 'Save', 'w87-core' ); ?></button></noscript>
					</form>
				<?php elseif ( '' !== $w87_core_p['status'] ) : ?>
					<p class="w87-set-product__status"><?php echo esc_html( $w87_core_p['status'] ); ?></p>
				<?php endif; ?>
				<footer>
					<?php
					if ( '' !== $w87_core_p['link'] ) {
						$w87_core_link( $w87_core_p['link'], $w87_core_p['button'] );
					}
					?>
				</footer>
			</article>
		<?php endforeach; ?>
		<article class="w87-set-product">
			<header>
				<span class="w87-set-product__icon"><?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
				<h2><?php esc_html_e( 'Coming later', 'w87-core' ); ?><small><?php echo esc_html( $w87_core['later'] ); ?></small></h2>
			</header>
			<footer></footer>
		</article>
	</div>
</section>
<script>
document.querySelectorAll( '.w87-set-autosave input[type="checkbox"]' ).forEach( function ( box ) {
	box.addEventListener( 'change', function () { box.form.submit(); } );
} );
</script>
