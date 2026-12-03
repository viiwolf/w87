<?php
/**
 * The W87 blocks: registered for the front end, the block editor and the
 * Viza builder. They save plain HTML, so they keep working without Viza.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * W87 blocks.
 */
final class W87_Viza_Blocks {

	/**
	 * Block names.
	 */
	const BLOCKS = array( 'hero', 'cta', 'grid', 'card', 'testimonial', 'pricing', 'team', 'icon', 'map' );

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ), 10, 1 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_ui' ) );
	}

	/**
	 * Settings-panel styles for the W87 blocks in the block editor.
	 *
	 * @return void
	 */
	public static function editor_ui() {
		wp_enqueue_style( 'w87-viza-blocks-editor' );
	}

	/**
	 * Scripts, styles and block types.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_script(
			'w87-viza-blocks',
			W87_VIZA_URL . 'blocks/blocks.js',
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-hooks', 'wp-media-utils' ),
			W87_VIZA_VERSION,
			true
		);
		wp_register_style( 'w87-viza-blocks', W87_VIZA_URL . 'blocks/blocks.css', array(), W87_VIZA_VERSION );
		wp_register_style( 'w87-viza-blocks-editor', W87_VIZA_URL . 'blocks/blocks-editor.css', array(), W87_VIZA_VERSION );
		foreach ( self::BLOCKS as $name ) {
			register_block_type(
				'w87/' . $name,
				array(
					'editor_script' => 'w87-viza-blocks',
					'editor_style'  => 'w87-viza-blocks-editor',
					'style'         => 'w87-viza-blocks',
				)
			);
		}
	}

	/**
	 * The "W87 Components" block category, first in the list.
	 *
	 * @param array $categories Categories.
	 * @return array
	 */
	public static function category( $categories ) {
		foreach ( (array) $categories as $cat ) {
			if ( isset( $cat['slug'] ) && 'w87' === $cat['slug'] ) {
				return $categories;
			}
		}
		array_unshift(
			$categories,
			array(
				'slug'  => 'w87',
				'title' => __( 'W87 Components', 'w87-viza' ),
				'icon'  => null,
			)
		);
		return $categories;
	}
}
