<?php
/**
 * W87 Tema headers, footers and global sections. All of it is native
 * WordPress: headers and footers are template parts, global sections are
 * Tema's global patterns plus the site's own synced patterns. Tema adds
 * presets, preview and undo on top; it has no storage of its own.
 *
 * @package W87Core
 */

namespace W87\Core\Tema;

defined( 'ABSPATH' ) || exit;

/**
 * Headers, footers and global sections.
 */
class Sections {

	const AREAS = array( 'header', 'footer' );

	/**
	 * Template parts a site kit may set: the header, the footer and the
	 * body of a single post ("post", used by Tema's single template).
	 */
	const KIT_AREAS = array( 'header', 'footer', 'post' );

	/**
	 * Title of a template part.
	 *
	 * @param string $area Area.
	 * @return string
	 */
	public static function title( $area ) {
		$titles = array(
			'header' => __( 'Header', 'w87-core' ),
			'footer' => __( 'Footer', 'w87-core' ),
			'post'   => __( 'Post', 'w87-core' ),
		);
		return isset( $titles[ $area ] ) ? $titles[ $area ] : ucfirst( (string) $area );
	}

	/**
	 * Taxonomy area of a template part.
	 *
	 * @param string $area Area.
	 * @return string
	 */
	private static function tax_area( $area ) {
		return in_array( $area, self::AREAS, true ) ? $area : 'uncategorized';
	}

	/**
	 * Header or footer presets: Tema patterns made for that template part. Pure.
	 *
	 * @param array  $patterns From Library::patterns().
	 * @param string $area     header or footer.
	 * @return array
	 */
	public static function presets( array $patterns, $area ) {
		return array_filter(
			$patterns,
			static function ( $p ) use ( $area ) {
				return in_array( 'core/template-part/' . $area, $p['blocktypes'], true );
			}
		);
	}

	/**
	 * Patterns that are section-level, not header/footer presets. Pure.
	 *
	 * @param array $patterns From Library::patterns().
	 * @return array
	 */
	public static function not_parts( array $patterns ) {
		return array_filter(
			$patterns,
			static function ( $p ) {
				foreach ( $p['blocktypes'] as $type ) {
					if ( 0 === strpos( $type, 'core/template-part/' ) ) {
						return false;
					}
				}
				return true;
			}
		);
	}

