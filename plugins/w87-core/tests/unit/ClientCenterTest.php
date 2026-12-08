<?php
/**
 * Client Command Center templates: the pure parts.
 *
 * @package W87Core
 */

use W87\Core\ClientCenter;
use W87\Core\Profile\Schema;

/**
 * Client Command Center tests.
 */
class ClientCenterTest extends W87_Core_TestCase {

	public function test_templates_have_explicit_versions() {
		foreach ( ClientCenter::templates() as $id => $template ) {
			$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $template['version'], $id );
		}
		$this->assertArrayHasKey( 'classic', ClientCenter::templates() );
		$this->assertArrayHasKey( 'guided', ClientCenter::templates() );
	}

	public function test_unknown_or_missing_template_falls_back_to_classic() {
		$known = array( 'classic', 'guided' );
		$this->assertSame( 'classic', ClientCenter::chosen( array(), $known ) );
		$this->assertSame( 'classic', ClientCenter::chosen( array( 'client' => array( 'template' => 'gone' ) ), $known ) );
		$this->assertSame( 'guided', ClientCenter::chosen( array( 'client' => array( 'template' => 'guided' ) ), $known ) );
	}

	public function test_profile_defaults_keep_classic() {
		$defaults = Schema::defaults();
		$this->assertSame( '', $defaults['client']['template'] );
		$this->assertSame( 'classic', ClientCenter::chosen( $defaults, array( 'classic', 'guided' ) ) );
	}

	public function test_links_must_stay_in_wp_admin() {
		$this->assertNull( ClientCenter::clean_action( array( 'type' => 'link', 'label' => 'x', 'path' => 'https://evil.test/' ) ) );
		$this->assertNull( ClientCenter::clean_action( array( 'type' => 'link', 'label' => 'x', 'path' => '//evil.test/a.php' ) ) );
		$this->assertNull( ClientCenter::clean_action( array( 'type' => 'link', 'label' => 'x', 'path' => '../wp-login.php' ) ) );
		$this->assertNull( ClientCenter::clean_action( array( 'type' => 'link', 'path' => 'edit.php' ) ) );
		$ok = ClientCenter::clean_action( array( 'type' => 'link', 'label' => 'Team', 'path' => 'edit.php?post_type=page&s=team', 'cap' => 'edit_pages' ) );
		$this->assertSame( 'edit.php?post_type=page&s=team', $ok['path'] );
		$this->assertSame( 'edit_pages', $ok['cap'] );
	}

	public function test_link_without_capability_needs_edit_posts() {
		$ok = ClientCenter::clean_action( array( 'type' => 'link', 'label' => 'Team', 'path' => 'edit.php' ) );
		$this->assertSame( 'edit_posts', $ok['cap'] );
	}

	public function test_unknown_action_types_and_icons_are_dropped() {
		$this->assertNull( ClientCenter::clean_action( array( 'type' => 'delete-site' ) ) );
		$this->assertNull( ClientCenter::clean_action( array( 'type' => 'content-list' ) ) );
		$clean = ClientCenter::clean_action( array( 'type' => 'media', 'icon' => '<script>' ) );
		$this->assertArrayNotHasKey( 'icon', $clean );
	}

	public function test_sanitize_limits_text_actions_and_widgets() {
		$warnings = array();
		$clean    = ClientCenter::sanitize(
			array(
				'text'    => array( 'title' => '<b>Hello</b>   there', 'unknown' => 'x' ),
				'actions' => array_merge( array( array( 'type' => 'nope' ) ), array_fill( 0, 9, array( 'type' => 'media' ) ) ),
				'hidden'  => array( 'tip', 'tip', 'sidebar' ),
			),
			$warnings
		);
		$this->assertSame( 'Hello there', $clean['text']['title'] );
		$this->assertArrayNotHasKey( 'unknown', $clean['text'] );
		$this->assertCount( 5, $clean['actions'] );
		$this->assertSame( array( 'tip' ), $clean['hidden'] );
		$this->assertCount( 2, $warnings );
	}

	public function test_default_actions_follow_the_site_content() {
		$none = ClientCenter::default_actions( array() );
		$this->assertSame( array( 'pages', 'home', 'media' ), array_column( $none, 'type' ) );
		$two = ClientCenter::default_actions(
			array(
				array( 'type' => 'client' ),
				array( 'type' => 'post' ),
			)
		);
		$this->assertSame( array( 'content-list', 'content-add', 'content-add', 'pages', 'home', 'media' ), array_column( $two, 'type' ) );
		$this->assertSame( 'post', $two[2]['post_type'] );
	}

	public function test_posts_sort_after_custom_types() {
		$rows = array(
			array( 'type' => 'post', 'count' => 90 ),
			array( 'type' => 'client', 'count' => 5 ),
			array( 'type' => 'event', 'count' => 8 ),
		);
		usort( $rows, array( ClientCenter::class, 'compare_types' ) );
		$this->assertSame( array( 'event', 'client', 'post' ), array_column( $rows, 'type' ) );
	}

	public function test_schema_keeps_the_guided_section() {
		list( $clean ) = Schema::sanitize(
			array(
				'client' => array(
					'template' => 'guided',
					'guided'   => array( 'actions' => array( array( 'type' => 'home' ) ) ),
				),
			)
		);
		$this->assertSame( 'guided', $clean['client']['template'] );
		$this->assertSame( array( array( 'type' => 'home' ) ), $clean['client']['guided']['actions'] );
	}

	public function test_profile_diff_lists_each_quick_action() {
		$flat = Schema::flatten( array( 'client' => array( 'guided' => array( 'actions' => array( array( 'type' => 'home' ), array( 'type' => 'link', 'path' => 'edit.php' ) ) ) ) ) );
		$this->assertSame( 'home', $flat['client.guided.actions.0.type'] );
		$this->assertSame( 'edit.php', $flat['client.guided.actions.1.path'] );
	}
}
