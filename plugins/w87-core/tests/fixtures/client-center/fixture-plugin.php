<?php
/**
 * Plugin Name: W87 Dev Fixture, Client Command Center
 * Description: Development only. A synthetic "Clients" content type with sample entries, for testing the guided Command Center. Never install on a live site.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_post_type(
			'nw_client',
			array(
				'label'        => 'Clients',
				'labels'       => array( 'name' => 'Clients', 'singular_name' => 'Client' ),
				'public'       => true,
				'show_ui'      => true,
				'show_in_menu' => true,
				'supports'     => array( 'title', 'thumbnail' ),
				'capability_type' => 'post',
			)
		);
	}
);

/**
 * Seed synthetic entries once: run with ?w87_fixture_seed=1 as an administrator.
 */
add_action(
	'admin_init',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Development fixture.
		if ( empty( $_GET['w87_fixture_seed'] ) || ! current_user_can( 'manage_options' ) || get_option( 'w87_fixture_seeded' ) ) {
			return;
		}
		foreach ( array( 'Aurora Media', 'Brightline Press', 'Cobalt Data', 'Delta Learning', 'Evergreen News' ) as $name ) {
			wp_insert_post( array( 'post_type' => 'nw_client', 'post_status' => 'publish', 'post_title' => $name ) );
		}
		foreach ( array( 'Aurora Media hires Chief Content Officer', 'Cobalt Data hires VP Sales' ) as $title ) {
			wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title ) );
		}
		$home = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		update_option( 'w87_fixture_seeded', 1 );
	}
);
