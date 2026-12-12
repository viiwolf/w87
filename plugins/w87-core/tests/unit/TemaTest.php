<?php
use W87\Core\Admin\Tema;
use W87\Core\Tema\Library;
use W87\Core\Tema\Preview;
use W87\Core\Tema\Recovery;
use W87\Core\Tema\Sections;
use W87\Core\Tema\Settings;

class TemaTest extends W87_Core_TestCase {

	private function theme_dir() {
		return dirname( __DIR__, 4 ) . '/themes/w87-tema/';
	}

	public function test_settings_clean_limits_values_to_the_choices() {
		$d = Settings::defaults();
		$this->assertSame( $d, Settings::clean( array() ) );
		$c = Settings::clean(
			array(
				'layout'    => 'boxed',
				'container' => '1280',
				'spacing'   => 9999,
				'radius'    => 'x',
				'extra'     => 'dropped',
			)
		);
		$this->assertSame( 'boxed', $c['layout'] );
		$this->assertSame( 1280, $c['container'] );
		$this->assertSame( $d['spacing'], $c['spacing'], 'Values outside the list fall back.' );
		$this->assertSame( $d['radius'], $c['radius'] );
		$this->assertArrayNotHasKey( 'extra', $c );
		$this->assertSame( 'wide', Settings::clean( array( 'layout' => '<script>' ) )['layout'] );
		$this->assertSame( array( 'sticky', 'fullscreen' ), array( $d['header'], $d['menu'] ) );
		$h = Settings::clean( array( 'header' => 'static', 'menu' => 'dropdown' ) );
		$this->assertSame( array( 'static', 'dropdown' ), array( $h['header'], $h['menu'] ) );
		$h = Settings::clean( array( 'header' => 'floating', 'menu' => '<b>' ) );
		$this->assertSame( array( 'sticky', 'fullscreen' ), array( $h['header'], $h['menu'] ) );
	}

	public function test_a_submitted_group_switches_off_what_is_missing() {
		$c = Settings::clean( array( 'components' => array( 'buttons' => '1' ), 'brand' => array( 'none' => 1 ) ) );
		$this->assertTrue( $c['components']['buttons'] );
		$this->assertFalse( $c['components']['cards'] );
		$this->assertSame( array( 'logo' => false, 'colors' => false, 'fonts' => false ), $c['brand'] );
		$p = Tema::posted_settings( array( 'layout' => 'full' ) );
		$this->assertSame( array( 'none' => 1 ), $p['components'], 'All boxes unticked means all off.' );
	}

	public function test_restore_points_keep_the_newest() {
		$list = array();
		for ( $i = 0; $i < Recovery::KEEP + 3; $i++ ) {
			$list = Recovery::push( $list, array( 'id' => 'p' . $i ) );
		}
		$this->assertCount( Recovery::KEEP, $list );
		$this->assertSame( 'p' . ( Recovery::KEEP + 2 ), $list[0]['id'], 'Newest first.' );
		$this->assertSame( 0, Recovery::find( $list, $list[0]['id'] ) );
		$this->assertSame( -1, Recovery::find( $list, 'p0' ), 'The oldest fell off.' );
	}

	public function test_activation_outside_tema_keeps_a_restore_point() {
		$p = Recovery::outside_point( 'w87-tema', 'twentytwentyfive', 'twentytwentyfive', 'Twenty Twenty-Five', false );
		$this->assertSame( 'twentytwentyfive', $p['undo']['stylesheet'] );
		$this->assertStringContainsString( 'Twenty Twenty-Five', $p['label'] );
		$this->assertNull( Recovery::outside_point( 'w87-tema', 'twentytwentyfive', '', '', true ), 'The Activate button records its own point.' );
		$this->assertNull( Recovery::outside_point( 'twentytwentyfive', 'w87-tema', '', '', false ), 'Leaving Tema is not recorded here.' );
	}

	public function test_the_child_theme_is_used_only_when_it_belongs_to_tema() {
		$this->assertSame( 'w87-tema-child', Library::pick_site_theme( 'w87-tema' ) );
		$this->assertSame( 'w87-tema', Library::pick_site_theme( '' ), 'No child installed.' );
		$this->assertSame( 'w87-tema', Library::pick_site_theme( 'twentytwentyfive' ), 'A child of another theme is ignored.' );
		$this->assertNotNull( Recovery::outside_point( 'w87-tema-child', 'twentytwentyfive', '', '', false ), 'Activating the child from Appearance keeps a restore point.' );
		$this->assertNull( Recovery::outside_point( 'w87-tema-child', 'w87-tema', '', '', false ), 'Moving from Tema to its child is not a new restore point.' );
	}

