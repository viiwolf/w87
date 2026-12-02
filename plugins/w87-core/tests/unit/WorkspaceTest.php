<?php
use W87\Core\Admin\CommandCenter;
use W87\Core\Workspace;

class WorkspaceTest extends W87_Core_TestCase {

	public function test_progress_is_share_of_done_tasks() {
		$this->assertSame( 56, Workspace::progress( array( 'todo' => 2, 'progress' => 1, 'review' => 1, 'done' => 5 ) ) );
		$this->assertSame( 100, Workspace::progress( array( 'todo' => 0, 'progress' => 0, 'review' => 0, 'done' => 3 ) ) );
	}

	public function test_progress_is_null_without_tasks() {
		$this->assertNull( Workspace::progress( array( 'todo' => 0, 'progress' => 0, 'review' => 0, 'done' => 0 ) ) );
	}

	public function test_unknown_task_status_falls_back_to_todo() {
		$this->assertSame( 'review', Workspace::task_status( array( 'meta' => array( 'ws_task_status' => 'review' ) ) ) );
		$this->assertSame( 'todo', Workspace::task_status( array( 'meta' => array( 'ws_task_status' => 'archived' ) ) ) );
		$this->assertSame( 'todo', Workspace::task_status( array( 'meta' => array() ) ) );
	}

	public function test_health_score_matches_site_health_screen() {
		// Same formula as wp-admin/js/site-health.js.
		$this->assertSame( 100, CommandCenter::health_score( array( 'good' => 20, 'recommended' => 0, 'critical' => 0 ) ) );
		$this->assertSame( 87, CommandCenter::health_score( array( 'good' => 15, 'recommended' => 5, 'critical' => 0 ) ) );
		$this->assertSame( 82, CommandCenter::health_score( array( 'good' => 15, 'recommended' => 4, 'critical' => 1 ) ) );
	}

	public function test_health_score_is_null_before_first_check() {
		$this->assertNull( CommandCenter::health_score( null ) );
		$this->assertNull( CommandCenter::health_score( array( 'good' => 0, 'recommended' => 0, 'critical' => 0 ) ) );
	}
}
