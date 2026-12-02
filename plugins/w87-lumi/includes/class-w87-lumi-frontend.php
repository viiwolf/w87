<?php
/**
 * Front-end: asset loading and viewer configuration.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Frontend {

	/** @var W87_Lumi */
	private static $plugin;

	public static function init( W87_Lumi $plugin ) {
		self::$plugin = $plugin;
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
	}

	/**
	 * Page builders' editing canvases: never hijack clicks there.
	 */
	private static function is_builder_canvas() {
		if ( function_exists( 'fusion_is_preview_frame' ) && fusion_is_preview_frame() ) {
			return true;
		}
		if ( function_exists( 'fusion_is_builder_frame' ) && fusion_is_builder_frame() ) {
			return true;
		}
		foreach ( array( 'elementor-preview', 'fl_builder', 'et_fb', 'bricks', 'ct_builder', 'breakdance' ) as $q ) {
			if ( isset( $_GET[ $q ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return true;
			}
		}
		return is_customize_preview() && ! apply_filters( 'w87_lumi_load_in_customizer', true );
	}

	public static function enqueue() {
		if ( ! W87_Lumi_Settings::get( 'enabled' ) || self::is_builder_canvas() ) {
			return;
		}
		/**
		 * Filter: return false to skip Lumi on the current request.
		 */
		if ( ! apply_filters( 'w87_lumi_load', true ) ) {
			return;
		}
		self::enqueue_assets( W87_Lumi_Rules::page_mode() );
	}

	/**
	 * Enqueue the viewer. Also used by the admin preview.
	 *
	 * @param string $page_mode Mode from page rules ('' when none).
	 * @param array  $override  Config overrides (admin preview).
	 */
	public static function enqueue_assets( $page_mode = '', $override = array() ) {
		$s   = W87_Lumi_Settings::all();
		$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_enqueue_style( 'w87-lumi', W87_LUMI_URL . 'assets/css/lumi' . $min . '.css', array(), W87_LUMI_VERSION );
		wp_add_inline_style( 'w87-lumi', self::css_vars( $s ) );

		$args = array( 'in_footer' => true );
		if ( version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ) {
			$args['strategy'] = 'defer';
		}
		wp_enqueue_script( 'w87-lumi', W87_LUMI_URL . 'assets/js/lumi' . $min . '.js', array(), W87_LUMI_VERSION, $args );

		$config = array_replace_recursive( self::config( $s, $page_mode ), $override );

		/**
		 * Filter the viewer configuration.
		 */
		$config = apply_filters( 'w87_lumi_config', $config );

		wp_add_inline_script( 'w87-lumi', 'window.w87LumiConfig=' . wp_json_encode( $config ) . ';', 'before' );
	}

	private static function css_vars( $s ) {
		return sprintf(
			'.lumi-root{--lumi-accent:%1$s;--lumi-backdrop-opacity:%2$s;--lumi-radius:%3$dpx;--lumi-blur:%4$s;}',
			esc_attr( $s['accent_color'] ),
			esc_attr( number_format( $s['backdrop_opacity'] / 100, 2, '.', '' ) ),
			(int) $s['radius'],
			$s['backdrop_blur'] ? '12px' : '0px'
		);
	}

	private static function config( $s, $page_mode ) {
		$selectors = array();
		$exclude   = array();
		$proxies   = array();
		foreach ( self::$plugin->adapters() as $adapter ) {
			$on        = $adapter->is_enabled() && $adapter->is_available();
			$cfg       = $adapter->frontend_config( $on );
			$selectors = array_merge( $selectors, (array) ( isset( $cfg['selectors'] ) ? $cfg['selectors'] : array() ) );
			$exclude   = array_merge( $exclude, (array) ( isset( $cfg['exclude'] ) ? $cfg['exclude'] : array() ) );
			$proxies   = array_merge( $proxies, (array) ( isset( $cfg['proxies'] ) ? $cfg['proxies'] : array() ) );
		}
		$selectors = array_merge( $selectors, W87_Lumi_Settings::selector_list( 'custom_selectors' ) );
		$exclude   = array_merge( $exclude, W87_Lumi_Settings::selector_list( 'exclude_selectors' ) );

		return array(
			'version'         => W87_LUMI_VERSION,
			'defaultMode'     => $s['default_mode'],
			'pageMode'        => $page_mode,
			'deviceMinimal'   => (bool) ( $s['page_rules'] && $s['device_minimal'] ),
			'galleryOverride' => (bool) $s['gallery_overrides'],
			'theme'           => $s['theme'],
			'branding'        => (bool) $s['branding'],
			'logo'            => W87_Lumi::logo_url( 240 ),
			'logo2x'          => W87_Lumi::logo_url( 480 ),
			'video'           => (bool) $s['video'],
			'autoplay'        => (bool) $s['video_autoplay'],
			'gestures'        => (bool) $s['gestures'],
			'zoom'            => (bool) $s['zoom'],
			'captions'        => (bool) $s['captions'],
			'loop'            => (bool) $s['loop'],
			'history'         => (bool) $s['history'],
			'closeBackdrop'   => (bool) $s['close_backdrop'],
			'slideshowSpeed'  => (int) $s['slideshow_speed'] * 1000,
			'autoImages'      => (bool) $s['auto_images'],
			'coreGalleries'   => (bool) $s['core_galleries'],
			'studio'          => array(
				'thumbnails' => (bool) $s['studio_thumbnails'],
				'zoomButtons' => (bool) $s['studio_zoom_btns'],
				'fullscreen' => (bool) $s['studio_fullscreen'],
				'slideshow'  => (bool) $s['studio_slideshow'],
				'counter'    => (bool) $s['studio_counter'],
			),
			'minimal'         => array(
				'counter' => (bool) $s['minimal_counter'],
				'caption' => (bool) $s['minimal_caption'],
			),
			'selectors'       => array_values( array_unique( $selectors ) ),
			'exclude'         => array_values( array_unique( $exclude ) ),
			'proxies'         => array_values( array_unique( $proxies ) ),
			'i18n'            => self::i18n(),
		);
	}

	private static function i18n() {
		return array(
			'dialog'      => __( 'Media viewer', 'w87-lumi' ),
			'close'       => __( 'Close (Esc)', 'w87-lumi' ),
			'prev'        => __( 'Previous', 'w87-lumi' ),
			'next'        => __( 'Next', 'w87-lumi' ),
			'zoomIn'      => __( 'Zoom in', 'w87-lumi' ),
			'zoomOut'     => __( 'Zoom out', 'w87-lumi' ),
			'fullscreen'  => __( 'Fullscreen', 'w87-lumi' ),
			'exitFull'    => __( 'Exit fullscreen', 'w87-lumi' ),
			'play'        => __( 'Start slideshow', 'w87-lumi' ),
			'pause'       => __( 'Pause slideshow', 'w87-lumi' ),
			'playVideo'   => __( 'Play video', 'w87-lumi' ),
			/* translators: 1: slide number, 2: slide title. */
			'goTo'        => __( 'Go to item %1$s: %2$s', 'w87-lumi' ),
			'thumbs'      => __( 'Gallery thumbnails', 'w87-lumi' ),
			'scrollPrev'  => __( 'Scroll thumbnails back', 'w87-lumi' ),
			'scrollNext'  => __( 'Scroll thumbnails forward', 'w87-lumi' ),
			/* translators: 1: current item number, 2: total items. */
			'counter'     => __( 'Item %1$s of %2$s', 'w87-lumi' ),
			'video'       => __( 'Video', 'w87-lumi' ),
			'loading'     => __( 'Loading', 'w87-lumi' ),
			'error'       => __( 'This item could not be loaded.', 'w87-lumi' ),
			'brand'       => 'W87 Lumi',
		);
	}
}
