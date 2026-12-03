<?php
use W87\Core\Admin\Noto;
use W87\Core\Noto\Brands;
use W87\Core\Tokens;

class NotoTest extends W87_Core_TestCase {

	public function test_default_colors_follow_the_core_palette() {
		$c = Brands::default_colors();
		$this->assertSame( array( 'primary', 'secondary', 'accent', 'deep', 'light', 'highlight' ), array_keys( $c ) );
		$this->assertSame( '#c90078', strtolower( $c['primary'] ) );
		$this->assertSame( '#008fe0', strtolower( $c['secondary'] ) );
		$this->assertSame( '#f84db3', strtolower( $c['accent'] ) );
		$this->assertSame( '#09132f', strtolower( $c['deep'] ), 'Navy stays #09132F (Vincent, 3 Dec 2026).' );
		$this->assertSame( '#f3f0fa', strtolower( $c['light'] ) );
		$this->assertSame( '#f3f0fa', Tokens::defaults()['colors']['light'] );
		$this->assertSame( '#ffc857', strtolower( $c['highlight'] ), 'Highlight: the gold from the Tema Theme Settings mockup.' );
	}

	public function test_clean_always_has_one_valid_active_brand() {
		$empty = Brands::clean( null, 'Wolf 1987' );
		$this->assertSame( 'w87', $empty['active'] );
		$this->assertSame( 'Wolf 1987', $empty['brands']['w87']['name'] );
		$this->assertSame( 0, $empty['brands']['w87']['logos']['primary'] );

		$raw = array(
			'active' => 'missing',
			'brands' => array(
				'solace' => array(
					'name'   => '<b>Solace</b>',
					'colors' => array( 'primary' => '#123456', 'secondary' => 'red; }', 'deep' => 'nope' ),
					'logos'  => array( 'primary' => '12', 'dark' => -4, 'other' => 9 ),
					'folder' => '7',
				),
			),
		);
		$c   = Brands::clean( $raw );
		$this->assertSame( 'solace', $c['active'], 'An unknown active ID falls back to the first brand.' );
		$b = $c['brands']['solace'];
		$this->assertSame( 'Solace', $b['name'] );
		$this->assertSame( '#123456', $b['colors']['primary'] );
		$this->assertSame( Brands::default_colors()['secondary'], $b['colors']['secondary'], 'Bad colours fall back to the palette.' );
		$this->assertSame( Brands::default_colors()['deep'], $b['colors']['deep'] );
		$this->assertSame( array( 'primary' => 12, 'dark' => 0, 'mark' => 0, 'favicon' => 0, 'banner' => 0 ), $b['logos'] );
		$this->assertSame( 7, $b['folder'] );
	}

	public function test_clean_caps_the_number_of_brands() {
		$raw = array( 'brands' => array() );
		for ( $i = 0; $i < Brands::MAX + 5; $i++ ) {
			$raw['brands'][ 'b' . $i ] = array( 'name' => 'B' . $i );
		}
		$this->assertCount( Brands::MAX, Brands::clean( $raw )['brands'] );
	}

	public function test_new_id_is_unique() {
		$this->assertSame( 'wolf-1987', Brands::new_id( 'Wolf 1987', array() ) );
		$this->assertSame( 'wolf-1987-2', Brands::new_id( 'Wolf 1987', array( 'wolf-1987' ) ) );
		$this->assertSame( 'wolf-1987-3', Brands::new_id( 'Wolf 1987', array( 'wolf-1987', 'wolf-1987-2' ) ) );
		$this->assertSame( 'brand', Brands::new_id( '!!!', array() ) );
	}

	public function test_contrast_matches_wcag() {
		$this->assertSame( 21.0, Brands::contrast( '#000000', '#ffffff' ) );
		$this->assertSame( 1.0, Brands::contrast( '#c90078', '#c90078' ) );
		$this->assertSame( 18.3, Brands::contrast( '#09132f', '#ffffff' ) );
	}

	public function test_readable_picks_the_better_text_colour() {
		$navy = Brands::readable( '#09132f' );
		$this->assertSame( '#ffffff', $navy['text'] );
		$this->assertSame( 'aa', $navy['grade'] );

		$light = Brands::readable( '#f3f0fa' );
		$this->assertSame( 'navy', $light['text'] );
		$this->assertSame( 'aa', $light['grade'] );

		$this->assertSame( 'aa', Brands::readable( '#c90078' )['grade'] );
		$this->assertContains( Brands::readable( '#7f7f7f' )['grade'], array( 'aa', 'large' ) );
	}

	public function test_profile_round_trip_stores_defaults_as_empty() {
		$this->assertSame(
			array( 'magenta' => '', 'cyan' => '', 'pink' => '', 'navy' => '', 'light' => '', 'highlight' => '' ),
			Brands::to_profile( Brands::default_colors() ),
			'The default palette prints no extra CSS.'
		);
		$custom = array_merge( Brands::default_colors(), array( 'primary' => '#123456' ) );
		$p      = Brands::to_profile( $custom );
		$this->assertSame( '#123456', $p['magenta'] );
		$this->assertSame( '', $p['cyan'] );
		$this->assertSame( $custom, Brands::from_profile( $p ) );
	}

	public function test_tab_whitelist() {
		$this->assertSame( 'colors', Noto::tab( 'colors' ) );
		$this->assertSame( 'settings', Noto::tab( 'settings' ) );
		$this->assertSame( 'brand', Noto::tab( 'evil' ) );
		$this->assertSame( 'brand', Noto::tab( array( 'colors' ) ) );
	}
}
