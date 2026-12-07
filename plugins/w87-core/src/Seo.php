<?php
/**
 * Search and sharing tags: the page title, meta description and the Open Graph
 * and Twitter tags that set the text and picture shown when a page is shared.
 *
 * Values come from, in order: the page's own W87 fields, the SEO fields a
 * previous Avada install left on the page (so a site moving off Avada keeps
 * them), the page excerpt or featured image, and the site-wide defaults.
 * Core stays out of the way when a dedicated SEO plugin is active.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Search and sharing tags.
 */
final class Seo {

	const META_TITLE       = '_w87_seo_title';
	const META_DESCRIPTION = '_w87_seo_description';
	const META_IMAGE       = '_w87_seo_image';
	const OPT_DESCRIPTION  = 'w87_core_seo_description';
	const OPT_IMAGE        = 'w87_core_seo_image';
	const AVADA_META       = '_fusion';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'pre_get_document_title', array( $this, 'filter_title' ), 20 );
		add_action( 'wp_head', array( $this, 'print_tags' ), 2 );
	}

	/**
	 * Whether a dedicated SEO plugin handles these tags.
	 *
	 * @return bool
	 */
	public static function other_plugin_active() {
		$active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' )
			|| defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || class_exists( 'WPSEO_Options', false );
		/**
		 * Filters whether W87 Core leaves search and sharing tags to another plugin.
		 *
		 * @param bool $active True when a known SEO plugin is active.
		 */
		return (bool) apply_filters( 'w87_core_seo_other_plugin', $active );
	}

	/**
	 * The singular post being shown, or null.
	 *
	 * @return \WP_Post|null
	 */
	private function post() {
		if ( ! is_singular() ) {
			return null;
		}
		$post = get_queried_object();
		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * Avada SEO fields left on a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function avada( $post_id ) {
		$data = get_post_meta( $post_id, self::AVADA_META, true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Clean one line of text for a tag.
	 *
	 * @param string $text Text.
	 * @param int    $max  Longest length in characters.
	 * @return string
	 */
	public static function clean( $text, $max = 300 ) {
		$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $max ) {
			$text = rtrim( mb_substr( $text, 0, $max - 1 ) ) . '…';
		}
		return $text;
	}

	/**
	 * The custom title for this page, or ''.
	 *
	 * @return string
	 */
	public function title() {
		$post = $this->post();
		if ( ! $post ) {
			return '';
		}
		$title = get_post_meta( $post->ID, self::META_TITLE, true );
		if ( '' === (string) $title ) {
			$avada = $this->avada( $post->ID );
			$title = isset( $avada['seo_title'] ) ? $avada['seo_title'] : '';
		}
		return self::clean( $title, 120 );
	}

	/**
	 * The description for this page, or ''.
	 *
	 * @return string
	 */
	public function description() {
		$post = $this->post();
		$text = '';
		if ( $post ) {
			$text = get_post_meta( $post->ID, self::META_DESCRIPTION, true );
			if ( '' === trim( (string) $text ) ) {
				$avada = $this->avada( $post->ID );
				$text  = isset( $avada['meta_description'] ) ? $avada['meta_description'] : '';
			}
			if ( '' === trim( (string) $text ) && has_excerpt( $post ) ) {
				$text = $post->post_excerpt;
			}
		}
		if ( '' === trim( (string) $text ) && ( ! $post || is_front_page() ) ) {
			$text = get_option( self::OPT_DESCRIPTION, '' );
		}
		if ( '' === trim( (string) $text ) && ( ! $post || is_front_page() ) ) {
			$text = get_bloginfo( 'description' );
		}
		return self::clean( $text, 300 );
	}

	/**
	 * The sharing image for this page: array( url, width, height, mime ) or null.
	 *
	 * @return array|null
	 */
	public function image() {
		$post = $this->post();
		$id   = 0;
		if ( $post ) {
			$id = (int) get_post_meta( $post->ID, self::META_IMAGE, true );
			if ( ! $id ) {
				$avada = $this->avada( $post->ID );
				$id    = isset( $avada['meta_og_image']['id'] ) ? (int) $avada['meta_og_image']['id'] : 0;
			}
			if ( ! $id ) {
				$id = (int) get_post_thumbnail_id( $post );
			}
		}
		if ( ! $id ) {
			$id = (int) get_option( self::OPT_IMAGE, 0 );
		}
		if ( ! $id ) {
			$id = (int) get_option( 'site_icon', 0 );
		}
		if ( ! $id ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( ! $src ) {
			return null;
		}
		// The type of the file actually served: a converter may have swapped a PNG upload for WebP.
		$type = wp_check_filetype( (string) wp_parse_url( $src[0], PHP_URL_PATH ) );
		$mime = ! empty( $type['type'] ) ? $type['type'] : (string) get_post_mime_type( $id );
		return array( $src[0], (int) $src[1], (int) $src[2], $mime );
	}

	/**
	 * Use the custom title when a page has one.
	 *
	 * @param string $title Title from earlier filters.
	 * @return string
	 */
	public function filter_title( $title ) {
		if ( '' !== (string) $title || self::other_plugin_active() ) {
			return $title;
		}
		$custom = $this->title();
		return '' !== $custom ? $custom : $title;
	}

	/**
	 * The tags for this request, as name => content pairs in print order.
	 *
	 * @return array List of array( attribute, key, content ).
	 */
	public function tags() {
		$post        = $this->post();
		$description = $this->description();
		$title       = $this->title();
		if ( '' === $title ) {
			$title = $post && ! is_front_page() ? self::clean( get_the_title( $post ), 120 ) : self::clean( get_bloginfo( 'name' ), 120 );
		}
		$url   = $post ? get_permalink( $post ) : home_url( '/' );
		$image = $this->image();
		$tags  = array();
		if ( '' !== $description ) {
			$tags[] = array( 'name', 'description', $description );
		}
		$tags[] = array( 'property', 'og:locale', str_replace( '-', '_', get_bloginfo( 'language' ) ) );
		$tags[] = array( 'property', 'og:type', $post && 'post' === $post->post_type ? 'article' : 'website' );
		$tags[] = array( 'property', 'og:site_name', self::clean( get_bloginfo( 'name' ), 120 ) );
		$tags[] = array( 'property', 'og:title', $title );
		if ( '' !== $description ) {
			$tags[] = array( 'property', 'og:description', $description );
		}
		$tags[] = array( 'property', 'og:url', $url );
		if ( $image ) {
			$tags[] = array( 'property', 'og:image', $image[0] );
			if ( $image[1] && $image[2] ) {
				$tags[] = array( 'property', 'og:image:width', (string) $image[1] );
				$tags[] = array( 'property', 'og:image:height', (string) $image[2] );
			}
			if ( '' !== $image[3] ) {
				$tags[] = array( 'property', 'og:image:type', $image[3] );
			}
		}
		$tags[] = array( 'name', 'twitter:card', $image ? 'summary_large_image' : 'summary' );
		return $tags;
	}

	/**
	 * Print the tags in the page head.
	 *
	 * @return void
	 */
	public function print_tags() {
		if ( is_admin() || is_feed() || is_404() || self::other_plugin_active() ) {
			return;
		}
		echo "\n<!-- W87 Core: search and sharing tags -->\n";
		foreach ( $this->tags() as $tag ) {
			$attr  = 'property' === $tag[0] ? 'property' : 'name';
			$value = 'og:url' === $tag[1] || 'og:image' === $tag[1] ? esc_url( $tag[2] ) : esc_attr( $tag[2] );
			printf( '<meta %1$s="%2$s" content="%3$s" />' . "\n", $attr, esc_attr( $tag[1] ), $value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
	}
}
