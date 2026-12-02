<?php
use W87\Core\Permissions;

class PermissionsTest extends W87_Core_TestCase {

	public function test_admin_gets_studio_and_access() {
		$caps = Permissions::resolve_virtual_caps( array( 'manage_options' => true, 'edit_posts' => true ), 'manage_options', 'edit_posts' );
		$this->assertTrue( $caps[ Permissions::CAP_STUDIO ] );
		$this->assertTrue( $caps[ Permissions::CAP_ACCESS ] );
	}

	public function test_editor_is_client_only() {
		$caps = Permissions::resolve_virtual_caps( array( 'edit_posts' => true, 'edit_pages' => true ), 'manage_options', 'edit_posts' );
		$this->assertFalse( $caps[ Permissions::CAP_STUDIO ] );
		$this->assertTrue( $caps[ Permissions::CAP_ACCESS ] );
	}

	public function test_subscriber_gets_nothing() {
		$caps = Permissions::resolve_virtual_caps( array( 'read' => true ), 'manage_options', 'edit_posts' );
		$this->assertFalse( $caps[ Permissions::CAP_STUDIO ] );
		$this->assertFalse( $caps[ Permissions::CAP_ACCESS ] );
	}

	public function test_false_capability_value_is_not_granted() {
		$caps = Permissions::resolve_virtual_caps( array( 'edit_posts' => false ), 'manage_options', 'edit_posts' );
		$this->assertFalse( $caps[ Permissions::CAP_ACCESS ] );
	}

	public function test_explicit_role_value_wins() {
		$caps = Permissions::resolve_virtual_caps( array( 'manage_options' => true, Permissions::CAP_STUDIO => false ), 'manage_options', 'edit_posts' );
		$this->assertFalse( $caps[ Permissions::CAP_STUDIO ] );

		$caps = Permissions::resolve_virtual_caps( array( 'read' => true, Permissions::CAP_ACCESS => true ), 'manage_options', 'edit_posts' );
		$this->assertTrue( $caps[ Permissions::CAP_ACCESS ] );
	}

	public function test_custom_client_mapping() {
		$caps = Permissions::resolve_virtual_caps( array( 'manage_woocommerce' => true ), 'manage_options', 'manage_woocommerce' );
		$this->assertTrue( $caps[ Permissions::CAP_ACCESS ] );
		$this->assertFalse( $caps[ Permissions::CAP_STUDIO ] );
	}
}
