<?php
/**
 * Search box that narrows the cards on a workspace screen as you type.
 * Needs JavaScript; without it the box is hidden.
 *
 * @package W87Core
 *
 * @var string $w87_core_find Placeholder.
 */

use W87\Core\UI;

defined( 'ABSPATH' ) || exit;
?>
				<label class="w87-cc-search w87-ws-find" hidden>
					<?php echo UI::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<span class="screen-reader-text"><?php echo esc_html( $w87_core_find ); ?></span>
					<input type="search" data-w87-find placeholder="<?php echo esc_attr( $w87_core_find ); ?>" autocomplete="off">
				</label>
