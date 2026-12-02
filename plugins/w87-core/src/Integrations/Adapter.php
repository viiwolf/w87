<?php
/**
 * Integration adapter contract.
 *
 * @package W87Core
 */

namespace W87\Core\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Connects W87 to another plugin or theme (WooCommerce, Avada, a booking plugin).
 * The same shape Lumi 1.0.1 uses for its adapters, so Lumi can move onto it later.
 *
 * An adapter must never change the other product's data on load. boot() only
 * runs when the adapter is available and enabled.
 */
interface Adapter {

	/**
	 * Stable id, such as "woocommerce".
	 *
	 * @return string
	 */
	public function id();

	/**
	 * Display name.
	 *
	 * @return string
	 */
	public function label();

	/**
	 * Group: commerce, theme, booking, events, media or other.
	 *
	 * @return string
	 */
	public function type();

	/**
	 * Whether the other product is present and running.
	 *
	 * @return bool
	 */
	public function is_available();

	/**
	 * Add hooks. Called once, only when available and enabled.
	 *
	 * @return void
	 */
	public function boot();

	/**
	 * Health facts for diagnostics.
	 *
	 * @return array{state:string,message:string,version:string}
	 */
	public function health();
}
