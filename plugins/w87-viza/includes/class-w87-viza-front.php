<?php
/**
 * Viza pages on the site: draws the page body from its [w87_*] layout, shows
 * a saved draft in Preview, and opens the page as the editor canvas.
 *
 * The body is drawn before WordPress's automatic paragraphs and texturizing
 * and swapped back in afterwards, so they never touch the layout.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
final class W87_Viza_Front {

	const META        = '_w87_viza';
	const DRAFT       = '_w87_viza_draft';
	const DRAFT_TITLE = '_w87_viza_draft_title';
	const DRAFT_TIME  = '_w87_viza_draft_time';
	const CLIENT_META = 'w87_client';

	/**
	 * Drawn bodies waiting to be swapped back in.
	 *
	 * @var string[]
	 */
	private static $held = array();

	/**
	 * The page open as the editor canvas, or 0.
	 *
	 * @var int
	 */
	private static $frame = 0;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_filter( 'the_content', array( __CLASS__, 'draw' ), 8 );
		add_filter( 'the_content', array( __CLASS__, 'swap' ), 999 );
		add_action( 'template_redirect', array( __CLASS__, 'frame_mode' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'the_title', array( __CLASS__, 'draft_title' ), 10, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'save_post_page', array( __CLASS__, 'adopt' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
	}

	/**
	 * Client name on a post: the Posts element shows it in place of a
	 * missing featured image (a placement without a logo). Editable in the
	 * post's Custom Fields panel and over REST.
	 *
	 * @return void
	 */
	public static function register_meta() {
		register_post_meta(
			'post',
			self::CLIENT_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * A page saved in the Viza format by another tool (REST, import, a kit)
	 * becomes a Viza page, so Viza draws and edits it.
	 *
	 * @param int     $id   Post ID.
	 * @param WP_Post $post Post.
	 * @return void
	 */
	public static function adopt( $id, $post ) {
		if ( wp_is_post_revision( $id ) || self::is_viza( $id ) ) {
			return;
		}
		if ( 0 === strpos( ltrim( (string) $post->post_content ), '[' . W87_Viza_Format::PREFIX . 'section' ) ) {
			update_post_meta( $id, self::META, '1' );
		}
	}

	/**
	 * Whether a page is built with Viza.
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	public static function is_viza( $id ) {
		return $id && '1' === (string) get_post_meta( (int) $id, self::META, true );
	}

	/**
	 * Preview of the saved draft for this page (logged in, with the nonce).
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	public static function previewing( $id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked with wp_verify_nonce below.
		if ( empty( $_GET['w87_viza_preview'] ) || empty( $_GET['w87_viza_nonce'] ) ) {
			return false;
		}
		$nonce = sanitize_text_field( wp_unslash( $_GET['w87_viza_nonce'] ) );
		// phpcs:enable
		return current_user_can( 'edit_post', $id ) && wp_verify_nonce( $nonce, 'w87_viza_preview_' . $id );
	}

	/**
	 * The layout source for a page: the saved draft in Preview, else the content.
	 *
	 * @param int    $id      Post ID.
	 * @param string $content Content.
	 * @return string
	 */
	public static function source( $id, $content ) {
		if ( self::previewing( $id ) ) {
			$draft = get_post_meta( $id, self::DRAFT, true );
			if ( '' !== (string) $draft ) {
				return (string) $draft;
			}
		}
		return (string) $content;
	}

	/**
	 * Draw a Viza page body (priority 8, before blocks and paragraphs).
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function draw( $content ) {
		$id = (int) get_the_ID();
		if ( ! $id ) {
			return $content;
		}
		if ( self::$frame && self::$frame === $id ) {
			// The editor fills this in.
			return self::hold( '<div class="w87v w87v-canvas" data-vz-root></div>' );
		}
		if ( ! self::is_viza( $id ) ) {
			return $content;
		}
		$source = self::source( $id, get_post_field( 'post_content', $id, 'raw' ) );
		$nodes  = W87_Viza_Elements::clean( W87_Viza_Format::parse( $source, W87_Viza_Elements::CONTAINERS ) );
		return self::hold( '<div class="w87v">' . W87_Viza_Elements::render( $nodes ) . '</div>' );
	}

	/**
	 * Keep drawn HTML aside behind a marker.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function hold( $html ) {
		self::$held[] = $html;
		return '<!--w87v:' . ( count( self::$held ) - 1 ) . '-->';
	}

	/**
	 * Swap drawn bodies back in (last, after every other content filter).
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function swap( $content ) {
		if ( ! self::$held || false === strpos( (string) $content, '<!--w87v:' ) ) {
			return $content;
		}
		return (string) preg_replace_callback(
			'#(?:<p>\s*)?<!--w87v:(\d+)-->(?:\s*</p>)?#',
			static function ( $m ) {
				return isset( self::$held[ (int) $m[1] ] ) ? self::$held[ (int) $m[1] ] : '';
			},
			(string) $content
		);
	}

	/**
	 * The editor canvas: the real page, with the body left for the editor,
	 * no admin bar, and the canvas styles.
	 *
	 * @return void
	 */
	public static function frame_mode() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked with wp_verify_nonce below.
		if ( empty( $_GET['w87_viza_frame'] ) || empty( $_GET['w87_viza_nonce'] ) || ! is_singular() ) {
			return;
		}
		$id    = (int) get_queried_object_id();
		$nonce = sanitize_text_field( wp_unslash( $_GET['w87_viza_nonce'] ) );
		// phpcs:enable
		if ( ! $id || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $nonce, 'w87_viza_frame_' . $id ) ) {
			return;
		}
		self::$frame = $id;
		show_admin_bar( false );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		nocache_headers();
	}

	/**
	 * The page is the editor canvas.
	 *
	 * @return bool
	 */
	public static function in_frame() {
		return 0 !== self::$frame;
	}

	/**
	 * Front styles on Viza pages and in the canvas.
	 *
	 * @return void
	 */
	public static function assets() {
		$id = (int) get_queried_object_id();
		if ( self::$frame || ( is_singular() && self::is_viza( $id ) ) ) {
			wp_enqueue_style( 'w87-viza', W87_VIZA_URL . 'assets/viza.css', array(), W87_VIZA_VERSION );
			wp_enqueue_script( 'w87-viza-front', W87_VIZA_URL . 'assets/viza.js', array(), W87_VIZA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
		if ( self::$frame ) {
			wp_enqueue_style( 'w87-viza-frame', W87_VIZA_URL . 'assets/frame.css', array( 'w87-viza' ), W87_VIZA_VERSION );
		}
	}

	/**
	 * The draft's title in Preview.
	 *
	 * @param string $title Title.
	 * @param int    $id    Post ID.
	 * @return string
	 */
	public static function draft_title( $title, $id = 0 ) {
		if ( $id && is_singular() && (int) get_queried_object_id() === (int) $id && self::previewing( (int) $id ) ) {
			$draft = (string) get_post_meta( $id, self::DRAFT_TITLE, true );
			return '' !== $draft ? esc_html( $draft ) : $title;
		}
		return $title;
	}

	/**
	 * Body class.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::$frame ) {
			$classes[] = 'w87v-editing';
		}
		if ( is_singular() && self::is_viza( (int) get_queried_object_id() ) ) {
			$classes[] = 'w87v-page';
		}
		return $classes;
	}
}
