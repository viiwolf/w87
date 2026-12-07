<?php
/**
 * Taso plugin bootstrap.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the first Taso foundation into WordPress.
 */
final class Plugin {

	/**
	 * Register the initial services.
	 *
	 * @return void
	 */
	public static function boot() {
		$post_types = new PostTypes();
		$post_types->hooks();
		add_action( 'init', array( $post_types, 'register' ) );
		add_action( 'init', array( $post_types, 'register_meta' ), 20 );
		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		}
	}

	/**
	 * Add the Taso workspace entry.
	 *
	 * @return void
	 */
	public static function admin_menu() {
		add_menu_page(
			__( 'W87 Taso', 'w87-taso' ),
			__( 'W87 Taso', 'w87-taso' ),
			'manage_options',
			'w87-taso',
			array( __CLASS__, 'render_dashboard' ),
			'dashicons-calendar-alt',
			58
		);

	}

	/**
	 * Show the current build stage and the intended booking flow.
	 *
	 * @return void
	 */
	public static function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'W87 Taso', 'w87-taso' ); ?></h1>
			<p><?php esc_html_e( 'Booking, scheduling and reservations for WordPress.', 'w87-taso' ); ?></p>
			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'Foundation build', 'w87-taso' ); ?></strong> — <?php esc_html_e( 'Set up services, practitioners, and group events here. Public availability, booking confirmation, and payment flows are still being built.', 'w87-taso' ); ?></p>
			</div>
			<h2><?php esc_html_e( 'The Solace booking journey', 'w87-taso' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Choose a service or group experience.', 'w87-taso' ); ?></li>
				<li><?php esc_html_e( 'Choose a practitioner, date, and available time for an appointment, or a class session.', 'w87-taso' ); ?></li>
				<li><?php esc_html_e( 'Confirm the booking and send the customer the next steps.', 'w87-taso' ); ?></li>
			</ol>
			<p><?php esc_html_e( 'Taso keeps booking records in its own private table. WooCommerce is the planned payment bridge so a site can keep its existing checkout, coupons, and gift-card workflow.', 'w87-taso' ); ?></p>
		</div>
		<?php
	}
}
