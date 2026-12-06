<?php
/**
 * AJAX search behind the page pickers.
 *
 * @package W87\Lumi\Kit
 */

namespace W87\Lumi\Kit\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Page and post search for pickers. The nonce action equals the AJAX action.
 */
final class PageSearch {

	/**
	 * Register the AJAX handler.
	 *
	 * @param string   $action     AJAX action (also the nonce action).
	 * @param string   $capability Capability required.
	 * @param string[] $post_types Post types to search.
	 * @return void
	 */
	public static function register( $action, $capability, array $post_types = array( 'page' ) ) {
		add_action(
			'wp_ajax_' . $action,
			static function () use ( $action, $capability, $post_types ) {
				self::respond( $action, $capability, $post_types );
			}
		);
	}

	/**
	 * Answer one search request with JSON.
	 *
	 * @param string   $action     Nonce action.
	 * @param string   $capability Capability.
	 * @param string[] $post_types Post types.
	 * @return void
	 */
	public static function respond( $action, $capability, array $post_types ) {
		check_ajax_referer( $action, 'nonce' );
		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$args = array(
			'post_type'      => 1 === count( $post_types ) ? $post_types[0] : $post_types,
			'post_status'    => array( 'publish', 'private', 'draft', 'future', 'pending' ),
			'posts_per_page' => 20,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);
		if ( '' !== $q ) {
			if ( ctype_digit( $q ) ) {
				$args['post__in'] = array( (int) $q );
			} else {
				$args['s'] = $q;
			}
		}
		$out = array();
		foreach ( get_posts( $args ) as $p ) {
			$out[] = array(
				'id'     => $p->ID,
				'title'  => self::label( $p ),
				'status' => $p->post_status,
			);
		}
		wp_send_json_success( $out );
	}

	/**
	 * Readable label: parent › title, post type when not a page, status when not published.
	 *
	 * @param \WP_Post $p Post.
	 * @return string
	 */
	public static function label( $p ) {
		$title = get_the_title( $p );
		$title = '' === $title ? sprintf( '#%d', $p->ID ) : $title;
		if ( $p->post_parent ) {
			$parent = get_the_title( $p->post_parent );
			$title  = $parent ? $parent . ' › ' . $title : $title;
		}
		if ( 'page' !== $p->post_type ) {
			$type = get_post_type_object( $p->post_type );
			if ( $type ) {
				$title .= ' (' . strtolower( $type->labels->singular_name ) . ')';
			}
		}
		if ( 'publish' !== $p->post_status ) {
			$title .= ' (' . $p->post_status . ')';
		}
		return wp_strip_all_tags( $title );
	}
}
