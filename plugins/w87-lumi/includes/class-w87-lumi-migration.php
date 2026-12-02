<?php
/**
 * Migration from the earlier lightbox plugin (1.x, before the W87 name) and coexistence. Its
 * identifiers below are kept only to find and import that plugin's data.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Migration {

	const OLD_PLUGIN = 'wolfshark-lightbox/wolfshark-lightbox.php';
	const OLD_OPTION = 'wsl_settings';

	public static function init() {
		// Never let both viewers run: the old plugin offers this filter.
		add_filter( 'wolfshark_lightbox_load', '__return_false', 99 );
	}

	/**
	 * First activation: import the earlier lightbox plugin's settings when present.
	 */
	public static function on_activate() {
		if ( false !== get_option( W87_Lumi_Settings::OPTION, false ) ) {
			return;
		}
		$old = get_option( self::OLD_OPTION, false );
		if ( ! is_array( $old ) && self::old_plugin_active() ) {
			// Old plugin running on its defaults (settings never saved): carry
			// those over, so e.g. its Avada takeover stays on after the switch.
			$old = class_exists( 'Wolfshark_Lightbox' ) && method_exists( 'Wolfshark_Lightbox', 'defaults' )
				? Wolfshark_Lightbox::defaults()
				: array( 'replace_avada' => 1, 'auto_images' => 1, 'show_title' => 1, 'show_caption' => 1 );
		}
		if ( ! is_array( $old ) ) {
			add_option( W87_Lumi_Settings::OPTION, W87_Lumi_Settings::defaults() );
			return;
		}

		$map = array(
			'enabled'        => 'enabled',
			'loop'           => 'loop',
			'zoom'           => 'zoom',
			'history'        => 'history',
			'close_backdrop' => 'close_backdrop',
			'auto_images'    => 'auto_images',
			'backdrop_blur'  => 'backdrop_blur',
			'accent_color'   => 'accent_color',
			'radius'         => 'radius',
			'replace_avada'  => 'avada_replace',
		);
		$new = array();
		foreach ( $map as $from => $to ) {
			if ( isset( $old[ $from ] ) ) {
				$new[ $to ] = $old[ $from ];
			}
		}
		if ( isset( $old['backdrop_opacity'] ) ) {
			$new['backdrop_opacity'] = max( 40, (int) $old['backdrop_opacity'] );
		}
		$captions        = ! empty( $old['show_title'] ) || ! empty( $old['show_caption'] );
		$new['captions'] = $captions ? 1 : 0;

		W87_Lumi_Settings::replace_all( $new );
		update_option( 'w87_lumi_migrated_from', 'wolfshark-lightbox', false );
	}

	public static function old_plugin_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( self::OLD_PLUGIN );
	}
}
