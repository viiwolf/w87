<?php
use Brain\Monkey\Functions;
use W87\Core\Settings;

class SettingsTest extends W87_Core_TestCase {

	public function test_defaults_keep_redirects_off() {
		$this->assertSame( array( 'redirect_dashboard' => false, 'redirect_login' => false, 'wp_default' => false ), Settings::defaults() );
	}

	public function test_sanitize_drops_unknown_keys_and_casts() {
		Functions\when( 'get_option' )->justReturn( array() );
		$clean = Settings::sanitize( array( 'redirect_dashboard' => '1', 'evil' => '<script>' ) );
		$this->assertSame( array( 'redirect_dashboard' => true, 'redirect_login' => false, 'wp_default' => false ), $clean );
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'not an array' ) );
	}

	public function test_start_screen_save_keeps_wp_default() {
		Functions\when( 'get_option' )->justReturn( array( 'wp_default' => true ) );
		$this->assertTrue( Settings::sanitize( array( 'redirect_login' => '1' ) )['wp_default'] );
		$this->assertFalse( Settings::sanitize( array( 'wp_default' => '' ) )['wp_default'] );
	}
}
