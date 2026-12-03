<?php
use Brain\Monkey\Functions;
use W87\Core\PublicStatus;

class PublicStatusTest extends W87_Core_TestCase {

	private function labels() {
		return array(
			'planned'     => 'Planned',
			'development' => 'In development',
			'live'        => 'Live on this site',
		);
	}

	public function test_newest_project_wins_and_bad_rows_are_skipped() {
		Functions\when( 'sanitize_key' )->returnArg();
		$map = PublicStatus::build_map(
			array(
				array( 'product' => 'tema', 'stage' => 'live', 'modified' => '2026-12-03 07:00:00' ),
				array( 'product' => 'tema', 'stage' => 'development', 'modified' => '2026-12-01 07:00:00' ),
				array( 'product' => 'medi', 'stage' => 'nonsense', 'modified' => '2026-12-03 07:00:00' ),
				array( 'product' => '', 'stage' => 'planned', 'modified' => '2026-12-03 07:00:00' ),
			)
		);
		$this->assertSame( array( 'tema' => 'live' ), $map );
	}

	public function test_marked_pills_follow_the_project() {
		Functions\when( 'esc_html' )->returnArg();
		$html = '<p>Tema</p><span class="x-pill plan" data-w87-product="tema">Planned</span>';
		$this->assertSame(
			'<p>Tema</p><span class="x-pill use" data-w87-product="tema">Live on this site</span>',
			PublicStatus::apply( $html, array( 'tema' => 'live' ), $this->labels() )
		);
	}

	public function test_unknown_and_unmarked_pills_stay_as_written() {
		Functions\when( 'esc_html' )->returnArg();
		$html = '<span class="x-pill exp" data-w87-product="sona">Experimental</span><span class="x-pill plan">Planned</span>';
		$this->assertSame( $html, PublicStatus::apply( $html, array( 'tema' => 'live' ), $this->labels() ) );
		$this->assertSame( $html, PublicStatus::apply( $html, array(), $this->labels() ) );
	}
}
