<?php
/**
 * Plugin Name:       W87 Lumi
 * Plugin URI:        https://wolf1987.com
 * Description:       Visual media engine for WordPress: one viewer for images, video and mixed galleries, with Studio and Minimal modes, page rules and optional Avada and WooCommerce adapters.
 * Version:           1.1.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       w87-lumi
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

define( 'W87_LUMI_VERSION', '1.1.3' );
define( 'W87_LUMI_FILE', __FILE__ );
define( 'W87_LUMI_PATH', plugin_dir_path( __FILE__ ) );
define( 'W87_LUMI_URL', plugin_dir_url( __FILE__ ) );

require_once W87_LUMI_PATH . 'kit/kit.php';
require_once W87_LUMI_PATH . 'includes/class-w87-lumi-settings.php';
require_once W87_LUMI_PATH . 'includes/class-w87-lumi-rules.php';
require_once W87_LUMI_PATH . 'includes/class-w87-lumi-frontend.php';
require_once W87_LUMI_PATH . 'includes/class-w87-lumi-shortcode.php';
require_once W87_LUMI_PATH . 'includes/class-w87-lumi-block.php';
require_once W87_LUMI_PATH . 'includes/class-w87-lumi-migration.php';
require_once W87_LUMI_PATH . 'includes/adapters/interface-w87-lumi-adapter.php';
require_once W87_LUMI_PATH . 'includes/adapters/class-w87-lumi-adapter-avada.php';
require_once W87_LUMI_PATH . 'includes/adapters/class-w87-lumi-adapter-woocommerce.php';

if ( is_admin() ) {
	require_once W87_LUMI_PATH . 'includes/admin/class-w87-lumi-admin.php';
}

/**
 * Main plugin bootstrap.
 */
final class W87_Lumi {

	/** @var W87_Lumi|null */
	private static $instance = null;

	/** @var W87_Lumi_Adapter[] */
	private $adapters = array();

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		W87_Lumi_Migration::init();

		/**
		 * Filter the integration adapters. Each must implement W87_Lumi_Adapter.
		 */
		$adapters = apply_filters(
			'w87_lumi_adapters',
			array(
				new W87_Lumi_Adapter_Avada(),
				new W87_Lumi_Adapter_WooCommerce(),
			)
		);
		foreach ( $adapters as $adapter ) {
			if ( $adapter instanceof W87_Lumi_Adapter ) {
				$this->adapters[ $adapter->id() ] = $adapter;
				if ( $adapter->is_enabled() && $adapter->is_available() ) {
					$adapter->boot();
				}
			}
		}

		W87_Lumi_Frontend::init( $this );
		W87_Lumi_Shortcode::init();
		W87_Lumi_Block::init();

		if ( is_admin() ) {
			W87_Lumi_Admin::init( $this );
		}

		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'w87-lumi', false, dirname( plugin_basename( W87_LUMI_FILE ) ) . '/languages' );
	}

	/**
	 * @return W87_Lumi_Adapter[]
	 */
	public function adapters() {
		return $this->adapters;
	}

	/**
	 * Logo URL. $size: 240 or 480 px wide.
	 */
	public static function logo_url( $size = 480 ) {
		$size = 240 === (int) $size ? 240 : 480;
		return W87_LUMI_URL . 'assets/img/w87-logo-' . $size . '.webp';
	}
}

add_action( 'plugins_loaded', array( 'W87_Lumi', 'instance' ), 5 );
register_activation_hook( __FILE__, array( 'W87_Lumi_Migration', 'on_activate' ) );
