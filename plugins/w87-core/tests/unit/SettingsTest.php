<?php
use W87\Core\Settings;

class SettingsTest extends W87_Core_TestCase {

	public function test_defaults_keep_redirects_off() {
		$this->assertSame( array( 'redirect_dashboard' => false, 'redirect_login' => false ), Settings::defaults() );
	}

	public function test_sanitize_drops_unknown_keys_and_casts() {
		$clean = Settings::sanitize( array( 'redirect_dashboard' => '1', 'evil' => '<script>' ) );
		$this->assertSame( array( 'redirect_dashboard' => true, 'redirect_login' => false ), $clean );
		$this->assertSame( Settings::defaults(), Settings::sanitize( 'not an array' ) );
	}
}
