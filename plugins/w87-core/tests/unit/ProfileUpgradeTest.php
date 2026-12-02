<?php
use W87\Core\Profile\Schema;
use W87\Core\Fixtures\V030\Schema as Schema030;
use W87\Core\Tokens;

/**
 * A profile must survive 0.3.0 -> 0.4.x (upgrade) and 0.4.x -> 0.3.0 (rollback).
 * 0.2.0 never reads w87_profile, so it cannot damage it.
 */
class ProfileUpgradeTest extends W87_Core_TestCase {

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/fixtures/schema-0.3.0.php';
	}

	private function saved_by_030() {
		$p = Schema030::defaults();
		$p['site']['label']             = 'Wolf 1987';
		$p['modules']['lumi']           = true;
		$p['modules']['taso']           = true;
		$p['client']['welcome']         = 'Hello from the studio';
		$p['client']['nav_hidden']      = array( 'tools.php' );
		$p['branding']['colors']['navy'] = '#101010';
		$p['branding']['font']          = 'Inter';
		$p['integrations']['amelia']    = true;
		list( $clean ) = Schema030::sanitize( $p );
		return $clean;
	}

	public function test_same_schema_version() {
		$this->assertSame( Schema030::VERSION, Schema::VERSION, 'Additive fields only: the schema number must not change.' );
	}

	public function test_upgrade_keeps_every_value() {
		$old                = $this->saved_by_030();
		list( $new, $warn ) = Schema::sanitize( $old );
		$this->assertSame( array(), $warn );
		foreach ( Schema030::flatten( $old ) as $path => $value ) {
			$this->assertSame( $value, Schema::flatten( $new )[ $path ], $path );
		}
		$this->assertSame( '', $new['branding']['appearance'], 'New field starts empty, meaning light.' );
		$this->assertSame( 'light', Tokens::resolve( $new['branding'] )['appearance'] );
	}

	public function test_rollback_keeps_every_value_030_knows() {
		list( $new ) = Schema::sanitize( $this->saved_by_030() );
		$new['branding']['appearance'] = 'dark';
		list( $back ) = Schema030::sanitize( $new );
		$this->assertSame( $this->saved_by_030(), $back, '0.3.0 reads a 0.4 profile and keeps everything it knows.' );
		list( $again ) = Schema::sanitize( $back );
		$this->assertSame( '', $again['branding']['appearance'], 'After a rollback and re-upgrade, appearance falls back to light; nothing else changes.' );
	}

	public function test_appearance_values() {
		list( $p, $w ) = Schema::sanitize( array( 'branding' => array( 'appearance' => 'Dark' ) ) );
		$this->assertSame( 'dark', $p['branding']['appearance'] );
		$this->assertSame( array(), $w );
		list( $p, $w ) = Schema::sanitize( array( 'branding' => array( 'appearance' => 'neon' ) ) );
		$this->assertSame( '', $p['branding']['appearance'] );
		$this->assertCount( 1, $w );
		$this->assertSame( 'w87-appearance-auto', Tokens::appearance_class( 'auto' ) );
		$this->assertSame( 'w87-appearance-light', Tokens::appearance_class( '' ) );
		$this->assertSame( 'w87-appearance-light', Tokens::appearance_class( 'neon' ) );
	}

	public function test_appearance_does_not_print_colour_overrides() {
		$t = Tokens::resolve( array( 'appearance' => 'dark' ) );
		$this->assertSame( 'dark', $t['appearance'] );
		$this->assertSame( '', Tokens::css( $t ), 'Appearance is a class switch, not inline CSS.' );
	}

	public function test_one_shared_stylesheet() {
		$css = file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/tokens.css' );
		$this->assertStringContainsString( '.w87-appearance-dark .w87-core-app', $css );
		$this->assertStringContainsString( 'prefers-color-scheme: dark', $css );
		$this->assertStringContainsString( "body.w87cc {", $css, 'The admin shell reads the same tokens.' );
		$shell = file_get_contents( dirname( __DIR__, 2 ) . '/shell/assets/css/admin.css' );
		$this->assertDoesNotMatchRegularExpression( '/--w87-(navy|magenta|cyan|pink|ink|text|muted|card|page|line):/', $shell, 'The shell must not redefine Core tokens.' );
	}
}
