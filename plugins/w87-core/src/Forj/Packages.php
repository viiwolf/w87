<?php
/**
 * W87 Forj: build packages from this site and keep a library of them.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

use W87\Core\Noto\Brands;
use W87\Core\Profile\Profile;
use W87\Core\Tema\Library;
use W87\Core\Tema\Sections;
use W87\Core\Tema\Settings as TemaSettings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads this site only: building a package never changes it. Packages are
 * kept in uploads/w87-forj/ under unguessable names, behind a deny rule, and
 * are downloaded through a nonce-checked admin action.
 */
final class Packages {

	const OPTION = 'w87_forj_packages';
	const DIR    = 'w87-forj';
	const KEEP   = 30;

	/**
	 * First W87 Core that reads Forj packages.
	 */
	const MIN_CORE = '0.19.0';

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
	 * Saved packages, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all() {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? array_values( array_filter( $list, 'is_array' ) ) : array();
	}

	/**
	 * One saved package by ID.
	 *
	 * @param string $id ID.
	 * @return array<string,mixed>|null
	 */
	public static function get( $id ) {
		foreach ( self::all() as $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				return $p;
			}
		}
		return null;
	}

	/**
	 * Absolute path of a saved package's file, when it is still there.
	 *
	 * @param array $p Saved package.
	 * @return string
	 */
	public static function path( array $p ) {
		$file = isset( $p['file'] ) ? basename( (string) $p['file'] ) : '';
		if ( ! preg_match( '/^[a-z0-9-]+\.forj$/', $file ) ) {
			return '';
		}
		$path = self::dir() . $file;
		return is_file( $path ) ? $path : '';
	}

	/**
	 * What this site could put in a package: counts for the Build screen.
	 *
	 * @return array<string,mixed>
	 */
	public function sources() {
		$brands = new Brands( $this->profile );
		$brand  = $brands->active();
		return array(
			'brand' => array(
				'name'  => (string) $brand['name'],
				'logos' => count( array_filter( (array) $brand['logos'] ) ),
			),
			'tema'  => array(
				'installed' => '' !== Library::dir(),
				'header'    => (bool) Sections::custom_part( 'header' ),
				'footer'    => (bool) Sections::custom_part( 'footer' ),
			),
			'pages' => get_posts(
				array(
					'post_type'   => 'page',
					'post_status' => array( 'publish', 'draft', 'private' ),
					'numberposts' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- Page picker on an admin screen.
					'orderby'     => 'menu_order title',
					'order'       => 'ASC',
				)
			),
		);
	}

	/**
	 * Build a package from this site and keep it in the library.
	 *
	 * @param string $name     Package name.
	 * @param array  $sections Which of Manifest::SECTIONS to include ('media' follows the others).
	 * @param int[]  $page_ids Pages to include when 'pages' is chosen.
	 * @return array<string,mixed>|\WP_Error Saved package.
	 */
	public function build( $name, array $sections, array $page_ids = array() ) {
		$name     = Manifest::text( $name, 80 );
		$name     = '' !== $name ? $name : __( 'Forj package', 'w87-core' );
		$files    = array();
		$media    = array(); // Attachment ID => file name in the package.
		$add      = static function ( $id ) use ( &$media ) {
			$id = (int) $id;
			if ( $id > 0 && ! isset( $media[ $id ] ) && wp_attachment_is_image( $id ) ) {
				$media[ $id ] = self::media_name( $id, $media );
			}
			return isset( $media[ $id ] ) ? $media[ $id ] : '';
		};
		$requires = array( 'w87-core' => self::MIN_CORE );

		if ( in_array( 'profile', $sections, true ) ) {
			$files['profile.json'] = self::json( $this->profile->export() );
		}

		if ( in_array( 'brand', $sections, true ) ) {
			$brand = ( new Brands( $this->profile ) )->active();
			$logos = array();
			foreach ( (array) $brand['logos'] as $slot => $att ) {
				$file = $add( $att );
				if ( '' !== $file ) {
					$logos[ $slot ] = $file;
				}
			}
			$files['brand.json'] = self::json(
				array(
					'name'   => (string) $brand['name'],
					'colors' => (array) $brand['colors'],
					'logos'  => $logos,
				)
			);
		}

		// Pages first, so the header and footer can link to them.
		$pages = array(); // ID => package slug.
		if ( in_array( 'pages', $sections, true ) ) {
			foreach ( array_unique( array_map( 'intval', $page_ids ) ) as $id ) {
				$post = get_post( $id );
				if ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) {
					$pages[ $id ] = self::page_slug( $post, $pages );
				}
			}
		}
		$urls = array();
		foreach ( $pages as $id => $slug ) {
			$urls[ (string) get_permalink( $id ) ] = $slug;
		}
		$front = (int) get_option( 'page_on_front' );
		$port  = function ( $content ) use ( $add, &$media, $urls, $pages ) {
			foreach ( Content::attachment_ids( $content ) as $att ) {
				$add( $att );
			}
			foreach ( self::upload_ids( $content ) as $att ) {
				$add( $att );
			}
			return Content::export( $content, $this->media_urls( $media ), $urls, $pages, home_url( '/' ) );
		};

		if ( in_array( 'tema', $sections, true ) ) {
			if ( '' === Library::dir() ) {
				return new \WP_Error( 'w87_forj_tema', __( 'W87 Tema is not installed on this site, so there are no Tema settings to pack.', 'w87-core' ) );
			}
			$parts = array();
			foreach ( array( 'header', 'footer' ) as $area ) {
				$post = Sections::custom_part( $area );
				if ( $post ) {
					$parts[ $area ] = $port( $post->post_content );
				}
			}
			$files['tema.json']   = self::json(
				array(
					'settings' => TemaSettings::live(),
					'parts'    => $parts,
				)
			);
			$requires['w87-tema'] = '1.0.0';
		}

		$order = 0;
		foreach ( $pages as $id => $slug ) {
			$post                                = get_post( $id );
			$content                             = (string) $post->post_content;
			$files[ 'pages/' . $slug . '.json' ] = self::json(
				array(
					'title'    => (string) $post->post_title,
					'slug'     => $slug,
					'template' => (string) get_page_template_slug( $id ),
					'order'    => $order++,
					'front'    => $id === $front,
					'content'  => $port( $content ),
				)
			);
			foreach ( self::plugin_blocks( $content ) as $plugin ) {
				$requires[ 'plugin:' . $plugin ] = '0';
			}
			if ( 0 === strpos( (string) get_page_template_slug( $id ), 'w87-' ) || false !== strpos( $content, 'w87-tema' ) ) {
				$requires['w87-tema'] = '1.0.0';
			}
		}

		foreach ( $media as $id => $file ) {
			$path = get_attached_file( $id );
			if ( ! $path || ! is_readable( $path ) || filesize( $path ) > Archive::MAX_IMAGE ) {
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local upload.
			$bytes = (string) file_get_contents( $path );
			if ( '' === Archive::image_problem( 'media/' . $file, $bytes ) ) {
				$files[ 'media/' . $file ] = $bytes;
			}
		}

		$dir = self::ensure_dir();
		if ( '' === $dir ) {
			return new \WP_Error( 'w87_forj_dir', __( 'Forj could not create its folder in uploads.', 'w87-core' ) );
		}
		$id     = Manifest::slug( $name ) . '-' . gmdate( 'Ymd-His' );
		$file   = $id . '-' . strtolower( wp_generate_password( 12, false, false ) ) . '.' . Archive::EXT;
		$result = Archive::write(
			$dir . $file,
			array(
				'name'     => $name,
				'source'   => home_url( '/' ),
				'w87_core' => W87_CORE_VERSION,
				'built'    => gmdate( 'c' ),
			),
			$files,
			$requires
		);
		if ( ! $result['ok'] ) {
			return new \WP_Error( 'w87_forj_build', $result['error'] );
		}
		$saved = array(
			'id'       => $id,
			'name'     => $name,
			'file'     => $file,
			'bytes'    => (int) filesize( $dir . $file ),
			'built'    => time(),
			'sections' => $result['manifest']['sections'],
			'pages'    => count( $pages ),
			'images'   => count( array_filter( array_keys( $files ), array( Manifest::class, 'is_media' ) ) ),
			'requires' => $result['manifest']['requires'],
		);
		$list  = self::all();
		array_unshift( $list, $saved );
		foreach ( array_slice( $list, self::KEEP ) as $old ) {
			$path = self::path( $old );
			if ( '' !== $path ) {
				wp_delete_file( $path );
			}
		}
		update_option( self::OPTION, array_slice( $list, 0, self::KEEP ), false );
		return $saved;
	}

	/**
	 * Delete a saved package and its file.
	 *
	 * @param string $id ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		$list = self::all();
		$keep = array();
		$done = false;
		foreach ( $list as $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				$path = self::path( $p );
				if ( '' !== $path ) {
					wp_delete_file( $path );
				}
				$done = true;
				continue;
			}
			$keep[] = $p;
		}
		update_option( self::OPTION, $keep, false );
		return $done;
	}

	/**
	 * Copy an uploaded or sent package into Forj's protected folder.
	 *
	 * @param string $tmp    File.
	 * @param string $prefix incoming (uploads under review) or inbox (sent here).
	 * @return string New path, or '' on failure.
	 */
	public static function incoming( $tmp, $prefix = 'incoming' ) {
		$dir = self::ensure_dir();
		if ( '' === $dir ) {
			return '';
		}
		$prefix = 'inbox' === $prefix ? 'inbox' : 'incoming';
		$path   = $dir . $prefix . '-' . strtolower( wp_generate_password( 16, false, false ) ) . '.' . Archive::EXT;
		return copy( $tmp, $path ) ? $path : '';
	}

	/**
	 * Record a send on a saved package. The newest 10 sends are kept.
	 *
	 * @param string $id   Package ID.
	 * @param array  $send site, name, url, time, ok, note.
	 * @return void
	 */
	public static function mark_sent( $id, array $send ) {
		$list = self::all();
		foreach ( $list as $i => $p ) {
			if ( isset( $p['id'] ) && $p['id'] === $id ) {
				$sent               = isset( $p['sent'] ) && is_array( $p['sent'] ) ? $p['sent'] : array();
				$list[ $i ]['sent'] = array_slice( array_merge( array( $send ), $sent ), 0, 10 );
			}
		}
		update_option( self::OPTION, $list, false );
	}

	/**
	 * Last successful send of a package to each site, site ID => send. Pure.
	 *
	 * @param array $p Saved package.
	 * @return array<string,array>
	 */
	public static function delivered( array $p ) {
		$out = array();
		foreach ( isset( $p['sent'] ) && is_array( $p['sent'] ) ? $p['sent'] : array() as $s ) {
			if ( is_array( $s ) && ! empty( $s['ok'] ) && isset( $s['site'] ) && ! isset( $out[ $s['site'] ] ) ) {
				$out[ (string) $s['site'] ] = $s;
			}
		}
		return $out;
	}

	/**
	 * Every address of the chosen attachments, full size first.
	 *
	 * @param array<int,string> $media ID => file.
	 * @return array<int,array{file:string,urls:string[]}>
	 */
	private function media_urls( array $media ) {
		$out = array();
		foreach ( $media as $id => $file ) {
			$full = (string) wp_get_attachment_url( $id );
			$urls = array( $full );
			$meta = wp_get_attachment_metadata( $id );
			if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && '' !== $full ) {
				$base = trailingslashit( dirname( $full ) );
				foreach ( $meta['sizes'] as $size ) {
					if ( ! empty( $size['file'] ) ) {
						$urls[] = $base . $size['file'];
					}
				}
			}
			$out[ $id ] = array(
				'file' => $file,
				'urls' => $urls,
			);
		}
		return $out;
	}

	/**
	 * Attachments used by address only (no block ID), found under uploads.
	 *
	 * @param string $content Content.
	 * @return int[]
	 */
	private static function upload_ids( $content ) {
		$uploads = wp_get_upload_dir();
		$base    = isset( $uploads['baseurl'] ) ? (string) $uploads['baseurl'] : '';
		if ( '' === $base || ! preg_match_all( '#' . preg_quote( $base, '#' ) . '/[^\s"\'<>()]+?\.(?:jpe?g|png|webp|gif|avif)#i', (string) $content, $m ) ) {
			return array();
		}
		$ids = array();
		foreach ( array_unique( $m[0] ) as $url ) {
			$id = attachment_url_to_postid( (string) preg_replace( '/-\d+x\d+(\.[a-z]+)$/i', '$1', $url ) );
			if ( $id ) {
				$ids[] = (int) $id;
			}
		}
		return $ids;
	}

	/**
	 * Plugins whose blocks a page uses, by folder slug. Core and W87 Core
	 * blocks need nothing extra. Pure.
	 *
	 * @param string $content Content.
	 * @return string[]
	 */
	public static function plugin_blocks( $content ) {
		$map = array(
			'woocommerce' => 'woocommerce',
			'w87-lumi'    => 'w87-lumi',
			'w87-sona'    => 'w87-sona',
			'w87-viza'    => 'w87-viza',
			'w87-taso'    => 'w87-taso',
		);
		$out = array();
		if ( preg_match_all( '#<!--\s+wp:([a-z0-9-]+)/#', (string) $content, $m ) ) {
			foreach ( array_unique( $m[1] ) as $ns ) {
				if ( isset( $map[ $ns ] ) ) {
					$out[] = $map[ $ns ];
				}
			}
		}
		sort( $out );
		return $out;
	}

	/**
	 * A unique, allowed file name for an attachment inside the package.
	 *
	 * @param int               $id    Attachment ID.
	 * @param array<int,string> $taken Names already used.
	 * @return string
	 */
	private static function media_name( $id, array $taken ) {
		$path = (string) get_attached_file( $id );
		return self::pick_media_name( basename( $path ), $id, array_values( $taken ) );
	}

	/**
	 * Pick a file name that Manifest::PATH accepts and is not taken. Pure.
	 *
	 * @param string   $base  Original file name.
	 * @param int      $id    Attachment ID.
	 * @param string[] $taken Names used.
	 * @return string
	 */
	public static function pick_media_name( $base, $id, array $taken ) {
		$ext  = strtolower( (string) pathinfo( $base, PATHINFO_EXTENSION ) );
		$stem = strtolower( (string) preg_replace( '/[^A-Za-z0-9._-]+/', '-', (string) pathinfo( $base, PATHINFO_FILENAME ) ) );
		$stem = trim( substr( $stem, 0, 100 ), '-._' );
		$name = ( '' !== $stem ? $stem : 'image' ) . '.' . $ext;
		if ( ! Manifest::allowed_path( 'media/' . $name ) ) {
			$name = 'image-' . (int) $id . '.' . ( isset( Archive::IMAGE_MIME[ $ext ] ) ? $ext : 'jpg' );
		}
		if ( in_array( $name, $taken, true ) ) {
			$name = (int) $id . '-' . $name;
		}
		return $name;
	}

	/**
	 * A unique package slug for a page.
	 *
	 * @param \WP_Post          $post  Page.
	 * @param array<int,string> $taken Slugs used.
	 * @return string
	 */
	private static function page_slug( $post, array $taken ) {
		$slug = Manifest::slug( '' !== $post->post_name ? $post->post_name : $post->post_title );
		if ( in_array( $slug, $taken, true ) ) {
			$slug = $slug . '-' . (int) $post->ID;
		}
		return $slug;
	}

	/**
	 * Encode a package JSON file.
	 *
	 * @param array $data Data.
	 * @return string
	 */
	private static function json( array $data ) {
		return (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	/**
	 * The packages folder, with a trailing slash.
	 *
	 * @return string
	 */
	private static function dir() {
		$uploads = wp_get_upload_dir();
		return trailingslashit( (string) $uploads['basedir'] ) . self::DIR . '/';
	}

	/**
	 * Create the packages folder with deny rules, once.
	 *
	 * @return string Folder, or '' on failure.
	 */
	private static function ensure_dir() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		$guards = array(
			'.htaccess'  => "Require all denied\nDeny from all\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
			'web.config' => "<?xml version=\"1.0\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
		);
		foreach ( $guards as $name => $body ) {
			if ( ! is_file( $dir . $name ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small guard files in our own uploads folder.
				file_put_contents( $dir . $name, $body );
			}
		}
		return $dir;
	}
}
