<?php
/**
 * The Viza app: a full-screen builder (admin.php?page=w87-viza), and the
 * REST routes it uses to open, draw, save and publish pages.
 *
 * Saving never changes a live page: on a published page, Save keeps a
 * draft beside it that only Preview shows. Publish makes it live, and
 * WordPress keeps the previous version as a revision.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builder.
 */
final class W87_Viza_Builder {

	const SLUG      = 'w87-viza';
	const CORE_PAGE = 'w87-core-tema';
	const NS        = 'w87-viza/v1';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'from_tema' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'w87_tema_builder', array( __CLASS__, 'tema_tab' ) );
	}

	/**
	 * The app's address for a page.
	 *
	 * @param int $post_id Page ID, or 0.
	 * @return string
	 */
	public static function url( $post_id = 0 ) {
		$args = array( 'page' => self::SLUG );
		if ( $post_id ) {
			$args['post'] = (int) $post_id;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * A hidden admin page: reached from Tema > Builder, Edit in Viza and Pages.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page( '', __( 'Viza', 'w87-viza' ), __( 'Viza', 'w87-viza' ), 'edit_pages', self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Whether this request is the Viza app.
	 *
	 * @return bool
	 */
	public static function is_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the screen only.
		return isset( $_GET['page'] ) && self::SLUG === sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	/**
	 * Tema > Builder (W87 Core) opens the Viza app.
	 *
	 * @return void
	 */
	public static function from_tema() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Navigation only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$post = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		// phpcs:enable
		if ( self::CORE_PAGE === $page && 'builder' === $tab && current_user_can( 'edit_pages' ) ) {
			wp_safe_redirect( self::url( $post ) );
			exit;
		}
	}

	/**
	 * Fallback inside Tema > Builder, if the redirect did not happen.
	 *
	 * @return void
	 */
	public static function tema_tab() {
		echo '<p><a class="w87-noto-btn is-primary" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open Viza', 'w87-viza' ) . '</a></p>';
	}

	/**
	 * Pages the user can edit.
	 *
	 * @return array<int,array{id:int,title:string,status:string}>
	 */
	public static function pages() {
		$posts = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) ) {
				$out[] = array(
					'id'     => (int) $post->ID,
					'title'  => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'w87-viza' ),
					'status' => $post->post_status,
					'viza'   => W87_Viza_Front::is_viza( $post->ID ),
				);
			}
		}
		return $out;
	}

	/**
	 * The page to open: ?post=, else the home page, else the first page.
	 *
	 * @param array $pages Pages.
	 * @return int
	 */
	public static function start_page( array $pages ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$want = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$ids  = wp_list_pluck( $pages, 'id' );
		if ( $want && in_array( $want, $ids, true ) ) {
			return $want;
		}
		$front = (int) get_option( 'page_on_front' );
		return $front && in_array( $front, $ids, true ) ? $front : ( $ids ? (int) $ids[0] : 0 );
	}

	/**
	 * Body class: the app takes the whole window.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		return self::is_screen() ? $classes . ' w87vz-screen ' : $classes;
	}

	/**
	 * App scripts and data.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! self::is_screen() || ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$pages = self::pages();
		wp_enqueue_media();
		if ( wp_style_is( 'w87-core-tokens', 'registered' ) ) {
			wp_enqueue_style( 'w87-core-tokens' ); // Jost, the W87 font.
		}
		wp_enqueue_style( 'w87-viza-app', W87_VIZA_URL . 'assets/app.css', array(), W87_VIZA_VERSION );
		wp_enqueue_script( 'w87-viza-app', W87_VIZA_URL . 'assets/app.js', array( 'jquery', 'jquery-ui-sortable' ), W87_VIZA_VERSION, true );
		$elements = array();
		foreach ( W87_Viza_Elements::all() as $type => $el ) {
			$fields = array();
			foreach ( $el['fields'] as $key => $f ) {
				$fields[] = array(
					'key'     => $key,
					'type'    => $f[0],
					'label'   => $f[1],
					'tab'     => $f[2],
					'group'   => $f[3],
					'default' => (string) $f[4],
					'opts'    => isset( $f[5] ) ? $f[5] : new stdClass(),
				);
			}
			$elements[ $type ] = array(
				'label'  => $el['label'],
				'desc'   => $el['desc'],
				'icon'   => $el['icon'],
				'group'  => $el['group'],
				'fields' => $fields,
			);
		}
		$layouts = array();
		foreach ( W87_Viza_Layouts::sections() as $slug => $l ) {
			$layouts[] = array(
				'slug'  => $slug,
				'label' => $l[0],
				'desc'  => $l[1],
				'icon'  => $l[2],
				'tree'  => $l[3],
			);
		}
		$palette = array();
		foreach ( W87_Viza_Elements::PALETTE as $slug => $hex ) {
			$palette[] = array(
				'slug' => $slug,
				'css'  => W87_Viza_Elements::color_css( $slug ),
				'hex'  => $hex,
			);
		}
		$data = array(
			'version'   => W87_VIZA_VERSION,
			'rest'      => esc_url_raw( rest_url( self::NS ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'pages'     => $pages,
			'post'      => self::start_page( $pages ),
			'url'       => self::url(),
			'exit'      => class_exists( '\W87\Core\Admin\Tema' ) ? \W87\Core\Admin\Tema::url() : admin_url( 'edit.php?post_type=page' ),
			'pagesUrl'  => admin_url( 'edit.php?post_type=page' ),
			'newUrl'    => admin_url( 'post-new.php?post_type=page' ),
			'editUrl'   => admin_url( 'post.php?action=edit&post=' ),
			'brandUrl'  => admin_url( 'admin.php?page=w87-core-noto' ),
			'elements'  => $elements,
			'layouts'   => $layouts,
			'starters'  => W87_Viza_Layouts::starters(),
			'icons'     => W87_Viza_Icons::all(),
			'palette'   => $palette,
			'gradients' => W87_Viza_Elements::GRADIENTS,
			'widths'    => array_keys( W87_Viza_Elements::WIDTHS ),
		);
		wp_add_inline_script( 'w87-viza-app', 'window.w87Viza = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * The app's mount point.
	 *
	 * @return void
	 */
	public static function render() {
		echo '<div id="w87vz" class="w87vz"><p class="w87vz-boot">' . esc_html__( 'Opening Viza…', 'w87-viza' ) . '</p></div>';
	}

	/* ------------------------------------------------------------------ */
	/* REST                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public static function routes() {
		$can_edit = static function ( $req ) {
			return current_user_can( 'edit_post', (int) $req['id'] );
		};
		register_rest_route(
			self::NS,
			'/page/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can_edit,
					'callback'            => array( __CLASS__, 'rest_get' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $can_edit,
					'callback'            => array( __CLASS__, 'rest_save' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/page/(?P<id>\d+)/draft',
			array(
				'methods'             => 'DELETE',
				'permission_callback' => $can_edit,
				'callback'            => array( __CLASS__, 'rest_discard' ),
			)
		);
		register_rest_route(
			self::NS,
			'/render',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'edit_pages' );
				},
				'callback'            => array( __CLASS__, 'rest_render' ),
			)
		);
	}

	/**
	 * A page for the editor.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_get( $req ) {
		$post = get_post( (int) $req['id'] );
		if ( ! $post || 'page' !== $post->post_type ) {
			return new WP_Error( 'w87_viza_page', __( 'That page was not found.', 'w87-viza' ), array( 'status' => 404 ) );
		}
		return self::payload( $post, ! empty( $req['convert'] ) );
	}

	/**
	 * Everything the editor needs about a page.
	 *
	 * @param WP_Post $post    Page.
	 * @param bool    $convert Bring earlier block content in as one element.
	 * @return array
	 */
	public static function payload( $post, $convert = false ) {
		$draft   = (string) get_post_meta( $post->ID, W87_Viza_Front::DRAFT, true );
		$content = (string) $post->post_content;
		$viza    = W87_Viza_Front::is_viza( $post->ID );
		$tree    = null;
		if ( '' !== $draft ) {
			$tree = W87_Viza_Format::parse( $draft, W87_Viza_Elements::CONTAINERS );
		} elseif ( $viza ) {
			$tree = W87_Viza_Format::parse( $content, W87_Viza_Elements::CONTAINERS );
		} elseif ( $convert || '' === trim( $content ) ) {
			$tree = '' === trim( $content ) ? array() : array(
				array(
					'type'     => 'section',
					'atts'     => array(
						'name'       => __( 'Earlier content', 'w87-viza' ),
						'pad_top'    => '0',
						'pad_bottom' => '0',
						'width'      => 'full',
					),
					'children' => array(
						array(
							'type'     => 'column',
							'atts'     => array( 'width' => '1/1' ),
							'children' => array(
								array(
									'type' => 'wp',
									'atts' => array(
										'html' => base64_encode( $content ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Keeps block markup intact inside a shortcode.
										'mb'   => '0',
									),
								),
							),
						),
					),
				),
			);
		}
		if ( null !== $tree ) {
			$tree = W87_Viza_Elements::clean( $tree );
		}
		$frame = add_query_arg(
			array(
				'w87_viza_frame' => 1,
				'w87_viza_nonce' => wp_create_nonce( 'w87_viza_frame_' . $post->ID ),
			),
			get_preview_post_link( $post )
		);
		return array(
			'id'        => (int) $post->ID,
			'title'     => '' !== $draft && '' !== (string) get_post_meta( $post->ID, W87_Viza_Front::DRAFT_TITLE, true ) ? (string) get_post_meta( $post->ID, W87_Viza_Front::DRAFT_TITLE, true ) : $post->post_title,
			'status'    => $post->post_status,
			'live'      => self::is_live( $post ),
			'link'      => (string) get_permalink( $post ),
			'viza'      => $viza,
			'tree'      => $tree,
			'hasDraft'  => '' !== $draft,
			'draftTime' => (int) get_post_meta( $post->ID, W87_Viza_Front::DRAFT_TIME, true ),
			'frame'     => $frame,
			'preview'   => self::preview_link( $post ),
			'edit'      => (string) get_edit_post_link( $post->ID, 'raw' ),
		);
	}

	/**
	 * Whether visitors can see the page.
	 *
	 * @param WP_Post $post Page.
	 * @return bool
	 */
	private static function is_live( $post ) {
		return in_array( $post->post_status, array( 'publish', 'private', 'future' ), true );
	}

	/**
	 * Preview link showing the saved draft.
	 *
	 * @param WP_Post $post Page.
	 * @return string
	 */
	private static function preview_link( $post ) {
		return (string) add_query_arg(
			array(
				'w87_viza_preview' => 1,
				'w87_viza_nonce'   => wp_create_nonce( 'w87_viza_preview_' . $post->ID ),
			),
			get_preview_post_link( $post )
		);
	}

	/**
	 * Save a draft or publish.
	 *
	 * @param WP_REST_Request $req Request: tree, title, mode (draft|publish).
	 * @return array|WP_Error
	 */
	public static function rest_save( $req ) {
		$post = get_post( (int) $req['id'] );
		if ( ! $post || 'page' !== $post->post_type ) {
			return new WP_Error( 'w87_viza_page', __( 'That page was not found.', 'w87-viza' ), array( 'status' => 404 ) );
		}
		$tree  = $req->get_param( 'tree' );
		$tree  = is_string( $tree ) ? json_decode( $tree, true ) : $tree;
		$nodes = W87_Viza_Elements::clean( is_array( $tree ) ? $tree : array() );
		$code  = W87_Viza_Format::serialize( $nodes, W87_Viza_Elements::CONTAINERS );
		$title = sanitize_text_field( (string) $req->get_param( 'title' ) );
		$mode  = 'publish' === $req->get_param( 'mode' ) ? 'publish' : 'draft';

		if ( 'publish' === $mode && ! current_user_can( 'publish_pages' ) ) {
			return new WP_Error( 'w87_viza_publish', __( 'You cannot publish pages.', 'w87-viza' ), array( 'status' => 403 ) );
		}

		if ( 'draft' === $mode && self::is_live( $post ) ) {
			// Live page: the draft waits beside it.
			update_post_meta( $post->ID, W87_Viza_Front::DRAFT, wp_slash( $code ) );
			update_post_meta( $post->ID, W87_Viza_Front::DRAFT_TITLE, wp_slash( $title ) );
			update_post_meta( $post->ID, W87_Viza_Front::DRAFT_TIME, time() );
		} else {
			$data = array(
				'ID'           => $post->ID,
				'post_content' => $code,
				'post_title'   => '' !== $title ? $title : $post->post_title,
			);
			if ( 'publish' === $mode && ! self::is_live( $post ) ) {
				$data['post_status'] = 'publish';
			}
			$res = wp_update_post( wp_slash( $data ), true );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			update_post_meta( $post->ID, W87_Viza_Front::META, '1' );
			self::discard( $post->ID );
			self::canvas_template( $post->ID );
		}
		return self::payload( get_post( $post->ID ) );
	}

	/**
	 * Throw away the saved draft.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_discard( $req ) {
		self::discard( (int) $req['id'] );
		return self::payload( get_post( (int) $req['id'] ) );
	}

	/**
	 * Remove the draft fields.
	 *
	 * @param int $id Page ID.
	 * @return void
	 */
	private static function discard( $id ) {
		delete_post_meta( $id, W87_Viza_Front::DRAFT );
		delete_post_meta( $id, W87_Viza_Front::DRAFT_TITLE );
		delete_post_meta( $id, W87_Viza_Front::DRAFT_TIME );
	}

	/**
	 * Viza sections bring their own width, so a page on the theme's default
	 * template moves to W87 Tema's full-width canvas template when it has one.
	 *
	 * @param int $id Page ID.
	 * @return void
	 */
	private static function canvas_template( $id ) {
		$current = (string) get_post_meta( $id, '_wp_page_template', true );
		if ( '' !== $current && 'default' !== $current ) {
			return;
		}
		foreach ( array( get_stylesheet_directory(), get_template_directory() ) as $dir ) {
			if ( file_exists( $dir . '/templates/page-canvas.html' ) ) {
				update_post_meta( $id, '_wp_page_template', 'page-canvas' );
				return;
			}
		}
	}

	/**
	 * Draw nodes with editor markers, for the canvas.
	 *
	 * @param WP_REST_Request $req Request: nodes.
	 * @return array
	 */
	public static function rest_render( $req ) {
		$nodes = $req->get_param( 'nodes' );
		$nodes = is_string( $nodes ) ? json_decode( $nodes, true ) : $nodes;
		$nodes = is_array( $nodes ) ? array_values( $nodes ) : array();
		$first = isset( $nodes[0]['type'] ) ? (string) $nodes[0]['type'] : 'section';
		$depth = 'section' === $first ? 0 : ( 'column' === $first ? 1 : 2 );
		return array( 'html' => W87_Viza_Elements::render( W87_Viza_Elements::clean( $nodes, $depth ), true ) );
	}

	/**
	 * "Edit in Viza" on Pages.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Page.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( current_user_can( 'edit_post', $post->ID ) && 'trash' !== $post->post_status ) {
			$actions['w87_viza'] = '<a href="' . esc_url( self::url( $post->ID ) ) . '">' . esc_html__( 'Edit in Viza', 'w87-viza' ) . '</a>';
		}
		return $actions;
	}
}
