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
	 * Integration registry, built on first use.
	 *
	 * @var Integrations\Registry|null
	 */
	private $integrations = null;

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

		$this->services['settings']     = new Settings();
		$this->services['permissions']  = new Permissions();
		$this->services['products']     = new Products();
		$this->services['stats']        = new Stats();
		$this->services['system_info']  = new SystemInfo();
		$this->services['redirects']    = new Redirects( $this->settings(), $this->permissions() );
		$this->services['rest']         = new Rest( $this );
		$this->services['profile_data'] = new Profile\Profile();
		$this->services['tokens']       = new Tokens( $this->profile() );
		$this->services['jobs']         = new Jobs();
		$this->services['medi_folders'] = new Medi\Folders();
		$this->services['medi_library'] = new Medi\Library();
		$this->services['medi_lists']   = new Medi\Playlists( $this->services['medi_folders'] );
		$this->services['medi_gals']    = new Medi\Galleries( $this->services['medi_folders'] );
		$this->services['medi_rest']    = new Medi\Rest( $this->services['medi_folders'], $this->services['medi_library'], $this->services['medi_lists'], $this->services['medi_gals'] );
		$this->services['workspace']    = new Workspace();
		$this->services['public_stat']  = new PublicStatus();
		$this->services['seo']          = new Seo();
		$this->services['client_cc']    = new ClientCenter();
		$this->services['report_hub']   = new Reporting\Hub();
		$this->services['reporter']     = new Reporting\Reporter( $this->stats(), $this->services['report_hub'] );
		$this->services['fleet_hub']    = new Fleet\Releases( $this->services['report_hub'] );
		$this->services['fleet_site']   = new Fleet\Client( $this->services['reporter'], $this->services['fleet_hub'], $this->services['report_hub'] );
		$this->services['noto_brands']  = new Noto\Brands( $this->profile() );
		$this->services['tema_preview'] = new Tema\Preview();

		$this->settings()->hooks();
		$this->permissions()->hooks();
		$this->products()->hooks();
		$this->services['redirects']->hooks();
		$this->services['rest']->hooks();
		$this->services['tokens']->hooks();
		$this->services['jobs']->hooks();
		$this->services['public_stat']->hooks();
		$this->services['seo']->hooks();
		$this->services['client_cc']->hooks();
		$this->services['medi_folders']->hooks();
		$this->services['medi_lists']->hooks();
		$this->services['medi_gals']->hooks();
		$this->services['medi_rest']->hooks();
		$this->services['workspace']->hooks();
		$this->services['report_hub']->hooks();
		$this->services['reporter']->hooks();
		$this->services['fleet_hub']->hooks();
		$this->services['fleet_site']->hooks();
		$this->services['tema_preview']->hooks();
		Tema\Recovery::hooks();
		Tema\Kits::hooks();
		add_action( 'init', array( $this, 'boot_integrations' ), 5 );

		Shell::load();

		if ( is_admin() ) {
			$this->services['assets']         = new Assets();
			$this->services['command_center'] = new Admin\CommandCenter( $this );
			$this->services['workspace_ui']   = new Admin\WorkspaceScreens( $this );
			$this->services['settings_page']  = new Admin\SettingsPage( $this );
			$this->services['profile']        = new Admin\Profile( $this );
			$this->services['profile_tools']  = new Admin\ProfileTools( $this );
			$this->services['media_gallery']  = new Admin\MediaGallery( $this );
			$this->services['noto']           = new Admin\Noto( $this, $this->services['noto_brands'] );
			$this->services['tema']           = new Admin\Tema( $this, $this->services['noto_brands'] );
			$this->services['forj']           = new Admin\Forj( $this );
			$this->services['assets']->hooks();
			$this->services['command_center']->hooks();
			$this->services['workspace_ui']->hooks();
			$this->services['settings_page']->hooks();
			$this->services['profile']->hooks();
			$this->services['profile_tools']->hooks();
			$this->services['media_gallery']->hooks();
			$this->services['noto']->hooks();
			$this->services['forj']->hooks();
			$this->services['tema']->hooks();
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
	 * Studio workspace: sites, projects and tasks.
	 *
	 * @return Workspace
	 */
	public function workspace() {
		return $this->services['workspace'];
	}

	/**
	 * Site Reporting, hub side.
	 *
	 * @return Reporting\Hub
	 */
	public function report_hub() {
		return $this->services['report_hub'];
	}

	/**
	 * Site Reporting, site side.
	 *
	 * @return Reporting\Reporter
	 */
	public function reporter() {
		return $this->services['reporter'];
	}

	/**
	 * Fleet releases (hub side).
	 *
	 * @return Fleet\Releases
	 */
	public function fleet_hub() {
		return $this->services['fleet_hub'];
	}

	/**
	 * Fleet updates (site side).
	 *
	 * @return Fleet\Client
	 */
	public function fleet_site() {
		return $this->services['fleet_site'];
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
	 * Noto brands.
	 *
	 * @return Noto\Brands
	 */
	public function noto_brands() {
		return $this->services['noto_brands'];
	}

	/**
	 * Site profile service.
	 *
	 * @return Profile\Profile
	 */
	public function profile() {
		return $this->services['profile_data'];
	}

	/**
	 * Design tokens service.
	 *
	 * @return Tokens
	 */
	public function tokens() {
		return $this->services['tokens'];
	}

	/**
	 * Background jobs service.
	 *
	 * @return Jobs
	 */
	public function jobs() {
		return $this->services['jobs'];
	}

	/**
	 * Integration registry. Built-in detection adapters are added first, then
	 * other plugins register theirs on the w87_core_register_integrations action.
	 *
	 * @return Integrations\Registry
	 */
	public function integrations() {
		if ( null === $this->integrations ) {
			$this->integrations = new Integrations\Registry();
			foreach ( Integrations\Registry::builtins() as $adapter ) {
				$this->integrations->register( $adapter );
			}
			/**
			 * Register integration adapters.
			 *
			 * @param Integrations\Registry $registry The registry.
			 */
			do_action( 'w87_core_register_integrations', $this->integrations );
		}
		return $this->integrations;
	}

	/**
	 * Boot enabled integrations on init, after themes and plugins have loaded.
	 *
	 * @return void
	 */
	public function boot_integrations() {
		$enabled = $this->profile()->value( 'integrations', array() );
		$this->integrations()->boot( is_array( $enabled ) ? $enabled : array() );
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
