<?php
/**
 * W87 Lumi uninstall: remove settings unless "Keep settings" is on.
 *
 * @package W87_Lumi
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$w87_lumi_settings = get_option( 'w87_lumi_settings', array() );
if ( is_array( $w87_lumi_settings ) && ! empty( $w87_lumi_settings['keep_data'] ) ) {
	return;
}
delete_option( 'w87_lumi_settings' );
delete_option( 'w87_lumi_migrated_from' );
