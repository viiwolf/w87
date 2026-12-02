<?php
/**
 * Front end: decides where the player runs and hands the script its config.
 *
 * The player itself is built by assets/js/sona.js, so pages without a
 * playlist or an active listening session carry no player markup at all.
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Frontend {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
	}

	/**
	 * Never run inside the admin, feeds, embeds or page-builder previews.
	 */
	public static function should_run() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_customize_preview() ) {
			return false;
		}
		if ( ! W87_Sona_Settings::get( 'enabled' ) ) {
			return false;
		}
		// Avada Live (Fusion Builder) and Elementor editing frames.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['fb-edit'] ) || isset( $_GET['builder'] ) || isset( $_GET['elementor-preview'] ) ) {
			return false;
		}
		if ( function_exists( 'fusion_is_preview_frame' ) && fusion_is_preview_frame() ) {
			return false;
		}
		return (bool) apply_filters( 'w87_sona_should_run', true );
	}

	public static function enqueue() {
		if ( ! self::should_run() ) {
			return;
		}
		self::enqueue_assets();
		wp_add_inline_script( 'w87-sona', 'window.W87SonaConfig=' . wp_json_encode( self::config() ) . ';', 'before' );
	}

	/**
	 * Shared with the admin preview.
	 */
	public static function enqueue_assets() {
		$min = W87_Sona::asset_suffix();
		wp_enqueue_style( 'w87-sona', W87_SONA_URL . 'assets/css/sona' . $min . '.css', array(), W87_SONA_VERSION );
		wp_enqueue_script(
			'w87-sona',
			W87_SONA_URL . 'assets/js/sona' . $min . '.js',
			array(),
			W87_SONA_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	public static function config() {
		$s = W87_Sona_Settings::all();

		return array(
			'v'          => W87_SONA_VERSION,
			'tracks'     => W87_Sona_Tracks::get( $s['playlist'] ),
			'appearance' => W87_Sona_Settings::appearance(),
			'player'     => array(
				'autoplayNext'   => (bool) $s['autoplay_next'],
				'remember'       => (bool) $s['remember'],
				'resume'         => (bool) $s['resume'],
				'startCollapsed' => (bool) $s['start_collapsed'],
			),
			'nav'        => array(
				'seamless' => (bool) $s['seamless'],
				'exclude'  => self::exclusions(),
				'external' => $s['external'],
			),
			'page'       => array(
				'id'       => (int) get_queried_object_id(),
				'visible'  => self::visible_here(),
				'excluded' => self::is_excluded_request(),
			),
			'rest'       => esc_url_raw( rest_url( 'w87-sona/v1/tracks' ) ),
			'logo'       => W87_Sona::logo_url( 240 ),
			'i18n'       => self::strings(),
		);
	}

	/**
	 * Paths that always get a normal, full page load. Matched by path prefix
	 * in the browser; a trailing * makes a wildcard and a leading ? matches a
	 * query parameter name.
	 *
	 * @return string[]
	 */
	public static function exclusions() {
		$s     = W87_Sona_Settings::all();
		$paths = array(
			self::path_of( admin_url() ),
			self::path_of( wp_login_url() ),
			self::path_of( rest_url() ),
			self::path_of( site_url( 'xmlrpc.php' ) ),
			self::path_of( site_url( 'wp-signup.php' ) ),
			self::path_of( site_url( 'wp-activate.php' ) ),
			'?wc-api',
			'?wc-ajax',
		);

		if ( $s['exclude_woo'] ) {
			foreach ( self::sensitive_pages() as $url ) {
				$paths[] = self::path_of( $url );
			}
		}

		foreach ( preg_split( '/\R/', (string) $s['exclude_paths'] ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( '#^https?://#i', $line ) ) {
				$line = self::path_of( $line );
			} elseif ( '?' !== $line[0] && '/' !== $line[0] ) {
				$line = '/' . $line;
			}
			$paths[] = $line;
		}

		$paths = array_values( array_unique( array_filter( $paths ) ) );
		return (array) apply_filters( 'w87_sona_exclusions', $paths );
	}

	/**
	 * Checkout and account pages of the shop plugins Sona knows.
	 *
	 * @return string[] URLs.
	 */
	public static function sensitive_pages() {
		$urls = array();
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'checkout', 'myaccount' ) as $page ) {
				$id = wc_get_page_id( $page );
				if ( $id > 0 && get_post( $id ) ) {
					$urls[ 'woo_' . $page ] = get_permalink( $id );
				}
			}
		}
		if ( function_exists( 'edd_get_option' ) ) {
			$id = (int) edd_get_option( 'purchase_page' );
			if ( $id ) {
				$urls['edd_checkout'] = get_permalink( $id );
			}
		}
		return array_filter( $urls );
	}

	private static function path_of( $url ) {
		$path = wp_parse_url( (string) $url, PHP_URL_PATH );
		$path = is_string( $path ) ? $path : '/';
		return '/' === $path ? '' : untrailingslashit( $path );
	}

	/**
	 * Is the current request a page that must never be framed or resumed into?
	 */
	public static function is_excluded_request() {
		$s = W87_Sona_Settings::all();
		if ( $s['exclude_woo'] ) {
			if ( ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
				return true;
			}
			if ( function_exists( 'edd_is_checkout' ) && edd_is_checkout() ) {
				return true;
			}
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$qs   = (string) wp_parse_url( $uri, PHP_URL_QUERY );
		foreach ( self::exclusions() as $rule ) {
			if ( self::matches( $rule, $path, $qs ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Mirrors matchRule() in sona.js.
	 */
	public static function matches( $rule, $path, $query ) {
		if ( '' === $rule ) {
			return false;
		}
		if ( '?' === $rule[0] ) {
			parse_str( $query, $args );
			return array_key_exists( substr( $rule, 1 ), $args );
		}
		$path = '/' === $path ? '/' : untrailingslashit( $path );
		if ( '*' === substr( $rule, -1 ) ) {
			return 0 === strpos( $path, substr( $rule, 0, -1 ) );
		}
		$rule = untrailingslashit( $rule );
		return $path === $rule || 0 === strpos( $path, $rule . '/' );
	}

	/**
	 * Page visibility rule. Applies to where the player first appears; an
	 * active listening session keeps the player on every page.
	 */
	public static function visible_here() {
		$s = W87_Sona_Settings::all();
		if ( 'all' === $s['visibility'] ) {
			return true;
		}
		$id     = is_singular() ? (int) get_queried_object_id() : 0;
		$listed = $id && in_array( $id, array_map( 'intval', (array) $s['pages'] ), true );
		return 'only' === $s['visibility'] ? $listed : ! $listed;
	}

	private static function strings() {
		return array(
			'player'      => __( 'Audio player', 'w87-sona' ),
			'play'        => __( 'Play', 'w87-sona' ),
			'pause'       => __( 'Pause', 'w87-sona' ),
			'next'        => __( 'Next track', 'w87-sona' ),
			'prev'        => __( 'Previous track', 'w87-sona' ),
			'shuffle'     => __( 'Shuffle', 'w87-sona' ),
			'repeat'      => __( 'Repeat: off', 'w87-sona' ),
			'repeatAll'   => __( 'Repeat: all tracks', 'w87-sona' ),
			'repeatOne'   => __( 'Repeat: this track', 'w87-sona' ),
			'volume'      => __( 'Volume', 'w87-sona' ),
			'mute'        => __( 'Mute', 'w87-sona' ),
			'unmute'      => __( 'Unmute', 'w87-sona' ),
			'seek'        => __( 'Seek', 'w87-sona' ),
			'playlist'    => __( 'Playlist', 'w87-sona' ),
			'upNext'      => __( 'Playlist', 'w87-sona' ),
			'tracks'      => __( '%d tracks', 'w87-sona' ),
			'oneTrack'    => __( '1 track', 'w87-sona' ),
			'close'       => __( 'Close', 'w87-sona' ),
			'collapse'    => __( 'Minimise player', 'w87-sona' ),
			'expand'      => __( 'Show player', 'w87-sona' ),
			'nowPlaying'  => __( 'Now playing: %s', 'w87-sona' ),
			'by'          => __( '%1$s by %2$s', 'w87-sona' ),
			'of'          => __( '%1$s of %2$s', 'w87-sona' ),
			'tapResume'   => __( 'Press play to continue listening', 'w87-sona' ),
			'error'       => __( 'This track could not be played.', 'w87-sona' ),
			'loaded'      => __( 'Page loaded: %s', 'w87-sona' ),
			'siteContent' => __( 'Site content', 'w87-sona' ),
			'seamless'    => __( 'Seamless playback', 'w87-sona' ),
			'untitled'    => __( 'Untitled track', 'w87-sona' ),
		);
	}
}
