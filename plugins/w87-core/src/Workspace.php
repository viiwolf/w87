<?php
/**
 * Studio workspace records: sites, projects and tasks.
 *
 * W87 Core reads the records that already exist on a site (post types
 * ws_site, ws_project and ws_task, first created by the Wolf Shark Universal
 * plugin on wolf1987.com) and keeps their field names, so there is one data
 * model and nothing is copied. On a site where no other plugin registers
 * these types, Core registers them itself with a small editor box, so the
 * Command Center's Task Board works on every W87 site.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Sites, projects and tasks for the Command Center.
 */
final class Workspace {

	const SITE    = 'ws_site';
	const PROJECT = 'ws_project';
	const TASK    = 'ws_task';

	/**
	 * Task columns in board order. Keys are the stored ws_task_status values.
	 */
	const TASK_STATUSES = array( 'todo', 'progress', 'review', 'done' );

	/**
	 * Project statuses, as stored in ws_project_status.
	 */
	const PROJECT_STATUSES = array( 'planning', 'on-track', 'at-risk', 'on-hold', 'completed' );

	/**
	 * Site statuses, as stored in ws_status.
	 */
	const SITE_STATUSES = array( 'live', 'staging', 'development', 'offline' );

	/**
	 * Command Center screen slugs per type.
	 */
	const SCREENS = array(
		self::SITE    => 'w87-core-sites',
		self::PROJECT => 'w87-core-projects',
		self::TASK    => 'w87-core-tasks',
	);

	/**
	 * Nonce action for the editor box.
	 */
	const NONCE = 'w87_core_workspace_details';

	/**
	 * Post types this plugin registered itself (others' are left alone).
	 *
	 * @var string[]
	 */
	private $owned = array();

	/**
	 * Per-request cache of records.
	 *
	 * @var array<string,array>
	 */
	private $cache = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		// Late, so a plugin that already provides these types wins.
		add_action( 'init', array( $this, 'register' ), 99 );
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Labels for task columns.
	 *
	 * @return array<string,string>
	 */
	public static function task_labels() {
		return array(
			'todo'     => __( 'To Do', 'w87-core' ),
			'progress' => __( 'In Progress', 'w87-core' ),
			'review'   => __( 'Review', 'w87-core' ),
			'done'     => __( 'Done', 'w87-core' ),
		);
	}

	/**
	 * Register any of the three types that nobody else has registered.
	 *
	 * @return void
	 */
	public function register() {
		$defs = array(
			self::SITE    => array( __( 'Sites', 'w87-core' ), __( 'Site', 'w87-core' ) ),
			self::PROJECT => array( __( 'Projects', 'w87-core' ), __( 'Project', 'w87-core' ) ),
			self::TASK    => array( __( 'Tasks', 'w87-core' ), __( 'Task', 'w87-core' ) ),
		);
		$caps = array(
			'edit_post'              => 'edit_post',
			'read_post'              => 'read_post',
			'delete_post'            => 'delete_post',
			'create_posts'           => 'manage_options',
			'edit_posts'             => 'manage_options',
			'edit_others_posts'      => 'manage_options',
			'edit_published_posts'   => 'manage_options',
			'edit_private_posts'     => 'manage_options',
			'publish_posts'          => 'manage_options',
			'read_private_posts'     => 'manage_options',
			'delete_posts'           => 'manage_options',
			'delete_others_posts'    => 'manage_options',
			'delete_published_posts' => 'manage_options',
			'delete_private_posts'   => 'manage_options',
		);
		foreach ( $defs as $type => $names ) {
			if ( post_type_exists( $type ) ) {
				continue;
			}
			register_post_type(
				$type,
				array(
					'labels'       => array(
						'name'          => $names[0],
						'singular_name' => $names[1],
						/* translators: %s: record type, e.g. Task. */
						'add_new_item'  => sprintf( __( 'New %s', 'w87-core' ), $names[1] ),
						/* translators: %s: record type, e.g. Task. */
						'edit_item'     => sprintf( __( 'Edit %s', 'w87-core' ), $names[1] ),
						'all_items'     => $names[0],
					),
					'public'       => false,
					'show_ui'      => true,
					'show_in_menu' => false,
					'show_in_rest' => false,
					'supports'     => array( 'title', 'editor' ),
					'map_meta_cap' => true,
					'capabilities' => $caps,
					'rewrite'      => false,
					'query_var'    => false,
				)
			);
			$this->owned[] = $type;
		}
	}