	public function test_kit_placeholders_are_filled_and_escaped() {
		\Brain\Monkey\Functions\when( 'esc_url' )->alias(
			static function ( $u ) {
				return htmlspecialchars( $u, ENT_QUOTES );
			}
		);
		$html = '<a href="{{page:contact}}">x</a><img src="{{img:hero.webp}}"><img src="{{tema}}/a.svg"><a href="{{page:}}">home</a>';
		$out  = Library::fill(
			$html,
			static function ( $slug ) {
				return '' === $slug ? 'https://s.test/' : 'https://s.test/?page_id=' . $slug . '&a="b"';
			},
			static function ( $file ) {
				return 'https://s.test/up/' . $file;
			},
			'https://s.test/t'
		);
		$this->assertStringContainsString( 'https://s.test/up/hero.webp', $out );
		$this->assertStringContainsString( 'https://s.test/t/a.svg', $out );
		$this->assertStringContainsString( 'href="https://s.test/"', $out );
		$this->assertStringNotContainsString( '"b"', $out, 'URLs are escaped.' );
		$this->assertStringNotContainsString( '{{', $out );
	}

	public function test_every_kit_folder_has_a_manifest() {
		$kits = glob( dirname( __DIR__, 4 ) . '/themes/w87-tema/kits/*', GLOB_ONLYDIR );
		$this->assertNotEmpty( $kits );
		foreach ( $kits as $dir ) {
			$this->assertFileExists( $dir . '/kit.json', basename( $dir ) . ' has no kit.json.' );
		}
	}

	public function test_kit_sites_limit_where_a_kit_shows() {
		\Brain\Monkey\Functions\when( 'sanitize_title' )->alias(
			static function ( $s ) {
				return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', $s ) );
			}
		);
		$this->assertSame( array( 'kollersearch.com', 'staging.wolf1987.com' ), Library::clean_sites( array( 'https://www.KollerSearch.com/', 'staging.wolf1987.com', 'not a host', 42 ) ) );
		$kit = Library::clean_kit( array( 'name' => 'K', 'sites' => array( 'kollersearch.com', 'staging.wolf1987.com' ) ), 'k' );
		$this->assertTrue( Library::kit_allowed( $kit, 'kollersearch.com' ) );
		$this->assertTrue( Library::kit_allowed( $kit, 'www.kollersearch.com' ) );
		$this->assertTrue( Library::kit_allowed( $kit, 'staging.wolf1987.com' ) );
		$this->assertFalse( Library::kit_allowed( $kit, 'wolf1987.com' ) );
		$this->assertTrue( Library::kit_allowed( Library::clean_kit( array( 'name' => 'Open' ), 'open' ), 'anything.test' ) );
		$corp = Library::clean_kit( json_decode( (string) file_get_contents( dirname( __DIR__, 4 ) . '/themes/w87-tema/kits/corporate/kit.json' ), true ), 'corporate' );
		$this->assertSame( array( 'kollersearch.com', 'staging.wolf1987.com' ), $corp['sites'] );
	}

	public function test_kit_manifest_is_cleaned() {
		\Brain\Monkey\Functions\when( 'sanitize_title' )->alias(
			static function ( $s ) {
				return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', $s ) );
			}
		);
		$this->assertNull( Library::clean_kit( array( 'name' => 'X' ), '../evil' ) );
		$this->assertNull( Library::clean_kit( array(), 'ok' ) );
		$kit = Library::clean_kit(
			array(
				'name'   => '<b>Agency</b>',
				'cover'  => '../../wp-config.php',
				'colors' => array( 'primary' => '#C90078', 'bad' => 'red', 'Up' => '#000000' ),
				'pages'  => array(
					array( 'title' => 'Home', 'slug' => 'Home Page', 'file' => 'home.html', 'front' => true, 'template' => 'page-canvas' ),
					array( 'title' => 'Bad', 'slug' => 'bad', 'file' => '../x.html', 'template' => 'single' ),
					array( 'title' => '' ),
				),
			),
			'creative-agency'
		);
		$this->assertSame( 'Agency', $kit['name'] );
		$this->assertSame( '', $kit['cover'] );
		$this->assertSame( array( 'primary' => '#c90078' ), $kit['colors'] );
		$this->assertCount( 2, $kit['pages'] );
		$this->assertSame( 'home-page', $kit['pages'][0]['slug'] );
		$this->assertTrue( $kit['pages'][0]['front'] );
		$this->assertSame( '', $kit['pages'][1]['file'], 'Paths outside the kit are refused.' );
		$this->assertSame( 'page-canvas', $kit['pages'][1]['template'] );
	}

