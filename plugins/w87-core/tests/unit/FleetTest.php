<?php
/**
 * Fleet updates: package rules, offer cleaning, report fields.
 *
 * @package W87Core
 */

use W87\Core\Fleet\Client;
use W87\Core\Fleet\Package;
use W87\Core\Reporting\Hub;

class FleetTest extends W87_Core_TestCase {

	private static function reader( array $files ) {
		return static function ( $path ) use ( $files ) {
			return isset( $files[ $path ] ) ? $files[ $path ] : '';
		};
	}

	public function test_describes_a_plugin_zip() {
		$files = array( 'w87-core/w87-core.php' => "<?php\n/**\n * Plugin Name: W87 Core\n * Version:     0.25.0\n */" );
		$info  = Package::describe( array( 'w87-core/', 'w87-core/w87-core.php', 'w87-core/src/Plugin.php' ), self::reader( $files ) );
		$this->assertSame( 'plugin', $info['type'] );
		$this->assertSame( 'w87-core', $info['slug'] );
		$this->assertSame( '0.25.0', $info['version'] );
		$this->assertSame( 'w87-core/w87-core.php', $info['main'] );
	}

	public function test_describes_a_theme_zip() {
		$files = array( 'w87-tema/style.css' => "/*\nTheme Name: W87 Tema\nVersion: 1.0.4\n*/" );
		$info  = Package::describe( array( 'w87-tema/style.css', 'w87-tema/theme.json', '__MACOSX/w87-tema/._style.css' ), self::reader( $files ) );
		$this->assertSame( 'theme', $info['type'] );
		$this->assertSame( '1.0.4', $info['version'] );
	}

	public function test_refuses_other_products_and_bad_zips() {
		$this->assertTrue( is_wp_error( Package::describe( array( 'akismet/akismet.php' ), self::reader( array( 'akismet/akismet.php' => '<?php /* Plugin Name: A Version: 1 */' ) ) ) ), 'not W87' );
		$this->assertTrue( is_wp_error( Package::describe( array( 'w87-a/a.php', 'w87-b/b.php' ), self::reader( array() ) ) ), 'two folders' );
		$this->assertTrue( is_wp_error( Package::describe( array( 'w87-a/../../evil.php' ), self::reader( array() ) ) ), 'path escape' );
		$this->assertTrue( is_wp_error( Package::describe( array( '/w87-a/a.php' ), self::reader( array() ) ) ), 'absolute path' );
		$this->assertTrue( is_wp_error( Package::describe( array( 'w87-a/a.php' ), self::reader( array( 'w87-a/a.php' => "<?php\n// Plugin Name: A\n" ) ) ) ), 'no version' );
		$this->assertTrue( is_wp_error( Package::describe( array( 'w87-a/readme.txt' ), self::reader( array() ) ) ), 'no header' );
	}

	public function test_offers_only_newer_versions_of_installed_items() {
		$this->assertTrue( Package::should_offer( '0.24.0', '0.25.0' ) );
		$this->assertFalse( Package::should_offer( '0.25.0', '0.25.0' ) );
		$this->assertFalse( Package::should_offer( '0.26.0', '0.25.0' ) );
		$this->assertFalse( Package::should_offer( null, '0.25.0' ), 'not installed' );
	}

	public function test_site_state() {
		$rel = array( 'type' => 'plugin', 'slug' => 'w87-core', 'version' => '0.25.0' );
		$this->assertSame( 'unknown', Package::site_state( null, $rel ) );
		$this->assertSame( 'old', Package::site_state( array( 'url' => 'x' ), $rel ) );
		$this->assertSame( 'missing', Package::site_state( array( 'w87' => array() ), $rel ) );
		$this->assertSame( 'done', Package::site_state( array( 'w87' => array( 'plugin:w87-core' => '0.25.0' ) ), $rel ) );
		$this->assertSame( 'waiting', Package::site_state( array( 'w87' => array( 'plugin:w87-core' => '0.24.0' ), 'fleet' => 'auto' ), $rel ) );
		$this->assertSame( 'off', Package::site_state( array( 'w87' => array( 'plugin:w87-core' => '0.24.0' ), 'fleet' => 'off' ), $rel ) );
	}

	public function test_nudge_signature_binds_time_and_host() {
		$a = Package::nudge_signature( 'h', 100, 'a.test' );
		$this->assertSame( $a, Package::nudge_signature( 'h', 100, 'A.TEST' ) );
		$this->assertFalse( $a === Package::nudge_signature( 'h', 101, 'a.test' ) );
		$this->assertFalse( $a === Package::nudge_signature( 'h', 100, 'b.test' ) );
		$this->assertFalse( $a === Package::nudge_signature( 'x', 100, 'a.test' ) );
	}

	public function test_clean_offers_keeps_only_hub_packages() {
		$good   = array( 'type' => 'plugin', 'slug' => 'w87-core', 'version' => '0.25.0', 'sha256' => str_repeat( 'a', 64 ), 'package' => 'https://hub.test/wp-json/w87/v1/fleet/package/plugin/w87-core' );
		$other  = array_merge( $good, array( 'package' => 'https://evil.test/wp-json/w87/v1/fleet/package/plugin/w87-core' ) );
		$foreign = array_merge( $good, array( 'slug' => 'akismet' ) );
		$nohash = array_merge( $good, array( 'sha256' => 'abc' ) );
		$out    = Client::clean_offers( array( $good, $other, $foreign, $nohash, 'junk' ), 'https://hub.test' );
		$this->assertCount( 1, $out );
		$this->assertSame( 'w87-core', $out[0]['slug'] );
	}

	public function test_clean_offers_keeps_versioned_package_links() {
		$offer = array( 'type' => 'plugin', 'slug' => 'w87-viza', 'version' => '0.5.2', 'sha256' => str_repeat( 'b', 64 ), 'package' => 'https://hub.test/wp-json/w87/v1/fleet/package/plugin/w87-viza?v=bbbbbbbbbbbb' );
		$out   = Client::clean_offers( array( $offer ), 'https://hub.test' );
		$this->assertCount( 1, $out );
		$this->assertStringContainsString( 'v=bbbbbbbbbbbb', $out[0]['package'] );
	}

	public function test_report_carries_w87_versions_and_mode() {
		$r = Hub::clean(
			array(
				'url'   => 'https://site.test/',
				'w87'   => array( 'plugin:w87-core' => '0.25.0', 'theme:w87-tema' => '1.0.3', 'plugin:akismet' => '5.0', 'plugin:w87-x' => 'not a version' ),
				'fleet' => 'auto',
			)
		);
		$this->assertSame( array( 'plugin:w87-core' => '0.25.0', 'theme:w87-tema' => '1.0.3' ), $r['w87'] );
		$this->assertSame( 'auto', $r['fleet'] );
		$this->assertArrayNotHasKey( 'fleet', Hub::clean( array( 'url' => 'https://site.test/', 'fleet' => 'yes' ) ) );
	}
}
