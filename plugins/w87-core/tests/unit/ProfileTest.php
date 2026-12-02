<?php
use Brain\Monkey\Functions;
use W87\Core\Profile\Profile;
use W87\Core\Profile\Schema;

class ProfileTest extends W87_Core_TestCase {

	public function test_defaults_are_complete_and_clean() {
		list( $clean, $warnings ) = Schema::sanitize( Schema::defaults() );
		$this->assertSame( Schema::defaults(), $clean );
		$this->assertSame( array(), $warnings );
	}

	public function test_unknown_keys_are_dropped_with_a_warning() {
		list( $clean, $warnings ) = Schema::sanitize(
			array(
				'password' => 'x',
				'modules'  => array( 'lumi' => 1, 'hospitality' => true ),
			)
		);
		$this->assertArrayNotHasKey( 'password', $clean );
		$this->assertTrue( $clean['modules']['lumi'] );
		$this->assertArrayNotHasKey( 'hospitality', $clean['modules'] );
		$this->assertCount( 2, $warnings );
	}

	public function test_colors_and_text_are_cleaned() {
		list( $clean, $warnings ) = Schema::sanitize(
			array(
				'site'     => array( 'label' => '<b>Wolf</b>   1987' ),
				'branding' => array(
					'colors' => array( 'navy' => '#ABC', 'magenta' => 'red;}body{' ),
					'font'   => 'Jost";}',
				),
				'kit'      => 'Spa Kit!',
			)
		);
		$this->assertSame( 'Wolf 1987', $clean['site']['label'] );
		$this->assertSame( '#aabbcc', $clean['branding']['colors']['navy'] );
		$this->assertSame( '', $clean['branding']['colors']['magenta'] );
		$this->assertSame( 'Jost', $clean['branding']['font'] );
		$this->assertSame( 'spakit', $clean['kit'] );
		$this->assertCount( 1, $warnings );
	}

	public function test_diff_lists_only_changes() {
		$old                        = Schema::defaults();
		$new                        = Schema::defaults();
		$new['modules']['lumi']     = true;
		$new['client']['nav_hidden'] = array( 'updates', 'system' );
		$changes                    = Schema::diff( $old, $new );
		$this->assertSame(
			array(
				array( 'path' => 'client.nav_hidden', 'from' => '', 'to' => 'updates, system' ),
				array( 'path' => 'modules.lumi', 'from' => 'off', 'to' => 'on' ),
			),
			$changes
		);
	}

	public function test_parse_round_trip() {
		$profile                     = Schema::defaults();
		$profile['integrations']['avada'] = false;
		$json                        = json_encode( Profile::envelope( $profile, '0.3.0', '2026-12-02T00:00:00+00:00' ) );
		$out                         = Profile::parse( $json );
		$this->assertTrue( $out['ok'] );
		$this->assertSame( $profile, $out['profile'] );
	}

	public function test_parse_rejects_bad_input() {
		$this->assertFalse( Profile::parse( '' )['ok'] );
		$this->assertFalse( Profile::parse( '{nope' )['ok'] );
		$this->assertFalse( Profile::parse( '{"format":"other","profile":{}}' )['ok'] );
		$this->assertFalse( Profile::parse( '{"format":"w87-profile","profile":{}}' )['ok'] );
		$this->assertFalse( Profile::parse( str_repeat( ' ', Profile::MAX_BYTES + 1 ) . '{}' )['ok'] );
	}

	public function test_parse_rejects_newer_schema() {
		$out = Profile::parse( json_encode( array( 'format' => 'w87-profile', 'schema' => Schema::VERSION + 1, 'profile' => array() ) ) );
		$this->assertFalse( $out['ok'] );
		$this->assertStringContainsString( 'newer W87 Core', $out['error'] );
	}

	public function test_import_keeps_checkpoint_and_restore_puts_it_back() {
		$store = array( Profile::OPTION => Schema::defaults() );
		Functions\when( 'get_option' )->alias(
			static function ( $k, $d = false ) use ( &$store ) {
				return array_key_exists( $k, $store ) ? $store[ $k ] : $d;
			}
		);
		Functions\when( 'update_option' )->alias(
			static function ( $k, $v ) use ( &$store ) {
				$store[ $k ] = $v;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			static function ( $k ) use ( &$store ) {
				unset( $store[ $k ] );
				return true;
			}
		);

		$profile                   = new Profile();
		$next                      = Schema::defaults();
		$next['modules']['sona']   = true;
		$result                    = $profile->import( json_encode( Profile::envelope( $next, '0.3.0', 'now' ) ) );
		$this->assertTrue( $result['ok'] );
		$this->assertTrue( $profile->get()['modules']['sona'] );
		$this->assertNotNull( $profile->checkpoint() );

		$this->assertTrue( $profile->restore() );
		$this->assertFalse( $profile->get()['modules']['sona'] );
		$this->assertNull( $profile->checkpoint() );
		$this->assertFalse( $profile->restore() );
	}
}
