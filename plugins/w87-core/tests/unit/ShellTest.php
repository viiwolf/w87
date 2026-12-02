<?php
use Brain\Monkey\Functions;
use W87\Core\Shell;

/**
 * Runs after BootSmokeTest has loaded the shell (alphabetical order); loads it itself otherwise.
 */
class ShellTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\stubs(
			array(
				'is_admin'        => true,
				'home_url'        => 'https://example.test/',
				'esc_url_raw'     => static function ( $u ) {
					return $u;
				},
				'sanitize_text_field' => static function ( $s ) {
					return trim( strip_tags( (string) $s ) );
				},
				'absint'          => static function ( $n ) {
					return abs( (int) $n );
				},
				'is_ssl'          => false,
			)
		);
		if ( ! function_exists( 'w87cc_get' ) ) {
			Shell::load();
		}
	}

	public function test_shell_loaded_from_core() {
		$this->assertTrue( function_exists( 'w87cc_enabled' ) );
		$this->assertSame( W87_CORE_VERSION, W87CC_VERSION );
	}

	public function test_off_by_default() {
		Functions\when( 'get_option' )->justReturn( array() );
		$this->assertSame( 'off', w87cc_defaults()['mode'] );
		$this->assertSame( 'off', w87cc_sanitize( array() )['mode'] );
		$this->assertSame( 'on', w87cc_sanitize( array( 'mode' => 'on' ) )['mode'] );
		$this->assertArrayNotHasKey( 'landing', w87cc_defaults() );
	}

	public function test_menu_rules() {
		$this->assertTrue( w87cc_rule_match( 'w87-lumi', '~^w87-' ) );
		$this->assertTrue( w87cc_rule_match( 'w87-core', 'w87-core' ) );
		$this->assertFalse( w87cc_rule_match( 'edit.php', 'edit.php?post_type=page' ) );
	}

	public function test_no_old_records_or_dashboard() {
		$this->assertFalse( function_exists( 'w87cc_has_records' ) );
		$this->assertFalse( function_exists( 'w87cc_render_command_center' ) );
		$groups = w87cc_menu_groups();
		$this->assertSame( array( 'w87-core', '~^w87-' ), $groups['command']['items'] );
	}
}
