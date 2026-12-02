<?php
/**
 * Sites, Projects and Tasks screens, inside the Command Center frame.
 *
 * Built to the approved mockups (2 Dec 2026). They read and write the same
 * ws_site, ws_project and ws_task records as the Command Center, so there is
 * one data model. The plain WordPress lists stay reachable for bulk edits.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\Redirects;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the three workspace screens.
 */
final class WorkspaceScreens {

	/**
	 * Who may open the screens (same as creating the records).
	 */
	const CAP = 'manage_options';

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 10 );
	}

	/**
	 * Submenu pages under W87 Core.
	 *
	 * @return void
	 */
	public function menu() {
		$pages    = array(
			Workspace::SITE    => array( __( 'Sites', 'w87-core' ), 'render_sites' ),
			Workspace::PROJECT => array( __( 'Projects', 'w87-core' ), 'render_projects' ),
			Workspace::TASK    => array( __( 'Tasks', 'w87-core' ), 'render_tasks' ),
		);
		$position = 1;
		foreach ( $pages as $type => $page ) {
			add_submenu_page( Redirects::PAGE_SLUG, $page[0], $page[0], self::CAP, Workspace::SCREENS[ $type ], array( $this, $page[1] ), $position++ );
		}
	}

	/**
	 * Whether a screen ID is one of these screens.
	 *
	 * @param string $id Screen ID.
	 * @return bool
	 */
	public static function is_screen( $id ) {
		foreach ( Workspace::SCREENS as $slug ) {
			$end = '_page_' . $slug;
			if ( substr( (string) $id, -strlen( $end ) ) === $end ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Shared data for the frame.
	 *
	 * @param string $current  Sidebar item.
	 * @param string $title    Heading.
	 * @param string $subtitle Line under the heading.
	 * @param array  $action   Header button: [url, label] or empty.
	 * @return array<string,mixed>
	 */
	private function data( $current, $title, $subtitle, array $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to open this screen.', 'w87-core' ), 403 );
		}
		$user = wp_get_current_user();
		return array(
			'user'     => $user,
			'frame'    => CommandCenter::frame( $this->plugin, $user ),
			'base_url' => Redirects::command_center_url(),
			'current'  => $current,
			'title'    => $title,
			'subtitle' => $subtitle,
			'action'   => $action,
			'today'    => Workspace::today(),
		);
	}

	/**
	 * A filter value from the query string.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function arg( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view filters.
		return isset( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * Sites screen.
	 *
	 * @return void
	 */
	public function render_sites() {
		$data           = $this->data( 'sites', __( 'Sites', 'w87-core' ), __( 'Every website you look after, in one place.', 'w87-core' ), array( Workspace::new_url( Workspace::SITE ), __( 'Add Site', 'w87-core' ) ) );
		$data['sites']  = $this->plugin->workspace()->sites_view();
		$data['filter'] = self::arg( 'status' );
		CommandCenter::template( 'workspace-sites', $data );
	}

	/**
	 * Projects screen.
	 *
	 * @return void
	 */
	public function render_projects() {
		$data              = $this->data( 'projects', __( 'Projects', 'w87-core' ), __( 'Plan, build and track every project.', 'w87-core' ), array( Workspace::new_url( Workspace::PROJECT ), __( 'New Project', 'w87-core' ) ) );
		$workspace         = $this->plugin->workspace();
		$data['projects']  = $workspace->projects_view( $data['today'] );
		$data['deadlines'] = $workspace->deadlines( $data['today'] );
		$data['filter']    = self::arg( 'status' );
		CommandCenter::template( 'workspace-projects', $data );
	}

	/**
	 * Tasks screen.
	 *
	 * @return void
	 */
	public function render_tasks() {
		$data             = $this->data( 'tasks', __( 'Tasks', 'w87-core' ), __( 'Plan, prioritize and keep our work moving.', 'w87-core' ), array( Workspace::new_url( Workspace::TASK ), __( 'Add Task', 'w87-core' ) ) );
		$workspace        = $this->plugin->workspace();
		$data['board']    = $workspace->board();
		$data['sites']    = $workspace->titles( Workspace::SITE );
		$data['projects'] = $workspace->titles( Workspace::PROJECT );
		$data['filter']   = self::arg( 'filter' );
		$data['site']     = absint( self::arg( 'site' ) );
		$data['project']  = absint( self::arg( 'project' ) );
		$data['view']     = 'list' === self::arg( 'view' ) ? 'list' : 'board';
		$data['task']     = absint( self::arg( 'task' ) );
		CommandCenter::template( 'workspace-tasks', $data );
	}
}
