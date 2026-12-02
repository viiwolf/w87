<?php
/**
 * Settings, on/off switches and the settings screen.
 *
 * Ways to turn the admin theme off, from gentlest to strongest:
 *   1. Add ?w87cc=off to any admin URL. Only your browser sees the native admin
 *      until you visit ?w87cc=on. Nothing is saved.
 *   2. Settings > Admin Theme > Mode: Off.
 *   3. define( 'W87CC_DISABLE', true ); in wp-config.php.
 *   4. Deactivate the plugin.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Default settings. Every brand string can be changed, so the same plugin can
 * be shipped to other sites with a different identity.
 *
 * @return array
 */
function w87cc_defaults() {
	return array(
		'mode'         => defined( 'W87CC_DEFAULT_MODE' ) ? W87CC_DEFAULT_MODE : 'on',
		'landing'      => 1,
		'hide_toolbar' => 1,
		'list_enhance' => 1,
		'seo_column'   => 1,
		'brand_name'   => 'WOLF1987',
		'brand_sub'    => 'Command Center',
		'logo_id'      => 0,
		'site_label'   => 'WOLF1987 WordPress site',
		'promo_title'  => 'WOLF1987',
		'promo_sub'    => 'Web & Graphic Design',
		'promo_text'   => 'Websites. Brands. Visuals. Built to Perform.',
		'promo_label'  => 'View Portfolio',
		'promo_url'    => home_url( '/portfolio/' ),
		'support_url'  => home_url( '/contact/' ),
		'footer_left'  => '© {year} WOLF1987. Web Design & Graphic Design. All rights reserved.',
		'footer_right' => 'Strength. Resilience. Purpose.',
	);
}

/**
 * Read one setting.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function w87cc_get( $key ) {
	static $settings = null;
	if ( null === $settings ) {
		$saved    = get_option( 'w87cc_settings', array() );
		$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), w87cc_defaults() );
	}
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * The per-browser switch from the URL, if any: off, on or preview.
 *
 * @return string
 */
function w87cc_url_switch() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only switch.
	$value = isset( $_GET['w87cc'] ) ? sanitize_key( wp_unslash( $_GET['w87cc'] ) ) : '';
	return in_array( $value, array( 'off', 'on', 'preview' ), true ) ? $value : '';
}

/**
 * Remember the URL switch in a session cookie so it survives navigation.
 */
function w87cc_store_switch() {
	if ( ! is_admin() || headers_sent() ) {
		return;
	}
	$switch = w87cc_url_switch();
	if ( ! $switch ) {
		return;
	}
	$path   = defined( 'ADMIN_COOKIE_PATH' ) ? ADMIN_COOKIE_PATH : '/';
	$secure = is_ssl();
	if ( 'off' === $switch ) {
		setcookie( 'w87cc_off', '1', 0, $path, COOKIE_DOMAIN, $secure, true );
		$_COOKIE['w87cc_off'] = '1';
	} elseif ( 'preview' === $switch ) {
		setcookie( 'w87cc_off', '', time() - 3600, $path, COOKIE_DOMAIN, $secure, true );
		setcookie( 'w87cc_preview', '1', 0, $path, COOKIE_DOMAIN, $secure, true );
		unset( $_COOKIE['w87cc_off'] );
		$_COOKIE['w87cc_preview'] = '1';
	} else {
		setcookie( 'w87cc_off', '', time() - 3600, $path, COOKIE_DOMAIN, $secure, true );
		setcookie( 'w87cc_preview', '', time() - 3600, $path, COOKIE_DOMAIN, $secure, true );
		unset( $_COOKIE['w87cc_off'], $_COOKIE['w87cc_preview'] );
	}
}
add_action( 'plugins_loaded', 'w87cc_store_switch', 1 );

/**
 * Is the admin theme active for this request?
 *
 * @return bool
 */
