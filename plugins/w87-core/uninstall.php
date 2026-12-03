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
delete_option( 'w87_profile' );
delete_option( 'w87_profile_checkpoint' );
delete_option( 'w87_core_jobs' );
delete_option( 'w87_core_migrations' );
delete_transient( 'w87_core_jobs_lock' );
wp_clear_scheduled_hook( 'w87_core_run_jobs' );
delete_option( 'w87_core_reporting' );
wp_clear_scheduled_hook( 'w87_core_send_report' );
