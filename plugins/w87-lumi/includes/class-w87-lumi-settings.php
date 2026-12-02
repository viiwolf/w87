<?php
/**
 * Settings: schema, defaults, sanitisation and access.
 *
 * Every setting belongs to one admin tab. Saving a tab only touches that tab's
 * keys, so unticked checkboxes on other tabs are never lost.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Settings {

	const OPTION = 'w87_lumi_settings';

	/** @var array|null Request cache. */
	private static $cache = null;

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

	public static function defaults() {
		$d = array();
		foreach ( self::schema() as $key => $def ) {
			$d[ $key ] = $def[2];
		}
		return $d;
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
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Sanitise a submitted tab and merge it into the stored settings.
	 *
	 * @param mixed $input Raw POST data for the option.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input   = is_array( $input ) ? wp_unslash( $input ) : array();
		$current = get_option( self::OPTION, array() );
		$current = wp_parse_args( is_array( $current ) ? $current : array(), self::defaults() );

		// Programmatic full updates (migration, reset) pass '_all'.
		$tab = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		if ( ! empty( $input['_reset'] ) && isset( self::tabs()[ $tab ] ) ) {
			foreach ( self::schema() as $key => $def ) {
				if ( $def[0] === $tab ) {
					$current[ $key ] = $def[2];
				}
			}
			self::flush();
			return $current;
		}

		// No tab marker (or '_all'): a full programmatic update. Keys that are not
		// supplied keep their current value instead of being treated as unticked.
		$full = ( '' === $tab || '_all' === $tab );

		foreach ( self::schema() as $key => $def ) {
			if ( $full ) {
				if ( ! array_key_exists( $key, $input ) ) {
					continue;
				}
			} elseif ( $def[0] !== $tab ) {
				continue;
			}
			$current[ $key ] = self::clean( $key, $def, $input );
		}

		// A page can only follow one rule: Minimal wins if listed twice.
		$current['studio_pages'] = array_values( array_diff( $current['studio_pages'], $current['minimal_pages'] ) );

		self::flush();
		return $current;
	}

	private static function clean( $key, $def, $input ) {
		$type  = $def[1];
		$value = array_key_exists( $key, $input ) ? $input[ $key ] : null;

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
				return self::clean_selectors( is_string( $value ) ? $value : '' );
		}
		return $def[2];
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
		$values         = array_merge( self::defaults(), $values );
		$values['_tab'] = '_all';
		delete_option( self::OPTION );
		$clean = self::sanitize( $values );
		update_option( self::OPTION, $clean );
		self::flush();
		return $clean;
	}
}
