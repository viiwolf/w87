<?php
/**
 * W87 Medi screens: the Lumi media gallery and the Sona audio library.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\UI;
use W87\Core\Medi\Library;

defined( 'ABSPATH' ) || exit;

/**
 * One folder browser over the normal Media Library, shown as two products:
 * Lumi (photos and video) and Sona (audio). Files, URLs and the library
 * itself are untouched; folders are labels. Both screens use Core's shared
 * tokens and components: the product changes the name, icon, accent and the
 * file types, never the design system.
 */
final class MediaGallery {

	const SLUG      = 'w87-core-medi';
	const SONA_SLUG = 'w87-core-sona';
	const TABS      = array( 'gallery', 'videos', 'convert', 'favicon', 'settings' );
	const SONA_TABS = array( 'library', 'playlists', 'podcasts', 'player', 'metadata', 'settings' );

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
		add_action( 'admin_menu', array( $this, 'fold_converter' ), 99 );
		add_action( 'load-media_page_w87-converter', array( $this, 'converter_title' ) );
		add_filter( 'parent_file', array( $this, 'converter_parent' ) );
		add_filter( 'submenu_file', array( $this, 'converter_submenu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * The W87 Medi menu: Lumi, Sona, the Media Library and the converter.
	 *
	 * @return void
	 */
	public function menu() {
		add_menu_page( __( 'W87 Medi', 'w87-core' ), __( 'W87 Medi', 'w87-core' ), 'upload_files', self::SLUG, array( $this, 'render' ), 'dashicons-format-gallery', 11 );
		add_submenu_page( self::SLUG, __( 'W87 Lumi Media Gallery', 'w87-core' ), __( 'W87 Lumi', 'w87-core' ), 'upload_files', self::SLUG, array( $this, 'render' ) );
		add_submenu_page( self::SLUG, __( 'W87 Sona Audio Library', 'w87-core' ), __( 'W87 Sona', 'w87-core' ), 'upload_files', self::SONA_SLUG, array( $this, 'render' ) );
		add_submenu_page( self::SLUG, __( 'Media Library', 'w87-core' ), __( 'Media Library', 'w87-core' ), 'upload_files', 'upload.php' );
		if ( self::converter_active() ) {
			add_submenu_page( self::SLUG, __( 'Convert (WebP+M)', 'w87-core' ), __( 'Convert (WebP+M)', 'w87-core' ), 'upload_files', 'upload.php?page=w87-converter' );
		}
	}

	/**
	 * The converter keeps its page and URL (upload.php?page=w87-converter) but
	 * is listed once, under W87 Medi, instead of also under Media.
	 *
	 * @return void
	 */
	public function fold_converter() {
		if ( self::converter_active() ) {
			remove_submenu_page( 'upload.php', 'w87-converter' );
		}
	}

	/**
	 * Keep the converter page's title once its Media entry is folded away.
	 *
	 * @return void
	 */
	public function converter_title() {
		global $title;
		$title = __( 'Convert (WebP+M)', 'w87-core' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Highlight W87 Medi while the converter is open.
	 *
	 * @param string $parent_file Parent menu.
	 * @return string
	 */
	public function converter_parent( $parent_file ) {
		return self::on_converter() ? self::SLUG : $parent_file;
	}

	/**
	 * Highlight the Convert entry while the converter is open.
	 *
	 * @param string|null $submenu_file Submenu.
	 * @return string|null
	 */
	public function converter_submenu( $submenu_file ) {
		return self::on_converter() ? 'upload.php?page=w87-converter' : $submenu_file;
	}

	/**
	 * Is the converter page open?
	 *
	 * @return bool
	 */
	private static function on_converter() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 'upload.php' === $pagenow && isset( $_GET['page'] ) && 'w87-converter' === $_GET['page'] && self::converter_active();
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
	 * The two products. Pure.
	 *
	 * @return array<string,array>
	 */
	public static function products() {
		return array(
			'lumi' => array(
				'slug'    => self::SLUG,
				'name'    => __( 'W87 Lumi', 'w87-core' ),
				'tagline' => __( 'Photo & Video Gallery', 'w87-core' ),
				'icon'    => 'media',
				'accept'  => 'image/*,video/*',
				'upload'  => __( 'Upload Media', 'w87-core' ),
				'tabs'    => array(
					'gallery'  => array( __( 'Gallery', 'w87-core' ), 'media', 'visual' ),
					'videos'   => array( __( 'Videos', 'w87-core' ), 'video', 'video' ),
					'convert'  => array( __( 'Convert (WebP+M)', 'w87-core' ), 'convert', '' ),
					'favicon'  => array( __( 'Favicon', 'w87-core' ), 'brush', '' ),
					'settings' => array( __( 'Settings', 'w87-core' ), 'settings', '' ),
				),
			),
			'sona' => array(
				'slug'    => self::SONA_SLUG,
				'name'    => __( 'W87 Sona', 'w87-core' ),
				'tagline' => __( 'Audio & Podcast Studio', 'w87-core' ),
				'icon'    => 'music',
				'accept'  => 'audio/*',
				'upload'  => __( 'Upload Audio', 'w87-core' ),
				'tabs'    => array(
					'library'   => array( __( 'Library', 'w87-core' ), 'music', 'audio' ),
					'playlists' => array( __( 'Playlists', 'w87-core' ), 'list', '' ),
					'podcasts'  => array( __( 'Podcasts', 'w87-core' ), 'mic', '' ),
					'player'    => array( __( 'Player', 'w87-core' ), 'play', '' ),
					'metadata'  => array( __( 'Metadata (SEO)', 'w87-core' ), 'tag', '' ),
					'settings'  => array( __( 'Settings', 'w87-core' ), 'settings', '' ),
				),
			),
		);
	}

	/**
	 * Product for a page slug. Pure.
	 *
	 * @param mixed $page Page slug.
	 * @return string lumi or sona.
	 */
	public static function product( $page ) {
		return self::SONA_SLUG === $page ? 'sona' : 'lumi';
	}

	/**
	 * Current tab. Pure.
	 *
	 * @param mixed  $raw     Raw value.
	 * @param string $product lumi or sona.
	 * @return string
	 */
	public static function tab( $raw, $product = 'lumi' ) {
		$tabs = 'sona' === $product ? self::SONA_TABS : self::TABS;
		return is_string( $raw ) && in_array( $raw, $tabs, true ) ? $raw : $tabs[0];
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab     Tab.
	 * @param string $product lumi or sona.
	 * @return string
	 */
	public static function url( $tab = '', $product = 'lumi' ) {
		$args = array( 'page' => 'sona' === $product ? self::SONA_SLUG : self::SLUG );
		if ( '' !== $tab && self::tab( '', $product ) !== $tab ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * The product of this request, or '' when it is not a Medi screen.
	 *
	 * @return string
	 */
	private static function current_product() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return is_admin() && in_array( $page, array( self::SLUG, self::SONA_SLUG ), true ) ? self::product( $page ) : '';
	}

	/**
	 * Current tab of this request.
	 *
	 * @param string $product lumi or sona.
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
		$product = self::current_product();
		if ( '' === $product ) {
			return;
		}
		$def  = self::products()[ $product ];
		$tab  = self::current_tab( $product );
		$url  = W87_CORE_URL . 'assets/';
		$deps = array( 'wp-api-fetch' );
		if ( 'sona' === $product ) {
			wp_enqueue_media(); // The poster picker uses the standard media modal.
		}
		wp_enqueue_style( 'w87-core-medi', $url . 'css/medi.css', array( 'w87-core-components' ), W87_CORE_VERSION );
		wp_enqueue_script( 'w87-core-medi', $url . 'js/medi.js', $deps, W87_CORE_VERSION, true );
		wp_localize_script(
			'w87-core-medi',
			'w87Medi',
			array(
				'product'   => $product,
				'type'      => $def['tabs'][ $tab ][2] ? $def['tabs'][ $tab ][2] : 'all',
				'perPage'   => Library::PER_PAGE,
				'maxUpload' => wp_max_upload_size(),
				'i18n'      => array(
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
					'error'         => __( 'Something went wrong. Nothing was changed.', 'w87-core' ),
					'details'       => __( 'Details', 'w87-core' ),
					'seo'           => __( 'SEO', 'w87-core' ),
					'usage'         => __( 'Usage', 'w87-core' ),
					'title'         => __( 'Title', 'w87-core' ),
					'alt'           => __( 'Alt Text', 'w87-core' ),
					'caption'       => __( 'Caption', 'w87-core' ),
					'description'   => __( 'Description', 'w87-core' ),
					'edit'          => __( 'Edit', 'w87-core' ),
					'open'          => __( 'Open file', 'w87-core' ),
					'copyUrl'       => __( 'Copy URL', 'w87-core' ),
					'copied'        => __( 'Copied', 'w87-core' ),
					'notUsed'       => __( 'Not found in any post, page or featured image. Theme settings, widgets and other plugins are not searched.', 'w87-core' ),
					'usageNote'     => __( 'Searched: featured images and the content of posts, pages and other content types.', 'w87-core' ),
					/* translators: %s: file name */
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
					/* translators: %d: files per page */
					'view'          => __( 'View: %d per page', 'w87-core' ),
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
					'poster'        => __( 'Track Poster / Image', 'w87-core' ),
					'posterHint'    => __( 'Recommended: 1000 × 1000 px (JPG, PNG, WebP). Saved as the track\'s featured image.', 'w87-core' ),
					'chooseImage'   => __( 'Choose Image', 'w87-core' ),
					'uploadImage'   => __( 'Upload Image', 'w87-core' ),
					'removePoster'  => __( 'Remove poster', 'w87-core' ),
					'play'          => __( 'Play', 'w87-core' ),
					'pause'         => __( 'Pause', 'w87-core' ),
					'metadata'      => __( 'Metadata (SEO)', 'w87-core' ),
					'trackDetails'  => __( 'Track Details', 'w87-core' ),
					'allAudio'      => __( 'All Audio', 'w87-core' ),
					/* translators: %d: number of tracks */
					'tracks'        => __( '%d tracks', 'w87-core' ),
					'track'         => __( '1 track', 'w87-core' ),
					'duration'      => __( 'Duration', 'w87-core' ),
					'uploadedOn'    => __( 'Uploaded', 'w87-core' ),
				),
			)
		);
	}

	/**
	 * Render the screen.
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
		$browse  = (bool) $def['tabs'][ $tab ][2];

		echo '<div class="wrap w87-core-app w87-medi w87-medi--' . esc_attr( $product ) . '" data-tab="' . esc_attr( $tab ) . '">';
		echo '<header class="w87-medi__head"><div class="w87-medi__brand"><span class="w87-medi__logo">' . UI::icon( $def['icon'] ) . '</span><div><h1>' . esc_html( $def['name'] ) . '</h1><p>' . esc_html( $def['tagline'] ) . '</p></div></div></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<hr class="wp-header-end">';
		echo '<nav class="w87-medi__tabs" aria-label="' . esc_attr( $def['name'] ) . '">';
		foreach ( $def['tabs'] as $key => $t ) {
			printf(
				'<a class="w87-medi__tab%1$s" href="%2$s"%3$s>%4$s<span>%5$s</span></a>',
				$key === $tab ? ' is-active' : '',
				esc_url( self::url( $key, $product ) ),
				$key === $tab ? ' aria-current="page"' : '',
				UI::icon( $t[1] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
				esc_html( $t[0] )
			);
		}
		if ( $browse ) {
			echo '<label class="w87-btn w87-btn--primary w87-medi__upload">' . UI::icon( 'plus' ) . '<span>' . esc_html( $def['upload'] ) . '</span><input type="file" multiple accept="' . esc_attr( $def['accept'] ) . '" data-medi-upload class="screen-reader-text"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</nav>';

		if ( $browse ) {
			$this->render_browser( $product, $tab );
		} else {
			$this->render_panel( $product, $tab );
		}
		echo '</div>';
	}

	/**
	 * The browser: folders, files and details. Filled by medi.js.
	 *
	 * @param string $product lumi or sona.
	 * @param string $tab     Tab.
	 * @return void
	 */
	private function render_browser( $product, $tab ) {
		if ( 'sona' === $product ) {
			$title   = __( 'Audio Library', 'w87-core' );
			$intro   = __( 'Manage your music, podcasts and audio media.', 'w87-core' );
			$folders = __( 'Audio Folders', 'w87-core' );
			$details = __( 'Track Details', 'w87-core' );
		} else {
			$title   = 'videos' === $tab ? __( 'Videos', 'w87-core' ) : __( 'Media Gallery', 'w87-core' );
			$intro   = __( 'Manage, organize and present your photos and videos.', 'w87-core' );
			$folders = __( 'Media Folders', 'w87-core' );
			$details = __( 'Media Details', 'w87-core' );
		}
		?>
		<div class="w87-medi__titlebar">
			<div>
				<h2><?php echo esc_html( $title ); ?></h2>
				<p><?php echo esc_html( $intro ); ?></p>
			</div>
			<div class="w87-medi__tools">
				<div class="w87-medi__views" role="group" aria-label="<?php esc_attr_e( 'Panels', 'w87-core' ); ?>">
					<button type="button" class="is-active" data-medi-toggle="folders" aria-pressed="true" title="<?php echo esc_attr( $folders ); ?>"><?php echo UI::icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php echo esc_html( $folders ); ?></span></button>
					<button type="button" class="is-active" data-medi-toggle="details" aria-pressed="true" title="<?php echo esc_attr( $details ); ?>"><?php echo UI::icon( 'inspector' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php echo esc_html( $details ); ?></span></button>
				</div>
				<div class="w87-medi__views w87-medi__sizes" role="group" aria-label="<?php esc_attr_e( 'Thumbnail size', 'w87-core' ); ?>">
					<button type="button" data-medi-size="s" aria-pressed="false" title="<?php esc_attr_e( 'Small thumbnails', 'w87-core' ); ?>">S</button>
					<button type="button" class="is-active" data-medi-size="m" aria-pressed="true" title="<?php esc_attr_e( 'Medium thumbnails', 'w87-core' ); ?>">M</button>
					<button type="button" data-medi-size="l" aria-pressed="false" title="<?php esc_attr_e( 'Large thumbnails', 'w87-core' ); ?>">L</button>
				</div>
				<div class="w87-medi__views" role="group" aria-label="<?php esc_attr_e( 'Layout', 'w87-core' ); ?>">
					<button type="button" class="is-active" data-medi-view="grid" aria-pressed="true" title="<?php esc_attr_e( 'Grid', 'w87-core' ); ?>"><?php echo UI::icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Grid', 'w87-core' ); ?></span></button>
					<button type="button" data-medi-view="list" aria-pressed="false" title="<?php esc_attr_e( 'List', 'w87-core' ); ?>"><?php echo UI::icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'List', 'w87-core' ); ?></span></button>
				</div>
				<label class="w87-medi__search"><span class="screen-reader-text"><?php esc_html_e( 'Search', 'w87-core' ); ?></span><input type="search" data-medi-search placeholder="<?php esc_attr_e( 'Search…', 'w87-core' ); ?>"></label>
			</div>
		</div>
		<div class="w87-medi__body">
			<aside class="w87-medi__folders w87-card" aria-label="<?php echo esc_attr( $folders ); ?>">
				<h2 class="w87-card__title"><?php echo esc_html( $folders ); ?></h2>
				<div data-medi-tree><p class="w87-note"><?php esc_html_e( 'Loading…', 'w87-core' ); ?></p></div>
				<button type="button" class="w87-medi__newfolder" data-medi-newfolder><?php echo UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'New Folder', 'w87-core' ); ?></button>
			</aside>
			<section class="w87-medi__main w87-card" aria-label="<?php echo esc_attr( $title ); ?>">
				<nav class="w87-medi__crumbs" data-medi-crumbs aria-label="<?php esc_attr_e( 'Folder path', 'w87-core' ); ?>"></nav>
				<div class="w87-medi__bar" data-medi-bar></div>
				<div class="w87-medi__status" data-medi-status role="status" aria-live="polite"></div>
				<div class="w87-medi__grid" data-medi-grid></div>
				<div class="w87-medi__pager" data-medi-pager></div>
			</section>
			<aside class="w87-medi__details w87-card" data-medi-details aria-label="<?php echo esc_attr( $details ); ?>"></aside>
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
	 * @param string $product lumi or sona.
	 * @param string $tab     Tab.
	 * @return void
	 */
	private function render_panel( $product, $tab ) {
		echo '<section class="w87-card w87-medi__panel">';
		if ( 'convert' === $tab ) {
			echo '<h2 class="w87-card__title">' . esc_html__( 'Convert to WebP and MP4', 'w87-core' ) . '</h2>';
			echo '<p>' . esc_html__( 'The W87 WebP&M Converter turns images into WebP and videos into MP4, keeps the originals as backups and updates the links on your pages. It moves into Medi as its processing pipeline in a later release.', 'w87-core' ) . '</p>';
			if ( self::converter_active() ) {
				echo '<p><a class="w87-btn w87-btn--primary" href="' . esc_url( admin_url( 'upload.php?page=w87-converter' ) ) . '">' . esc_html__( 'Open the converter', 'w87-core' ) . '</a></p>';
			} else {
				echo '<p class="w87-note">' . esc_html__( 'The converter is not active on this site. It ships inside W87 Sona and as the standalone W87 WebP&M Converter plugin.', 'w87-core' ) . '</p>';
			}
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
			echo '<h2 class="w87-card__title">' . esc_html__( 'Settings', 'w87-core' ) . '</h2>';
			echo '<ul class="w87-medi__facts">';
			echo '<li>' . esc_html__( 'Folders are labels only, shared by Lumi and Sona. Creating, renaming, moving or deleting a folder never moves a file or changes a link.', 'w87-core' ) . '</li>';
			echo '<li>' . esc_html(
				sprintf(
					/* translators: %s: size */
					__( 'Upload limit on this server: %s.', 'w87-core' ),
					size_format( wp_max_upload_size() )
				)
			) . '</li>';
			echo '<li>' . esc_html__( 'Light, Dark or Auto appearance and the brand colours come from W87 Core > Site Profile, and move to W87 Noto when it ships.', 'w87-core' ) . '</li>';
			echo '<li>' . esc_html__( 'Grid or list, and items per page, are remembered in this browser.', 'w87-core' ) . '</li>';
			echo '</ul>';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<p class="w87-medi__dbtns">';
				echo self::plugin_settings_link( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
				echo '<a class="w87-btn w87-btn--ghost" href="' . esc_url( admin_url( 'options-media.php' ) ) . '">' . esc_html__( 'WordPress media settings (image sizes, upload folders)', 'w87-core' ) . '</a></p>';
			}
		} else {
			$coming = array(
				'playlists' => array( __( 'Playlists', 'w87-core' ), __( 'Group tracks into ordered playlists you can place on any page with one block or shortcode. Until then, WordPress\'s own Audio Playlist block works with the tracks in this library.', 'w87-core' ) ),
				'podcasts'  => array( __( 'Podcasts', 'w87-core' ), __( 'Shows, episodes and a podcast feed for Apple Podcasts and Spotify, built on the tracks in this library.', 'w87-core' ) ),
				'player'    => array( __( 'Player', 'w87-core' ), __( 'A W87 audio player for your pages that shows the track poster, title and artist, styled from your Site Profile brand.', 'w87-core' ) ),
				'metadata'  => array( __( 'Metadata (SEO)', 'w87-core' ), __( 'A site-wide view of tracks missing an artist, album, description or poster. Today each track\'s checks are in the Metadata (SEO) tab of its details panel in the Library.', 'w87-core' ) ),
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
}
