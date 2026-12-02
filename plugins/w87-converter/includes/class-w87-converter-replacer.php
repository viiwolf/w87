<?php
/**
 * Replace mode: turns converted attachments into real WebP attachments.
 *
 * For each attachment:
 *  - photo.jpg.webp copies are renamed to photo.webp
 *  - the original JPEG/PNG files are MOVED to uploads/w87c-originals/ (same sub-folders)
 *  - the attachment's file path, metadata and MIME type are switched to WebP
 *  - every URL in posts, post meta, term meta and options is updated
 *    (serialized data and JSON-escaped URLs are handled safely)
 *  - a snapshot is stored so the whole thing can be restored
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class W87_Converter_Replacer {

	const META_REPLACED = '_w87c_replaced';
	const META_BACKUP   = '_w87c_backup';
	const META_PURGED   = '_w87c_backup_purged';
	const BACKUP_DIR    = 'w87c-originals';

	/** Meta keys that must never be touched by the URL search/replace. */
	private static $protected_keys = array(
		'_w87c_backup',
		'_wp_attached_file',
		'_wp_attachment_metadata',
		'_wp_attachment_backup_sizes',
	);

	/* ------------------------------------------------------------------
	 * Paths
	 * ---------------------------------------------------------------- */

	public static function basedir() {
		return trailingslashit( wp_normalize_path( wp_get_upload_dir()['basedir'] ) );
	}

	public static function backup_root() {
		// After an upgrade where the backup folder could not be renamed, keep using the earlier one.
		$dir = (string) get_option( 'w87c_backup_dir', '' );
		$dir = '' !== $dir ? sanitize_file_name( $dir ) : self::BACKUP_DIR;
		return self::basedir() . $dir . '/';
	}

	/** Absolute path -> path relative to uploads, e.g. 2026/07/photo.jpg */
	private static function rel( $abs ) {
		$abs  = wp_normalize_path( $abs );
		$base = self::basedir();
		return 0 === strpos( $abs, $base ) ? substr( $abs, strlen( $base ) ) : false;
	}

	/** Choose a free .webp name for a file: photo.jpg -> photo.webp (or photo-jpg.webp on collision). */
	private static function target_name( $src, array $taken ) {
		$dir  = trailingslashit( dirname( $src ) );
		$ext  = strtolower( pathinfo( $src, PATHINFO_EXTENSION ) );
		$stem = pathinfo( $src, PATHINFO_FILENAME );

		$candidates = array( $stem . '.webp', $stem . '-' . $ext . '.webp' );
		for ( $i = 1; $i < 50; $i++ ) {
			$candidates[] = $stem . '-' . $ext . '-' . $i . '.webp';
		}
		foreach ( $candidates as $name ) {
			$path = $dir . $name;
			if ( ! file_exists( $path ) && ! in_array( $path, $taken, true ) ) {
				return $path;
			}
		}
		return false;
	}

	private static function move( $from, $to ) {
		wp_mkdir_p( dirname( $to ) );
		$moved = @rename( $from, $to ); // phpcs:ignore
		if ( ! $moved && @copy( $from, $to ) ) { // phpcs:ignore -- cross-device fallback.
			@unlink( $from ); // phpcs:ignore
			$moved = true;
		}
		if ( $moved && class_exists( 'W87_Converter' ) ) {
			W87_Converter::make_readable( $to );
		}
		return $moved;
	}

	/* ------------------------------------------------------------------
	 * Replace one attachment
	 * ---------------------------------------------------------------- */

	/**
	 * @param int        $id
	 * @param array|null $meta        Attachment metadata (pass it when called from a metadata filter).
	 * @param bool       $write_meta  Save metadata ourselves (false when a filter will save it).
	 * @return array|WP_Error  array( 'map' => old_rel => new_rel, 'meta' => new metadata )
	 */
	public static function replace_attachment( $id, $meta = null, $write_meta = true ) {
		if ( get_post_meta( $id, self::META_REPLACED, true ) ) {
			return new WP_Error( 'w87c_done', 'Already replaced.' );
		}
		if ( null === $meta ) {
			$meta = wp_get_attachment_metadata( $id );
		}
		$meta = is_array( $meta ) ? $meta : array();

		$attached = get_post_meta( $id, '_wp_attached_file', true );
		$main     = get_attached_file( $id );
		if ( ! $main || ! file_exists( $main ) ) {
			return new WP_Error( 'w87c_missing', 'The image file is missing on the server.' );
		}
		$dir = trailingslashit( wp_normalize_path( dirname( $main ) ) );

		// Every source file and the WebP copy that belongs to it.
		$sources = array( 'main' => wp_normalize_path( $main ) );
		if ( ! empty( $meta['original_image'] ) ) {
			$sources['original'] = $dir . wp_basename( $meta['original_image'] );
		}
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size => $data ) {
				if ( ! empty( $data['file'] ) ) {
					$sources[ 'size:' . $size ] = $dir . wp_basename( $data['file'] );
				}
			}
		}

		// The main file must have a WebP copy, otherwise we leave the attachment alone.
		if ( ! file_exists( $sources['main'] . '.webp' ) ) {
			return new WP_Error( 'w87c_nocopy', 'No WebP copy for the main image (it was kept as original).' );
		}

		$snapshot = array(
			'attached_file' => $attached,
			'meta'          => $meta,
			'mime'          => get_post_mime_type( $id ),
			'map'           => array(),
			'date'          => time(),
		);

		$map     = array();   // old_rel => new_rel
		$renamed = array();   // new_abs per source file
		$taken   = array();

		foreach ( array_unique( $sources ) as $src ) {
			if ( isset( $renamed[ $src ] ) ) {
				continue;
			}
			$copy = $src . '.webp';
			if ( ! file_exists( $src ) || ! file_exists( $copy ) ) {
				continue; // This size stays as it is (e.g. WebP would have been larger).
			}
			$target = self::target_name( $src, $taken );
			if ( ! $target ) {
				continue;
			}
			$old_rel = self::rel( $src );
			$new_rel = self::rel( $target );
			if ( false === $old_rel || false === $new_rel ) {
				continue;
			}

			// 1) Move original to backup. 2) Promote the WebP copy.
			$backup = self::backup_root() . $old_rel;
			if ( ! self::move( $src, $backup ) ) {
				continue;
			}
			if ( ! self::move( $copy, $target ) ) {
				self::move( $backup, $src ); // Put it back.
				continue;
			}

			$taken[]          = $target;
			$renamed[ $src ]  = $target;
			$map[ $old_rel ]  = $new_rel;
		}

		if ( ! isset( $renamed[ $sources['main'] ] ) ) {
			// Main file failed: undo anything we moved.
			foreach ( $map as $old_rel => $new_rel ) {
				self::move( self::basedir() . $new_rel, self::basedir() . $old_rel . '.webp' );
				self::move( self::backup_root() . $old_rel, self::basedir() . $old_rel );
			}
			return new WP_Error( 'w87c_move', 'Could not move files (check folder permissions).' );
		}

		// Rebuild metadata.
		$new_main = $renamed[ $sources['main'] ];
		$new_meta = $meta;
		if ( ! empty( $new_meta['file'] ) ) {
			$new_meta['file'] = self::swap_basename( $new_meta['file'], $new_main );
		}
		if ( isset( $new_meta['filesize'] ) ) {
			$new_meta['filesize'] = (int) filesize( $new_main );
		}
		if ( isset( $sources['original'] ) && isset( $renamed[ $sources['original'] ] ) ) {
			$new_meta['original_image'] = wp_basename( $renamed[ $sources['original'] ] );
		}
		if ( ! empty( $new_meta['sizes'] ) ) {
			foreach ( $new_meta['sizes'] as $size => $data ) {
				$src = $dir . wp_basename( $data['file'] );
				if ( isset( $renamed[ $src ] ) ) {
					$new_meta['sizes'][ $size ]['file']      = wp_basename( $renamed[ $src ] );
					$new_meta['sizes'][ $size ]['mime-type'] = 'image/webp';
					if ( isset( $data['filesize'] ) ) {
						$new_meta['sizes'][ $size ]['filesize'] = (int) filesize( $renamed[ $src ] );
					}
				}
			}
		}

		// Save attachment record.
		global $wpdb;
		$snapshot['map'] = $map;
		update_post_meta( $id, self::META_BACKUP, $snapshot );
		update_post_meta( $id, '_wp_attached_file', self::swap_basename( $attached, $new_main ) );
		if ( $write_meta ) {
			update_post_meta( $id, '_wp_attachment_metadata', $new_meta );
		}
		$wpdb->update( $wpdb->posts, array( 'post_mime_type' => 'image/webp' ), array( 'ID' => $id ) );
		update_post_meta( $id, self::META_REPLACED, 1 );
		clean_post_cache( $id );

		return array(
			'map'  => $map,
			'meta' => $new_meta,
		);
	}

	private static function swap_basename( $path, $new_abs ) {
		$d = dirname( $path );
		$b = wp_basename( $new_abs );
		return ( '.' === $d || '' === $d ) ? $b : trailingslashit( $d ) . $b;
	}

	/* ------------------------------------------------------------------
	 * Restore one attachment
	 * ---------------------------------------------------------------- */

	/** @return array|WP_Error reverse map (new_rel => old_rel) for URL restore. */
	public static function restore_attachment( $id ) {
		$snap = get_post_meta( $id, self::META_BACKUP, true );
		if ( ! is_array( $snap ) || empty( $snap['map'] ) ) {
			return new WP_Error( 'w87c_nosnap', 'No backup record for this image.' );
		}
		if ( get_post_meta( $id, self::META_PURGED, true ) ) {
			return new WP_Error( 'w87c_purged', 'The original files for this image were deleted, so it cannot be restored.' );
		}

		$base    = self::basedir();
		$reverse = array();
		foreach ( $snap['map'] as $old_rel => $new_rel ) {
			$backup = self::backup_root() . $old_rel;
			if ( ! file_exists( $backup ) ) {
				continue;
			}
			self::move( $backup, $base . $old_rel );
			// Keep the WebP as a side-by-side copy again.
			if ( file_exists( $base . $new_rel ) ) {
				self::move( $base . $new_rel, $base . $old_rel . '.webp' );
			}
			$reverse[ $new_rel ] = $old_rel;
		}

		global $wpdb;
		update_post_meta( $id, '_wp_attached_file', $snap['attached_file'] );
		update_post_meta( $id, '_wp_attachment_metadata', $snap['meta'] );
		$wpdb->update( $wpdb->posts, array( 'post_mime_type' => $snap['mime'] ), array( 'ID' => $id ) );
		delete_post_meta( $id, self::META_REPLACED );
		delete_post_meta( $id, self::META_BACKUP );
		clean_post_cache( $id );

		return $reverse;
	}

	/** Permanently delete the backed-up originals for one attachment. */
	public static function purge_backup( $id ) {
		$snap = get_post_meta( $id, self::META_BACKUP, true );
		if ( is_array( $snap ) && ! empty( $snap['map'] ) ) {
			foreach ( array_keys( $snap['map'] ) as $old_rel ) {
				$f = self::backup_root() . $old_rel;
				if ( file_exists( $f ) ) {
					@unlink( $f ); // phpcs:ignore
				}
			}
		}
		update_post_meta( $id, self::META_PURGED, 1 );
	}

	/** When an attachment is deleted from the Media Library, drop its backups too. */
	public static function on_delete_attachment( $id ) {
		if ( get_post_meta( $id, self::META_BACKUP, true ) ) {
			self::purge_backup( $id );
		}
	}

	/* ------------------------------------------------------------------
	 * Database URL replacement
	 * ---------------------------------------------------------------- */

	/**
	 * Replace uploads paths everywhere in the database.
	 * $map is old_rel => new_rel (relative to uploads). Returns rows changed.
	 */
	public static function replace_urls( array $map ) {
		if ( empty( $map ) ) {
			return 0;
		}

		// Build search pairs: plain and JSON-escaped (Avada stores both).
		$pairs = array();
		foreach ( $map as $old => $new ) {
			// A stored link to the side-by-side copy (photo.jpg.webp) also moves to the new file.
			$pairs[ 'uploads/' . $old . '.webp' ] = 'uploads/' . $new;
			$pairs[ str_replace( '/', '\/', 'uploads/' . $old . '.webp' ) ] = str_replace( '/', '\/', 'uploads/' . $new );
			$pairs[ 'uploads/' . $old ] = 'uploads/' . $new;
			$pairs[ str_replace( '/', '\/', 'uploads/' . $old ) ] = str_replace( '/', '\/', 'uploads/' . $new );
		}
		// Longest first so "photo-150x150.jpg" is never hit by a shorter key.
		uksort(
			$pairs,
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);

		global $wpdb;
		$changed = 0;
		$seen    = array( 'posts' => array(), 'postmeta' => array(), 'termmeta' => array(), 'options' => array() );
		$names   = array_unique( array_map( 'wp_basename', array_keys( $map ) ) );

		foreach ( $names as $name ) {
			$like = '%' . $wpdb->esc_like( $name ) . '%';

			// Posts (pages, Avada layouts, products, blocks...). Revisions are skipped.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_type <> 'revision' AND ( post_content LIKE %s OR post_excerpt LIKE %s )", $like, $like ) );
			foreach ( $rows as $r ) {
				if ( isset( $seen['posts'][ $r->ID ] ) ) {
					continue;
				}
				$c = self::deep_replace( $r->post_content, $pairs );
				$e = self::deep_replace( $r->post_excerpt, $pairs );
				if ( $c !== $r->post_content || $e !== $r->post_excerpt ) {
					$wpdb->update( $wpdb->posts, array( 'post_content' => $c, 'post_excerpt' => $e ), array( 'ID' => $r->ID ) );
					clean_post_cache( $r->ID );
					$seen['posts'][ $r->ID ] = true;
					$changed++;
				}
			}

			// Post meta (Avada page options, builder data, SEO images...).
			$keys = "'" . implode( "','", array_map( 'esc_sql', self::$protected_keys ) ) . "'";
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key NOT IN ( $keys ) AND meta_value LIKE %s", $like ) );
			foreach ( $rows as $r ) {
				$v = self::deep_replace( $r->meta_value, $pairs );
				if ( $v !== $r->meta_value ) {
					$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $v ), array( 'meta_id' => $r->meta_id ) );
					wp_cache_delete( $r->post_id, 'post_meta' );
					$changed++;
				}
			}

			// Term meta (category images).
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, term_id, meta_value FROM {$wpdb->termmeta} WHERE meta_value LIKE %s", $like ) );
			foreach ( $rows as $r ) {
				$v = self::deep_replace( $r->meta_value, $pairs );
				if ( $v !== $r->meta_value ) {
					$wpdb->update( $wpdb->termmeta, array( 'meta_value' => $v ), array( 'meta_id' => $r->meta_id ) );
					wp_cache_delete( $r->term_id, 'term_meta' );
					$changed++;
				}
			}

			// Options (Avada global options: logos, backgrounds, custom CSS...).
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_id, option_name, option_value FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_value LIKE %s", $wpdb->esc_like( '_transient' ) . '%', $like ) );
			foreach ( $rows as $r ) {
				$v = self::deep_replace( $r->option_value, $pairs );
				if ( $v !== $r->option_value ) {
					$wpdb->update( $wpdb->options, array( 'option_value' => $v ), array( 'option_id' => $r->option_id ) );
					wp_cache_delete( $r->option_name, 'options' );
					$changed++;
				}
			}
		}

		if ( $changed ) {
			wp_cache_delete( 'alloptions', 'options' );
		}
		return $changed;
	}

	/** String replace that is safe for serialized PHP data. */
	public static function deep_replace( $value, array $pairs ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return $value;
		}
		if ( is_serialized( $value ) ) {
			$data = @unserialize( $value, array( 'allowed_classes' => false ) ); // phpcs:ignore
			if ( false === $data && 'b:0;' !== $value ) {
				return $value; // Corrupt serialized data: leave it alone.
			}
			return serialize( self::walk( $data, $pairs ) ); // phpcs:ignore
		}
		return strtr( $value, $pairs );
	}

	private static function walk( $data, array $pairs ) {
		if ( is_string( $data ) ) {
			return is_serialized( $data ) ? self::deep_replace( $data, $pairs ) : strtr( $data, $pairs );
		}
		if ( is_array( $data ) ) {
			foreach ( $data as $k => $v ) {
				$data[ $k ] = self::walk( $v, $pairs );
			}
			return $data;
		}
		if ( is_object( $data ) && ! ( $data instanceof __PHP_Incomplete_Class ) ) {
			foreach ( get_object_vars( $data ) as $k => $v ) {
				$data->$k = self::walk( $v, $pairs );
			}
		}
		return $data;
	}

	/** Clear Avada and WordPress caches after a run so pages rebuild with the new URLs. */
	public static function flush_caches() {
		if ( function_exists( 'fusion_reset_all_caches' ) ) {
			fusion_reset_all_caches();
		}
		wp_cache_flush();
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
	}
}
