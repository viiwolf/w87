<?php
/**
 * The built-in Command Center modules.
 *
 * @package W87Core
 */

namespace W87\Core\Modules\Builtin;

use W87\Core\Modules\CallbackModule;
use W87\Core\Permissions;
use W87\Core\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the built-in modules. They use the same registry as W87 products.
 */
final class Catalog {

	/**
	 * Built-in modules.
	 *
	 * @param Plugin $plugin Plugin.
	 * @return CallbackModule[]
	 */
	public static function modules( Plugin $plugin ) {
		$cards  = new Cards( $plugin );
		$both   = array( Permissions::STUDIO, Permissions::CLIENT );
		$studio = array( Permissions::STUDIO );
		$client = array( Permissions::CLIENT );
		$access = Permissions::CAP_ACCESS;
		$sees   = Permissions::CAP_STUDIO;

		$defs = array(
			array( 'overview', __( 'Overview', 'w87-core' ), $access, $both, 'main', 10, 'overview' ),
			array( 'products', __( 'W87 Modules', 'w87-core' ), $sees, $studio, 'main', 20, 'products' ),
			array( 'my-drafts', __( 'Your drafts', 'w87-core' ), 'edit_posts', $client, 'main', 20, 'my_drafts' ),
			array( 'performance', __( 'Site Performance', 'w87-core' ), $sees, $studio, 'main', 30, 'performance' ),
			array( 'system', __( 'System Diagnostics', 'w87-core' ), $sees, $studio, 'main', 40, 'system' ),
			array( 'integrations', __( 'Integrations', 'w87-core' ), $sees, $studio, 'main', 45, 'integrations' ),
			array( 'updates', __( 'Updates and Site Health', 'w87-core' ), $sees, $studio, 'main', 50, 'updates' ),
			array( 'quick-actions', __( 'Quick Actions', 'w87-core' ), $access, $both, 'side', 10, 'quick_actions' ),
			array( 'recent-activity', __( 'Recent Activity', 'w87-core' ), 'edit_posts', $both, 'side', 20, 'recent_activity' ),
			array( 'support', __( 'Need help or support?', 'w87-core' ), $access, $both, 'side', 90, 'support' ),
		);

		$modules = array();
		foreach ( $defs as $def ) {
			$modules[] = new CallbackModule(
				array(
					'id'          => $def[0],
					'label'       => $def[1],
					'capability'  => $def[2],
					'experiences' => $def[3],
					'area'        => $def[4],
					'priority'    => $def[5],
					'render'      => array( $cards, $def[6] ),
				)
			);
		}
		return $modules;
	}
}
