<?php
use W87\Core\Admin\MediaGallery;
use W87\Core\Medi\Folders;
use W87\Core\Medi\Library;

class MediTest extends W87_Core_TestCase {

	private function term( $id, $name, $parent = 0, $count = 0 ) {
		return array(
			'term_id' => $id,
			'name'    => $name,
			'parent'  => $parent,
			'count'   => $count,
		);
	}

	public function test_tree_nests_sorts_and_totals() {
		$tree = Folders::tree(
			array(
				$this->term( 3, 'Videos', 0, 2 ),
				$this->term( 1, 'brand', 0, 4 ),
				$this->term( 2, 'Logos', 1, 3 ),
				$this->term( 4, 'Icons', 1, 1 ),
				$this->term( 5, 'Lost parent', 99, 5 ),
			)
		);
		$this->assertSame( array( 'brand', 'Lost parent', 'Videos' ), array_column( $tree, 'name' ) );
		$this->assertSame( 8, $tree[0]['total'] );
		$this->assertSame( 4, $tree[0]['count'] );
		$this->assertSame( array( 'Icons', 'Logos' ), array_column( $tree[0]['children'], 'name' ) );
		$this->assertSame( array(), Folders::tree( array() ) );
	}

	public function test_tree_survives_parent_loops() {
		$tree = Folders::tree(
			array(
				$this->term( 1, 'A', 2, 1 ),
				$this->term( 2, 'B', 1, 1 ),
				$this->term( 3, 'Self', 3, 1 ),
			)
		);
		$names = array_column( $tree, 'name' );
		$this->assertContains( 'Self', $names );
		$this->assertCount( 2, $tree );
		$flat = array();
		array_walk_recursive(
			$tree,
			static function ( $v, $k ) use ( &$flat ) {
				if ( 'name' === $k ) {
					$flat[] = $v;
				}
			}
		);
		sort( $flat );
		$this->assertSame( array( 'A', 'B', 'Self' ), $flat );
	}

	public function test_descendants() {
		$terms = array(
			$this->term( 1, 'a' ),
			$this->term( 2, 'b', 1 ),
			$this->term( 3, 'c', 2 ),
			$this->term( 4, 'd' ),
			$this->term( 5, 'e', 5 ),
		);
		$this->assertSame( array( 1, 2, 3 ), Folders::descendants( $terms, 1 ) );
		$this->assertSame( array( 4 ), Folders::descendants( $terms, 4 ) );
		$this->assertSame( array( 5 ), Folders::descendants( $terms, 5 ) );
	}

	public function test_clean_name() {
		$this->assertSame( 'Brand Kit', Folders::clean_name( "  <b>Brand</b>\n  Kit " ) );
		$this->assertSame( '', Folders::clean_name( array( 'x' ) ) );
		$this->assertSame( 80, strlen( Folders::clean_name( str_repeat( 'x', 200 ) ) ) );
	}

	public function test_args_defaults_and_whitelists() {
		$a = Library::args( array() );
		$this->assertSame(
			array(
				'folder'   => 0,
				'type'     => 'all',
				'search'   => '',
				'sort'     => 'newest',
				'page'     => 1,
				'per_page' => 24,
			),
			$a
		);
		$b = Library::args(
			array(
				'folder'   => '-7',
				'type'     => 'exe',
				'sort'     => 'random',
				'page'     => '-3',
				'per_page' => '1000',
				'search'   => ' <i>logo</i> ',
			)
		);
		$this->assertSame( 0, $b['folder'] );
		$this->assertSame( 'all', $b['type'] );
		$this->assertSame( 'newest', $b['sort'] );
		$this->assertSame( 1, $b['page'] );
		$this->assertSame( 24, $b['per_page'] );
		$this->assertSame( 'logo', $b['search'] );
		$this->assertSame( Library::UNFILED, Library::args( array( 'folder' => -1 ) )['folder'] );
		$this->assertSame( 96, Library::args( array( 'per_page' => '96' ) )['per_page'] );
	}

