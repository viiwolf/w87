<?php
/**
 * Website status labels driven by Command Center projects.
 *
 * A project can be linked to a W87 product and given a website label
 * (Planned, In development, Live on this site, ...). Any status pill on the
 * front end marked data-w87-product="<product>" then shows that project's
 * label, so the website follows the Projects screen instead of being edited
 * by hand. Pills without a linked project keep the text written on the page.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end status pills from ws_project records.
 */
final class PublicStatus {

	/**
	 * Project meta: the product a project tracks.
	 */
	const PRODUCT_KEY = 'ws_product';

	/**
	 * Project meta: the label shown on the website.
	 */
	const STAGE_KEY = 'ws_public_stage';

	/**
	 * Stage => pill style (x-pill modifier used by the W87 pages).
	 */
	const STYLES = array(
		'planned'      => 'plan',
		'development'  => 'dev',
		'testing'      => 'dev',
		'experimental' => 'exp',
		'live'         => 'use',
		'in-use'       => 'use',
		'released'     => 'done',
	);

	/**
	 * Per-request cache.
	 *
	 * @var array<string,string>|null
	 */
	private $map = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'render_block', array( $this, 'render_block' ), 10, 2 );
	}

	/**
	 * Website labels, keyed by stage.
	 *
	 * @return array<string,string>
	 */
	public static function stages() {
		return array(
			'planned'      => __( 'Planned', 'w87-core' ),
			'development'  => __( 'In development', 'w87-core' ),
			'testing'      => __( 'In testing', 'w87-core' ),
			'experimental' => __( 'Experimental', 'w87-core' ),
			'live'         => __( 'Live on this site', 'w87-core' ),
			'in-use'       => __( 'In use on our sites', 'w87-core' ),
			'released'     => __( 'Released', 'w87-core' ),
		);
	}

	/**
	 * Products a project can track: slug => name. Core first, then every
	 * product Core knows about.
	 *
	 * @return array<string,string>
	 */
	public static function products() {
		$out = array( 'core' => 'W87 Core' );
		foreach ( Products::definitions() as $slug => $def ) {
			if ( 'converter' === $slug ) {
				continue; // Moving into Medi; not a product of its own on the website.
			}
			$out[ (string) $slug ] = isset( $def['name'] ) ? (string) $def['name'] : (string) $slug;
		}
		return $out;
	}

	/**
	 * Product => stage from projects. The most recently changed project wins
	 * if two track the same product. Pure.
	 *
	 * @param array $projects Rows of [product, stage, modified].
	 * @return array<string,string>
	 */
	public static function build_map( array $projects ) {
		usort(
			$projects,
			static function ( $a, $b ) {
				return strcmp( (string) $a['modified'], (string) $b['modified'] );
			}
		);
		$map = array();
		foreach ( $projects as $p ) {
			$product = sanitize_key( (string) $p['product'] );
			$stage   = (string) $p['stage'];
			if ( '' !== $product && isset( self::STYLES[ $stage ] ) ) {
				$map[ $product ] = $stage;
			}
		}
		return $map;
	}

	/**
	 * Replace marked pills with the label from the map. Unknown products and
	 * unmarked pills are left as written. Pure.
	 *
	 * @param string               $html   Block HTML.
	 * @param array<string,string> $map    Product => stage.
	 * @param array<string,string> $labels Stage => label.
	 * @return string
	 */
	public static function apply( $html, array $map, array $labels ) {
		if ( ! $map || false === strpos( $html, 'data-w87-product' ) ) {
			return $html;
		}
		return (string) preg_replace_callback(
			'#<span class="x-pill(?: [a-z-]+)*" data-w87-product="([a-z0-9-]+)">[^<]*</span>#',
			static function ( $m ) use ( $map, $labels ) {
				if ( ! isset( $map[ $m[1] ] ) ) {
					return $m[0];
				}
				$stage = $map[ $m[1] ];
				return '<span class="x-pill ' . self::STYLES[ $stage ] . '" data-w87-product="' . $m[1] . '">' . esc_html( $labels[ $stage ] ) . '</span>';
			},
			$html
		);
	}

	/**
	 * Product => stage for this site, from published and private projects.
	 *
	 * @return array<string,string>
	 */
	public function map() {
		if ( null !== $this->map ) {
			return $this->map;
		}
		$rows = array();
		foreach ( get_posts(
			array(
				'post_type'      => Workspace::PROJECT,
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => 100,
				'meta_key'       => self::PRODUCT_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- At most 100 projects.
			)
		) as $post ) {
			$rows[] = array(
				'product'  => (string) get_post_meta( $post->ID, self::PRODUCT_KEY, true ),
				'stage'    => (string) get_post_meta( $post->ID, self::STAGE_KEY, true ),
				'modified' => (string) $post->post_modified_gmt,
			);
		}
		$this->map = self::build_map( $rows );
		return $this->map;
	}

	/**
	 * Filter Custom HTML blocks on the front end.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public function render_block( $content, $block ) {
		if ( is_admin() || ! isset( $block['blockName'] ) || 'core/html' !== $block['blockName'] || false === strpos( (string) $content, 'data-w87-product' ) ) {
			return $content;
		}
		return self::apply( (string) $content, $this->map(), self::stages() );
	}
}
