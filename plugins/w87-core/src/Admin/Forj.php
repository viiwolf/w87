<?php
/**
 * W87 Forj screens in W87 Core: the Forj Command Center (Overview), Build,
 * Release review (Deploy) and History. Built to Vincent's two Forj mockups
 * (3 Dec 2026). Every number is real; nothing changes this site until the
 * person presses Deploy on a reviewed package.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Forj\Archive;
use W87\Core\Forj\Deploy;
use W87\Core\Forj\Manifest;
use W87\Core\Forj\Packages;
use W87\Core\Plugin;
use W87\Core\Redirects;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

/**
 * Forj admin.
 */
final class Forj {

	const SLUG    = 'w87-core-forj';
	const ACTION  = 'w87_forj';
	const TABS    = array( 'overview', 'build', 'deploy', 'history' );
	const PENDING = 'w87_forj_pending_';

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
		add_action( 'admin_menu', array( $this, 'menu' ), 12 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Current tab. Pure.
	 *
	 * @param mixed $raw Raw value.
	 * @return string
	 */
	public static function tab( $raw ) {
		return is_string( $raw ) && in_array( $raw, self::TABS, true ) ? $raw : 'overview';
	}

	/**
	 * Tab labels and icons. Pure.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function tabs() {
		return array(
			'overview' => array( 'grid', __( 'Overview', 'w87-core' ) ),
			'build'    => array( 'box', __( 'Build package', 'w87-core' ) ),
			'deploy'   => array( 'send', __( 'Release review', 'w87-core' ) ),
			'history'  => array( 'undo', __( 'History', 'w87-core' ) ),
		) + self::site_tabs();
	}

	/**
	 * Forj site tools (whole-site packages, backups, connected sites), which
	 * live on their own screens. Empty when they are not loaded.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function site_tabs() {
		if ( ! defined( 'W87_CORE_FORJ_SITE' ) ) {
			return array();
		}
		return array(
			'site'          => array( 'rocket', __( 'Site release', 'w87-core' ) ),
			'site-packages' => array( 'layers', __( 'Site packages', 'w87-core' ) ),
			'site-backups'  => array( 'shield', __( 'Backups', 'w87-core' ) ),
			'site-sites'    => array( 'globe', __( 'Connected sites', 'w87-core' ) ),
		);
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = 'overview', array $args = array() ) {
		if ( 0 === strpos( $tab, 'site' ) ) {
			return add_query_arg( array_merge( array( 'page' => 'w87-core-forj-' . $tab ), $args ), admin_url( 'admin.php' ) );
		}
		$args = array_merge( array( 'page' => self::SLUG ), 'overview' === $tab ? array() : array( 'tab' => $tab ), $args );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Submenu page under W87 Core.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Forj', 'w87-core' ), __( 'Forj', 'w87-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Screen styles.
	 *
	 * @return void
	 */
	public function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$url = W87_CORE_URL . 'assets/';
		wp_enqueue_style( 'w87-core-noto', $url . 'css/noto.css', array( 'w87-core-command-center' ), W87_CORE_VERSION );
		wp_enqueue_style( 'w87-core-tema', $url . 'css/tema.css', array( 'w87-core-noto' ), W87_CORE_VERSION );
		wp_enqueue_style( 'w87-core-forj', $url . 'css/forj.css', array( 'w87-core-tema' ), W87_CORE_VERSION );
	}

	/**
	 * Map a Core project status to a Forj queue. Pure.
	 *
	 * @param string $status ws_project_status.
	 * @return string active, queued or ready.
	 */
	public static function queue( $status ) {
		if ( 'completed' === $status ) {
			return 'ready';
		}
		return in_array( $status, array( 'on-track', 'at-risk' ), true ) ? 'active' : 'queued';
	}