	public function test_query_args() {
		$q = Library::query_args( Library::args( array( 'folder' => 7, 'type' => 'document', 'sort' => 'name', 'search' => 'deck' ) ) );
		$this->assertSame( 'attachment', $q['post_type'] );
		$this->assertSame( 'inherit', $q['post_status'] );
		$this->assertSame( array( 'application', 'text' ), $q['post_mime_type'] );
		$this->assertSame( array( 'title', 'ASC' ), array( $q['orderby'], $q['order'] ) );
		$this->assertSame( 'deck', $q['s'] );
		$this->assertSame( array( 7 ), $q['tax_query'][0]['terms'] );
		$this->assertTrue( $q['tax_query'][0]['include_children'] );

		$u = Library::query_args( Library::args( array( 'folder' => -1 ) ) );
		$this->assertSame( 'NOT EXISTS', $u['tax_query'][0]['operator'] );
		$this->assertArrayNotHasKey( 'post_mime_type', $u );

		$all = Library::query_args( Library::args( array() ) );
		$this->assertArrayNotHasKey( 'tax_query', $all );
		$this->assertArrayNotHasKey( 's', $all );
	}

	private function seo_map( array $item ) {
		$out = array();
		foreach ( Library::seo( $item ) as $c ) {
			$out[ $c['key'] ] = $c['pass'];
		}
		return $out;
	}

	public function test_seo_checks() {
		$good = $this->seo_map(
			array(
				'filename' => 'harbour-sunset.webp',
				'alt'      => 'Boats in the harbour at sunset',
				'mime'     => 'image/webp',
				'filesize' => 120000,
				'width'    => 1600,
			)
		);
		$this->assertSame( array( 'filename', 'alt', 'alt-words', 'size', 'width', 'format' ), array_keys( $good ) );
		$this->assertNotContains( false, $good );

		$bad = $this->seo_map(
			array(
				'filename' => 'IMG_2041.jpg',
				'alt'      => '',
				'mime'     => 'image/jpeg',
				'filesize' => 3000000,
				'width'    => 6000,
			)
		);
		$this->assertNotContains( true, $bad );

		$lazy_alt = $this->seo_map(
			array(
				'filename' => 'harbour-sunset.jpg',
				'alt'      => 'harbour sunset',
				'mime'     => 'image/jpeg',
				'filesize' => 1000,
				'width'    => 100,
			)
		);
		$this->assertTrue( $lazy_alt['alt'] );
		$this->assertFalse( $lazy_alt['alt-words'] );

		$video = $this->seo_map(
			array(
				'filename' => 'launch-teaser.mp4',
				'alt'      => '',
				'mime'     => 'video/mp4',
				'filesize' => 9000000,
				'width'    => 0,
			)
		);
		$this->assertSame( array( 'filename' => true ), $video );
	}

	public function test_content_uses() {
		$this->assertTrue( Library::content_uses( '<img class="wp-image-42" src="x">', 42 ) );
		$this->assertFalse( Library::content_uses( '<img class="wp-image-420" src="x">', 42 ) );
		$this->assertTrue( Library::content_uses( '<!-- wp:image {"id":42,"sizeSlug":"large"} -->', 42 ) );
		$this->assertTrue( Library::content_uses( '[fusion_imageframe image_id="42|full"]', 42 ) );
		$this->assertTrue( Library::content_uses( '[gallery ids="7, 42,9"]', 42 ) );
		$this->assertFalse( Library::content_uses( '[gallery ids="7,142"]', 42 ) );
		$this->assertTrue( Library::content_uses( 'bg: url(https://x.test/up/2026/12/hero-1920x600.jpg)', 42, 'https://x.test/up/2026/12/hero' ) );
		$this->assertFalse( Library::content_uses( 'nothing here', 42, '' ) );
	}

	public function test_stem() {
		$this->assertSame( 'https://x.test/up/hero', Library::stem( 'https://x.test/up/hero.jpg' ) );
		$this->assertSame( 'https://x.test/v1.2/file', Library::stem( 'https://x.test/v1.2/file' ) );
		$this->assertSame( '', Library::stem( '' ) );
	}

	public function test_tab() {
		$this->assertSame( 'gallery', MediaGallery::tab( '' ) );
		$this->assertSame( 'gallery', MediaGallery::tab( 'evil' ) );
		$this->assertSame( 'gallery', MediaGallery::tab( array( 'videos' ) ) );
		$this->assertSame( 'gallery', MediaGallery::tab( 'convert' ), 'Convert lives in the Medi sections now.' );
		$this->assertSame( 'favicon', MediaGallery::tab( 'favicon' ) );
		$this->assertSame( 'library', MediaGallery::tab( '', 'sona' ) );
		$this->assertSame( 'library', MediaGallery::tab( 'settings', 'sona' ) );
		$this->assertSame( 'metadata', MediaGallery::tab( 'metadata', 'sona' ) );
		$this->assertSame( 'library', MediaGallery::tab( '', 'medi' ) );
		$this->assertSame( 'settings', MediaGallery::tab( 'settings', 'medi' ) );
		$this->assertSame( 'gallery', MediaGallery::tab( '', 'bogus' ) );
	}

