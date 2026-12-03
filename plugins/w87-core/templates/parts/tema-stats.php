<?php
/**
 * W87 Tema stats row: real counts only, with the theme status card.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

defined( 'ABSPATH' ) || exit;

$w87_core_sc  = $w87_core['counts'];
$w87_core_st  = $w87_core['status'];
$w87_core_row = array(
	array( 'layers', __( 'Site Kits', 'w87-core' ), $w87_core_sc['kits'] ),
	array( 'calendar', __( 'Templates', 'w87-core' ), $w87_core_sc['templates'] ),
	array( 'cards', __( 'Patterns', 'w87-core' ), $w87_core_sc['patterns'] ),
	array( 'box', __( 'Global Sections', 'w87-core' ), $w87_core_sc['global'] ),
	array( 'monitor', __( 'Headers & Footers', 'w87-core' ), $w87_core_sc['headers'] + $w87_core_sc['footers'] ),
);
if ( 'parts' === $w87_core['tab'] ) {
	$w87_core_row = array(
		array( 'monitor', __( 'Header presets', 'w87-core' ), $w87_core_sc['headers'] ),
		array( 'monitor', __( 'Footer presets', 'w87-core' ), $w87_core_sc['footers'] ),
		array( 'box', __( 'Global Sections', 'w87-core' ), $w87_core_sc['global'] ),
		array( 'calendar', __( 'Templates using them', 'w87-core' ), $w87_core_sc['templates'] ),
	);
} elseif ( 'kits' === $w87_core['tab'] ) {
	$w87_core_row = array(
		array( 'layers', __( 'Site Kits', 'w87-core' ), $w87_core_sc['kits'] ),
		array( 'page', __( 'Kit pages', 'w87-core' ), $w87_core_sc['kitpages'] ),
		array( 'cards', __( 'Patterns', 'w87-core' ), $w87_core_sc['patterns'] ),
		array( 'calendar', __( 'Templates', 'w87-core' ), $w87_core_sc['templates'] ),
	);
}
$w87_core_state = $w87_core_st['active'] ? array( 'is-good', __( 'Active', 'w87-core' ) ) : array( 'is-ready', __( 'Installed, not active', 'w87-core' ) );
?>
<section class="w87-tema-stats" aria-label="<?php esc_attr_e( 'W87 Tema at a glance', 'w87-core' ); ?>">
	<?php foreach ( $w87_core_row as $w87_core_s ) : ?>
		<div class="w87-tema-stat">
			<?php echo $w87_core_icon( $w87_core_s[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
			<span><small><?php echo esc_html( $w87_core_s[1] ); ?></small><b><?php echo esc_html( number_format_i18n( $w87_core_s[2] ) ); ?></b></span>
		</div>
	<?php endforeach; ?>
	<div class="w87-tema-stat is-theme">
		<?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
		<span><small><?php esc_html_e( 'Active theme', 'w87-core' ); ?></small><b class="is-text"><?php echo esc_html( $w87_core['theme']->get( 'Name' ) ); ?></b></span>
	</div>
	<div class="w87-tema-badge <?php echo esc_attr( $w87_core_state[0] ); ?>">
		<?php echo $w87_core_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
		<span>
			<b>
			<?php
			/* translators: %s: Tema version. */
			echo esc_html( sprintf( __( 'W87 Tema v%s', 'w87-core' ), $w87_core_st['version'] ) );
			if ( ! empty( $w87_core_st['child'] ) ) {
				echo ' <small>' . esc_html__( '+ child theme', 'w87-core' ) . '</small>';
			}
			?>
			</b>
			<em><?php echo esc_html( $w87_core_state[1] ); ?></em>
		</span>
	</div>
</section>