	/**
	 * Core projects for the queue, with real task progress.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function projects() {
		if ( ! post_type_exists( Workspace::PROJECT ) ) {
			return array();
		}
		$out = array();
		foreach ( get_posts(
			array(
				'post_type'   => Workspace::PROJECT,
				'post_status' => array( 'publish', 'private', 'draft' ),
				'numberposts' => 50, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- Bounded list for one screen.
				'orderby'     => 'modified',
			)
		) as $p ) {
			$tasks = get_posts(
				array(
					'post_type'   => Workspace::TASK,
					'post_status' => array( 'publish', 'private', 'draft' ),
					'numberposts' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- Counting one project's tasks.
					'fields'      => 'ids',
					'meta_key'    => 'ws_task_project', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => (string) $p->ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			$done  = 0;
			foreach ( $tasks as $t ) {
				if ( 'done' === get_post_meta( $t, 'ws_task_status', true ) ) {
					++$done;
				}
			}
			$status = (string) get_post_meta( $p->ID, 'ws_project_status', true );
			$out[]  = array(
				'id'     => (int) $p->ID,
				'title'  => (string) $p->post_title,
				'status' => $status,
				'queue'  => self::queue( $status ),
				'tasks'  => count( $tasks ),
				'done'   => $done,
				'link'   => (string) get_edit_post_link( $p->ID, 'raw' ),
			);
		}
		return $out;
	}

	/**
	 * Recent activity from the package library and deploy history. Pure.
	 *
	 * @param array $packages Saved packages.
	 * @param array $history  Deploys.
	 * @param int   $max      Rows.
	 * @return array<int,array{time:int,text:string,kind:string}>
	 */
	public static function activity( array $packages, array $history, $max = 6 ) {
		$rows = array();
		foreach ( $packages as $p ) {
			$rows[] = array(
				'time' => (int) $p['built'],
				/* translators: %s: package name. */
				'text' => sprintf( __( '%s · package built', 'w87-core' ), $p['name'] ),
				'kind' => 'good',
			);
		}
		foreach ( $history as $h ) {
			$rows[] = array(
				'time' => (int) $h['time'],
				/* translators: %s: package name. */
				'text' => sprintf( __( '%s · deployed here as drafts', 'w87-core' ), $h['name'] ),
				'kind' => 'good',
			);
			if ( ! empty( $h['undone'] ) ) {
				$rows[] = array(
					'time' => (int) $h['undone'],
					/* translators: %s: package name. */
					'text' => sprintf( __( '%s · deploy undone', 'w87-core' ), $h['name'] ),
					'kind' => 'warn',
				);
			}
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return $b['time'] - $a['time'];
			}
		);
		return array_slice( $rows, 0, $max );
	}

	/**
	 * The package waiting for review, read and verified again.
	 *
	 * @return array|null array{file,label,read,preview}
	 */
	private function pending() {
		$p = get_transient( self::PENDING . get_current_user_id() );
		if ( ! is_array( $p ) || empty( $p['file'] ) || ! is_file( $p['file'] ) ) {
			return null;
		}
		$read = Archive::read( $p['file'] );
		if ( ! $read['ok'] ) {
			return array(
				'file'    => $p['file'],
				'label'   => (string) $p['label'],
				'read'    => $read,
				'preview' => null,
			);
		}
		return array(
			'file'    => $p['file'],
			'label'   => (string) $p['label'],
			'read'    => $read,
			'preview' => ( new Deploy( $this->plugin->profile() ) )->preview( $read ),
		);
	}

	/**
	 * The screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this screen.', 'w87-core' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$tab    = self::tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' );
		$notice = isset( $_GET['w87_msg'] ) ? sanitize_key( wp_unslash( $_GET['w87_msg'] ) ) : '';
		// phpcs:enable
		$user     = wp_get_current_user();
		$packages = Packages::all();
		$history  = Deploy::history();
		$sites    = post_type_exists( Workspace::SITE ) ? (int) array_sum( (array) wp_count_posts( Workspace::SITE ) ) : 0;
		CommandCenter::template(
			'forj',
			array(
				'user'     => $user,
				'frame'    => CommandCenter::frame( $this->plugin, $user ),
				'base_url' => Redirects::command_center_url(),
				'current'  => 'forj',
				'tab'      => $tab,
				'notice'   => $notice,
				'packages' => $packages,
				'history'  => $history,
				'projects' => self::projects(),
				'activity' => self::activity( $packages, $history ),
				'sites'    => $sites,
				'sources'  => 'build' === $tab || 'overview' === $tab ? ( new Packages( $this->plugin->profile() ) )->sources() : null,
				'pending'  => 'deploy' === $tab ? $this->pending() : null,
				'zip'      => class_exists( '\ZipArchive' ),
			)
		);
	}

	/**
	 * Form posts.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$id   = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		$back = self::tab( isset( $_POST['back'] ) ? sanitize_key( wp_unslash( $_POST['back'] ) ) : '' );
		$res  = true;
		$key  = self::PENDING . get_current_user_id();

		switch ( $do ) {
			case 'build':
				$sections = isset( $_POST['sections'] ) && is_array( $_POST['sections'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['sections'] ) ) : array();
				$pages    = isset( $_POST['pages'] ) && is_array( $_POST['pages'] ) ? array_map( 'absint', wp_unslash( $_POST['pages'] ) ) : array();
				if ( $pages ) {
					$sections[] = 'pages';
				}
				$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
				$res  = ( new Packages( $this->plugin->profile() ) )->build( $name, array_intersect( Manifest::SECTIONS, $sections ), $pages );
				$back = 'build';
				break;
			case 'download':
				$p    = Packages::get( $id );
				$path = $p ? Packages::path( $p ) : '';
				if ( '' === $path ) {
					$res = new \WP_Error( 'w87_forj_file', __( 'That package file is no longer on this site.', 'w87-core' ) );
					break;
				}
				nocache_headers();
				header( 'Content-Type: application/zip' );
				header( 'Content-Disposition: attachment; filename="' . Manifest::slug( (string) $p['name'] ) . '.' . Archive::EXT . '"' );
				header( 'Content-Length: ' . (string) filesize( $path ) );
				readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streaming our own package file.
				exit;
			case 'delete':
				Packages::delete( $id );
				break;
			case 'review_saved':
				// Review one of this site's own packages for deploying here.
				$p    = Packages::get( $id );
				$path = $p ? Packages::path( $p ) : '';
				if ( '' === $path ) {
					$res = new \WP_Error( 'w87_forj_file', __( 'That package file is no longer on this site.', 'w87-core' ) );
					break;
				}
				$res  = $this->hold( $path, (string) $p['name'], false );
				$back = 'deploy';
				break;
			case 'upload':
				$back = 'deploy';
				if ( empty( $_FILES['package']['tmp_name'] ) || ! is_uploaded_file( $_FILES['package']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Path from PHP's upload handler.
					$res = new \WP_Error( 'w87_forj_upload', __( 'Choose a .forj package file first.', 'w87-core' ) );
					break;
				}
				$name = isset( $_FILES['package']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['package']['name'] ) ) : 'package.forj'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$res  = $this->hold( $_FILES['package']['tmp_name'], $name, true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Read and verified by Archive::read().
				break;
			case 'cancel':
				$this->drop();
				$back = 'deploy';
				break;
			case 'deploy':
				$back    = 'deploy';
				$pending = $this->pending();
				if ( ! $pending || empty( $pending['read']['ok'] ) ) {
					$res = new \WP_Error( 'w87_forj_none', __( 'There is no checked package to deploy. Choose one again.', 'w87-core' ) );
					break;
				}
				$res = ( new Deploy( $this->plugin->profile() ) )->apply( $pending['read'], array( 'activate_brand' => ! empty( $_POST['activate_brand'] ) ) );
				if ( ! is_wp_error( $res ) ) {
					$this->drop();
					$back = 'history';
				}
				break;
			case 'undo':
				$res  = Deploy::undo( sanitize_key( $id ) );
				$back = 'history';
				break;
			default:
				$res = new \WP_Error( 'w87_forj_do', __( 'Unknown action.', 'w87-core' ) );
		}
		// phpcs:enable

		$msg = $do;
		if ( is_wp_error( $res ) ) {
			set_transient( 'w87_forj_err_' . get_current_user_id(), $res->get_error_message(), 60 );
			$msg = 'error';
		}
		wp_safe_redirect( self::url( $back, array( 'w87_msg' => $msg ) ) );
		exit;
	}

	/**
	 * Keep a package for review: uploads are copied into Forj's protected
	 * folder; saved packages are reviewed in place.
	 *
	 * @param string $path   File.
	 * @param string $label  Name to show.
	 * @param bool   $upload Whether it is an upload to copy.
	 * @return true|\WP_Error
	 */
	private function hold( $path, $label, $upload ) {
		$this->drop();
		$read = Archive::read( $path );
		if ( ! $read['ok'] ) {
			return new \WP_Error( 'w87_forj_read', implode( ' ', array_slice( $read['errors'], 0, 3 ) ) );
		}
		if ( $upload ) {
			$copy = Packages::incoming( $path );
			if ( '' === $copy ) {
				return new \WP_Error( 'w87_forj_dir', __( 'Forj could not keep the uploaded package for review.', 'w87-core' ) );
			}
			$path = $copy;
		}
		set_transient(
			self::PENDING . get_current_user_id(),
			array(
				'file'   => $path,
				'label'  => $label,
				'upload' => $upload,
			),
			HOUR_IN_SECONDS
		);
		return true;
	}

	/**
	 * Forget the package under review, and delete it if it was an upload.
	 *
	 * @return void
	 */
	private function drop() {
		$key = self::PENDING . get_current_user_id();
		$p   = get_transient( $key );
		if ( is_array( $p ) && ! empty( $p['upload'] ) && ! empty( $p['file'] ) && is_file( $p['file'] ) ) {
			wp_delete_file( $p['file'] );
		}
		delete_transient( $key );
	}
}
