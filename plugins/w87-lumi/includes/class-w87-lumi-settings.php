<?php
/**
 * Settings: schema, defaults, sanitisation and access.
 *
 * Every setting belongs to one admin tab. Saving a tab only touches that tab's
 * keys, so unticked checkboxes on other tabs are never lost. The saving and
 * cleaning come from W87 Kit (kit/); this class keeps Lumi's schema and API.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Settings {

	const OPTION = 'w87_lumi_settings';

	/** @var \W87\Lumi\Kit\Settings|null */
	private static $store = null;

	/**
	 * Schema: key => [ tab, type, default, extra ].
	 * Types: bool, int, enum, color, ids, text.
	 */
	public static function schema() {
		return array(
			// General.
			'enabled'            => array( 'general', 'bool', 1 ),
			'video'              => array( 'general', 'bool', 1 ),
			'video_autoplay'     => array( 'general', 'bool', 1 ),
			'gestures'           => array( 'general', 'bool', 1 ),
			'zoom'               => array( 'general', 'bool', 1 ),
			'captions'           => array( 'general', 'bool', 1 ),
			'loop'               => array( 'general', 'bool', 1 ),
			'history'            => array( 'general', 'bool', 1 ),
			'close_backdrop'     => array( 'general', 'bool', 1 ),
			'slideshow_speed'    => array( 'general', 'int', 5, array( 2, 30 ) ),

			// Display modes.
			'default_mode'       => array( 'modes', 'enum', 'studio', array( 'studio', 'minimal' ) ),
			'theme'              => array( 'modes', 'enum', 'signature', array( 'signature', 'dark', 'light' ) ),
			'accent_color'       => array( 'modes', 'color', '#ff2e9a' ),
			'backdrop_opacity'   => array( 'modes', 'int', 94, array( 40, 100 ) ),
			'backdrop_blur'      => array( 'modes', 'bool', 1 ),
			'branding'           => array( 'modes', 'bool', 1 ),
			'radius'             => array( 'modes', 'int', 14, array( 0, 32 ) ),
			'studio_thumbnails'  => array( 'modes', 'bool', 1 ),
			'studio_zoom_btns'   => array( 'modes', 'bool', 1 ),
			'studio_fullscreen'  => array( 'modes', 'bool', 1 ),
			'studio_slideshow'   => array( 'modes', 'bool', 1 ),
			'studio_counter'     => array( 'modes', 'bool', 1 ),
			'minimal_counter'    => array( 'modes', 'bool', 1 ),
			'minimal_caption'    => array( 'modes', 'bool', 1 ),

			// Page rules.
			'page_rules'         => array( 'rules', 'bool', 1 ),
			'minimal_pages'      => array( 'rules', 'ids', array() ),
			'studio_pages'       => array( 'rules', 'ids', array() ),
			'device_minimal'     => array( 'rules', 'bool', 0 ),
			'gallery_overrides'  => array( 'rules', 'bool', 1 ),

			// Integrations.
			'core_galleries'     => array( 'integrations', 'bool', 1 ),
			'auto_images'        => array( 'integrations', 'bool', 1 ),
			'avada_replace'      => array( 'integrations', 'bool', 0 ),
			'woo_gallery'        => array( 'integrations', 'bool', 0 ),

			// Advanced.
			'custom_selectors'   => array( 'advanced', 'text', '' ),
			'exclude_selectors'  => array( 'advanced', 'text', '' ),
			'keep_data'          => array( 'advanced', 'bool', 0 ),
		);
	}

	/**
	 * The W87 Kit settings store behind this class.
	 *
	 * @return \W87\Lumi\Kit\Settings
	 */
	public static function store() {
		if ( null === self::$store ) {
			self::$store = new \W87\Lumi\Kit\Settings(
				self::OPTION,
				self::schema(),
				array( __CLASS__, 'tabs' ),
				array(
					'cleaners'       => array( 'text' => array( __CLASS__, 'clean_text' ) ),
					'after_sanitize' => array( __CLASS__, 'after_sanitize' ),
				)
			);
		}
		return self::$store;
	}

	public static function defaults() {
		return self::store()->defaults();
	}

	public static function tabs() {
		return array(
			'general'      => __( 'General', 'w87-lumi' ),
			'modes'        => __( 'Display Modes', 'w87-lumi' ),
			'rules'        => __( 'Page Rules', 'w87-lumi' ),
			'integrations' => __( 'Integrations', 'w87-lumi' ),
			'advanced'     => __( 'Advanced', 'w87-lumi' ),
		);
	}

	public static function all() {
		return self::store()->all();
	}

	public static function get( $key ) {
		return self::store()->get( $key );
	}

	public static function flush() {
		self::store()->flush();
	}

	/**
	 * Sanitise a submitted tab and merge it into the stored settings.
	 *
	 * @param mixed $input Raw POST data for the option.
	 * @return array
	 */
	public static function sanitize( $input ) {
		return self::store()->sanitize( $input );
	}

	/**
	 * Text settings hold CSS selectors.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_text( $value ) {
		return self::clean_selectors( is_string( $value ) ? $value : '' );
	}

	/**
	 * A page can only follow one rule: Minimal wins if listed twice.
	 *
	 * @param array $values Merged values.
	 * @return array
	 */
	public static function after_sanitize( array $values ) {
		$values['studio_pages'] = array_values( array_diff( (array) $values['studio_pages'], (array) $values['minimal_pages'] ) );
		return $values;
	}

	/**
	 * Keep a comma/newline separated list of CSS selectors safe to print into JSON.
	 */
	public static function clean_selectors( $raw ) {
		$parts = preg_split( '/[\r\n,]+/', (string) $raw );
		$out   = array();
		foreach ( $parts as $p ) {
			$p = trim( wp_strip_all_tags( $p ) );
			// Selectors never need these characters; dropping them blocks style/script injection.
			$p = str_replace( array( '<', '>', '{', '}', ';', '\\', '`' ), '', $p );
			if ( '' !== $p && strlen( $p ) <= 200 ) {
				$out[] = $p;
			}
		}
		return implode( "\n", array_slice( array_unique( $out ), 0, 30 ) );
	}

	/**
	 * Selectors as an array.
	 */
	public static function selector_list( $key ) {
		$v = (string) self::get( $key );
		return '' === $v ? array() : array_values( array_filter( array_map( 'trim', explode( "\n", $v ) ) ) );
	}

	/**
	 * Replace all settings (used by migration). Values are sanitised.
	 */
	public static function replace_all( array $values ) {
		return self::store()->replace_all( $values );
	}
}
