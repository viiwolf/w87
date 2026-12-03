<?php
/**
 * REST routes under w87/v1.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only routes. Each route checks the real capability of the signed-in user.
 */
final class Rest {

	const NS = 'w87/v1';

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
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			self::NS,
			'/overview',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'overview' ),
				'permission_callback' => array( __CLASS__, 'can_access' ),
			)
		);
		foreach ( array( 'modules', 'products', 'system', 'integrations', 'jobs', 'profile' ) as $route ) {
			register_rest_route(
				self::NS,
				'/' . $route,
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, $route ),
					'permission_callback' => array( __CLASS__, 'can_studio' ),
				)
			);
		}
		$args = array(
			'profile' => array(
				'type'     => 'string',
				'required' => true,
			),
		);
		foreach ( array( 'preview', 'import' ) as $action ) {
			register_rest_route(
				self::NS,
				'/profile/' . $action,
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'profile_' . $action ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'args'                => $args,
				)
			);
		}
		register_rest_route(
			self::NS,
			'/tasks/(?P<id>\\d+)',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'task_status' ),
				'permission_callback' => static function ( $request ) {
					return current_user_can( Permissions::CAP_STUDIO ) && current_user_can( 'edit_post', (int) $request['id'] );
				},
				'args'                => array(
					'status'   => array(
						'type' => 'string',
						'enum' => Workspace::TASK_STATUSES,
					),
					'title'    => array( 'type' => 'string' ),
					'site'     => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
					'project'  => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
					'assignee' => array( 'type' => 'string' ),
					'due'      => array(
						'type'    => 'string',
						'pattern' => '^(\\d{4}-\\d{2}-\\d{2})?$',
					),
					'notes'    => array( 'type' => 'string' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/profile/restore',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'profile_restore' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
	}

	/**
	 * Update a task: its column from the board, or any field from the Tasks
	 * screen's details panel.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function task_status( $request ) {
		$workspace = $this->plugin->workspace();
		$fields    = array();
		foreach ( array( 'status', 'title', 'site', 'project', 'assignee', 'due', 'notes' ) as $key ) {
			if ( null !== $request->get_param( $key ) ) {
				$fields[ $key ] = $request->get_param( $key );
			}
		}
		if ( ! $fields ) {
			return new \WP_Error( 'w87_task', __( 'Nothing to change.', 'w87-core' ), array( 'status' => 400 ) );
		}
		$result = $workspace->update_task( (int) $request['id'], $fields );
		if ( is_wp_error( $result ) ) {
			return new \WP_Error( 'w87_task', $result->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( $workspace->summary() );
	}

	/**
	 * Site administrators only, for changes.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Integration health.
	 *
	 * @return \WP_REST_Response
	 */
	public function integrations() {
		$enabled = $this->plugin->profile()->value( 'integrations', array() );
		return rest_ensure_response( $this->plugin->integrations()->report( is_array( $enabled ) ? $enabled : array() ) );
	}

	/**
	 * Job counts. Job arguments are not returned.
	 *
	 * @return \WP_REST_Response
	 */
	public function jobs() {
		return rest_ensure_response( $this->plugin->jobs()->summary() );
	}

	/**
	 * The profile in its export format.
	 *
	 * @return \WP_REST_Response
	 */
	public function profile() {
		return rest_ensure_response( $this->plugin->profile()->export() );
	}

	/**
	 * Preview an import without saving.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function profile_preview( $request ) {
		return rest_ensure_response( $this->plugin->profile()->preview( (string) $request->get_param( 'profile' ) ) );
	}

	/**
	 * Import a profile. The previous profile is kept as a checkpoint.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function profile_import( $request ) {
		$result = $this->plugin->profile()->import( (string) $request->get_param( 'profile' ) );
		if ( ! $result['ok'] ) {
			return new \WP_Error( 'w87_profile_invalid', $result['error'], array( 'status' => 400 ) );
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Restore the checkpoint taken before the last import.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function profile_restore() {
		if ( ! $this->plugin->profile()->restore() ) {
			return new \WP_Error( 'w87_profile_no_checkpoint', __( 'There is no earlier profile to restore.', 'w87-core' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( array( 'restored' => true ) );
	}

	/**
	 * Anyone with Command Center access.
	 *
	 * @return bool
	 */
	public static function can_access() {
		return current_user_can( Permissions::CAP_ACCESS );
	}

	/**
	 * Studio only.
	 *
	 * @return bool
	 */
	public static function can_studio() {
		return current_user_can( Permissions::CAP_STUDIO );
	}

	/**
	 * Overview. Studio users also receive update and Site Health data.
	 *
	 * @return \WP_REST_Response
	 */
	public function overview() {
		$stats = $this->plugin->stats();
		$data  = array(
			'experience' => $this->plugin->permissions()->experience_for(),
			'content'    => $stats->content(),
			'my_drafts'  => count( $stats->drafts_by( get_current_user_id(), 50 ) ),
		);
		if ( self::can_studio() ) {
			$data['users']       = $stats->users();
			$data['updates']     = $stats->updates();
			$data['site_health'] = $stats->site_health();
		}
		return rest_ensure_response( $data );
	}

	/**
	 * Registered modules.
	 *
	 * @return \WP_REST_Response
	 */
	public function modules() {
		$out = array();
		foreach ( $this->plugin->registry()->all() as $module ) {
			$out[] = array(
				'id'          => $module->id(),
				'label'       => $module->label(),
				'experiences' => array_values( (array) $module->experiences() ),
				'area'        => $module->area(),
				'priority'    => (int) $module->priority(),
				'capability'  => $module->capability(),
			);
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Detected products.
	 *
	 * @return \WP_REST_Response
	 */
	public function products() {
		return rest_ensure_response( array_values( $this->plugin->products()->detect() ) );
	}

	/**
	 * System facts.
	 *
	 * @return \WP_REST_Response
	 */
	public function system() {
		return rest_ensure_response( $this->plugin->system_info()->items() );
	}
}
