<?php
/**
 * Admin design-system assets.
 *
 * @package W87\Lumi\Kit
 */

namespace W87\Lumi\Kit\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the Kit stylesheet and script for one product screen.
 */
final class Assets {

	/**
	 * Enqueue the Kit assets under product-prefixed handles, so two products
	 * never share a handle even when they carry different Kit versions.
	 *
	 * @param string $prefix  Handle prefix, e.g. 'w87-lumi'.
	 * @param string $version Version for cache busting (use the product's version).
	 * @return array Handles: array( 'style' => ..., 'script' => ... ).
	 */
	public static function enqueue( $prefix, $version ) {
		$root   = dirname( __DIR__, 2 ) . '/kit.php';
		$style  = $prefix . '-kit';
		$script = $prefix . '-kit';
		wp_enqueue_style( $style, plugins_url( 'assets/kit-admin.css', $root ), array(), $version );
		wp_enqueue_script( $script, plugins_url( 'assets/kit-admin.js', $root ), array(), $version, true );
		return array(
			'style'  => $style,
			'script' => $script,
		);
	}
}
