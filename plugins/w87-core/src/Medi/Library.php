<?php
/**
 * W87 Medi library queries, item data, SEO checks and usage.
 *
 * @package W87Core
 */

namespace W87\Core\Medi;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the Media Library. Everything shown comes from WordPress's own records.
 */
final class Library {

	const SORTS    = array( 'newest', 'oldest', 'name', 'name-desc' );
	const TYPES    = array( 'all', 'visual', 'image', 'video', 'audio', 'document' );
	const PER_PAGE = array( 24, 48, 96 );
	const UNFILED  = -1;
	const LARGE_KB = 500;
	const WIDE_PX  = 2560;

	/**
	 * Clean query arguments. Pure.
	 *
	 * @param array $raw Raw arguments.
	 * @return array{folder:int,type:string,search:string,sort:string,page:int,per_page:int}
	 */
	public static function args( array $raw ) {
		$sort     = isset( $raw['sort'] ) && in_array( $raw['sort'], self::SORTS, true ) ? $raw['sort'] : 'newest';
		$type     = isset( $raw['type'] ) && in_array( $raw['type'], self::TYPES, true ) ? $raw['type'] : 'all';
		$per_page = isset( $raw['per_page'] ) && in_array( (int) $raw['per_page'], self::PER_PAGE, true ) ? (int) $raw['per_page'] : 24;
		$folder   = isset( $raw['folder'] ) ? (int) $raw['folder'] : 0;
		$search   = isset( $raw['search'] ) && is_string( $raw['search'] ) ? trim( wp_strip_all_tags( $raw['search'] ) ) : '';
		return array(
			'folder'   => $folder < self::UNFILED ? 0 : $folder,
			'type'     => $type,
			'search'   => function_exists( 'mb_substr' ) ? mb_substr( $search, 0, 100 ) : substr( $search, 0, 100 ),
			'sort'     => $sort,
			'page'     => max( 1, isset( $raw['page'] ) ? (int) $raw['page'] : 1 ),
			'per_page' => $per_page,
		);
	}

