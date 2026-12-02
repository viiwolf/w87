<?php
/**
 * W87 Medi galleries: a photo and video gallery is a Medi folder.
 *
 * @package W87Core
 */

namespace W87\Core\Medi;

defined( 'ABSPATH' ) || exit;

/**
 * Like playlists, there is no separate gallery store. A gallery is a Medi
 * folder; its items are the images and videos in it. The only extra data is a
 * settings record on the folder (order, sort, layout, columns, viewer mode,
 * captions, sub-folders), kept as term meta.
 *
 * Lumi reads galleries through one filter, so Lumi keeps working on its own:
 * w87_medi_gallery ( null, $folder ) returns array( 'ids', 'layout', 'columns',
 * 'mode', 'captions', 'name' ) or null.
 */
final class Galleries {

	const META      = 'w87_gallery';
	const LAYOUTS   = array( 'grid', 'masonry' );
	const MODES     = array( '', 'studio', 'minimal' );
	const MAX_ITEMS = 300;

	/**
	 * Folders.
	 *
	 * @var Folders
	 */
	private $folders;

	/**
	 * Constructor.
	 *
	 * @param Folders $folders Folders.
	 */
	public function __construct( Folders $folders ) {
		$this->folders = $folders;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'w87_medi_gallery', array( $this, 'for_viewer' ), 10, 2 );
	}

	/**
	 * Clean a stored or submitted settings record. Pure.
	 *
	 * @param mixed $raw Raw settings.
	 * @return array{order:int[],sort:string,layout:string,columns:int,mode:string,captions:bool,subfolders:bool,updated:int}
	 */
	public static function settings( $raw ) {
		$raw  = is_array( $raw ) ? $raw : array();
		$base = Playlists::settings( $raw );
		return array(
			'order'      => array_slice( $base['order'], 0, self::MAX_ITEMS ),
			'sort'       => $base['sort'],
			'layout'     => isset( $raw['layout'] ) && in_array( $raw['layout'], self::LAYOUTS, true ) ? $raw['layout'] : 'grid',
			'columns'    => isset( $raw['columns'] ) ? max( 2, min( 6, (int) $raw['columns'] ) ) : 3,
			'mode'       => isset( $raw['mode'] ) && in_array( $raw['mode'], self::MODES, true ) ? $raw['mode'] : '',
			'captions'   => isset( $raw['captions'] ) ? (bool) $raw['captions'] : true,
			'subfolders' => $base['subfolders'],
			'updated'    => $base['updated'],
		);
	}

	/**
	 * "18 items · 14 photos · 4 videos". Pure.
	 *
	 * @param int $photos Photos.
	 * @param int $videos Videos.
	 * @return string
	 */
	public static function count_label( $photos, $videos ) {
		$parts = array();
		if ( $photos ) {
			/* translators: %d: number of photos */
			$parts[] = sprintf( _n( '%d photo', '%d photos', $photos, 'w87-core' ), $photos );
		}
		if ( $videos ) {
			/* translators: %d: number of videos */
			$parts[] = sprintf( _n( '%d video', '%d videos', $videos, 'w87-core' ), $videos );
		}
		return implode( ' · ', $parts );
	}

	/**
	 * Settings stored on a folder.
	 *
	 * @param int $folder Folder ID.
	 * @return array
	 */
	public function get( $folder ) {
		return self::settings( get_term_meta( (int) $folder, self::META, true ) );
	}

	/**
	 * Resolve a folder from an ID or a slug.
	 *
	 * @param int|string $folder ID or slug.
	 * @return \WP_Term|null
	 */
	public function folder( $folder ) {
		if ( is_numeric( $folder ) && (int) $folder > 0 ) {
			$term = get_term( (int) $folder, Folders::TAXONOMY );
		} else {
			$term = get_term_by( 'slug', sanitize_title( (string) $folder ), Folders::TAXONOMY );
		}
		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * Images and videos in a folder, unordered.
	 *
	 * @param int  $folder     Folder ID.
	 * @param bool $subfolders Include sub-folders.
	 * @return array<int,array{id:int,title:string,date:string,kind:string}>
	 */
	public function rows( $folder, $subfolders ) {
		$query = new \WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => array( 'image', 'video' ),
				'posts_per_page'         => self::MAX_ITEMS,
				'orderby'                => 'date',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy'         => Folders::TAXONOMY,
						'terms'            => array( (int) $folder ),
						'include_children' => (bool) $subfolders,
					),
				),
			)
		);
		$rows  = array();
		foreach ( $query->posts as $post ) {
			$rows[] = array(
				'id'    => (int) $post->ID,
				'title' => (string) get_the_title( $post ),
				'date'  => (string) $post->post_date,
				'kind'  => (string) strtok( (string) $post->post_mime_type, '/' ),
			);
		}
		return $rows;
	}

	/**
	 * Item IDs of a gallery in display order.
	 *
	 * @param int $folder Folder ID.
	 * @return int[]
	 */
	public function ids( $folder ) {
		$set = $this->get( $folder );
		return Playlists::arrange( $this->rows( $folder, $set['subfolders'] ), $set['order'], $set['sort'] );
	}

	/**
	 * Every folder that holds photos or videos, as galleries.
	 *
	 * @return array<int,array>
	 */
	public function all() {
		$terms = $this->folders->all();
		$out   = array();
		foreach ( $terms as $term ) {
			$set  = $this->get( $term->term_id );
			$rows = $this->rows( $term->term_id, $set['subfolders'] );
			if ( $rows ) {
				$out[] = $this->summary( $term, $rows, $terms );
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcasecmp( $a['path'], $b['path'] );
			}
		);
		return $out;
	}

	/**
	 * Short description of one gallery.
	 *
	 * @param \WP_Term $term  Folder.
	 * @param array    $rows  Its items from rows().
	 * @param array    $terms All folders (for the path).
	 * @return array
	 */
	private function summary( $term, array $rows, array $terms ) {
		$videos = count(
			array_filter(
				$rows,
				static function ( $row ) {
					return 'video' === $row['kind'];
				}
			)
		);
		$photos = count( $rows ) - $videos;
		return array(
			'id'     => (int) $term->term_id,
			'name'   => (string) $term->name,
			'slug'   => (string) $term->slug,
			'path'   => Playlists::path( $terms, $term->term_id ),
			'count'  => count( $rows ),
			'photos' => $photos,
			'videos' => $videos,
			'label'  => self::count_label( $photos, $videos ),
		);
	}

	/**
	 * One gallery with its settings and items.
	 *
	 * @param int     $folder  Folder ID.
	 * @param Library $library Library, for item details.
	 * @return array|\WP_Error
	 */
	public function one( $folder, Library $library ) {
		$term = $this->folder( (int) $folder );
		if ( ! $term ) {
			return new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$set   = $this->get( $term->term_id );
		$rows  = $this->rows( $term->term_id, $set['subfolders'] );
		$items = array();
		foreach ( Playlists::arrange( $rows, $set['order'], $set['sort'] ) as $id ) {
			$post = get_post( $id );
			if ( $post ) {
				$items[] = $library->item( $post );
			}
		}
		$out            = $this->summary( $term, $rows, $this->folders->all() ) + array(
			'settings'  => $set,
			'items'     => $items,
			'shortcode' => '[w87_lumi folder="' . $term->slug . '"]',
		);
		$out['updated'] = $set['updated'] ? wp_date( get_option( 'date_format' ), $set['updated'] ) : '';
		return $out;
	}

	/**
	 * Save a gallery's settings, and optionally take items out of it.
	 *
	 * @param int   $folder Folder ID.
	 * @param array $data   order, sort, layout, columns, mode, captions, subfolders, remove.
	 * @return true|\WP_Error
	 */
	public function save( $folder, array $data ) {
		$term = $this->folder( (int) $folder );
		if ( ! $term ) {
			return new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$set = $this->get( $term->term_id );
		foreach ( array( 'order', 'sort', 'layout', 'columns', 'mode', 'captions', 'subfolders' ) as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				$set[ $key ] = $data[ $key ];
			}
		}
		if ( ! empty( $data['remove'] ) ) {
			foreach ( (array) $data['remove'] as $id ) {
				$id = (int) $id;
				if ( $id > 0 && 'attachment' === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
					wp_remove_object_terms( $id, (int) $term->term_id, Folders::TAXONOMY );
				}
			}
		}
		$set['updated'] = time();
		update_term_meta( $term->term_id, self::META, self::settings( $set ) );
		return true;
	}

	/**
	 * Filter for Lumi: a gallery by folder ID or slug.
	 *
	 * @param mixed      $value  Earlier value (null).
	 * @param int|string $folder Folder ID or slug.
	 * @return array{ids:int[],layout:string,columns:int,mode:string,captions:bool,name:string}|mixed
	 */
	public function for_viewer( $value, $folder ) {
		$term = $this->folder( $folder );
		if ( ! $term ) {
			return $value;
		}
		$set = $this->get( $term->term_id );
		return array(
			'ids'      => $this->ids( $term->term_id ),
			'layout'   => $set['layout'],
			'columns'  => $set['columns'],
			'mode'     => $set['mode'],
			'captions' => $set['captions'],
			'name'     => (string) $term->name,
		);
	}
}
