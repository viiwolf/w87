<?php
/**
 * The admin shell: assets, body classes, sidebar brand, skyline header, footer.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Screens whose inner canvas belongs to another app (page builders, the block
 * editor, theme options panels). They keep the sidebar but skip the header and
 * the content skin.
 *
 * @return array{hero:bool,skin:bool}
 */
function w87cc_screen_support() {
	static $support = null;
	if ( null !== $support ) {
		return $support;
	}
	$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$screen_id = $screen ? (string) $screen->id : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page      = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$haystack  = $screen_id . ' ' . $page;

	$is_block  = $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();
	$app       = (bool) preg_match( '/(avada|fusion|site-editor|customize|elementor|novamira|wp-toolkit|wpvibe)/i', $haystack );

	$support = array(
		'hero' => ! $is_block && ! preg_match( '/(fusion-builder-live|site-editor|customize)/i', $haystack ),
		'skin' => ! $is_block && ! $app,
	);
	$support = apply_filters( 'w87cc_screen_support', $support, $screen, $page );
	return $support;
}

/**
 * Header content for the current screen.
 *
 * @return array
 */
function w87cc_screen_context() {
	static $ctx = null;
	if ( null !== $ctx ) {
		return $ctx;
	}
	global $typenow;
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$base   = $screen ? $screen->base : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

	$ctx = array(
		'layout'   => 'compact',
		'title'    => wp_strip_all_tags( (string) get_admin_page_title() ),
		'subtitle' => '',
		'icon'     => 'grid',
		'stats'    => array(),
		'search'   => array(
			'action'      => admin_url( 'edit.php' ),
			'hidden'      => array( 'post_type' => 'page' ),
			'placeholder' => __( 'Search pages…', 'w87-command-center' ),
		),
	);

	$subtitles = array(
		'upload'            => array( 'image', __( 'Images, video and documents used across the site.', 'w87-command-center' ) ),
		'users'             => array( 'users', __( 'People who can sign in to this site.', 'w87-command-center' ) ),
		'profile'           => array( 'user', __( 'Your account details and preferences.', 'w87-command-center' ) ),
		'user-edit'         => array( 'user', __( 'Account details and role.', 'w87-command-center' ) ),
		'edit-comments'     => array( 'message', __( 'Conversations from your visitors.', 'w87-command-center' ) ),
		'themes'            => array( 'brush', __( "Your site's look and layout.", 'w87-command-center' ) ),
		'nav-menus'         => array( 'brush', __( 'Navigation menus for your site.', 'w87-command-center' ) ),
		'tools'             => array( 'wrench', __( 'Import, export and site tools.', 'w87-command-center' ) ),
		'site-health'       => array( 'heart', __( 'Checks on performance and security.', 'w87-command-center' ) ),
		'update-core'       => array( 'zap', __( 'Keep WordPress, plugins and themes up to date.', 'w87-command-center' ) ),
		'dashboard'         => array( 'home', __( 'The standard WordPress dashboard.', 'w87-command-center' ) ),
		'plugin-install'    => array( 'puzzle', __( 'Find and add new plugins.', 'w87-command-center' ) ),
		'edit-tags'         => array( 'grid', __( 'Organise your content.', 'w87-command-center' ) ),
		'term'              => array( 'grid', __( 'Organise your content.', 'w87-command-center' ) ),
		'media'             => array( 'image', __( 'Add files to your Media Library.', 'w87-command-center' ) ),
		'post'              => array( 'pen', '' ),
	);
	if ( isset( $subtitles[ $base ] ) ) {
		$ctx['icon']     = $subtitles[ $base ][0];
		$ctx['subtitle'] = $subtitles[ $base ][1];
	} elseif ( 0 === strpos( $base, 'options' ) || 'w87cc-settings' === $page ) {
		$ctx['icon']     = 'settings';
		$ctx['subtitle'] = __( 'Site-wide settings.', 'w87-command-center' );
	}

	if ( 'users' === $base ) {
		$ctx['search'] = array( 'action' => admin_url( 'users.php' ), 'hidden' => array(), 'placeholder' => __( 'Search users…', 'w87-command-center' ) );
	} elseif ( 'upload' === $base ) {
		$ctx['search'] = array( 'action' => admin_url( 'upload.php' ), 'hidden' => array( 'mode' => 'list' ), 'placeholder' => __( 'Search media…', 'w87-command-center' ) );
	}

	if ( 'edit' === $base && $typenow ) {
		$object          = get_post_type_object( $typenow );
		$plural          = $object ? $object->labels->name : $ctx['title'];
		$ctx['layout']   = 'welcome';
		$ctx['title']    = $plural;
		$ctx['icon']     = 'page' === $typenow ? 'file' : ( 'post' === $typenow ? 'pen' : 'grid' );
		$ctx['subtitle'] = 'page' === $typenow
			? __( "Manage your site's pages, templates, and content.", 'w87-command-center' )
			/* translators: %s: plural post type name */
			: ( 'post' === $typenow ? __( 'Write, schedule and organise your articles.', 'w87-command-center' ) : sprintf( __( 'Manage your %s.', 'w87-command-center' ), strtolower( $plural ) ) );
		$ctx['stats']    = w87cc_post_type_stats( $typenow, $object );
		$ctx['search']   = array(
			'action'      => admin_url( 'edit.php' ),
			'hidden'      => array( 'post_type' => $typenow ),
			/* translators: %s: plural post type name */
			'placeholder' => sprintf( __( 'Search %s…', 'w87-command-center' ), strtolower( $plural ) ),
		);
	} elseif ( 'plugins' === $base ) {
		$ctx['icon']     = 'puzzle';
		$ctx['subtitle'] = __( 'Manage your WordPress plugins, updates, and compatibility.', 'w87-command-center' );
		$ctx['stats']    = w87cc_plugin_stats();
		$ctx['search']   = array( 'action' => admin_url( 'plugins.php' ), 'hidden' => array(), 'placeholder' => __( 'Search plugins…', 'w87-command-center' ) );
	} elseif ( 'w87-command-center' === $page ) {
		$ctx['layout'] = 'welcome-only';
		$ctx['stats']  = w87cc_command_center_stats();
	}

	$ctx = apply_filters( 'w87cc_screen_context', $ctx, $screen );
	return $ctx;
}

