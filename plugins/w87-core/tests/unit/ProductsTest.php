<?php
use W87\Core\Products;

class ProductsTest extends W87_Core_TestCase {

	private function defs() {
		return array(
			'lumi'    => array( 'name' => 'W87 Lumi', 'type' => 'plugin', 'files' => array( 'w87-lumi/w87-lumi.php' ) ),
			'sona'    => array( 'name' => 'W87 Sona', 'type' => 'plugin', 'files' => array( 'w87-sona/w87-sona.php' ), 'min_version' => '1.2.0' ),
			'theme'   => array( 'name' => 'W87 Theme', 'type' => 'theme', 'files' => array( 'w87-theme' ), 'planned' => true ),
			'builder' => array( 'name' => 'Builder', 'type' => 'plugin', 'files' => array( 'b/b.php' ), 'planned' => true ),
		);
	}

	public function test_nothing_installed() {
		$out = Products::match( $this->defs(), array(), array() );
		$this->assertSame( Products::MISSING, $out['lumi']['status'] );
		$this->assertSame( Products::PLANNED, $out['theme']['status'] );
		$this->assertSame( Products::PLANNED, $out['builder']['status'] );
	}

	public function test_inactive_is_not_reported_as_missing() {
		$plugins = array( 'w87-lumi/w87-lumi.php' => array( 'version' => '1.0.0', 'product' => '', 'active' => false ) );
		$out     = Products::match( $this->defs(), $plugins, array() );
		$this->assertSame( Products::INACTIVE, $out['lumi']['status'] );
		$this->assertSame( '1.0.0', $out['lumi']['version'] );
	}

	public function test_header_match_survives_folder_rename() {
		$plugins = array( 'lumi-renamed/main.php' => array( 'version' => '2.0.0', 'product' => 'lumi', 'active' => true ) );
		$out     = Products::match( $this->defs(), $plugins, array() );
		$this->assertSame( Products::ACTIVE, $out['lumi']['status'] );
		$this->assertSame( 'lumi-renamed/main.php', $out['lumi']['location'] );
	}

	public function test_min_version() {
		$plugins = array( 'w87-sona/w87-sona.php' => array( 'version' => '1.1.0', 'product' => '', 'active' => true ) );
		$out     = Products::match( $this->defs(), $plugins, array() );
		$this->assertSame( Products::NEEDS_UPDATE, $out['sona']['status'] );
	}

	public function test_theme_detection_never_activates() {
		$themes = array( 'w87-theme' => array( 'version' => '0.1.0', 'product' => '', 'active' => false ) );
		$out    = Products::match( $this->defs(), array(), $themes );
		$this->assertSame( Products::INACTIVE, $out['theme']['status'] );
	}

	public function test_retired_header_names_still_match() {
		$themes = array( 'my-kit' => array( 'version' => '0.1.0', 'product' => 'theme', 'active' => true ) );
		$out    = Products::match( array( 'tema' => array( 'name' => 'W87 Tema', 'type' => 'theme', 'files' => array() ) ), array(), $themes );
		$this->assertSame( Products::ACTIVE, $out['tema']['status'] );
	}

	public function test_modules_are_planned_not_missing() {
		$out = Products::match( array( 'medi' => array( 'name' => 'W87 Medi', 'type' => 'module', 'files' => array(), 'planned' => true ) ), array( 'x/x.php' => array( 'version' => '1', 'product' => 'medi', 'active' => true ) ), array() );
		$this->assertSame( Products::PLANNED, $out['medi']['status'] );
	}

	public function test_official_names() {
		\Brain\Monkey\Filters\expectApplied( 'w87_core_products' )->andReturnFirstArg();
		$keys = array_keys( Products::definitions() );
		$this->assertSame( array( 'lumi', 'sona', 'converter', 'tema', 'viza', 'medi', 'noto', 'taso', 'forj' ), $keys );
	}
}
