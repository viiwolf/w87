<?php
/**
 * Removes W87 Core data when the plugin is deleted from the Plugins screen.
 *
 * @package W87Core
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'w87_core_settings' );
delete_option( 'w87_core_version' );
delete_option( 'w87_core_previous_version' );
delete_metadata( 'user', 0, 'w87_core_classic_dashboard', '', true );