	public function test_products_share_one_browser() {
		$this->assertSame( 'sona', MediaGallery::product( MediaGallery::SONA_SLUG ) );
		$this->assertSame( 'medi', MediaGallery::product( MediaGallery::SLUG, 'library' ) );
		$this->assertSame( 'medi', MediaGallery::product( MediaGallery::SLUG, 'settings' ) );
		$this->assertSame( 'lumi', MediaGallery::product( MediaGallery::SLUG, 'videos' ) );
		$this->assertSame( 'sona', MediaGallery::product( MediaGallery::SONA_SLUG, 'settings' ) );
		$this->assertSame( 'lumi', MediaGallery::product( MediaGallery::LIB_SLUG ) );
		$this->assertSame( 'lumi', MediaGallery::product( MediaGallery::SLUG ) );
		$this->assertSame( 'lumi', MediaGallery::product( 'anything' ) );
		$products = MediaGallery::products();
		$this->assertSame( array( 'medi', 'lumi', 'sona' ), array_keys( $products ) );
		$this->assertSame( MediaGallery::HUB_TABS, array_keys( $products['medi']['tabs'] ) );
		$this->assertSame( MediaGallery::TABS, array_keys( $products['lumi']['tabs'] ) );
		$this->assertSame( MediaGallery::SONA_TABS, array_keys( $products['sona']['tabs'] ) );
		$this->assertSame( 'all', $products['medi']['tabs']['library'][2] );
		$this->assertSame( 'audio', $products['sona']['tabs']['library'][2] );
		$this->assertSame( 'visual', $products['lumi']['tabs']['gallery'][2] );
		foreach ( $products as $def ) {
			foreach ( $def['tabs'] as $tab ) {
				$this->assertTrue( '' === $tab[2] || in_array( $tab[2], Library::TYPES, true ) );
				$this->assertNotSame( '', \W87\Core\UI::icon( $tab[1] ), 'Every tab icon exists: ' . $tab[1] );
			}
		}
	}

	public function test_section_strip() {
		$this->assertSame( 'lumi', MediaGallery::section( 'lumi', 'videos' ) );
		$this->assertSame( 'sona', MediaGallery::section( 'sona', 'library' ) );
		$this->assertSame( 'library', MediaGallery::section( 'medi', 'library' ) );
		$this->assertSame( 'settings', MediaGallery::section( 'medi', 'settings' ) );
		foreach ( array( 'camera', 'wave', 'folder', 'convert', 'settings', 'search', 'expand', 'collapse', 'cards' ) as $icon ) {
			$this->assertNotSame( '', \W87\Core\UI::icon( $icon ), 'Icon exists: ' . $icon );
		}
	}

	public function test_legacy_addresses() {
		$this->assertSame( array( 'converter', '' ), MediaGallery::legacy_target( MediaGallery::SLUG, 'convert', true ) );
		$this->assertNull( MediaGallery::legacy_target( MediaGallery::SLUG, 'convert', true, true ), 'Medi draws the converter on its own Convert tab.' );
		$this->assertSame( array( 'medi', 'convert' ), MediaGallery::legacy_target( 'w87-converter', '', true, true ), 'The old converter page opens the Medi tab.' );
		$this->assertNull( MediaGallery::legacy_target( 'w87-converter', '', true, false ), 'An older converter keeps its own page.' );
		$this->assertNull( MediaGallery::legacy_target( MediaGallery::SLUG, 'convert', false ), 'Without the converter, Medi shows its own Convert panel.' );
		$this->assertNull( MediaGallery::legacy_target( MediaGallery::SLUG, 'settings', true ), 'Medi Settings lives on the W87 Medi page.' );
		$this->assertNull( MediaGallery::legacy_target( MediaGallery::SLUG, 'library', true ), 'No redirect loop on the Library.' );
		$this->assertSame( array( 'medi', 'settings' ), MediaGallery::legacy_target( MediaGallery::SONA_SLUG, 'settings', false ) );
		$this->assertSame( array( 'medi', 'library' ), MediaGallery::legacy_target( MediaGallery::LIB_SLUG, '', true ) );
		$this->assertSame( array( 'medi', 'settings' ), MediaGallery::legacy_target( MediaGallery::LIB_SLUG, 'settings', true ) );
		$this->assertNull( MediaGallery::legacy_target( MediaGallery::SLUG, 'videos', true ) );
		$this->assertNull( MediaGallery::legacy_target( 'w87-lumi', 'settings', true ), 'Plugin settings pages are left alone.' );
	}

