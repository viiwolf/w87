<?php
use W87\Core\Modules\CallbackModule;
use W87\Core\Modules\Context;
use W87\Core\Modules\Registry;

class RegistryTest extends W87_Core_TestCase {

	private function module( $id, $priority = 50, $experiences = array( 'studio', 'client' ), $cap = 'read', $area = 'main', $render = null ) {
		return new CallbackModule(
			array(
				'id'          => $id,
				'label'       => ucfirst( $id ),
				'priority'    => $priority,
				'experiences' => $experiences,
				'capability'  => $cap,
				'area'        => $area,
				'render'      => $render ? $render : static function () {
					echo 'ok';
				},
			)
		);
	}

	private function all_caps() {
		return static function () {
			return true;
		};
	}

	public function test_register_and_order() {
		$r = new Registry();
		$this->assertTrue( $r->register( $this->module( 'b', 20 ) ) );
		$this->assertTrue( $r->register( $this->module( 'a', 20 ) ) );
		$this->assertTrue( $r->register( $this->module( 'c', 10 ) ) );
		$ids = array_map(
			static function ( $m ) {
				return $m->id();
			},
			$r->all()
		);
		$this->assertSame( array( 'c', 'a', 'b' ), $ids );
	}

	public function test_duplicate_and_bad_ids_are_rejected() {
		$r = new Registry();
		$this->assertTrue( $r->register( $this->module( 'overview' ) ) );
		$this->assertFalse( $r->register( $this->module( 'overview' ) ) );
		$this->assertFalse( $r->register( $this->module( 'Bad Id' ) ) );
		$this->assertCount( 1, $r->all() );
	}

	public function test_for_view_filters_by_experience_area_and_capability() {
		$r = new Registry();
		$r->register( $this->module( 'studio-only', 10, array( 'studio' ) ) );
		$r->register( $this->module( 'both', 20 ) );
		$r->register( $this->module( 'side', 30, array( 'studio', 'client' ), 'read', 'side' ) );
		$r->register( $this->module( 'secret', 40, array( 'client' ), 'manage_options' ) );

		$can = static function ( $cap ) {
			return 'read' === $cap;
		};
		$ids = static function ( $mods ) {
			return array_map(
				static function ( $m ) {
					return $m->id();
				},
				$mods
			);
		};
		$this->assertSame( array( 'both' ), $ids( $r->for_view( 'client', 'main', $can ) ) );
		$this->assertSame( array( 'studio-only', 'both' ), $ids( $r->for_view( 'studio', 'main', $can ) ) );
		$this->assertSame( array( 'side' ), $ids( $r->for_view( 'client', 'side', $can ) ) );
	}

	public function test_broken_module_is_contained() {
		$r      = new Registry();
		$broken = $this->module(
			'broken',
			10,
			array( 'studio' ),
			'read',
			'main',
			static function () {
				echo 'partial output';
				throw new RuntimeException( 'boom' );
			}
		);
		$r->register( $broken );
		$level = ob_get_level();
		$html  = $r->render( $broken, new Context( 'studio', false, null ) );
		$this->assertSame( $level, ob_get_level() );
		$this->assertStringContainsString( 'could not load', $html );
		$this->assertStringNotContainsString( 'partial output', $html );

		$ok = $this->module( 'fine' );
		$this->assertSame( 'ok', $r->render( $ok, new Context( 'studio', false, null ) ) );
	}
}
