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
	 * Reporting screen slug (on every site, hub or not).
	 */
	const REPORTING = 'w87-core-reporting';

	/**
	 * Fleet updates screen slug (hub side).
	 */
	const UPDATES = 'w87-core-fleet';

	/**
	 * Actions posted to admin-post.php.
	 */
	const ACTION_SITE   = 'w87_core_site_reporting';
	const ACTION_REPORT = 'w87_core_reporting';
	const ACTION_FLEET  = 'w87_core_fleet';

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
		add_action( 'admin_post_' . self::ACTION_SITE, array( $this, 'handle_site' ) );
		add_action( 'admin_post_' . self::ACTION_REPORT, array( $this, 'handle_reporting' ) );
		add_action( 'admin_post_' . self::ACTION_FLEET, array( $this, 'handle_fleet' ) );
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
		add_submenu_page( Redirects::PAGE_SLUG, __( 'Reporting', 'w87-core' ), __( 'Reporting', 'w87-core' ), self::CAP, self::REPORTING, array( $this, 'render_reporting' ) );
		add_submenu_page( Redirects::PAGE_SLUG, __( 'Site Updates', 'w87-core' ), __( 'Site Updates', 'w87-core' ), self::CAP, self::UPDATES, array( $this, 'render_updates' ) );
	}

	/**
	 * Whether a screen ID is one of these screens.
	 *
	 * @param string $id Screen ID.
	 * @return bool
	 */
	public static function is_screen( $id ) {
		foreach ( array_merge( array_values( Workspace::SCREENS ), array( self::REPORTING, self::UPDATES ) ) as $slug ) {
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
		$data['now']    = time();
		foreach ( $data['sites'] as $n => $site ) {
			$data['sites'][ $n ]['reporting'] = \W87\Core\Reporting\Hub::state( $site['id'], $data['now'] );
		}
		// A key made a moment ago is shown once, then forgotten.
		$data['new_key'] = get_transient( self::key_transient() );
		if ( $data['new_key'] ) {
			delete_transient( self::key_transient() );
		}
		$data['notice'] = self::arg( 'w87_msg' );
		$data['hub']    = home_url();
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

	/**
	 * Transient that carries a new key from the Connect action to the next
	 * screen for this user only, so it never travels in a URL.
	 *
	 * @return string
	 */
	private static function key_transient() {
		return 'w87_core_new_key_' . get_current_user_id();
	}

	/**
	 * Back to a screen with a short message code.
	 *
	 * @param string $slug Screen slug.
	 * @param string $msg  Message code.
	 * @return void
	 */
	private static function back( $slug, $msg ) {
		wp_safe_redirect( add_query_arg( 'w87_msg', $msg, admin_url( 'admin.php?page=' . $slug ) ) );
		exit;
	}

	/**
	 * Connect or disconnect a site card (hub side).
	 *
	 * @return void
	 */
	public function handle_site() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION_SITE );
		$site = isset( $_POST['site'] ) ? absint( $_POST['site'] ) : 0;
		$what = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$page = Workspace::SCREENS[ Workspace::SITE ];
		if ( ! $site || ! current_user_can( 'edit_post', $site ) ) {
			self::back( $page, 'site-missing' );
		}
		$hub = $this->plugin->report_hub();
		if ( 'disconnect' === $what ) {
			$hub->disconnect( $site );
			self::back( $page, 'disconnected' );
		}
		$key = $hub->connect( $site );
		if ( is_wp_error( $key ) ) {
			self::back( $page, 'site-missing' );
		}
		set_transient(
			self::key_transient(),
			array(
				'site'  => $site,
				'key'   => $key,
				'title' => get_the_title( $site ),
				'url'   => (string) get_post_meta( $site, 'ws_url', true ),
			),
			10 * MINUTE_IN_SECONDS
		);
		self::back( $page, 'connected' );
	}

	/**
	 * Save, send now or disconnect on the Reporting screen (site side).
	 *
	 * @return void
	 */
	public function handle_reporting() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION_REPORT );
		$reporter = $this->plugin->reporter();
		$what     = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : 'save';
		if ( 'fleet' === $what ) {
			$this->plugin->fleet_site()->set_mode( isset( $_POST['fleet_mode'] ) ? sanitize_key( wp_unslash( $_POST['fleet_mode'] ) ) : 'off' );
			self::back( self::REPORTING, 'fleet-saved' );
		}
		if ( 'fleet-check' === $what ) {
			$checked = $this->plugin->fleet_site()->refresh();
			self::back( self::REPORTING, is_wp_error( $checked ) ? 'fleet-failed' : 'fleet-checked' );
		}
		if ( 'disconnect' === $what ) {
			$reporter->disconnect();
			self::back( self::REPORTING, 'disconnected' );
		}
		if ( 'save' === $what ) {
			$saved = $reporter->save(
				! empty( $_POST['enabled'] ),
				isset( $_POST['hub'] ) ? sanitize_text_field( wp_unslash( $_POST['hub'] ) ) : '',
				isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''
			);
			if ( is_wp_error( $saved ) ) {
				set_transient( 'w87_core_report_err_' . get_current_user_id(), $saved->get_error_message(), MINUTE_IN_SECONDS );
				self::back( self::REPORTING, 'error' );
			}
			if ( ! $reporter->settings()['enabled'] ) {
				self::back( self::REPORTING, 'saved' );
			}
		}
		$sent = $reporter->send();
		self::back( self::REPORTING, is_wp_error( $sent ) ? 'send-failed' : 'sent' );
	}

	/**
	 * Reporting screen.
	 *
	 * @return void
	 */
	public function render_reporting() {
		$data             = $this->data( 'reporting', __( 'Reporting', 'w87-core' ), __( 'Send this site\'s updates and health to your W87 hub.', 'w87-core' ), array() );
		$reporter         = $this->plugin->reporter();
		$data['settings'] = $reporter->settings();
		$data['fleet']    = \W87\Core\Fleet\Client::state();
		$data['offers']   = array_merge( \W87\Core\Fleet\Client::current( 'plugin' ), \W87\Core\Fleet\Client::current( 'theme' ) );
		$data['next']     = (int) wp_next_scheduled( \W87\Core\Reporting\Reporter::EVENT );
		$data['notice']   = self::arg( 'w87_msg' );
		$data['error']    = (string) get_transient( 'w87_core_report_err_' . get_current_user_id() );
		delete_transient( 'w87_core_report_err_' . get_current_user_id() );
		CommandCenter::template( 'workspace-reporting', $data );
	}

	/**
	 * Upload, choose sites, update now, or remove on the Site Updates screen (hub side).
	 *
	 * @return void
	 */
	public function handle_fleet() {
		if ( ! current_user_can( self::CAP ) || ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION_FLEET );
		$fleet = $this->plugin->fleet_hub();
		$what  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$key   = isset( $_POST['release'] ) ? sanitize_text_field( wp_unslash( $_POST['release'] ) ) : '';
		$notes = array();
		if ( 'upload' === $what ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File array, checked by is_uploaded_file() and the zip reader.
			$files = isset( $_FILES['packages']['tmp_name'] ) && is_array( $_FILES['packages']['tmp_name'] ) ? $_FILES['packages'] : array(
				'tmp_name' => array(),
				'name'     => array(),
			);
			foreach ( $files['tmp_name'] as $n => $tmp ) {
				$name = sanitize_file_name( (string) $files['name'][ $n ] );
				if ( '' === $tmp || ! is_uploaded_file( $tmp ) ) {
					continue;
				}
				$added   = $fleet->add( $tmp, get_current_user_id() );
				$notes[] = is_wp_error( $added )
					? array( 'bad', $name . ': ' . $added->get_error_message() )
					/* translators: 1: product name, 2: version. */
					: array( 'good', sprintf( __( '%1$s %2$s is ready. Choose its sites below.', 'w87-core' ), $added['name'], $added['version'] ) );
			}
			if ( ! $notes ) {
				$notes[] = array( 'bad', __( 'Choose one or more zip files first.', 'w87-core' ) );
			}
		} elseif ( 'remove' === $what ) {
			$fleet->remove( $key );
			$notes[] = array( 'good', __( 'Release removed. Sites are no longer offered it.', 'w87-core' ) );
		} elseif ( in_array( $what, array( 'target', 'now' ), true ) ) {
			$sites = isset( $_POST['sites'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sites'] ) ) : array();
			$fleet->target( $key, $sites );
			$all     = \W87\Core\Fleet\Releases::all();
			$notes[] = array( 'good', isset( $all[ $key ] ) ? sprintf( /* translators: %d: number of sites. */ _n( 'Offered to %d site.', 'Offered to %d sites.', count( $all[ $key ]['sites'] ), 'w87-core' ), count( $all[ $key ]['sites'] ) ) : __( 'That release is gone.', 'w87-core' ) );
			if ( 'now' === $what && isset( $all[ $key ] ) ) {
				foreach ( $all[ $key ]['sites'] as $site ) {
					$sent    = $fleet->nudge( $site );
					$notes[] = is_wp_error( $sent )
						? array( 'bad', get_the_title( $site ) . ': ' . $sent->get_error_message() )
						: array( 'good', get_the_title( $site ) . ': ' . __( 'asked to check now.', 'w87-core' ) );
				}
			}
		}
		set_transient( 'w87_core_fleet_notes_' . get_current_user_id(), $notes, 5 * MINUTE_IN_SECONDS );
		self::back( self::UPDATES, 'done' );
	}

	/**
	 * Site Updates screen (hub side).
	 *
	 * @return void
	 */
	public function render_updates() {
		$data             = $this->data( 'updates', __( 'Site Updates', 'w87-core' ), __( 'Send new W87 plugin and theme versions to the sites you choose.', 'w87-core' ), array() );
		$fleet            = $this->plugin->fleet_hub();
		$data['releases'] = \W87\Core\Fleet\Releases::all();
		$data['sites']    = $fleet->sites();
		$data['notes']    = (array) get_transient( 'w87_core_fleet_notes_' . get_current_user_id() );
		delete_transient( 'w87_core_fleet_notes_' . get_current_user_id() );
		CommandCenter::template( 'workspace-updates', $data );
	}
}
