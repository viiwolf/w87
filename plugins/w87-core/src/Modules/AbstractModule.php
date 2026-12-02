<?php
/**
 * Base class with sensible defaults for modules.
 *
 * @package W87Core
 */

namespace W87\Core\Modules;

use W87\Core\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Defaults: visible in both experiences to anyone who can open the Command Center.
 */
abstract class AbstractModule implements Module {

	/**
	 * Capability.
	 *
	 * @return string
	 */
	public function capability() {
		return Permissions::CAP_ACCESS;
	}

	/**
	 * Experiences.
	 *
	 * @return string[]
	 */
	public function experiences() {
		return array( Permissions::STUDIO, Permissions::CLIENT );
	}

	/**
	 * Area.
	 *
	 * @return string
	 */
	public function area() {
		return 'main';
	}

	/**
	 * Priority.
	 *
	 * @return int
	 */
	public function priority() {
		return 50;
	}
}
