<?php
/**
 * Integration adapter contract.
 *
 * An adapter connects Lumi to a theme or plugin. It is only booted when the
 * site owner enabled it AND the integration is present. When disabled, the
 * integration's native behaviour is left untouched.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

interface W87_Lumi_Adapter {

	/** Short machine id, e.g. 'avada'. */
	public function id();

	/** Human label for the admin. */
	public function label();

	/** Is the theme/plugin this adapter targets installed and active? */
	public function is_available();

	/** Has the site owner switched this adapter on? */
	public function is_enabled();

	/** Register hooks. Called once on plugins_loaded when enabled and available. */
	public function boot();

	/**
	 * Front-end config for the viewer:
	 *   'selectors' => CSS selectors Lumi should open,
	 *   'exclude'   => CSS selectors Lumi must leave alone (adapter disabled),
	 *   'proxies'   => (optional) containers whose first link opens when any
	 *                  part of the container is clicked (e.g. zoom overlays).
	 *
	 * @param bool $enabled Whether the adapter is enabled and available.
	 * @return array
	 */
	public function frontend_config( $enabled );
}
