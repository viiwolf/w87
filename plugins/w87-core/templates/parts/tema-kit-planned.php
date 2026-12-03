<?php
/**
 * The kits planned next, shown honestly as "Coming next".
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

$w87_core_next  = array(
	array( __( 'Wellness', 'w87-core' ), __( 'Spa, health & healing', 'w87-core' ) ),
	array( __( 'E-commerce', 'w87-core' ), __( 'Modern online store', 'w87-core' ) ),
	array( __( 'Hospitality', 'w87-core' ), __( 'Hotels, resorts & venues', 'w87-core' ) ),
	array( __( 'Restaurant', 'w87-core' ), __( 'Restaurants, cafés & bars', 'w87-core' ) ),
	array( __( 'Transportation & Tourism', 'w87-core' ), __( 'Tours, transfers & travel', 'w87-core' ) ),
	array( __( 'Music & Entertainment', 'w87-core' ), __( 'Artists, studios & events', 'w87-core' ) ),
	array( __( 'Photography & Visual Arts', 'w87-core' ), __( 'Portfolios & galleries', 'w87-core' ) ),
);
$w87_core_limit = isset( $w87_core_next_limit ) ? (int) $w87_core_next_limit : count( $w87_core_next );
foreach ( array_slice( $w87_core_next, 0, $w87_core_limit ) as $w87_core_n ) :
	?>
	<article class="w87-tema-kit is-planned">
		<div class="w87-tema-kit__img"><span class="w87-tema-tag"><?php esc_html_e( 'Coming next', 'w87-core' ); ?></span><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></div>
		<div class="w87-tema-kit__body">
			<h3><?php echo esc_html( $w87_core_n[0] ); ?></h3>
			<p><?php echo esc_html( $w87_core_n[1] ); ?></p>
		</div>
	</article>
	<?php
endforeach;
