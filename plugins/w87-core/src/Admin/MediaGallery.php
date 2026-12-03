<?php
/**
 * W87 Medi: the media hub (Library), Lumi (photos and video) and Sona (audio).
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\UI;
use W87\Core\Medi\Library;

defined( 'ABSPATH' ) || exit;

/**
 * One folder browser over the normal Media Library, shown three ways: the
 * Medi Library (every file), Lumi (photos and video) and Sona (audio). Files,
 * URLs and the library itself are untouched; folders are labels. Every screen
 * shares one header, one section strip and Core's shared tokens and
 * components: the product changes the file types and the accent, never the
 * design system.
 */
final class MediaGallery {

	const SLUG      = 'w87-core-medi';
	const LIB_SLUG  = 'w87-core-library'; // 0.9.0 only; now redirects.
	const SONA_SLUG = 'w87-core-sona';
	const HUB_TABS  = array( 'library', 'convert', 'settings' );
	const TABS      = array( 'gallery', 'videos', 'galleries', 'favicon' );
	const SONA_TABS = array( 'library', 'playlists', 'podcasts', 'player', 'metadata' );

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 11 );
		add_action( 'admin_menu', array( $this, 'tidy_menu' ), 99 );
		add_action( 'admin_init', array( $this, 'legacy_redirects' ) );
		add_action( 'load-media_page_w87-converter', array( $this, 'converter_screen' ) );
		add_filter( 'parent_file', array( $this, 'parent_file' ) );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * The W87 Medi sidebar menu stays as it is: W87 Lumi, W87 Sona, Media
	 * Library and Convert. The Medi Library (every file) is reached from the
	 * section strip on every Medi screen, so it is registered but not listed.
	 *
	 * @return void
	 */
	public function menu() {
		add_menu_page( __( 'W87 Medi', 'w87-core' ), __( 'W87 Medi', 'w87-core' ), 'upload_files', self::SLUG, array( $this, 'render' ), 'dashicons-format-gallery', 11 );
		add_submenu_page( self::SLUG, __( 'W87 Lumi Media Gallery', 'w87-core' ), __( 'W87 Lumi', 'w87-core' ), 'upload_files', self::SLUG, array( $this, 'render' ) );
		add_submenu_page( self::SLUG, __( 'W87 Sona Audio Library', 'w87-core' ), __( 'W87 Sona', 'w87-core' ), 'upload_files', self::SONA_SLUG, array( $this, 'render' ) );
		add_submenu_page( self::SLUG, __( 'Media Library', 'w87-core' ), __( 'Media Library', 'w87-core' ), 'upload_files', 'upload.php' );
		if ( self::converter_active() ) {
			add_submenu_page( self::SLUG, __( 'Convert (WebP+M)', 'w87-core' ), __( 'Convert (WebP+M)', 'w87-core' ), 'upload_files', self::convert_slug() );
		}
	}

	/**
	 * The converter is listed once, under W87 Medi.
	 *
	 * @return void
	 */
	public function tidy_menu() {
		if ( self::converter_active() ) {
			remove_submenu_page( 'upload.php', 'w87-converter' );
		}
	}

	/**
	 * Old addresses keep working: Convert goes to the converter, Sona's old
	 * Settings tab and the short-lived Library page go to the Medi sections.
	 *
	 * @return void
	 */
	public function legacy_redirects() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable
		$to = self::legacy_target( $page, $tab, self::converter_active(), MediConvert::ready() );
		if ( null !== $to ) {
			wp_safe_redirect( 'converter' === $to[0] ? admin_url( 'upload.php?page=w87-converter' ) : self::url( $to[1], $to[0] ) );
			exit;
		}
	}

	/**
	 * Where an old Medi address now lives, or null when it is current. Pure.
	 *
	 * @param string $page      Page slug.
	 * @param string $tab       Tab.
	 * @param bool   $converter Is the converter active.
	 * @param bool   $drawn     Does Medi draw the converter's screen itself.
	 * @return array{0:string,1:string}|null Product (or 'converter') and tab.
	 */
	public static function legacy_target( $page, $tab, $converter, $drawn = false ) {
		if ( 'w87-converter' === $page ) {
			return $converter && $drawn ? array( 'medi', 'convert' ) : null;
		}
		if ( self::LIB_SLUG === $page ) {
			return array( 'medi', self::tab( $tab, 'medi' ) );
		}
		if ( ! in_array( $page, array( self::SLUG, self::SONA_SLUG ), true ) ) {
			return null;
		}
		if ( 'convert' === $tab && $converter && ! $drawn ) {
			return array( 'converter', '' );
		}
		if ( self::SONA_SLUG === $page && in_array( $tab, array( 'settings', 'convert' ), true ) ) {
			return array( 'medi', $tab );
		}
		return null;
	}

	/**
	 * The converter page: keep its title and show the Medi header above it.
	 *
	 * @return void
	 */
	public function converter_screen() {
		global $title;
		$title = __( 'Convert (WebP+M)', 'w87-core' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( self::converter_active() ) {
			add_action( 'all_admin_notices', array( $this, 'render_converter_head' ), 1 );
		}
	}

	/**
	 * Medi header and sections above the converter.
	 *
	 * @return void
	 */
	public function render_converter_head() {
		echo '<div class="w87-core-app w87-medi w87-medi--medi w87-medi--strip">';
		$this->render_head( 'medi', 'convert' );
		echo '</div>';
	}

	/**
	 * Highlight W87 Medi on the converter.
	 *
	 * @param string $parent_file Parent menu.
	 * @return string
	 */
	public function parent_file( $parent_file ) {
		return self::on_converter() ? self::SLUG : $parent_file;
	}

	/**
	 * Highlight Convert on the converter, Media Library on the Medi Library
	 * and nothing extra on Medi Settings (it is not W87 Lumi).
	 *
	 * @param string|null $submenu_file Submenu.
	 * @return string|null
	 */
	public function submenu_file( $submenu_file ) {
		if ( self::on_converter() ) {
			return 'upload.php?page=w87-converter';
		}
		if ( 'medi' === self::current_product() ) {
			$tab = self::current_tab( 'medi' );
			if ( 'convert' === $tab && self::medi_converts() ) {
				return self::convert_slug();
			}
			return 'library' === $tab ? 'upload.php' : '';
		}
		return $submenu_file;
	}

	/**
	 * The page query argument.
	 *
	 * @return string
	 */
	private static function get_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	}

	/**
	 * Is the converter page open?
	 *
	 * @return bool
	 */
	private static function on_converter() {
		global $pagenow;
		return 'upload.php' === $pagenow && 'w87-converter' === self::get_page() && self::converter_active();
	}

	/**
	 * Does Medi show the converter on its own Convert tab?
	 *
	 * @return bool
	 */
	private static function medi_converts() {
		return self::converter_active() && MediConvert::ready();
	}

	/**
	 * Menu slug of Convert: the Medi tab, or the converter's own page when
	 * an older converter is installed that Medi cannot draw.
	 *
	 * @return string
	 */
	private static function convert_slug() {
		return self::medi_converts() ? 'admin.php?page=' . self::SLUG . '&tab=convert' : 'upload.php?page=w87-converter';
	}

	/**
	 * Is the WebP&M converter (standalone or inside Sona) active?
	 *
	 * @return bool
	 */
	private static function converter_active() {
		return defined( 'W87C_VERSION' ) || class_exists( 'W87_Converter' );
	}

	/**
	 * The Medi hub and its two products. Pure.
	 *
	 * @return array<string,array>
	 */
	public static function products() {
		return array(
			'medi' => array(
				'slug'   => self::SLUG,
				'accept' => '',
				'tabs'   => array(
					'library'  => array( __( 'Library', 'w87-core' ), 'folder', 'all' ),
					'convert'  => array( __( 'Convert', 'w87-core' ), 'convert', '' ),
					'settings' => array( __( 'Settings', 'w87-core' ), 'settings', '' ),
				),
			),
			'lumi' => array(
				'slug'   => self::SLUG,
				'accept' => 'image/*,video/*',
				'tabs'   => array(
					'gallery'   => array( __( 'Gallery', 'w87-core' ), 'media', 'visual' ),
					'videos'    => array( __( 'Videos', 'w87-core' ), 'video', 'video' ),
					'galleries' => array( __( 'Galleries', 'w87-core' ), 'grid', '' ),
					'favicon'   => array( __( 'Favicon', 'w87-core' ), 'brush', '' ),
				),
			),
			'sona' => array(
				'slug'   => self::SONA_SLUG,
				'accept' => 'audio/*',
				'tabs'   => array(
					'library'   => array( __( 'Library', 'w87-core' ), 'music', 'audio' ),
					'playlists' => array( __( 'Playlists', 'w87-core' ), 'list', '' ),
					'podcasts'  => array( __( 'Podcasts', 'w87-core' ), 'mic', '' ),
					'player'    => array( __( 'Player', 'w87-core' ), 'play', '' ),
					'metadata'  => array( __( 'Metadata (SEO)', 'w87-core' ), 'tag', '' ),
				),
			),
		);
	}

	/**
	 * Product for a page slug and tab. Pure. The W87 Medi menu page is Lumi,
	 * and its library, convert and settings tabs are the Medi sections.
	 *
	 * @param mixed $page Page slug.
	 * @param mixed $tab  Tab.
	 * @return string medi, lumi or sona.
	 */
	public static function product( $page, $tab = '' ) {
		if ( self::SONA_SLUG === $page ) {
			return 'sona';
		}
		return self::SLUG === $page && is_string( $tab ) && in_array( $tab, self::HUB_TABS, true ) ? 'medi' : 'lumi';
	}

	/**
	 * Current tab. Pure.
	 *
	 * @param mixed  $raw     Raw value.
	 * @param string $product medi, lumi or sona.
	 * @return string
	 */
	public static function tab( $raw, $product = 'lumi' ) {
		$all  = self::products();
		$tabs = array_keys( $all[ isset( $all[ $product ] ) ? $product : 'lumi' ]['tabs'] );
		return is_string( $raw ) && in_array( $raw, $tabs, true ) ? $raw : $tabs[0];
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab     Tab.
	 * @param string $product medi, lumi or sona.
	 * @return string
	 */
	public static function url( $tab = '', $product = 'lumi' ) {
		$products = self::products();
		$product  = isset( $products[ $product ] ) ? $product : 'lumi';
		$args     = array( 'page' => $products[ $product ]['slug'] );
		if ( 'medi' === $product ) {
			$args['tab'] = self::tab( $tab, 'medi' ); // The Medi sections share Lumi's page, so the tab is always named.
		} elseif ( '' !== $tab && self::tab( '', $product ) !== $tab ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * The section strip shared by every Medi screen. Pure apart from URLs.
	 *
	 * @return array<string,array{0:string,1:string,2:string,3:string}> Label, caption, icon, URL.
	 */
	public static function sections() {
		return array(
			'lumi'     => array( __( 'Lumi', 'w87-core' ), __( 'Photos & Video', 'w87-core' ), 'camera', self::url( '', 'lumi' ) ),
			'sona'     => array( __( 'Sona', 'w87-core' ), __( 'Audio & Podcasts', 'w87-core' ), 'wave', self::url( '', 'sona' ) ),
			'library'  => array( __( 'Library', 'w87-core' ), __( 'All Media', 'w87-core' ), 'folder', self::url( '', 'medi' ) ),
			'convert'  => array( __( 'Convert', 'w87-core' ), __( 'WebP + More', 'w87-core' ), 'convert', self::converter_active() && ! MediConvert::ready() ? admin_url( 'upload.php?page=w87-converter' ) : self::url( 'convert', 'medi' ) ),
			'settings' => array( __( 'Settings', 'w87-core' ), __( 'Medi Options', 'w87-core' ), 'settings', self::url( 'settings', 'medi' ) ),
		);
	}

	/**
	 * Which section is lit for a product and tab. Pure.
	 *
	 * @param string $product medi, lumi or sona.
	 * @param string $tab     Tab.
	 * @return string
	 */
	public static function section( $product, $tab ) {
		return 'medi' === $product ? $tab : $product;
	}

	/**
	 * The product of this request, or '' when it is not a Medi screen.
	 *
	 * @return string
	 */
	private static function current_product() {
		$page = self::get_page();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return is_admin() && in_array( $page, array( self::SLUG, self::SONA_SLUG ), true ) ? self::product( $page, $tab ) : '';
	}

	/**
	 * Current tab of this request.
	 *
	 * @param string $product medi, lumi or sona.
	 * @return string
	 */
	private static function current_tab( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return self::tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '', $product );
	}

	/**
	 * Scripts and styles.
	 *
	 * @return void
	 */
	public function assets() {
		$url = W87_CORE_URL . 'assets/';
		if ( self::on_converter() ) {
			wp_enqueue_style( 'w87-core-medi', $url . 'css/medi.css', array( 'w87-core-components' ), W87_CORE_VERSION );
			return;
		}
		$product = self::current_product();
		if ( '' === $product ) {
			return;
		}
		$def = self::products()[ $product ];
		$tab = self::current_tab( $product );
		wp_enqueue_media(); // The poster picker uses the standard media modal.
		wp_enqueue_style( 'w87-core-medi', $url . 'css/medi.css', array( 'w87-core-components' ), W87_CORE_VERSION );
		wp_enqueue_script( 'w87-core-medi', $url . 'js/medi.js', array( 'wp-api-fetch' ), W87_CORE_VERSION, true );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		if ( 'medi' === $product && 'convert' === $tab && self::medi_converts() ) {
			MediConvert::enqueue();
		}
		if ( 'sona' === $product && 'playlists' === $tab ) {
			wp_enqueue_script( 'w87-core-playlists', $url . 'js/playlists.js', array( 'wp-api-fetch' ), W87_CORE_VERSION, true );
			wp_localize_script(
				'w87-core-playlists',
				'w87Playlists',
				array(
					'library' => self::url( 'library', 'sona' ),
					'i18n'    => self::playlist_strings(),
				)
			);
		}
		if ( 'lumi' === $product && 'galleries' === $tab ) {
			/**
			 * Lets W87 Lumi load its viewer here, for "Preview in Lumi".
			 */
			do_action( 'w87_lumi_admin_viewer' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared W87 hook that W87 Lumi listens to.
			wp_enqueue_script( 'w87-core-galleries', $url . 'js/galleries.js', array( 'wp-api-fetch' ), W87_CORE_VERSION, true );
			wp_localize_script(
				'w87-core-galleries',
				'w87Galleries',
				array(
					'library' => self::url( 'gallery', 'lumi' ),
					'i18n'    => self::gallery_strings(),
				)
			);
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$folder = isset( $_GET['folder'] ) ? (int) $_GET['folder'] : 0;
		wp_localize_script(
			'w87-core-medi',
			'w87Medi',
			array(
				'product'   => $product,
				'type'      => $def['tabs'][ $tab ][2] ? $def['tabs'][ $tab ][2] : 'all',
				'perPage'   => Library::PER_PAGE,
				'maxUpload' => wp_max_upload_size(),
				'search'    => $search,
				'folder'    => max( 0, $folder ),
				'i18n'      => self::strings(),
			)
		);
	}

	/**
	 * Interface strings for galleries.js.
	 *
	 * @return array<string,string>
	 */
	private static function gallery_strings() {
		return array(
			'empty'       => __( 'No galleries yet. Put photos or videos in a Medi folder and it appears here as a gallery.', 'w87-core' ),
			'noItems'     => __( 'This folder has no photos or videos yet.', 'w87-core' ),
			/* translators: %d: number of items */
			'items'       => __( '%d items', 'w87-core' ),
			'oneItem'     => __( '1 item', 'w87-core' ),
			/* translators: %s: date */
			'updated'     => __( 'Updated %s', 'w87-core' ),
			'folder'      => __( 'Medi folder', 'w87-core' ),
			'preview'     => __( 'Preview in Lumi', 'w87-core' ),
			'noLumi'      => __( 'W87 Lumi is not active, so galleries cannot show on your pages yet. Your galleries and their order are kept.', 'w87-core' ),
			'addMedia'    => __( 'Add media', 'w87-core' ),
			'moveUp'      => __( 'Move earlier', 'w87-core' ),
			'moveDown'    => __( 'Move later', 'w87-core' ),
			'toTop'       => __( 'Move to first', 'w87-core' ),
			'toBottom'    => __( 'Move to last', 'w87-core' ),
			'edit'        => __( 'Edit in Library', 'w87-core' ),
			'remove'      => __( 'Remove from gallery', 'w87-core' ),
			'removed'     => __( 'Removed from this gallery. The file stays in your Media Library.', 'w87-core' ),
			'more'        => __( 'More actions', 'w87-core' ),
			'drag'        => __( 'Drag to reorder, or focus and press Alt with an arrow key.', 'w87-core' ),
			'orderNote'   => __( 'Drag to reorder. The order is saved on the folder, so every page that shows this gallery stays in sync.', 'w87-core' ),
			'sortedNote'  => __( 'Sorted automatically. Choose Manual to set your own order.', 'w87-core' ),
			'settings'    => __( 'Gallery settings', 'w87-core' ),
			'layout'      => __( 'Layout', 'w87-core' ),
			'grid'        => __( 'Grid', 'w87-core' ),
			'masonry'     => __( 'Masonry', 'w87-core' ),
			'columns'     => __( 'Columns', 'w87-core' ),
			'order'       => __( 'Order', 'w87-core' ),
			'manual'      => __( 'Manual (drag to reorder)', 'w87-core' ),
			'newest'      => __( 'Newest first', 'w87-core' ),
			'oldest'      => __( 'Oldest first', 'w87-core' ),
			'byTitle'     => __( 'By title', 'w87-core' ),
			'viewer'      => __( 'Viewer', 'w87-core' ),
			'siteDefault' => __( 'Site default', 'w87-core' ),
			'studio'      => __( 'Studio', 'w87-core' ),
			'minimal'     => __( 'Minimal', 'w87-core' ),
			'captions'    => __( 'Show captions', 'w87-core' ),
			'subfolders'  => __( 'Include subfolders', 'w87-core' ),
			'place'       => __( 'Place it on a page', 'w87-core' ),
			'blockHint'   => __( 'Block: W87 Lumi Gallery, then pick this folder. Or paste this shortcode:', 'w87-core' ),
			'copy'        => __( 'Copy shortcode', 'w87-core' ),
			'copied'      => __( 'Copied.', 'w87-core' ),
			'sourceTitle' => __( 'One source of truth.', 'w87-core' ),
			'source'      => __( 'Images, titles, alt text and captions come from Medi. Edit a photo once and every gallery shows the change.', 'w87-core' ),
			'save'        => __( 'Save changes', 'w87-core' ),
			'saved'       => __( 'Gallery saved.', 'w87-core' ),
			'unsaved'     => __( 'You have unsaved changes.', 'w87-core' ),
			'openLibrary' => __( 'Open in Library', 'w87-core' ),
			'newFolder'   => __( 'New gallery folder', 'w87-core' ),
			'folderName'  => __( 'Folder name', 'w87-core' ),
			'create'      => __( 'Create', 'w87-core' ),
			'cancel'      => __( 'Cancel', 'w87-core' ),
			'created'     => __( 'Folder created. Add photos or videos to it in the Library and it shows here.', 'w87-core' ),
			'error'       => __( 'Something went wrong. Please try again.', 'w87-core' ),
		);
	}

	/**
	 * Interface strings for playlists.js.
	 *
	 * @return array<string,string>
	 */
	private static function playlist_strings() {
		return array(
			'loading'     => __( 'Loading playlists…', 'w87-core' ),
			'empty'       => __( 'No playlists yet. Put audio files in a Medi folder and it appears here as a playlist.', 'w87-core' ),
			'noTracks'    => __( 'This folder has no audio files yet.', 'w87-core' ),
			/* translators: %d: number of tracks */
			'tracks'      => __( '%d tracks', 'w87-core' ),
			'oneTrack'    => __( '1 track', 'w87-core' ),
			/* translators: %s: date */
			'updated'     => __( 'Updated %s', 'w87-core' ),
			'folder'      => __( 'Medi folder', 'w87-core' ),
			'play'        => __( 'Play', 'w87-core' ),
			'pause'       => __( 'Pause', 'w87-core' ),
			'shuffle'     => __( 'Shuffle', 'w87-core' ),
			'addTracks'   => __( 'Add tracks', 'w87-core' ),
			'title'       => __( 'Title', 'w87-core' ),
			'length'      => __( 'Length', 'w87-core' ),
			'moveUp'      => __( 'Move up', 'w87-core' ),
			'moveDown'    => __( 'Move down', 'w87-core' ),
			'toTop'       => __( 'Move to top', 'w87-core' ),
			'toBottom'    => __( 'Move to bottom', 'w87-core' ),
			'edit'        => __( 'Edit in Library', 'w87-core' ),
			'remove'      => __( 'Remove from playlist', 'w87-core' ),
			'removed'     => __( 'Removed from this playlist. The file stays in your Media Library.', 'w87-core' ),
			'more'        => __( 'More actions', 'w87-core' ),
			'drag'        => __( 'Drag to reorder, or focus and press Alt with the up or down arrow.', 'w87-core' ),
			'orderNote'   => __( 'Drag to reorder. The order is saved on the folder, so every player that uses it stays in sync.', 'w87-core' ),
			'sortedNote'  => __( 'Sorted automatically. Choose Manual to set your own order.', 'w87-core' ),
			'settings'    => __( 'Playlist settings', 'w87-core' ),
			'order'       => __( 'Track order', 'w87-core' ),
			'manual'      => __( 'Manual (drag to reorder)', 'w87-core' ),
			'newest'      => __( 'Newest first', 'w87-core' ),
			'oldest'      => __( 'Oldest first', 'w87-core' ),
			'byTitle'     => __( 'By title', 'w87-core' ),
			'site'        => __( 'Use as site player playlist', 'w87-core' ),
			'siteAdmin'   => __( 'Only an administrator can change the site player playlist.', 'w87-core' ),
			'autoplay'    => __( 'Autoplay next track', 'w87-core' ),
			'subfolders'  => __( 'Include subfolders', 'w87-core' ),
			'place'       => __( 'Place it on a page', 'w87-core' ),
			'blockHint'   => __( 'Block: W87 Sona Playlist, then pick this folder. Or paste this shortcode:', 'w87-core' ),
			'copy'        => __( 'Copy shortcode', 'w87-core' ),
			'copied'      => __( 'Copied.', 'w87-core' ),
			'sourceTitle' => __( 'One source of truth.', 'w87-core' ),
			'source'      => __( 'Tracks, titles and artwork come from Medi. Edit a track once and every playlist and player shows the change.', 'w87-core' ),
			'save'        => __( 'Save changes', 'w87-core' ),
			'saved'       => __( 'Playlist saved.', 'w87-core' ),
			'unsaved'     => __( 'You have unsaved changes.', 'w87-core' ),
			'openLibrary' => __( 'Open in Library', 'w87-core' ),
			'newFolder'   => __( 'New playlist folder', 'w87-core' ),
			'folderName'  => __( 'Folder name', 'w87-core' ),
			'create'      => __( 'Create', 'w87-core' ),
			'cancel'      => __( 'Cancel', 'w87-core' ),
			'created'     => __( 'Folder created. Add audio files to it in the Library and it shows here.', 'w87-core' ),
			'intro'       => __( 'Each playlist is a Medi folder. Add a folder in the Library and it appears here.', 'w87-core' ),
			'noSona'      => __( 'W87 Sona is not active, so playlists cannot play on your pages yet. Your playlists and their order are kept.', 'w87-core' ),
			'error'       => __( 'Something went wrong. Please try again.', 'w87-core' ),
			'preview'     => __( 'Preview in this page only. Visitors hear playlists through the W87 Sona player.', 'w87-core' ),
		);
	}

	/**
	 * Interface strings for medi.js.
	 *
	 * @return array<string,string>
	 */
	private static function strings() {
		return array(
			'allMedia'      => __( 'All Media', 'w87-core' ),
			'unfiled'       => __( 'Not in a folder', 'w87-core' ),
			'myFolders'     => __( 'My Folders', 'w87-core' ),
			'newFolder'     => __( 'New Folder', 'w87-core' ),
			'folderName'    => __( 'Folder name', 'w87-core' ),
			'rename'        => __( 'Rename', 'w87-core' ),
			'deleteFolder'  => __( 'Delete folder', 'w87-core' ),
			'confirmFolder' => __( 'Delete this folder? The files in it stay in your Media Library; only the folder label goes.', 'w87-core' ),
			/* translators: %d: number of files */
			'items'         => __( '%d items', 'w87-core' ),
			'item'          => __( '1 item', 'w87-core' ),
			/* translators: %d: number of selected files */
			'selected'      => __( '%d selected', 'w87-core' ),
			'moveTo'        => __( 'Move to folder', 'w87-core' ),
			'removeFolder'  => __( 'Remove from folders', 'w87-core' ),
			'deleteFiles'   => __( 'Delete permanently', 'w87-core' ),
			/* translators: %d: number of files */
			'confirmDelete' => __( 'Permanently delete %d file(s)? This removes them from the Media Library and the server and cannot be undone. Pages that use them will show broken images.', 'w87-core' ),
			'empty'         => __( 'No media here yet.', 'w87-core' ),
			'emptySearch'   => __( 'Nothing matches that search.', 'w87-core' ),
			'loading'       => __( 'Loading…', 'w87-core' ),
			'saved'         => __( 'Saved', 'w87-core' ),
			'save'          => __( 'Save', 'w87-core' ),
			'saveChanges'   => __( 'Save Changes', 'w87-core' ),
			'error'         => __( 'Something went wrong. Nothing was changed.', 'w87-core' ),
			'details'       => __( 'Details', 'w87-core' ),
			'seo'           => __( 'SEO', 'w87-core' ),
			'usage'         => __( 'Usage', 'w87-core' ),
			'title'         => __( 'Title', 'w87-core' ),
			'alt'           => __( 'Alt text', 'w87-core' ),
			'caption'       => __( 'Caption', 'w87-core' ),
			'description'   => __( 'Description', 'w87-core' ),
			'more'          => __( 'More actions', 'w87-core' ),
			'edit'          => __( 'Edit in WordPress', 'w87-core' ),
			'open'          => __( 'Open file', 'w87-core' ),
			'copyUrl'       => __( 'Copy URL', 'w87-core' ),
			'copied'        => __( 'Copied', 'w87-core' ),
			'notUsed'       => __( 'Not found in any post, page or featured image. Theme settings, widgets and other plugins are not searched.', 'w87-core' ),
			'usageNote'     => __( 'Searched: featured images and the content of posts, pages and other content types.', 'w87-core' ),
			/* translators: %s: date */
			'uploaded'      => __( 'Uploaded %s', 'w87-core' ),
			/* translators: 1: current file number, 2: total files */
			'uploading'     => __( 'Uploading %1$d of %2$d…', 'w87-core' ),
			/* translators: %s: file name */
			'tooBig'        => __( '%s is larger than the upload limit.', 'w87-core' ),
			'sortNewest'    => __( 'Newest', 'w87-core' ),
			'sortOldest'    => __( 'Oldest', 'w87-core' ),
			'sortName'      => __( 'Name A–Z', 'w87-core' ),
			'sortNameDesc'  => __( 'Name Z–A', 'w87-core' ),
			'sort'          => __( 'Sort', 'w87-core' ),
			'view'          => __( 'View', 'w87-core' ),
			'small'         => __( 'Small', 'w87-core' ),
			'medium'        => __( 'Medium', 'w87-core' ),
			'large'         => __( 'Large', 'w87-core' ),
			/* translators: %d: files per page */
			'perPage'       => __( '%d per page', 'w87-core' ),
			'selectAll'     => __( 'Select all on this page', 'w87-core' ),
			'close'         => __( 'Close', 'w87-core' ),
			'prev'          => __( 'Previous page', 'w87-core' ),
			'next'          => __( 'Next page', 'w87-core' ),
			/* translators: 1: current page, 2: total pages */
			'pageOf'        => __( 'Page %1$d of %2$d', 'w87-core' ),
			'noSelection'   => __( 'Select a file to see its details.', 'w87-core' ),
			/* translators: 1: checks passed, 2: total checks */
			'passes'        => __( '%1$d of %2$d checks pass', 'w87-core' ),
			'artist'        => __( 'Artist', 'w87-core' ),
			'album'         => __( 'Album', 'w87-core' ),
			'genre'         => __( 'Genre', 'w87-core' ),
			'poster'        => __( 'Poster image', 'w87-core' ),
			'posterHint'    => __( 'Recommended: 1000 × 1000 px (JPG, PNG, WebP). Saved as the file\'s featured image.', 'w87-core' ),
			'chooseImage'   => __( 'Choose Image', 'w87-core' ),
			'uploadImage'   => __( 'Upload Image', 'w87-core' ),
			'removePoster'  => __( 'Remove poster', 'w87-core' ),
			'play'          => __( 'Play', 'w87-core' ),
			'pause'         => __( 'Pause', 'w87-core' ),
			'metadata'      => __( 'Metadata (SEO)', 'w87-core' ),
			'allAudio'      => __( 'All Audio', 'w87-core' ),
			/* translators: %d: number of tracks */
			'tracks'        => __( '%d tracks', 'w87-core' ),
			'track'         => __( '1 track', 'w87-core' ),
			'duration'      => __( 'Duration', 'w87-core' ),
		);
	}

	/**
	 * Render a Medi screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage media.', 'w87-core' ), 403 );
		}
		$product = self::current_product();
		$product = '' === $product ? 'lumi' : $product;
		$def     = self::products()[ $product ];
		$tab     = self::current_tab( $product );

		echo '<div class="wrap w87-core-app w87-medi w87-medi--' . esc_attr( $product ) . '" data-tab="' . esc_attr( $tab ) . '">';
		$this->render_head( $product, $tab );
		echo '<hr class="wp-header-end">';
		if ( $def['tabs'][ $tab ][2] ) {
			$this->render_browser( $product, $tab );
		} elseif ( 'lumi' === $product && 'galleries' === $tab ) {
			$this->render_titlebar( $product, $tab, false );
			$this->render_galleries();
		} elseif ( 'sona' === $product && 'playlists' === $tab ) {
			$this->render_titlebar( $product, $tab, false );
			$this->render_playlists();
		} elseif ( 'medi' === $product && 'convert' === $tab && self::medi_converts() ) {
			$this->render_titlebar( $product, $tab, false );
			MediConvert::render();
		} else {
			$this->render_titlebar( $product, $tab, false );
			$this->render_panel( $product, $tab );
		}
		echo '</div>';
	}

	/**
	 * Header (brand and search) and the section strip.
	 *
	 * @param string $product medi, lumi or sona.
	 * @param string $tab     Tab.
	 * @return void
	 */
	private function render_head( $product, $tab ) {
		$lit = self::section( $product, $tab );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		?>
		<header class="w87-medi__head">
			<div class="w87-medi__brand">
				<span class="w87-medi__logo"><?php echo UI::icon( 'media' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
				<div>
					<h1><?php esc_html_e( 'W87 Medi', 'w87-core' ); ?></h1>
					<p><?php esc_html_e( 'Media Hub · Photos · Videos · Audio · Convert', 'w87-core' ); ?></p>
				</div>
			</div>
			<form class="w87-medi__search" role="search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" data-medi-searchform>
				<input type="hidden" name="page" value="<?php echo esc_attr( self::products()[ $product ]['slug'] ); ?>">
				<?php echo UI::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<label class="screen-reader-text" for="w87-medi-search"><?php esc_html_e( 'Search media', 'w87-core' ); ?></label>
				<input id="w87-medi-search" type="search" name="s" value="<?php echo esc_attr( $query ); ?>" data-medi-search placeholder="<?php esc_attr_e( 'Search media…', 'w87-core' ); ?>" autocomplete="off">
				<kbd aria-hidden="true">⌘K</kbd>
			</form>
		</header>
		<nav class="w87-medi__sections" aria-label="<?php esc_attr_e( 'W87 Medi', 'w87-core' ); ?>">
			<?php foreach ( self::sections() as $key => $s ) : ?>
				<a class="w87-medi__section<?php echo $key === $lit ? ' is-active' : ''; ?>" href="<?php echo esc_url( $s[3] ); ?>"<?php echo $key === $lit ? ' aria-current="page"' : ''; ?>>
					<?php echo UI::icon( $s[2] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<span><strong><?php echo esc_html( $s[0] ); ?></strong><small><?php echo esc_html( $s[1] ); ?></small></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Page title, intro, the product's own tabs and the upload button.
	 *
	 * @param string $product medi, lumi or sona.
	 * @param string $tab     Tab.
	 * @param bool   $browse  Whether this tab browses files.
	 * @return void
	 */
	private function render_titlebar( $product, $tab, $browse ) {
		$def    = self::products()[ $product ];
		$titles = array(
			'medi' => array(
				'library'  => array( __( 'Media Library', 'w87-core' ), __( 'Manage, organize and present all your media in one place.', 'w87-core' ) ),
				'convert'  => array( __( 'Convert', 'w87-core' ), __( 'Lighter images and videos for faster pages. Originals stay exactly as they are unless you choose to replace them.', 'w87-core' ) ),
				'settings' => array( __( 'Settings', 'w87-core' ), __( 'How Medi, Lumi and Sona work on this site.', 'w87-core' ) ),
			),
			'lumi' => array(
				'gallery'   => array( __( 'Lumi Gallery', 'w87-core' ), __( 'Your photos and videos, ready for galleries and the lightbox.', 'w87-core' ) ),
				'videos'    => array( __( 'Lumi Videos', 'w87-core' ), __( 'Every video in your library.', 'w87-core' ) ),
				'galleries' => array( __( 'Galleries', 'w87-core' ), __( 'Turn any Medi folder of photos and videos into a gallery for your pages.', 'w87-core' ) ),
				'favicon'   => array( __( 'Favicon', 'w87-core' ), __( 'The small icon browsers show for this site.', 'w87-core' ) ),
			),
			'sona' => array(
				'library' => array( __( 'Audio Library', 'w87-core' ), __( 'Manage your music, podcasts and audio media.', 'w87-core' ) ),
			),
		);
		$t      = isset( $titles[ $product ][ $tab ] ) ? $titles[ $product ][ $tab ] : array( $def['tabs'][ $tab ][0], '' );
		?>
		<div class="w87-medi__titlebar">
			<div>
				<h2><?php echo esc_html( $t[0] ); ?></h2>
				<?php if ( '' !== $t[1] ) : ?>
					<p><?php echo esc_html( $t[1] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="w87-medi__tools">
				<?php if ( 'medi' !== $product ) : ?>
					<nav class="w87-medi__subtabs" aria-label="<?php echo esc_attr( 'sona' === $product ? __( 'Sona', 'w87-core' ) : __( 'Lumi', 'w87-core' ) ); ?>">
						<?php
						foreach ( $def['tabs'] as $key => $sub ) {
							printf(
								'<a class="w87-medi__subtab%1$s" href="%2$s"%3$s>%4$s<span>%5$s</span></a>',
								$key === $tab ? ' is-active' : '',
								esc_url( self::url( $key, $product ) ),
								$key === $tab ? ' aria-current="page"' : '',
								UI::icon( $sub[1] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
								esc_html( $sub[0] )
							);
						}
						?>
					</nav>
				<?php endif; ?>
				<?php
				if ( 'medi' === $product && 'convert' === $tab && self::medi_converts() ) {
					MediConvert::render_tools();
				}
				?>
				<?php if ( $browse ) : ?>
					<label class="w87-btn w87-btn--primary w87-medi__upload"><?php echo UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Upload', 'w87-core' ); ?></span><input type="file" multiple<?php echo $def['accept'] ? ' accept="' . esc_attr( $def['accept'] ) . '"' : ''; ?> data-medi-upload class="screen-reader-text"></label>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The browser: folders, files and details. Filled by medi.js.
	 *
	 * @param string $product medi, lumi or sona.
	 * @param string $tab     Tab.
	 * @return void
	 */
	private function render_browser( $product, $tab ) {
		$this->render_titlebar( $product, $tab, true );
		$views = array(
			'grid'  => array( 'grid', __( 'Tiles', 'w87-core' ) ),
			'list'  => array( 'list', __( 'List', 'w87-core' ) ),
			'cards' => array( 'cards', __( 'Tiles with names', 'w87-core' ) ),
		);
		?>
		<div class="w87-medi__body">
			<aside class="w87-medi__folders w87-card" aria-label="<?php esc_attr_e( 'Folders', 'w87-core' ); ?>">
				<div class="w87-medi__phead">
					<h2><?php echo UI::icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Folders', 'w87-core' ); ?></h2>
					<button type="button" class="w87-medi__iconbtn" data-medi-toggle="folders" title="<?php esc_attr_e( 'Hide folders', 'w87-core' ); ?>"><?php echo UI::icon( 'collapse' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Hide folders', 'w87-core' ); ?></span></button>
				</div>
				<div class="w87-medi__treebox" data-medi-tree><p class="w87-note"><?php esc_html_e( 'Loading…', 'w87-core' ); ?></p></div>
				<button type="button" class="w87-medi__newfolder" data-medi-newfolder><?php echo UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'New Folder', 'w87-core' ); ?></button>
			</aside>
			<section class="w87-medi__main w87-card" aria-label="<?php esc_attr_e( 'Files', 'w87-core' ); ?>">
				<div class="w87-medi__toolbar">
					<button type="button" class="w87-medi__iconbtn w87-medi__reopen" data-medi-toggle="folders" title="<?php esc_attr_e( 'Show folders', 'w87-core' ); ?>"><?php echo UI::icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Show folders', 'w87-core' ); ?></span></button>
					<div class="w87-medi__bar" data-medi-bar></div>
					<div class="w87-medi__views" role="group" aria-label="<?php esc_attr_e( 'Layout', 'w87-core' ); ?>">
						<?php foreach ( $views as $key => $v ) : ?>
							<button type="button" data-medi-view="<?php echo esc_attr( $key ); ?>" aria-pressed="false" title="<?php echo esc_attr( $v[1] ); ?>"><?php echo UI::icon( $v[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php echo esc_html( $v[1] ); ?></span></button>
						<?php endforeach; ?>
						<button type="button" data-medi-focus aria-pressed="false" title="<?php esc_attr_e( 'Focus: hide the side panels', 'w87-core' ); ?>"><?php echo UI::icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Focus: hide the side panels', 'w87-core' ); ?></span></button>
					</div>
				</div>
				<nav class="w87-medi__crumbs" data-medi-crumbs aria-label="<?php esc_attr_e( 'Folder path', 'w87-core' ); ?>"></nav>
				<div class="w87-medi__status" data-medi-status role="status" aria-live="polite"></div>
				<div class="w87-medi__grid" data-medi-grid></div>
				<div class="w87-medi__pager" data-medi-pager></div>
			</section>
			<aside class="w87-medi__details w87-card" data-medi-details aria-label="<?php esc_attr_e( 'Details', 'w87-core' ); ?>"></aside>
		</div>
		<?php
	}

	/**
	 * Link to the Lumi or Sona plugin's own settings, when that plugin is active.
	 *
	 * @param string      $product lumi or sona.
	 * @param string|null $label   Button text.
	 * @return string
	 */
	private static function plugin_settings_link( $product, $label = null ) {
		$active = 'sona' === $product ? defined( 'W87_SONA_VERSION' ) : defined( 'W87_LUMI_VERSION' );
		if ( ! $active ) {
			return '';
		}
		if ( null === $label ) {
			$label = 'sona' === $product ? __( 'Sona Settings', 'w87-core' ) : __( 'Lumi Settings', 'w87-core' );
		}
		return '<a class="w87-btn w87-btn--ghost" href="' . esc_url( admin_url( 'admin.php?page=' . ( 'sona' === $product ? 'w87-sona' : 'w87-lumi' ) ) ) . '">' . esc_html( $label ) . '</a>';
	}

	/**
	 * Tabs that do not browse files: honest pointers to what works today and
	 * what is coming.
	 *
	 * @param string $product medi, lumi or sona.
	 * @param string $tab     Tab.
	 * @return void
	 */
	private function render_panel( $product, $tab ) {
		echo '<section class="w87-card w87-medi__panel">';
		if ( 'convert' === $tab ) {
			echo '<h2 class="w87-card__title">' . esc_html__( 'Convert to WebP, phone MP4 and WebM', 'w87-core' ) . '</h2>';
			echo '<p>' . esc_html__( 'The W87 WebP&M Converter adds a WebP copy of every JPEG and PNG and makes a phone MP4 and a WebM of every video. Originals stay as they are unless you choose to replace them.', 'w87-core' ) . '</p>';
			echo '<p class="w87-note">' . esc_html__( 'The converter is not active on this site. It ships inside W87 Sona and as the standalone W87 WebP&M Converter plugin.', 'w87-core' ) . '</p>';
		} elseif ( 'favicon' === $tab ) {
			$icon = get_site_icon_url( 96 );
			echo '<h2 class="w87-card__title">' . esc_html__( 'Favicon', 'w87-core' ) . '</h2>';
			if ( $icon ) {
				echo '<p class="w87-medi__favicon"><img src="' . esc_url( $icon ) . '" width="48" height="48" alt=""> ' . esc_html__( 'This site has a Site Icon.', 'w87-core' ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'This site has no Site Icon yet, so browsers show a blank tab icon.', 'w87-core' ) . '</p>';
			}
			echo '<p>' . esc_html__( 'WordPress makes every favicon size from one square image of at least 512 × 512 pixels. W87 Noto takes over favicons with the rest of the brand settings in a later release.', 'w87-core' ) . '</p>';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<p><a class="w87-btn w87-btn--primary" href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Set the Site Icon', 'w87-core' ) . '</a></p>';
			}
		} elseif ( 'settings' === $tab ) {
			echo '<h2 class="w87-card__title">' . esc_html__( 'Medi Options', 'w87-core' ) . '</h2>';
			echo '<ul class="w87-medi__facts">';
			echo '<li>' . esc_html__( 'Folders are labels only, shared by the Library, Lumi and Sona. Creating, renaming, moving or deleting a folder never moves a file or changes a link.', 'w87-core' ) . '</li>';
			echo '<li>' . esc_html(
				sprintf(
					/* translators: %s: size */
					__( 'Upload limit on this server: %s.', 'w87-core' ),
					size_format( wp_max_upload_size() )
				)
			) . '</li>';
			echo '<li>' . esc_html__( 'Light, Dark or Auto appearance and the brand colours come from W87 Core > Site Profile, and move to W87 Noto when it ships.', 'w87-core' ) . '</li>';
			echo '<li>' . esc_html__( 'Layout, thumbnail size, items per page and open panels are remembered in this browser.', 'w87-core' ) . '</li>';
			echo '</ul>';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<p class="w87-medi__dbtns">';
				echo self::plugin_settings_link( 'lumi' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
				echo self::plugin_settings_link( 'sona' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
				echo '<a class="w87-btn w87-btn--ghost" href="' . esc_url( admin_url( 'options-media.php' ) ) . '">' . esc_html__( 'WordPress media settings', 'w87-core' ) . '</a></p>';
			}
		} else {
			$coming = array(
				'playlists' => array( __( 'Playlists', 'w87-core' ), __( 'Group tracks into ordered playlists you can place on any page with one block or shortcode. Until then, WordPress\'s own Audio Playlist block works with the tracks in this library.', 'w87-core' ) ),
				'podcasts'  => array( __( 'Podcasts', 'w87-core' ), __( 'Shows, episodes and a podcast feed for Apple Podcasts and Spotify, built on the tracks in this library.', 'w87-core' ) ),
				'player'    => array( __( 'Player', 'w87-core' ), __( 'A W87 audio player for your pages that shows the track poster, title and artist, styled from your Site Profile brand.', 'w87-core' ) ),
				'metadata'  => array( __( 'Metadata (SEO)', 'w87-core' ), __( 'A site-wide view of tracks missing an artist, album, description or poster. Today each track\'s checks are in the SEO tab of its details panel in the Library.', 'w87-core' ) ),
			);
			$c      = isset( $coming[ $tab ] ) ? $coming[ $tab ] : array( '', '' );
			echo '<h2 class="w87-card__title">' . esc_html( $c[0] ) . ' ' . UI::chip( __( 'Coming in a later release', 'w87-core' ), 'planned' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped chip.
			echo '<p>' . esc_html( $c[1] ) . '</p>';
			echo '<p class="w87-medi__dbtns">';
			if ( 'player' === $tab && current_user_can( 'manage_options' ) ) {
				echo self::plugin_settings_link( 'sona', __( 'Today\'s player settings (W87 Sona plugin)', 'w87-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
			}
			echo '<a class="w87-btn w87-btn--ghost" href="' . esc_url( self::url( '', $product ) ) . '">' . esc_html__( 'Back to the Library', 'w87-core' ) . '</a></p>';
		}
		echo '</section>';
	}

	/**
	 * Sona Playlists: playlist folders, the open playlist and its settings.
	 * Filled by playlists.js.
	 *
	 * @return void
	 */
	private function render_playlists() {
		?>
		<div class="w87-medi__body w87-pl" data-w87-playlists<?php echo defined( 'W87_SONA_VERSION' ) ? '' : ' data-no-sona'; ?>>
			<aside class="w87-card w87-pl__lists" aria-label="<?php esc_attr_e( 'Playlists', 'w87-core' ); ?>">
				<h3 class="w87-pl__h"><?php esc_html_e( 'Playlists', 'w87-core' ); ?></h3>
				<p class="w87-pl__hint"><?php esc_html_e( 'Each playlist is a Medi folder. Add a folder in the Library and it appears here.', 'w87-core' ); ?></p>
				<ul class="w87-pl__items" data-pl-lists><li class="w87-pl__wait"><?php esc_html_e( 'Loading playlists…', 'w87-core' ); ?></li></ul>
				<div data-pl-new></div>
			</aside>
			<section class="w87-card w87-pl__main" data-pl-main aria-live="polite"></section>
			<aside class="w87-card w87-pl__side" data-pl-side aria-label="<?php esc_attr_e( 'Playlist settings', 'w87-core' ); ?>"></aside>
		</div>
		<?php
	}

	/**
	 * Lumi Galleries: gallery folders, the open gallery and its settings.
	 * Filled by galleries.js.
	 *
	 * @return void
	 */
	private function render_galleries() {
		?>
		<div class="w87-medi__body w87-pl w87-gl" data-w87-galleries<?php echo defined( 'W87_LUMI_VERSION' ) ? '' : ' data-no-lumi'; ?>>
			<aside class="w87-card w87-pl__lists" aria-label="<?php esc_attr_e( 'Galleries', 'w87-core' ); ?>">
				<h3 class="w87-pl__h"><?php esc_html_e( 'Galleries', 'w87-core' ); ?></h3>
				<p class="w87-pl__hint"><?php esc_html_e( 'Each gallery is a Medi folder. Photos and videos in it show here, ready for the Lumi viewer.', 'w87-core' ); ?></p>
				<ul class="w87-pl__items" data-gl-lists><li class="w87-pl__wait"><?php esc_html_e( 'Loading galleries…', 'w87-core' ); ?></li></ul>
				<div data-gl-new></div>
			</aside>
			<section class="w87-card w87-pl__main" data-gl-main aria-live="polite"></section>
			<aside class="w87-card w87-pl__side" data-gl-side aria-label="<?php esc_attr_e( 'Gallery settings', 'w87-core' ); ?>"></aside>
		</div>
		<?php
	}
}
