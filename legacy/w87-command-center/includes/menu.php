<?php
/**
 * Sidebar: grouped, re-ordered native admin menu with line icons.
 *
 * The native menu is kept intact (every item, capability check, submenu and
 * flyout still comes from WordPress). This file only adds a few entries, sorts
 * them into labelled groups and swaps icons.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Menu groups. Item rules are exact slugs, or regular expressions starting with ~.
 * Anything not listed lands at the end of the group flagged 'rest'.
 *
 * @return array
 */
function w87cc_menu_groups() {
	$groups = array(
		'command'   => array(
			'label' => __( 'Command', 'w87-command-center' ),
			'items' => array( 'w87-command-center' ),
		),
		'manage'    => array(
			'label' => __( 'Manage', 'w87-command-center' ),
			'items' => array( 'edit.php?post_type=ws_site', 'edit.php?post_type=ws_project', 'edit.php?post_type=ws_task', 'update-core.php', 'w87cc-clients' ),
		),
		'analytics' => array(
			'label' => __( 'Analytics', 'w87-command-center' ),
			'items' => array( 'w87cc-reports', 'w87cc-analytics' ),
		),
		'wordpress' => array(
			'label' => __( 'WordPress', 'w87-command-center' ),
			'items' => array( 'index.php', '~^avada($|[-_?])', '~toolkit', '~novamira', 'edit.php', 'upload.php', 'edit.php?post_type=page', 'edit-comments.php', 'edit.php?post_type=avada_portfolio', 'edit.php?post_type=avada_faq', '~vibe', 'themes.php', 'plugins.php', 'users.php', 'tools.php' ),
			'rest'  => true,
		),
		'configure' => array(
			'label' => __( 'Configure', 'w87-command-center' ),
			'items' => array( 'options-general.php', '~^wpcode', '~insert-headers' ),
		),
	);
	return apply_filters( 'w87cc_menu_groups', $groups );
}

/**
 * Icon per menu slug (same rule syntax as groups). Unlisted items keep their own icon.
 *
 * @return array
 */
function w87cc_menu_icons() {
	return apply_filters(
		'w87cc_menu_icons',
		array(
			'w87-command-center'                => 'home',
			'edit.php?post_type=ws_site'        => 'globe',
			'edit.php?post_type=ws_project'     => 'layers',
			'edit.php?post_type=ws_task'        => 'tasks',
			'update-core.php'                   => 'zap',
			'w87cc-clients'                     => 'user',
			'w87cc-reports'                     => 'bars',
			'w87cc-analytics'                   => 'trend',
			'~^avada($|[-_?])'                  => 'triangle',
			'edit.php'                          => 'pen',
			'upload.php'                        => 'image',
			'edit.php?post_type=page'           => 'file',
			'edit-comments.php'                 => 'message',
			'edit.php?post_type=avada_portfolio' => 'grid',
			'edit.php?post_type=avada_faq'      => 'help',
			'themes.php'                        => 'brush',
			'plugins.php'                       => 'puzzle',
			'users.php'                         => 'users',
			'tools.php'                         => 'wrench',
			'options-general.php'               => 'settings',
			'~^wpcode'                          => 'code',
			'~insert-headers'                   => 'code',
			'~toolkit'                          => 'box',
		)
	);
}

/**
 * Does a slug match a rule?
 *
 * @param string $slug Menu slug.
 * @param string $rule Exact slug or ~regex.
 * @return bool
 */
