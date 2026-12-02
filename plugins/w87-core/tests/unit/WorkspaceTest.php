<?php
use Brain\Monkey\Functions;
use W87\Core\Admin\CommandCenter;
use W87\Core\Admin\WorkspaceScreens;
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
	public function test_days_late_counts_whole_days() {
		$this->assertSame( 4, Workspace::days_late( '2026-11-28', '2026-12-02' ) );
		$this->assertSame( 0, Workspace::days_late( '2026-12-02', '2026-12-02' ) );
		$this->assertSame( -18, Workspace::days_late( '2026-12-20', '2026-12-02' ) );
		$this->assertNull( Workspace::days_late( '', '2026-12-02' ) );
		$this->assertNull( Workspace::days_late( '28/11/2026', '2026-12-02' ) );
	}

	public function test_is_mine_matches_login_display_or_first_name() {
		Functions\when( 'get_user_meta' )->justReturn( 'Vincent' );
		$user               = $this->getMockBuilder( 'stdClass' )->addMethods( array( 'exists' ) )->getMock();
		$user->method( 'exists' )->willReturn( true );
		$user->ID           = 1;
		$user->user_login   = 'wolf';
		$user->display_name = 'Wolf 1987';
		$this->assertTrue( Workspace::is_mine( 'vincent', $user ) );
		$this->assertTrue( Workspace::is_mine( ' WOLF ', $user ) );
		$this->assertTrue( Workspace::is_mine( 'wolf 1987', $user ) );
		$this->assertFalse( Workspace::is_mine( 'Francis', $user ) );
		$this->assertFalse( Workspace::is_mine( '', $user ) );
	}

	public function test_workspace_screens_are_recognised() {
		$this->assertTrue( WorkspaceScreens::is_screen( 'w87-core_page_w87-core-sites' ) );
		$this->assertTrue( WorkspaceScreens::is_screen( 'w87-core_page_w87-core-tasks' ) );
		$this->assertFalse( WorkspaceScreens::is_screen( 'w87-core_page_w87-core-profile' ) );
		$this->assertFalse( WorkspaceScreens::is_screen( 'edit-ws_task' ) );
	}

	public function test_list_url_points_at_the_command_center_screens() {
		Functions\when( 'admin_url' )->alias(
			static function ( $p = '' ) {
				return 'https://example.test/wp-admin/' . $p;
			}
		);
		$this->assertSame( 'https://example.test/wp-admin/admin.php?page=w87-core-projects', Workspace::list_url( Workspace::PROJECT ) );
		$this->assertSame( 'https://example.test/wp-admin/edit.php?post_type=ws_project', Workspace::editor_url( Workspace::PROJECT ) );
	}
}
