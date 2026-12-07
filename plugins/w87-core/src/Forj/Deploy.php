<?php
/**
 * W87 Forj: preview and apply a package on this site, with undo.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

use W87\Core\Medi\Folders;
use W87\Core\Noto\Brands;
use W87\Core\Profile\Profile;
use W87\Core\Profile\Schema;
use W87\Core\Tema\Kits;
use W87\Core\Tema\Library;
use W87\Core\Tema\Sections;
use W87\Core\Tema\Settings as TemaSettings;

defined( 'ABSPATH' ) || exit;

/**
 * Nothing goes live: pages arrive as drafts, Tema settings as a Tema draft,
 * the header and footer only while Tema is not the active theme, and the
 * brand is made active only when asked. A restore point is saved before
 * anything changes, and the same package cannot be deployed twice.
 */
final class Deploy {

	const HISTORY = 'w87_forj_history';
	const META    = '_w87_forj_deploy';
	const KEEP    = 20;

	/**
	 * Profile.
	 *
	 * @var Profile
	 */
	private $profile;

	/**
	 * Constructor.
	 *
	 * @param Profile $profile Profile.
	 */
	public function __construct( Profile $profile ) {
		$this->profile = $profile;
	}

	/**
	 * Deploys on this site, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function history() {
		$list = get_option( self::HISTORY, array() );
		return is_array( $list ) ? array_values( array_filter( $list, 'is_array' ) ) : array();
	}

	/**
	 * Fingerprint of a package: the SHA-256 of its file list.
	 *
	 * @param array $manifest Manifest.
	 * @return string
	 */
	public static function fingerprint( array $manifest ) {
		$files = isset( $manifest['files'] ) ? (array) $manifest['files'] : array();
		return hash( 'sha256', (string) wp_json_encode( $files ) );
	}

	/**
	 * Versions this site has, for the requirements check.
	 *
	 * @param array<string,string> $requires Requirements.
	 * @return array<string,string>
	 */
	public static function installed( array $requires ) {
		$out             = array( 'w87-core' => W87_CORE_VERSION );
		$tema            = wp_get_theme( Library::THEME );
		$out['w87-tema'] = $tema->exists() ? (string) $tema->get( 'Version' ) : '';
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = get_plugins();
		foreach ( array_keys( $requires ) as $key ) {
			if ( 0 !== strpos( $key, 'plugin:' ) ) {
				continue;
			}
			$slug        = substr( $key, 7 );
			$out[ $key ] = '';
			foreach ( $plugins as $file => $data ) {
				if ( 0 === strpos( $file, $slug . '/' ) && is_plugin_active( $file ) ) {
					$out[ $key ] = '' !== (string) $data['Version'] ? (string) $data['Version'] : '0';
				}
			}
		}
		return $out;
	}

	/**
	 * Everything the Deploy screen shows before anything changes.
	 *
	 * @param array $pkg Result of Archive::read().
	 * @return array<string,mixed>
	 */
	public function preview( array $pkg ) {
		$m     = $pkg['manifest'];
		$files = $pkg['files'];
		$req   = isset( $m['requires'] ) ? (array) $m['requires'] : array();
		$out   = array(
			'name'         => (string) $m['name'],
			'source'       => (string) $m['source'],
			'built'        => (string) $m['built'],
			'sections'     => (array) $m['sections'],
			'requirements' => Manifest::check_requirements( $req, self::installed( $req ) ),
			'already'      => self::active_deploy( self::fingerprint( $m ) ),
			'profile'      => array(),
			'brand'        => null,
			'tema'         => null,
			'pages'        => array(),
			'images'       => count( array_filter( array_keys( $files ), array( Manifest::class, 'is_media' ) ) ),
			'tema_active'  => Library::is_active(),
			'warnings'     => array(),
		);
		if ( isset( $files['profile.json'] ) ) {
			$parsed = Profile::parse( $files['profile.json'] );
			if ( $parsed['ok'] ) {
				$out['profile']  = Schema::diff( $this->profile->get(), $parsed['profile'] );
				$out['warnings'] = array_merge( $out['warnings'], $parsed['warnings'] );
			} else {
				$out['warnings'][] = $parsed['error'];
			}
		}
		if ( isset( $files['brand.json'] ) ) {
			$b            = json_decode( $files['brand.json'], true );
			$out['brand'] = array(
				'name'   => Manifest::text( isset( $b['name'] ) ? $b['name'] : '', 80 ),
				'colors' => isset( $b['colors'] ) && is_array( $b['colors'] ) ? array_map( array( Schema::class, 'hex' ), $b['colors'] ) : array(),
				'logos'  => isset( $b['logos'] ) && is_array( $b['logos'] ) ? count( $b['logos'] ) : 0,
			);
		}
		if ( isset( $files['tema.json'] ) ) {
			$t           = json_decode( $files['tema.json'], true );
			$parts       = isset( $t['parts'] ) && is_array( $t['parts'] ) ? array_keys( array_intersect_key( $t['parts'], array_flip( array( 'header', 'footer' ) ) ) ) : array();
			$out['tema'] = array(
				'installed' => '' !== Library::dir(),
				'parts'     => $parts,
			);
		}
		foreach ( self::pages( $files ) as $page ) {
			$slug           = self::free_slug( $page['slug'] );
			$out['pages'][] = array(
				'title' => $page['title'],
				'slug'  => $slug,
				'moved' => $slug !== $page['slug'],
			);
		}
		return $out;
	}

