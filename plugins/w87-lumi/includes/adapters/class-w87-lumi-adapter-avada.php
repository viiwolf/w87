<?php
/**
 * Avada adapter.
 *
 * Opt-in. When on, links Avada marks for its iLightBox lightbox (galleries,
 * image frames, rollovers, portfolio, carousels, post images) open in Lumi.
 * Avada keeps rendering its markup unchanged; Lumi only takes over the opening,
 * in the capture phase, before iLightBox sees the click or tap. Avada's own
 * scripts are not removed because several Avada modules call iLightBox
 * directly. Avada's URL-hash deep linking is switched off so the two viewers
 * never open together.
 *
 * When off, Lumi never touches Avada lightbox links (even with "open linked
 * images" on), so Avada behaves exactly as without Lumi.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Adapter_Avada implements W87_Lumi_Adapter {

	const SELECTORS = 'a[data-rel^="iLightbox"],a[rel^="iLightbox"],a[data-rel^="prettyPhoto"],a[rel^="prettyPhoto"],a.fusion-lightbox,a.lightbox-link,a.fusion-lightbox-link,a#lightbox-link';

	public function id() {
		return 'avada';
	}

	public function label() {
		return 'Avada';
	}

	public function is_available() {
		if ( defined( 'AVADA_VERSION' ) || class_exists( 'FusionBuilder' ) || function_exists( 'fusion_library' ) ) {
			return true;
		}
		$theme = wp_get_theme();
		return 'Avada' === $theme->get_template() || 'Avada' === $theme->get( 'Name' );
	}

	public function is_enabled() {
		return (bool) W87_Lumi_Settings::get( 'enabled' ) && (bool) W87_Lumi_Settings::get( 'avada_replace' );
	}

	public function boot() {
		add_filter( 'avada_setting_get_lightbox_deeplinking', array( $this, 'zero' ) );
	}

	public function zero() {
		return '0';
	}

	public function frontend_config( $enabled ) {
		return $enabled
			? array( 'selectors' => array( self::SELECTORS ), 'exclude' => array() )
			: array( 'selectors' => array(), 'exclude' => array( self::SELECTORS ) );
	}

	public function version() {
		if ( defined( 'AVADA_VERSION' ) ) {
			return AVADA_VERSION;
		}
		$theme = wp_get_theme( 'Avada' );
		return $theme->exists() ? $theme->get( 'Version' ) : '';
	}
}
