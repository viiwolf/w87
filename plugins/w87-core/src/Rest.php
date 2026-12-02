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
		foreach ( array( 'modules', 'products', 'system' ) as $route ) {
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
