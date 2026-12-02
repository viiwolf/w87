<?php
/**
 * W87 Medi: the Lumi media gallery screen.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\Redirects;
use W87\Core\UI;
use W87\Core\Medi\Library;

defined( 'ABSPATH' ) || exit;

/**
 * W87 Core > Media Gallery. A folder browser over the normal Media Library:
 * files, URLs and the library itself are untouched; folders are labels.
 */
final class MediaGallery {

	const SLUG = 'w87-core-medi';
	const TABS = array( 'gallery', 'videos', 'convert', 'favicon', 'settings' );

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
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Menu entry.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Lumi Media Gallery', 'w87-core' ), __( 'Media Gallery', 'w87-core' ), 'upload_files', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Current tab. Pure.
	 *
	 * @param mixed $raw Raw value.
	 * @return string
	 */
	public static function tab( $raw ) {
		return is_string( $raw ) && in_array( $raw, self::TABS, true ) ? $raw : 'gallery';
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function url( $tab = 'gallery' ) {
		$args = array( 'page' => self::SLUG );
		if ( 'gallery' !== $tab ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Is this the gallery screen?
	 *
	 * @return bool
	 */
	private static function is_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return is_admin() && isset( $_GET['page'] ) && self::SLUG === $_GET['page'];
	}

	/**
	 * Scripts and styles.
	 *
	 * @return void
	 */
	public function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		$url = W87_CORE_URL . 'assets/';
		wp_enqueue_style( 'w87-core-medi', $url . 'css/medi.css', array( 'w87-core-components' ), W87_CORE_VERSION );
		wp_enqueue_script( 'w87-core-medi', $url . 'js/medi.js', array( 'wp-api-fetch' ), W87_CORE_VERSION, true );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = self::tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' );
		wp_localize_script(
			'w87-core-medi',
			'w87Medi',
			array(
				'type'      => 'videos' === $tab ? 'video' : 'all',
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
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab  = self::tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' );
		$tabs = array(
			'gallery'  => array( __( 'Gallery', 'w87-core' ), 'media' ),
			'videos'   => array( __( 'Videos', 'w87-core' ), 'layers' ),
			'convert'  => array( __( 'Convert (WebP+M)', 'w87-core' ), 'chart' ),
			'favicon'  => array( __( 'Favicon', 'w87-core' ), 'brush' ),
			'settings' => array( __( 'Settings', 'w87-core' ), 'settings' ),
		);
		echo '<div class="wrap w87-core-app w87-medi" data-tab="' . esc_attr( $tab ) . '">';
		echo '<header class="w87-medi__head"><div class="w87-medi__brand"><span class="w87-medi__logo">' . UI::icon( 'media' ) . '</span><div><h1>' . esc_html__( 'W87 Lumi', 'w87-core' ) . '</h1><p>' . esc_html__( 'Media Gallery', 'w87-core' ) . '</p></div></div></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '<hr class="wp-header-end">';
		echo '<nav class="w87-medi__tabs" aria-label="' . esc_attr__( 'Media Gallery sections', 'w87-core' ) . '">';
		foreach ( $tabs as $key => $def ) {
			printf(
				'<a class="w87-medi__tab%1$s" href="%2$s"%3$s>%4$s<span>%5$s</span></a>',
				$key === $tab ? ' is-active' : '',
				esc_url( self::url( $key ) ),
				$key === $tab ? ' aria-current="page"' : '',
				UI::icon( $def[1] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
				esc_html( $def[0] )
			);
		}
		if ( in_array( $tab, array( 'gallery', 'videos' ), true ) ) {
			echo '<label class="w87-btn w87-btn--primary w87-medi__upload">' . UI::icon( 'plus' ) . '<span>' . esc_html__( 'Upload Media', 'w87-core' ) . '</span><input type="file" multiple data-medi-upload class="screen-reader-text"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</nav>';

		if ( in_array( $tab, array( 'gallery', 'videos' ), true ) ) {
			$this->render_browser( $tab );
		} else {
			$this->render_panel( $tab );
		}
		echo '</div>';
	}

	/**
	 * The browser: folders, grid and details. Filled by medi.js.
	 *
	 * @param string $tab Tab.
	 * @return void
	 */
	private function render_browser( $tab ) {
		?>
		<div class="w87-medi__titlebar">
			<div>
				<h2><?php echo 'videos' === $tab ? esc_html__( 'Videos', 'w87-core' ) : esc_html__( 'Media Gallery', 'w87-core' ); ?></h2>
				<p><?php esc_html_e( 'Manage, organize and present your photos and videos.', 'w87-core' ); ?></p>
			</div>
			<div class="w87-medi__tools">
				<div class="w87-medi__views" role="group" aria-label="<?php esc_attr_e( 'Layout', 'w87-core' ); ?>">
					<button type="button" class="is-active" data-medi-view="grid" aria-pressed="true" title="<?php esc_attr_e( 'Grid', 'w87-core' ); ?>"><?php echo UI::icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Grid', 'w87-core' ); ?></span></button>
					<button type="button" data-medi-view="list" aria-pressed="false" title="<?php esc_attr_e( 'List', 'w87-core' ); ?>"><?php echo UI::icon( 'page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'List', 'w87-core' ); ?></span></button>
				</div>
				<label class="w87-medi__search"><span class="screen-reader-text"><?php esc_html_e( 'Search media', 'w87-core' ); ?></span><input type="search" data-medi-search placeholder="<?php esc_attr_e( 'Search media…', 'w87-core' ); ?>"></label>
			</div>
		</div>
		<div class="w87-medi__body">
			<aside class="w87-medi__folders w87-card" aria-label="<?php esc_attr_e( 'Media Folders', 'w87-core' ); ?>">
				<h2 class="w87-card__title"><?php esc_html_e( 'Media Folders', 'w87-core' ); ?></h2>
				<div data-medi-tree><p class="w87-note"><?php esc_html_e( 'Loading…', 'w87-core' ); ?></p></div>
				<button type="button" class="w87-medi__newfolder" data-medi-newfolder><?php echo UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'New Folder', 'w87-core' ); ?></button>
			</aside>
			<section class="w87-medi__main w87-card" aria-label="<?php esc_attr_e( 'Files', 'w87-core' ); ?>">
				<nav class="w87-medi__crumbs" data-medi-crumbs aria-label="<?php esc_attr_e( 'Folder path', 'w87-core' ); ?>"></nav>
				<div class="w87-medi__bar" data-medi-bar></div>
				<div class="w87-medi__status" data-medi-status role="status" aria-live="polite"></div>
				<div class="w87-medi__grid" data-medi-grid></div>
				<div class="w87-medi__pager" data-medi-pager></div>
			</section>
			<aside class="w87-medi__details w87-card" data-medi-details aria-label="<?php esc_attr_e( 'Media Details', 'w87-core' ); ?>"></aside>
		</div>
		<?php
	}

	/**
	 * The Convert, Favicon and Settings tabs: honest pointers to the tools that
	 * do the work today.
	 *
	 * @param string $tab Tab.
	 * @return void
	 */
	private function render_panel( $tab ) {
		echo '<section class="w87-card w87-medi__panel">';
		if ( 'convert' === $tab ) {
			$active = defined( 'W87C_VERSION' ) || class_exists( 'W87_Converter' );
			echo '<h2 class="w87-card__title">' . esc_html__( 'Convert to WebP and MP4', 'w87-core' ) . '</h2>';
			echo '<p>' . esc_html__( 'The W87 WebP&M Converter turns images into WebP and videos into MP4, keeps the originals as backups and updates the links on your pages. It moves into Medi as its processing pipeline in a later release.', 'w87-core' ) . '</p>';
			if ( $active ) {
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
		} else {
			echo '<h2 class="w87-card__title">' . esc_html__( 'Settings', 'w87-core' ) . '</h2>';
			echo '<ul class="w87-medi__facts">';
			echo '<li>' . esc_html__( 'Folders are labels only. Creating, renaming, moving or deleting a folder never moves a file or changes a link.', 'w87-core' ) . '</li>';
			echo '<li>' . esc_html(
				sprintf(
					/* translators: %s: size */
					__( 'Upload limit on this server: %s.', 'w87-core' ),
					size_format( wp_max_upload_size() )
				)
			) . '</li>';
			echo '<li>' . esc_html__( 'Grid or list, and items per page, are remembered in this browser.', 'w87-core' ) . '</li>';
			echo '</ul>';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<p><a class="w87-btn w87-btn--ghost" href="' . esc_url( admin_url( 'options-media.php' ) ) . '">' . esc_html__( 'WordPress media settings (image sizes, upload folders)', 'w87-core' ) . '</a></p>';
			}
		}
		echo '</section>';
	}
}
