<?php
/**
 * Read-only environment facts for Studio users.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Collects facts from WordPress and PHP. Changes nothing and contacts nothing.
 */
final class SystemInfo {

	/**
	 * Items: label, value, state (good, warn, info).
	 *
	 * @return array<int,array{key:string,label:string,value:string,state:string}>
	 */
	public function items() {
		global $wpdb;
		$theme  = wp_get_theme();
		$env    = wp_get_environment_type();
		$public = (bool) get_option( 'blog_public' );

		$items = array(
			array(
				'key'   => 'wordpress',
				'label' => __( 'WordPress version', 'w87-core' ),
				'value' => (string) get_bloginfo( 'version' ),
				'state' => 'info',
			),
			array(
				'key'   => 'php',
				'label' => __( 'PHP version', 'w87-core' ),
				'value' => PHP_VERSION,
				'state' => version_compare( PHP_VERSION, '8.1', '>=' ) ? 'good' : 'warn',
			),
			array(
				'key'   => 'database',
				'label' => __( 'Database server', 'w87-core' ),
				'value' => is_object( $wpdb ) && method_exists( $wpdb, 'db_server_info' ) ? (string) $wpdb->db_server_info() : '',
				'state' => 'info',
			),
			array(
				'key'   => 'ssl',
				'label' => __( 'HTTPS', 'w87-core' ),
				'value' => is_ssl() ? __( 'On', 'w87-core' ) : __( 'Off', 'w87-core' ),
				'state' => is_ssl() ? 'good' : 'warn',
			),
			array(
				'key'   => 'indexing',
				'label' => __( 'Search engine visibility', 'w87-core' ),
				'value' => $public ? __( 'Visible', 'w87-core' ) : __( 'Discouraged', 'w87-core' ),
				'state' => 'info',
			),
			array(
				'key'   => 'environment',
				'label' => __( 'Environment', 'w87-core' ),
				'value' => ucfirst( $env ),
				'state' => 'info',
			),
			array(
				'key'   => 'theme',
				'label' => __( 'Active theme', 'w87-core' ),
				'value' => trim( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ),
				'state' => 'info',
			),
			array(
				'key'   => 'memory',
				'label' => __( 'WordPress memory limit', 'w87-core' ),
				'value' => defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : '',
				'state' => 'info',
			),
			array(
				'key'   => 'upload',
				'label' => __( 'Largest upload', 'w87-core' ),
				'value' => (string) size_format( wp_max_upload_size() ),
				'state' => 'info',
			),
			array(
				'key'   => 'timezone',
				'label' => __( 'Site timezone', 'w87-core' ),
				'value' => (string) wp_timezone_string(),
				'state' => 'info',
			),
		);
		return array_values(
			array_filter(
				$items,
				static function ( $item ) {
					return '' !== $item['value'];
				}
			)
		);
	}

	/**
	 * Keys shown first in the diagnostics card.
	 *
	 * @var string[]
	 */
	const ESSENTIALS = array( 'wordpress', 'php', 'ssl', 'environment', 'indexing' );

	/**
	 * Split items into essentials and details. Anything that needs attention
	 * (state warn or bad) is always an essential. Pure.
	 *
	 * @param array $items Items from items().
	 * @return array{0:array,1:array} Essentials, then the rest.
	 */
	public static function split( array $items ) {
		$first = array();
		$rest  = array();
		foreach ( $items as $item ) {
			$state = isset( $item['state'] ) ? $item['state'] : 'info';
			if ( in_array( $item['key'], self::ESSENTIALS, true ) || in_array( $state, array( 'warn', 'bad' ), true ) ) {
				$first[] = $item;
			} else {
				$rest[] = $item;
			}
		}
		return array( $first, $rest );
	}
}
