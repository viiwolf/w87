<?php
/**
 * Design system styles and scripts.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the shared W87 design system. Only W87 Core screens load it, so other
 * admin screens and the front-end theme are not affected.
 */
final class Assets {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'register' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register handles that W87 products may depend on.
	 *
	 * @return void
	 */
	public function register() {
		$url = W87_CORE_URL . 'assets/';
		wp_register_style( 'w87-core-tokens', $url . 'css/tokens.css', array(), W87_CORE_VERSION );
		wp_register_style( 'w87-core-components', $url . 'css/components.css', array( 'w87-core-tokens' ), W87_CORE_VERSION );
		wp_register_style( 'w87-core-command-center', $url . 'css/command-center.css', array( 'w87-core-components' ), W87_CORE_VERSION );
		wp_register_script( 'w87-core-command-center', $url . 'js/command-center.js', array(), W87_CORE_VERSION, true );
		wp_register_style( 'w87-core-client-center', $url . 'css/client-center.css', array( 'w87-core-tokens' ), W87_CORE_VERSION );
	}

	/**
	 * Whether the current screen belongs to W87 Core.
	 *
	 * @return bool
	 */
	public static function is_core_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && false !== strpos( (string) $screen->id, 'w87-core' );
	}

	/**
	 * Load the assets on W87 Core screens.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! self::is_core_screen() ) {
			return;
		}
		wp_enqueue_style( 'w87-core-command-center' );
		if ( ClientCenter::guided( Plugin::instance()->profile() ) ) {
			wp_enqueue_style( 'w87-core-client-center' );
		}
		wp_enqueue_script( 'w87-core-command-center' );
		wp_add_inline_script(
			'w87-core-command-center',
			'window.w87Core = ' . wp_json_encode(
				array(
					'restUrl' => esc_url_raw( rest_url( Rest::NS . '/overview' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
				)
			) . ';',
			'before'
		);
	}
}