	/**
	 * MIME type prefixes for a type filter, or null for everything. Pure.
	 *
	 * @param string $type One of TYPES.
	 * @return string[]|null
	 */
	public static function mime_prefixes( $type ) {
		$map = array(
			'visual'   => array( 'image', 'video' ),
			'image'    => array( 'image' ),
			'video'    => array( 'video' ),
			'audio'    => array( 'audio' ),
			'document' => array( 'application', 'text' ),
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : null;
	}

	/**
	 * WP_Query arguments for cleaned arguments. Pure.
	 *
	 * @param array $args From args().
	 * @return array
	 */
	public static function query_args( array $args ) {
		$order = array(
			'newest'    => array( 'date', 'DESC' ),
			'oldest'    => array( 'date', 'ASC' ),
			'name'      => array( 'title', 'ASC' ),
			'name-desc' => array( 'title', 'DESC' ),
		);
		$q     = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => $args['per_page'],
			'paged'          => $args['page'],
			'orderby'        => $order[ $args['sort'] ][0],
			'order'          => $order[ $args['sort'] ][1],
		);
		$mimes = self::mime_prefixes( $args['type'] );
		if ( null !== $mimes ) {
			$q['post_mime_type'] = 1 === count( $mimes ) ? $mimes[0] : $mimes;
		}
		if ( '' !== $args['search'] ) {
			$q['s'] = $args['search'];
		}
		if ( $args['folder'] > 0 ) {
			$q['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy'         => Folders::TAXONOMY,
					'terms'            => array( $args['folder'] ),
					'include_children' => true,
				),
			);
		} elseif ( self::UNFILED === $args['folder'] ) {
			$q['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Folders::TAXONOMY,
					'operator' => 'NOT EXISTS',
				),
			);
		}
		return $q;
	}

	/**
	 * SEO checks for one file. Each check can be verified by hand. Pure.
	 *
	 * @param array $item Item from item().
	 * @return array<int,array{key:string,label:string,pass:bool}>
	 */
	public static function seo( array $item ) {
		$name     = strtolower( pathinfo( (string) $item['filename'], PATHINFO_FILENAME ) );
		$alt      = trim( (string) $item['alt'] );
		$is_image = 0 === strpos( (string) $item['mime'], 'image/' );
		$generic  = (bool) preg_match( '/^(img|dsc|dscn|dcim|pxl|photo|image|screenshot|screen-shot|untitled|whatsapp-image)?[-_ ]?[\d_ -]*$/', $name ) || (bool) preg_match( '/^(img|dsc|dscn|pxl)[-_]?\d/', $name );
		$checks   = array(
			array(
				'key'   => 'filename',
				'label' => __( 'Descriptive file name', 'w87-core' ),
				'pass'  => '' !== $name && ! $generic,
			),
		);
		if ( $is_image ) {
			$checks[] = array(
				'key'   => 'alt',
				'label' => __( 'Has alt text', 'w87-core' ),
				'pass'  => '' !== $alt,
			);
			$checks[] = array(
				'key'   => 'alt-words',
				'label' => __( 'Alt text describes the image (not the file name)', 'w87-core' ),
				'pass'  => '' !== $alt && strtolower( str_replace( array( '-', '_' ), ' ', $name ) ) !== strtolower( $alt ),
			);
			$checks[] = array(
				'key'   => 'size',
				/* translators: %d: size limit in kilobytes */
				'label' => sprintf( __( 'File is under %d KB', 'w87-core' ), self::LARGE_KB ),
				'pass'  => (int) $item['filesize'] > 0 && (int) $item['filesize'] <= self::LARGE_KB * 1024,
			);
			$checks[] = array(
				'key'   => 'width',
				/* translators: %d: width in pixels */
				'label' => sprintf( __( 'No wider than %d px', 'w87-core' ), self::WIDE_PX ),
				'pass'  => (int) $item['width'] <= self::WIDE_PX,
			);
			$checks[] = array(
				'key'   => 'format',
				'label' => __( 'Modern format (WebP or AVIF) or SVG', 'w87-core' ),
				'pass'  => in_array( $item['mime'], array( 'image/webp', 'image/avif', 'image/svg+xml' ), true ),
			);
		}
		if ( 0 === strpos( (string) $item['mime'], 'audio/' ) ) {
			$checks[] = array(
				'key'   => 'title',
				'label' => __( 'Has a title that is not the file name', 'w87-core' ),
				'pass'  => '' !== trim( (string) $item['title'] ) && pathinfo( (string) $item['filename'], PATHINFO_FILENAME ) !== trim( (string) $item['title'] ),
			);
			$checks[] = array(
				'key'   => 'artist',
				'label' => __( 'Artist is filled in', 'w87-core' ),
				'pass'  => ! empty( $item['artist'] ),
			);
			$checks[] = array(
				'key'   => 'album',
				'label' => __( 'Album is filled in', 'w87-core' ),
				'pass'  => ! empty( $item['album'] ),
			);
			$checks[] = array(
				'key'   => 'description',
				'label' => __( 'Has a description', 'w87-core' ),
				'pass'  => '' !== trim( wp_strip_all_tags( (string) $item['description'] ) ),
			);
			$checks[] = array(
				'key'   => 'poster',
				'label' => __( 'Has a track poster image', 'w87-core' ),
				'pass'  => ! empty( $item['poster'] ),
			);
			$checks[] = array(
				'key'   => 'format',
				'label' => __( 'Plays in every browser (MP3 or M4A/AAC)', 'w87-core' ),
				'pass'  => in_array( $item['mime'], array( 'audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/aac' ), true ),
			);
		}
		return $checks;
	}

	/**
	 * Does a piece of post content use this attachment? Looks for the ID markers
	 * WordPress, the block editor and Avada write, then for the file's URL stem.
	 * Pure.
	 *
	 * @param string $content Post content.
	 * @param int    $id      Attachment ID.
	 * @param string $stem    File URL without extension and size suffix, or ''.
	 * @return bool
	 */
	public static function content_uses( $content, $id, $stem = '' ) {
		$content = (string) $content;
		$id      = (int) $id;
		$markers = array(
			'/wp-image-' . $id . '\b/',
			'/"id"\s*:\s*' . $id . '\b/',
			'/\bimage_id="' . $id . '(\||")/',
			'/\b(ids|include)="[\d,\s]*\b' . $id . '\b[\d,\s]*"/',
			'/\[audio[^\]]*\bid="' . $id . '"/',
		);
		foreach ( $markers as $pattern ) {
			if ( preg_match( $pattern, $content ) ) {
				return true;
			}
		}
		return '' !== $stem && false !== strpos( $content, $stem );
	}

	/**
	 * How a thumbnail should sit in its tile: 'contain' for logos and other
	 * transparent images (SVG, PNG or WebP with alpha), 'cover' for the rest.
	 * Reads only the file header. Pure.
	 *
	 * @param string $mime  MIME type.
	 * @param string $bytes First 32 bytes of the file, or ''.
	 * @return string
	 */
	public static function fit( $mime, $bytes ) {
		if ( 'image/svg+xml' === $mime ) {
			return 'contain';
		}
		$bytes = (string) $bytes;
		if ( 'image/png' === $mime && strlen( $bytes ) > 25 && "\x89PNG" === substr( $bytes, 0, 4 ) ) {
			return in_array( ord( $bytes[25] ), array( 4, 6 ), true ) ? 'contain' : 'cover';
		}
		if ( 'image/webp' === $mime && strlen( $bytes ) > 24 && 'RIFF' === substr( $bytes, 0, 4 ) && 'WEBP' === substr( $bytes, 8, 4 ) ) {
			$chunk = substr( $bytes, 12, 4 );
			if ( 'VP8X' === $chunk ) {
				return ( ord( $bytes[20] ) & 0x10 ) ? 'contain' : 'cover';
			}
			if ( 'VP8L' === $chunk ) {
				return ( ( ord( $bytes[24] ) >> 4 ) & 1 ) ? 'contain' : 'cover';
			}
		}
		return 'cover';
	}

	/**
	 * URL stem of a file: the upload URL without extension. Pure.
	 *
	 * @param string $url File URL.
	 * @return string
	 */
	public static function stem( $url ) {
		$url = (string) $url;
		$dot = strrpos( $url, '.' );
		return false === $dot || $dot < strrpos( $url, '/' ) ? $url : substr( $url, 0, $dot );
	}

	/**
	 * Item data for one attachment.
	 *
	 * @param \WP_Post $post Attachment.
	 * @return array
	 */
	public function item( $post ) {
		$id   = (int) $post->ID;
		$meta = wp_get_attachment_metadata( $id );
		$meta = is_array( $meta ) ? $meta : array();
		$file = get_attached_file( $id );
		$size = isset( $meta['filesize'] ) ? (int) $meta['filesize'] : 0;
		if ( ! $size && $file && file_exists( $file ) ) {
			$size = (int) filesize( $file );
		}
		$mime        = (string) $post->post_mime_type;
		$thumb       = wp_get_attachment_image_src( $id, 'medium' );
		$icon        = wp_mime_type_icon( $id );
		$terms       = wp_get_object_terms( $id, Folders::TAXONOMY, array( 'fields' => 'ids' ) );
		$item        = array(
			'id'          => $id,
			'title'       => get_the_title( $id ),
			'filename'    => $file ? wp_basename( $file ) : wp_basename( (string) wp_get_attachment_url( $id ) ),
			'mime'        => $mime,
			'kind'        => strtok( $mime, '/' ),
			'url'         => (string) wp_get_attachment_url( $id ),
			'thumb'       => $thumb ? (string) $thumb[0] : ( $icon ? (string) $icon : '' ),
			'width'       => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
			'height'      => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
			'filesize'    => $size,
			'date'        => get_the_date( 'c', $post ),
			'date_label'  => get_the_date( '', $post ),
			'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'caption'     => (string) $post->post_excerpt,
			'description' => (string) $post->post_content,
			'folders'     => is_array( $terms ) ? array_map( 'intval', $terms ) : array(),
			'edit_url'    => (string) get_edit_post_link( $id, 'raw' ),
			'can_edit'    => current_user_can( 'edit_post', $id ),
			'can_delete'  => current_user_can( 'delete_post', $id ),
		);
		$item['fit'] = self::fit( $mime, $file && file_exists( $file ) ? (string) file_get_contents( $file, false, null, 0, 32 ) : '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- 32 header bytes of a local upload.
		if ( 'image' === $item['kind'] ) {
			$large         = wp_get_attachment_image_src( $id, 'large' );
			$item['large'] = $large ? (string) $large[0] : $item['url'];
		}
		if ( 'audio' === $item['kind'] || 'video' === $item['kind'] ) {
			$poster        = (int) get_post_thumbnail_id( $id );
			$src           = $poster ? wp_get_attachment_image_src( $poster, 'medium' ) : false;
			$item         += array(
				'duration'   => isset( $meta['length_formatted'] ) ? (string) $meta['length_formatted'] : '',
				'artist'     => isset( $meta['artist'] ) ? (string) $meta['artist'] : '',
				'album'      => isset( $meta['album'] ) ? (string) $meta['album'] : '',
				'genre'      => isset( $meta['genre'] ) ? (string) $meta['genre'] : '',
				'poster'     => $src ? $poster : 0,
				'poster_url' => $src ? (string) $src[0] : '',
			);
			$item['thumb'] = $item['poster_url'];
		}
		$item['seo'] = self::seo( $item );
		return $item;
	}

	/**
	 * One page of media.
	 *
	 * @param array $raw Raw arguments.
	 * @return array{items:array,total:int,pages:int,args:array}
	 */
	public function page( array $raw ) {
		$args  = self::args( $raw );
		$query = new \WP_Query( self::query_args( $args ) );
		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = $this->item( $post );
		}
		return array(
			'items' => $items,
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
			'args'  => $args,
		);
	}

	/**
	 * Where an attachment is used: featured images and post content.
	 *
	 * @param int $id Attachment ID.
	 * @return array<int,array{id:int,title:string,type:string,status:string,how:string,edit_url:string}>
	 */
	public function usage( $id ) {
		global $wpdb;
		$id    = (int) $id;
		$found = array();
		$add   = static function ( $post_id, $how ) use ( &$found ) {
			$post_id = (int) $post_id;
			if ( isset( $found[ $post_id ] ) ) {
				return;
			}
			$post = get_post( $post_id );
			if ( ! $post || 'revision' === $post->post_type || ! current_user_can( 'read_post', $post_id ) ) {
				return;
			}
			$type              = get_post_type_object( $post->post_type );
			$found[ $post_id ] = array(
				'id'       => $post_id,
				'title'    => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'w87-core' ),
				'type'     => $type ? $type->labels->singular_name : $post->post_type,
				'status'   => $post->post_status,
				'how'      => $how,
				'edit_url' => (string) get_edit_post_link( $post_id, 'raw' ),
			);
		};

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$thumbs = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 50", (string) $id ) );
		foreach ( $thumbs as $post_id ) {
			$add( $post_id, __( 'Featured image', 'w87-core' ) );
		}

		$url  = (string) wp_get_attachment_url( $id );
		$stem = self::stem( $url );
		$base = $stem ? wp_basename( $stem ) : '';
		// Narrow with SQL, confirm with content_uses().
		$likes = array( '%wp-image-' . $id . '%', '%"id":' . $id . '%', '%image_id="' . $id . '%' );
		if ( '' !== $base ) {
			$likes[] = '%' . $wpdb->esc_like( $base ) . '%';
		}
		$where = implode( ' OR ', array_fill( 0, count( $likes ), 'post_content LIKE %s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders are built above.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND post_status NOT IN ('trash','auto-draft') AND ( $where ) LIMIT 100", $likes ) );
		foreach ( $rows as $row ) {
			if ( self::content_uses( $row->post_content, $id, $stem ) ) {
				$add( $row->ID, __( 'In the content', 'w87-core' ) );
			}
		}
		return array_values( $found );
	}

	/**
	 * Save the text fields of an attachment.
	 *
	 * @param int   $id     Attachment ID.
	 * @param array $fields title, alt, caption, description (any subset).
	 * @return true|\WP_Error
	 */
	public function save( $id, array $fields ) {
		$id   = (int) $id;
		$post = array( 'ID' => $id );
		if ( isset( $fields['title'] ) ) {
			$post['post_title'] = sanitize_text_field( $fields['title'] );
		}
		if ( isset( $fields['caption'] ) ) {
			$post['post_excerpt'] = wp_kses_post( $fields['caption'] );
		}
		if ( isset( $fields['description'] ) ) {
			$post['post_content'] = wp_kses_post( $fields['description'] );
		}
		if ( count( $post ) > 1 ) {
			$result = wp_update_post( wp_slash( $post ), true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		if ( isset( $fields['alt'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $fields['alt'] ) );
		}
		$tags = array_intersect_key( $fields, array_flip( array( 'artist', 'album', 'genre' ) ) );
		if ( $tags ) {
			// Same place WordPress keeps ID3 tags, so the native screens and
			// players see the same values.
			$meta = wp_get_attachment_metadata( $id );
			$meta = is_array( $meta ) ? $meta : array();
			foreach ( $tags as $key => $value ) {
				$meta[ $key ] = sanitize_text_field( $value );
			}
			wp_update_attachment_metadata( $id, $meta );
		}
		if ( isset( $fields['poster'] ) ) {
			$poster = (int) $fields['poster'];
			if ( 0 === $poster ) {
				delete_post_thumbnail( $id );
			} elseif ( wp_attachment_is_image( $poster ) ) {
				set_post_thumbnail( $id, $poster );
			} else {
				return new \WP_Error( 'w87_medi_poster', __( 'The poster must be an image from the Media Library.', 'w87-core' ), array( 'status' => 400 ) );
			}
		}
		return true;
	}
}