/**
 * Should the skyline header render on this screen?
 *
 * @return bool
 */
function w87cc_show_hero() {
	$support = w87cc_screen_support();
	return w87cc_enabled() && $support['hero'];
}

/**
 * Body classes.
 *
 * @param string $classes Classes.
 * @return string
 */
function w87cc_body_class( $classes ) {
	if ( ! w87cc_enabled() ) {
		return $classes;
	}
	$support = w87cc_screen_support();
	$classes .= ' w87cc';
	if ( $support['skin'] ) {
		$classes .= ' w87cc-skin';
	}
	if ( $support['hero'] ) {
		$ctx      = w87cc_screen_context();
		$classes .= ' w87cc-has-hero w87cc-layout-' . sanitize_html_class( $ctx['layout'] );
		if ( $ctx['stats'] ) {
			$classes .= ' w87cc-has-stats';
		}
	}
	if ( w87cc_get( 'hide_toolbar' ) ) {
		$classes .= ' w87cc-no-toolbar';
	}
	return $classes . ' ';
}
add_filter( 'admin_body_class', 'w87cc_body_class', 99999 );

/**
 * Logo URL: Media Library image if set, otherwise the bundled wolf mark.
 *
 * @return array{url:string,custom:bool}
 */
function w87cc_logo() {
	$id = (int) w87cc_get( 'logo_id' );
	if ( $id ) {
		$url = wp_get_attachment_image_url( $id, 'medium' );
		if ( $url ) {
			return array( 'url' => $url, 'custom' => true );
		}
	}
	// Bundled Wolf 1987 lockup (wolf, skyline, WOLF 1987) as the default logo.
	return array( 'url' => W87CC_URL . 'assets/img/wolf-logo.png', 'custom' => true );
}

/**
 * Styles and scripts.
 */
