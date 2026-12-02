<?php
use W87\Core\Permissions;
use W87\Core\Redirects;

class RedirectsTest extends W87_Core_TestCase {

	private function dash( array $args ) {
		return Redirects::should_redirect_dashboard( array_merge( array( 'enabled' => true, 'experience' => Permissions::STUDIO ), $args ) );
	}

	public function test_dashboard_off_by_default() {
		$this->assertFalse( Redirects::should_redirect_dashboard( array( 'experience' => Permissions::STUDIO ) ) );
	}

	public function test_dashboard_redirects_studio_and_client() {
		$this->assertTrue( $this->dash( array() ) );
		$this->assertTrue( $this->dash( array( 'experience' => Permissions::CLIENT ) ) );
	}

	public function test_dashboard_skips_others_and_escape_hatches() {
		$this->assertFalse( $this->dash( array( 'experience' => Permissions::NONE ) ) );
		$this->assertFalse( $this->dash( array( 'native' => true ) ) );
		$this->assertFalse( $this->dash( array( 'classic' => true ) ) );
		$this->assertFalse( $this->dash( array( 'background' => true ) ) );
		$this->assertFalse( $this->dash( array( 'network' => true ) ) );
		$this->assertFalse( $this->dash( array( 'method' => 'POST' ) ) );
	}

	private function login( array $args ) {
		return Redirects::login_destination(
			array_merge(
				array(
					'enabled'     => true,
					'redirect_to' => 'https://site.test/wp-admin/',
					'requested'   => '',
					'admin_urls'  => array( 'https://site.test/wp-admin/', 'https://site.test/wp-admin/index.php' ),
					'experience'  => Permissions::STUDIO,
					'classic'     => false,
					'target'      => 'https://site.test/wp-admin/admin.php?page=w87-core',
				),
				$args
			)
		);
	}

	public function test_login_off_keeps_wordpress_default() {
		$this->assertSame( 'https://site.test/wp-admin/', $this->login( array( 'enabled' => false ) ) );
	}

	public function test_login_plain_dashboard_goes_to_command_center() {
		$target = 'https://site.test/wp-admin/admin.php?page=w87-core';
		$this->assertSame( $target, $this->login( array() ) );
		$this->assertSame( $target, $this->login( array( 'requested' => 'https://site.test/wp-admin/' ) ) );
		$this->assertSame( $target, $this->login( array( 'requested' => 'http://site.test/wp-admin' ) ) );
		$this->assertSame( $target, $this->login( array( 'requested' => 'https://site.test/wp-admin/index.php' ) ) );
	}

	public function test_login_explicit_destination_is_respected() {
		$args = array(
			'requested'   => 'https://site.test/wp-admin/post.php?post=5&action=edit',
			'redirect_to' => 'https://site.test/wp-admin/post.php?post=5&action=edit',
		);
		$this->assertSame( $args['redirect_to'], $this->login( $args ) );

		$args = array(
			'requested'   => 'https://site.test/shop/',
			'redirect_to' => 'https://site.test/shop/',
		);
		$this->assertSame( $args['redirect_to'], $this->login( $args ) );
	}

	public function test_login_skips_subscribers_and_classic_users() {
		$this->assertSame( 'https://site.test/wp-admin/', $this->login( array( 'experience' => Permissions::NONE ) ) );
		$this->assertSame( 'https://site.test/wp-admin/', $this->login( array( 'classic' => true ) ) );
	}
}
