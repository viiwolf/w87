<?php
/**
 * Admin bar inside the shell, and the notices inbox behind the bell.
 *
 * When the shell hides the black WordPress toolbar, the items other plugins put
 * there (Novamira's status, "+ New", comments...) move into a tray in the shell
 * header, so nothing is lost.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Toolbar nodes the shell header already covers, or that make no sense in it.
 *
 * @return string[]
 */
function w87cc_toolbar_skip() {
	return array( 'menu-toggle', 'wp-logo', 'site-name', 'my-account', 'user-actions', 'user-info', 'edit-profile', 'logout', 'search', 'updates', 'top-secondary', 'root-default', 'customize', 'w87-core' );
}

/**
 * Turn admin bar nodes into tray items. Pure, so it can be tested.
 *
 * Top-level nodes become items; their children (also the children of groups
 * directly under them) become sub-links. Labels are plain text.
 *
 * @param array $nodes Nodes as arrays or objects with id, title, href, parent and group.
 * @return array<int,array{id:string,label:string,href:string,children:array}>
 */
function w87cc_toolbar_items( $nodes ) {
	$by_parent = array();
	$groups    = array();
	foreach ( (array) $nodes as $node ) {
		$node = (array) $node;
		if ( empty( $node['id'] ) ) {
			continue;
		}
		$parent = empty( $node['parent'] ) ? '' : (string) $node['parent'];
		if ( ! empty( $node['group'] ) ) {
			$groups[ $node['id'] ] = $parent;
		}
		$by_parent[ $parent ][] = $node;
	}

	$top_parents = array( '', 'root-default', 'top-secondary' );
	$skip        = w87cc_toolbar_skip();
	$label       = static function ( $node ) {
		$html = isset( $node['title'] ) ? (string) $node['title'] : '';
		// Counters such as Comments print a visible number plus a screen-reader
		// sentence; the sentence alone reads right ("0 Comments in moderation").
		if ( preg_match( '/<span[^>]*class="[^"]*screen-reader-text[^"]*"[^>]*>(.*?)<\/span>/s', $html, $m ) && '' !== trim( wp_strip_all_tags( $m[1] ) ) ) {
			$html = $m[1];
		}
		$text = wp_strip_all_tags( $html );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	};

	$items = array();
	foreach ( $top_parents as $parent ) {
		foreach ( isset( $by_parent[ $parent ] ) ? $by_parent[ $parent ] : array() as $node ) {
			if ( ! empty( $node['group'] ) || in_array( $node['id'], $skip, true ) ) {
				continue;
			}
			$text = $label( $node );
			if ( '' === $text ) {
				continue;
			}
			$children = array();
			$kids     = isset( $by_parent[ $node['id'] ] ) ? $by_parent[ $node['id'] ] : array();
			foreach ( $kids as $kid ) {
				$list = ! empty( $kid['group'] ) && isset( $by_parent[ $kid['id'] ] ) ? $by_parent[ $kid['id'] ] : array( $kid );
				foreach ( $list as $leaf ) {
					if ( ! empty( $leaf['group'] ) || empty( $leaf['href'] ) ) {
						continue;
					}
					$leaf_text = $label( $leaf );
					if ( '' !== $leaf_text ) {
						$children[] = array(
							'id'    => (string) $leaf['id'],
							'label' => $leaf_text,
							'href'  => (string) $leaf['href'],
						);
					}
				}
			}
			if ( empty( $node['href'] ) && ! $children ) {
				continue;
			}
			$items[] = array(
				'id'       => (string) $node['id'],
				'label'    => $text,
				'href'     => empty( $node['href'] ) ? '' : (string) $node['href'],
				'children' => $children,
			);
		}
	}
	return $items;
}

/**
 * Remember the toolbar's nodes. WordPress empties get_nodes() once the bar has
 * been drawn (it binds the nodes into a tree), and the shell header is printed
 * after that, so the nodes are copied just before the bar renders.
 *
 * @param array|null $set Nodes to store (internal).
 * @return array
 */
function w87cc_toolbar_nodes( $set = null ) {
	static $nodes = array();
	if ( null !== $set ) {
		$nodes = (array) $set;
	}
	return $nodes;
}

