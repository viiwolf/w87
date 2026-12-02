<?php
/**
 * Settings: defaults, tab-scoped sanitising, access.
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Settings {

	const OPTION = 'w87_sona_settings';

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		return array(
			// Player.
			'enabled'         => 1,
			'playlist'        => array(),
			'autoplay_next'   => 1,
			'remember'        => 1,
			'resume'          => 1,
			'start_collapsed' => 0,

			// Appearance.
			'theme'           => 'signature', // signature | dark | light | minimal
			'layout'          => 'floating',  // floating | docked
			'custom_colors'   => 0,
			'accent'          => '#ff2e9a',
			'accent2'         => '#22d3ee',
			'bg'              => '#0b0a16',
			'fg'              => '#ffffff',
			'gradient'        => 1,
			'background'      => 'gradient',  // solid | gradient | glass
			'font'            => 'jost',      // jost | theme | system
			'height'          => 80,
			'opacity'         => 94,
			'radius'          => 18,
			'glow'            => 60,
			'seekbar'         => 'wave',      // wave | line
			'show_artwork'    => 1,
			'show_shuffle'    => 1,
			'show_repeat'     => 1,
			'show_time'       => 1,
			'show_volume'     => 1,
			'show_playlist'   => 1,
			'show_collapse'   => 1,
			'branding'        => 'w87',       // w87 | custom | none
			'brand_logo'      => 0,
			'brand_text'      => '',

			// Navigation + visibility.
			'seamless'        => 1,
			'exclude_woo'     => 1,
			'exclude_paths'   => '',
			'external'        => 'same',      // same | new
			'visibility'      => 'all',       // all | only | except
			'pages'           => array(),
		);
	}

	/**
	 * Which keys each admin tab owns. Saving one tab never resets another.
	 */
	public static function tab_keys() {
		return array(
			'player'     => array( 'enabled', 'playlist', 'autoplay_next', 'remember', 'resume', 'start_collapsed' ),
			'appearance' => array( 'theme', 'layout', 'custom_colors', 'accent', 'accent2', 'bg', 'fg', 'gradient', 'background', 'font', 'height', 'opacity', 'radius', 'glow', 'seekbar', 'show_artwork', 'show_shuffle', 'show_repeat', 'show_time', 'show_volume', 'show_playlist', 'show_collapse', 'branding', 'brand_logo', 'brand_text' ),
			'navigation' => array( 'seamless', 'exclude_woo', 'exclude_paths', 'external', 'visibility', 'pages' ),
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );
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
	 * Sanitize a save. Only the submitted tab's keys change.
	 *
	 * @param mixed $in Raw input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in      = is_array( $in ) ? $in : array();
		$current = self::all();
		$tabs    = self::tab_keys();
		$tab     = isset( $in['_tab'] ) ? sanitize_key( $in['_tab'] ) : '';

		if ( 'reset' === ( isset( $in['_action'] ) ? $in['_action'] : '' ) && isset( $tabs[ $tab ] ) ) {
			$d = self::defaults();
			foreach ( $tabs[ $tab ] as $key ) {
				$current[ $key ] = $d[ $key ];
			}
			self::flush();
			return self::clean( $current );
		}

		// Unknown tab (e.g. a programmatic update_option call): treat every key as submitted.
		$known = isset( $tabs[ $tab ] );
		$keys  = $known ? $tabs[ $tab ] : array_keys( self::defaults() );
		$bool  = array( 'enabled', 'autoplay_next', 'remember', 'resume', 'start_collapsed', 'custom_colors', 'gradient', 'show_artwork', 'show_shuffle', 'show_repeat', 'show_time', 'show_volume', 'show_playlist', 'show_collapse', 'seamless', 'exclude_woo' );

		foreach ( $keys as $key ) {
			if ( $known && in_array( $key, $bool, true ) ) {
				// A form post: unchecked checkboxes are absent.
				$current[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
			} elseif ( array_key_exists( $key, $in ) ) {
				$current[ $key ] = $in[ $key ];
			} elseif ( $known && in_array( $key, array( 'playlist', 'pages' ), true ) ) {
				$current[ $key ] = array();
			}
		}

		self::flush();
		return self::clean( $current );
	}

	/**
	 * Normalise every value to its allowed type and range.
	 */
	private static function clean( array $s ) {
		$d   = self::defaults();
		$out = array();

		foreach ( $d as $key => $default ) {
			$v = array_key_exists( $key, $s ) ? $s[ $key ] : $default;

			switch ( $key ) {
				case 'playlist':
				case 'pages':
					$v = array_values( array_unique( array_filter( array_map( 'absint', (array) $v ) ) ) );
					break;
				case 'theme':
					$v = in_array( $v, array( 'signature', 'dark', 'light', 'minimal' ), true ) ? $v : $default;
					break;
				case 'layout':
					$v = in_array( $v, array( 'floating', 'docked' ), true ) ? $v : $default;
					break;
				case 'background':
					$v = in_array( $v, array( 'solid', 'gradient', 'glass' ), true ) ? $v : $default;
					break;
				case 'font':
					$v = in_array( $v, array( 'jost', 'theme', 'system' ), true ) ? $v : $default;
					break;
				case 'seekbar':
					$v = in_array( $v, array( 'wave', 'line' ), true ) ? $v : $default;
					break;
				case 'branding':
					$v = in_array( $v, array( 'w87', 'custom', 'none' ), true ) ? $v : $default;
					break;
				case 'external':
					$v = in_array( $v, array( 'same', 'new' ), true ) ? $v : $default;
					break;
				case 'visibility':
					$v = in_array( $v, array( 'all', 'only', 'except' ), true ) ? $v : $default;
					break;
				case 'accent':
				case 'accent2':
				case 'bg':
				case 'fg':
					$v = sanitize_hex_color( (string) $v );
					$v = $v ? $v : $default;
					break;
				case 'height':
					$v = self::clamp( $v, 56, 120 );
					break;
				case 'opacity':
					$v = self::clamp( $v, 50, 100 );
					break;
				case 'radius':
					$v = self::clamp( $v, 0, 32 );
					break;
				case 'glow':
					$v = self::clamp( $v, 0, 100 );
					break;
				case 'brand_logo':
					$v = absint( $v );
					break;
				case 'brand_text':
					$v = mb_substr( sanitize_text_field( (string) $v ), 0, 40 );
					break;
				case 'exclude_paths':
					$lines = preg_split( '/\R/', (string) $v );
					$keep  = array();
					foreach ( $lines as $line ) {
						$line = trim( sanitize_text_field( $line ) );
						if ( '' !== $line ) {
							$keep[] = mb_substr( $line, 0, 200 );
						}
					}
					$v = implode( "\n", array_slice( array_unique( $keep ), 0, 50 ) );
					break;
				default:
					$v = empty( $v ) ? 0 : 1;
			}
			$out[ $key ] = $v;
		}
		return $out;
	}

	private static function clamp( $v, $min, $max ) {
		return max( $min, min( $max, (int) $v ) );
	}

	/**
	 * Appearance subset passed to the player script (also used by the admin preview).
	 */
	public static function appearance() {
		$s    = self::all();
		$keys = self::tab_keys()['appearance'];
		$out  = array();
		foreach ( $keys as $key ) {
			$out[ $key ] = $s[ $key ];
		}
		$out['brand_logo_url'] = $s['brand_logo'] ? (string) wp_get_attachment_image_url( $s['brand_logo'], 'medium' ) : '';
		return $out;
	}
}
