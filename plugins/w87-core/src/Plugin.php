<?php
/**
 * Main plugin container.
 *
 * @package W87Core
 */

namespace W87\Core;

use W87\Core\Modules\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the services once and wires their hooks.
 */
final class Plugin {

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Services.
	 *
	 * @var array<string,object>
	 */
	private $services = array();

	/**
	 * Module registry, built on first use.
	 *
	 * @var Registry|null
	 */
	private $registry = null;

	/**
	 * Instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Start the plugin on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		$plugin = self::instance();
		if ( ! empty( $plugin->services ) ) {
			return;
		}
		$plugin->start();
	}

	/**
	 * Build services and register hooks.
	 *
	 * @return void
	 */
	private function start() {
		Installer::maybe_upgrade();

		$this->services['settings']    = new Settings();
		$this->services['permissions'] = new Permissions();
		$this->services['products']    = new Products();
		$this->services['stats']       = new Stats();
		$this->services['system_info'] = new SystemInfo();
		$this->services['redirects']   = new Redirects( $this->settings(), $this->permissions() );
		$this->services['rest']        = new Rest( $this );

		$this->settings()->hooks();
		$this->permissions()->hooks();
		$this->products()->hooks();
		$this->services['redirects']->hooks();
		$this->services['rest']->hooks();

		if ( is_admin() ) {
			$this->services['assets']         = new Assets();
			$this->services['command_center'] = new Admin\CommandCenter( $this );
			$this->services['settings_page']  = new Admin\SettingsPage( $this );
			$this->services['profile']        = new Admin\Profile( $this );
			$this->services['assets']->hooks();
			$this->services['command_center']->hooks();
			$this->services['settings_page']->hooks();
			$this->services['profile']->hooks();
		}

		/**
		 * Fires after W87 Core has started.
		 *
		 * @param Plugin $plugin The plugin.
		 */
		do_action( 'w87_core_loaded', $this );
	}

	/**
	 * Settings service.
	 *
	 * @return Settings
	 */
	public function settings() {
		return $this->services['settings'];
	}

	/**
	 * Permissions service.
	 *
	 * @return Permissions
	 */
	public function permissions() {
		return $this->services['permissions'];
	}

	/**
	 * Products service.
	 *
	 * @return Products
	 */
	public function products() {
		return $this->services['products'];
	}

	/**
	 * Stats service.
	 *
	 * @return Stats
	 */
	public function stats() {
		return $this->services['stats'];
	}

	/**
	 * System info service.
	 *
	 * @return SystemInfo
	 */
	public function system_info() {
		return $this->services['system_info'];
	}

	/**
	 * Module registry. Built-in modules are added first, then other plugins
	 * register theirs on the w87_core_register_modules action.
	 *
	 * @return Registry
	 */
	public function registry() {
		if ( null === $this->registry ) {
			$this->registry = new Registry();
			foreach ( Modules\Builtin\Catalog::modules( $this ) as $module ) {
				$this->registry->register( $module );
			}
			/**
			 * Register Command Center modules.
			 *
			 * @param Registry $registry The registry.
			 */
			do_action( 'w87_core_register_modules', $this->registry );
		}
		return $this->registry;
	}
}
