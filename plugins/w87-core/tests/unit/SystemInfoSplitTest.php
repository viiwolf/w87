<?php
use W87\Core\SystemInfo;

class SystemInfoSplitTest extends W87_Core_TestCase {

	public function test_essentials_first_and_warnings_promoted() {
		$items = array(
			array( 'key' => 'wordpress', 'state' => 'info' ),
			array( 'key' => 'database', 'state' => 'info' ),
			array( 'key' => 'memory', 'state' => 'warn' ),
			array( 'key' => 'php', 'state' => 'good' ),
			array( 'key' => 'timezone', 'state' => 'info' ),
		);
		list( $first, $rest ) = SystemInfo::split( $items );
		$this->assertSame( array( 'wordpress', 'memory', 'php' ), array_column( $first, 'key' ) );
		$this->assertSame( array( 'database', 'timezone' ), array_column( $rest, 'key' ) );
		$this->assertSame( array( array(), array() ), SystemInfo::split( array() ) );
	}
}
