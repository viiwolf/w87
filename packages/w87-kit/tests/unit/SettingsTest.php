<?php
use W87\Kit\Settings;

final class SettingsTest extends W87_Kit_TestCase {

	private function store( array $args = array() ) {
		return new Settings(
			'kit_test',
			array(
				'on'     => array( 'a', 'bool', 1 ),
				'size'   => array( 'a', 'int', 5, array( 2, 30 ) ),
				'theme'  => array( 'b', 'enum', 'dark', array( 'dark', 'light' ) ),
				'accent' => array( 'b', 'color', '#ff2e9a' ),
				'pages'  => array( 'c', 'ids', array() ),
				'note'   => array( 'c', 'text', '' ),
			),
			static function () {
				return array( 'a' => 'A', 'b' => 'B', 'c' => 'C' );
			},
			$args
		);
	}

	public function test_defaults_and_get() {
		$s = $this->store();
		$this->assertSame( array( 'on' => 1, 'size' => 5, 'theme' => 'dark', 'accent' => '#ff2e9a', 'pages' => array(), 'note' => '' ), $s->defaults() );
		$this->assertSame( 5, $s->get( 'size' ) );
		$this->assertNull( $s->get( 'missing' ) );
		$this->assertSame( array( 'theme', 'accent' ), $s->keys( 'b' ) );
	}

	public function test_saving_a_tab_never_touches_other_tabs() {
		$this->options['kit_test'] = array( 'on' => 1, 'theme' => 'light', 'pages' => array( 7 ) );
		$out                       = $this->store()->sanitize( array( '_tab' => 'a', 'size' => '12' ) );
		$this->assertSame( 0, $out['on'], 'an unticked checkbox on the saved tab turns off' );
		$this->assertSame( 12, $out['size'] );
		$this->assertSame( 'light', $out['theme'] );
		$this->assertSame( array( 7 ), $out['pages'] );
	}

	public function test_full_update_keeps_unsupplied_keys() {
		$this->options['kit_test'] = array( 'on' => 1, 'size' => 9 );
		$out                       = $this->store()->sanitize( array( 'theme' => 'light' ) );
		$this->assertSame( 1, $out['on'] );
		$this->assertSame( 9, $out['size'] );
		$this->assertSame( 'light', $out['theme'] );
	}

	public function test_types_are_cleaned() {
		$out = $this->store()->sanitize(
			array(
				'_all'   => 1,
				'size'   => '99',
				'theme'  => 'neon',
				'accent' => 'red',
				'pages'  => array( '3', '3', 'x', '-4', '0' ),
				'note'   => '<b>hi</b>',
			)
		);
		$this->assertSame( 30, $out['size'], 'ints are clamped' );
		$this->assertSame( 'dark', $out['theme'], 'unknown enum falls back to the default' );
		$this->assertSame( '#ff2e9a', $out['accent'], 'invalid colours fall back' );
		$this->assertSame( array( 3, 4 ), $out['pages'], 'ids are unique positive integers' );
		$this->assertSame( 'hi', $out['note'] );
	}

	public function test_ids_accept_comma_lists() {
		$out = $this->store()->sanitize( array( '_tab' => 'c', 'pages' => '5,6,5' ) );
		$this->assertSame( array( 5, 6 ), $out['pages'] );
	}

	public function test_reset_restores_one_tab() {
		$this->options['kit_test'] = array( 'on' => 0, 'size' => 20, 'theme' => 'light' );
		$out                       = $this->store()->sanitize( array( '_tab' => 'a', '_reset' => '1' ) );
		$this->assertSame( 1, $out['on'] );
		$this->assertSame( 5, $out['size'] );
		$this->assertSame( 'light', $out['theme'] );
	}

	public function test_reset_of_unknown_tab_is_ignored() {
		$this->options['kit_test'] = array( 'size' => 20 );
		$out                       = $this->store()->sanitize( array( '_tab' => 'zzz', '_reset' => '1' ) );
		$this->assertSame( 20, $out['size'] );
	}

	public function test_custom_cleaner_and_after_hook() {
		$s   = $this->store(
			array(
				'cleaners'       => array(
					'text' => static function ( $v ) {
						return strtoupper( (string) $v );
					},
				),
				'after_sanitize' => static function ( array $v ) {
					$v['size'] = 2;
					return $v;
				},
			)
		);
		$out = $s->sanitize( array( '_tab' => 'c', 'note' => 'abc' ) );
		$this->assertSame( 'ABC', $out['note'] );
		$this->assertSame( 2, $out['size'] );
	}

	public function test_replace_all_stores_clean_values() {
		$this->options['kit_test'] = array( 'size' => 20, 'theme' => 'light' );
		$s                         = $this->store();
		$out                       = $s->replace_all( array( 'size' => '1' ) );
		$this->assertSame( 2, $out['size'] );
		$this->assertSame( 'dark', $out['theme'], 'replace_all starts from defaults, not stored values' );
		$this->assertSame( $out, $this->options['kit_test'] );
	}

	public function test_cache_is_flushed_after_save() {
		$s = $this->store();
		$this->assertSame( 5, $s->get( 'size' ) );
		$this->options['kit_test'] = $s->sanitize( array( '_tab' => 'a', 'size' => '7', 'on' => '1' ) );
		$this->assertSame( 7, $s->get( 'size' ) );
	}
}
