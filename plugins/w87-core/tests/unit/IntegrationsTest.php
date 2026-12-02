<?php
use W87\Core\Integrations\Adapter;
use W87\Core\Integrations\DetectedAdapter;
use W87\Core\Integrations\Registry;

class W87_Test_Adapter implements Adapter {
	public $booted = 0;
	public function __construct( $id, $available = true, $throws = false ) {
		$this->id        = $id;
		$this->available = $available;
		$this->throws    = $throws;
	}
	public function id() { return $this->id; }
	public function label() { return ucfirst( $this->id ); }
	public function type() { return 'other'; }
	public function is_available() { return $this->available; }
	public function boot() {
		if ( $this->throws ) {
			throw new \RuntimeException( 'broken' );
		}
		++$this->booted;
	}
	public function health() { return array( 'state' => 'good', 'message' => '', 'version' => '1.0' ); }
}

class IntegrationsTest extends W87_Core_TestCase {

	public function test_duplicate_and_bad_ids_are_refused() {
		$r = new Registry();
		$this->assertTrue( $r->register( new W87_Test_Adapter( 'shop' ) ) );
		$this->assertFalse( $r->register( new W87_Test_Adapter( 'shop' ) ) );
		$this->assertFalse( $r->register( new W87_Test_Adapter( 'Bad Id' ) ) );
	}

	public function test_boot_respects_profile_and_availability_and_survives_errors() {
		$r       = new Registry();
		$on      = new W87_Test_Adapter( 'on' );
		$off     = new W87_Test_Adapter( 'off' );
		$missing = new W87_Test_Adapter( 'missing', false );
		$broken  = new W87_Test_Adapter( 'broken', true, true );
		foreach ( array( $on, $off, $missing, $broken ) as $a ) {
			$r->register( $a );
		}
		$errors = $r->boot( array( 'off' => false ) );
		$r->boot( array( 'off' => false ) );
		$this->assertSame( 1, $on->booted );
		$this->assertSame( 0, $off->booted );
		$this->assertSame( 0, $missing->booted );
		$this->assertSame( array( 'broken' => 'broken' ), $errors );
		$this->assertTrue( $r->is_booted( 'on' ) );
	}

	public function test_report_marks_switched_off() {
		$r = new Registry();
		$r->register( new W87_Test_Adapter( 'shop' ) );
		$report = $r->report( array( 'shop' => false ) );
		$this->assertFalse( $report[0]['enabled'] );
		$this->assertSame( 'muted', $report[0]['state'] );
	}

	public function test_detected_adapter_uses_markers() {
		$a = new DetectedAdapter( array( 'id' => 'php', 'label' => 'PHP', 'class' => 'ArrayObject' ) );
		$b = new DetectedAdapter( array( 'id' => 'none', 'label' => 'None', 'class' => 'No_Such_Class_W87' ) );
		$this->assertTrue( $a->is_available() );
		$this->assertFalse( $b->is_available() );
		$this->assertSame( 'muted', $b->health()['state'] );
	}

	public function test_builtins_register_cleanly() {
		$r = new Registry();
		foreach ( Registry::builtins() as $a ) {
			$this->assertTrue( $r->register( $a ) );
		}
		$this->assertNotNull( $r->get( 'woocommerce' ) );
		$this->assertNotNull( $r->get( 'avada' ) );
	}
}
