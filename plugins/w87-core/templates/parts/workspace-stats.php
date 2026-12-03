<?php
/**
 * Summary cards for the workspace screens.
 *
 * @package W87Core
 *
 * @var array $w87_core_stats Rows of [icon, label, value, note, tone].
 */

use W87\Core\UI;

defined( 'ABSPATH' ) || exit;
?>
			<div class="w87-ws-sum">
				<?php foreach ( $w87_core_stats as $w87_core_stat ) : ?>
					<div class="w87-cc-stat w87-cc-stat--<?php echo esc_attr( $w87_core_stat[4] ); ?>">
						<span class="w87-cc-stat__icon"><?php echo UI::icon( $w87_core_stat[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						<span class="w87-cc-stat__body">
							<span class="w87-cc-stat__label"><?php echo esc_html( $w87_core_stat[1] ); ?></span>
							<span class="w87-cc-stat__row"><strong><?php echo esc_html( $w87_core_stat[2] ); ?></strong><small><?php echo esc_html( $w87_core_stat[3] ); ?></small></span>
						</span>
					</div>
				<?php endforeach; ?>
			</div>