	/**
	 * Whether Core registered this type (and so provides its editor box).
	 *
	 * @param string $type Post type.
	 * @return bool
	 */
	public function owns( $type ) {
		return in_array( $type, $this->owned, true );
	}

	/**
	 * Whether the records can be shown on this site at all.
	 *
	 * @return bool
	 */
	public function available() {
		return post_type_exists( self::TASK ) && post_type_exists( self::PROJECT ) && post_type_exists( self::SITE );
	}

	/**
	 * Admin list URL for a type.
	 *
	 * @param string $type Post type.
	 * @return string
	 */
	public static function list_url( $type ) {
		if ( isset( self::SCREENS[ $type ] ) ) {
			return admin_url( 'admin.php?page=' . self::SCREENS[ $type ] );
		}
		return self::editor_url( $type );
	}

	/**
	 * The plain WordPress list of a type, for bulk edits.
	 *
	 * @param string $type Post type.
	 * @return string
	 */
	public static function editor_url( $type ) {
		return admin_url( 'edit.php?post_type=' . $type );
	}

	/**
	 * New-record URL for a type, optionally pre-setting a task column.
	 *
	 * @param string $type   Post type.
	 * @param string $status Task status to preselect.
	 * @return string
	 */
	public static function new_url( $type, $status = '' ) {
		$url = admin_url( 'post-new.php?post_type=' . $type );
		if ( self::TASK === $type && in_array( $status, self::TASK_STATUSES, true ) ) {
			$url = add_query_arg( 'ws_task_status', $status, $url );
		}
		return $url;
	}

	/**
	 * Records of one type: published and private, newest first.
	 * Drafts are left out on purpose, so parked records do not count.
	 *
	 * @param string $type  Post type.
	 * @param int    $limit Most records to read.
	 * @return array<int,array<string,mixed>>
	 */
	public function records( $type, $limit = 200 ) {
		if ( isset( $this->cache[ $type ] ) ) {
			return $this->cache[ $type ];
		}
		if ( ! post_type_exists( $type ) ) {
			$this->cache[ $type ] = array();
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => array( 'publish', 'private' ),
				'posts_per_page'   => (int) $limit,
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$meta = array();
			foreach ( (array) get_post_meta( $post->ID ) as $key => $values ) {
				if ( 0 === strpos( (string) $key, 'ws_' ) && isset( $values[0] ) ) {
					$meta[ $key ] = (string) $values[0];
				}
			}
			$out[] = array(
				'id'       => (int) $post->ID,
				'title'    => get_the_title( $post ),
				'modified' => (string) $post->post_modified_gmt,
				'edit'     => current_user_can( 'edit_post', $post->ID ) ? (string) get_edit_post_link( $post->ID, 'raw' ) : '',
				'content'  => (string) $post->post_content,
				'meta'     => $meta,
			);
		}
		$this->cache[ $type ] = $out;
		return $out;
	}

	/**
	 * A task's column, falling back to To Do for unknown values.
	 *
	 * @param array $task Task record.
	 * @return string
	 */
	public static function task_status( array $task ) {
		$status = isset( $task['meta']['ws_task_status'] ) ? $task['meta']['ws_task_status'] : '';
		return in_array( $status, self::TASK_STATUSES, true ) ? $status : 'todo';
	}

