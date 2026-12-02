<?php
/**
 * W87 Medi media folders.
 *
 * @package W87Core
 */

namespace W87\Core\Medi;

defined( 'ABSPATH' ) || exit;

/**
 * Virtual folders for the Media Library, stored as a hierarchical taxonomy on
 * attachments. A folder is only a label: creating, renaming, moving or deleting
 * one never moves a file, changes a file name or changes a URL.
 */
final class Folders {

	const TAXONOMY = 'w87_media_folder';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the taxonomy. Hidden from the standard screens; Medi draws its own.
	 *
	 * @return void
	 */
	public static function register() {
		register_taxonomy(
			self::TAXONOMY,
			'attachment',
			array(
				'labels'                => array(
					'name'          => __( 'Media folders', 'w87-core' ),
					'singular_name' => __( 'Media folder', 'w87-core' ),
				),
				'hierarchical'          => true,
				'public'                => false,
				'show_ui'               => false,
				'show_in_rest'          => false,
				'rewrite'               => false,
				'query_var'             => false,
				// Attachments have the status "inherit", which the default counter skips.
				'update_count_callback' => '_update_generic_term_count',
				'capabilities'          => array(
					'manage_terms' => 'upload_files',
					'edit_terms'   => 'upload_files',
					'delete_terms' => 'upload_files',
					'assign_terms' => 'upload_files',
				),
			)
		);
	}

	/**
	 * Build a nested tree from flat terms. Each node's "total" includes its
	 * sub-folders. Orphans (parent missing) go to the top. Pure.
	 *
	 * @param array $terms Terms as arrays or objects with term_id, name, parent and count.
	 * @return array<int,array{id:int,name:string,parent:int,count:int,total:int,children:array}>
	 */
	public static function tree( array $terms ) {
		$nodes = array();
		foreach ( $terms as $term ) {
			$term         = (array) $term;
			$id           = (int) $term['term_id'];
			$nodes[ $id ] = array(
				'id'       => $id,
				'name'     => (string) $term['name'],
				'parent'   => (int) $term['parent'],
				'count'    => (int) $term['count'],
				'total'    => 0,
				'children' => array(),
			);
		}
		$children = array();
		$roots    = array();
		foreach ( $nodes as $id => $node ) {
			if ( $node['parent'] && isset( $nodes[ $node['parent'] ] ) && $node['parent'] !== $id ) {
				$children[ $node['parent'] ][] = $id;
			} else {
				$roots[] = $id;
			}
		}
		// Folders caught in a parent loop (damaged data) have no root: promote
		// one of each loop so nothing disappears from the tree.
		$reached = array();
		$walk    = static function ( $id ) use ( &$walk, &$reached, $children ) {
			if ( isset( $reached[ $id ] ) ) {
				return;
			}
			$reached[ $id ] = true;
			foreach ( isset( $children[ $id ] ) ? $children[ $id ] : array() as $child ) {
				$walk( $child );
			}
		};
		foreach ( $roots as $id ) {
			$walk( $id );
		}
		foreach ( array_keys( $nodes ) as $id ) {
			if ( ! isset( $reached[ $id ] ) ) {
				$roots[] = $id;
				$walk( $id );
			}
		}
		$build = static function ( $id, $seen ) use ( &$build, &$nodes, $children ) {
			$node        = $nodes[ $id ];
			$total       = $node['count'];
			$seen[ $id ] = true;
			foreach ( isset( $children[ $id ] ) ? $children[ $id ] : array() as $child ) {
				if ( isset( $seen[ $child ] ) ) {
					continue; // Guard against loops in damaged data.
				}
				$sub                = $build( $child, $seen );
				$total             += $sub['total'];
				$node['children'][] = $sub;
			}
			usort(
				$node['children'],
				static function ( $a, $b ) {
					return strcasecmp( $a['name'], $b['name'] );
				}
			);
			$node['total'] = $total;
			return $node;
		};
		$out   = array();
		foreach ( $roots as $id ) {
			$out[] = $build( $id, array() );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return $out;
	}

	/**
	 * IDs of a folder and every folder below it. Pure.
	 *
	 * @param array $terms Flat terms (term_id, parent).
	 * @param int   $id    Folder ID.
	 * @return int[]
	 */
	public static function descendants( array $terms, $id ) {
		$by_parent = array();
		foreach ( $terms as $term ) {
			$term                                 = (array) $term;
			$by_parent[ (int) $term['parent'] ][] = (int) $term['term_id'];
		}
		$out   = array( (int) $id );
		$queue = array( (int) $id );
		while ( $queue ) {
			$current = array_shift( $queue );
			foreach ( isset( $by_parent[ $current ] ) ? $by_parent[ $current ] : array() as $child ) {
				if ( ! in_array( $child, $out, true ) ) {
					$out[]   = $child;
					$queue[] = $child;
				}
			}
		}
		return $out;
	}

	/**
	 * Clean a folder name. Returns '' when nothing usable is left. Pure.
	 *
	 * @param mixed $name Raw name.
	 * @return string
	 */
	public static function clean_name( $name ) {
		$name = is_string( $name ) ? trim( wp_strip_all_tags( $name ) ) : '';
		$name = preg_replace( '/\s+/', ' ', $name );
		return function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 80 ) : substr( $name, 0, 80 );
	}

