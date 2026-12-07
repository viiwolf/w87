<?php
/**
 * Forj site tools in W87 Core: whole-site packages, backups with undo,
 * connected sites and the site release review. Merged from the W87 Forj
 * plugin 0.1.0, which this replaces. While that plugin is still active,
 * Core leaves these tools to it and asks for it to be turned off.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'W87_FORJ_VERSION' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Forj site tools are now part of W87 Core. Deactivate the separate W87 Forj plugin: your packages, backups and connected sites carry over.', 'w87-core' ) . '</p></div>';
		}
	);
	return;
}

define( 'W87_CORE_FORJ_SITE', true );

foreach ( array( 'store', 'sql', 'checks', 'remote', 'job', 'rest', 'admin' ) as $w87_core_forj_part ) {
	require_once __DIR__ . '/class-w87-forj-' . $w87_core_forj_part . '.php';
}

W87_Forj_Rest::hooks();
if ( is_admin() ) {
	W87_Forj_Admin::hooks();
}
