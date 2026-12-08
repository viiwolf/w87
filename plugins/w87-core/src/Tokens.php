<?php
/**
 * Design tokens shared by W87 products.
 *
 * @package W87Core
 */

namespace W87\Core;

use W87\Core\Profile\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * One source for brand colors and the brand font. Defaults are the official W87
 * palette; a site profile may override them. Other W87 products read tokens()
 * or depend on the w87-core-tokens style handle instead of copying values.
 */
final class Tokens {

	/**
	 * Official W87 defaults.
	 *
	 * @return array{colors:array<string,string>,font:string,appearance:string}
	 */
	public static function defaults() {
		return array(
			'colors'     => array(
				'navy'      => '#09132f',
				'magenta'   => '#c90078',
				'cyan'      => '#008fe0',
				'pink'      => '#f84db3',
				'light'     => '#f3f0fa',
				'highlight' => '#ffc857',
			),
			'font'       => 'Jost',
			'appearance' => 'light',
		);
	}

	/**
	 * Merge profile branding over the defaults. Pure.
	 *
	 * @param array $branding Profile "branding" section.
	 * @return array{colors:array<string,string>,font:string,appearance:string}
	 */
	public static function resolve( array $branding ) {
		$out = self::defaults();
		if ( isset( $branding['colors'] ) && is_array( $branding['colors'] ) ) {
			foreach ( array_keys( $out['colors'] ) as $name ) {
				$hex = isset( $branding['colors'][ $name ] ) ? Schema::hex( $branding['colors'][ $name ] ) : '';
				if ( '' !== $hex ) {
					$out['colors'][ $name ] = $hex;
				}
			}
		}
		if ( ! empty( $branding['font'] ) ) {
			$font = Schema::font( $branding['font'] );
			if ( '' !== $font ) {
				$out['font'] = $font;
			}
		}
		if ( ! empty( $branding['appearance'] ) ) {
			$appearance = Schema::appearance( $branding['appearance'] );
			if ( '' !== $appearance ) {
				$out['appearance'] = $appearance;
			}
		}
		return $out;
	}

	/**
	 * CSS custom properties for the given tokens. Returns an empty string when the
	 * tokens equal the defaults, so nothing extra is printed. Pure.
	 *
	 * @param array  $tokens   Resolved tokens.
	 * @param string $selector CSS selector.
	 * @return string
	 */
	public static function css( array $tokens, $selector = '.w87-core-app' ) {
		$defaults = self::defaults();
		if ( $defaults['colors'] === $tokens['colors'] && $defaults['font'] === $tokens['font'] ) {
			return '';
		}
		$lines = array();
		foreach ( $tokens['colors'] as $name => $hex ) {
			$lines[] = '--w87-' . $name . ':' . $hex . ';';
		}
		$lines[] = '--w87-font:"' . $tokens['font'] . '",system-ui,sans-serif;';
		return $selector . '{' . implode( '', $lines ) . '}';
	}

	/**
	 * Profile service.
	 *
	 * @var Profile\Profile
	 */
	private $profile;

	/**
	 * Constructor.
	 *
	 * @param Profile\Profile $profile Profile.
	 */
	public function __construct( Profile\Profile $profile ) {
		$this->profile = $profile;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'inline' ), 6 );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Body class for the shared appearance. One class drives every W87 screen,
	 * so no product needs its own light or dark stylesheet. Pure.
	 *
	 * @param string $appearance auto, light or dark.
	 * @return string
	 */
	public static function appearance_class( $appearance ) {
		$appearance = Schema::appearance( $appearance );
		return 'w87-appearance-' . ( '' === $appearance ? 'light' : $appearance );
	}

	/**
	 * Add the appearance class to wp-admin.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$tokens = $this->tokens();
		return $classes . ' ' . self::appearance_class( $tokens['appearance'] ) . ' ';
	}

	/**
	 * Tokens for this site, after the w87_core_tokens filter.
	 *
	 * @return array{colors:array<string,string>,font:string,appearance:string}
	 */
	public function tokens() {
		$branding = $this->profile->value( 'branding', array() );
		$tokens   = self::resolve( is_array( $branding ) ? $branding : array() );
		/**
		 * Filter the W87 design tokens.
		 *
		 * @param array $tokens Colors and font.
		 */
		$filtered = apply_filters( 'w87_core_tokens', $tokens );
		return is_array( $filtered ) ? self::resolve( $filtered ) : $tokens;
	}

	/**
	 * Attach profile overrides to the registered tokens stylesheet.
	 *
	 * @return void
	 */
	public function inline() {
		// The admin shell reads the same custom properties on body.w87cc.
		$css = self::css( $this->tokens(), '.w87-core-app,body.w87cc,.w87-gc' );
		if ( '' !== $css && wp_style_is( 'w87-core-tokens', 'registered' ) ) {
			wp_add_inline_style( 'w87-core-tokens', $css );
		}
	}
}
