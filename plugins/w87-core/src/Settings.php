<?php
/**
 * Plugin settings, stored in one option.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, sanitizes and registers the w87_core_settings option.
 */
final class Settings {

	const OPTION = 'w87_core_settings';
	const GROUP  = 'w87_core_settings_group';

	/**
	 * Default values. Every redirect is off until a person turns it on.
	 * wp_default: plain WordPress for everyone (the Admin Shell stays off).
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'redirect_dashboard' => false,
			'redirect_login'     => false,
			'wp_default'         => false,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public function all() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), array_intersect_key( $stored, self::defaults() ) );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public function get( $key ) {
		$all = $this->all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	/**
	 * Register the option with the Settings API.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize submitted settings. Unknown keys are dropped.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = self::defaults();
		foreach ( array( 'redirect_dashboard', 'redirect_login' ) as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}
		// Saved from the Appearance card, not this form: keep the stored value
		// unless the input carries it.
		if ( array_key_exists( 'wp_default', $input ) ) {
			$clean['wp_default'] = ! empty( $input['wp_default'] );
		} else {
			$stored              = get_option( self::OPTION, array() );
			$clean['wp_default'] = is_array( $stored ) && ! empty( $stored['wp_default'] );
		}
		return $clean;
	}
}