/**
 * Copy the nodes from the toolbar just before it renders.
 */
function w87cc_capture_toolbar() {
	global $wp_admin_bar;
	if ( is_object( $wp_admin_bar ) && method_exists( $wp_admin_bar, 'get_nodes' ) ) {
		w87cc_toolbar_nodes( (array) $wp_admin_bar->get_nodes() );
	}
}
add_action( 'wp_before_admin_bar_render', 'w87cc_capture_toolbar', 99999 );

/**
 * The toolbar tray, printed in the shell header when the toolbar is hidden.
 *
 * @return string
 */
function w87cc_toolbar_tray() {
	if ( ! w87cc_get( 'hide_toolbar' ) ) {
		return '';
	}
	$items = w87cc_toolbar_items( w87cc_toolbar_nodes() );
	if ( ! $items ) {
		return '';
	}
	$html = '';
	foreach ( $items as $item ) {
		$html .= '<div class="w87cc-tray__item">';
		$html .= $item['href']
			? sprintf( '<a href="%s">%s</a>', esc_url( $item['href'] ), esc_html( $item['label'] ) )
			: sprintf( '<span class="w87cc-tray__h">%s</span>', esc_html( $item['label'] ) );
		foreach ( $item['children'] as $child ) {
			$html .= sprintf( '<a class="w87cc-tray__sub" href="%s">%s</a>', esc_url( $child['href'] ), esc_html( $child['label'] ) );
		}
		$html .= '</div>';
	}
	return sprintf(
		'<details class="w87cc-pop w87cc-tray"><summary class="w87cc-iconbtn" title="%1$s">%2$s<span class="screen-reader-text">%1$s</span></summary><div class="w87cc-pop__menu w87cc-tray__menu">%3$s</div></details>',
		esc_attr__( 'Toolbar', 'w87-core' ),
		w87cc_icon( 'grid' ),
		$html
	);
}

/**
 * The bell: updates plus, when enabled, the notices inbox.
 *
 * @param array $updates Update counts.
 * @return string
 */
function w87cc_inbox( $updates ) {
	$can_update = current_user_can( 'update_plugins' ) || current_user_can( 'update_core' );
	$inbox      = (bool) w87cc_get( 'notice_inbox' );
	if ( ! $can_update && ! $inbox ) {
		return '';
	}
	$title = $updates['total']
		/* translators: %d: number of updates */
		? sprintf( _n( '%d update available', '%d updates available', $updates['total'], 'w87-core' ), $updates['total'] )
		: __( 'Everything is up to date', 'w87-core' );

	if ( ! $inbox ) {
		return sprintf(
			'<a class="w87cc-iconbtn" href="%1$s" title="%2$s">%3$s%4$s<span class="screen-reader-text">%2$s</span></a>',
			esc_url( admin_url( 'update-core.php' ) ),
			esc_attr( $title ),
			w87cc_icon( 'bell' ),
			$updates['total'] ? '<span class="w87cc-dot"></span>' : ''
		);
	}

	$rows = '';
	if ( $can_update ) {
		$rows .= sprintf( '<a class="w87cc-inbox__updates" href="%1$s">%2$s%3$s</a>', esc_url( admin_url( 'update-core.php' ) ), w87cc_icon( 'refresh' ), esc_html( $title ) );
	}
	return sprintf(
		'<details class="w87cc-pop w87cc-inbox" data-updates="%1$d"><summary class="w87cc-iconbtn" title="%2$s">%3$s%4$s<span class="w87cc-inbox__count" hidden></span><span class="screen-reader-text">%2$s</span></summary><div class="w87cc-pop__menu w87cc-inbox__menu">%5$s<p class="w87cc-inbox__h">%6$s</p><div class="w87cc-inbox__list" data-empty="%7$s"></div></div></details>',
		(int) $updates['total'],
		esc_attr__( 'Notifications', 'w87-core' ),
		w87cc_icon( 'bell' ),
		$updates['total'] ? '<span class="w87cc-dot"></span>' : '',
		$rows,
		esc_html__( 'Notices', 'w87-core' ),
		esc_attr__( 'No notices right now.', 'w87-core' )
	);
}
