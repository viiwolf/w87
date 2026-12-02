<?php
/**
 * Real WordPress figures for the Command Center.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Every value comes from WordPress itself. When WordPress has no value yet,
 * the method returns null so the screen can say so instead of guessing.
 */
final class Stats {

	/**
	 * Content counts. WordPress caches these counts itself.
	 *
	 * @return array<string,int>
	 */
	public function content() {
		$pages    = wp_count_posts( 'page' );
		$posts    = wp_count_posts( 'post' );
		$media    = wp_count_posts( 'attachment' );
		$comments = wp_count_comments();
		return array(
			'pages'             => isset( $pages->publish ) ? (int) $pages->publish : 0,
			'pages_draft'       => isset( $pages->draft ) ? (int) $pages->draft : 0,
			'posts'             => isset( $posts->publish ) ? (int) $posts->publish : 0,
			'posts_draft'       => isset( $posts->draft ) ? (int) $posts->draft : 0,
			'media'             => isset( $media->inherit ) ? (int) $media->inherit : 0,
			'comments_pending'  => isset( $comments->moderated ) ? (int) $comments->moderated : 0,
			'comments_approved' => isset( $comments->approved ) ? (int) $comments->approved : 0,
		);
	}

	/**
	 * Number of user accounts.
	 *
	 * @return int
	 */
	public function users() {
		$counts = count_users();
		return isset( $counts['total_users'] ) ? (int) $counts['total_users'] : 0;
	}

	/**
	 * Latest drafts by one author.
	 *
	 * @param int $user_id User ID.
	 * @param int $limit   Number of drafts.
	 * @return \WP_Post[]
	 */
	public function drafts_by( $user_id, $limit = 5 ) {
		$query = new \WP_Query(
			array(
				'post_type'              => array( 'post', 'page' ),
				'post_status'            => 'draft',
				'author'                 => (int) $user_id,
				'posts_per_page'         => (int) $limit,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		return $query->posts;
	}

	/**
	 * Most recently changed posts and pages, as a simple activity list.
	 *
	 * @param int $limit Number of items.
	 * @return \WP_Post[]
	 */
	public function recently_changed( $limit = 6 ) {
		$query = new \WP_Query(
			array(
				'post_type'              => array( 'post', 'page' ),
				'post_status'            => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page'         => (int) $limit,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'perm'                   => 'readable',
			)
		);
		return $query->posts;
	}

	/**
	 * Available updates from WordPress's own update check.
	 *
	 * @return array{plugins:int|null,themes:int|null,core:int|null,checked:int|null}
	 */
	public function updates() {
		$plugins = get_site_transient( 'update_plugins' );
		$themes  = get_site_transient( 'update_themes' );
		$core    = get_site_transient( 'update_core' );

		$core_count = null;
		if ( is_object( $core ) && isset( $core->updates ) && is_array( $core->updates ) ) {
			$core_count = 0;
			foreach ( $core->updates as $offer ) {
				if ( isset( $offer->response ) && 'upgrade' === $offer->response ) {
					$core_count = 1;
					break;
				}
			}
		}
		$checked = array();
		foreach ( array( $plugins, $themes, $core ) as $transient ) {
			if ( is_object( $transient ) && ! empty( $transient->last_checked ) ) {
				$checked[] = (int) $transient->last_checked;
			}
		}
		return array(
			'plugins' => is_object( $plugins ) && isset( $plugins->response ) ? count( (array) $plugins->response ) : null,
			'themes'  => is_object( $themes ) && isset( $themes->response ) ? count( (array) $themes->response ) : null,
			'core'    => $core_count,
			'checked' => $checked ? min( $checked ) : null,
		);
	}

	/**
	 * WordPress Site Health result saved by WordPress after its last check.
	 *
	 * @return array{good:int,recommended:int,critical:int}|null Null when never checked.
	 */
	public function site_health() {
		$raw = get_transient( 'health-check-site-status-result' );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		return array(
			'good'        => isset( $data['good'] ) ? (int) $data['good'] : 0,
			'recommended' => isset( $data['recommended'] ) ? (int) $data['recommended'] : 0,
			'critical'    => isset( $data['critical'] ) ? (int) $data['critical'] : 0,
		);
	}
}
