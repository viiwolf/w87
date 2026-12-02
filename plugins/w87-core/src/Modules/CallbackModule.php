<?php
/**
 * A module defined by an array and a render callback.
 *
 * @package W87Core
 */

namespace W87\Core\Modules;

use W87\Core\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Lets built-in sections and simple product cards register without a class of their own.
 *
 * Example:
 *
 *     $registry->register( new CallbackModule( array(
 *         'id'          => 'lumi-library',
 *         'label'       => 'Lumi library',
 *         'capability'  => 'upload_files',
 *         'experiences' => array( 'studio' ),
 *         'render'      => 'my_lumi_render_card',
 *     ) ) );
 */
final class CallbackModule implements Module {

	/**
	 * Definition.
	 *
	 * @var array<string,mixed>
	 */
	private $def;

	/**
	 * Constructor.
	 *
	 * @param array<string,mixed> $def Definition: id, label, capability, experiences, area, priority, render.
	 */
	public function __construct( array $def ) {
		$this->def = array_merge(
			array(
				'id'          => '',
				'label'       => '',
				'capability'  => Permissions::CAP_ACCESS,
				'experiences' => array( Permissions::STUDIO, Permissions::CLIENT ),
				'area'        => 'main',
				'priority'    => 50,
				'render'      => null,
			),
			$def
		);
	}

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return (string) $this->def['id'];
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return (string) $this->def['label'];
	}

	/**
	 * Capability.
	 *
	 * @return string
	 */
	public function capability() {
		return (string) $this->def['capability'];
	}

	/**
	 * Experiences.
	 *
	 * @return string[]
	 */
	public function experiences() {
		return (array) $this->def['experiences'];
	}

	/**
	 * Area.
	 *
	 * @return string
	 */
	public function area() {
		return 'side' === $this->def['area'] ? 'side' : 'main';
	}

	/**
	 * Priority.
	 *
	 * @return int
	 */
	public function priority() {
		return (int) $this->def['priority'];
	}

	/**
	 * Render through the callback.
	 *
	 * @param Context $context Context.
	 * @return void
	 * @throws \RuntimeException When no callback was given.
	 */
	public function render( Context $context ) {
		if ( ! is_callable( $this->def['render'] ) ) {
			throw new \RuntimeException( 'Module has no render callback.' );
		}
		call_user_func( $this->def['render'], $context, $this );
	}
}
