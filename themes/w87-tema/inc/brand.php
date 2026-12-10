<?php
/**
 * Noto bridge: the active W87 Noto brand colours and logo, read through W87
 * Core. Tema stores no brand settings of its own (one source of truth).
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brand colours and logo for the theme.
 */
final class W87_Tema_Brand {

	/**
	 * Theme palette slug => Site Profile colour name (the Noto roles).
	 */
	const MAP = array(
		'primary'   => 'magenta',
		'secondary' => 'cyan',
		'accent'    => 'pink',
		'deep'      => 'navy',
		'light'     => 'light',
		'highlight' => 'highlight',
	);

	/**
	 * Colours from Noto, by palette slug. Empty when W87 Core is not active.
	 * The w87_tema_brand_colors filter lets the Tema preview show unsaved
	 * colours for one request without saving anything.
	 *
	 * @return array<string,string>
	 */
	public static function colors() {
		$out      = array();
		$settings = class_exists( 'W87_Tema_Settings' ) ? W87_Tema_Settings::get() : array();
		if ( isset( $settings['brand']['colors'] ) && ! $settings['brand']['colors'] ) {
			return (array) apply_filters( 'w87_tema_brand_colors', array() );
		}
		if ( function_exists( 'w87_core' ) && class_exists( '\W87\Core\Tokens' ) ) {
			$branding = (array) w87_core()->profile()->value( 'branding', array() );
			$tokens   = \W87\Core\Tokens::resolve( $branding );
			foreach ( self::MAP as $slug => $name ) {
				if ( ! empty( $tokens['colors'][ $name ] ) ) {
					$out[ $slug ] = $tokens['colors'][ $name ];
				}
			}
		}
		return (array) apply_filters( 'w87_tema_brand_colors', $out );
	}

	/**
	 * Valid #rrggbb or #rgb, else ''. Pure.
	 *
	 * @param mixed $hex Value.
	 * @return string
	 */
	public static function hex( $hex ) {
		$hex = is_string( $hex ) ? trim( $hex ) : '';
		return preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $hex ) ? strtolower( $hex ) : '';
	}

	/**
	 * CSS that overrides the theme.json presets with the brand colours. Pure
	 * apart from reading the colours.
	 *
	 * @param array|null $colors Colours by slug (null reads Noto).
	 * @return string
	 */
	public static function css( $colors = null ) {
		$colors = null === $colors ? self::colors() : $colors;
		$rules  = array();
		foreach ( self::MAP as $slug => $name ) {
			$hex = isset( $colors[ $slug ] ) ? self::hex( $colors[ $slug ] ) : '';
			if ( '' !== $hex ) {
				$rules[] = '--wp--preset--color--' . $slug . ':' . $hex;
			}
		}
		if ( isset( $colors['primary'] ) && '' !== self::hex( $colors['primary'] ) ) {
			$p       = self::hex( $colors['primary'] );
			$rules[] = '--wp--preset--gradient--button:linear-gradient(180deg,color-mix(in srgb,' . $p . ' 88%,#fff) 0%,color-mix(in srgb,' . $p . ' 82%,#000) 100%)';
			// Effects 2026.12.06.1: the action and wordmark gradients follow the brand too.
			$s       = isset( $colors['secondary'] ) ? self::hex( $colors['secondary'] ) : '';
			$a       = isset( $colors['accent'] ) ? self::hex( $colors['accent'] ) : '';
			$s       = '' !== $s ? $s : $p;
			$a       = '' !== $a ? $a : $p;
			$rules[] = '--wp--preset--gradient--action:linear-gradient(110deg,color-mix(in srgb,' . $p . ' 92%,#000) 0%,color-mix(in srgb,' . $s . ' 80%,#000) 100%)';
			$rules[] = '--wp--preset--gradient--wordmark:linear-gradient(100deg,' . $p . ' 0%,' . $a . ' 35%,' . $s . ' 100%)';
		}
		return $rules ? 'body{' . implode( ';', $rules ) . '}' : '';
	}

	/**
	 * Noto's logo for a slot of the active brand, as an attachment ID (0 if none).
	 *
	 * @param string $slot primary, dark, mark, favicon or banner.
	 * @return int
	 */
	public static function logo( $slot = 'mark' ) {
		$noto = get_option( 'w87_noto' );
		if ( ! is_array( $noto ) || empty( $noto['active'] ) || empty( $noto['brands'][ $noto['active'] ]['logos'] ) ) {
			return 0;
		}
		$logos = $noto['brands'][ $noto['active'] ]['logos'];
		return isset( $logos[ $slot ] ) ? absint( $logos[ $slot ] ) : 0;
	}
}

// The Site Logo block uses the Noto mark when no logo was set in WordPress.
add_filter(
	'theme_mod_custom_logo',
	static function ( $value ) {
		if ( $value ) {
			return $value;
		}
		$settings = class_exists( 'W87_Tema_Settings' ) ? W87_Tema_Settings::get() : array();
		if ( isset( $settings['brand']['logo'] ) && ! $settings['brand']['logo'] ) {
			return $value;
		}
		$id = W87_Tema_Brand::logo( 'mark' );
		return $id ? $id : W87_Tema_Brand::logo( 'primary' );
	}
);

// The browser icon uses the Noto favicon (else the mark) when no Site Icon
// was set in WordPress, the same way the logo falls back above.
$w87_tema_site_icon = static function ( $value ) {
	if ( (int) $value ) {
		return $value;
	}
	$id = W87_Tema_Brand::logo( 'favicon' );
	$id = $id ? $id : W87_Tema_Brand::logo( 'mark' );
	return $id && wp_attachment_is_image( $id ) ? $id : $value;
};
add_filter( 'option_site_icon', $w87_tema_site_icon );
add_filter( 'default_option_site_icon', $w87_tema_site_icon );
