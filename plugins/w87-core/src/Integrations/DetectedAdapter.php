<?php
/**
 * An adapter that only detects another product.
 *
 * @package W87Core
 */

namespace W87\Core\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Built from a small definition. Used for products W87 reports on but does not
 * hook into yet. Later milestones replace these with full adapters.
 */
class DetectedAdapter implements Adapter {

	/**
	 * Definition: id, label, type, class, function, constant, version_constant, theme.
	 *
	 * @var array<string,string>
	 */
	protected $def;

	/**
	 * Constructor.
	 *
	 * @param array<string,string> $def Definition.
	 */
	public function __construct( array $def ) {
		$this->def = array_merge(
			array(
				'id'               => '',
				'label'            => '',
				'type'             => 'other',
				'class'            => '',
				'function'         => '',
				'constant'         => '',
				'version_constant' => '',
				'theme'            => '',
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
	 * Type.
	 *
	 * @return string
	 */
	public function type() {
		return (string) $this->def['type'];
	}

	/**
	 * Present when any of its markers exist.
	 *
	 * @return bool
	 */
	public function is_available() {
		$d = $this->def;
		if ( '' !== $d['class'] && class_exists( $d['class'], false ) ) {
			return true;
		}
		if ( '' !== $d['function'] && function_exists( $d['function'] ) ) {
			return true;
		}
		if ( '' !== $d['constant'] && defined( $d['constant'] ) ) {
			return true;
		}
		if ( '' !== $d['theme'] && function_exists( 'get_template' ) && strtolower( (string) get_template() ) === strtolower( $d['theme'] ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Detection only, so nothing to hook.
	 *
	 * @return void
	 */
	public function boot() {}

	/**
	 * Version from a constant, if one is known.
	 *
	 * @return string
	 */
	public function version() {
		$c = (string) $this->def['version_constant'];
		return ( '' !== $c && defined( $c ) ) ? (string) constant( $c ) : '';
	}

	/**
	 * Health.
	 *
	 * @return array{state:string,message:string,version:string}
	 */
	public function health() {
		if ( ! $this->is_available() ) {
			return array(
				'state'   => 'muted',
				'message' => __( 'Not found on this site.', 'w87-core' ),
				'version' => '',
			);
		}
		return array(
			'state'   => 'good',
			'message' => __( 'Detected. W87 reads from it and changes nothing.', 'w87-core' ),
			'version' => $this->version(),
		);
	}
}
