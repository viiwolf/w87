<?php
use W87\Core\Admin\MediaGallery;
use W87\Core\Medi\Galleries;

class GalleriesTest extends W87_Core_TestCase {

	public function test_settings_defaults_and_cleaning() {
		$this->assertSame(
			array( 'order' => array(), 'sort' => 'manual', 'layout' => 'grid', 'columns' => 3, 'mode' => '', 'captions' => true, 'subfolders' => false, 'updated' => 0 ),
			Galleries::settings( null )
		);
		$s = Galleries::settings(
			array( 'order' => array( 4, '4', 2 ), 'sort' => 'title', 'layout' => 'tiles', 'columns' => 12, 'mode' => 'dark', 'captions' => 0, 'subfolders' => 1 )
		);
		$this->assertSame( array( 4, 2 ), $s['order'] );
		$this->assertSame( 'title', $s['sort'] );
		$this->assertSame( 'grid', $s['layout'] );
		$this->assertSame( 6, $s['columns'] );
		$this->assertSame( '', $s['mode'] );
		$this->assertFalse( $s['captions'] );
		$this->assertTrue( $s['subfolders'] );
		$this->assertSame( 2, Galleries::settings( array( 'columns' => 1 ) )['columns'] );
		$this->assertSame( 'masonry', Galleries::settings( array( 'layout' => 'masonry' ) )['layout'] );
		$this->assertSame( 'minimal', Galleries::settings( array( 'mode' => 'minimal' ) )['mode'] );
	}

	public function test_count_label() {
		$this->assertSame( '14 photos · 4 videos', Galleries::count_label( 14, 4 ) );
		$this->assertSame( '1 photo', Galleries::count_label( 1, 0 ) );
		$this->assertSame( '6 videos', Galleries::count_label( 0, 6 ) );
		$this->assertSame( '', Galleries::count_label( 0, 0 ) );
	}

	public function test_lumi_has_a_galleries_tab() {
		$this->assertSame( 'galleries', MediaGallery::tab( 'galleries', 'lumi' ) );
		$this->assertArrayHasKey( 'galleries', MediaGallery::products()['lumi']['tabs'] );
		$this->assertSame( '', MediaGallery::products()['lumi']['tabs']['galleries'][2] );
	}
}