	/**
	 * All folder terms.
	 *
	 * @return \WP_Term[]
	 */
	public function all() {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
			)
		);
		return is_array( $terms ) ? $terms : array();
	}

	/**
	 * Files per folder for some MIME types (direct, not including subfolders),
	 * or null when every type counts and the stored term counts are right.
	 *
	 * @param string[]|null $prefixes MIME prefixes such as 'audio'.
	 * @return array<int,int>|null
	 */
	public function counts( $prefixes ) {
		global $wpdb;
		if ( null === $prefixes ) {
			return null;
		}
		$likes = array();
		foreach ( $prefixes as $prefix ) {
			$likes[] = $wpdb->esc_like( $prefix . '/' ) . '%';
		}
		$where = implode( ' OR ', array_fill( 0, count( $likes ), 'p.post_mime_type LIKE %s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders are built above.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tt.term_id, COUNT(DISTINCT p.ID) AS n FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id WHERE tt.taxonomy = %s AND p.post_type = 'attachment' AND p.post_status = 'inherit' AND ( $where ) GROUP BY tt.term_id", array_merge( array( self::TAXONOMY ), $likes ) ) );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row->term_id ] = (int) $row->n;
		}
		return $out;
	}

	/**
	 * Create a folder.
	 *
	 * @param string $name   Name.
	 * @param int    $parent_id Parent folder ID (0 for top level).
	 * @return int|\WP_Error Term ID.
	 */
	public function create( $name, $parent_id = 0 ) {
		$name = self::clean_name( $name );
		if ( '' === $name ) {
			return new \WP_Error( 'w87_medi_name', __( 'Give the folder a name.', 'w87-core' ), array( 'status' => 400 ) );
		}
		$parent_id = (int) $parent_id;
		if ( $parent_id && ! term_exists( $parent_id, self::TAXONOMY ) ) {
			return new \WP_Error( 'w87_medi_parent', __( 'That parent folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$result = wp_insert_term(
			$name,
			self::TAXONOMY,
			array(
				'parent' => $parent_id,
				'slug'   => sanitize_title( $name ) . '-' . wp_generate_password( 4, false, false ),
			)
		);
		return is_wp_error( $result ) ? $result : (int) $result['term_id'];
	}

	/**
	 * Rename or move a folder. Moving under itself or a sub-folder is refused.
	 *
	 * @param int         $id     Folder ID.
	 * @param string|null $name   New name, or null to keep.
	 * @param int|null    $parent_id New parent, or null to keep.
	 * @return true|\WP_Error
	 */
	public function update( $id, $name = null, $parent_id = null ) {
		$id = (int) $id;
		if ( ! term_exists( $id, self::TAXONOMY ) ) {
			return new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$args = array();
		if ( null !== $name ) {
			$name = self::clean_name( $name );
			if ( '' === $name ) {
				return new \WP_Error( 'w87_medi_name', __( 'Give the folder a name.', 'w87-core' ), array( 'status' => 400 ) );
			}
			$args['name'] = $name;
		}
		if ( null !== $parent_id ) {
			$parent_id = (int) $parent_id;
			if ( in_array( $parent_id, self::descendants( $this->all(), $id ), true ) ) {
				return new \WP_Error( 'w87_medi_loop', __( 'A folder cannot go inside itself.', 'w87-core' ), array( 'status' => 400 ) );
			}
			$args['parent'] = $parent_id;
		}
		$result = wp_update_term( $id, self::TAXONOMY, $args );
		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Delete a folder. Its files stay in the Media Library; its sub-folders move
	 * up one level (WordPress does this for hierarchical terms).
	 *
	 * @param int $id Folder ID.
	 * @return true|\WP_Error
	 */
	public function delete( $id ) {
		$result = wp_delete_term( (int) $id, self::TAXONOMY );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return $result ? true : new \WP_Error( 'w87_medi_missing', __( 'That folder no longer exists.', 'w87-core' ), array( 'status' => 404 ) );
	}

	/**
	 * Put attachments into one folder (or no folder with 0). Labels only.
	 *
	 * @param int[] $ids    Attachment IDs the caller may edit.
	 * @param int   $folder Folder ID, 0 to remove from every folder.
	 * @return int Number of attachments changed.
	 */
	public function assign( array $ids, $folder ) {
		$folder = (int) $folder;
		$done   = 0;
		foreach ( $ids as $id ) {
			$result = wp_set_object_terms( (int) $id, $folder ? array( $folder ) : array(), self::TAXONOMY, false );
			if ( ! is_wp_error( $result ) ) {
				++$done;
			}
		}
		return $done;
	}
}
