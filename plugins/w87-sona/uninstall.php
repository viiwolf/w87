<?php
/**
 * Removes Sona's own settings. The media converter's settings, conversion
 * records and WebP/WebM files are left in place: they are shared with the
 * standalone W87 WebP&M Converter and may still be in use.
 *
 * @package W87_Sona
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'w87_sona_settings' );
delete_option( 'w87_sona_converter_resync' );
