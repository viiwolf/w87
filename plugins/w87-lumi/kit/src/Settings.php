<?php
/**
 * Settings framework: one option, a typed schema, tab-scoped saving.
 *
 * Every setting belongs to one admin tab. Saving a tab only touches that
 * tab's keys, so unticked checkboxes on other tabs are never lost. A save
 * with no tab marker (or the marker '_all') is a programmatic update: keys
 * that are not supplied keep their current value.
 *
 * Schema: key => array( tab, type, default, extra ).
 * Types:  bool, int (extra: array( min, max )), enum (extra: allowed values),
 *         color, ids, text. Products can add or replace types with cleaners.
 *
 * @package W87\Lumi\Kit
 */

namespace W87\Lumi\Kit;

defined( 'ABSPATH' ) || exit;

/**
 * One settings store.
 */
final class Settings {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	private $option;

	/**
	 * Schema.
	 *
	 * @var array
	 */
	private $schema;

	/**
	 * Tabs: array of key => label, or a callable returning it (so labels translate late).
	 *
	 * @var array|callable
	 */
	private $tabs;

	/**
	 * Cleaners by type: callable( $value, array $def, string $key ) => clean value.
	 *
	 * @var callable[]
	 */
	private $cleaners;

	/**
	 * Called with the merged values after every save; returns the values to store.
	 *
	 * @var callable|null
	 */
	private $after;

	/**
	 * Request cache.
	 *
	 * @var array|null
	 */
	private $cache = null;

	/**
	 * Constructor.
	 *
	 * @param string         $option Option name.
	 * @param array          $schema Schema.
	 * @param array|callable $tabs   Tabs or a callable returning them.
	 * @param array          $args   Optional: 'cleaners' => array( type => callable ), 'after_sanitize' => callable.
	 */
	public function __construct( $option, array $schema, $tabs, array $args = array() ) {
		$this->option   = (string) $option;
		$this->schema   = $schema;
		$this->tabs     = $tabs;
		$this->cleaners = isset( $args['cleaners'] ) ? (array) $args['cleaners'] : array();
		$this->after    = isset( $args['after_sanitize'] ) && is_callable( $args['after_sanitize'] ) ? $args['after_sanitize'] : null;
	}

	/**
	 * Option name.
	 *
	 * @return string
	 */
	public function option() {
		return $this->option;
	}

	/**
	 * Schema.
	 *
	 * @return array
	 */
	public function schema() {
		return $this->schema;
	}

	/**
	 * Tabs: key => label.
	 *
	 * @return array
	 */
	public function tabs() {
		return is_callable( $this->tabs ) ? (array) call_user_func( $this->tabs ) : (array) $this->tabs;
	}

	/**
	 * Is this a known tab?
	 *
	 * @param string $tab Tab key.
	 * @return bool
	 */
	public function has_tab( $tab ) {
		return array_key_exists( (string) $tab, $this->tabs() );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public function defaults() {
		$d = array();
		foreach ( $this->schema as $key => $def ) {
			$d[ $key ] = $def[2];
		}
		return $d;
	}

	/**
	 * Keys owned by a tab.
	 *
	 * @param string $tab Tab key.
	 * @return string[]
	 */
	public function keys( $tab ) {
		$out = array();
		foreach ( $this->schema as $key => $def ) {
			if ( $def[0] === $tab ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	/**
	 * Saved settings merged over the defaults.
	 *
	 * @return array
	 */
	public function all() {
		if ( null === $this->cache ) {
			$saved       = get_option( $this->option, array() );
			$this->cache = wp_parse_args( is_array( $saved ) ? $saved : array(), $this->defaults() );
		}
		return $this->cache;
	}

	/**
	 * One value.
	 *
	 * @param string $key Key.
	 * @return mixed|null
	 */
	public function get( $key ) {
		$all = $this->all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	/**
	 * Forget the request cache.
	 *
	 * @return void
	 */
	public function flush() {
		$this->cache = null;
	}

	/**
	 * Sanitise a submitted tab (or a programmatic update) and merge it into the stored settings.
	 * Use as the register_setting() sanitize callback.
	 *
	 * @param mixed $input Raw data for the option.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input   = is_array( $input ) ? wp_unslash( $input ) : array();
		$current = get_option( $this->option, array() );
		$current = wp_parse_args( is_array( $current ) ? $current : array(), $this->defaults() );

		$tab = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		if ( ! empty( $input['_reset'] ) && $this->has_tab( $tab ) ) {
			foreach ( $this->schema as $key => $def ) {
				if ( $def[0] === $tab ) {
					$current[ $key ] = $def[2];
				}
			}
			$this->flush();
			return $current;
		}

		$full = ( '' === $tab || '_all' === $tab );

		foreach ( $this->schema as $key => $def ) {
			if ( $full ) {
				if ( ! array_key_exists( $key, $input ) ) {
					continue;
				}
			} elseif ( $def[0] !== $tab ) {
				continue;
			}
			$current[ $key ] = $this->clean( $key, $def, $input );
		}

		if ( $this->after ) {
			$current = (array) call_user_func( $this->after, $current );
		}

		$this->flush();
		return $current;
	}

	/**
	 * Replace every setting (migrations, imports). Values are sanitised.
	 *
	 * @param array $values Values.
	 * @return array The stored values.
	 */
	public function replace_all( array $values ) {
		$values         = array_merge( $this->defaults(), $values );
		$values['_tab'] = '_all';
		delete_option( $this->option );
		$clean = $this->sanitize( $values );
		update_option( $this->option, $clean );
		$this->flush();
		return $clean;
	}

	/**
	 * Clean one value by its type.
	 *
	 * @param string $key   Key.
	 * @param array  $def   Schema entry.
	 * @param array  $input Input.
	 * @return mixed
	 */
	private function clean( $key, $def, $input ) {
		$type  = $def[1];
		$value = array_key_exists( $key, $input ) ? $input[ $key ] : null;

		if ( isset( $this->cleaners[ $type ] ) && is_callable( $this->cleaners[ $type ] ) ) {
			return call_user_func( $this->cleaners[ $type ], $value, $def, $key );
		}

		switch ( $type ) {
			case 'bool':
				return empty( $value ) ? 0 : 1;

			case 'int':
				$range = isset( $def[3] ) ? $def[3] : array( PHP_INT_MIN, PHP_INT_MAX );
				$v     = null === $value || '' === $value ? $def[2] : (int) $value;
				return max( $range[0], min( $range[1], $v ) );

			case 'enum':
				return in_array( $value, $def[3], true ) ? $value : $def[2];

			case 'color':
				$c = is_string( $value ) ? sanitize_hex_color( $value ) : '';
				return $c ? $c : $def[2];

			case 'ids':
				$ids = is_array( $value ) ? $value : ( is_string( $value ) && '' !== $value ? explode( ',', $value ) : array() );
				$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
				return array_slice( $ids, 0, 500 );

			case 'text':
				return is_string( $value ) ? sanitize_textarea_field( $value ) : '';
		}
		return $def[2];
	}
}
