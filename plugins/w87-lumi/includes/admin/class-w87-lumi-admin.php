<?php
/**
 * Admin: menu, tabbed settings screen, page search, migration notice, preview.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Admin {

	const SLUG = 'w87-lumi';
	const CAP  = 'manage_options';

	/** @var W87_Lumi */
	private static $plugin;

	/** @var string */
	private static $hook = '';

	public static function init( W87_Lumi $plugin ) {
		self::$plugin = $plugin;
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 12 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_w87_lumi_pages', array( __CLASS__, 'ajax_pages' ) );
		add_action( 'admin_post_w87_lumi_deactivate_old', array( __CLASS__, 'deactivate_old' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( W87_LUMI_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ), 10, 2 );
		add_filter( 'admin_title', array( __CLASS__, 'admin_title' ), 10, 2 );
	}

	/* ------------------------------------------------------------------
	 * Registration
	 * ---------------------------------------------------------------- */

	public static function register() {
		register_setting(
			'w87_lumi',
			W87_Lumi_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'W87_Lumi_Settings', 'sanitize' ),
				'default'           => W87_Lumi_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * When W87 Core 0.7+ is active its W87 Medi menu holds Lumi and Sona, so
	 * this plugin's settings sit there instead of in a second top-level menu.
	 * Without Core the plugin keeps its own menu. Filter to opt out.
	 */
	public static function in_medi() {
		return class_exists( 'W87\\Core\\Admin\\MediaGallery' ) && (bool) apply_filters( 'w87_lumi_in_medi', true );
	}

	public static function menu() {
		if ( self::in_medi() ) {
			self::$hook = add_submenu_page( 'w87-core-medi', __( 'W87 Lumi Settings', 'w87-lumi' ), __( 'Lumi Settings', 'w87-lumi' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
			return;
		}
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M3 4h14a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zm1 2v8h12V6H4zm4 1.5 5 2.5-5 2.5v-5z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		self::$hook = add_menu_page(
			__( 'W87 Lumi', 'w87-lumi' ),
			__( 'W87 Lumi', 'w87-lumi' ),
			self::CAP,
			self::SLUG,
			array( __CLASS__, 'render' ),
			$icon,
			81
		);
		foreach ( W87_Lumi_Settings::tabs() as $tab => $label ) {
			add_submenu_page(
				self::SLUG,
				$label,
				$label,
				self::CAP,
				'general' === $tab ? self::SLUG : self::SLUG . '&tab=' . $tab,
				'general' === $tab ? array( __CLASS__, 'render' ) : '__return_null'
			);
		}
	}

	/**
	 * Highlight the right submenu item for ?tab=.
	 */
	public static function submenu_file( $submenu_file, $parent_file ) {
		if ( ( self::SLUG === $parent_file || 'w87-core-medi' === $parent_file ) && isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tab = self::current_tab();
			return ( 'general' === $tab || self::in_medi() ) ? self::SLUG : self::SLUG . '&tab=' . $tab;
		}
		return $submenu_file;
	}

	/**
	 * Browser tab title shows the open settings tab, not always "General".
	 */
	public static function admin_title( $admin_title, $title ) {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $admin_title;
		}
		$label = W87_Lumi_Settings::tabs()[ self::current_tab() ];
		return str_replace( $title, $label . ' ‹ W87 Lumi', $admin_title );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'w87-lumi' ) . '</a>' );
		return $links;
	}

	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( W87_Lumi_Settings::tabs()[ $tab ] ) ? $tab : 'general';
	}

	/* ------------------------------------------------------------------
	 * Assets
	 * ---------------------------------------------------------------- */

	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
		wp_enqueue_style( 'w87-lumi-admin', W87_LUMI_URL . 'assets/admin/admin' . $min . '.css', array(), W87_LUMI_VERSION );
		wp_enqueue_script( 'w87-lumi-admin', W87_LUMI_URL . 'assets/admin/admin' . $min . '.js', array(), W87_LUMI_VERSION, true );
		wp_localize_script(
			'w87-lumi-admin',
			'w87LumiAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'w87_lumi_pages' ),
				'preview' => self::preview_items(),
				'i18n'    => array(
					'noResults' => __( 'No pages found.', 'w87-lumi' ),
					'remove'    => __( 'Remove', 'w87-lumi' ),
					'searching' => __( 'Searching…', 'w87-lumi' ),
					'inOther'   => __( 'Moved from the other list', 'w87-lumi' ),
					'confirm'   => __( 'Reset every setting on this tab to its default?', 'w87-lumi' ),
				),
			)
		);
		// The real viewer powers the live preview, using the saved settings.
		W87_Lumi_Frontend::enqueue_assets( '', array( 'history' => false ) );
	}

	/**
	 * Up to six recent media items for the live preview.
	 */
	private static function preview_items() {
		$items = array();
		$posts = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => array( 'image', 'video' ),
				'posts_per_page' => 6,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $p ) {
			$mime = get_post_mime_type( $p );
			if ( 0 === strpos( $mime, 'image/' ) ) {
				$items[] = array(
					'src'   => wp_get_attachment_url( $p->ID ),
					'thumb' => wp_get_attachment_image_url( $p->ID, 'medium' ),
					'type'  => 'image',
					'title' => get_the_title( $p ),
				);
			} elseif ( 0 === strpos( $mime, 'video/' ) ) {
				$poster  = get_post_thumbnail_id( $p->ID );
				$items[] = array(
					'src'   => wp_get_attachment_url( $p->ID ),
					'thumb' => $poster ? wp_get_attachment_image_url( $poster, 'medium' ) : '',
					'type'  => 'video',
					'title' => get_the_title( $p ),
				);
			}
		}
		if ( ! $items ) {
			$items[] = array(
				'src'   => W87_Lumi::logo_url( 480 ),
				'thumb' => W87_Lumi::logo_url( 240 ),
				'type'  => 'image',
				'title' => 'W87 Lumi',
			);
		}
		return $items;
	}

	/* ------------------------------------------------------------------
	 * AJAX page search
	 * ---------------------------------------------------------------- */

	public static function ajax_pages() {
		check_ajax_referer( 'w87_lumi_pages', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$args = array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'private', 'draft', 'future', 'pending' ),
			'posts_per_page' => 20,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);
		if ( '' !== $q ) {
			if ( ctype_digit( $q ) ) {
				$args['post__in'] = array( (int) $q );
			} else {
				$args['s'] = $q;
			}
		}
		$out = array();
		foreach ( get_posts( $args ) as $p ) {
			$out[] = array(
				'id'     => $p->ID,
				'title'  => self::page_label( $p ),
				'status' => $p->post_status,
			);
		}
		wp_send_json_success( $out );
	}

	private static function page_label( $p ) {
		$title = get_the_title( $p );
		$title = '' === $title ? sprintf( '#%d', $p->ID ) : $title;
		if ( $p->post_parent ) {
			$parent = get_the_title( $p->post_parent );
			$title  = $parent ? $parent . ' › ' . $title : $title;
		}
		if ( 'publish' !== $p->post_status ) {
			$title .= ' (' . $p->post_status . ')';
		}
		return wp_strip_all_tags( $title );
	}

	/* ------------------------------------------------------------------
	 * Migration notice + deactivate old plugin
	 * ---------------------------------------------------------------- */

	public static function notices() {
		if ( ! current_user_can( 'activate_plugins' ) || ! W87_Lumi_Migration::old_plugin_active() ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=w87_lumi_deactivate_old' ), 'w87_lumi_deactivate_old' );
		echo '<div class="notice notice-info"><p><strong>W87 Lumi</strong> ';
		esc_html_e( 'has replaced the earlier lightbox plugin. The old plugin is paused while Lumi is active, and its settings were imported. You can now deactivate it.', 'w87-lumi' );
		echo '</p><p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Deactivate the earlier lightbox plugin', 'w87-lumi' ) . '</a></p></div>';
	}

	public static function deactivate_old() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'w87-lumi' ), 403 );
		}
		check_admin_referer( 'w87_lumi_deactivate_old' );
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		deactivate_plugins( W87_Lumi_Migration::OLD_PLUGIN );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&old=deactivated' ) );
		exit;
	}

	/* ------------------------------------------------------------------
	 * Rendering helpers
	 * ---------------------------------------------------------------- */

	private static function name( $key ) {
		return W87_Lumi_Settings::OPTION . '[' . $key . ']';
	}

	private static function toggle( $key, $label, $desc = '', $disabled = false ) {
		$id = 'lumi-' . $key;
		?>
		<div class="lumi-row">
			<div class="lumi-row-text">
				<label for="<?php echo esc_attr( $id ); ?>" class="lumi-row-label"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?>
					<p class="lumi-row-desc"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<span class="lumi-switch">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="1" <?php checked( (bool) W87_Lumi_Settings::get( $key ) ); ?> <?php disabled( $disabled ); ?>>
				<span class="lumi-switch-track" aria-hidden="true"></span>
			</span>
		</div>
		<?php
	}

	private static function card_open( $title, $desc = '', $icon = '' ) {
		echo '<section class="lumi-card"><header class="lumi-card-head">';
		if ( $icon ) {
			echo '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
		}
		echo '<div><h2>' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p>' . esc_html( $desc ) . '</p>';
		}
		echo '</div></header><div class="lumi-card-body">';
	}

	private static function card_close() {
		echo '</div></section>';
	}

	private static function page_picker( $key, $mode_label ) {
		$ids = (array) W87_Lumi_Settings::get( $key );
		?>
		<div class="lumi-picker" data-key="<?php echo esc_attr( $key ); ?>" data-name="<?php echo esc_attr( self::name( $key ) ); ?>[]">
			<p class="lumi-picker-title"><?php echo wp_kses_post( sprintf( /* translators: %s: mode name */ __( 'Apply %s to', 'w87-lumi' ), '<span class="lumi-pill lumi-pill-' . esc_attr( strtolower( $mode_label ) ) . '">' . esc_html( $mode_label ) . ' Mode</span>' ) ); ?></p>
			<input type="hidden" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="">
			<ul class="lumi-chips" aria-live="polite">
				<?php
				foreach ( $ids as $id ) {
					$p = get_post( $id );
					if ( ! $p ) {
						continue;
					}
					?>
					<li class="lumi-chip" data-id="<?php echo (int) $id; ?>">
						<span class="dashicons dashicons-media-default" aria-hidden="true"></span>
						<span class="lumi-chip-label"><?php echo esc_html( self::page_label( $p ) ); ?></span>
						<input type="hidden" name="<?php echo esc_attr( self::name( $key ) ); ?>[]" value="<?php echo (int) $id; ?>">
						<button type="button" class="lumi-chip-remove" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'Remove %s', 'w87-lumi' ), self::page_label( $p ) ) ); ?>">&times;</button>
					</li>
					<?php
				}
				?>
			</ul>
			<div class="lumi-search">
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<input type="search" class="lumi-search-input" placeholder="<?php esc_attr_e( 'Search for a page…', 'w87-lumi' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: mode name */ __( 'Search pages to add to %s Mode', 'w87-lumi' ), $mode_label ) ); ?>" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">
				<ul class="lumi-results" role="listbox" hidden></ul>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Screen
	 * ---------------------------------------------------------------- */

	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tab  = self::current_tab();
		$tabs = W87_Lumi_Settings::tabs();
		?>
		<div class="wrap w87-lumi-admin">
			<header class="lumi-hero">
				<img class="lumi-hero-logo" src="<?php echo esc_url( W87_Lumi::logo_url( 480 ) ); ?>" width="180" height="63" alt="W87">
				<div class="lumi-hero-text">
					<h1><span class="screen-reader-text">W87 </span>Lumi</h1>
					<p><?php esc_html_e( 'Visual media engine for WordPress: images, video and mixed galleries in one viewer.', 'w87-lumi' ); ?></p>
				</div>
				<span class="lumi-version">v<?php echo esc_html( W87_LUMI_VERSION ); ?></span>
			</header>

			<nav class="lumi-tabs" aria-label="<?php esc_attr_e( 'W87 Lumi settings sections', 'w87-lumi' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . ( 'general' === $key ? '' : '&tab=' . $key ) ) ); ?>" class="lumi-tab<?php echo $key === $tab ? ' is-active' : ''; ?>" <?php echo $key === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<hr class="wp-header-end"><?php // WordPress moves admin notices below this marker instead of into the header. ?>
			<?php settings_errors(); ?>
			<?php if ( isset( $_GET['old'] ) && 'deactivated' === $_GET['old'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The earlier lightbox plugin was deactivated. W87 Lumi is now handling all media.', 'w87-lumi' ); ?></p></div>
			<?php endif; ?>


			<form method="post" action="options.php" class="lumi-form">
				<?php settings_fields( 'w87_lumi' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::name( '_tab' ) ); ?>" value="<?php echo esc_attr( $tab ); ?>">
				<div class="lumi-grid-admin">
					<?php call_user_func( array( __CLASS__, 'tab_' . $tab ) ); ?>
				</div>
				<footer class="lumi-actions">
					<button type="submit" class="button button-primary lumi-save"><?php esc_html_e( 'Save Changes', 'w87-lumi' ); ?></button>
					<button type="submit" class="button lumi-reset" name="<?php echo esc_attr( self::name( '_reset' ) ); ?>" value="1"><?php esc_html_e( 'Reset this tab', 'w87-lumi' ); ?></button>
					<span class="lumi-foot">W87 Lumi v<?php echo esc_html( W87_LUMI_VERSION ); ?> · Wolf 1987</span>
				</footer>
			</form>
		</div>
		<?php
	}

	private static function tab_general() {
		self::card_open( __( 'Core Settings', 'w87-lumi' ), __( 'Main behaviour for images, galleries and video.', 'w87-lumi' ), 'admin-generic' );
		self::toggle( 'enabled', __( 'Enable W87 Lumi', 'w87-lumi' ), __( 'Turn the viewer on for this site.', 'w87-lumi' ) );
		self::toggle( 'video', __( 'Video support', 'w87-lumi' ), __( 'Play YouTube, Vimeo and self-hosted MP4 / WebM in the viewer.', 'w87-lumi' ) );
		self::toggle( 'gestures', __( 'Touch gestures', 'w87-lumi' ), __( 'Swipe to change, swipe down to close, pinch to zoom.', 'w87-lumi' ) );
		self::toggle( 'zoom', __( 'Image zoom', 'w87-lumi' ), __( 'Click, double-tap, pinch or wheel to zoom; drag to pan.', 'w87-lumi' ) );
		self::toggle( 'captions', __( 'Captions', 'w87-lumi' ), __( 'Show titles and captions.', 'w87-lumi' ) );
		self::card_close();

		self::card_open( __( 'Gallery & Video Behaviour', 'w87-lumi' ), __( 'Defaults for galleries and playback.', 'w87-lumi' ), 'format-gallery' );
		self::toggle( 'loop', __( 'Loop galleries', 'w87-lumi' ), __( 'Go from the last item back to the first.', 'w87-lumi' ) );
		self::toggle( 'video_autoplay', __( 'Start videos when shown', 'w87-lumi' ), __( 'Browsers may still require a tap; videos always stop when you close or change slides.', 'w87-lumi' ) );
		self::toggle( 'history', __( 'Back button closes the viewer', 'w87-lumi' ), __( 'On phones, Back closes the viewer instead of leaving the page.', 'w87-lumi' ) );
		self::toggle( 'close_backdrop', __( 'Close on backdrop click', 'w87-lumi' ) );
		?>
		<div class="lumi-row">
			<div class="lumi-row-text">
				<label for="lumi-slideshow_speed" class="lumi-row-label"><?php esc_html_e( 'Slideshow speed', 'w87-lumi' ); ?></label>
				<p class="lumi-row-desc"><?php esc_html_e( 'Seconds per image. Video slides wait for the video.', 'w87-lumi' ); ?></p>
			</div>
			<span class="lumi-number"><input type="number" id="lumi-slideshow_speed" min="2" max="30" name="<?php echo esc_attr( self::name( 'slideshow_speed' ) ); ?>" value="<?php echo esc_attr( W87_Lumi_Settings::get( 'slideshow_speed' ) ); ?>"> s</span>
		</div>
		<?php
		self::card_close();

		self::card_open( __( 'Live Preview', 'w87-lumi' ), __( 'Opens the real viewer with your latest media and saved settings.', 'w87-lumi' ), 'visibility' );
		?>
		<div class="lumi-preview-buttons">
			<button type="button" class="lumi-preview-btn" data-mode="studio"><span class="dashicons dashicons-format-gallery" aria-hidden="true"></span><?php esc_html_e( 'Preview Studio Mode', 'w87-lumi' ); ?></button>
			<button type="button" class="lumi-preview-btn" data-mode="minimal"><span class="dashicons dashicons-editor-expand" aria-hidden="true"></span><?php esc_html_e( 'Preview Minimal Mode', 'w87-lumi' ); ?></button>
		</div>
		<p class="lumi-hint"><?php esc_html_e( 'Save first to preview changes.', 'w87-lumi' ); ?></p>
		<?php
		self::card_close();
	}

	private static function tab_modes() {
		$s = W87_Lumi_Settings::all();
		self::card_open( __( 'Global Default Mode', 'w87-lumi' ), __( 'Used everywhere unless a page rule, device rule or gallery says otherwise.', 'w87-lumi' ), 'desktop' );
		?>
		<div class="lumi-choices" role="radiogroup" aria-label="<?php esc_attr_e( 'Default mode', 'w87-lumi' ); ?>">
			<label class="lumi-choice">
				<input type="radio" name="<?php echo esc_attr( self::name( 'default_mode' ) ); ?>" value="studio" <?php checked( $s['default_mode'], 'studio' ); ?>>
				<span class="lumi-choice-card"><strong><?php esc_html_e( 'Studio Mode', 'w87-lumi' ); ?></strong><em><?php esc_html_e( 'Full experience: thumbnails, video, zoom, slideshow, fullscreen.', 'w87-lumi' ); ?></em></span>
			</label>
			<label class="lumi-choice">
				<input type="radio" name="<?php echo esc_attr( self::name( 'default_mode' ) ); ?>" value="minimal" <?php checked( $s['default_mode'], 'minimal' ); ?>>
				<span class="lumi-choice-card"><strong><?php esc_html_e( 'Minimal Mode', 'w87-lumi' ); ?></strong><em><?php esc_html_e( 'Clean, distraction-free: close, arrows, caption and counter only.', 'w87-lumi' ); ?></em></span>
			</label>
		</div>
		<?php
		self::card_close();

		self::card_open( __( 'Appearance', 'w87-lumi' ), __( 'Theme, backdrop and branding.', 'w87-lumi' ), 'admin-appearance' );
		?>
		<div class="lumi-choices lumi-themes" role="radiogroup" aria-label="<?php esc_attr_e( 'Theme', 'w87-lumi' ); ?>">
			<?php
			$themes = array(
				'signature' => array( __( 'Signature', 'w87-lumi' ), __( 'W87 magenta-to-cyan glow.', 'w87-lumi' ) ),
				'dark'      => array( __( 'Dark', 'w87-lumi' ), __( 'Neutral, uses your accent colour.', 'w87-lumi' ) ),
				'light'     => array( __( 'Light', 'w87-lumi' ), __( 'Bright, uses your accent colour.', 'w87-lumi' ) ),
			);
			foreach ( $themes as $key => $t ) :
				?>
				<label class="lumi-choice">
					<input type="radio" name="<?php echo esc_attr( self::name( 'theme' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['theme'], $key ); ?>>
					<span class="lumi-choice-card"><span class="lumi-swatch lumi-swatch-<?php echo esc_attr( $key ); ?>" aria-hidden="true"></span><strong><?php echo esc_html( $t[0] ); ?></strong><em><?php echo esc_html( $t[1] ); ?></em></span>
				</label>
			<?php endforeach; ?>
		</div>
		<div class="lumi-row">
			<div class="lumi-row-text">
				<label for="lumi-accent_color" class="lumi-row-label"><?php esc_html_e( 'Accent colour', 'w87-lumi' ); ?></label>
				<p class="lumi-row-desc"><?php esc_html_e( 'Dark and Light themes: counter, active thumbnail, focus ring.', 'w87-lumi' ); ?></p>
			</div>
			<input type="color" id="lumi-accent_color" name="<?php echo esc_attr( self::name( 'accent_color' ) ); ?>" value="<?php echo esc_attr( $s['accent_color'] ); ?>">
		</div>
		<div class="lumi-row">
			<div class="lumi-row-text">
				<label for="lumi-backdrop_opacity" class="lumi-row-label"><?php esc_html_e( 'Backdrop opacity', 'w87-lumi' ); ?></label>
			</div>
			<span class="lumi-range"><input type="range" id="lumi-backdrop_opacity" min="40" max="100" name="<?php echo esc_attr( self::name( 'backdrop_opacity' ) ); ?>" value="<?php echo esc_attr( $s['backdrop_opacity'] ); ?>"><output for="lumi-backdrop_opacity"><?php echo esc_html( $s['backdrop_opacity'] ); ?>%</output></span>
		</div>
		<div class="lumi-row">
			<div class="lumi-row-text">
				<label for="lumi-radius" class="lumi-row-label"><?php esc_html_e( 'Corner radius', 'w87-lumi' ); ?></label>
			</div>
			<span class="lumi-number"><input type="number" id="lumi-radius" min="0" max="32" name="<?php echo esc_attr( self::name( 'radius' ) ); ?>" value="<?php echo esc_attr( $s['radius'] ); ?>"> px</span>
		</div>
		<?php
		self::toggle( 'backdrop_blur', __( 'Blur the page behind', 'w87-lumi' ) );
		self::toggle( 'branding', __( 'W87 branding', 'w87-lumi' ), __( 'Show the W87 Lumi logo in the Studio Mode header. Never shown in Minimal Mode.', 'w87-lumi' ) );
		self::card_close();

		self::card_open( __( 'Studio Mode Controls', 'w87-lumi' ), '', 'screenoptions' );
		self::toggle( 'studio_thumbnails', __( 'Thumbnail strip', 'w87-lumi' ) );
		self::toggle( 'studio_zoom_btns', __( 'Zoom buttons', 'w87-lumi' ) );
		self::toggle( 'studio_fullscreen', __( 'Fullscreen button', 'w87-lumi' ) );
		self::toggle( 'studio_slideshow', __( 'Slideshow button', 'w87-lumi' ) );
		self::toggle( 'studio_counter', __( 'Counter', 'w87-lumi' ) );
		self::card_close();

		self::card_open( __( 'Minimal Mode', 'w87-lumi' ), __( 'Close and navigation always stay; video keeps its playback controls.', 'w87-lumi' ), 'editor-expand' );
		self::toggle( 'minimal_counter', __( 'Counter', 'w87-lumi' ) );
		self::toggle( 'minimal_caption', __( 'Caption', 'w87-lumi' ) );
		self::card_close();
	}

	private static function tab_rules() {
		self::card_open( __( 'Automatic Mode by Page', 'w87-lumi' ), __( 'Apply Minimal Mode or Studio Mode to specific pages. All other pages use the global default.', 'w87-lumi' ), 'admin-page' );
		self::toggle( 'page_rules', __( 'Enable page-based mode control', 'w87-lumi' ), __( 'Use different modes on the pages selected below.', 'w87-lumi' ) );
		echo '<div class="lumi-pickers">';
		self::page_picker( 'minimal_pages', 'Minimal' );
		self::page_picker( 'studio_pages', 'Studio' );
		echo '</div>';
		self::card_close();

		self::card_open( __( 'Additional Options', 'w87-lumi' ), '', 'admin-settings' );
		self::toggle( 'device_minimal', __( 'Use Minimal Mode on phones and tablets', 'w87-lumi' ), __( 'Applies where no page rule or gallery setting decides. Checked in the browser, so it works with page caching.', 'w87-lumi' ) );
		self::toggle( 'gallery_overrides', __( 'Allow gallery-level overrides', 'w87-lumi' ), __( 'A gallery or link with data-lumi-mode="minimal" (or "studio") always wins.', 'w87-lumi' ) );
		self::card_close();

		echo '<aside class="lumi-info"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><p><strong>' . esc_html__( 'How it works:', 'w87-lumi' ) . '</strong> ';
		esc_html_e( 'Lumi picks the mode in this order: gallery setting, then this page’s rule, then the phone & tablet option, then the global default from Display Modes. A page can only be in one list; adding it to one removes it from the other.', 'w87-lumi' );
		echo '</p></aside>';
	}

	private static function tab_integrations() {
		$adapters = self::$plugin->adapters();

		self::card_open( __( 'WordPress', 'w87-lumi' ), __( 'Core content. Ordinary links are never intercepted.', 'w87-lumi' ), 'wordpress' );
		self::toggle( 'core_galleries', __( 'WordPress galleries', 'w87-lumi' ), __( 'Image links inside Gallery blocks and [gallery] open as one gallery.', 'w87-lumi' ) );
		self::toggle( 'auto_images', __( 'Linked images', 'w87-lumi' ), __( 'An image that links to an image file (Link to: Media File) opens in Lumi.', 'w87-lumi' ) );
		self::card_close();

		foreach ( array( 'avada' => 'avada_replace', 'woocommerce' => 'woo_gallery' ) as $id => $key ) {
			if ( ! isset( $adapters[ $id ] ) ) {
				continue;
			}
			$a       = $adapters[ $id ];
			$avail   = $a->is_available();
			$version = method_exists( $a, 'version' ) ? $a->version() : '';
			$status  = $avail ? sprintf( /* translators: 1: name, 2: version */ __( '%1$s %2$s detected', 'w87-lumi' ), $a->label(), $version ) : sprintf( /* translators: %s: name */ __( '%s not detected', 'w87-lumi' ), $a->label() );

			if ( 'avada' === $id ) {
				self::card_open( 'Avada', __( 'Opt-in. When off, Avada’s own lightbox is left exactly as it is.', 'w87-lumi' ), 'layout' );
				echo '<p class="lumi-status ' . ( $avail ? 'is-on' : 'is-off' ) . '">' . esc_html( $status ) . '</p>';
				self::toggle( $key, __( 'Replace the Avada lightbox', 'w87-lumi' ), __( 'Avada galleries, image frames, rollovers, portfolio and carousels open in Lumi. Avada markup is unchanged; turning this off restores Avada’s lightbox.', 'w87-lumi' ) );
			} else {
				self::card_open( 'WooCommerce', __( 'Opt-in. When off, the product gallery keeps WooCommerce’s lightbox.', 'w87-lumi' ), 'cart' );
				echo '<p class="lumi-status ' . ( $avail ? 'is-on' : 'is-off' ) . '">' . esc_html( $status ) . '</p>';
				self::toggle( $key, __( 'Open product galleries in Lumi', 'w87-lumi' ), __( 'Replaces only the PhotoSwipe lightbox; the gallery slider and hover zoom keep working.', 'w87-lumi' ) );
			}
			self::card_close();
		}
	}

	private static function tab_advanced() {
		self::card_open( __( 'Triggers', 'w87-lumi' ), __( 'Extra CSS selectors, one per line.', 'w87-lumi' ), 'editor-code' );
		?>
		<div class="lumi-field">
			<label for="lumi-custom_selectors"><?php esc_html_e( 'Also open these links in Lumi', 'w87-lumi' ); ?></label>
			<textarea id="lumi-custom_selectors" rows="3" name="<?php echo esc_attr( self::name( 'custom_selectors' ) ); ?>" placeholder=".my-gallery a&#10;a.portfolio-zoom"><?php echo esc_textarea( W87_Lumi_Settings::get( 'custom_selectors' ) ); ?></textarea>
			<p class="lumi-row-desc"><?php esc_html_e( 'The link must point to an image or a supported video.', 'w87-lumi' ); ?></p>
		</div>
		<div class="lumi-field">
			<label for="lumi-exclude_selectors"><?php esc_html_e( 'Never open these in Lumi', 'w87-lumi' ); ?></label>
			<textarea id="lumi-exclude_selectors" rows="3" name="<?php echo esc_attr( self::name( 'exclude_selectors' ) ); ?>" placeholder=".no-lightbox"><?php echo esc_textarea( W87_Lumi_Settings::get( 'exclude_selectors' ) ); ?></textarea>
		</div>
		<?php
		self::card_close();

		self::card_open( __( 'Data', 'w87-lumi' ), '', 'database' );
		self::toggle( 'keep_data', __( 'Keep settings when the plugin is deleted', 'w87-lumi' ) );
		self::card_close();

		self::card_open( __( 'Developer Reference', 'w87-lumi' ), '', 'book' );
		?>
		<div class="lumi-docs">
			<h3><?php esc_html_e( 'Links', 'w87-lumi' ); ?></h3>
			<pre><code>&lt;a href="photo.jpg" data-lumi data-lumi-gallery="tour" data-lumi-title="Etosha" data-lumi-caption="Sunset game drive"&gt;…&lt;/a&gt;
&lt;a href="https://youtu.be/VIDEO_ID" data-lumi data-lumi-gallery="tour" data-lumi-poster="poster.jpg"&gt;…&lt;/a&gt;
&lt;div data-lumi-mode="minimal"&gt; …links… &lt;/div&gt;   &lt;!-- gallery override --&gt;
&lt;a href="photo.jpg" data-lumi="off"&gt;   &lt;!-- opt out --&gt;</code></pre>
			<h3><?php esc_html_e( 'Shortcode (mixed gallery, in order)', 'w87-lumi' ); ?></h3>
			<pre><code>[w87_lumi columns="3" mode="studio"]
123
https://www.youtube.com/watch?v=VIDEO_ID | Sunset drive
https://vimeo.com/123456789 | Dune flight | 456
/wp-content/uploads/clip.mp4 | Lodge tour
[/w87_lumi]</code></pre>
			<h3>JavaScript</h3>
			<pre><code>W87Lumi.open([{ src: 'a.jpg', title: 'A' }, { src: 'https://youtu.be/ID' }], 0, { mode: 'minimal' });
document.addEventListener('lumi:open', e =&gt; console.log(e.detail.mode));</code></pre>
		</div>
		<?php
		self::card_close();
	}
}
