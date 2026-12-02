<?php
use W87\Core\Jobs;
use W87\Core\Migrations;
use W87\Core\Tokens;

class TokensJobsMigrationsTest extends W87_Core_TestCase {

	public function test_tokens_default_and_override() {
		$this->assertSame( Tokens::defaults(), Tokens::resolve( array() ) );
		$this->assertSame( '', Tokens::css( Tokens::defaults() ) );
		$t = Tokens::resolve( array( 'colors' => array( 'navy' => '#000', 'cyan' => 'nope' ), 'font' => 'Inter' ) );
		$this->assertSame( '#000000', $t['colors']['navy'] );
		$this->assertSame( '#008fe0', $t['colors']['cyan'] );
		$css = Tokens::css( $t );
		$this->assertStringContainsString( '--w87-navy:#000000;', $css );
		$this->assertStringContainsString( '--w87-font:"Inter"', $css );
	}

	private function jobs( array $types ) {
		$jobs = array();
		foreach ( $types as $i => $type ) {
			$jobs[ 'j' . $i ] = Jobs::make( 'j' . $i, $type, array( 'steps' => 2 ), 100 );
		}
		return $jobs;
	}

	public function test_jobs_continue_finish_and_fail() {
		$always   = static function () {
			return true;
		};
		$handlers = array(
			'selftest' => array( Jobs::class, 'selftest' ),
			'bad'      => static function () {
				throw new \RuntimeException( 'nope' );
			},
		);
		$jobs = $this->jobs( array( 'selftest', 'bad', 'unknown' ) );
		$jobs = Jobs::process( $jobs, $handlers, $always, 200 );
		$this->assertSame( Jobs::RUNNING, $jobs['j0']['status'] );
		$this->assertSame( array( 'steps' => 1 ), $jobs['j0']['args'] );
		$this->assertSame( Jobs::QUEUED, $jobs['j1']['status'] );
		$this->assertSame( Jobs::FAILED, $jobs['j2']['status'] );
		$jobs = Jobs::process( $jobs, $handlers, $always, 300 );
		$jobs = Jobs::process( $jobs, $handlers, $always, 400 );
		$this->assertSame( Jobs::DONE, $jobs['j0']['status'] );
		$this->assertSame( Jobs::FAILED, $jobs['j1']['status'] );
		$this->assertSame( 'nope', $jobs['j1']['error'] );
		$this->assertSame( 0, Jobs::pending( $jobs ) );
	}

	public function test_jobs_stop_when_budget_is_spent() {
		$jobs = Jobs::process(
			$this->jobs( array( 'selftest', 'selftest' ) ),
			array( 'selftest' => array( Jobs::class, 'selftest' ) ),
			static function () {
				return false;
			},
			200
		);
		$this->assertSame( 0, $jobs['j0']['attempts'] );
		$this->assertSame( 2, Jobs::pending( $jobs ) );
	}

	public function test_prune_keeps_open_and_newest_finished() {
		$jobs = array();
		for ( $i = 0; $i < Jobs::MAX_KEEP + 5; $i++ ) {
			$job            = Jobs::make( 'd' . $i, 'selftest', array(), $i );
			$job['status']  = Jobs::DONE;
			$job['updated'] = $i;
			$jobs[ 'd' . $i ] = $job;
		}
		$jobs['open'] = Jobs::make( 'open', 'selftest', array(), 0 );
		$out          = Jobs::prune( $jobs );
		$this->assertCount( Jobs::MAX_KEEP + 1, $out );
		$this->assertArrayHasKey( 'open', $out );
		$this->assertArrayNotHasKey( 'd0', $out );
	}

	public function test_migrations_run_once_and_stop_on_failure() {
		$calls = array();
		$steps = array(
			'a' => static function () use ( &$calls ) {
				$calls[] = 'a';
				return true;
			},
			'b' => static function () use ( &$calls ) {
				$calls[] = 'b';
				return false;
			},
			'c' => static function () use ( &$calls ) {
				$calls[] = 'c';
				return true;
			},
		);
		list( $ran, $done ) = Migrations::apply( $steps, array(), 5 );
		$this->assertSame( array( 'a' ), $ran );
		$this->assertSame( array( 'a' => 5 ), $done );
		$this->assertSame( array( 'a', 'b' ), $calls );
		list( $ran ) = Migrations::apply( $steps, $done, 6 );
		$this->assertSame( array(), $ran );
		$this->assertSame( array( 'a', 'b', 'b' ), $calls );
	}
}