	/**
	 * Tasks grouped by column, with a short label for the card tag.
	 *
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public function board() {
		$titles = array();
		foreach ( array_merge( $this->records( self::SITE ), $this->records( self::PROJECT ) ) as $record ) {
			$titles[ $record['id'] ] = $record['title'];
		}
		$board = array_fill_keys( self::TASK_STATUSES, array() );
		foreach ( $this->records( self::TASK, 500 ) as $task ) {
			$tag = '';
			foreach ( array( 'ws_task_project', 'ws_task_site' ) as $key ) {
				$id = isset( $task['meta'][ $key ] ) ? (int) $task['meta'][ $key ] : 0;
				if ( $id && isset( $titles[ $id ] ) ) {
					$tag = $titles[ $id ];
					break;
				}
			}
			$task['tag']                           = $tag;
			$task['site']                          = isset( $task['meta']['ws_task_site'] ) ? (int) $task['meta']['ws_task_site'] : 0;
			$task['project']                       = isset( $task['meta']['ws_task_project'] ) ? (int) $task['meta']['ws_task_project'] : 0;
			$task['assignee']                      = isset( $task['meta']['ws_assignee'] ) ? trim( $task['meta']['ws_assignee'] ) : '';
			$task['due']                           = isset( $task['meta']['ws_task_due'] ) ? $task['meta']['ws_task_due'] : '';
			$task['checks']                        = array(
				isset( $task['meta']['ws_check_done'] ) ? (int) $task['meta']['ws_check_done'] : 0,
				isset( $task['meta']['ws_check_total'] ) ? (int) $task['meta']['ws_check_total'] : 0,
			);
			$board[ self::task_status( $task ) ][] = $task;
		}
		return $board;
	}

	/**
	 * Counts for the Command Center. Every number is counted from records.
	 *
	 * @return array<string,mixed>
	 */
	public function summary() {
		$sites = $this->records( self::SITE );
		$live  = 0;
		foreach ( $sites as $site ) {
			if ( isset( $site['meta']['ws_status'] ) && 'live' === $site['meta']['ws_status'] ) {
				++$live;
			}
		}
		$active   = 0;
		$projects = $this->records( self::PROJECT );
		foreach ( $projects as $project ) {
			$status = isset( $project['meta']['ws_project_status'] ) ? $project['meta']['ws_project_status'] : '';
			if ( 'completed' !== $status ) {
				++$active;
			}
		}
		$columns = array_fill_keys( self::TASK_STATUSES, 0 );
		foreach ( $this->records( self::TASK, 500 ) as $task ) {
			++$columns[ self::task_status( $task ) ];
		}
		$total = array_sum( $columns );
		return array(
			'available'       => $this->available(),
			'sites'           => count( $sites ),
			'sites_live'      => $live,
			'projects'        => count( $projects ),
			'projects_active' => $active,
			'tasks'           => $total,
			'tasks_open'      => $total - $columns['done'],
			'columns'         => $columns,
			'progress'        => self::progress( $columns ),
		);
	}

	/**
	 * Share of tasks done, as a whole percentage, or null with no tasks.
	 *
	 * @param array<string,int> $columns Task counts by column.
	 * @return int|null
	 */
	public static function progress( array $columns ) {
		$total = array_sum( $columns );
		if ( $total < 1 ) {
			return null;
		}
		return (int) round( ( isset( $columns['done'] ) ? $columns['done'] : 0 ) * 100 / $total );
	}

	/**
	 * Today's date on the site's clock, as Y-m-d.
	 *
	 * @return string
	 */
	public static function today() {
		return current_time( 'Y-m-d' );
	}