function w87cc_enqueue() {
	if ( ! w87cc_enabled() ) {
		return;
	}
	wp_enqueue_style( 'w87cc-fonts', 'https://fonts.googleapis.com/css2?family=Alata&family=Jost:wght@400;500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'w87cc-admin', W87CC_URL . 'assets/css/admin.css', array(), W87CC_VERSION );
	wp_add_inline_style(
		'w87cc-admin',
		':root{--w87-sky:url("' . esc_url( W87CC_URL . 'assets/img/skyline.svg' ) . '");--w87-sky-night:url("' . esc_url( W87CC_URL . 'assets/img/skyline-night.svg' ) . '")}' . w87cc_menu_css()
	);
	wp_enqueue_script( 'w87cc-admin', W87CC_URL . 'assets/js/admin.js', array(), W87CC_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'w87cc_enqueue', 99999 );

/**
 * Sidebar brand block and promo card. The adminmenu hook prints inside the
 * menu list, so these are list items; the script moves the brand to the top.
 */
function w87cc_sidebar_extras() {
	if ( ! w87cc_enabled() ) {
		return;
	}
	$logo = w87cc_logo();
	$home = current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=w87-command-center' ) : admin_url();
	printf(
		'<li class="w87cc-brand%5$s"><a href="%1$s"><img src="%2$s" alt="%3$s"><span class="w87cc-brand__name">%3$s</span><span class="w87cc-brand__sub">%4$s</span></a></li>',
		esc_url( $home ),
		esc_url( $logo['url'] ),
		esc_attr( w87cc_get( 'brand_name' ) ),
		esc_html( w87cc_get( 'brand_sub' ) ),
		$logo['custom'] ? ' has-custom-logo' : ''
	);
	if ( w87cc_get( 'promo_title' ) ) {
		printf(
			'<li class="w87cc-promo"><div class="w87cc-promo__card"><strong>%1$s</strong><span>%2$s</span><p>%3$s</p><a href="%4$s" target="_blank" rel="noopener">%5$s %6$s</a></div></li>',
			esc_html( w87cc_get( 'promo_title' ) ),
			esc_html( w87cc_get( 'promo_sub' ) ),
			esc_html( w87cc_get( 'promo_text' ) ),
			esc_url( w87cc_get( 'promo_url' ) ),
			esc_html( w87cc_get( 'promo_label' ) ),
			w87cc_icon( 'arrow' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}
}
add_action( 'adminmenu', 'w87cc_sidebar_extras' );

/**
 * One stat card.
 *
 * @param array $card label, value, meta, icon, spark (optional SVG), tone, trend (up|down|flat), bar (0–100).
 * @return string
 */
function w87cc_stat_card( $card ) {
	$card = wp_parse_args( $card, array( 'label' => '', 'value' => '', 'meta' => '', 'icon' => 'grid', 'spark' => '', 'trend' => '', 'bar' => null, 'url' => '' ) );
	$arrow = '';
	if ( 'up' === $card['trend'] ) {
		$arrow = '<span class="w87cc-trend is-up" aria-hidden="true">↗</span>';
	} elseif ( 'down' === $card['trend'] ) {
		$arrow = '<span class="w87cc-trend is-down" aria-hidden="true">↘</span>';
	} elseif ( 'flat' === $card['trend'] ) {
		$arrow = '<span class="w87cc-trend is-flat" aria-hidden="true">—</span>';
	}
	$extra = $card['spark'];
	if ( null !== $card['bar'] ) {
		$extra = '<span class="w87cc-bar" style="--v:' . (int) $card['bar'] . '%"><span></span></span>';
	}
	$tag  = $card['url'] ? 'a' : 'div';
	$href = $card['url'] ? ' href="' . esc_url( $card['url'] ) . '"' : '';
	return sprintf(
		'<%1$s class="w87cc-stat"%2$s><span class="w87cc-stat__icon">%3$s</span><span class="w87cc-stat__body"><span class="w87cc-stat__label">%4$s</span><span class="w87cc-stat__value">%5$s</span><span class="w87cc-stat__meta">%6$s%7$s</span></span><span class="w87cc-stat__extra">%8$s</span></%1$s>',
		$tag,
		$href,
		w87cc_icon( $card['icon'] ),
		esc_html( $card['label'] ),
		esc_html( $card['value'] ),
		$arrow,
		wp_kses( $card['meta'], array( 'span' => array( 'class' => true ), 'strong' => array() ) ),
		$extra // Built internally from numbers.
	);
}

/**
 * Cards for a post type list.
 *
 * @param string       $type   Post type.
 * @param WP_Post_Type $object Post type object.
 * @return array
 */
function w87cc_post_type_stats( $type, $object ) {
	$counts  = wp_count_posts( $type );
	$visible = array( 'publish', 'draft', 'pending', 'private', 'future' );
	$total   = 0;
	foreach ( $visible as $status ) {
		$total += isset( $counts->$status ) ? (int) $counts->$status : 0;
	}
	$published = isset( $counts->publish ) ? (int) $counts->publish : 0;
	$drafts    = isset( $counts->draft ) ? (int) $counts->draft : 0;
	$trash     = isset( $counts->trash ) ? (int) $counts->trash : 0;
	$plural    = $object ? $object->labels->name : '';

	$new_total = w87cc_recent_count( $type, $visible );
	$new_pub   = w87cc_recent_count( $type, array( 'publish' ) );
	$recent    = w87cc_weekly_series( $type, array( 'draft' ), 'post_modified', false );
	$edited    = array_sum( array_slice( $recent, -4 ) );
	$days      = defined( 'EMPTY_TRASH_DAYS' ) ? (int) EMPTY_TRASH_DAYS : 30;
	$base_url  = admin_url( 'edit.php?post_type=' . $type );

	return array(
		array(
			/* translators: %s: plural name */
			'label' => sprintf( __( 'Total %s', 'w87-command-center' ), $plural ),
			'value' => number_format_i18n( $total ),
			/* translators: %s: number */
			'meta'  => $new_total ? sprintf( __( '+%s in the last 30 days', 'w87-command-center' ), number_format_i18n( $new_total ) ) : __( 'None added in 30 days', 'w87-command-center' ),
			'trend' => $new_total ? 'up' : 'flat',
			'icon'  => 'file',
			'spark' => w87cc_sparkline( w87cc_weekly_series( $type, $visible ), 'magenta' ),
			'url'   => $base_url,
		),
		array(
			'label' => __( 'Published', 'w87-command-center' ),
			'value' => number_format_i18n( $published ),
			/* translators: %s: number */
			'meta'  => $new_pub ? sprintf( __( '+%s new', 'w87-command-center' ), number_format_i18n( $new_pub ) ) : __( 'No change', 'w87-command-center' ),
			'trend' => $new_pub ? 'up' : 'flat',
			'icon'  => 'check',
			'spark' => w87cc_sparkline( w87cc_weekly_series( $type, array( 'publish' ) ), 'cyan' ),
			'url'   => add_query_arg( 'post_status', 'publish', $base_url ),
		),
		array(
			'label' => __( 'Drafts', 'w87-command-center' ),
			'value' => number_format_i18n( $drafts ),
			/* translators: %s: number */
			'meta'  => $edited ? sprintf( _n( '%s edited this month', '%s edited this month', $edited, 'w87-command-center' ), number_format_i18n( $edited ) ) : __( 'No change', 'w87-command-center' ),
			'trend' => $edited ? 'up' : 'flat',
			'icon'  => 'pen',
			'spark' => w87cc_sparkline( $recent, 'magenta' ),
			'url'   => add_query_arg( 'post_status', 'draft', $base_url ),
		),
		array(
			'label' => __( 'In Trash', 'w87-command-center' ),
			'value' => number_format_i18n( $trash ),
			/* translators: %d: days */
			'meta'  => $days > 0 ? sprintf( __( 'Emptied after %d days', 'w87-command-center' ), $days ) : __( 'Deleted immediately', 'w87-command-center' ),
			'icon'  => 'trash',
			'spark' => w87cc_sparkline( w87cc_weekly_series( $type, array( 'trash' ), 'post_modified', false ), 'cyan' ),
			'url'   => add_query_arg( 'post_status', 'trash', $base_url ),
		),
	);
}

/**
 * Welcome line.
 *
 * @return string
 */
function w87cc_welcome() {
	$user = wp_get_current_user();
	$name = $user->first_name ? $user->first_name : $user->display_name;
	return sprintf(
		'<p class="w87cc-hello">%1$s <span aria-hidden="true">👋</span></p><p class="w87cc-hello__sub">%2$s</p>',
		/* translators: %s: name */
		esc_html( sprintf( __( 'Welcome back, %s', 'w87-command-center' ), $name ) ),
		/* translators: %s: site label */
		esc_html( sprintf( __( "Here's what's happening across your %s.", 'w87-command-center' ), w87cc_get( 'site_label' ) ) )
	);
}

/**
 * The skyline header.
 */
function w87cc_render_hero() {
	if ( ! w87cc_show_hero() ) {
		return;
	}
	$ctx     = w87cc_screen_context();
	$user    = wp_get_current_user();
	$roles   = wp_roles();
	$role    = $user->roles ? $user->roles[0] : '';
	$role    = $role && isset( $roles->role_names[ $role ] ) ? translate_user_role( $roles->role_names[ $role ] ) : '';
	$updates = w87cc_update_counts();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$query   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

	$title_block = sprintf(
		'<div class="w87cc-title"><span class="w87cc-title__icon">%1$s</span><div><p class="w87cc-title__h">%2$s</p>%3$s</div></div>',
		w87cc_icon( $ctx['icon'] ),
		esc_html( $ctx['title'] ),
		$ctx['subtitle'] ? '<p class="w87cc-title__sub">' . esc_html( $ctx['subtitle'] ) . '</p>' : ''
	);

	echo '<header class="w87cc-hero" role="banner"><div class="w87cc-hero__top"><div class="w87cc-hero__lead">';
	if ( 'compact' === $ctx['layout'] ) {
		echo $title_block; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo w87cc_welcome(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div><div class="w87cc-hero__tools">';

	// Search.
	printf( '<form class="w87cc-search" role="search" method="get" action="%s">', esc_url( $ctx['search']['action'] ) );
	foreach ( $ctx['search']['hidden'] as $name => $value ) {
		printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
	}
	printf(
		'%1$s<label class="screen-reader-text" for="w87cc-q">%2$s</label><input id="w87cc-q" type="search" name="s" value="%3$s" placeholder="%2$s" autocomplete="off"><kbd>⌘K</kbd></form>',
		w87cc_icon( 'search' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_attr( $ctx['search']['placeholder'] ),
		esc_attr( $query )
	);

	// Updates bell.
	if ( current_user_can( 'update_plugins' ) || current_user_can( 'update_core' ) ) {
		printf(
			'<a class="w87cc-iconbtn" href="%1$s" title="%2$s">%3$s%4$s<span class="screen-reader-text">%2$s</span></a>',
			esc_url( admin_url( 'update-core.php' ) ),
			/* translators: %d: number of updates */
			esc_attr( $updates['total'] ? sprintf( _n( '%d update available', '%d updates available', $updates['total'], 'w87-command-center' ), $updates['total'] ) : __( 'Everything is up to date', 'w87-command-center' ) ),
			w87cc_icon( 'bell' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$updates['total'] ? '<span class="w87cc-dot"></span>' : ''
		);
	}

	// Account menu.
	printf(
		'<details class="w87cc-user"><summary>%1$s<span class="w87cc-user__txt"><strong>%2$s</strong><small>%3$s</small></span>%4$s</summary><div class="w87cc-user__menu"><a href="%5$s">%6$s%7$s</a><a href="%8$s" target="_blank" rel="noopener">%9$s%10$s</a><a href="%11$s">%12$s%13$s</a></div></details>',
		get_avatar( $user->ID, 40 ),
		esc_html( $user->display_name ),
		esc_html( $role ),
		w87cc_icon( 'chevron', 'w87cc-user__chev' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_url( get_edit_profile_url( $user->ID ) ),
		w87cc_icon( 'user' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html__( 'Edit profile', 'w87-command-center' ),
		esc_url( home_url( '/' ) ),
		w87cc_icon( 'external' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html__( 'View site', 'w87-command-center' ),
		esc_url( wp_logout_url() ),
		w87cc_icon( 'logout' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html__( 'Log out', 'w87-command-center' )
	);
	echo '</div></div>';

	if ( 'welcome' === $ctx['layout'] ) {
		echo $title_block; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	if ( $ctx['stats'] ) {
		echo '<div class="w87cc-stats">';
		foreach ( $ctx['stats'] as $card ) {
			echo w87cc_stat_card( $card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
	}
	echo '</header>';
}
add_action( 'in_admin_header', 'w87cc_render_hero', 20 );

/**
 * Footer, left.
 *
 * @param string $text Default text.
 * @return string
 */
function w87cc_footer_left( $text ) {
	if ( ! w87cc_enabled() ) {
		return $text;
	}
	return '<span class="w87cc-foot">' . esc_html( str_replace( '{year}', gmdate( 'Y' ), w87cc_get( 'footer_left' ) ) ) . '</span>';
}
add_filter( 'admin_footer_text', 'w87cc_footer_left', 99999 );

/**
 * Footer, right.
 *
 * @param string $text Default text.
 * @return string
 */
function w87cc_footer_right( $text ) {
	if ( ! w87cc_enabled() ) {
		return $text;
	}
	return '<span class="w87cc-tagline">' . esc_html( w87cc_get( 'footer_right' ) ) . '</span>';
}
add_filter( 'update_footer', 'w87cc_footer_right', 99999 );

/**
 * Open the Command Center after login (administrators only, and only when no
 * other destination was requested).
 *
 * @param string           $redirect Default.
 * @param string           $request  Requested.
 * @param WP_User|WP_Error $user     User.
 * @return string
 */
function w87cc_login_redirect( $redirect, $request, $user ) {
	if ( ! w87cc_get( 'landing' ) || 'on' !== w87cc_get( 'mode' ) || ( defined( 'W87CC_DISABLE' ) && W87CC_DISABLE ) ) {
		return $redirect;
	}
	if ( is_wp_error( $user ) || ! isset( $user->ID ) || ! user_can( $user, 'manage_options' ) ) {
		return $redirect;
	}
	if ( $request && untrailingslashit( admin_url() ) !== untrailingslashit( $request ) ) {
		return $redirect;
	}
	return admin_url( 'admin.php?page=w87-command-center' );
}
add_filter( 'login_redirect', 'w87cc_login_redirect', 20, 3 );
