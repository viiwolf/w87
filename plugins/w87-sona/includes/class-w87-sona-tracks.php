<?php
/**
 * Track data from Media Library audio attachments.
 *
 * Title comes from the attachment title; artist, album and length from the
 * ID3 data WordPress reads on upload; artwork from the cover image WordPress
 * extracts from the file (stored as the attachment's featured image).
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Tracks {

	/**
	 * @param int[] $ids Attachment IDs, in play order.
	 * @return array[] Public track data. Non-audio or non-public items are skipped.
	 */
	public static function get( $ids ) {
		$out = array();
		foreach ( array_unique( array_map( 'absint', (array) $ids ) ) as $id ) {
			$track = self::one( $id );
			if ( $track ) {
				$out[] = $track;
			}
		}
		return $out;
	}

	/**
	 * @param int $id Attachment ID.
	 * @return array|null
	 */
	public static function one( $id ) {
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type || 0 !== strpos( (string) $post->post_mime_type, 'audio/' ) ) {
			return null;
		}
		if ( $post->post_parent ) {
			$parent = get_post( $post->post_parent );
			if ( $parent && 'publish' !== get_post_status( $parent ) && ! current_user_can( 'read_post', $parent->ID ) ) {
				return null;
			}
		}

		$src = wp_get_attachment_url( $id );
		if ( ! $src ) {
			return null;
		}

		$meta   = wp_get_attachment_metadata( $id );
		$meta   = is_array( $meta ) ? $meta : array();
		$art_id = (int) get_post_thumbnail_id( $id );

		$title = get_the_title( $post );
		if ( '' === $title && ! empty( $meta['title'] ) ) {
			$title = $meta['title'];
		}

		return array(
			'id'       => $id,
			'src'      => $src,
			'type'     => $post->post_mime_type,
			'title'    => wp_strip_all_tags( $title ),
			'artist'   => isset( $meta['artist'] ) ? wp_strip_all_tags( (string) $meta['artist'] ) : '',
			'album'    => isset( $meta['album'] ) ? wp_strip_all_tags( (string) $meta['album'] ) : '',
			'duration' => isset( $meta['length'] ) ? (int) $meta['length'] : 0,
			'art'      => $art_id ? (string) wp_get_attachment_image_url( $art_id, 'medium_large' ) : '',
			'thumb'    => $art_id ? (string) wp_get_attachment_image_url( $art_id, 'thumbnail' ) : '',
		);
	}

	/**
	 * Seconds as m:ss or h:mm:ss.
	 */
	public static function fmt( $sec ) {
		$sec = (int) $sec;
		$h   = (int) floor( $sec / 3600 );
		$m   = (int) floor( ( $sec % 3600 ) / 60 );
		$s   = $sec % 60;
		return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
	}

	/**
	 * Read-only REST endpoint so hash links ("#sona-play-123") can play any public audio file.
	 */
	public static function register_rest() {
		register_rest_route(
			'w87-sona/v1',
			'/tracks',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'required'          => true,
						'sanitize_callback' => function ( $v ) {
							return array_slice( array_filter( array_map( 'absint', explode( ',', (string) $v ) ) ), 0, 50 );
						},
					),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					return rest_ensure_response( self::get( $req->get_param( 'ids' ) ) );
				},
			)
		);
	}
}
