<?php
/**
 * W87 Medi REST routes under w87/v1/medi.
 *
 * @package W87Core
 */

namespace W87\Core\Medi;

defined( 'ABSPATH' ) || exit;

/**
 * Folder and media routes. Every route needs upload_files; edits also check the
 * user's right to edit each file. Uploads and deletions use WordPress's own
 * /wp/v2/media routes.
 */
final class Rest {

	const NS = 'w87/v1';

	/**
	 * Folders.
	 *
	 * @var Folders
	 */
	private $folders;

	/**
	 * Library.
	 *
	 * @var Library
	 */
	private $library;

	/**
	 * Playlists.
	 *
	 * @var Playlists
	 */
	private $playlists;

	/**
	 * Galleries.
	 *
	 * @var Galleries
	 */
	private $galleries;

	/**
	 * Constructor.
	 *
	 * @param Folders        $folders   Folders.
	 * @param Library        $library   Library.
	 * @param Playlists|null $playlists Playlists.
	 * @param Galleries|null $galleries Galleries.
	 */
	public function __construct( Folders $folders, Library $library, $playlists = null, $galleries = null ) {
		$this->folders   = $folders;
		$this->library   = $library;
		$this->playlists = $playlists instanceof Playlists ? $playlists : new Playlists( $folders );
		$this->galleries = $galleries instanceof Galleries ? $galleries : new Galleries( $folders );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Can the user work with media?
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function routes() {
		$base = array( 'permission_callback' => array( __CLASS__, 'can' ) );
		register_rest_route(
			self::NS,
			'/medi/folders',
			array(
				$base + array(
					'methods'  => \WP_REST_Server::READABLE,
					'callback' => array( $this, 'folders' ),
				),
				$base + array(
					'methods'  => \WP_REST_Server::CREATABLE,
					'callback' => array( $this, 'create_folder' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/folders/(?P<id>\d+)',
			array(
				$base + array(
					'methods'  => \WP_REST_Server::CREATABLE,
					'callback' => array( $this, 'update_folder' ),
				),
				$base + array(
					'methods'  => \WP_REST_Server::DELETABLE,
					'callback' => array( $this, 'delete_folder' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/media',
			$base + array(
				'methods'  => \WP_REST_Server::READABLE,
				'callback' => array( $this, 'media' ),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/media/assign',
			$base + array(
				'methods'  => \WP_REST_Server::CREATABLE,
				'callback' => array( $this, 'assign' ),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/media/(?P<id>\d+)',
			$base + array(
				'methods'  => \WP_REST_Server::CREATABLE,
				'callback' => array( $this, 'save' ),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/playlists',
			$base + array(
				'methods'  => \WP_REST_Server::READABLE,
				'callback' => array( $this, 'playlists' ),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/playlists/(?P<id>\d+)',
			array(
				$base + array(
					'methods'  => \WP_REST_Server::READABLE,
					'callback' => array( $this, 'playlist' ),
				),
				$base + array(
					'methods'  => \WP_REST_Server::CREATABLE,
					'callback' => array( $this, 'save_playlist' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/galleries',
			$base + array(
				'methods'  => \WP_REST_Server::READABLE,
				'callback' => array( $this, 'galleries' ),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/galleries/(?P<id>\d+)',
			array(
				$base + array(
					'methods'  => \WP_REST_Server::READABLE,
					'callback' => array( $this, 'gallery' ),
				),
				$base + array(
					'methods'  => \WP_REST_Server::CREATABLE,
					'callback' => array( $this, 'save_gallery' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/medi/media/(?P<id>\d+)/usage',
			$base + array(
				'methods'  => \WP_REST_Server::READABLE,
				'callback' => array( $this, 'usage' ),
			)
		);
	}

	/**
	 * Folder tree with counts. With ?type=audio (or another type) the counts
	 * cover only files of that type.
	 *
	 * @param \WP_REST_Request|null $request Request.
	 * @return \WP_REST_Response
	 */
	public function folders( $request = null ) {
		$type   = $request instanceof \WP_REST_Request ? (string) $request->get_param( 'type' ) : '';
		$type   = in_array( $type, Library::TYPES, true ) ? $type : 'all';
		$terms  = $this->folders->all();
		$counts = $this->folders->counts( Library::mime_prefixes( $type ) );
		if ( null !== $counts ) {
			foreach ( $terms as $i => $term ) {
				$term          = (array) $term;
				$term['count'] = isset( $counts[ (int) $term['term_id'] ] ) ? $counts[ (int) $term['term_id'] ] : 0;
				$terms[ $i ]   = $term;
			}
		}
		$count = static function ( $folder ) use ( $type ) {
			$query = new \WP_Query(
				Library::query_args(
					Library::args(
						array(
							'folder' => $folder,
							'type'   => $type,
						)
					)
				) + array(
					'fields'                 => 'ids',
					'posts_per_page'         => 1,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			return (int) $query->found_posts;
		};
		return rest_ensure_response(
			array(
				'tree'    => Folders::tree( $terms ),
				'total'   => $count( 0 ),
				'unfiled' => $count( Library::UNFILED ),
			)
		);
	}

	/**
	 * Create a folder.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_folder( $request ) {
		$id = $this->folders->create( (string) $request->get_param( 'name' ), (int) $request->get_param( 'parent' ) );
		return is_wp_error( $id ) ? $id : rest_ensure_response( array( 'id' => $id ) );
	}

	/**
	 * Rename or move a folder.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_folder( $request ) {
		$name   = $request->has_param( 'name' ) ? (string) $request->get_param( 'name' ) : null;
		$parent = $request->has_param( 'parent' ) ? (int) $request->get_param( 'parent' ) : null;
		$result = $this->folders->update( (int) $request['id'], $name, $parent );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Delete a folder (files stay).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_folder( $request ) {
		$result = $this->folders->delete( (int) $request['id'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * A page of media.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function media( $request ) {
		return rest_ensure_response( $this->library->page( $request->get_params() ) );
	}

	/**
	 * Move files into a folder. Only files the user may edit are changed.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function assign( $request ) {
		$folder = (int) $request->get_param( 'folder' );
		if ( $folder > 0 && ! term_exists( $folder, Folders::TAXONOMY ) ) {
			return new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$ids = array();
		foreach ( (array) $request->get_param( 'ids' ) as $id ) {
			$id = (int) $id;
			if ( $id > 0 && 'attachment' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
				$ids[] = $id;
			}
		}
		return rest_ensure_response( array( 'moved' => $this->folders->assign( array_slice( array_unique( $ids ), 0, 500 ), $folder ) ) );
	}

	/**
	 * Save title, alt text, caption and description.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save( $request ) {
		$id = (int) $request['id'];
		if ( 'attachment' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return new \WP_Error( 'w87_medi_forbidden', __( 'You cannot edit this file.', 'w87-core' ), array( 'status' => 403 ) );
		}
		$fields = array();
		foreach ( array( 'title', 'alt', 'caption', 'description', 'artist', 'album', 'genre', 'poster' ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$fields[ $key ] = (string) $request->get_param( $key );
			}
		}
		$result = $this->library->save( $id, $fields );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $this->library->item( get_post( $id ) ) );
	}

	/**
	 * Where a file is used.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function usage( $request ) {
		$id = (int) $request['id'];
		if ( 'attachment' !== get_post_type( $id ) || ! current_user_can( 'read_post', $id ) ) {
			return new \WP_Error( 'w87_medi_forbidden', __( 'You cannot view this file.', 'w87-core' ), array( 'status' => 403 ) );
		}
		return rest_ensure_response( array( 'usage' => $this->library->usage( $id ) ) );
	}

	/**
	 * Every folder that holds audio, as playlists.
	 *
	 * @return \WP_REST_Response
	 */
	public function playlists() {
		return rest_ensure_response(
			array(
				'playlists' => $this->playlists->all(),
				'canSite'   => current_user_can( 'manage_options' ),
			)
		);
	}

	/**
	 * One playlist with its tracks.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function playlist( $request ) {
		$result = $this->playlists->one( (int) $request['id'], $this->library );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Save a playlist's order and settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_playlist( $request ) {
		$data = array();
		foreach ( array( 'order', 'sort', 'autoplay', 'subfolders', 'remove', 'site' ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$data[ $key ] = $request->get_param( $key );
			}
		}
		foreach ( array( 'autoplay', 'subfolders', 'site' ) as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$data[ $key ] = rest_sanitize_boolean( $data[ $key ] );
			}
		}
		$result = $this->playlists->save( (int) $request['id'], $data );
		return is_wp_error( $result ) ? $result : $this->playlist( $request );
	}

	/**
	 * Every folder that holds photos or videos, as galleries.
	 *
	 * @return \WP_REST_Response
	 */
	public function galleries() {
		return rest_ensure_response( array( 'galleries' => $this->galleries->all() ) );
	}

	/**
	 * One gallery with its items.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function gallery( $request ) {
		$result = $this->galleries->one( (int) $request['id'], $this->library );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * Save a gallery's order and settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_gallery( $request ) {
		$data = array();
		foreach ( array( 'order', 'sort', 'layout', 'columns', 'mode', 'captions', 'subfolders', 'remove' ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$data[ $key ] = $request->get_param( $key );
			}
		}
		foreach ( array( 'captions', 'subfolders' ) as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$data[ $key ] = rest_sanitize_boolean( $data[ $key ] );
			}
		}
		$result = $this->galleries->save( (int) $request['id'], $data );
		return is_wp_error( $result ) ? $result : $this->gallery( $request );
	}
}
