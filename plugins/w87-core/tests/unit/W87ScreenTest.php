<?php
/**
 * Which screens follow the W87 appearance on the whole page.
 *
 * @package W87\Core
 */

use PHPUnit\Framework\TestCase;
use W87\Core\Admin\CommandCenter;

/**
 * W87 screen detection.
 */
class W87ScreenTest extends TestCase {

	/**
	 * Core screens and every screen under W87 Medi (Lumi and Sona settings) count.
	 */
	public function test_w87_screens() {
		$this->assertTrue( CommandCenter::is_w87_screen( 'toplevel_page_w87-core' ) );
		$this->assertTrue( CommandCenter::is_w87_screen( 'toplevel_page_w87-core-medi' ) );
		$this->assertTrue( CommandCenter::is_w87_screen( 'w87-medi_page_w87-lumi' ) );
		$this->assertTrue( CommandCenter::is_w87_screen( 'w87-medi_page_w87-sona' ) );
	}

	/**
	 * Other screens keep their own page.
	 */
	public function test_other_screens() {
		$this->assertFalse( CommandCenter::is_w87_screen( 'dashboard' ) );
		$this->assertFalse( CommandCenter::is_w87_screen( 'edit-post' ) );
		$this->assertFalse( CommandCenter::is_w87_screen( 'settings_page_w87-medi_page_x' ) );
	}
}
