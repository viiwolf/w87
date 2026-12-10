<?php
/**
 * W87 Tema site kits: apply a kit as draft pages, publish it, undo it.
 *
 * Applying never touches live pages: the kit's pages are created as drafts
 * and its images are copied into the Media Library (and a Medi folder), so
 * they are managed in Medi like every other file. Publishing is a separate,
 * explicit step. Both are restore points in Recovery.
 *
 * @package W87Core
 */

namespace W87\Core\Tema;

use W87\Core\Medi\Folders;

defined( 'ABSPATH' ) || exit;

/**
 * Site kits.
 */
class Kits {

	const OPTION = 'w87_tema_kits';

	const META = '_w87_tema_kit';

	/**
	 * W87 Viza's page marker.
	 */
	const VIZA_META = '_w87_viza';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
		add_action( 'init', array( __CLASS__, 'new_parts' ), 20 );
	}

	/**
	 * Template parts a published kit gained in a later Tema release (such as
	 * Corporate's "post" part) are added once, when Tema or Core changes.
	 * A part this site already has, edited or not, is never replaced.
	 *
	 * @return void
	 */
	public static function new_parts() {
		$all = self::applied();
		if ( ! $all ) {
			return;
		}
		$theme = wp_get_theme( Library::THEME );
		$seen  = ( $theme->exists() ? (string) $theme->get( 'Version' ) : '' ) . '|' . W87_CORE_VERSION;
		if ( get_option( 'w87_tema_kit_parts_seen' ) === $seen ) {
			return;
		}
		update_option( 'w87_tema_kit_parts_seen', $seen, false );
		$kits = Library::kits();
		foreach ( $all as $slug => $info ) {
			if ( ! isset( $kits[ $slug ] ) || 'published' !== self::state( $slug )['state'] ) {
				continue;
			}
			$done = isset( $info['parts'] ) ? (array) $info['parts'] : array( 'header', 'footer' );
			$ids  = self::state( $slug )['pages'];
			$link = static function ( $page ) use ( $ids ) {
				return isset( $ids[ $page ] ) ? (string) get_permalink( $ids[ $page ] ) : home_url( '/' );
			};
			foreach ( $kits[ $slug ]['parts'] as $area ) {
				if ( in_array( $area, $done, true ) ) {
					continue;
				}
				$done[] = $area;
				if ( Sections::custom_part( $area ) ) {
					continue;
				}
				Sections::set_part(
					$area,
					Library::kit_part( $kits[ $slug ], $area, $link, 0 ),
					'kit:' . $slug,
					/* translators: 1: template part name, 2: kit name. */
					sprintf( __( '%1$s set to the %2$s kit', 'w87-core' ), Sections::title( $area ), $kits[ $slug ]['name'] )
				);
			}
			$all[ $slug ]['parts'] = $done;
		}
		update_option( self::OPTION, $all, false );
	}

	/**
	 * Whether kit page content is in the W87 Viza format. Pure.
	 *
	 * @param string $content Content.
	 * @return bool
	 */
	public static function is_viza( $content ) {
		return false !== strpos( (string) $content, '[w87_section' );
	}

	/**
	 * Stylesheets of the kits on this site (kits/<slug>/kit.css), site-wide,
	 * after Tema's own styles. A kit without one adds nothing.
	 *
	 * @return void
	 */
	public static function styles() {
		$kits = Library::kits();
		foreach ( array_keys( self::applied() ) as $slug ) {
			if ( isset( $kits[ $slug ] ) && is_readable( $kits[ $slug ]['dir'] . 'kit.css' ) ) {
				wp_enqueue_style( 'w87-kit-' . $slug, Library::url( 'kits/' . $slug . '/kit.css' ), array(), (string) filemtime( $kits[ $slug ]['dir'] . 'kit.css' ) );
			}
		}
	}

	/**
	 * Applied kits: slug => {pages: [page slug => post ID], point, published, front}.
	 *
	 * @return array
	 */
	public static function applied() {
		$raw = get_option( self::OPTION, array() );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * State of one kit on this site. Pure apart from reading posts.
	 *
	 * @param string $slug Kit slug.
	 * @return array{state:string,pages:array<string,int>,front:int}
	 */
	public static function state( $slug ) {
		$all = self::applied();
		if ( empty( $all[ $slug ]['pages'] ) ) {
			return array(
				'state' => 'new',
				'pages' => array(),
				'front' => 0,
			);
		}
		$pages = array();
		$live  = 0;
		foreach ( (array) $all[ $slug ]['pages'] as $page => $id ) {
			$post = get_post( (int) $id );
			if ( $post && 'trash' !== $post->post_status ) {
				$pages[ $page ] = (int) $id;
				$live          += 'publish' === $post->post_status ? 1 : 0;
			}
		}
		$state = $pages ? ( count( $pages ) === $live ? 'published' : 'draft' ) : 'new';
		return array(
			'state' => $state,
			'pages' => $pages,
			'front' => isset( $all[ $slug ]['front'] ) ? (int) $all[ $slug ]['front'] : 0,
		);
	}

	/**
	 * Apply a kit: images into Media (and a Medi folder), pages as drafts.
	 *
	 * @param string $slug Kit slug.
	 * @return true|\WP_Error
	 */
	public static function apply( $slug ) {
		$kits = Library::kits();
		if ( ! isset( $kits[ $slug ] ) ) {
			return new \WP_Error( 'w87_tema_kit', __( 'That site kit was not found in W87 Tema.', 'w87-core' ) );
		}
		$kit = $kits[ $slug ];
		if ( 'new' !== self::state( $slug )['state'] ) {
			return new \WP_Error( 'w87_tema_kit', __( 'This kit is already on the site. Undo it first to apply it again.', 'w87-core' ) );
		}
		$images = self::import_images( $kit );
		$ids    = array();
		foreach ( $kit['pages'] as $page ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_content' => '',
					'meta_input'   => array(
						self::META          => $slug,
						'_wp_page_template' => $page['template'],
					),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				foreach ( $ids as $done ) {
					wp_delete_post( $done, true );
				}
				return $id;
			}
			$ids[ $page['slug'] ] = (int) $id;
		}
		// Second pass: links between kit pages point at the new pages.
		$link  = static function ( $page ) use ( $ids ) {
			if ( '' === $page ) {
				return home_url( '/' );
			}
			return isset( $ids[ $page ] ) ? add_query_arg( 'page_id', $ids[ $page ], home_url( '/' ) ) : home_url( '/' . $page . '/' );
		};
		$image = static function ( $file ) use ( $images, $kit ) {
			return isset( $images[ $file ] ) ? $images[ $file ] : Library::url( 'kits/' . $kit['slug'] . '/images/' . $file );
		};
		foreach ( $kit['pages'] as $page ) {
			$content = Library::kit_page_content( $kit, $page, $link, $image );
			wp_update_post(
				array(
					'ID'           => $ids[ $page['slug'] ],
					'post_content' => wp_slash( $content ),
				)
			);
			if ( self::is_viza( $content ) ) {
				// Viza draws and edits pages that carry its marker.
				update_post_meta( $ids[ $page['slug'] ], self::VIZA_META, '1' );
			}
		}
		$point = Recovery::record(
			'kit',
			/* translators: %s: kit name. */
			sprintf( __( 'Applied the %s kit as draft pages', 'w87-core' ), $kit['name'] ),
			array(
				'kit'   => $slug,
				'pages' => array_values( $ids ),
				'front' => Recovery::front_snapshot(),
			)
		);
		$all          = self::applied();
		$all[ $slug ] = array(
			'pages' => $ids,
			'point' => $point,
			'front' => 0,
			'time'  => time(),
		);
		update_option( self::OPTION, $all, false );
		return true;
	}

	/**
	 * Publish an applied kit's pages, and optionally make its home page the
	 * site's front page.
	 *
	 * @param string $slug  Kit slug.
	 * @param bool   $front Set the kit's front page as the home page.
	 * @return true|\WP_Error
	 */
	public static function publish( $slug, $front ) {
		$state = self::state( $slug );
		if ( ! $state['pages'] ) {
			return new \WP_Error( 'w87_tema_kit', __( 'Apply the kit first. Its pages are created as drafts you can check.', 'w87-core' ) );
		}
		$kits = Library::kits();
		$home = 0;
		if ( isset( $kits[ $slug ] ) ) {
			foreach ( $kits[ $slug ]['pages'] as $page ) {
				if ( $page['front'] && isset( $state['pages'][ $page['slug'] ] ) ) {
					$home = $state['pages'][ $page['slug'] ];
				}
			}
		}
		Recovery::record(
			'kit',
			/* translators: %s: kit name. */
			sprintf( __( 'Published the %s kit pages', 'w87-core' ), isset( $kits[ $slug ] ) ? $kits[ $slug ]['name'] : $slug ),
			array(
				'kit'       => $slug,
				'unpublish' => array_values( $state['pages'] ),
				'front'     => Recovery::front_snapshot(),
			)
		);
		foreach ( $state['pages'] as $page => $id ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
					'post_name'   => self::free_slug( (string) $page, $slug, (int) $id ),
				)
			);
		}
		// The kit's own header and footer (its call to action and links) become
		// the site's, each with its own restore point.
		if ( isset( $kits[ $slug ] ) ) {
			$ids  = $state['pages'];
			$link = static function ( $page ) use ( $ids ) {
				return isset( $ids[ $page ] ) ? (string) get_permalink( $ids[ $page ] ) : home_url( '/' );
			};
			$menu = self::menu( $kits[ $slug ], $ids );
			self::backend( $kits[ $slug ], $ids );
			foreach ( $kits[ $slug ]['parts'] as $area ) {
				Sections::set_part(
					$area,
					Library::kit_part( $kits[ $slug ], $area, $link, $menu ),
					'kit:' . $slug,
					/* translators: 1: Header or Footer, 2: kit name. */
					sprintf( __( '%1$s set to the %2$s kit', 'w87-core' ), Sections::title( $area ), $kits[ $slug ]['name'] )
				);
			}
		}
		$all = self::applied();
		if ( isset( $kits[ $slug ], $all[ $slug ] ) ) {
			$all[ $slug ]['parts'] = $kits[ $slug ]['parts'];
		}
		if ( $front && $home ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home );
			$all[ $slug ]['front'] = $home;
		}
		update_option( self::OPTION, $all, false );
		return true;
	}

	/**
	 * Create the kit's menu as a navigation, linking its pages. Returns its ID, or 0.
	 *
	 * @param array $kit Kit.
	 * @param array $ids Kit page slug => post ID.
	 * @return int
	 */
	private static function menu( array $kit, array $ids ) {
		if ( empty( $kit['menu'] ) ) {
			return 0;
		}
		$blocks = '';
		foreach ( $kit['menu'] as $item ) {
			if ( empty( $ids[ $item['page'] ] ) ) {
				continue;
			}
			$id      = (int) $ids[ $item['page'] ];
			$label   = '' !== $item['label'] ? $item['label'] : get_the_title( $id );
			$blocks .= '<!-- wp:navigation-link ' . wp_json_encode(
				array(
					'label' => $label,
					'type'  => 'page',
					'id'    => $id,
					'url'   => (string) get_permalink( $id ),
					'kind'  => 'post-type',
				)
			) . ' /-->';
		}
		if ( '' === $blocks ) {
			return 0;
		}
		$nav = wp_insert_post(
			array(
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				/* translators: %s: kit name. */
				'post_title'   => sprintf( __( '%s menu', 'w87-core' ), $kit['name'] ),
				'post_content' => wp_slash( $blocks ),
			),
			true
		);
		return is_wp_error( $nav ) ? 0 : (int) $nav;
	}

	/**
	 * The kit's backend: post categories its pages list, and the client
	 * Command Center (template, texts, quick actions). The Command Center goes
	 * through a profile import, so Settings > Backup can restore the previous one.
	 *
	 * @param array $kit Kit.
	 * @param array $ids Kit page slug => post ID.
	 * @return void
	 */
	private static function backend( array $kit, array $ids ) {
		$backend = isset( $kit['backend'] ) ? $kit['backend'] : array();
		foreach ( isset( $backend['categories'] ) ? $backend['categories'] : array() as $cat ) {
			if ( ! term_exists( $cat['slug'], 'category' ) ) {
				wp_insert_term( $cat['name'], 'category', array( 'slug' => $cat['slug'] ) );
			}
		}
		if ( empty( $backend['command_center'] ) || ! class_exists( '\W87\Core\ClientCenter' ) ) {
			return;
		}
		$plugin                        = \W87\Core\Plugin::instance();
		$profile                       = $plugin->profile()->get();
		$profile['client']['template'] = \W87\Core\ClientCenter::GUIDED;
		$profile['client']['guided']   = \W87\Core\ClientCenter::sanitize( self::cc_paths( $backend['command_center'], $ids ) );
		$plugin->profile()->import( (string) wp_json_encode( \W87\Core\Profile\Profile::envelope( $profile, W87_CORE_VERSION, time() ) ) );
	}

	/**
	 * Fill {{edit:page}} in Command Center link paths with the kit page's
	 * edit address (post.php?post=ID&action=edit). Pure.
	 *
	 * @param array $cc  Command Center settings from the manifest.
	 * @param array $ids Kit page slug => post ID.
	 * @return array
	 */
	public static function cc_paths( array $cc, array $ids ) {
		if ( isset( $cc['actions'] ) && is_array( $cc['actions'] ) ) {
			foreach ( $cc['actions'] as $n => $action ) {
				if ( is_array( $action ) && isset( $action['path'] ) && is_string( $action['path'] ) ) {
					$cc['actions'][ $n ]['path'] = preg_replace_callback(
						'/\{\{edit:([a-z0-9-]+)\}\}/',
						static function ( $m ) use ( $ids ) {
							return isset( $ids[ $m[1] ] ) ? 'post.php?post=' . (int) $ids[ $m[1] ] . '&action=edit' : 'edit.php?post_type=page';
						},
						$action['path']
					);
				}
			}
		}
		return $cc;
	}

	/**
	 * The address for a kit page: its own slug when no other live page uses
	 * it, otherwise the kit's name in front ("restaurant-home"), so WordPress
	 * never falls back to "home-2".
	 *
	 * @param string $page Kit page slug.
	 * @param string $kit  Kit slug.
	 * @param int    $id   The kit page's own ID.
	 * @return string
	 */
	public static function free_slug( $page, $kit, $id ) {
		$taken = static function ( $name ) use ( $id ) {
			return (bool) get_posts(
				array(
					'post_type'   => 'page',
					'post_status' => array( 'publish', 'private', 'future' ),
					'name'        => $name,
					'post_parent' => 0,
					'exclude'     => array( (int) $id ),
					'numberposts' => 1,
					'fields'      => 'ids',
				)
			);
		};
		return self::pick_slug( $page, $kit, $taken );
	}

	/**
	 * Pick a page slug. Pure apart from the callback.
	 *
	 * @param string   $page  Kit page slug.
	 * @param string   $kit   Kit slug.
	 * @param callable $taken name => bool.
	 * @return string
	 */
	public static function pick_slug( $page, $kit, callable $taken ) {
		if ( ! $taken( $page ) ) {
			return $page;
		}
		// WordPress adds -2 itself if even this one is taken.
		return 0 === strpos( $page, $kit . '-' ) ? $page : $kit . '-' . $page;
	}

	/**
	 * Undo a kit restore point: a publish goes back to drafts, an apply moves
	 * the kit's pages to the trash (recoverable for 30 days). Images stay in
	 * Media, because other pages may use them by now.
	 *
	 * @param array $u Undo data.
	 * @return true|\WP_Error
	 */
	public static function undo( array $u ) {
		if ( isset( $u['front'] ) && is_array( $u['front'] ) ) {
			Recovery::front_restore( $u['front'] );
		}
		$all  = self::applied();
		$slug = isset( $u['kit'] ) ? (string) $u['kit'] : '';
		if ( ! empty( $u['unpublish'] ) ) {
			foreach ( (array) $u['unpublish'] as $id ) {
				if ( get_post( (int) $id ) ) {
					wp_update_post(
						array(
							'ID'          => (int) $id,
							'post_status' => 'draft',
						)
					);
				}
			}
			if ( isset( $all[ $slug ] ) ) {
				$all[ $slug ]['front'] = 0;
			}
		} else {
			foreach ( isset( $u['pages'] ) ? (array) $u['pages'] : array() as $id ) {
				if ( get_post( (int) $id ) ) {
					wp_trash_post( (int) $id );
				}
			}
			unset( $all[ $slug ] );
		}
		update_option( self::OPTION, $all, false );
		return true;
	}

	/**
	 * Copy the kit's images into the Media Library once, in a Medi folder
	 * named after the kit. Re-applying reuses the same files.
	 *
	 * @param array $kit Kit.
	 * @return array<string,string> file => URL.
	 */
	public static function import_images( array $kit ) {
		$out = array();
		$dir = $kit['dir'] . 'images/';
		if ( ! is_dir( $dir ) ) {
			return $out;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$folder = self::folder( $kit['name'] );
		foreach ( (array) glob( $dir . '*' ) as $path ) {
			$file = basename( $path );
			if ( ! preg_match( '/^[a-z0-9._-]+\.(webp|jpe?g|png)$/i', $file ) ) {
				continue;
			}
			$key  = $kit['slug'] . '/' . $file;
			$have = get_posts(
				array(
					'post_type'   => 'attachment',
					'post_status' => 'inherit',
					'numberposts' => 1,
					'fields'      => 'ids',
					'meta_key'    => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			if ( $have ) {
				$out[ $file ] = (string) wp_get_attachment_url( $have[0] );
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
			$bits = wp_upload_bits( $file, null, (string) file_get_contents( $path ) );
			if ( ! empty( $bits['error'] ) ) {
				continue;
			}
			$type = wp_check_filetype( $bits['file'] );
			$id   = wp_insert_attachment(
				array(
					'post_mime_type' => $type['type'],
					'post_title'     => ucwords( str_replace( array( '-', '_' ), ' ', preg_replace( '/\.[a-z0-9]+$/i', '', $file ) ) ),
					'post_status'    => 'inherit',
					'meta_input'     => array( self::META => $key ),
				),
				$bits['file']
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $bits['file'] ) );
			if ( $folder ) {
				wp_set_object_terms( $id, array( $folder ), Folders::TAXONOMY );
			}
			$out[ $file ] = (string) wp_get_attachment_url( $id );
		}
		return $out;
	}

	/**
	 * The Medi folder for a kit's images, created when missing.
	 *
	 * @param string $name Kit name.
	 * @return int Term ID or 0.
	 */
	private static function folder( $name ) {
		if ( ! taxonomy_exists( Folders::TAXONOMY ) ) {
			return 0;
		}
		/* translators: %s: kit name. */
		$label = sprintf( __( 'Tema kit: %s', 'w87-core' ), $name );
		$term  = term_exists( $label, Folders::TAXONOMY );
		if ( ! $term ) {
			$term = wp_insert_term( $label, Folders::TAXONOMY );
		}
		return is_array( $term ) ? (int) $term['term_id'] : 0;
	}
}
