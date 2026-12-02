<?php
/**
 * Pages and Posts lists: thumbnail, author avatar, template, status pill,
 * last-modified date and a basic SEO check.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Post types that get the richer list.
 *
 * @return string[]
 */
function w87cc_list_types() {
	return apply_filters( 'w87cc_list_types', array( 'page', 'post' ) );
}

/**
 * Hook the columns for the current list screen only.
 *
 * @param WP_Screen $screen Screen.
 */
function w87cc_list_screen( $screen ) {
	if ( ! w87cc_enabled() || ! w87cc_get( 'list_enhance' ) || 'edit' !== $screen->base || ! in_array( $screen->post_type, w87cc_list_types(), true ) ) {
		return;
	}
	$type = $screen->post_type;
	add_filter( "manage_{$type}_posts_columns", 'w87cc_list_columns', 99999 );
	add_action( "manage_{$type}_posts_custom_column", 'w87cc_list_cell', 10, 2 );
	add_filter( "manage_{$screen->id}_sortable_columns", 'w87cc_list_sortable' );
	add_filter( 'default_hidden_columns', 'w87cc_list_hidden', 10, 2 );
}
add_action( 'current_screen', 'w87cc_list_screen' );

/**
 * Columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function w87cc_list_columns( $columns ) {
	global $typenow;
	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'cb' === $key ) {
			$out[ $key ]        = $label;
			$out['w87_thumb'] = '<span class="screen-reader-text">' . esc_html__( 'Thumbnail', 'w87-command-center' ) . '</span>';
			continue;
		}
		if ( 'author' === $key ) {
			$out['w87_author'] = __( 'Author', 'w87-command-center' );
			continue;
		}
		if ( 'date' === $key ) {
			continue;
		}
		$out[ $key ] = $label;
	}
	if ( ! isset( $out['w87_thumb'] ) ) {
		$out = array_merge( array( 'w87_thumb' => '' ), $out );
	}
	if ( 'page' === $typenow ) {
		$out['w87_template'] = __( 'Template', 'w87-command-center' );
	}
	$out['w87_status']   = __( 'Status', 'w87-command-center' );
	$out['w87_modified'] = __( 'Last Modified', 'w87-command-center' );
	if ( w87cc_get( 'seo_column' ) ) {
		$out['w87_seo'] = __( 'SEO', 'w87-command-center' ) . ' <span class="w87cc-tip" tabindex="0" title="' . esc_attr__( 'Basic on-page check: title length, meta description or excerpt, featured image, 300+ words, subheadings and a clean URL. Not a full SEO audit.', 'w87-command-center' ) . '">' . w87cc_icon( 'info' ) . '</span>';
	}
	return $out;
}

/**
 * Sortable columns.
 *
 * @param array $columns Sortable.
 * @return array
 */
function w87cc_list_sortable( $columns ) {
	$columns['w87_modified'] = array( 'modified', true );
	$columns['w87_author']   = 'author';
	return $columns;
}

/**
 * Hide the comments count by default (still available in Screen Options).
 *
 * @param array     $hidden Hidden columns.
 * @param WP_Screen $screen Screen.
 * @return array
 */
function w87cc_list_hidden( $hidden, $screen ) {
	if ( 'edit' === $screen->base && in_array( $screen->post_type, w87cc_list_types(), true ) ) {
		$hidden[] = 'comments';
	}
	return $hidden;
}

/**
 * Cell output.
 *
 * @param string $column  Column.
 * @param int    $post_id Post ID.
 */
function w87cc_list_cell( $column, $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}
	switch ( $column ) {
		case 'w87_thumb':
			$thumb = get_the_post_thumbnail( $post, array( 128, 80 ), array( 'class' => 'w87cc-thumb__img', 'alt' => '' ) );
			echo '<span class="w87cc-thumb">' . ( $thumb ? $thumb : w87cc_icon( 'page' === $post->post_type ? 'file' : 'pen' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			break;

		case 'w87_author':
			$author = get_userdata( $post->post_author );
			if ( $author ) {
				printf(
					'<a class="w87cc-author" href="%1$s">%2$s<span>%3$s</span></a>',
					esc_url( add_query_arg( array( 'post_type' => $post->post_type, 'author' => $author->ID ), admin_url( 'edit.php' ) ) ),
					get_avatar( $author->ID, 28 ),
					esc_html( $author->display_name )
				);
			}
			break;

		case 'w87_template':
			$slug  = get_page_template_slug( $post );
			$label = __( 'Default', 'w87-command-center' );
			if ( $slug ) {
				$templates = wp_get_theme()->get_page_templates( $post );
				$label     = isset( $templates[ $slug ] ) ? $templates[ $slug ] : ucwords( str_replace( array( '-', '_', '.php' ), array( ' ', ' ', '' ), basename( $slug ) ) );
			}
			if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
				$label = __( 'Homepage', 'w87-command-center' );
			}
			echo '<span class="w87cc-chip">' . esc_html( $label ) . '</span>';
			break;

		case 'w87_status':
			$map    = array(
				'publish' => array( 'ok', __( 'Published', 'w87-command-center' ) ),
				'draft'   => array( 'warn', __( 'Draft', 'w87-command-center' ) ),
				'pending' => array( 'warn', __( 'Pending', 'w87-command-center' ) ),
				'private' => array( 'muted', __( 'Private', 'w87-command-center' ) ),
				'future'  => array( 'info', __( 'Scheduled', 'w87-command-center' ) ),
				'trash'   => array( 'bad', __( 'Trash', 'w87-command-center' ) ),
			);
			$status = isset( $map[ $post->post_status ] ) ? $map[ $post->post_status ] : array( 'muted', $post->post_status );
			echo '<span class="w87cc-pill is-' . esc_attr( $status[0] ) . '">' . esc_html( $status[1] ) . '</span>';
			if ( post_password_required( $post ) || $post->post_password ) {
				echo '<span class="w87cc-pill-note">' . esc_html__( 'Password protected', 'w87-command-center' ) . '</span>';
			}
			break;

		case 'w87_modified':
			$time = get_post_modified_time( 'U', false, $post );
			printf(
				'<span class="w87cc-date"><span>%1$s</span><small>%2$s</small></span>',
				esc_html( date_i18n( 'M j, Y', $time ) ),
				esc_html( date_i18n( get_option( 'time_format' ), $time ) )
			);
			break;

		case 'w87_seo':
			$check = w87cc_seo_check( $post );
			$lines = array();
			foreach ( $check['checks'] as $item ) {
				$lines[] = ( $item['pass'] ? '✓ ' : '✗ ' ) . $item['label'];
			}
			echo w87cc_ring( $check['score'], 'sm', implode( "\n", $lines ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			break;
	}
}