	/**
	 * The site's saved copy of a Tema template part, if it was changed.
	 *
	 * @param string $area header or footer.
	 * @return \WP_Post|null
	 */
	public static function custom_part( $area ) {
		$posts = get_posts(
			array(
				'post_type'   => 'wp_template_part',
				'post_status' => array( 'publish', 'draft' ),
				'name'        => $area,
				'numberposts' => 1,
				'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => Library::site_theme(),
					),
				),
			)
		);
		return $posts ? $posts[0] : null;
	}

	/**
	 * State of a header or footer for the screen.
	 *
	 * @param string $area header or footer.
	 * @return array{custom:bool,modified:int,preset:string}
	 */
	public static function part_state( $area ) {
		$post = self::custom_part( $area );
		return array(
			'custom'   => (bool) $post,
			'modified' => $post ? (int) strtotime( $post->post_modified_gmt . ' UTC' ) : 0,
			'preset'   => $post ? (string) get_post_meta( $post->ID, '_w87_tema_preset', true ) : '',
		);
	}

	/**
	 * Templates in the Tema theme folder that use a template part. Real data
	 * for the "Used in" count.
	 *
	 * @param string $area header or footer.
	 * @return string[] Template slugs.
	 */
	public static function used_in( $area ) {
		$dir = Library::dir();
		$out = array();
		if ( '' === $dir ) {
			return $out;
		}
		foreach ( (array) glob( $dir . 'templates/*.html' ) as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
			if ( false !== strpos( (string) file_get_contents( $file ), '"slug":"' . $area . '"' ) ) {
				$out[] = basename( $file, '.html' );
			}
		}
		return $out;
	}

	/**
	 * Use a preset as the site's header or footer. It is saved as the
	 * template part, exactly as the Site Editor saves it, so it stays
	 * editable there. The previous version is a restore point.
	 *
	 * @param string $area   header or footer.
	 * @param string $preset Pattern slug.
	 * @return true|\WP_Error
	 */
	public static function assign( $area, $preset ) {
		if ( ! in_array( $area, self::AREAS, true ) ) {
			return new \WP_Error( 'w87_tema_part', __( 'Only the header and footer can be assigned here.', 'w87-core' ) );
		}
		$presets = self::presets( Library::patterns(), $area );
		if ( ! isset( $presets[ $preset ] ) ) {
			return new \WP_Error( 'w87_tema_part', __( 'That preset was not found in W87 Tema.', 'w87-core' ) );
		}
		return self::set_part(
			$area,
			Library::pattern_content( $preset ),
			$preset,
			/* translators: 1: Header or Footer, 2: preset name. */
			sprintf( __( '%1$s set to %2$s', 'w87-core' ), 'header' === $area ? __( 'Header', 'w87-core' ) : __( 'Footer', 'w87-core' ), $presets[ $preset ]['title'] )
		);
	}

	/**
	 * Save a header or footer as the site's template part, with a restore point.
	 *
	 * @param string $area    header or footer.
	 * @param string $content Block markup.
	 * @param string $preset  What it came from (a pattern slug or kit:slug).
	 * @param string $label   Restore point label.
	 * @return true|\WP_Error
	 */
	public static function set_part( $area, $content, $preset, $label ) {
		if ( ! in_array( $area, self::KIT_AREAS, true ) || '' === trim( (string) $content ) ) {
			return new \WP_Error( 'w87_tema_part', __( 'Only the header and footer can be assigned here.', 'w87-core' ) );
		}
		$post = self::custom_part( $area );
		Recovery::record(
			'part',
			$label,
			array(
				'area'    => $area,
				'post'    => $post ? (int) $post->ID : 0,
				'content' => $post ? $post->post_content : null,
				'preset'  => $post ? (string) get_post_meta( $post->ID, '_w87_tema_preset', true ) : '',
				'by'      => (string) $preset,
			)
		);
		if ( $post ) {
			$id = wp_update_post(
				array(
					'ID'           => $post->ID,
					'post_content' => wp_slash( $content ),
				),
				true
			);
		} else {
			$id = wp_insert_post(
				array(
					'post_type'    => 'wp_template_part',
					'post_status'  => 'publish',
					'post_name'    => $area,
					'post_title'   => self::title( $area ),
					'post_content' => wp_slash( $content ),
					'tax_input'    => array(
						'wp_theme'              => array( Library::site_theme() ),
						'wp_template_part_area' => array( self::tax_area( $area ) ),
					),
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				// tax_input needs a user who can assign terms; set them directly too.
				wp_set_object_terms( $id, Library::site_theme(), 'wp_theme' );
				wp_set_object_terms( $id, self::tax_area( $area ), 'wp_template_part_area' );
			}
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_w87_tema_preset', $preset );
		return true;
	}

	/**
	 * Put a header or footer back to what it was before an assign.
	 *
	 * @param array $u Undo data.
	 * @return true|\WP_Error
	 */
	public static function undo_assign( array $u ) {
		$area = isset( $u['area'] ) ? (string) $u['area'] : '';
		$post = self::custom_part( $area );
		if ( null === $u['content'] ) {
			// Before the assign the theme's own file was used: remove the copy.
			if ( $post ) {
				wp_delete_post( $post->ID, true );
			}
			return true;
		}
		if ( ! $post ) {
			// The copy was removed (a reset): create it again.
			$id = wp_insert_post(
				array(
					'post_type'    => 'wp_template_part',
					'post_status'  => 'publish',
					'post_name'    => $area,
					'post_title'   => self::title( $area ),
					'post_content' => wp_slash( (string) $u['content'] ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			wp_set_object_terms( $id, Library::site_theme(), 'wp_theme' );
			wp_set_object_terms( $id, self::tax_area( $area ), 'wp_template_part_area' );
			update_post_meta( $id, '_w87_tema_preset', (string) $u['preset'] );
			return true;
		}
		wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( (string) $u['content'] ),
			)
		);
		update_post_meta( $post->ID, '_w87_tema_preset', (string) $u['preset'] );
		return true;
	}

	/**
	 * Reset a header or footer to the theme's own file.
	 *
	 * @param string $area header or footer.
	 * @return true|\WP_Error
	 */
	public static function reset( $area ) {
		$post = self::custom_part( $area );
		if ( ! $post ) {
			return new \WP_Error( 'w87_tema_part', __( 'This already uses W87 Tema\'s original version.', 'w87-core' ) );
		}
		Recovery::record(
			'part',
			/* translators: %s: Header or Footer. */
			sprintf( __( '%s reset to the Tema original', 'w87-core' ), 'header' === $area ? __( 'Header', 'w87-core' ) : __( 'Footer', 'w87-core' ) ),
			array(
				'area'    => $area,
				'post'    => (int) $post->ID,
				'content' => $post->post_content,
				'preset'  => (string) get_post_meta( $post->ID, '_w87_tema_preset', true ),
				'restore' => true,
			)
		);
		wp_delete_post( $post->ID, true );
		return true;
	}

	/**
	 * The site's own synced patterns (reusable blocks): real global sections.
	 *
	 * @return \WP_Post[]
	 */
	public static function synced() {
		return get_posts(
			array(
				'post_type'   => 'wp_block',
				'post_status' => 'publish',
				'numberposts' => 50,
				'orderby'     => 'modified',
			)
		);
	}

	/**
	 * Save a Tema section as one of the site's synced patterns, so it can be
	 * placed on many pages and edited once. Opens in the native editor.
	 *
	 * @param string $slug Pattern slug.
	 * @return int|\WP_Error New post ID.
	 */
	public static function make_synced( $slug ) {
		$all = Library::patterns();
		if ( ! isset( $all[ $slug ] ) ) {
			return new \WP_Error( 'w87_tema_pattern', __( 'That pattern was not found in W87 Tema.', 'w87-core' ) );
		}
		return wp_insert_post(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => $all[ $slug ]['title'],
				'post_content' => wp_slash( Library::pattern_content( $slug ) ),
			),
			true
		);
	}

	/**
	 * Published pages and posts that place a synced pattern. Real data for
	 * the "Used on" line.
	 *
	 * @param int $id wp_block post ID.
	 * @return int
	 */
	public static function usage( $id ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( '"ref":' . (int) $id . '}' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Small count on the admin screen.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ('revision','wp_block') AND post_content LIKE %s", $like ) );
	}

	/**
	 * Site Editor link for a Tema template or part (works when Tema is active).
	 *
	 * @param string $type wp_template or wp_template_part.
	 * @param string $slug Slug.
	 * @return string
	 */
	public static function editor_url( $type, $slug ) {
		return add_query_arg(
			array(
				'postType' => $type,
				'postId'   => rawurlencode( Library::site_theme() . '//' . $slug ),
				'canvas'   => 'edit',
			),
			admin_url( 'site-editor.php' )
		);
	}
}
