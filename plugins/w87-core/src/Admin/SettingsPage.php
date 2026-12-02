<?php
/**
 * W87 Core settings screen.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\Redirects;
use W87\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Studio-only settings, saved through the WordPress Settings API (nonce and
 * manage_options check handled by options.php).
 */
final class SettingsPage {

	const SLUG = 'w87-core-settings';

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 10 );
	}

	/**
	 * Submenu.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Core Settings', 'w87-core' ), __( 'Settings', 'w87-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change W87 Core settings.', 'w87-core' ), 403 );
		}
		CommandCenter::template(
			'settings',
			array(
				'settings' => $this->plugin->settings()->all(),
				'killed'   => Redirects::killed(),
				'option'   => Settings::OPTION,
				'group'    => Settings::GROUP,
				'user'     => wp_get_current_user(),
			)
		);
	}
}
