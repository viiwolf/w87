<?php
/**
 * Values a module needs while rendering.
 *
 * @package W87Core
 */

namespace W87\Core\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only rendering context.
 */
final class Context {

	/**
	 * Experience being shown: studio or client.
	 *
	 * @var string
	 */
	public $view;

	/**
	 * True when an administrator previews the Client view.
	 *
	 * @var bool
	 */
	public $is_preview;

	/**
	 * Current user.
	 *
	 * @var \WP_User
	 */
	public $user;

	/**
	 * Constructor.
	 *
	 * @param string   $view       Experience being shown.
	 * @param bool     $is_preview Client preview flag.
	 * @param \WP_User $user       Current user.
	 */
	public function __construct( $view, $is_preview, $user ) {
		$this->view       = $view;
		$this->is_preview = (bool) $is_preview;
		$this->user       = $user;
	}

	/**
	 * Whether the current view is Studio.
	 *
	 * @return bool
	 */
	public function is_studio() {
		return 'studio' === $this->view;
	}

	/**
	 * Whether the real user may do something. Previews never change real permissions.
	 *
	 * @param string $capability Capability.
	 * @return bool
	 */
	public function can( $capability ) {
		return user_can( $this->user, $capability );
	}
}
