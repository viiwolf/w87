<?php
use Brain\Monkey\Functions;
use W87\Core\Admin\CommandCenter;
use W87\Core\Profile\Schema;

class TemplateSmokeTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\stubs(
			array(
				'admin_url'      => static function ( $p = '' ) {
					return 'https://example.test/wp-admin/' . $p;
				},
				'sanitize_file_name' => static function ( $s ) {
					return $s;
				},
				'wp_nonce_field' => static function () {
					echo '<input type="hidden" name="_wpnonce" value="n">';
				},
				'submit_button'  => static function ( $text ) {
					echo '<button>' . $text . '</button>';
				},
				'checked'        => static function ( $a, $b = true ) {
					echo (string) $a === (string) $b ? ' checked' : '';
				},
			)
		);
	}

	public function test_profile_screen_has_appearance_switch() {
		$html = $this->render(
			array(
				'profile'    => array( 'branding' => array( 'appearance' => 'dark' ) ),
				'pending'    => false,
				'checkpoint' => null,
				'notice'     => 'appearance',
			)
		);
		$this->assertStringContainsString( 'w87_core_profile_appearance', $html );
		$this->assertStringContainsString( 'value="dark"  checked', $html );
		$this->assertStringContainsString( 'Appearance saved.', $html );
	}

	private function render( array $data ) {
		ob_start();
		CommandCenter::template( 'profile', $data );
		return ob_get_clean();
	}

	public function test_profile_screen_renders_without_pending() {
		$html = $this->render(
			array(
				'profile'    => Schema::defaults(),
				'pending'    => false,
				'checkpoint' => null,
				'notice'     => '',
			)
		);
		$this->assertStringContainsString( 'w87_core_profile_export', $html );
		$this->assertStringContainsString( 'modules.lumi', $html );
		$this->assertStringNotContainsString( 'w87_core_profile_restore', $html );
	}

	public function test_profile_screen_renders_preview_and_restore() {
		$html = $this->render(
			array(
				'profile'    => Schema::defaults(),
				'pending'    => array(
					'ok'       => true,
					'warnings' => array( 'Unknown setting "x" was ignored.' ),
					'changes'  => array( array( 'path' => 'modules.sona', 'from' => 'off', 'to' => 'on' ) ),
					'error'    => '',
				),
				'checkpoint' => array( 'saved' => '2026-12-02T00:00:00+00:00', 'profile' => Schema::defaults() ),
				'notice'     => 'imported',
			)
		);
		$this->assertStringContainsString( 'w87_core_profile_apply', $html );
		$this->assertStringContainsString( 'modules.sona', $html );
		$this->assertStringContainsString( 'w87_core_profile_restore', $html );
		$this->assertStringContainsString( 'notice-success', $html );
	}

	public function test_profile_screen_renders_error() {
		$html = $this->render(
			array(
				'profile'    => Schema::defaults(),
				'pending'    => array( 'ok' => false, 'error' => 'The file is not valid JSON.', 'warnings' => array() ),
				'checkpoint' => null,
				'notice'     => '',
			)
		);
		$this->assertStringContainsString( 'The file is not valid JSON.', $html );
		$this->assertStringNotContainsString( 'w87_core_profile_apply', $html );
	}
}
