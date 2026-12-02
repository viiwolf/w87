<?php
/**
 * [w87_lumi] gallery shortcode.
 *
 * Mixed galleries, in order, one item per line:
 *
 *   [w87_lumi columns="3" mode="minimal"]
 *   123
 *   https://www.youtube.com/watch?v=XXXXXXXXXXX | Sunset drive
 *   456
 *   https://example.com/wp-content/uploads/clip.mp4 | Dune flight | 789
 *   [/w87_lumi]
 *
 * Each line: an attachment ID (image or video), or a video URL, optionally
 * followed by "| Title" and "| poster attachment ID".
 * Attribute shortcuts: ids="1,2,3" videos="URL|Title, URL".
 *
 * A W87 Medi gallery (needs W87 Core 0.13 or later): [w87_lumi folder="slug"].
 * Its order, layout, columns, viewer mode and captions come from the gallery's
 * settings in W87 Medi > Lumi > Galleries; attributes given here win.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Shortcode {

	/** @var int */
	private static $count = 0;

	public static function init() {
		add_shortcode( 'w87_lumi', array( __CLASS__, 'render' ) );
	}

	/**
	 * Parse and validate a video URL. Returns [type, url, id] or null.
	 * Only YouTube, Vimeo and direct MP4/WebM/OGG files over http(s) are allowed.
	 */
	public static function parse_video( $url ) {
		$url = trim( (string) $url );
		// Site-relative paths, e.g. /wp-content/uploads/clip.mp4.
		if ( '' !== $url && '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
			$url = home_url( $url );
		}
		// Syntax check only (no DNS lookups while rendering a page).
		if ( '' === $url || strlen( $url ) > 2000 || false === filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return null;
		}
		$parts = wp_parse_url( $url );
		if ( empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return null;
		}
		$host = strtolower( isset( $parts['host'] ) ? $parts['host'] : '' );
		$host = preg_replace( '/^(www|m)\./', '', $host );

		if ( in_array( $host, array( 'youtube.com', 'youtu.be', 'youtube-nocookie.com' ), true ) ) {
			if ( preg_match( '~(?:v=|youtu\.be/|embed/|shorts/|/v/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
				return array( 'youtube', 'https://www.youtube.com/watch?v=' . $m[1], $m[1] );
			}
			return null;
		}
		if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) ) {
			if ( preg_match( '~vimeo\.com/(?:video/)?(\d{4,12})~', $url, $m ) ) {
				return array( 'vimeo', 'https://vimeo.com/' . $m[1], $m[1] );
			}
			return null;
		}
		$path = isset( $parts['path'] ) ? $parts['path'] : '';
		if ( preg_match( '/\.(mp4|webm|ogv|ogg|m4v|mov)$/i', $path ) ) {
			return array( 'video', esc_url_raw( $url ), '' );
		}
		return null;
	}

	public static function render( $atts, $content = '' ) {
		$given   = is_array( $atts ) ? $atts : array();
		$folder  = isset( $given['folder'] ) ? trim( (string) $given['folder'] ) : '';
		$gallery = '' !== $folder ? self::gallery( $folder ) : null;
		$atts    = shortcode_atts(
			array(
				'ids'      => '',
				'videos'   => '',
				'folder'   => '',
				'columns'  => 3,
				'layout'   => 'grid',
				'size'     => 'medium_large',
				'mode'     => '',
				'captions' => 'yes',
				'class'    => '',
			),
			$atts,
			'w87_lumi'
		);
		if ( $gallery ) {
			foreach ( array( 'columns', 'layout', 'mode' ) as $key ) {
				if ( ! isset( $given[ $key ] ) && isset( $gallery[ $key ] ) ) {
					$atts[ $key ] = $gallery[ $key ];
				}
			}
			if ( ! isset( $given['captions'] ) && isset( $gallery['captions'] ) ) {
				$atts['captions'] = $gallery['captions'] ? 'yes' : 'no';
			}
			$atts['ids'] = implode( ',', array_map( 'absint', (array) $gallery['ids'] ) );
		} elseif ( '' !== $folder ) {
			return current_user_can( 'edit_posts' ) ? '<p class="lumi-grid-empty">' . esc_html__( 'W87 Lumi: this gallery folder was not found, or W87 Core is not active.', 'w87-lumi' ) . '</p>' : '';
		}

		$lines = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) $atts['ids'] ) ) ) as $id ) {
			$lines[] = $id;
		}
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) $atts['videos'] ) ) ) as $v ) {
			$lines[] = $v;
		}
		if ( $content ) {
			$text = wp_strip_all_tags( str_replace( array( '<br />', '<br>', '<br/>', '</p>' ), "\n", $content ) );
			foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
				$line = trim( html_entity_decode( $line, ENT_QUOTES, 'UTF-8' ) );
				if ( '' !== $line ) {
					$lines[] = $line;
				}
			}
		}

		$items = array();
		foreach ( $lines as $line ) {
			$item = self::item_from_line( $line, $atts['size'] );
			if ( $item ) {
				$items[] = $item;
			}
		}
		if ( ! $items ) {
			return current_user_can( 'edit_posts' ) ? '<p class="lumi-grid-empty">' . esc_html__( 'W87 Lumi: no valid images or videos in this gallery.', 'w87-lumi' ) . '</p>' : '';
		}

		self::$count++;
		$gallery = 'lumi-sc-' . get_the_ID() . '-' . self::$count;
		$cols    = max( 1, min( 6, (int) $atts['columns'] ) );
		$mode    = in_array( $atts['mode'], array( 'studio', 'minimal' ), true ) ? $atts['mode'] : '';
		$classes = 'lumi-grid lumi-cols-' . $cols . ( 'masonry' === $atts['layout'] ? ' lumi-masonry' : '' ) . ( $atts['class'] ? ' ' . implode( ' ', array_map( 'sanitize_html_class', explode( ' ', $atts['class'] ) ) ) : '' );

		$html = '<div class="' . esc_attr( $classes ) . '" data-lumi-gallery="' . esc_attr( $gallery ) . '"' . ( $mode ? ' data-lumi-mode="' . esc_attr( $mode ) . '"' : '' ) . '>';
		foreach ( $items as $it ) {
			$html .= '<a class="lumi-grid-item' . ( 'image' !== $it['type'] ? ' lumi-grid-video' : '' ) . '" href="' . esc_url( $it['src'] ) . '" data-lumi data-lumi-type="' . esc_attr( $it['type'] ) . '"';
			if ( $it['title'] ) {
				$html .= ' data-lumi-title="' . esc_attr( $it['title'] ) . '"';
			}
			if ( 'yes' === $atts['captions'] && $it['caption'] ) {
				$html .= ' data-lumi-caption="' . esc_attr( $it['caption'] ) . '"';
			}
			if ( $it['poster'] ) {
				$html .= ' data-lumi-poster="' . esc_url( $it['poster'] ) . '"';
			}
			$html .= '>';
			if ( $it['thumb'] ) {
				$html .= '<img src="' . esc_url( $it['thumb'] ) . '" alt="' . esc_attr( $it['alt'] ) . '" loading="lazy" decoding="async">';
			} else {
				$html .= '<span class="lumi-grid-placeholder" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $it['alt'] ) . '</span>';
			}
			if ( 'image' !== $it['type'] ) {
				$html .= '<span class="lumi-grid-play" aria-hidden="true"></span>';
			}
			$html .= '</a>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * A W87 Medi gallery by folder ID or slug, from W87 Core. Null when the
	 * folder does not exist or W87 Core is not active.
	 *
	 * @param string $folder Folder ID or slug.
	 * @return array|null
	 */
	public static function gallery( $folder ) {
		$folder  = ctype_digit( (string) $folder ) ? absint( $folder ) : sanitize_title( (string) $folder );
		$gallery = apply_filters( 'w87_medi_gallery', null, $folder );
		return is_array( $gallery ) && isset( $gallery['ids'] ) ? $gallery : null;
	}

	private static function item_from_line( $line, $size ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		$first = $parts[0];
		$title = isset( $parts[1] ) ? sanitize_text_field( $parts[1] ) : '';

		// Attachment ID.
		if ( ctype_digit( $first ) ) {
			$id   = (int) $first;
			$post = get_post( $id );
			if ( ! $post || 'attachment' !== $post->post_type ) {
				return null;
			}
			$mime    = get_post_mime_type( $id );
			$alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			$caption = trim( (string) wp_get_attachment_caption( $id ) );
			$name    = $title ? $title : ( $alt ? $alt : get_the_title( $id ) );

			if ( 0 === strpos( (string) $mime, 'image/' ) ) {
				$thumb = wp_get_attachment_image_url( $id, $size );
				return array(
					'type'    => 'image',
					'src'     => wp_get_attachment_url( $id ),
					'thumb'   => $thumb ? $thumb : wp_get_attachment_url( $id ),
					'title'   => $name,
					'caption' => $caption,
					'alt'     => $alt ? $alt : $name,
					'poster'  => '',
				);
			}
			if ( 0 === strpos( (string) $mime, 'video/' ) ) {
				$poster_id = get_post_thumbnail_id( $id );
				$poster    = $poster_id ? wp_get_attachment_image_url( $poster_id, $size ) : '';
				return array(
					'type'    => 'video',
					'src'     => wp_get_attachment_url( $id ),
					'thumb'   => $poster,
					'title'   => $name,
					'caption' => $caption,
					'alt'     => $name,
					'poster'  => $poster_id ? wp_get_attachment_image_url( $poster_id, 'full' ) : '',
				);
			}
			return null;
		}

		// Video URL.
		$v = self::parse_video( $first );
		if ( ! $v ) {
			return null;
		}
		$poster = '';
		$thumb  = '';
		if ( isset( $parts[2] ) && ctype_digit( $parts[2] ) ) {
			$thumb  = (string) wp_get_attachment_image_url( (int) $parts[2], $size );
			$poster = (string) wp_get_attachment_image_url( (int) $parts[2], 'full' );
		} elseif ( 'youtube' === $v[0] ) {
			$thumb = 'https://i.ytimg.com/vi/' . $v[2] . '/hqdefault.jpg';
		}
		return array(
			'type'    => $v[0],
			'src'     => $v[1],
			'thumb'   => $thumb,
			'title'   => $title,
			'caption' => '',
			'alt'     => $title ? $title : __( 'Video', 'w87-lumi' ),
			'poster'  => $poster,
		);
	}
}