	public function test_mime_prefixes() {
		$this->assertNull( Library::mime_prefixes( 'all' ) );
		$this->assertSame( array( 'image', 'video' ), Library::mime_prefixes( 'visual' ) );
		$this->assertSame( array( 'audio' ), Library::mime_prefixes( 'audio' ) );
		$this->assertSame( 'audio', Library::query_args( Library::args( array( 'type' => 'audio' ) ) )['post_mime_type'] );
		$this->assertSame( array( 'image', 'video' ), Library::query_args( Library::args( array( 'type' => 'visual' ) ) )['post_mime_type'] );
	}

	public function test_fit_detects_transparent_images() {
		$png = function ( $color_type ) {
			return "\x89PNG\r\n\x1a\n" . pack( 'N', 13 ) . 'IHDR' . pack( 'NN', 10, 10 ) . chr( 8 ) . chr( $color_type ) . "\0\0\0" . str_repeat( "\0", 4 );
		};
		$this->assertSame( 'contain', Library::fit( 'image/png', $png( 6 ) ) );
		$this->assertSame( 'contain', Library::fit( 'image/png', $png( 4 ) ) );
		$this->assertSame( 'cover', Library::fit( 'image/png', $png( 2 ) ) );

		$vp8x = function ( $flags ) {
			return 'RIFF' . pack( 'V', 100 ) . 'WEBPVP8X' . pack( 'V', 10 ) . chr( $flags ) . str_repeat( "\0", 11 );
		};
		$this->assertSame( 'contain', Library::fit( 'image/webp', $vp8x( 0x10 ) ) );
		$this->assertSame( 'cover', Library::fit( 'image/webp', $vp8x( 0 ) ) );

		$vp8l = function ( $alpha ) {
			return 'RIFF' . pack( 'V', 100 ) . 'WEBPVP8L' . pack( 'V', 10 ) . chr( 0x2f ) . "\0\0\0" . chr( $alpha ? 0x10 : 0 ) . str_repeat( "\0", 7 );
		};
		$this->assertSame( 'contain', Library::fit( 'image/webp', $vp8l( true ) ) );
		$this->assertSame( 'cover', Library::fit( 'image/webp', $vp8l( false ) ) );

		$this->assertSame( 'cover', Library::fit( 'image/webp', 'RIFF....WEBPVP8 ' . str_repeat( "\0", 16 ) ) );
		$this->assertSame( 'contain', Library::fit( 'image/svg+xml', '' ) );
		$this->assertSame( 'cover', Library::fit( 'image/jpeg', "\xff\xd8\xff" ) );
		$this->assertSame( 'cover', Library::fit( 'image/png', '' ) );
	}

	public function test_audio_metadata_checks() {
		$base = array(
			'filename'    => 'mountain-rise.mp3',
			'title'       => 'Mountain Rise',
			'alt'         => '',
			'mime'        => 'audio/mpeg',
			'filesize'    => 1000,
			'width'       => 0,
			'artist'      => 'Sample Artist',
			'album'       => 'Sample Album',
			'description' => 'A short description.',
			'poster'      => 12,
		);
		$all = $this->seo_map( $base );
		$this->assertSame( array( 'filename', 'title', 'artist', 'album', 'description', 'poster', 'format' ), array_keys( $all ) );
		$this->assertNotContains( false, $all );

		$bare = $this->seo_map(
			array(
				'title'       => 'mountain-rise',
				'artist'      => '',
				'album'       => '',
				'description' => '<p> </p>',
				'poster'      => 0,
				'mime'        => 'audio/wav',
			) + $base
		);
		$this->assertTrue( $bare['filename'] );
		$this->assertNotContains( true, array_diff_key( $bare, array( 'filename' => 1 ) ) );
	}
}
