<?php
use Brain\Monkey\Functions;
use W87\Core\Plugin;

class BootSmokeTest extends W87_Core_TestCase {

	public function test_plugin_boots_and_runs_migrations() {
		$store = array( 'w87_core_version' => '0.2.0' );
		Functions\stubs(
			array(
				'is_admin'      => true,
				'plugin_basename' => 'w87-core/w87-core.php',
				'wp_next_scheduled' => false,
				'get_option'    => static function ( $k, $d = false ) use ( &$store ) {
					return array_key_exists( $k, $store ) ? $store[ $k ] : $d;
				},
				'update_option' => static function ( $k, $v ) use ( &$store ) {
					$store[ $k ] = $v;
					return true;
				},
				'add_option'    => static function ( $k, $v ) use ( &$store ) {
					$store[ $k ] = $v;
					return true;
				},
			)
		);
		Plugin::boot();
		$plugin = Plugin::instance();
		$this->assertSame( W87_CORE_VERSION, $store['w87_core_version'] );
		$this->assertSame( '0.2.0', $store['w87_core_previous_version'] );
		$this->assertArrayHasKey( '0.3.0-profile', $store['w87_core_migrations'] );
		$this->assertSame( 1, $store['w87_profile']['schema'] );
		$this->assertFalse( $store['w87_core_settings']['redirect_dashboard'] );
		$this->assertSame( '#09132f', $plugin->tokens()->tokens()['colors']['navy'] );
		$this->assertNotNull( $plugin->integrations()->get( 'woocommerce' ) );
		$plugin->boot_integrations();
		$this->assertSame( 0, $plugin->jobs()->summary()['queued'] );
	}
}
