<?php
/**
 * "W87 Sona Playlist" block: a W87 Medi playlist (a Medi folder) on a page.
 *
 * Registered only when W87 Core provides Medi playlists, so standalone Sona
 * never shows a block that cannot work. Rendered on the server with the same
 * markup as [w87_sona folder="..."].
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Block {

	const NAME = 'w87-sona/playlist';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Is there a Medi playlist provider (W87 Core 0.12 or later)?
	 *
	 * @return bool
	 */
	public static function available() {
		return (bool) has_filter( 'w87_medi_playlist' );
	}

	public static function register() {
		if ( ! self::available() || ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'w87-sona-block',
			W87_SONA_URL . 'assets/block/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-api-fetch', 'wp-i18n' ),
			W87_SONA_VERSION,
			true
		);
		wp_localize_script(
			'w87-sona-block',
			'w87SonaBlock',
			array(
				'manage' => admin_url( 'admin.php?page=w87-core-sona&tab=playlists' ),
				'i18n'   => array(
					'title'    => __( 'W87 Sona Playlist', 'w87-sona' ),
					'desc'     => __( 'A W87 Medi playlist that plays in the Sona player.', 'w87-sona' ),
					'playlist' => __( 'Playlist', 'w87-sona' ),
					'choose'   => __( 'Choose a playlist', 'w87-sona' ),
					'layout'   => __( 'Layout', 'w87-sona' ),
					'grid'     => __( 'Grid', 'w87-sona' ),
					'list'     => __( 'List', 'w87-sona' ),
					'heading'  => __( 'Heading (optional)', 'w87-sona' ),
					'loading'  => __( 'Loading playlists…', 'w87-sona' ),
					'none'     => __( 'No playlists yet. Put audio files in a W87 Medi folder and it becomes a playlist.', 'w87-sona' ),
					'manage'   => __( 'Manage playlists', 'w87-sona' ),
					'missing'  => __( 'This playlist folder no longer exists.', 'w87-sona' ),
					/* translators: %d: number of tracks */
					'tracks'   => __( '%d tracks', 'w87-sona' ),
				),
			)
		);
		register_block_type(
			self::NAME,
			array(
				'api_version'     => 2,
				'title'           => __( 'W87 Sona Playlist', 'w87-sona' ),
				'category'        => 'media',
				'icon'            => 'playlist-audio',
				'editor_script'   => 'w87-sona-block',
				'attributes'      => array(
					'folder' => array(
						'type'    => 'string',
						'default' => '',
					),
					'layout' => array(
						'type'    => 'string',
						'default' => 'list',
					),
					'title'  => array(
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
		return W87_Sona_Shortcode::render_list(
			array(
				'folder' => (string) $attrs['folder'],
				'layout' => isset( $attrs['layout'] ) && 'grid' === $attrs['layout'] ? 'grid' : 'list',
				'title'  => isset( $attrs['title'] ) ? (string) $attrs['title'] : '',
			)
		);
	}
}
