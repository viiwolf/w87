<?php
/**
 * W87 Tema Child: this site's own code.
 *
 * Everything W87 Tema does (templates, patterns, kits, Noto branding, theme
 * settings) comes from the parent theme and keeps updating. Put code here that
 * only this site needs; W87 Tema updates leave this file alone.
 *
 * Design changes made in the Site Editor are saved in the database and do not
 * need this theme. Use it for PHP snippets and CSS.
 *
 * @package W87TemaChild
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'w87-tema-child',
			get_stylesheet_uri(),
			array( 'w87-tema' ),
			wp_get_theme()->get( 'Version' )
		);
	},
	20
);

// Add this site's code below.
