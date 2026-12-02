<?php
/**
 * W87 Medi playlists: an audio playlist is a Medi folder.
 *
 * @package W87Core
 */

namespace W87\Core\Medi;

defined( 'ABSPATH' ) || exit;

/**
 * There is no separate playlist store. A playlist is a Medi folder; its tracks
 * are the audio files in that folder. The only extra data is a small settings
 * record on the folder (track order, sort, autoplay, sub-folders), kept as term
 * meta so it moves, renames and deletes with the folder.
 *
 * Sona reads playlists through two filters, so Sona keeps working on its own:
 * - w87_medi_playlist ( null, $folder ) returns array( 'ids', 'autoplay', 'name' ) or null.
 * - w87_sona_site_playlist ( null ) returns the same for the site player, or null
 *   when no folder is chosen, in which case Sona uses its own track list.
 */
final class Playlists {

	const META       = 'w87_playlist';
	const SITE       = 'w87_medi_site_playlist';
	const SORTS      = array( 'manual', 'newest', 'oldest', 'title' );
	const MAX_TRACKS = 300;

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
		add_filter( 'w87_medi_playlist', array( $this, 'for_player' ), 10, 2 );
		add_filter( 'w87_sona_site_playlist', array( $this, 'for_site_player' ) );
		add_action( 'delete_' . Folders::TAXONOMY, array( $this, 'forget_site' ) );
	}

	/**
	 * Clean a stored or submitted settings record. Pure.
	 *
	 * @param mixed $raw Raw settings.
	 * @return array{order:int[],sort:string,autoplay:bool,subfolders:bool,updated:int}
	 */
	public static function settings( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$order = isset( $raw['order'] ) ? (array) $raw['order'] : array();
		$clean = array();
		foreach ( $order as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$clean[ $id ] = $id;
			}
		}
		$order = array_values( $clean );
		return array(
			'order'      => array_slice( $order, 0, self::MAX_TRACKS ),
			'sort'       => isset( $raw['sort'] ) && in_array( $raw['sort'], self::SORTS, true ) ? $raw['sort'] : 'manual',
			'autoplay'   => isset( $raw['autoplay'] ) ? (bool) $raw['autoplay'] : true,
			'subfolders' => isset( $raw['subfolders'] ) ? (bool) $raw['subfolders'] : false,
			'updated'    => isset( $raw['updated'] ) ? max( 0, (int) $raw['updated'] ) : 0,
		);
	}

	/**
	 * Put tracks in play order. Pure.
	 *
	 * Manual: the saved order first (tracks no longer in the folder drop out),
	 * then tracks added since, oldest first, so new uploads land at the end.
	 *
	 * @param array  $rows  Tracks as arrays with id, title and date (Y-m-d H:i:s).
	 * @param int[]  $order Saved order.
	 * @param string $sort  One of SORTS.
	 * @return int[]
	 */
	public static function arrange( array $rows, array $order, $sort ) {
		$by_date = static function ( $a, $b ) {
			$c = strcmp( (string) $a['date'], (string) $b['date'] );
			return 0 !== $c ? $c : (int) $a['id'] - (int) $b['id'];
		};
		if ( 'title' === $sort ) {
			usort(
				$rows,
				static function ( $a, $b ) use ( $by_date ) {
					$c = strcasecmp( (string) $a['title'], (string) $b['title'] );
					return 0 !== $c ? $c : $by_date( $a, $b );
				}
			);
			return array_map( 'intval', array_column( $rows, 'id' ) );
		}
		usort( $rows, $by_date );
		$ids = array_map( 'intval', array_column( $rows, 'id' ) );
		if ( 'newest' === $sort ) {
			return array_reverse( $ids );
		}
		if ( 'oldest' === $sort ) {
			return $ids;
		}
		$present = array_flip( $ids );
		$out     = array();
		foreach ( $order as $id ) {
			$id = (int) $id;
			if ( isset( $present[ $id ] ) && ! isset( $out[ $id ] ) ) {
				$out[ $id ] = $id;
			}
		}
		foreach ( $ids as $id ) {
			if ( ! isset( $out[ $id ] ) ) {
				$out[ $id ] = $id;
			}
		}
		return array_values( $out );
	}

	/**
	 * Total length as words: "48 min", "3 h 12 min". Pure.
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function length_label( $seconds ) {
		$minutes = (int) round( max( 0, (int) $seconds ) / 60 );
		if ( $seconds > 0 && 0 === $minutes ) {
			$minutes = 1;
		}
		$hours = intdiv( $minutes, 60 );
		$rest  = $minutes % 60;
		if ( $hours ) {
			/* translators: 1: hours, 2: minutes */
			return sprintf( __( '%1$d h %2$02d min', 'w87-core' ), $hours, $rest );
		}
		/* translators: %d: minutes */
		return sprintf( __( '%d min', 'w87-core' ), $rest );
	}

	/**
	 * A folder's path, such as "Audio / Studio Sessions". Pure.
	 *
	 * @param array $terms Flat terms (term_id, name, parent).
	 * @param int   $id    Folder ID.
	 * @return string
	 */
	public static function path( array $terms, $id ) {
		$by_id = array();
		foreach ( $terms as $term ) {
			$term                            = (array) $term;
			$by_id[ (int) $term['term_id'] ] = $term;
		}
		$names = array();
		$seen  = array();
		$id    = (int) $id;
		while ( $id && isset( $by_id[ $id ] ) && ! isset( $seen[ $id ] ) ) {
			$seen[ $id ] = true;
			array_unshift( $names, (string) $by_id[ $id ]['name'] );
			$id = (int) $by_id[ $id ]['parent'];
		}
		return implode( ' / ', $names );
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
	 * Audio files in a folder, unordered: id, title, date and length.
	 *
	 * @param int  $folder     Folder ID.
	 * @param bool $subfolders Include sub-folders.
	 * @return array<int,array{id:int,title:string,date:string,seconds:int}>
	 */
	public function rows( $folder, $subfolders ) {
		$query = new \WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'audio',
				'posts_per_page'         => self::MAX_TRACKS,
				'orderby'                => 'date',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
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
			$meta   = wp_get_attachment_metadata( $post->ID );
			$rows[] = array(
				'id'      => (int) $post->ID,
				'title'   => (string) get_the_title( $post ),
				'date'    => (string) $post->post_date,
				'seconds' => is_array( $meta ) && isset( $meta['length'] ) ? (int) $meta['length'] : 0,
			);
		}
		return $rows;
	}

	/**
	 * Track IDs of a playlist in play order.
	 *
	 * @param int $folder Folder ID.
	 * @return int[]
	 */
	public function ids( $folder ) {
		$set = $this->get( $folder );
		return self::arrange( $this->rows( $folder, $set['subfolders'] ), $set['order'], $set['sort'] );
	}

	/**
	 * Every folder that holds audio, as playlists, in folder-path order.
	 *
	 * @return array<int,array>
	 */
	public function all() {
		$terms = $this->folders->all();
		$out   = array();
		foreach ( $terms as $term ) {
			$set  = $this->get( $term->term_id );
			$rows = $this->rows( $term->term_id, $set['subfolders'] );
			if ( ! $rows ) {
				continue;
			}
			$out[] = $this->summary( $term, $rows, $terms );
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
	 * Short description of one playlist.
	 *
	 * @param \WP_Term $term  Folder.
	 * @param array    $rows  Its tracks from rows().
	 * @param array    $terms All folders (for the path).
	 * @return array
	 */
	private function summary( $term, array $rows, array $terms ) {
		$seconds = (int) array_sum( array_column( $rows, 'seconds' ) );
		return array(
			'id'      => (int) $term->term_id,
			'name'    => (string) $term->name,
			'slug'    => (string) $term->slug,
			'path'    => self::path( $terms, $term->term_id ),
			'count'   => count( $rows ),
			'seconds' => $seconds,
			'length'  => self::length_label( $seconds ),
			'site'    => (int) get_option( self::SITE, 0 ) === (int) $term->term_id,
		);
	}

	/**
	 * One playlist with its settings and tracks.
	 *
	 * @param int     $folder  Folder ID.
	 * @param Library $library Library, for track details.
	 * @return array|\WP_Error
	 */
	public function one( $folder, Library $library ) {
		$term = $this->folder( (int) $folder );
		if ( ! $term ) {
			return new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$set    = $this->get( $term->term_id );
		$rows   = $this->rows( $term->term_id, $set['subfolders'] );
		$tracks = array();
		foreach ( self::arrange( $rows, $set['order'], $set['sort'] ) as $id ) {
			$post = get_post( $id );
			if ( $post ) {
				$tracks[] = $library->item( $post );
			}
		}
		$out            = $this->summary( $term, $rows, $this->folders->all() ) + array(
			'settings'  => $set,
			'tracks'    => $tracks,
			'shortcode' => '[w87_sona folder="' . $term->slug . '"]',
		);
		$out['updated'] = $set['updated'] ? wp_date( get_option( 'date_format' ), $set['updated'] ) : '';
		return $out;
	}

	/**
	 * Save a playlist's settings, and optionally take tracks out of it.
	 *
	 * @param int   $folder Folder ID.
	 * @param array $data   order, sort, autoplay, subfolders, remove (track IDs), site (bool).
	 * @return true|\WP_Error
	 */
	public function save( $folder, array $data ) {
		$term = $this->folder( (int) $folder );
		if ( ! $term ) {
			return new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$set = $this->get( $term->term_id );
		foreach ( array( 'order', 'sort', 'autoplay', 'subfolders' ) as $key ) {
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
		if ( array_key_exists( 'site', $data ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return new \WP_Error( 'w87_medi_forbidden', __( 'Only an administrator can choose the site player playlist.', 'w87-core' ), array( 'status' => 403 ) );
			}
			$current = (int) get_option( self::SITE, 0 );
			if ( $data['site'] ) {
				update_option( self::SITE, (int) $term->term_id, false );
			} elseif ( $current === (int) $term->term_id ) {
				delete_option( self::SITE );
			}
		}
		return true;
	}

	/**
	 * Filter for Sona: a playlist by folder ID or slug.
	 *
	 * @param mixed      $value  Earlier value (null).
	 * @param int|string $folder Folder ID or slug.
	 * @return array{ids:int[],autoplay:bool,name:string}|mixed
	 */
	public function for_player( $value, $folder ) {
		$term = $this->folder( $folder );
		if ( ! $term ) {
			return $value;
		}
		return array(
			'ids'      => $this->ids( $term->term_id ),
			'autoplay' => $this->get( $term->term_id )['autoplay'],
			'name'     => (string) $term->name,
		);
	}

	/**
	 * Filter for Sona: the site player's playlist, when a folder is chosen.
	 *
	 * @param mixed $value Earlier value (null).
	 * @return array{ids:int[],autoplay:bool,name:string}|mixed
	 */
	public function for_site_player( $value ) {
		$folder = (int) get_option( self::SITE, 0 );
		return $folder ? $this->for_player( $value, $folder ) : $value;
	}

	/**
	 * A deleted folder stops being the site playlist.
	 *
	 * @param int $term_id Deleted folder.
	 * @return void
	 */
	public function forget_site( $term_id ) {
		if ( (int) get_option( self::SITE, 0 ) === (int) $term_id ) {
			delete_option( self::SITE );
		}
	}
}
