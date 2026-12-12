<?php
/**
 * Tema settings bridge: layout, spacing, radius, header, phone menu, component styles and brand
 * switches from W87 Core (Tema > Theme Settings), as CSS variables and body
 * classes. Without Core the theme uses its defaults.
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme settings.
 */
final class W87_Tema_Settings {

	/**
	 * Settings in use for this request. The w87_tema_settings filter lets the
	 * Tema preview show a draft without saving it.
	 *
	 * @return array
	 */
	public static function get() {
		$settings = class_exists( '\W87\Core\Tema\Settings' ) ? \W87\Core\Tema\Settings::live() : self::defaults();
		$settings = apply_filters( 'w87_tema_settings', $settings );
		return is_array( $settings ) ? array_replace_recursive( self::defaults(), $settings ) : self::defaults();
	}

	/**
	 * Defaults (same as Core's). Pure.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'layout'     => 'wide',
			'container'  => 1600,
			'spacing'    => 96,
			'radius'     => 14,
			'header'     => 'sticky',
			'menu'       => 'fullscreen',
			'components' => array(
				'buttons' => true,
				'cards'   => true,
				'forms'   => true,
				'badges'  => true,
			),
			'brand'      => array(
				'logo'   => true,
				'colors' => true,
				'fonts'  => true,
			),
		);
	}

	/**
	 * CSS variables for the settings. Pure.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function css( array $s ) {
		$container = max( 600, (int) $s['container'] );
		$width     = array(
			'wide'      => $container . 'px',
			'boxed'     => $container . 'px',
			'container' => min( $container, 1220 ) . 'px',
			'full'      => '100%',
		);
		$layout    = isset( $width[ $s['layout'] ] ) ? $s['layout'] : 'wide';
		$spacing   = max( 32, (int) $s['spacing'] );
		$radius    = max( 0, (int) $s['radius'] );
		$rules     = array(
			'--tema-container:' . $width[ $layout ],
			'--wp--preset--spacing--70:clamp(' . round( $spacing * 0.6 ) . 'px, 8vw, ' . $spacing . 'px)',
			'--wp--custom--radius--card:' . $radius . 'px',
			'--wp--custom--radius--panel:' . ( $radius + 2 ) . 'px',
			'--tema-radius:' . $radius . 'px',
		);
		$css = 'body{' . implode( ';', $rules ) . '}';
		if ( 'boxed' === $layout ) {
			$css .= 'body.tema-boxed{background:var(--wp--preset--color--lavender)}body.tema-boxed .wp-site-blocks{max-width:' . ( $container + 80 ) . 'px;margin:0 auto;background:var(--wp--preset--color--ivory);box-shadow:0 0 60px -20px rgba(9,19,47,.35)}';
		}
		return $css;
	}

	/**
	 * Body classes for the switches. Pure.
	 *
	 * @param array $s Settings.
	 * @return string[]
	 */
	public static function classes( array $s ) {
		$out = array( 'tema-' . ( in_array( $s['layout'], array( 'boxed', 'wide', 'full', 'container' ), true ) ? $s['layout'] : 'wide' ) );
		foreach ( array( 'buttons', 'cards', 'forms', 'badges' ) as $key ) {
			if ( empty( $s['components'][ $key ] ) ) {
				$out[] = 'tema-plain-' . $key;
			}
		}
		if ( 'static' === $s['header'] ) {
			$out[] = 'tema-header-static';
		}
		if ( 'dropdown' === $s['menu'] ) {
			$out[] = 'tema-menu-dropdown';
		}
		if ( empty( $s['brand']['fonts'] ) ) {
			$out[] = 'tema-system-fonts';
		}
		return $out;
	}
}

add_filter(
	'body_class',
	static function ( $classes ) {
		return array_merge( $classes, W87_Tema_Settings::classes( W87_Tema_Settings::get() ) );
	}
);
