<?php
/**
 * W87 Tema: theme setup.
 *
 * The theme only draws the site. Branding comes from W87 Noto (through W87
 * Core) when it is active; kits, previews and activation are run by the Tema
 * screens in W87 Core. Without Core the theme still works on its own with the
 * Wolf 1987 palette from theme.json.
 *
 * @package W87Tema
 */

defined( 'ABSPATH' ) || exit;

define( 'W87_TEMA_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );

require_once __DIR__ . '/inc/brand.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/site.php';

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 120,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_editor_style( 'assets/css/tema.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'w87-tema', $uri . '/assets/css/tema.css', array(), W87_TEMA_VERSION );
		wp_add_inline_style( 'w87-tema', W87_Tema_Brand::css() . W87_Tema_Settings::css( W87_Tema_Settings::get() ) );
		wp_enqueue_script( 'w87-tema', $uri . '/assets/js/tema.js', array(), W87_TEMA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

// Brand colours in the editor too, so what you edit is what visitors see.
add_action(
	'enqueue_block_assets',
	static function () {
		if ( is_admin() ) {
			wp_add_inline_style( 'wp-block-library', W87_Tema_Brand::css() . W87_Tema_Settings::css( W87_Tema_Settings::get() ) );
		}
	}
);

add_action(
	'init',
	static function () {
		$cats = array(
			'w87-tema-hero'     => __( 'Tema: Heroes', 'w87-tema' ),
			'w87-tema-sections' => __( 'Tema: Sections', 'w87-tema' ),
			'w87-tema-cta'      => __( 'Tema: Calls to action', 'w87-tema' ),
			'w87-tema-contact'  => __( 'Tema: Contact', 'w87-tema' ),
			'w87-tema-global'   => __( 'Tema: Global sections', 'w87-tema' ),
		);
		foreach ( $cats as $slug => $label ) {
			register_block_pattern_category( $slug, array( 'label' => $label ) );
		}
	}
);

/**
 * Path or URL of a bundled kit image, for patterns.
 *
 * @param string $file File name in assets/images.
 * @return string
 */
function w87_tema_image( $file ) {
	return esc_url( get_template_directory_uri() . '/assets/images/' . rawurlencode( $file ) );
}

/*
 * W87 pages built before Tema use the "w87-canvas" page template: a blank
 * full-width page that brings its own header and footer. Tema maps it to its
 * page-blank template, so those pages keep their look when Tema is active.
 */
add_filter(
	'page_template_hierarchy',
	static function ( $templates ) {
		$at = array_search( 'w87-canvas', $templates, true );
		if ( false !== $at ) {
			array_splice( $templates, $at + 1, 0, array( 'page-blank' ) );
		}
		return $templates;
	}
);
