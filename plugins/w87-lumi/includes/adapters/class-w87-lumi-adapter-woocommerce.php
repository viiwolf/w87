<?php
/**
 * WooCommerce adapter.
 *
 * Opt-in. When on, the single-product gallery opens in Lumi instead of
 * WooCommerce's PhotoSwipe lightbox. Only the gallery *lightbox* theme support
 * is removed; the product gallery slider and hover zoom keep working.
 *
 * When off, Lumi never touches product gallery links.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Adapter_WooCommerce implements W87_Lumi_Adapter {

	const SELECTORS = '.woocommerce-product-gallery__image a';

	public function id() {
		return 'woocommerce';
	}

	public function label() {
		return 'WooCommerce';
	}

	public function is_available() {
		return class_exists( 'WooCommerce' );
	}

	public function is_enabled() {
		return (bool) W87_Lumi_Settings::get( 'enabled' ) && (bool) W87_Lumi_Settings::get( 'woo_gallery' );
	}

	public function boot() {
		// Late, so it runs after themes that add the support.
		add_action( 'after_setup_theme', array( $this, 'remove_photoswipe' ), 100 );
		add_action( 'wp', array( $this, 'remove_photoswipe' ), 1 );
	}

	public function remove_photoswipe() {
		remove_theme_support( 'wc-product-gallery-lightbox' );
	}

	public function frontend_config( $enabled ) {
		// WooCommerce's hover zoom lays an <img class="zoomImg"> over the photo,
		// outside the link, so clicks land on it. "proxies" maps a click anywhere
		// in a gallery slide to that slide's link.
		return $enabled
			? array( 'selectors' => array( self::SELECTORS ), 'exclude' => array(), 'proxies' => array( '.woocommerce-product-gallery__image' ) )
			: array( 'selectors' => array(), 'exclude' => array( '.woocommerce-product-gallery' ), 'proxies' => array() );
	}

	public function version() {
		return defined( 'WC_VERSION' ) ? WC_VERSION : '';
	}
}
