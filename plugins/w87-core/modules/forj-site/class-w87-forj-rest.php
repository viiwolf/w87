<?php
/**
 * REST routes for the Forj screens (administrators only), plus the
 * signed routes another site calls.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST.
 */
final class W87_Forj_Rest {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public static function routes() {
		W87_Forj_Remote::routes();
		$admin = static function () {
			return current_user_can( 'manage_options' );
		};
		$map   = array(
			'/job'          => array( 'GET', 'job' ),
			'/job/package'  => array( 'POST', 'package' ),
			'/job/restore'  => array( 'POST', 'restore' ),
			'/job/step'     => array( 'POST', 'step' ),
			'/job/clear'    => array( 'POST', 'clear' ),
			'/checks'       => array( 'POST', 'checks' ),
			'/site/test'    => array( 'POST', 'test' ),
		);
		foreach ( $map as $route => $m ) {
			register_rest_route(
				W87_Forj_Remote::NS,
				$route,
				array(
					'methods'             => $m[0],
					'permission_callback' => $admin,
					'callback'            => array( __CLASS__, $m[1] ),
				)
			);
		}
	}

	/**
	 * Current job.
	 *
	 * @return array
	 */
	public static function job() {
		return array( 'job' => W87_Forj_Job::current() );
	}

	/**
	 * Start a package or backup.
	 *
	 * @param WP_REST_Request $r kind, label, include, reason.
	 * @return array|WP_Error
	 */
	public static function package( $r ) {
		$j = W87_Forj_Job::start_package(
			array(
				'kind'    => (string) $r['kind'],
				'label'   => (string) $r['label'],
				'reason'  => (string) $r['reason'],
				'include' => (array) $r['include'],
			)
		);
		return is_wp_error( $j ) ? $j : array( 'job' => $j );
	}

	/**
	 * Start a restore.
	 *
	 * @param WP_REST_Request $r id.
	 * @return array|WP_Error
	 */
	public static function restore( $r ) {
		$j = W87_Forj_Job::start_restore( (string) $r['id'] );
		return is_wp_error( $j ) ? $j : array( 'job' => $j );
	}

	/**
	 * One step.
	 *
	 * @return array|WP_Error
	 */
	public static function step() {
		$j = W87_Forj_Job::step();
		return is_wp_error( $j ) ? $j : array( 'job' => $j );
	}

	/**
	 * Clear the job.
	 *
	 * @return array
	 */
	public static function clear() {
		W87_Forj_Job::clear();
		return array( 'job' => null );
	}

	/**
	 * Run checks for a plan.
	 *
	 * @param WP_REST_Request $r plan.
	 * @return array|WP_Error
	 */
	public static function checks( $r ) {
		$p = W87_Forj_Checks::run( (string) $r['plan'] );
		return is_wp_error( $p ) ? $p : array( 'plan' => $p );
	}

	/**
	 * Test a connected site.
	 *
	 * @param WP_REST_Request $r site.
	 * @return array|WP_Error
	 */
	public static function test( $r ) {
		$site = W87_Forj_Store::site( (string) $r['site'] );
		if ( ! $site ) {
			return new WP_Error( 'w87_forj_site', __( 'That site was not found.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$info = W87_Forj_Remote::call( $site, '/remote/info' );
		if ( is_wp_error( $info ) ) {
			return $info;
		}
		W87_Forj_Store::save_site(
			array(
				'id'   => $site['id'],
				'url'  => $site['url'],
				'name' => $info['name'],
				'info' => $info,
				'seen' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return array( 'info' => $info );
	}
}
