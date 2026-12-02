<?php
/**
 * Data helpers. Everything shown as a number comes from WordPress itself or
 * from records saved on this site. Nothing here invents values.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Daily counts turned into a weekly series for a sparkline.
 *
 * @param string   $post_type Post type.
 * @param string[] $statuses  Statuses to include.
 * @param string   $field     post_date or post_modified.
 * @param bool     $cumulative Running total (true) or per-week activity (false).
 * @param int      $weeks     Number of points.
 * @return int[]
 */
function w87cc_weekly_series( $post_type, $statuses, $field = 'post_date', $cumulative = true, $weeks = 8 ) {
	global $wpdb;

	$field   = 'post_modified' === $field ? 'post_modified' : 'post_date';
	$start   = gmdate( 'Y-m-d 00:00:00', strtotime( '-' . ( $weeks * 7 ) . ' days', current_time( 'timestamp' ) ) );
	$in      = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
	$args    = array_merge( array( $post_type ), $statuses );
	$base    = 0;

	if ( $cumulative ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$base = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($in) AND $field < %s", array_merge( $args, array( $start ) ) ) );
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT $field AS d FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($in) AND $field >= %s", array_merge( $args, array( $start ) ) ) );

	$buckets = array_fill( 0, $weeks, 0 );
	$t0      = strtotime( $start );
	foreach ( $rows as $row ) {
		$i = (int) floor( ( strtotime( $row->d ) - $t0 ) / WEEK_IN_SECONDS );
		$i = max( 0, min( $weeks - 1, $i ) );
		$buckets[ $i ]++;
	}

	if ( ! $cumulative ) {
		return $buckets;
	}

	$out = array();
	$run = $base;
	foreach ( $buckets as $n ) {
		$run  += $n;
		$out[] = $run;
	}
	return $out;
}

/**
 * Items of a type created in the last 30 days.
 *
 * @param string   $post_type Post type.
 * @param string[] $statuses  Statuses.
 * @return int
 */
function w87cc_recent_count( $post_type, $statuses ) {
	global $wpdb;
	$in   = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
	$from = gmdate( 'Y-m-d H:i:s', strtotime( '-30 days', current_time( 'timestamp' ) ) );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ($in) AND post_date >= %s", array_merge( array( $post_type ), $statuses, array( $from ) ) ) );
}

/**
 * Smooth SVG sparkline.
 *
 * @param int[]  $values Series.
 * @param string $tone   magenta or cyan.
 * @return string
 */
function w87cc_sparkline( $values, $tone = 'magenta' ) {
	$values = array_values( array_map( 'floatval', (array) $values ) );
	$n      = count( $values );
	if ( $n < 2 ) {
		return '';
	}
	$w   = 120;
	$h   = 40;
	$min = min( $values );
	$max = max( $values );
	$pts = array();
	foreach ( $values as $i => $v ) {
		$x     = $i * ( $w / ( $n - 1 ) );
		$y     = $max > $min ? $h - 6 - ( ( $v - $min ) / ( $max - $min ) ) * ( $h - 12 ) : $h / 2;
		$pts[] = array( $x, $y );
	}
	$d = sprintf( 'M%.1f,%.1f', $pts[0][0], $pts[0][1] );
	for ( $i = 0; $i < $n - 1; $i++ ) {
		$p0 = $pts[ max( 0, $i - 1 ) ];
		$p1 = $pts[ $i ];
		$p2 = $pts[ $i + 1 ];
		$p3 = $pts[ min( $n - 1, $i + 2 ) ];
		$d .= sprintf(
			' C%.1f,%.1f %.1f,%.1f %.1f,%.1f',
			$p1[0] + ( $p2[0] - $p0[0] ) / 6,
			$p1[1] + ( $p2[1] - $p0[1] ) / 6,
			$p2[0] - ( $p3[0] - $p1[0] ) / 6,
			$p2[1] - ( $p3[1] - $p1[1] ) / 6,
			$p2[0],
			$p2[1]
		);
	}
	$id = 'w87s' . wp_rand( 1000, 999999 );
	$c  = 'cyan' === $tone ? array( '#2EE6F0', '#3B82F6' ) : array( '#FF4FB8', '#9B5CF6' );
	return '<svg class="w87cc-spark" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="' . $id . '" x1="0" x2="1"><stop offset="0" stop-color="' . $c[1] . '"/><stop offset="1" stop-color="' . $c[0] . '"/></linearGradient></defs><path d="' . esc_attr( $d ) . '" fill="none" stroke="url(#' . $id . ')" stroke-width="2.5" stroke-linecap="round"/></svg>';
}

/**
 * Update counts for this site.
 *
 * @return array{plugins:int,themes:int,wordpress:int,translations:int,total:int}
 */
function w87cc_update_counts() {
	if ( ! function_exists( 'wp_get_update_data' ) ) {
		return array( 'plugins' => 0, 'themes' => 0, 'wordpress' => 0, 'translations' => 0, 'total' => 0 );
	}
	$data = wp_get_update_data();
	return wp_parse_args( $data['counts'], array( 'plugins' => 0, 'themes' => 0, 'wordpress' => 0, 'translations' => 0, 'total' => 0 ) );
}

/**
 * Are the Connected Sites / Projects / Tasks record types available?
 *
 * They are provided by the Wolf Shark Universal plugin (ws_site, ws_project,
 * ws_task). Other providers can hook w87cc_has_records.
 *
 * @return bool
 */
function w87cc_has_records() {
	return (bool) apply_filters( 'w87cc_has_records', post_type_exists( 'ws_site' ) && post_type_exists( 'ws_project' ) && post_type_exists( 'ws_task' ) );
}

/**
 * Published records of a type with their ws_ meta flattened.
 *
 * @param string $type  Post type.
 * @param int    $limit Max.
 * @return array
 */
function w87cc_records( $type, $limit = 200 ) {
	static $cache = array();
	$key = $type . ':' . $limit;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$posts = get_posts(
		array(
			'post_type'        => $type,
			'post_status'      => 'publish',
			'posts_per_page'   => $limit,
			'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'suppress_filters' => false,
		)
	);
	$out = array();
	foreach ( $posts as $post ) {
		$row = array(
			'ID'    => $post->ID,
			'title' => $post->post_title,
			'thumb' => get_the_post_thumbnail_url( $post->ID, 'medium' ),
			'edit'  => get_edit_post_link( $post->ID, '' ),
		);
		foreach ( get_post_meta( $post->ID ) as $meta_key => $values ) {
			if ( 0 === strpos( $meta_key, 'ws_' ) ) {
				$row[ $meta_key ] = $values[0];
			}
		}
		$out[] = $row;
	}
	$cache[ $key ] = $out;
	return $out;
}

/**
 * Basic on-page SEO check. A transparent score from six checks anyone can verify.
 *
 * @param WP_Post $post Post.
 * @return array{score:int,checks:array}
 */
function w87cc_seo_check( $post ) {
	$title   = wp_strip_all_tags( get_the_title( $post ) );
	$tlen    = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
	$desc    = '';
	foreach ( array( '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' ) as $meta_key ) {
		$value = get_post_meta( $post->ID, $meta_key, true );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$desc = $value;
			break;
		}
	}
	if ( '' === $desc ) {
		$desc = $post->post_excerpt;
	}
	$content = (string) $post->post_content;
	$text    = preg_replace( '/\[\/?[a-zA-Z0-9_\-]+[^\]]*\]/', ' ', $content );
	$text    = wp_strip_all_tags( $text );
	$words   = str_word_count( $text );

	$checks = array(
		array( 'label' => __( 'Title is 10–60 characters', 'w87-command-center' ), 'pass' => $tlen >= 10 && $tlen <= 60, 'weight' => 20 ),
		array( 'label' => __( 'Has a meta description or excerpt', 'w87-command-center' ), 'pass' => '' !== trim( wp_strip_all_tags( $desc ) ), 'weight' => 20 ),
		array( 'label' => __( 'Has a featured image', 'w87-command-center' ), 'pass' => has_post_thumbnail( $post ), 'weight' => 15 ),
		array( 'label' => __( 'At least 300 words of text', 'w87-command-center' ), 'pass' => $words >= 300, 'weight' => 20 ),
		array( 'label' => __( 'Uses subheadings', 'w87-command-center' ), 'pass' => (bool) preg_match( '/<h[2-4][\s>]|wp:heading|\[fusion_title/i', $content ), 'weight' => 15 ),
		array( 'label' => __( 'Short, clean URL slug', 'w87-command-center' ), 'pass' => '' !== $post->post_name && strlen( $post->post_name ) <= 60 && ! preg_match( '/-\d+$/', $post->post_name ), 'weight' => 10 ),
	);

	$score = 0;
	foreach ( $checks as $check ) {
		if ( $check['pass'] ) {
			$score += $check['weight'];
		}
	}
	return array( 'score' => $score, 'checks' => $checks );
}

/**
 * Score ring.
 *
 * @param int    $pct   0–100, or null for "not tracked".
 * @param string $size  sm or lg.
 * @param string $title Tooltip.
 * @return string
 */
function w87cc_ring( $pct, $size = 'sm', $title = '' ) {
	if ( null === $pct ) {
		return '<span class="w87cc-ring w87cc-ring--' . esc_attr( $size ) . ' is-empty" title="' . esc_attr( $title ) . '"><span>—</span></span>';
	}
	$pct  = max( 0, min( 100, (int) $pct ) );
	$tone = $pct >= 85 ? 'good' : ( $pct >= 65 ? 'warn' : 'bad' );
	return sprintf(
		'<span class="w87cc-ring w87cc-ring--%1$s is-%2$s" style="--p:%3$d" title="%4$s"><span>%3$d%%</span></span>',
		esc_attr( $size ),
		esc_attr( $tone ),
		$pct,
		esc_attr( $title )
	);
}
