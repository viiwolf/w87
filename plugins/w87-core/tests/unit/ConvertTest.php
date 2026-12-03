<?php
use W87\Core\Admin\MediConvert;

class ConvertTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		\Brain\Monkey\Functions\when( 'size_format' )->alias(
			static function ( $bytes ) {
				return round( $bytes / 1000000, 1 ) . ' MB';
			}
		);
	}

	public function test_detail_for_converted_images() {
		$d = MediConvert::detail( 'converted', 2400000, 312000 );
		$this->assertSame( 'converted', $d[0] );
		$this->assertStringContainsString( '87% smaller', $d[1] );
		$this->assertStringContainsString( '→', $d[1] );
		$this->assertSame( array( 'converted', 'Converted' ), MediConvert::detail( 'converted', 0, 0 ), 'No sizes recorded: no made-up numbers.' );
	}

	public function test_detail_for_kept_and_failed_images() {
		$this->assertSame( array( 'skipped', 'Kept original' ), MediConvert::detail( 'skipped', 14000, 0 ) );
		$this->assertSame( array( 'skipped', 'WebP was larger' ), MediConvert::detail( 'skipped', 14000, 0, 'WebP was larger' ) );
		$this->assertSame( array( 'error', 'Failed' ), MediConvert::detail( 'error', 0, 0 ) );
		$this->assertSame( array( 'error', 'Unknown' ), MediConvert::detail( 'whatever', 0, 0, 'Unknown' ), 'Unknown states read as failures, never as success.' );
	}

	public function test_not_ready_without_the_converter() {
		if ( class_exists( 'W87_Converter' ) ) {
			$this->markTestSkipped( 'Converter loaded in this run.' );
		}
		$this->assertFalse( MediConvert::ready() );
	}
}
