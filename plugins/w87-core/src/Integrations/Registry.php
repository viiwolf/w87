<?php
/**
 * Integration registry.
 *
 * @package W87Core
 */

namespace W87\Core\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Holds adapters, boots the available and enabled ones, and reports their health.
 */
final class Registry {

	/**
	 * Adapters by id.
	 *
	 * @var array<string,Adapter>
	 */
	private $adapters = array();

	/**
	 * Ids that have been booted.
	 *
	 * @var array<string,bool>
	 */
	private $booted = array();

	/**
	 * Add an adapter. A duplicate id is refused so one product cannot replace another's adapter.
	 *
	 * @param Adapter $adapter Adapter.
	 * @return bool
	 */
	public function register( Adapter $adapter ) {
		$id = (string) $adapter->id();
		if ( '' === $id || ! preg_match( '/^[a-z0-9_\-]+$/', $id ) || isset( $this->adapters[ $id ] ) ) {
			return false;
		}
		$this->adapters[ $id ] = $adapter;
		return true;
	}

	/**
	 * One adapter.
	 *
	 * @param string $id Id.
	 * @return Adapter|null
	 */
	public function get( $id ) {
		return isset( $this->adapters[ $id ] ) ? $this->adapters[ $id ] : null;
	}

	/**
	 * All adapters, sorted by label.
	 *
	 * @return array<string,Adapter>
	 */
	public function all() {
		$all = $this->adapters;
		uasort(
			$all,
			static function ( Adapter $a, Adapter $b ) {
				return strcasecmp( $a->label(), $b->label() );
			}
		);
		return $all;
	}

	/**
	 * Boot each available adapter that the profile has not switched off.
	 * An adapter that throws is skipped and reported, never fatal.
	 *
	 * @param array<string,bool> $enabled Profile integrations map; missing ids count as on.
	 * @return array<string,string> Errors by id.
	 */
	public function boot( array $enabled ) {
		$errors = array();
		foreach ( $this->adapters as $id => $adapter ) {
			if ( isset( $this->booted[ $id ] ) || ( array_key_exists( $id, $enabled ) && ! $enabled[ $id ] ) ) {
				continue;
			}
			try {
				if ( $adapter->is_available() ) {
					$adapter->boot();
					$this->booted[ $id ] = true;
				}
			} catch ( \Throwable $e ) {
				$errors[ $id ] = $e->getMessage();
			}
		}
		return $errors;
	}

	/**
	 * Whether an adapter was booted in this request.
	 *
	 * @param string $id Id.
	 * @return bool
	 */
	public function is_booted( $id ) {
		return isset( $this->booted[ $id ] );
	}

	/**
	 * Health report for every adapter.
	 *
	 * @param array<string,bool> $enabled Profile integrations map.
	 * @return array<int,array<string,mixed>>
	 */
	public function report( array $enabled ) {
		$out = array();
		foreach ( $this->all() as $id => $adapter ) {
			$health = (array) $adapter->health();
			$on     = ! array_key_exists( $id, $enabled ) || (bool) $enabled[ $id ];
			$out[]  = array(
				'id'        => $id,
				'label'     => $adapter->label(),
				'type'      => $adapter->type(),
				'available' => (bool) $adapter->is_available(),
				'enabled'   => $on,
				'state'     => $on ? ( isset( $health['state'] ) ? (string) $health['state'] : 'muted' ) : 'muted',
				'message'   => isset( $health['message'] ) ? (string) $health['message'] : '',
				'version'   => isset( $health['version'] ) ? (string) $health['version'] : '',
			);
		}
		return $out;
	}

	/**
	 * Built-in detection adapters for products already in use on W87 sites.
	 *
	 * @return Adapter[]
	 */
	public static function builtins() {
		$defs = array(
			array(
				'id'               => 'woocommerce',
				'label'            => 'WooCommerce',
				'type'             => 'commerce',
				'class'            => 'WooCommerce',
				'version_constant' => 'WC_VERSION',
			),
			array(
				'id'               => 'avada',
				'label'            => 'Avada',
				'type'             => 'theme',
				'class'            => 'Avada',
				'theme'            => 'Avada',
				'version_constant' => 'AVADA_VERSION',
			),
			array(
				'id'               => 'amelia',
				'label'            => 'Amelia',
				'type'             => 'booking',
				'constant'         => 'AMELIA_VERSION',
				'version_constant' => 'AMELIA_VERSION',
			),
			array(
				'id'               => 'the-events-calendar',
				'label'            => 'The Events Calendar',
				'type'             => 'events',
				'class'            => 'Tribe__Events__Main',
				'version_constant' => 'Tribe__Events__Main::VERSION',
			),
		);
		$out  = array();
		foreach ( $defs as $def ) {
			$out[] = new DetectedAdapter( $def );
		}
		return $out;
	}
}