	/**
	 * Days a date is past today: positive when late, 0 or less otherwise,
	 * null for an empty or malformed date.
	 *
	 * @param string $due   Date as Y-m-d.
	 * @param string $today Today as Y-m-d.
	 * @return int|null
	 */
	public static function days_late( $due, $today ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $due ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $today ) ) {
			return null;
		}
		return (int) round( ( strtotime( $today . ' 00:00:00 UTC' ) - strtotime( $due . ' 00:00:00 UTC' ) ) / 86400 );
	}

	/**
	 * Whether a task string names this user (login, display name or first name).
	 *
	 * @param string   $assignee Stored assignee text.
	 * @param \WP_User $user     User.
	 * @return bool
	 */
	public static function is_mine( $assignee, $user ) {
		$assignee = strtolower( trim( (string) $assignee ) );
		if ( '' === $assignee || ! $user || ! $user->exists() ) {
			return false;
		}
		$names = array( $user->user_login, $user->display_name, get_user_meta( $user->ID, 'first_name', true ) );
		foreach ( $names as $name ) {
			if ( '' !== trim( (string) $name ) && strtolower( trim( (string) $name ) ) === $assignee ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The site a task belongs to: its own Site field, else its project's site.
	 *
	 * @param array          $task          Task record.
	 * @param array<int,int> $project_sites Project ID => site ID.
	 * @return int
	 */
	private static function task_site( array $task, array $project_sites ) {
		$site = isset( $task['meta']['ws_task_site'] ) ? (int) $task['meta']['ws_task_site'] : 0;
		if ( ! $site ) {
			$project = isset( $task['meta']['ws_task_project'] ) ? (int) $task['meta']['ws_task_project'] : 0;
			$site    = isset( $project_sites[ $project ] ) ? $project_sites[ $project ] : 0;
		}
		return $site;
	}

	/**
	 * ID => title for a type, for filters and pickers.
	 *
	 * @param string $type Post type.
	 * @return array<int,string>
	 */
	public function titles( $type ) {
		$out = array();
		foreach ( $this->records( $type ) as $record ) {
			$out[ $record['id'] ] = $record['title'];
		}
		asort( $out, SORT_NATURAL | SORT_FLAG_CASE );
		return $out;
	}

	/**
	 * Sites with their counts, for the Sites screen. Updates and health come
	 * only from the site record's own fields; nothing is guessed.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function sites_view() {
		$project_sites = array();
		$projects      = array();
		foreach ( $this->records( self::PROJECT ) as $project ) {
			$site = isset( $project['meta']['ws_project_site'] ) ? (int) $project['meta']['ws_project_site'] : 0;

			$project_sites[ $project['id'] ] = $site;
			if ( $site ) {
				$projects[ $site ] = isset( $projects[ $site ] ) ? $projects[ $site ] + 1 : 1;
			}
		}
		$open = array();
		foreach ( $this->records( self::TASK, 500 ) as $task ) {
			if ( 'done' === self::task_status( $task ) ) {
				continue;
			}
			$site = self::task_site( $task, $project_sites );
			if ( $site ) {
				$open[ $site ] = isset( $open[ $site ] ) ? $open[ $site ] + 1 : 1;
			}
		}
		$out = array();
		foreach ( $this->records( self::SITE ) as $site ) {
			$url    = isset( $site['meta']['ws_url'] ) ? trim( $site['meta']['ws_url'] ) : '';
			$status = isset( $site['meta']['ws_status'] ) ? $site['meta']['ws_status'] : '';
			$host   = '' !== $url ? (string) wp_parse_url( $url, PHP_URL_HOST ) : '';
			$out[]  = array(
				'id'       => $site['id'],
				'title'    => $site['title'],
				'url'      => $url,
				'host'     => '' !== $host ? preg_replace( '/^www\./', '', $host ) : '',
				'status'   => in_array( $status, self::SITE_STATUSES, true ) ? $status : '',
				'updates'  => isset( $site['meta']['ws_updates'] ) && '' !== $site['meta']['ws_updates'] ? (int) $site['meta']['ws_updates'] : null,
				'health'   => isset( $site['meta']['ws_health'] ) && '' !== $site['meta']['ws_health'] ? (int) $site['meta']['ws_health'] : null,
				'open'     => isset( $open[ $site['id'] ] ) ? $open[ $site['id'] ] : 0,
				'projects' => isset( $projects[ $site['id'] ] ) ? $projects[ $site['id'] ] : 0,
				'edit'     => $site['edit'],
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strnatcasecmp( $a['title'], $b['title'] );
			}
		);
		return $out;
	}

	/**
	 * Projects with progress, lateness and linked task counts.
	 *
	 * @param string $today Today as Y-m-d.
	 * @return array<int,array<string,mixed>>
	 */
	public function projects_view( $today ) {
		$sites   = $this->titles( self::SITE );
		$columns = array();
		foreach ( $this->records( self::TASK, 500 ) as $task ) {
			$project = isset( $task['meta']['ws_task_project'] ) ? (int) $task['meta']['ws_task_project'] : 0;
			if ( ! $project ) {
				continue;
			}
			if ( ! isset( $columns[ $project ] ) ) {
				$columns[ $project ] = array_fill_keys( self::TASK_STATUSES, 0 );
			}
			++$columns[ $project ][ self::task_status( $task ) ];
		}
		$out = array();
		foreach ( $this->records( self::PROJECT ) as $project ) {
			$status = isset( $project['meta']['ws_project_status'] ) ? $project['meta']['ws_project_status'] : '';
			$status = in_array( $status, self::PROJECT_STATUSES, true ) ? $status : 'planning';
			$due    = isset( $project['meta']['ws_due'] ) ? $project['meta']['ws_due'] : '';
			$late   = 'completed' === $status ? null : self::days_late( $due, $today );
			$site   = isset( $project['meta']['ws_project_site'] ) ? (int) $project['meta']['ws_project_site'] : 0;
			$out[]  = array(
				'id'       => $project['id'],
				'title'    => $project['title'],
				'status'   => $status,
				'progress' => isset( $project['meta']['ws_progress'] ) && '' !== $project['meta']['ws_progress'] ? max( 0, min( 100, (int) $project['meta']['ws_progress'] ) ) : null,
				'due'      => self::days_late( $due, $today ) === null ? '' : $due,
				'late'     => null !== $late && $late > 0 ? $late : 0,
				'site'     => isset( $sites[ $site ] ) ? $sites[ $site ] : '',
				'columns'  => isset( $columns[ $project['id'] ] ) ? $columns[ $project['id'] ] : array_fill_keys( self::TASK_STATUSES, 0 ),
				'edit'     => $project['edit'],
			);
		}
		return $out;
	}

	/**
	 * Upcoming and late due dates: open projects and unfinished tasks.
	 *
	 * @param string $today Today as Y-m-d.
	 * @param int    $limit Most items.
	 * @return array<int,array<string,mixed>>
	 */
	public function deadlines( $today, $limit = 8 ) {
		$out = array();
		foreach ( $this->projects_view( $today ) as $project ) {
			if ( 'completed' !== $project['status'] && '' !== $project['due'] ) {
				$out[] = array(
					'kind'  => 'project',
					'title' => $project['title'],
					'due'   => $project['due'],
					'late'  => $project['late'] > 0,
					'where' => '',
					'url'   => $project['edit'],
				);
			}
		}
		foreach ( $this->board() as $status => $tasks ) {
			if ( 'done' === $status ) {
				continue;
			}
			foreach ( $tasks as $task ) {
				$late = self::days_late( $task['due'], $today );
				if ( null === $late ) {
					continue;
				}
				$out[] = array(
					'kind'  => 'task',
					'title' => $task['title'],
					'due'   => $task['due'],
					'late'  => $late > 0,
					'where' => $task['tag'],
					'url'   => add_query_arg( 'task', $task['id'], self::list_url( self::TASK ) ),
				);
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $a['due'], $b['due'] );
			}
		);
		return array_slice( $out, 0, (int) $limit );
	}

	/**
	 * Update a task from the Tasks screen's details panel. Only the given
	 * fields change. Site and project must be records of the right type.
	 *
	 * @param int                 $id     Task ID.
	 * @param array<string,mixed> $fields title, status, site, project, assignee, due, notes.
	 * @return true|\WP_Error
	 */
	public function update_task( $id, array $fields ) {
		$post = get_post( (int) $id );
		if ( ! $post || self::TASK !== $post->post_type ) {
			return new \WP_Error( 'w87_task', __( 'That task could not be found.', 'w87-core' ) );
		}
		$meta = array();
		if ( isset( $fields['status'] ) ) {
			if ( ! in_array( $fields['status'], self::TASK_STATUSES, true ) ) {
				return new \WP_Error( 'w87_task', __( 'Pick a column for the task.', 'w87-core' ) );
			}
			$meta['ws_task_status'] = $fields['status'];
		}
		foreach ( array(
			'site'    => array( 'ws_task_site', self::SITE ),
			'project' => array( 'ws_task_project', self::PROJECT ),
		) as $key => $def ) {
			if ( ! isset( $fields[ $key ] ) ) {
				continue;
			}
			$ref = (int) $fields[ $key ];
			if ( $ref && self::get_type( $ref ) !== $def[1] ) {
				return new \WP_Error( 'w87_task', __( 'That site or project could not be found.', 'w87-core' ) );
			}
			$meta[ $def[0] ] = $ref ? (string) $ref : '';
		}
		if ( isset( $fields['assignee'] ) ) {
			$meta['ws_assignee'] = sanitize_text_field( (string) $fields['assignee'] );
		}
		if ( isset( $fields['due'] ) ) {
			$due = (string) $fields['due'];
			if ( '' !== $due && null === self::days_late( $due, $due ) ) {
				return new \WP_Error( 'w87_task', __( 'Use a date like 2026-12-31.', 'w87-core' ) );
			}
			$meta['ws_task_due'] = $due;
		}
		$postarr = array();
		if ( isset( $fields['title'] ) ) {
			$title = sanitize_text_field( (string) $fields['title'] );
			if ( '' === $title ) {
				return new \WP_Error( 'w87_task', __( 'A task needs a title.', 'w87-core' ) );
			}
			$postarr['post_title'] = $title;
		}
		if ( isset( $fields['notes'] ) ) {
			$postarr['post_content'] = wp_kses_post( (string) $fields['notes'] );
		}
		if ( $postarr ) {
			$postarr['ID'] = $post->ID;
			$result        = wp_update_post( wp_slash( $postarr ), true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		foreach ( $meta as $key => $value ) {
			update_post_meta( $post->ID, $key, $value );
		}
		$this->cache = array();
		return true;
	}

	/**
	 * Post type of an ID, or an empty string.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	private static function get_type( $id ) {
		$type = get_post_type( (int) $id );
		return $type ? (string) $type : '';
	}

	/**
	 * Move a task to another column.
	 *
	 * @param int    $id     Task ID.
	 * @param string $status New status.
	 * @return bool
	 */
	public function set_task_status( $id, $status ) {
		$post = get_post( (int) $id );
		if ( ! $post || self::TASK !== $post->post_type || ! in_array( $status, self::TASK_STATUSES, true ) ) {
			return false;
		}
		update_post_meta( $post->ID, 'ws_task_status', $status );
		unset( $this->cache[ self::TASK ] );
		return true;
	}

	/**
	 * Editor box, only on the types Core registered.
	 *
	 * @param string $post_type Post type being edited.
	 * @return void
	 */
	public function meta_boxes( $post_type ) {
		if ( $this->owns( $post_type ) ) {
			add_meta_box( 'w87-core-workspace', __( 'Details', 'w87-core' ), array( $this, 'render_box' ), $post_type, 'side', 'high' );
		}
	}

	/**
	 * Fields per type: key => [label, kind, choices].
	 *
	 * @param string $type Post type.
	 * @return array<string,array>
	 */
	public static function fields( $type ) {
		$sites = static function () {
			$out = array( '' => __( 'None', 'w87-core' ) );
			foreach ( get_posts(
				array(
					'post_type'      => self::SITE,
					'post_status'    => array( 'publish', 'private' ),
					'posts_per_page' => 100,
				)
			) as $site ) {
				$out[ (string) $site->ID ] = get_the_title( $site );
			}
			return $out;
		};
		switch ( $type ) {
			case self::SITE:
				return array(
					'ws_url'    => array( __( 'Address', 'w87-core' ), 'url', array() ),
					'ws_status' => array( __( 'Status', 'w87-core' ), 'select', array_combine( self::SITE_STATUSES, array( __( 'Live', 'w87-core' ), __( 'Staging', 'w87-core' ), __( 'In development', 'w87-core' ), __( 'Offline', 'w87-core' ) ) ) ),
				);
			case self::PROJECT:
				return array(
					'ws_project_status' => array( __( 'Status', 'w87-core' ), 'select', array_combine( self::PROJECT_STATUSES, array( __( 'Planning', 'w87-core' ), __( 'On track', 'w87-core' ), __( 'At risk', 'w87-core' ), __( 'On hold', 'w87-core' ), __( 'Completed', 'w87-core' ) ) ) ),
					'ws_progress'       => array( __( 'Progress (%)', 'w87-core' ), 'number', array() ),
					'ws_due'            => array( __( 'Due date', 'w87-core' ), 'date', array() ),
					'ws_project_site'   => array( __( 'Site', 'w87-core' ), 'select', $sites() ),
					'ws_product'        => array( __( 'W87 product', 'w87-core' ), 'select', array( '' => __( 'None', 'w87-core' ) ) + PublicStatus::products() ),
					'ws_public_stage'   => array( __( 'Website label', 'w87-core' ), 'select', array( '' => __( 'Not shown', 'w87-core' ) ) + PublicStatus::stages() ),
				);
			case self::TASK:
				$projects = array( '' => __( 'None', 'w87-core' ) );
				foreach ( get_posts(
					array(
						'post_type'      => self::PROJECT,
						'post_status'    => array( 'publish', 'private' ),
						'posts_per_page' => 100,
					)
				) as $project ) {
					$projects[ (string) $project->ID ] = get_the_title( $project );
				}
				return array(
					'ws_task_status'  => array( __( 'Column', 'w87-core' ), 'select', self::task_labels() ),
					'ws_task_project' => array( __( 'Project', 'w87-core' ), 'select', $projects ),
					'ws_task_site'    => array( __( 'Site', 'w87-core' ), 'select', $sites() ),
					'ws_assignee'     => array( __( 'Assigned to', 'w87-core' ), 'text', array() ),
					'ws_task_due'     => array( __( 'Due date', 'w87-core' ), 'date', array() ),
				);
		}
		return array();
	}

	/**
	 * Render the editor box.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_box( $post ) {
		wp_nonce_field( self::NONCE, '_w87_ws_nonce' );
		foreach ( self::fields( $post->post_type ) as $key => $field ) {
			$value = (string) get_post_meta( $post->ID, $key, true );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preselects a column on a new task only.
			if ( '' === $value && 'ws_task_status' === $key && isset( $_GET['ws_task_status'] ) ) {
				$value = sanitize_key( wp_unslash( $_GET['ws_task_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
			$id = 'w87-' . $key;
			echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $field[0] ) . '</strong></label><br>';
			if ( 'select' === $field[1] ) {
				echo '<select class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '">';
				foreach ( $field[2] as $option => $label ) {
					echo '<option value="' . esc_attr( (string) $option ) . '"' . selected( $value, (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
			} else {
				$type = in_array( $field[1], array( 'url', 'number', 'date' ), true ) ? $field[1] : 'text';
				$attr = 'number' === $type ? ' min="0" max="100"' : '';
				echo '<input class="widefat" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attribute string.
			}
			echo '</p>';
		}
	}

	/**
	 * Save the editor box.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( ! $this->owns( $post->post_type ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['_w87_ws_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_w87_ws_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( self::fields( $post->post_type ) as $key => $field ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			switch ( $field[1] ) {
				case 'select':
					$value = array_key_exists( $raw, $field[2] ) ? $raw : '';
					break;
				case 'url':
					$value = esc_url_raw( $raw );
					break;
				case 'number':
					$value = '' === $raw ? '' : (string) max( 0, min( 100, (int) $raw ) );
					break;
				case 'date':
					$value = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
					break;
				default:
					$value = $raw;
			}
			update_post_meta( $post_id, $key, $value );
		}
	}
}
