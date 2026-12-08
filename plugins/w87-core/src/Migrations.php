<?php
/**
 * Data migrations between versions.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Runs each named step once, in order, and records it. Steps must be safe to
 * run on a site that already has the data, and must never delete user content.
 */
final class Migrations {

	const OPTION = 'w87_core_migrations';

	/**
	 * Steps in order: id => callable.
	 *
	 * @return array<string,callable>
	 */
	public static function steps() {
		return array(
			'0.3.0-profile'          => array( __CLASS__, 'create_profile' ),
			'0.24.0-client-template' => array( ClientCenter::class, 'migrate_legacy' ),
		);
	}

	/**
	 * Run the steps that have not run yet.
	 *
	 * @return string[] Ids run in this call.
	 */
	public static function run() {
		$done               = get_option( self::OPTION, array() );
		$done               = is_array( $done ) ? $done : array();
		list( $ran, $done ) = self::apply( self::steps(), $done, time() );
		if ( ! empty( $ran ) ) {
			update_option( self::OPTION, $done, false );
		}
		return $ran;
	}

	/**
	 * Apply pending steps. A failing step stops the run so later steps never
	 * run on top of it; it is tried again on the next load. Pure apart from steps.
	 *
	 * @param array<string,callable> $steps Steps.
	 * @param array<string,int>      $done  Id => time already run.
	 * @param int                    $now   Time.
	 * @return array{0:string[],1:array<string,int>}
	 */
	public static function apply( array $steps, array $done, $now ) {
		$ran = array();
		foreach ( $steps as $id => $step ) {
			if ( isset( $done[ $id ] ) ) {
				continue;
			}
			try {
				if ( false === call_user_func( $step ) ) {
					break;
				}
			} catch ( \Throwable $e ) {
				break;
			}
			$done[ $id ] = (int) $now;
			$ran[]       = $id;
		}
		return array( $ran, $done );
	}

	/**
	 * 0.3.0: create the profile with defaults if it is missing.
	 *
	 * @return bool
	 */
	public static function create_profile() {
		if ( false === get_option( Profile\Profile::OPTION, false ) ) {
			add_option( Profile\Profile::OPTION, Profile\Schema::defaults(), '', true );
		}
		return true;
	}
}
