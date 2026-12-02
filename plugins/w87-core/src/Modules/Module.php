<?php
/**
 * Contract for a Command Center module.
 *
 * @package W87Core
 */

namespace W87\Core\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * A module is one card or section of the Command Center. Built-in sections and
 * W87 products use the same contract.
 */
interface Module {

	/**
	 * Unique id, lowercase letters, numbers and dashes.
	 *
	 * @return string
	 */
	public function id();

	/**
	 * Title shown on the card.
	 *
	 * @return string
	 */
	public function label();

	/**
	 * Capability a user needs to see the module. Checked on the server.
	 *
	 * @return string
	 */
	public function capability();

	/**
	 * Experiences the module appears in: 'studio', 'client' or both.
	 *
	 * @return string[]
	 */
	public function experiences();

	/**
	 * Layout area: 'main' or 'side'.
	 *
	 * @return string
	 */
	public function area();

	/**
	 * Sort order inside its area. Lower comes first.
	 *
	 * @return int
	 */
	public function priority();

	/**
	 * Print the module body. Output must be escaped.
	 *
	 * @param Context $context Rendering context.
	 * @return void
	 */
	public function render( Context $context );
}