	public function test_the_creative_agency_kit_is_complete() {
		\Brain\Monkey\Functions\when( 'sanitize_title' )->returnArg();
		$dir = $this->theme_dir() . 'kits/creative-agency/';
		$kit = Library::clean_kit( json_decode( (string) file_get_contents( $dir . 'kit.json' ), true ), 'creative-agency' );
		$this->assertSame( 'Creative Agency', $kit['name'] );
		$this->assertFileExists( $dir . 'images/' . $kit['cover'] );
		$this->assertCount( 5, $kit['pages'] );
		$front = 0;
		foreach ( $kit['pages'] as $page ) {
			$front += $page['front'] ? 1 : 0;
			$html   = (string) file_get_contents( $dir . 'pages/' . $page['file'] );
			$this->assertNotSame( '', $html );
			$this->assertStringNotContainsString( '<?php', $html );
			preg_match_all( '/\{\{img:([^}]+)\}\}/', $html, $m );
			foreach ( $m[1] as $img ) {
				$this->assertFileExists( $dir . 'images/' . $img, $page['file'] . ' uses a missing image.' );
			}
			$this->assertStringNotContainsString( 'placeholder-project.svg', $html );
		}
		$this->assertSame( 1, $front, 'Exactly one home page.' );
		$this->assertCount( 12, $kit['images'] );
	}

	public function test_header_and_footer_presets_are_found() {
		$all = array(
			'w87-tema/header-main'   => array( 'blocktypes' => array( 'core/template-part/header' ) ),
			'w87-tema/footer-mini'   => array( 'blocktypes' => array( 'core/template-part/footer' ) ),
			'w87-tema/hero'          => array( 'blocktypes' => array() ),
			'w87-tema/cta'           => array( 'blocktypes' => array( 'core/post-content' ) ),
		);
		$this->assertSame( array( 'w87-tema/header-main' ), array_keys( Sections::presets( $all, 'header' ) ) );
		$this->assertSame( array( 'w87-tema/footer-mini' ), array_keys( Sections::presets( $all, 'footer' ) ) );
		$this->assertSame( array( 'w87-tema/hero', 'w87-tema/cta' ), array_keys( Sections::not_parts( $all ) ) );
	}

	public function test_preview_requests_are_cleaned() {
		\Brain\Monkey\Functions\when( 'sanitize_title' )->returnArg();
		$this->assertNull( Preview::clean( array( 'type' => 'evil', 'id' => 'x' ) ) );
		$this->assertNull( Preview::clean( array( 'type' => 'pattern', 'id' => '../../x' ) ) );
		$r = Preview::clean(
			array(
				'type'     => 'kit',
				'id'       => 'creative-agency',
				'look'     => 'original',
				'colors'   => array( 'primary' => '#FFFFFF', 'x' => 'javascript:' ),
				'settings' => array( 'layout' => 'full' ),
			)
		);
		$this->assertSame( 'original', $r['look'] );
		$this->assertSame( array( 'primary' => '#ffffff' ), $r['colors'] );
		$this->assertTrue( $r['draft'] );
		$this->assertSame( 'full', $r['settings']['layout'] );
		$this->assertSame( '', Preview::clean( array( 'type' => 'site', 'id' => 'ignored' ) )['id'] );
		$this->assertContains( 'page', Preview::hierarchy_types() );
	}

	public function test_tabs() {
		$this->assertSame( 'overview', Tema::tab( 'nope' ) );
		$this->assertSame( 'sections', Tema::tab( 'sections' ) );
		$this->assertSame( array_values( array_diff( Tema::TABS, array( 'builder' ) ) ), array_keys( Tema::tabs() ), 'Builder shows only with W87 Viza active.' );
		$this->assertSame( 'Sections', Tema::category( array( 'featured' ) ) );
		$this->assertSame( 'Hero', Tema::category( array( 'featured', 'w87-tema-hero' ) ) );
	}

	public function test_theme_patterns_have_valid_headers() {
		foreach ( glob( $this->theme_dir() . 'patterns/*.php' ) as $file ) {
			$src = (string) file_get_contents( $file );
			preg_match( '/Slug:\s*(\S+)/', $src, $slug );
			preg_match( '/Title:\s*(.+)/', $src, $title );
			$this->assertNotEmpty( $slug, basename( $file ) );
			$this->assertNotNull( Library::clean_header( array( 'slug' => $slug[1], 'title' => trim( $title[1] ) ), $file ), basename( $file ) );
		}
	}
}
