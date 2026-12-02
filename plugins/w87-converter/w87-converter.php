<?php
/**
 * Plugin Name:       W87 WebP&M Converter
 * Description:       Converts the Media Library and new uploads to WebP images and WebM videos. Serve WebP copies alongside the originals, or replace the originals with WebP (backed up and restorable).
 * Version:           2.0.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com
 * License:           GPL-2.0-or-later
 * Text Domain:       w87-converter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'W87_CONVERTER_VERSION', '2.0.1' );
define( 'W87_CONVERTER_FILE', __FILE__ );
define( 'W87_CONVERTER_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-w87-converter-replacer.php';
require_once __DIR__ . '/includes/class-w87-converter-video.php';
require_once __DIR__ . '/includes/class-w87-converter-sizes.php';
require_once __DIR__ . '/includes/class-w87-converter-migration.php';

final class W87_Converter {

	const OPTION      = 'w87c_settings';
	const MARKER      = 'W87 Converter';
	const META_STATUS = '_w87c_status';     // converted | skipped | error
	const META_ORIG   = '_w87c_orig_bytes';
	const META_WEBP   = '_w87c_webp_bytes';
	const META_NOTE   = '_w87c_note';
	const MIMES       = array( 'image/jpeg', 'image/png' );

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( W87_CONVERTER_FILE ), array( $this, 'action_links' ) );

		add_action( 'wp_ajax_w87c_convert_batch', array( $this, 'ajax_convert_batch' ) );
		add_action( 'wp_ajax_w87c_revert_batch', array( $this, 'ajax_revert_batch' ) );
		add_action( 'wp_ajax_w87c_stats', array( $this, 'ajax_stats' ) );
		add_action( 'wp_ajax_w87c_retry_skipped', array( $this, 'ajax_retry' ) );
		add_action( 'wp_ajax_w87c_test_delivery', array( $this, 'ajax_test_delivery' ) );
		add_action( 'wp_ajax_w87c_replace_batch', array( $this, 'ajax_replace_batch' ) );
		add_action( 'wp_ajax_w87c_restore_batch', array( $this, 'ajax_restore_batch' ) );
		add_action( 'wp_ajax_w87c_purge_batch', array( $this, 'ajax_purge_batch' ) );
		add_action( 'wp_ajax_w87c_finish', array( $this, 'ajax_finish' ) );

		// Replace mode for new uploads: runs once all sizes exist, before the upload response is sent.
		add_filter( 'wp_generate_attachment_metadata', array( $this, 'on_generate_metadata' ), 99, 2 );
		add_filter( 'wp_generate_attachment_metadata', array( $this, 'fix_upload_permissions' ), 100, 2 );
		add_action( 'delete_attachment', array( 'W87_Converter_Replacer', 'on_delete_attachment' ) );

		// New uploads and image edits.
		add_filter( 'wp_update_attachment_metadata', array( $this, 'on_metadata_update' ), 20, 2 );

		// When WordPress deletes an image file, delete its WebP twin too.
		add_filter( 'wp_delete_file', array( $this, 'on_delete_file' ) );

		// HTML rewrite delivery (for Nginx hosts without .htaccess).
		add_action( 'template_redirect', array( $this, 'maybe_start_buffer' ), 1 );

		// Re-sync .htaccess when delivery settings change.
		add_action( 'update_option_' . self::OPTION, array( $this, 'sync_htaccess' ), 10, 0 );
	}

	/* ------------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------------- */

	public static function defaults() {
		return array(
			'quality'    => 82,
			'auto'       => 1,
			'delivery'   => 'auto', // auto | htaccess | rewrite | off
			'batch_size' => 4,
			'new_mode'   => 'copy', // copy | replace
			'sizes'      => 1,      // save resized sizes of new uploads as WebP
		);
	}

	public static function settings() {
		return wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
	}

	public function register_settings() {
		register_setting(
			'w87c_settings_group',
			self::OPTION,
			array( 'sanitize_callback' => array( $this, 'sanitize_settings' ) )
		);
	}

	public function sanitize_settings( $in ) {
		$d   = self::defaults();
		$out = array();
		$out['quality']    = isset( $in['quality'] ) ? max( 40, min( 100, (int) $in['quality'] ) ) : $d['quality'];
		$out['auto']       = empty( $in['auto'] ) ? 0 : 1;
		$out['delivery']   = ( isset( $in['delivery'] ) && in_array( $in['delivery'], array( 'auto', 'htaccess', 'rewrite', 'off' ), true ) ) ? $in['delivery'] : 'auto';
		$out['batch_size'] = isset( $in['batch_size'] ) ? max( 1, min( 20, (int) $in['batch_size'] ) ) : $d['batch_size'];
		$out['new_mode']   = ( isset( $in['new_mode'] ) && 'replace' === $in['new_mode'] ) ? 'replace' : 'copy';
		$out['sizes']      = empty( $in['sizes'] ) ? 0 : 1;
		return $out;
	}

	/** Resolve "auto" into the delivery method this server should use. */
	public static function effective_delivery() {
		$s = self::settings();
		if ( 'auto' !== $s['delivery'] ) {
			return $s['delivery'];
		}
		return self::server_supports_htaccess() ? 'htaccess' : 'rewrite';
	}

	public static function server_supports_htaccess() {
		$software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) : '';
		return ( false !== strpos( $software, 'apache' ) || false !== strpos( $software, 'litespeed' ) );
	}

	/* ------------------------------------------------------------------
	 * Server capability
	 * ---------------------------------------------------------------- */

	public static function engine() {
		if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) ) {
			try {
				$formats = Imagick::queryFormats( 'WEBP' );
				if ( ! empty( $formats ) ) {
					return 'imagick';
				}
			} catch ( Exception $e ) { // phpcs:ignore
			}
		}
		if ( function_exists( 'imagewebp' ) ) {
			$info = function_exists( 'gd_info' ) ? gd_info() : array();
			if ( ! empty( $info['WebP Support'] ) ) {
				return 'gd';
			}
		}
		return false;
	}

	/* ------------------------------------------------------------------
	 * Conversion engine
	 * ---------------------------------------------------------------- */

	/** Every file path belonging to an attachment: full, pre-scale original, all sizes. */
	public static function attachment_files( $id, $meta = null ) {
		$files = array();
		$main  = get_attached_file( $id );
		if ( ! $main ) {
			return $files;
		}
		$dir     = trailingslashit( dirname( $main ) );
		$files[] = $main;

		if ( null === $meta ) {
			$meta = wp_get_attachment_metadata( $id );
		}
		if ( is_array( $meta ) ) {
			if ( ! empty( $meta['original_image'] ) ) {
				$files[] = $dir . wp_basename( $meta['original_image'] );
			}
			if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $size ) {
					if ( ! empty( $size['file'] ) ) {
						$files[] = $dir . wp_basename( $size['file'] );
					}
				}
			}
		}

		$files = array_values( array_unique( $files ) );
		$base  = wp_normalize_path( trailingslashit( wp_get_upload_dir()['basedir'] ) );

		// Only touch real JPEG/PNG files inside the uploads folder.
		return array_values(
			array_filter(
				$files,
				function ( $f ) use ( $base ) {
					$n = wp_normalize_path( $f );
					return 0 === strpos( $n, $base )
						&& preg_match( '/\.(jpe?g|png)$/i', $n )
						&& file_exists( $f );
				}
			)
		);
	}

	/**
	 * Convert one attachment. Originals are never modified; each file gets a
	 * sibling "name.jpg.webp". Returns array( status, orig, webp, note ).
	 */
	public function convert_attachment( $id, $meta = null ) {
		$engine = self::engine();
		if ( ! $engine ) {
			return array( 'error', 0, 0, 'This server cannot write WebP files.' );
		}

		$files = self::attachment_files( $id, $meta );
		if ( empty( $files ) ) {
			return array( 'skipped', 0, 0, 'Image file not found on the server.' );
		}

		$quality  = (int) self::settings()['quality'];
		$orig_sum = 0;
		$webp_sum = 0;
		$made     = 0;
		$errors   = array();

		wp_raise_memory_limit( 'image' );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 60 ); // phpcs:ignore
		}

		foreach ( $files as $src ) {
			$result = $this->convert_file( $src, $quality, $engine );
			if ( is_wp_error( $result ) ) {
				$errors[] = wp_basename( $src ) . ': ' . $result->get_error_message();
				continue;
			}
			if ( $result ) {
				$orig_sum += $result[0];
				$webp_sum += $result[1];
				$made++;
			}
		}

		if ( $made > 0 ) {
			return array( 'converted', $orig_sum, $webp_sum, $errors ? implode( '; ', $errors ) : '' );
		}
		if ( $errors ) {
			return array( 'error', 0, 0, implode( '; ', $errors ) );
		}
		return array( 'skipped', 0, 0, 'WebP would be larger than the original, so the original is kept.' );
	}

	/**
	 * @return array|false|WP_Error array( orig_bytes, webp_bytes ) on success,
	 *                              false if WebP was not smaller (discarded).
	 */
	private function convert_file( $src, $quality, $engine ) {
		$dest = $src . '.webp';
		$orig = (int) filesize( $src );

		// Already up to date.
		if ( file_exists( $dest ) && filemtime( $dest ) >= filemtime( $src ) ) {
			return array( $orig, (int) filesize( $dest ) );
		}

		$is_png = (bool) preg_match( '/\.png$/i', $src );

		try {
			if ( 'imagick' === $engine ) {
				$im = new Imagick( $src );
				$this->imagick_orient( $im );
				$im->setImageFormat( 'webp' );
				$im->setImageCompressionQuality( $quality );
				$im->setOption( 'webp:method', '6' );
				if ( $is_png ) {
					$im->setOption( 'webp:alpha-quality', '100' );
				}
				$im->stripImage();
				$ok = $im->writeImage( $dest );
				$im->clear();
				$im->destroy();
			} else {
				$img = $is_png ? @imagecreatefrompng( $src ) : @imagecreatefromjpeg( $src ); // phpcs:ignore
				if ( ! $img ) {
					return new WP_Error( 'w87c_read', 'Could not read the image.' );
				}
				if ( $is_png ) {
					if ( function_exists( 'imagepalettetotruecolor' ) ) {
						imagepalettetotruecolor( $img );
					}
					imagealphablending( $img, false );
					imagesavealpha( $img, true );
				} else {
					$img = $this->gd_orient( $img, $src );
				}
				$ok = imagewebp( $img, $dest, $quality );
				imagedestroy( $img );
			}
		} catch ( Exception $e ) {
			if ( file_exists( $dest ) ) {
				wp_delete_file( $dest );
			}
			return new WP_Error( 'w87c_convert', $e->getMessage() );
		}

		clearstatcache( true, $dest );
		if ( empty( $ok ) || ! file_exists( $dest ) || 0 === filesize( $dest ) ) {
			if ( file_exists( $dest ) ) {
				@unlink( $dest ); // phpcs:ignore
			}
			return new WP_Error( 'w87c_write', 'Could not write the WebP file (check folder permissions).' );
		}

		$webp = (int) filesize( $dest );
		if ( $webp >= $orig ) {
			@unlink( $dest ); // phpcs:ignore
			return false;
		}

		// Web server must be able to read it (an 0600 original would otherwise 403).
		self::make_readable( $dest );

		return array( $orig, $webp );
	}

	/**
	 * Ensure a file is readable by the web server: keep its current mode, but always
	 * add owner read/write and group/other read (0644). Hosts whose upload folders are
	 * 0711 otherwise produce 0600 files that Apache answers with 403.
	 *
	 * @param string $path Absolute file path.
	 * @return bool
	 */
	public static function make_readable( $path ) {
		if ( ! $path || ! is_file( $path ) ) {
			return false;
		}
		clearstatcache( true, $path );
		$perms = @fileperms( $path ); // phpcs:ignore
		$mode  = ( $perms ? ( $perms & 0777 ) : 0 ) | 0644;
		if ( $perms && ( $perms & 0777 ) === $mode ) {
			return true;
		}
		return @chmod( $path, $mode ); // phpcs:ignore
	}

	/**
	 * Runs last on new uploads: makes the original, every resized size and any
	 * WebP files this plugin wrote readable by the web server.
	 *
	 * @param array|mixed $meta Attachment metadata.
	 * @param int         $id   Attachment ID.
	 * @return array|mixed Unchanged metadata.
	 */
	public function fix_upload_permissions( $meta, $id ) {
		$file = get_attached_file( $id );
		if ( ! $file ) {
			return $meta;
		}
		$dir   = trailingslashit( dirname( $file ) );
		$paths = array( $file, $file . '.webp' );
		if ( is_array( $meta ) ) {
			if ( ! empty( $meta['original_image'] ) ) {
				$paths[] = $dir . $meta['original_image'];
				$paths[] = $dir . $meta['original_image'] . '.webp';
			}
			if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $size ) {
					if ( ! empty( $size['file'] ) ) {
						$paths[] = $dir . $size['file'];
						$paths[] = $dir . $size['file'] . '.webp';
					}
				}
			}
		}
		foreach ( array_unique( $paths ) as $p ) {
			if ( file_exists( $p ) ) {
				self::make_readable( $p );
			}
		}
		return $meta;
	}

	private function imagick_orient( Imagick $im ) {
		if ( method_exists( $im, 'autoOrient' ) ) {
			$im->autoOrient();
			return;
		}
		switch ( $im->getImageOrientation() ) {
			case Imagick::ORIENTATION_BOTTOMRIGHT:
				$im->rotateImage( '#000', 180 );
				break;
			case Imagick::ORIENTATION_RIGHTTOP:
				$im->rotateImage( '#000', 90 );
				break;
			case Imagick::ORIENTATION_LEFTBOTTOM:
				$im->rotateImage( '#000', -90 );
				break;
		}
		$im->setImageOrientation( Imagick::ORIENTATION_TOPLEFT );
	}

	private function gd_orient( $img, $src ) {
		if ( ! function_exists( 'exif_read_data' ) ) {
			return $img;
		}
		$exif = @exif_read_data( $src ); // phpcs:ignore
		if ( empty( $exif['Orientation'] ) ) {
			return $img;
		}
		$angle = array( 3 => 180, 6 => -90, 8 => 90 );
		$o     = (int) $exif['Orientation'];
		if ( isset( $angle[ $o ] ) ) {
			$rotated = imagerotate( $img, $angle[ $o ], 0 );
			if ( $rotated ) {
				imagedestroy( $img );
				return $rotated;
			}
		}
		return $img;
	}

	private function save_result( $id, $result ) {
		list( $status, $orig, $webp, $note ) = $result;
		update_post_meta( $id, self::META_STATUS, $status );
		update_post_meta( $id, self::META_ORIG, (int) $orig );
		update_post_meta( $id, self::META_WEBP, (int) $webp );
		if ( $note ) {
			update_post_meta( $id, self::META_NOTE, $note );
		} else {
			delete_post_meta( $id, self::META_NOTE );
		}
	}

	public function revert_attachment( $id ) {
		foreach ( self::attachment_files( $id ) as $src ) {
			if ( file_exists( $src . '.webp' ) ) {
				@unlink( $src . '.webp' ); // phpcs:ignore
			}
		}
		delete_post_meta( $id, self::META_STATUS );
		delete_post_meta( $id, self::META_ORIG );
		delete_post_meta( $id, self::META_WEBP );
		delete_post_meta( $id, self::META_NOTE );
	}

	/* ------------------------------------------------------------------
	 * Hooks for new uploads / edits / deletes
	 * ---------------------------------------------------------------- */

	public function on_metadata_update( $meta, $id ) {
		if ( ! self::settings()['auto'] || get_post_meta( $id, W87_Converter_Replacer::META_REPLACED, true ) ) {
			return $meta;
		}
		if ( ! in_array( get_post_mime_type( $id ), self::MIMES, true ) ) {
			return $meta;
		}
		$this->save_result( $id, $this->convert_attachment( $id, $meta ) );
		return $meta;
	}

	/** New uploads in replace mode: convert, then swap the files before WordPress saves the metadata. */
	public function on_generate_metadata( $meta, $id ) {
		$s = self::settings();
		if ( ! $s['auto'] || 'replace' !== $s['new_mode'] || ! is_array( $meta ) ) {
			return $meta;
		}
		if ( ! in_array( get_post_mime_type( $id ), self::MIMES, true ) ) {
			return $meta;
		}
		$result = $this->convert_attachment( $id, $meta );
		$this->save_result( $id, $result );
		if ( 'converted' !== $result[0] ) {
			return $meta;
		}
		$done = W87_Converter_Replacer::replace_attachment( $id, $meta, false );
		return is_wp_error( $done ) ? $meta : $done['meta'];
	}

	public function on_delete_file( $file ) {
		if ( is_string( $file ) && preg_match( '/\.(jpe?g|png)$/i', $file ) && file_exists( $file . '.webp' ) ) {
			@unlink( $file . '.webp' ); // phpcs:ignore
		}
		return $file;
	}

	/* ------------------------------------------------------------------
	 * Delivery: .htaccess (Apache / LiteSpeed)
	 * ---------------------------------------------------------------- */

	public static function htaccess_path() {
		return trailingslashit( wp_get_upload_dir()['basedir'] ) . '.htaccess';
	}

	public static function htaccess_rules() {
		$base = wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_PATH );
		$base = trailingslashit( $base ? $base : '/wp-content/uploads' );
		return array(
			'<IfModule mod_mime.c>',
			'AddType image/webp .webp',
			'</IfModule>',
			'<IfModule mod_rewrite.c>',
			'RewriteEngine On',
			'RewriteBase ' . $base,
			'# Replaced images: send old .jpg/.png links to the new .webp file',
			'RewriteCond %{REQUEST_FILENAME} !-f',
			'RewriteCond %{REQUEST_FILENAME} ^(.+)\\.(?:jpe?g|png)$ [NC]',
			'RewriteCond %1.webp -f',
			'RewriteRule ^(.+)\\.(?:jpe?g|png)$ $1.webp [NC,R=301,L]',
			'# Side-by-side copies: serve photo.jpg.webp to browsers that accept WebP',
			'RewriteCond %{HTTP_ACCEPT} image/webp',
			'RewriteCond %{REQUEST_FILENAME} -f',
			'RewriteCond %{REQUEST_FILENAME}.webp -f',
			'RewriteRule ^(.+)\.(jpe?g|png)$ $1.$2.webp [NC,T=image/webp,L]',
			'</IfModule>',
			'<IfModule mod_headers.c>',
			'<FilesMatch "\.(?i:jpe?g|png)(\.webp)?$">',
			'Header append Vary Accept',
			'</FilesMatch>',
			'</IfModule>',
		);
	}

	public function sync_htaccess() {
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		$path  = self::htaccess_path();
		$rules = ( 'htaccess' === self::effective_delivery() ) ? self::htaccess_rules() : array();

		if ( ! file_exists( $path ) && empty( $rules ) ) {
			return true;
		}
		if ( ( file_exists( $path ) && ! wp_is_writable( $path ) ) || ( ! file_exists( $path ) && ! wp_is_writable( dirname( $path ) ) ) ) {
			return false;
		}
		return insert_with_markers( $path, self::MARKER, $rules );
	}

	public static function htaccess_active() {
		$path = self::htaccess_path();
		if ( ! file_exists( $path ) ) {
			return false;
		}
		$contents = (string) @file_get_contents( $path ); // phpcs:ignore
		return false !== strpos( $contents, 'BEGIN ' . self::MARKER ) && false !== strpos( $contents, 'RewriteRule' );
	}

	/* ------------------------------------------------------------------
	 * Delivery: HTML rewrite (Nginx and other hosts)
	 * ---------------------------------------------------------------- */

	public function maybe_start_buffer() {
		if ( 'rewrite' !== self::effective_delivery() ) {
			return;
		}
		if ( is_admin() || is_feed() || wp_doing_ajax() || is_customize_preview() ) {
			return;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || isset( $_GET['fb-edit'] ) || isset( $_GET['builder'] ) ) { // phpcs:ignore
			return; // Leave Avada Live Builder alone.
		}
		ob_start( array( $this, 'rewrite_html' ) );
	}

	public function rewrite_html( $html ) {
		if ( ! is_string( $html ) || '' === $html || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$uploads = wp_get_upload_dir();
		$baseurl = preg_replace( '#^https?:#i', '', $uploads['baseurl'] ); // //host/wp-content/uploads
		$basedir = trailingslashit( $uploads['basedir'] );

		$pattern = '#(?:https?:)?' . preg_quote( $baseurl, '#' ) . '/([^\s"\'()<>,?]+?\.(?:jpe?g|png))(?=[\s"\'()<>,?]|$)#i';

		return preg_replace_callback(
			$pattern,
			function ( $m ) use ( $basedir ) {
				$relative = rawurldecode( $m[1] );
				if ( false !== strpos( $relative, '..' ) ) {
					return $m[0];
				}
				return file_exists( $basedir . $relative . '.webp' ) ? $m[0] . '.webp' : $m[0];
			},
			$html
		);
	}

	/* ------------------------------------------------------------------
	 * Queries & stats
	 * ---------------------------------------------------------------- */

	private function pending_ids( $limit ) {
		global $wpdb;
		$mimes = "'" . implode( "','", array_map( 'esc_sql', self::MIMES ) ) . "'";
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p
					 LEFT JOIN {$wpdb->postmeta} m ON ( m.post_id = p.ID AND m.meta_key = %s )
					 WHERE p.post_type = 'attachment' AND p.post_mime_type IN ( $mimes ) AND m.meta_id IS NULL
					 ORDER BY p.ID ASC LIMIT %d",
					self::META_STATUS,
					$limit
				)
			)
		);
	}

	private function processed_ids( $limit ) {
		global $wpdb;
		return array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT s.post_id FROM {$wpdb->postmeta} s
					 LEFT JOIN {$wpdb->postmeta} r ON ( r.post_id = s.post_id AND r.meta_key = %s )
					 WHERE s.meta_key = %s AND r.meta_id IS NULL
					 ORDER BY s.post_id ASC LIMIT %d",
					W87_Converter_Replacer::META_REPLACED,
					self::META_STATUS,
					$limit
				)
			)
		);
	}

	/** JPEG/PNG attachments that are converted (or not yet processed) and not replaced. */
	private function replaceable_ids( $limit ) {
		global $wpdb;
		$mimes = "'" . implode( "','", array_map( 'esc_sql', self::MIMES ) ) . "'";
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p
					 LEFT JOIN {$wpdb->postmeta} s ON ( s.post_id = p.ID AND s.meta_key = %s )
					 LEFT JOIN {$wpdb->postmeta} r ON ( r.post_id = p.ID AND r.meta_key = %s )
					 WHERE p.post_type = 'attachment' AND p.post_mime_type IN ( $mimes )
					   AND r.meta_id IS NULL AND ( s.meta_id IS NULL OR s.meta_value = 'converted' )
					 ORDER BY p.ID ASC LIMIT %d",
					self::META_STATUS,
					W87_Converter_Replacer::META_REPLACED,
					$limit
				)
			)
		);
	}

	private function meta_ids( $key, $limit, $exclude_key = '' ) {
		global $wpdb;
		if ( $exclude_key ) {
			return array_map(
				'intval',
				$wpdb->get_col(
					$wpdb->prepare(
						"SELECT a.post_id FROM {$wpdb->postmeta} a
						 LEFT JOIN {$wpdb->postmeta} x ON ( x.post_id = a.post_id AND x.meta_key = %s )
						 WHERE a.meta_key = %s AND x.meta_id IS NULL ORDER BY a.post_id ASC LIMIT %d",
						$exclude_key,
						$key,
						$limit
					)
				)
			);
		}
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY post_id ASC LIMIT %d", $key, $limit ) ) );
	}

	private function count_meta( $key, $exclude_key = '' ) {
		global $wpdb;
		if ( $exclude_key ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->postmeta} a
					 LEFT JOIN {$wpdb->postmeta} x ON ( x.post_id = a.post_id AND x.meta_key = %s )
					 WHERE a.meta_key = %s AND x.meta_id IS NULL",
					$exclude_key,
					$key
				)
			);
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", $key ) );
	}

	public function stats() {
		global $wpdb;
		$mimes = "'" . implode( "','", array_map( 'esc_sql', self::MIMES ) ) . "'";

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$replaced = $this->count_meta( W87_Converter_Replacer::META_REPLACED );
		$total    = $replaced + (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ( $mimes )" );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.meta_value AS status, COUNT(*) AS n,
				        SUM( CAST( o.meta_value AS UNSIGNED ) ) AS orig,
				        SUM( CAST( w.meta_value AS UNSIGNED ) ) AS webp
				 FROM {$wpdb->postmeta} s
				 LEFT JOIN {$wpdb->postmeta} o ON ( o.post_id = s.post_id AND o.meta_key = %s )
				 LEFT JOIN {$wpdb->postmeta} w ON ( w.post_id = s.post_id AND w.meta_key = %s )
				 WHERE s.meta_key = %s
				 GROUP BY s.meta_value",
				self::META_ORIG,
				self::META_WEBP,
				self::META_STATUS
			)
		);
		// phpcs:enable

		$out = array(
			'total'     => $total,
			'converted' => 0,
			'skipped'   => 0,
			'errors'    => 0,
			'orig'      => 0,
			'webp'      => 0,
		);
		foreach ( (array) $rows as $r ) {
			if ( 'converted' === $r->status ) {
				$out['converted'] = (int) $r->n;
				$out['orig']      = (int) $r->orig;
				$out['webp']      = (int) $r->webp;
			} elseif ( 'skipped' === $r->status ) {
				$out['skipped'] = (int) $r->n;
			} elseif ( 'error' === $r->status ) {
				$out['errors'] = (int) $r->n;
			}
		}
		$done             = $out['converted'] + $out['skipped'] + $out['errors'];
		$out['remaining'] = max( 0, $total - $done );
		$out['saved']     = max( 0, $out['orig'] - $out['webp'] );
		$out['saved_h']   = size_format( $out['saved'], 1 );
		$out['percent']   = $out['orig'] > 0 ? round( ( $out['saved'] / $out['orig'] ) * 100 ) : 0;
		$out['progress']  = $total > 0 ? round( ( $done / $total ) * 100, 1 ) : 100;
		$out['replaced']  = $replaced;
		$out['copies']    = max( 0, $done - $replaced );
		$out['backups']   = $this->count_meta( W87_Converter_Replacer::META_BACKUP, W87_Converter_Replacer::META_PURGED );
		$out['to_replace'] = max( 0, ( $out['converted'] + $out['remaining'] ) - $replaced );
		return $out;
	}

	private function recent_errors( $limit = 8 ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.post_id, n.meta_value AS note FROM {$wpdb->postmeta} s
				 LEFT JOIN {$wpdb->postmeta} n ON ( n.post_id = s.post_id AND n.meta_key = %s )
				 WHERE s.meta_key = %s AND s.meta_value = 'error'
				 ORDER BY s.post_id DESC LIMIT %d",
				self::META_NOTE,
				self::META_STATUS,
				$limit
			)
		);
	}

	/* ------------------------------------------------------------------
	 * AJAX
	 * ---------------------------------------------------------------- */

	private function guard() {
		check_ajax_referer( 'w87c_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'You do not have permission to do this.' ), 403 );
		}
	}

	public function ajax_convert_batch() {
		$this->guard();
		if ( ! self::engine() ) {
			wp_send_json_error( array( 'message' => 'This server cannot write WebP files. Ask the host to enable WebP in Imagick or GD.' ) );
		}
		$ids = $this->pending_ids( (int) self::settings()['batch_size'] );
		$log = array();
		foreach ( $ids as $id ) {
			$result = $this->convert_attachment( $id );
			$this->save_result( $id, $result );
			$log[] = array(
				'id'     => $id,
				'title'  => get_the_title( $id ),
				'status' => $result[0],
				'saved'  => $result[1] > 0 ? size_format( max( 0, $result[1] - $result[2] ), 1 ) : '',
				'note'   => $result[3],
			);
		}
		wp_send_json_success( array( 'log' => $log, 'stats' => $this->stats() ) );
	}

	public function ajax_revert_batch() {
		$this->guard();
		foreach ( $this->processed_ids( 20 ) as $id ) {
			$this->revert_attachment( $id );
		}
		wp_send_json_success( array( 'stats' => $this->stats() ) );
	}

	public function ajax_retry() {
		$this->guard();
		global $wpdb;
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value IN ( 'skipped', 'error' )",
				self::META_STATUS
			)
		);
		foreach ( $ids as $id ) {
			delete_post_meta( (int) $id, self::META_STATUS );
			delete_post_meta( (int) $id, self::META_NOTE );
		}
		wp_send_json_success( array( 'stats' => $this->stats() ) );
	}

	public function ajax_stats() {
		$this->guard();
		wp_send_json_success( array( 'stats' => $this->stats() ) );
	}

	/** Request a converted image the way a browser would and check what comes back. */
	public function ajax_test_delivery() {
		$this->guard();
		global $wpdb;
		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = 'converted' ORDER BY post_id DESC LIMIT 1",
				self::META_STATUS
			)
		);
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => 'Convert at least one image first, then run the test.' ) );
		}

		$method = self::effective_delivery();
		$url    = wp_get_attachment_url( $id );

		if ( 'rewrite' === $method ) {
			$ok = file_exists( get_attached_file( $id ) . '.webp' );
			wp_send_json_success(
				array(
					'ok'      => $ok,
					'message' => $ok
						? 'Page rewrite mode is on. Image links on your pages will point to the .webp versions. Check a page\'s source to confirm, and purge any page cache first.'
						: 'The WebP file for the test image is missing. Try converting again.',
				)
			);
		}
		if ( 'off' === $method ) {
			wp_send_json_error( array( 'message' => 'Delivery is turned off, so visitors still get the original files.' ) );
		}

		$res = wp_remote_get(
			add_query_arg( 'w87c', time(), $url ),
			array(
				'headers'   => array( 'Accept' => 'image/avif,image/webp,image/*,*/*;q=0.8' ),
				'timeout'   => 15,
				'sslverify' => false,
			)
		);
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => 'The site could not request its own image: ' . $res->get_error_message() ) );
		}
		$type = (string) wp_remote_retrieve_header( $res, 'content-type' );
		$ok   = false !== stripos( $type, 'webp' );
		wp_send_json_success(
			array(
				'ok'      => $ok,
				'message' => $ok
					? 'Working. Browsers asking for ' . wp_basename( $url ) . ' receive the WebP version.'
					: 'The server still returns ' . ( $type ? $type : 'the original file' ) . '. The host may block .htaccess rewrites (common on Nginx). Switch delivery to "Rewrite image links in page HTML" and test again.',
			)
		);
	}

	public function ajax_replace_batch() {
		$this->guard();
		if ( ! self::engine() ) {
			wp_send_json_error( array( 'message' => 'This server cannot write WebP files.' ) );
		}
		$ids = $this->replaceable_ids( (int) self::settings()['batch_size'] );
		$map = array();
		$log = array();
		foreach ( $ids as $id ) {
			if ( 'converted' !== get_post_meta( $id, self::META_STATUS, true ) ) {
				$result = $this->convert_attachment( $id );
				$this->save_result( $id, $result );
				if ( 'converted' !== $result[0] ) {
					$log[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => 'skipped', 'note' => $result[3] );
					continue;
				}
			}
			$done = W87_Converter_Replacer::replace_attachment( $id );
			if ( is_wp_error( $done ) ) {
				// Mark so the loop can't get stuck on it; it stays a JPEG/PNG with its WebP copy.
				update_post_meta( $id, self::META_STATUS, 'skipped' );
				update_post_meta( $id, self::META_NOTE, $done->get_error_message() );
				$log[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => 'skipped', 'note' => $done->get_error_message() );
				continue;
			}
			$map  += $done['map'];
			$log[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => 'replaced', 'note' => count( $done['map'] ) . ' files' );
		}
		$rows = W87_Converter_Replacer::replace_urls( $map );
		wp_send_json_success( array( 'log' => $log, 'rows' => $rows, 'stats' => $this->stats() ) );
	}

	public function ajax_restore_batch() {
		$this->guard();
		$ids = $this->meta_ids( W87_Converter_Replacer::META_REPLACED, 10 );
		$map = array();
		$log = array();
		foreach ( $ids as $id ) {
			$reverse = W87_Converter_Replacer::restore_attachment( $id );
			if ( is_wp_error( $reverse ) ) {
				// Originals are gone: keep it as WebP but stop tracking it as restorable.
				delete_post_meta( $id, W87_Converter_Replacer::META_REPLACED );
				$log[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => 'error', 'note' => $reverse->get_error_message() );
				continue;
			}
			$map  += $reverse;
			$log[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'status' => 'restored', 'note' => '' );
		}
		W87_Converter_Replacer::replace_urls( $map );
		wp_send_json_success( array( 'log' => $log, 'stats' => $this->stats() ) );
	}

	public function ajax_purge_batch() {
		$this->guard();
		foreach ( $this->meta_ids( W87_Converter_Replacer::META_BACKUP, 25, W87_Converter_Replacer::META_PURGED ) as $id ) {
			W87_Converter_Replacer::purge_backup( $id );
		}
		wp_send_json_success( array( 'stats' => $this->stats() ) );
	}

	public function ajax_finish() {
		$this->guard();
		W87_Converter_Replacer::flush_caches();
		wp_send_json_success( array( 'stats' => $this->stats() ) );
	}

	/* ------------------------------------------------------------------
	 * Admin UI
	 * ---------------------------------------------------------------- */

	public function admin_menu() {
		add_media_page( 'W87 WebP&amp;M Converter', 'W87 WebP&amp;M Converter', 'manage_options', 'w87-converter', array( $this, 'render_page' ) );
	}

	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'upload.php?page=w87-converter' ) ) . '">Open converter</a>' );
		return $links;
	}

	public function assets( $hook ) {
		if ( 'media_page_w87-converter' !== $hook ) {
			return;
		}
		// With W87 Core active, use its shared tokens so Light, Dark and brand
		// colours match every other W87 screen.
		$deps = wp_style_is( 'w87-core-tokens', 'registered' ) ? array( 'w87-core-tokens' ) : array();
		wp_enqueue_style( 'w87c-admin', W87_CONVERTER_URL . 'assets/admin.css', $deps, W87_CONVERTER_VERSION );
		wp_enqueue_script( 'w87c-admin', W87_CONVERTER_URL . 'assets/admin.js', array( 'jquery' ), W87_CONVERTER_VERSION, true );
		wp_localize_script(
			'w87c-admin',
			'W87C',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'w87c_nonce' ),
			)
		);
	}

	public function render_page() {
		$s        = self::settings();
		$st       = $this->stats();
		$engine   = self::engine();
		$delivery = self::effective_delivery();
		$errors   = $this->recent_errors();
		$labels   = array(
			'htaccess' => 'Server rule (.htaccess)',
			'rewrite'  => 'Page HTML rewrite',
			'off'      => 'Off',
		);
		?>
		<div class="wrap w87c<?php echo defined( 'W87_CORE_VERSION' ) ? ' w87-core-app' : ''; ?>">
			<header class="w87c-head">
				<div>
					<h1>W87 WebP&amp;M Converter</h1>
					<p class="w87c-sub">Creates a WebP copy of every JPEG and PNG and a WebM copy of every video in the Media Library. Originals stay exactly as they are.</p>
				</div>
				<span class="w87c-brand">W87</span>
			</header>

			<?php if ( ! $engine ) : ?>
				<div class="notice notice-error"><p><strong>This server cannot create WebP files.</strong> Neither Imagick nor GD has WebP support enabled. Ask your host to enable it, then reload this page.</p></div>
			<?php endif; ?>

			<section class="w87c-panel w87c-run" aria-labelledby="w87c-run-title">
				<h2 id="w87c-run-title" class="screen-reader-text">Conversion</h2>

				<div class="w87c-meter">
					<div class="w87c-saved">
						<span class="w87c-saved-num" data-stat="saved_h"><?php echo esc_html( $st['saved'] ? $st['saved_h'] : '0 B' ); ?></span>
						<span class="w87c-saved-label">saved so far<span data-stat="percent_label"><?php echo $st['percent'] ? esc_html( ', ' . $st['percent'] . '% smaller' ) : ''; ?></span></span>
					</div>
					<div class="w87c-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $st['progress'] ); ?>" aria-label="Library progress">
						<span style="width:<?php echo esc_attr( $st['progress'] ); ?>%"></span>
					</div>
					<dl class="w87c-counts">
						<div><dt>Images</dt><dd data-stat="total"><?php echo esc_html( number_format_i18n( $st['total'] ) ); ?></dd></div>
						<div><dt>Converted</dt><dd data-stat="converted"><?php echo esc_html( number_format_i18n( $st['converted'] ) ); ?></dd></div>
						<div><dt>Left to do</dt><dd data-stat="remaining"><?php echo esc_html( number_format_i18n( $st['remaining'] ) ); ?></dd></div>
						<div><dt>Kept as original</dt><dd data-stat="skipped"><?php echo esc_html( number_format_i18n( $st['skipped'] ) ); ?></dd></div>
						<div><dt>Failed</dt><dd data-stat="errors"><?php echo esc_html( number_format_i18n( $st['errors'] ) ); ?></dd></div>
					</dl>
				</div>

				<div class="w87c-actions">
					<button type="button" class="button button-primary button-hero" id="w87c-start" <?php disabled( ! $engine || 0 === $st['remaining'] ); ?>>
						<?php echo $st['converted'] ? 'Convert remaining images' : 'Convert library'; ?>
					</button>
					<button type="button" class="button button-hero" id="w87c-pause" hidden>Pause</button>
					<p class="w87c-hint" id="w87c-status" aria-live="polite">
						<?php
						if ( 0 === $st['total'] ) {
							echo 'No JPEG or PNG images in the Media Library yet.';
						} elseif ( 0 === $st['remaining'] ) {
							echo 'Every image has been processed.';
						} else {
							echo 'Keep this tab open while it runs. You can pause and pick up later.';
						}
						?>
					</p>
				</div>

				<ol class="w87c-log" id="w87c-log" aria-label="Recently processed"></ol>
			</section>

			<section class="w87c-panel w87c-replace" aria-labelledby="w87c-replace-title">
				<div class="w87c-replace-head">
					<div>
						<h2 id="w87c-replace-title">Replace originals with WebP</h2>
						<p>Turns each JPEG and PNG into a real WebP image in the Media Library. Links in pages, Avada layouts, theme options and products are updated to the new .webp files. The originals are moved to <code>uploads/<?php echo esc_html( W87_Converter_Replacer::BACKUP_DIR ); ?>/</code>, so you can restore them any time.</p>
					</div>
					<dl class="w87c-mini">
						<div><dt>Replaced</dt><dd data-stat="replaced"><?php echo esc_html( number_format_i18n( $st['replaced'] ) ); ?></dd></div>
						<div><dt>Still JPEG/PNG</dt><dd data-stat="to_replace"><?php echo esc_html( number_format_i18n( $st['to_replace'] ) ); ?></dd></div>
						<div><dt>Restorable</dt><dd data-stat="backups"><?php echo esc_html( number_format_i18n( $st['backups'] ) ); ?></dd></div>
					</dl>
				</div>

				<div class="w87c-warn">
					<strong>Before you run this:</strong> take a full backup (Duplicator), and run it on staging first. Images written into theme or plugin files (not the database) keep their old links; on Apache and LiteSpeed those old links are redirected to the new .webp automatically.
				</div>

				<div class="w87c-actions w87c-actions-flat">
					<button type="button" class="button button-primary" id="w87c-replace" <?php disabled( ! $engine || 0 === $st['to_replace'] ); ?>>Replace originals with WebP</button>
					<button type="button" class="button" id="w87c-replace-pause" hidden>Pause</button>
					<button type="button" class="button" id="w87c-restore" <?php disabled( 0 === $st['replaced'] ); ?>>Restore originals</button>
					<button type="button" class="button w87c-danger" id="w87c-purge" <?php disabled( 0 === $st['backups'] ); ?>>Delete backed-up originals</button>
				</div>
				<p class="w87c-hint w87c-pad" id="w87c-replace-status" aria-live="polite"></p>
				<ol class="w87c-log" id="w87c-replace-log" aria-label="Recently replaced"></ol>
			</section>

			<div class="w87c-grid">
				<section class="w87c-panel">
					<h2>Settings</h2>
					<form method="post" action="options.php">
						<?php settings_fields( 'w87c_settings_group' ); ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="w87c-quality">Quality</label></th>
								<td>
									<input type="number" id="w87c-quality" name="<?php echo esc_attr( self::OPTION ); ?>[quality]" value="<?php echo esc_attr( $s['quality'] ); ?>" min="40" max="100" class="small-text">
									<p class="description">82 is the sweet spot for product photos. Go to 88–90 for hero images where detail matters most.</p>
								</td>
							</tr>
							<tr>
								<th scope="row">New uploads</th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[auto]" value="1" <?php checked( $s['auto'] ); ?>> Convert new images automatically when they're uploaded</label>
									<fieldset class="w87c-radios">
										<legend class="screen-reader-text">What to do with new uploads</legend>
										<label><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[new_mode]" value="copy" <?php checked( $s['new_mode'], 'copy' ); ?>> Keep the original and add a WebP copy</label>
										<label><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[new_mode]" value="replace" <?php checked( $s['new_mode'], 'replace' ); ?>> Replace the original with WebP (original is backed up)</label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row">Resized sizes</th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[sizes]" value="1" <?php checked( $s['sizes'] ); ?>> Save thumbnails and resized sizes of new uploads as WebP</label>
									<p class="description">WordPress writes the smaller sizes straight to WebP, so they are much lighter. The uploaded original is kept and images already in the library are not changed.<?php echo W87_Converter_Sizes::supported() ? '' : ' <strong>Not available: this server\'s image editor cannot write WebP.</strong>'; ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="w87c-delivery">Serve WebP by</label></th>
								<td>
									<select id="w87c-delivery" name="<?php echo esc_attr( self::OPTION ); ?>[delivery]">
										<option value="auto" <?php selected( $s['delivery'], 'auto' ); ?>>Detect automatically (recommended)</option>
										<option value="htaccess" <?php selected( $s['delivery'], 'htaccess' ); ?>>Server rule in uploads/.htaccess (Apache, LiteSpeed)</option>
										<option value="rewrite" <?php selected( $s['delivery'], 'rewrite' ); ?>>Rewrite image links in page HTML (Nginx)</option>
										<option value="off" <?php selected( $s['delivery'], 'off' ); ?>>Don't serve WebP yet</option>
									</select>
									<p class="description">Currently using: <strong><?php echo esc_html( $labels[ $delivery ] ); ?></strong>. Image URLs saved in pages and Avada layouts never change, so nothing breaks if you turn this plugin off.</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="w87c-batch">Images per step</label></th>
								<td>
									<input type="number" id="w87c-batch" name="<?php echo esc_attr( self::OPTION ); ?>[batch_size]" value="<?php echo esc_attr( $s['batch_size'] ); ?>" min="1" max="20" class="small-text">
									<p class="description">Lower this to 1–2 on budget shared hosting if steps time out.</p>
								</td>
							</tr>
						</table>
						<?php submit_button( 'Save settings' ); ?>
					</form>
				</section>

				<section class="w87c-panel">
					<h2>Server check</h2>
					<ul class="w87c-checks">
						<li class="<?php echo $engine ? 'is-ok' : 'is-bad'; ?>">
							<strong>WebP encoder</strong>
							<span><?php echo $engine ? esc_html( 'imagick' === $engine ? 'Imagick' : 'GD' ) : 'Not available'; ?></span>
						</li>
						<li class="<?php echo self::server_supports_htaccess() ? 'is-ok' : 'is-info'; ?>">
							<strong>Web server</strong>
							<span><?php echo esc_html( isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown' ); ?></span>
						</li>
						<?php if ( 'htaccess' === $delivery ) : ?>
						<li class="<?php echo self::htaccess_active() ? 'is-ok' : 'is-bad'; ?>">
							<strong>Server rule</strong>
							<span><?php echo self::htaccess_active() ? 'Installed in uploads/.htaccess' : 'Could not write uploads/.htaccess — check folder permissions'; ?></span>
						</li>
						<?php endif; ?>
					</ul>
					<p><button type="button" class="button" id="w87c-test">Test delivery</button></p>
					<p class="w87c-test-result" id="w87c-test-result" aria-live="polite"></p>

					<h3>Start over</h3>
					<p class="description">Retry images that were kept as originals or failed, for example after raising the quality.</p>
					<p><button type="button" class="button" id="w87c-retry" <?php disabled( 0 === ( $st['skipped'] + $st['errors'] ) ); ?>>Retry kept and failed images</button></p>
					<p class="description">Remove every WebP copy this plugin made. Originals are not touched.</p>
					<p><button type="button" class="button w87c-danger" id="w87c-revert" <?php disabled( 0 === $st['copies'] ); ?>>Remove all WebP copies</button></p>
				</section>
			</div>

			<?php if ( $errors ) : ?>
			<section class="w87c-panel">
				<h2>Recent failures</h2>
				<ul class="w87c-errors">
					<?php foreach ( $errors as $e ) : ?>
						<li><a href="<?php echo esc_url( get_edit_post_link( $e->post_id ) ); ?>"><?php echo esc_html( get_the_title( $e->post_id ) ? get_the_title( $e->post_id ) : '#' . $e->post_id ); ?></a> — <?php echo esc_html( $e->note ); ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
			<?php endif; ?>
			<?php do_action( 'w87c_after_page' ); ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Lifecycle
	 * ---------------------------------------------------------------- */

	public static function activate() {
		W87_Converter_Migration::run();
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		self::instance()->sync_htaccess();
	}

	public static function deactivate() {
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		$path = self::htaccess_path();
		if ( file_exists( $path ) && wp_is_writable( $path ) ) {
			insert_with_markers( $path, self::MARKER, array() );
		}
	}
}

register_activation_hook( __FILE__, array( 'W87_Converter', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'W87_Converter', 'deactivate' ) );
W87_Converter_Migration::hooks();
add_action( 'plugins_loaded', array( 'W87_Converter', 'instance' ) );
add_action( 'plugins_loaded', array( 'W87_Converter_Video', 'instance' ) );
add_action( 'plugins_loaded', array( 'W87_Converter_Sizes', 'init' ) );