function w87cc_rule_match( $slug, $rule ) {
	if ( 0 === strpos( $rule, '~' ) ) {
		return (bool) @preg_match( '#' . str_replace( '#', '\#', substr( $rule, 1 ) ) . '#i', $slug ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	return $slug === $rule;
}

/**
 * Add the Command Center entries.
 */
function w87cc_menu_setup() {
	if ( ! w87cc_enabled() ) {
		return;
	}
	global $menu;

	add_menu_page(
		__( 'Command Center', 'w87-command-center' ),
		__( 'Command Center', 'w87-command-center' ),
		'manage_options',
		'w87-command-center',
		'w87cc_render_command_center',
		'dashicons-admin-home',
		1
	);

	if ( w87cc_has_records() ) {
		$types = array(
			'ws_site'    => __( 'Connected Sites', 'w87-command-center' ),
			'ws_project' => __( 'Projects', 'w87-command-center' ),
			'ws_task'    => __( 'Tasks', 'w87-command-center' ),
		);
		foreach ( $types as $type => $label ) {
			$object = get_post_type_object( $type );
			// Only add a shortcut when no other plugin already shows this type in the menu.
			if ( $object && empty( $object->show_in_menu ) ) {
				add_menu_page( $label, $label, $object->cap->edit_posts, 'edit.php?post_type=' . $type, '', 'dashicons-admin-generic', 3 );
			}
		}
		add_menu_page( __( 'Clients', 'w87-command-center' ), __( 'Clients', 'w87-command-center' ), 'manage_options', 'w87cc-clients', 'w87cc_render_placeholder', 'dashicons-admin-users', 3 );
		add_menu_page( __( 'Reports', 'w87-command-center' ), __( 'Reports', 'w87-command-center' ), 'manage_options', 'w87cc-reports', 'w87cc_render_placeholder', 'dashicons-chart-bar', 3 );
		add_menu_page( __( 'Portfolio Analytics', 'w87-command-center' ), __( 'Portfolio Analytics', 'w87-command-center' ), 'manage_options', 'w87cc-analytics', 'w87cc_render_placeholder', 'dashicons-chart-line', 3 );
	}

	if ( current_user_can( 'update_core' ) || current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) {
		$count = w87cc_update_counts();
		$title = __( 'Updates', 'w87-command-center' );
		if ( $count['total'] > 0 ) {
			$title .= sprintf( ' <span class="update-plugins count-%1$d"><span class="update-count">%1$d</span></span>', (int) $count['total'] );
		}
		add_menu_page( __( 'Updates', 'w87-command-center' ), $title, 'read', 'update-core.php', '', 'dashicons-update', 3 );
	}

	// The native Dashboard becomes "WordPress", as in the Command Center layout.
	if ( is_array( $menu ) ) {
		foreach ( $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'index.php' === $item[2] ) {
				$menu[ $i ][0] = __( 'WordPress', 'w87-command-center' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$menu[ $i ][6] = 'dashicons-wordpress'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
	}
}
add_action( 'admin_menu', 'w87cc_menu_setup', 20 );

/**
 * Hide the placeholder screens' own submenu duplicates and add group headings.
 * Runs after every plugin has registered its menu.
 */
function w87cc_menu_finalize() {
	if ( ! w87cc_enabled() ) {
		return;
	}
	global $menu, $submenu;

	foreach ( array( 'w87-command-center', 'w87cc-clients', 'w87cc-reports', 'w87cc-analytics', 'update-core.php' ) as $slug ) {
		unset( $submenu[ $slug ] );
	}

	// Drop the native separators; group headings replace them.
	foreach ( (array) $menu as $i => $item ) {
		if ( isset( $item[4] ) && false !== strpos( (string) $item[4], 'wp-menu-separator' ) && false === strpos( (string) $item[4], 'w87cc-heading' ) ) {
			unset( $menu[ $i ] );
		}
	}

	$slugs = array();
	foreach ( (array) $menu as $item ) {
		if ( ! empty( $item[2] ) && ( empty( $item[1] ) || current_user_can( $item[1] ) ) ) {
			$slugs[] = $item[2];
		}
	}

	$assigned = array();
	$rest     = '';
	$filled   = array();
	foreach ( w87cc_menu_groups() as $key => $group ) {
		$filled[ $key ] = false;
		if ( ! empty( $group['rest'] ) ) {
			$rest = $key;
		}
		foreach ( $group['items'] as $rule ) {
			foreach ( $slugs as $slug ) {
				if ( ! isset( $assigned[ $slug ] ) && w87cc_rule_match( $slug, $rule ) ) {
					$assigned[ $slug ] = $key;
					$filled[ $key ]    = true;
				}
			}
		}
	}
	if ( $rest && count( $assigned ) < count( $slugs ) ) {
		$filled[ $rest ] = true;
	}

	$pos = 9000;
	foreach ( w87cc_menu_groups() as $key => $group ) {
		if ( empty( $filled[ $key ] ) ) {
			continue;
		}
		$menu[ $pos++ ] = array( '', 'read', 'w87cc-sep-' . $key, '', 'wp-menu-separator w87cc-heading w87cc-heading-' . sanitize_html_class( $key ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
}
add_action( 'admin_menu', 'w87cc_menu_finalize', 99999 );

add_filter(
	'custom_menu_order',
	function ( $custom ) {
		return w87cc_enabled() ? true : $custom;
	},
	99999
);

/**
 * Sort the menu into groups.
 *
 * @param string[] $order Current order of top-level slugs.
 * @return string[]
 */
function w87cc_menu_order( $order ) {
	if ( ! w87cc_enabled() || ! is_array( $order ) ) {
		return $order;
	}
	$groups = w87cc_menu_groups();
	$items  = array_values(
		array_filter(
			$order,
			function ( $slug ) {
				return 0 !== strpos( $slug, 'w87cc-sep-' ) && 0 !== strpos( $slug, 'separator' );
			}
		)
	);

	$buckets = array();
	$used    = array();
	$rest    = '';
	foreach ( $groups as $key => $group ) {
		$buckets[ $key ] = array();
		if ( ! empty( $group['rest'] ) ) {
			$rest = $key;
		}
		foreach ( $group['items'] as $rule ) {
			foreach ( $items as $slug ) {
				if ( ! isset( $used[ $slug ] ) && w87cc_rule_match( $slug, $rule ) ) {
					$buckets[ $key ][] = $slug;
					$used[ $slug ]     = true;
				}
			}
		}
	}
	$leftover = array();
	foreach ( $items as $slug ) {
		if ( ! isset( $used[ $slug ] ) ) {
			$leftover[] = $slug;
		}
	}
	if ( $rest ) {
		$buckets[ $rest ] = array_merge( $buckets[ $rest ], $leftover );
		$leftover         = array();
	}

	$out = array();
	foreach ( $buckets as $key => $slugs ) {
		if ( in_array( 'w87cc-sep-' . $key, $order, true ) ) {
			$out[] = 'w87cc-sep-' . $key;
		}
		$out = array_merge( $out, $slugs );
	}
	return array_merge( $out, $leftover );
}
add_filter( 'menu_order', 'w87cc_menu_order', 99999 );

/**
 * Keep the right item highlighted for the shortcuts this plugin adds.
 *
 * @param string $parent_file Parent file.
 * @return string
 */
function w87cc_parent_file( $parent_file ) {
	if ( ! w87cc_enabled() ) {
		return $parent_file;
	}
	global $pagenow, $typenow;
	if ( 'update-core.php' === $pagenow ) {
		return 'update-core.php';
	}
	if ( in_array( $pagenow, array( 'edit.php', 'post-new.php', 'post.php' ), true ) && in_array( $typenow, array( 'ws_site', 'ws_project', 'ws_task' ), true ) ) {
		return 'edit.php?post_type=' . $typenow;
	}
	return $parent_file;
}
add_filter( 'parent_file', 'w87cc_parent_file', 99999 );

/**
 * CSS for group headings and line icons, built from the live menu.
 *
 * @return string
 */
function w87cc_menu_css() {
	global $menu;
	$css    = '';
	$groups = w87cc_menu_groups();
	foreach ( $groups as $key => $group ) {
		$css .= '#adminmenu li.w87cc-heading-' . sanitize_html_class( $key ) . ' .separator::before{content:"' . addcslashes( $group['label'], '"\\' ) . '"}';
	}

	$icons = w87cc_menu_icons();
	foreach ( (array) $menu as $item ) {
		if ( empty( $item[2] ) || empty( $item[5] ) ) {
			continue;
		}
		foreach ( $icons as $rule => $icon ) {
			if ( w87cc_rule_match( $item[2], $rule ) ) {
				$uri = w87cc_icon_uri( $icon );
				if ( $uri ) {
					$id   = preg_replace( '|[^a-zA-Z0-9_:.]|', '-', $item[5] );
					$css .= '#adminmenu li[id="' . esc_attr( $id ) . '"]>a .wp-menu-image{background-image:none!important}';
					$css .= '#adminmenu li[id="' . esc_attr( $id ) . '"]>a .wp-menu-image::before{content:""!important;-webkit-mask:url("' . $uri . '") center/19px no-repeat;mask:url("' . $uri . '") center/19px no-repeat;background-color:currentColor}';
					$css .= '#adminmenu li[id="' . esc_attr( $id ) . '"]>a .wp-menu-image img{display:none}';
				}
				break;
			}
		}
	}
	return $css;
}