	/**
	 * Apply a package. Call only after the person confirmed the preview.
	 *
	 * @param array $pkg  Result of Archive::read().
	 * @param array $opts activate_brand (bool).
	 * @return array<string,mixed>|\WP_Error The history entry.
	 */
	public function apply( array $pkg, array $opts = array() ) {
		$m           = $pkg['manifest'];
		$files       = $pkg['files'];
		$fingerprint = self::fingerprint( $m );
		if ( self::active_deploy( $fingerprint ) ) {
			return new \WP_Error( 'w87_forj_again', __( 'This package is already deployed here. Undo that deploy first to deploy it again.', 'w87-core' ) );
		}
		$req = isset( $m['requires'] ) ? (array) $m['requires'] : array();
		foreach ( Manifest::check_requirements( $req, self::installed( $req ) ) as $r ) {
			if ( ! $r['ok'] ) {
				/* translators: 1: requirement, 2: version. */
				return new \WP_Error( 'w87_forj_requires', sprintf( __( 'This site needs %1$s %2$s or later first.', 'w87-core' ), $r['key'], $r['need'] ) );
			}
		}

		// Restore point before anything changes.
		$id    = 'd' . gmdate( 'YmdHis' ) . strtolower( wp_generate_password( 4, false, false ) );
		$entry = array(
			'id'      => $id,
			'name'    => (string) $m['name'],
			'source'  => (string) $m['source'],
			'print'   => $fingerprint,
			'time'    => time(),
			'user'    => get_current_user_id(),
			'undone'  => 0,
			'before'  => array(
				Profile::OPTION     => get_option( Profile::OPTION, null ),
				Brands::OPTION      => get_option( Brands::OPTION, null ),
				TemaSettings::DRAFT => get_option( TemaSettings::DRAFT, null ),
			),
			'parts'   => array(),
			'pages'   => array(),
			'media'   => array(),
			'skipped' => array(),
		);
		self::save_entry( $entry );

		// 1. Images into the Media Library, in a Medi folder for this package.
		$media  = array();
		$folder = self::folder( (string) $m['name'] );
		foreach ( $files as $path => $bytes ) {
			if ( ! Manifest::is_media( $path ) ) {
				continue;
			}
			$file = substr( $path, 6 );
			$att  = self::add_image( $file, $bytes, $id, $folder );
			if ( $att ) {
				$media[ $file ]   = array(
					'id'  => $att,
					'url' => (string) wp_get_attachment_url( $att ),
				);
				$entry['media'][] = $att;
			}
		}

		// 2. Site profile, through the same import the Backup tab uses.
		if ( isset( $files['profile.json'] ) ) {
			$result = $this->profile->import( $files['profile.json'] );
			if ( ! $result['ok'] ) {
				$entry['skipped'][] = $result['error'];
			}
		}

		// 3. Brand: added to Noto; made active only when asked.
		if ( isset( $files['brand.json'] ) ) {
			$b      = json_decode( $files['brand.json'], true );
			$brands = new Brands( $this->profile );
			$new    = $brands->create( Manifest::text( isset( $b['name'] ) ? $b['name'] : 'Brand', 80 ) );
			if ( is_wp_error( $new ) ) {
				$entry['skipped'][] = $new->get_error_message();
			} else {
				$logos = array();
				foreach ( isset( $b['logos'] ) && is_array( $b['logos'] ) ? $b['logos'] : array() as $slot => $file ) {
					if ( isset( $media[ (string) $file ] ) ) {
						$logos[ $slot ] = $media[ (string) $file ]['id'];
					}
				}
				$brands->save(
					$new,
					array(
						'colors' => isset( $b['colors'] ) && is_array( $b['colors'] ) ? $b['colors'] : array(),
						'logos'  => $logos,
						'folder' => $folder,
					)
				);
				if ( ! empty( $opts['activate_brand'] ) ) {
					$brands->activate( $new );
				}
			}
		}

		// 4. Pages as drafts, then their links and images.
		$pages = self::pages( $files );
		$ids   = array();
		foreach ( $pages as $page ) {
			$post = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $page['title'],
					'post_name'    => self::free_slug( $page['slug'] ),
					'post_content' => '',
					'menu_order'   => $page['order'],
					'meta_input'   => array(
						self::META          => $id,
						'_wp_page_template' => $page['template'],
					),
				),
				true
			);
			if ( is_wp_error( $post ) ) {
				$entry['skipped'][] = $page['title'] . ': ' . $post->get_error_message();
				continue;
			}
			$ids[ $page['slug'] ] = (int) $post;
			$entry['pages'][]     = (int) $post;
		}
		$links = array();
		foreach ( $ids as $slug => $post ) {
			$links[ $slug ] = add_query_arg( 'page_id', $post, home_url( '/' ) );
		}
		foreach ( $pages as $page ) {
			if ( isset( $ids[ $page['slug'] ] ) ) {
				wp_update_post(
					array(
						'ID'           => $ids[ $page['slug'] ],
						'post_content' => wp_slash( Content::import( $page['content'], $media, $links, home_url( '/' ) ) ),
					)
				);
			}
		}

		// 5. Tema: settings as a Tema draft; header and footer while Tema is not live.
		if ( isset( $files['tema.json'] ) ) {
			$t = json_decode( $files['tema.json'], true );
			if ( '' === Library::dir() ) {
				$entry['skipped'][] = __( 'Tema settings were not applied because W87 Tema is not installed.', 'w87-core' );
			} else {
				if ( isset( $t['settings'] ) && is_array( $t['settings'] ) ) {
					TemaSettings::save_draft( $t['settings'] );
				}
				foreach ( array( 'header', 'footer' ) as $area ) {
					if ( empty( $t['parts'][ $area ] ) || ! is_string( $t['parts'][ $area ] ) ) {
						continue;
					}
					if ( Library::is_active() ) {
						/* translators: %s: header or footer. */
						$entry['skipped'][] = sprintf( __( 'The %s was not replaced because W87 Tema is live on this site. Pick it in Tema > Header & Footer.', 'w87-core' ), $area );
						continue;
					}
					$old    = Sections::custom_part( $area );
					$result = Sections::set_part(
						$area,
						Content::import( $t['parts'][ $area ], $media, $links, home_url( '/' ) ),
						'forj:' . Manifest::slug( (string) $m['name'] ),
						/* translators: %s: package name. */
						sprintf( __( 'Forj deploy: %s', 'w87-core' ), (string) $m['name'] )
					);
					if ( true === $result ) {
						$entry['parts'][ $area ] = $old ? (string) $old->post_content : null;
					}
				}
			}
		}

		self::save_entry( $entry );
		return $entry;
	}

	/**
	 * Undo a deploy: its pages go to the trash (recoverable for 30 days), the
	 * profile, brands and Tema draft go back, and the header and footer are
	 * restored. Images stay in Media, because other pages may use them by now.
	 *
	 * @param string $id Deploy ID.
	 * @return true|\WP_Error
	 */
	public static function undo( $id ) {
		$entry = self::find( $id );
		if ( ! $entry || ! empty( $entry['undone'] ) ) {
			return new \WP_Error( 'w87_forj_undo', __( 'That deploy was not found or is already undone.', 'w87-core' ) );
		}
		foreach ( (array) $entry['pages'] as $page ) {
			if ( get_post( (int) $page ) ) {
				wp_trash_post( (int) $page );
			}
		}
		foreach ( (array) $entry['before'] as $option => $value ) {
			if ( ! in_array( $option, array( Profile::OPTION, Brands::OPTION, TemaSettings::DRAFT ), true ) ) {
				continue;
			}
			if ( null === $value ) {
				delete_option( $option );
			} else {
				update_option( $option, $value, Profile::OPTION === $option );
			}
		}
		foreach ( (array) $entry['parts'] as $area => $content ) {
			if ( is_string( $content ) && '' !== $content ) {
				/* translators: %s: package name. */
				Sections::set_part( $area, $content, '', sprintf( __( 'Undo Forj deploy: %s', 'w87-core' ), (string) $entry['name'] ) );
			} else {
				$post = Sections::custom_part( $area );
				if ( $post ) {
					wp_delete_post( $post->ID, true ); // Back to the theme's own file.
				}
			}
		}
		$entry['undone'] = time();
		self::save_entry( $entry );
		return true;
	}

	/**
	 * Pages in a package, in order, cleaned.
	 *
	 * @param array<string,string> $files Files.
	 * @return array<int,array{title:string,slug:string,template:string,order:int,front:bool,content:string}>
	 */
	public static function pages( array $files ) {
		$out = array();
		foreach ( $files as $path => $bytes ) {
			if ( 0 !== strpos( $path, 'pages/' ) ) {
				continue;
			}
			$p     = json_decode( $bytes, true );
			$slug  = substr( $path, 6, -5 );
			$out[] = array(
				'title'    => Manifest::text( isset( $p['title'] ) ? $p['title'] : $slug, 200 ),
				'slug'     => $slug,
				'template' => isset( $p['template'] ) && preg_match( '/^[a-z0-9_-]{0,100}$/', (string) $p['template'] ) ? (string) $p['template'] : '',
				'order'    => isset( $p['order'] ) ? (int) $p['order'] : 0,
				'front'    => ! empty( $p['front'] ),
				'content'  => isset( $p['content'] ) && is_string( $p['content'] ) ? $p['content'] : '',
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $a['order'] - $b['order'];
			}
		);
		return $out;
	}

	/**
	 * A slug that does not clash with a page already on this site.
	 *
	 * @param string $slug Package slug.
	 * @return string
	 */
	private static function free_slug( $slug ) {
		return Kits::pick_slug(
			$slug,
			'forj',
			static function ( $name ) {
				return (bool) get_page_by_path( $name, OBJECT, 'page' );
			}
		);
	}

	/**
	 * Add one image from the package to the Media Library.
	 *
	 * @param string $file   File name.
	 * @param string $bytes  Verified image bytes.
	 * @param string $deploy Deploy ID.
	 * @param int    $folder Medi folder.
	 * @return int Attachment ID or 0.
	 */
	private static function add_image( $file, $bytes, $deploy, $folder ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$bits = wp_upload_bits( $file, null, $bytes );
		if ( ! empty( $bits['error'] ) ) {
			return 0;
		}
		$type = wp_check_filetype( $bits['file'] );
		if ( empty( $type['type'] ) || 0 !== strpos( $type['type'], 'image/' ) ) {
			wp_delete_file( $bits['file'] );
			return 0;
		}
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => $type['type'],
				'post_title'     => ucwords( str_replace( array( '-', '_' ), ' ', (string) preg_replace( '/\.[a-z0-9]+$/i', '', $file ) ) ),
				'post_status'    => 'inherit',
				'meta_input'     => array( self::META => $deploy ),
			),
			$bits['file']
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $bits['file'] ) );
		if ( $folder ) {
			wp_set_object_terms( $id, array( $folder ), Folders::TAXONOMY );
		}
		return (int) $id;
	}

	/**
	 * The Medi folder for a package's images.
	 *
	 * @param string $name Package name.
	 * @return int Term ID or 0.
	 */
	private static function folder( $name ) {
		if ( ! taxonomy_exists( Folders::TAXONOMY ) ) {
			return 0;
		}
		/* translators: %s: package name. */
		$label = sprintf( __( 'Forj: %s', 'w87-core' ), $name );
		$term  = term_exists( $label, Folders::TAXONOMY );
		if ( ! $term ) {
			$term = wp_insert_term( $label, Folders::TAXONOMY );
		}
		return is_array( $term ) ? (int) $term['term_id'] : 0;
	}

	/**
	 * The deploy of this package that is still in place, if any.
	 *
	 * @param string $fingerprint Fingerprint.
	 * @return string Deploy ID or ''.
	 */
	private static function active_deploy( $fingerprint ) {
		foreach ( self::history() as $e ) {
			if ( isset( $e['print'] ) && $e['print'] === $fingerprint && empty( $e['undone'] ) ) {
				return (string) $e['id'];
			}
		}
		return '';
	}

	/**
	 * One history entry.
	 *
	 * @param string $id ID.
	 * @return array|null
	 */
	private static function find( $id ) {
		foreach ( self::history() as $e ) {
			if ( isset( $e['id'] ) && $e['id'] === $id ) {
				return $e;
			}
		}
		return null;
	}

	/**
	 * Insert or replace a history entry.
	 *
	 * @param array $entry Entry.
	 * @return void
	 */
	private static function save_entry( array $entry ) {
		$list = array();
		$done = false;
		foreach ( self::history() as $e ) {
			if ( isset( $e['id'] ) && $e['id'] === $entry['id'] ) {
				$list[] = $entry;
				$done   = true;
			} else {
				$list[] = $e;
			}
		}
		if ( ! $done ) {
			array_unshift( $list, $entry );
		}
		update_option( self::HISTORY, array_slice( $list, 0, self::KEEP ), false );
	}
}
