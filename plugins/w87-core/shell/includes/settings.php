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
 * @package W87Core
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
		// Off until someone turns it on, like every other W87 Core takeover.
		'mode'         => defined( 'W87CC_DEFAULT_MODE' ) ? W87CC_DEFAULT_MODE : 'off',
		'hide_toolbar' => 1,
		'notice_inbox' => 1,
		'list_enhance' => 1,
		'seo_column'   => 1,
		'brand_name'   => 'WOLF1987',
		'brand_sub'    => 'Command Center',
		'logo_id'      => 0,
		'site_label'   => w87cc_profile_value( 'site.label', 'WOLF1987 WordPress site' ),
		'promo_title'  => 'WOLF1987',
		'promo_sub'    => 'Web & Graphic Design',
		'promo_text'   => 'Websites. Brands. Visuals. Built to Perform.',
		'promo_label'  => 'View Portfolio',
		'promo_url'    => 'https://wolf1987.com/portfolio/',
		'support_url'  => home_url( '/contact/' ),
		'footer_left'  => '© {year} WOLF1987. Web Design & Graphic Design. All rights reserved.',
		'footer_right' => 'Strength. Resilience. Purpose.',
	);
}

/**
 * A value from the W87 site profile, or a fallback when it is empty.
 *
 * @param string $path     Dotted path, such as "site.label".
 * @param string $fallback Fallback.
 * @return string
 */
function w87cc_profile_value( $path, $fallback ) {
	$value = function_exists( 'w87_core' ) ? w87_core()->profile()->value( $path, '' ) : '';
	return is_string( $value ) && '' !== $value ? $value : $fallback;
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
 * Preview cookie value for one user. Ties a preview to the account that asked
 * for it, so another person who signs in on the same browser does not get it.
 *
 * @param int $user_id User ID.
 * @return string
 */
function w87cc_preview_token( $user_id ) {
	return substr( wp_hash( 'w87cc-preview|' . (int) $user_id ), 0, 16 );
}

/**
 * Remember the URL switch in a session cookie so it survives navigation.
 * Cookies are HttpOnly, limited to wp-admin and end with the browser session.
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
		if ( 'preview' !== w87cc_get( 'mode' ) ) {
			return; // Nothing to remember: a preview only exists while the site mode is Preview.
		}
		$token = w87cc_preview_token( get_current_user_id() );
		setcookie( 'w87cc_off', '', time() - 3600, $path, COOKIE_DOMAIN, $secure, true );
		setcookie( 'w87cc_preview', $token, 0, $path, COOKIE_DOMAIN, $secure, true );
		unset( $_COOKIE['w87cc_off'] );
		$_COOKIE['w87cc_preview'] = $token;
	} else {
		setcookie( 'w87cc_off', '', time() - 3600, $path, COOKIE_DOMAIN, $secure, true );
		setcookie( 'w87cc_preview', '', time() - 3600, $path, COOKIE_DOMAIN, $secure, true );
		unset( $_COOKIE['w87cc_off'], $_COOKIE['w87cc_preview'] );
	}
}
add_action( 'plugins_loaded', 'w87cc_store_switch', 1 );

/**
 * The on/off decision, with every input passed in. Pure, so it can be tested.
 *
 * Order matters: the constant beats everything, a browser's "off" beats the
 * site mode, and a preview only counts while the site mode is Preview and the
 * preview cookie belongs to the signed-in user.
 *
 * @param string $mode     Site mode: on, preview or off.
 * @param string $url_switch URL switch for this request: on, off, preview or ''.
 * @param array  $cookies  w87cc_off and w87cc_preview cookie values.
 * @param string $token    Preview token of the current user.
 * @param bool   $disabled W87CC_DISABLE is set.
 * @return bool
 */
function w87cc_decide( $mode, $url_switch, $cookies, $token, $disabled = false ) {
	if ( $disabled ) {
		return false;
	}
	if ( 'off' === $url_switch || ( '' === $url_switch && ! empty( $cookies['w87cc_off'] ) ) ) {
		return false;
	}
	if ( 'on' === $mode ) {
		return true;
	}
	if ( 'preview' === $mode ) {
		if ( 'preview' === $url_switch ) {
			return true;
		}
		$cookie = isset( $cookies['w87cc_preview'] ) ? (string) $cookies['w87cc_preview'] : '';
		return '' === $url_switch && '' !== $token && hash_equals( $token, $cookie );
	}
	return false;
}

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
	$cookies = array(
		'w87cc_off'     => isset( $_COOKIE['w87cc_off'] ) ? sanitize_key( wp_unslash( $_COOKIE['w87cc_off'] ) ) : '',
		'w87cc_preview' => isset( $_COOKIE['w87cc_preview'] ) ? sanitize_key( wp_unslash( $_COOKIE['w87cc_preview'] ) ) : '',
	);
	$on      = w87cc_decide(
		(string) w87cc_get( 'mode' ),
		w87cc_url_switch(),
		$cookies,
		w87cc_preview_token( get_current_user_id() ),
		defined( 'W87CC_DISABLE' ) && W87CC_DISABLE
	);
	$on      = (bool) apply_filters( 'w87cc_enabled', $on );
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

	$out['mode'] = isset( $input['mode'] ) && in_array( $input['mode'], array( 'on', 'preview', 'off' ), true ) ? $input['mode'] : 'off';
	foreach ( array( 'hide_toolbar', 'notice_inbox', 'list_enhance', 'seo_column' ) as $flag ) {
		$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
	}
	// Fields that are not on the form keep their saved value (W87 Core > Settings >
	// Admin Shell shows the switches; it must not reset the sidebar texts).
	$saved = get_option( 'w87cc_settings', array() );
	$saved = array_merge( $defaults, is_array( $saved ) ? $saved : array() );

	$out['logo_id'] = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : absint( $saved['logo_id'] );
	foreach ( array( 'promo_url', 'support_url' ) as $url ) {
		$out[ $url ] = isset( $input[ $url ] ) ? esc_url_raw( $input[ $url ] ) : esc_url_raw( (string) $saved[ $url ] );
	}
	foreach ( array( 'brand_name', 'brand_sub', 'site_label', 'promo_title', 'promo_sub', 'promo_text', 'promo_label', 'footer_left', 'footer_right' ) as $text ) {
		$out[ $text ] = isset( $input[ $text ] ) ? sanitize_text_field( $input[ $text ] ) : sanitize_text_field( (string) $saved[ $text ] );
	}
	return $out;
}

/*
 * The settings screen is W87 Core > Settings > Admin Shell
 * (templates/parts/settings-shell.php); admin.php?page=w87cc-settings redirects there.
 */