function w87cc_enabled() {
	static $on = null;
	if ( null !== $on ) {
		return $on;
	}

	$switch = w87cc_url_switch();
	$mode   = w87cc_get( 'mode' );

	if ( defined( 'W87CC_DISABLE' ) && W87CC_DISABLE ) {
		$on = false;
	} elseif ( 'off' === $switch || ( '' === $switch && ! empty( $_COOKIE['w87cc_off'] ) ) ) {
		$on = false;
	} elseif ( 'off' === $mode ) {
		$on = false;
	} elseif ( 'preview' === $mode ) {
		$on = 'preview' === $switch || ( '' === $switch && ! empty( $_COOKIE['w87cc_preview'] ) );
	} else {
		$on = true;
	}

	$on = (bool) apply_filters( 'w87cc_enabled', $on );
	return $on;
}

/**
 * Register the option.
 */
function w87cc_register_setting() {
	register_setting(
		'w87cc_settings',
		'w87cc_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'w87cc_sanitize',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'w87cc_register_setting' );

/**
 * Sanitize the settings form.
 *
 * @param array $input Raw input.
 * @return array
 */
function w87cc_sanitize( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$defaults = w87cc_defaults();
	$out      = array();

	$out['mode'] = isset( $input['mode'] ) && in_array( $input['mode'], array( 'on', 'preview', 'off' ), true ) ? $input['mode'] : 'on';
	foreach ( array( 'landing', 'hide_toolbar', 'list_enhance', 'seo_column' ) as $flag ) {
		$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
	}
	$out['logo_id'] = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : 0;
	foreach ( array( 'promo_url', 'support_url' ) as $url ) {
		$out[ $url ] = isset( $input[ $url ] ) ? esc_url_raw( $input[ $url ] ) : $defaults[ $url ];
	}
	foreach ( array( 'brand_name', 'brand_sub', 'site_label', 'promo_title', 'promo_sub', 'promo_text', 'promo_label', 'footer_left', 'footer_right' ) as $text ) {
		$out[ $text ] = isset( $input[ $text ] ) ? sanitize_text_field( $input[ $text ] ) : $defaults[ $text ];
	}
	return $out;
}

/**
 * Settings > Admin Theme. Always registered, even while the theme is off, so it
 * can be switched back on.
 */
function w87cc_settings_menu() {
	add_options_page(
		__( 'Admin Theme', 'w87-command-center' ),
		__( 'Admin Theme', 'w87-command-center' ),
		'manage_options',
		'w87cc-settings',
		'w87cc_render_settings'
	);
}
add_action( 'admin_menu', 'w87cc_settings_menu' );

/**
 * Plugin row shortcut.
 *
 * @param array $links Action links.
 * @return array
 */
function w87cc_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=w87cc-settings' ) ) . '">' . esc_html__( 'Settings', 'w87-command-center' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( W87CC_FILE ), 'w87cc_action_links' );

/**
 * Render the settings screen.
 */
function w87cc_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$field = function ( $key, $label, $help = '' ) {
		printf(
			'<tr><th scope="row"><label for="w87cc-%1$s">%2$s</label></th><td><input type="text" class="regular-text" id="w87cc-%1$s" name="w87cc_settings[%1$s]" value="%3$s">%4$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( w87cc_get( $key ) ),
			$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	};
	$check = function ( $key, $label, $help = '' ) {
		printf(
			'<tr><th scope="row">%2$s</th><td><label><input type="checkbox" name="w87cc_settings[%1$s]" value="1" %3$s> %4$s</label></td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			checked( (int) w87cc_get( $key ), 1, false ),
			esc_html( $help )
		);
	};
	$mode = w87cc_get( 'mode' );
	?>
	<div class="wrap w87cc-settings">
		<h1><?php esc_html_e( 'Admin Theme', 'w87-command-center' ); ?></h1>
		<p><?php esc_html_e( 'Controls the Command Center admin design. Turning it off restores the standard WordPress admin instantly; nothing else on the site changes.', 'w87-command-center' ); ?></p>
		<p><?php
			printf(
				/* translators: 1: off link, 2: on link */
				esc_html__( 'Quick switch for this browser only: %1$s or %2$s.', 'w87-command-center' ),
				'<a href="' . esc_url( add_query_arg( 'w87cc', 'off', admin_url( 'options-general.php?page=w87cc-settings' ) ) ) . '">' . esc_html__( 'view the native admin', 'w87-command-center' ) . '</a>',
				'<a href="' . esc_url( add_query_arg( 'w87cc', 'on', admin_url( 'options-general.php?page=w87cc-settings' ) ) ) . '">' . esc_html__( 'back to the Command Center design', 'w87-command-center' ) . '</a>'
			);
		?></p>
		<form action="options.php" method="post">
			<?php settings_fields( 'w87cc_settings' ); ?>
			<h2><?php esc_html_e( 'Switches', 'w87-command-center' ); ?></h2>
			<table class="form-table" role="presentation"><tbody>
				<tr><th scope="row"><?php esc_html_e( 'Mode', 'w87-command-center' ); ?></th><td>
					<fieldset>
						<label><input type="radio" name="w87cc_settings[mode]" value="on" <?php checked( $mode, 'on' ); ?>> <?php esc_html_e( 'On for everyone who uses wp-admin', 'w87-command-center' ); ?></label><br>
						<label><input type="radio" name="w87cc_settings[mode]" value="preview" <?php checked( $mode, 'preview' ); ?>> <?php esc_html_e( 'Preview only (visit any admin page with ?w87cc=preview to see it)', 'w87-command-center' ); ?></label><br>
						<label><input type="radio" name="w87cc_settings[mode]" value="off" <?php checked( $mode, 'off' ); ?>> <?php esc_html_e( 'Off', 'w87-command-center' ); ?></label>
					</fieldset>
				</td></tr>
				<?php
				$check( 'landing', __( 'Landing page', 'w87-command-center' ), __( 'Open the Command Center after logging in (administrators only).', 'w87-command-center' ) );
				$check( 'hide_toolbar', __( 'Toolbar', 'w87-command-center' ), __( 'Hide the black WordPress toolbar on desktop screens in wp-admin (it stays on phones and on the front end).', 'w87-command-center' ) );
				$check( 'list_enhance', __( 'Content lists', 'w87-command-center' ), __( 'Add thumbnails, author avatars, status pills and last-modified dates to Pages and Posts.', 'w87-command-center' ) );
				$check( 'seo_column', __( 'SEO column', 'w87-command-center' ), __( 'Show the basic on-page SEO check on Pages and Posts.', 'w87-command-center' ) );
				?>
			</tbody></table>
			<h2><?php esc_html_e( 'Brand', 'w87-command-center' ); ?></h2>
			<table class="form-table" role="presentation"><tbody>
				<?php
				$field( 'brand_name', __( 'Brand name', 'w87-command-center' ) );
				$field( 'brand_sub', __( 'Sidebar caption', 'w87-command-center' ) );
				$field( 'logo_id', __( 'Logo attachment ID', 'w87-command-center' ), __( 'Media Library ID of the sidebar logo. Leave 0 for the built-in wolf mark.', 'w87-command-center' ) );
				$field( 'site_label', __( 'Welcome line', 'w87-command-center' ), __( 'Shown as "Here\'s what\'s happening across your …".', 'w87-command-center' ) );
				$field( 'promo_title', __( 'Sidebar card title', 'w87-command-center' ) );
				$field( 'promo_sub', __( 'Sidebar card subtitle', 'w87-command-center' ) );
				$field( 'promo_text', __( 'Sidebar card text', 'w87-command-center' ) );
				$field( 'promo_label', __( 'Sidebar card button', 'w87-command-center' ) );
				$field( 'promo_url', __( 'Sidebar card link', 'w87-command-center' ) );
				$field( 'support_url', __( 'Support link', 'w87-command-center' ), __( 'Used by the Get Support quick action.', 'w87-command-center' ) );
				$field( 'footer_left', __( 'Footer text', 'w87-command-center' ), __( '{year} becomes the current year.', 'w87-command-center' ) );
				$field( 'footer_right', __( 'Footer tagline', 'w87-command-center' ) );
				?>
			</tbody></table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
