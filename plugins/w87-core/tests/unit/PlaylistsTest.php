<?php
use W87\Core\Medi\Playlists;

class PlaylistsTest extends W87_Core_TestCase {

	private function rows() {
		return array(
			array( 'id' => 10, 'title' => 'Neon Skyline', 'date' => '2026-12-01 10:00:00' ),
			array( 'id' => 11, 'title' => 'afterglow', 'date' => '2026-12-02 09:00:00' ),
			array( 'id' => 12, 'title' => 'Midnight Drive', 'date' => '2026-11-30 08:00:00' ),
			array( 'id' => 13, 'title' => 'Harbour Lights', 'date' => '2026-12-02 09:00:00' ),
		);
	}

	public function test_settings_defaults_and_cleaning() {
		$this->assertSame(
			array( 'order' => array(), 'sort' => 'manual', 'autoplay' => true, 'subfolders' => false, 'updated' => 0 ),
			Playlists::settings( 'junk' )
		);
		$s = Playlists::settings(
			array( 'order' => array( '5', 3, 3, -1, 0, 'x' ), 'sort' => 'bogus', 'autoplay' => 0, 'subfolders' => '1', 'updated' => -4 )
		);
		$this->assertSame( array( 5, 3 ), $s['order'] );
		$this->assertSame( 'manual', $s['sort'] );
		$this->assertFalse( $s['autoplay'] );
		$this->assertTrue( $s['subfolders'] );
		$this->assertSame( 0, $s['updated'] );
		$this->assertCount( Playlists::MAX_TRACKS, Playlists::settings( array( 'order' => range( 1, 400 ) ) )['order'] );
	}

	public function test_manual_order_keeps_saved_then_appends_new_oldest_first() {
		// 99 was removed from the folder; 11 and 13 were added after the order was saved.
		$this->assertSame( array( 13, 10, 12, 11 ), Playlists::arrange( $this->rows(), array( 13, 99, 10 ), 'manual' ) );
		$this->assertSame( array( 12, 10, 11, 13 ), Playlists::arrange( $this->rows(), array(), 'manual' ) );
	}

	public function test_automatic_sorts() {
		$this->assertSame( array( 13, 11, 10, 12 ), Playlists::arrange( $this->rows(), array( 10 ), 'newest' ) );
		$this->assertSame( array( 12, 10, 11, 13 ), Playlists::arrange( $this->rows(), array( 10 ), 'oldest' ) );
		$this->assertSame( array( 11, 13, 12, 10 ), Playlists::arrange( $this->rows(), array(), 'title' ) );
	}

	public function test_length_label() {
		$this->assertSame( '0 min', Playlists::length_label( 0 ) );
		$this->assertSame( '1 min', Playlists::length_label( 20 ) );
		$this->assertSame( '48 min', Playlists::length_label( 48 * 60 + 10 ) );
		$this->assertSame( '3 h 12 min', Playlists::length_label( 3 * 3600 + 12 * 60 ) );
		$this->assertSame( '1 h 05 min', Playlists::length_label( 3900 ) );
	}

	public function test_path_walks_parents_and_survives_loops() {
		$terms = array(
			array( 'term_id' => 1, 'name' => 'Audio', 'parent' => 0 ),
			array( 'term_id' => 2, 'name' => 'Studio Sessions', 'parent' => 1 ),
			array( 'term_id' => 3, 'name' => 'A', 'parent' => 4 ),
			array( 'term_id' => 4, 'name' => 'B', 'parent' => 3 ),
		);
		$this->assertSame( 'Audio / Studio Sessions', Playlists::path( $terms, 2 ) );
		$this->assertSame( 'B / A', Playlists::path( $terms, 3 ) );
		$this->assertSame( '', Playlists::path( $terms, 77 ) );
	}
}
