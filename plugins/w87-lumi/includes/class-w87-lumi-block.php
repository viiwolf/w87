<?php
/**
 * "W87 Lumi Gallery" block: a W87 Medi gallery (a Medi folder) on a page.
 *
 * Registered only when W87 Core provides Medi galleries, so standalone Lumi
 * never shows a block that cannot work. Rendered on the server with the same
 * markup as [w87_lumi folder="..."].
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Block {

	const NAME = 'w87-lumi/gallery';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		// "Preview in Lumi" on W87 Medi > Lumi > Galleries.
		add_action( 'w87_lumi_admin_viewer', array( __CLASS__, 'admin_viewer' ) );
	}

	/**
	 * Is there a Medi gallery provider (W87 Core 0.13 or later)?
	 *
	 * @return bool
	 */
	public static function available() {
		return (bool) has_filter( 'w87_medi_gallery' );
	}

	/**
	 * Load the viewer in the admin for the Galleries preview.
	 */
	public static function admin_viewer() {
		W87_Lumi_Frontend::enqueue_assets();
	}

	public static function register() {
		if ( ! self::available() || ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'w87-lumi-block',
			W87_LUMI_URL . 'assets/block/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-api-fetch', 'wp-i18n' ),
			W87_LUMI_VERSION,
			true
		);
		wp_localize_script(
			'w87-lumi-block',
			'w87LumiBlock',
			array(
				'manage' => admin_url( 'admin.php?page=w87-core-medi&tab=galleries' ),
				'i18n'   => array(
					'title'   => __( 'W87 Lumi Gallery', 'w87-lumi' ),
					'desc'    => __( 'A W87 Medi gallery of photos and videos that opens in the Lumi viewer.', 'w87-lumi' ),
					'gallery' => __( 'Gallery', 'w87-lumi' ),
					'choose'  => __( 'Choose a gallery', 'w87-lumi' ),
					'none'    => __( 'No galleries yet. Put photos or videos in a W87 Medi folder and it becomes a gallery.', 'w87-lumi' ),
					'manage'  => __( 'Manage galleries', 'w87-lumi' ),
					'missing' => __( 'This gallery folder no longer exists.', 'w87-lumi' ),
					'note'    => __( 'Layout, columns, order, viewer and captions are set on the gallery in W87 Medi > Lumi > Galleries.', 'w87-lumi' ),
				),
			)
		);
		register_block_type(
			self::NAME,
			array(
				'api_version'     => 2,
				'title'           => __( 'W87 Lumi Gallery', 'w87-lumi' ),
				'category'        => 'media',
				'icon'            => 'format-gallery',
				'editor_script'   => 'w87-lumi-block',
				'attributes'      => array(
					'folder' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Front-end markup.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function render( $attrs ) {
		$attrs = is_array( $attrs ) ? $attrs : array();
		if ( empty( $attrs['folder'] ) ) {
			return '';
		}
		return W87_Lumi_Shortcode::render( array( 'folder' => (string) $attrs['folder'] ) );
	}
}
