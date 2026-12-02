<?php
/**
 * Plugins screen: stat cards, icons, version and status columns, toggle-style
 * auto-update switches and styled update notices.
 *
 * @package W87CommandCenter
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'W87CC_VERSION' ) ) {
	return;
}

/**
 * Installed plugin numbers.
 *
 * @return array
 */
function w87cc_plugin_numbers() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$all     = get_plugins();
	$active  = 0;
	foreach ( array_keys( $all ) as $file ) {
		if ( is_plugin_active( $file ) ) {
			$active++;
		}
	}
	$updates = get_site_transient( 'update_plugins' );
	$pending = 0;
	if ( $updates && ! empty( $updates->response ) ) {
		$pending = count( array_intersect_key( (array) $updates->response, $all ) );
	}
	$auto = array_intersect( (array) get_site_option( 'auto_update_plugins', array() ), array_keys( $all ) );
	return array(
		'total'    => count( $all ),
		'active'   => $active,
		'inactive' => count( $all ) - $active,
		'updates'  => $pending,
		'auto'     => count( $auto ),
	);
}

/**
 * Stat cards for the Plugins screen.
 *
 * @return array
 */
function w87cc_plugin_stats() {
	$n   = w87cc_plugin_numbers();
	$pct = $n['total'] ? (int) round( $n['active'] / $n['total'] * 100 ) : 0;
	return array(
		array(
			'label' => __( 'Total Plugins', 'w87-command-center' ),
			'value' => number_format_i18n( $n['total'] ),
			/* translators: 1: active, 2: inactive */
			'meta'  => sprintf( __( '%1$s Active • %2$s Inactive', 'w87-command-center' ), number_format_i18n( $n['active'] ), number_format_i18n( $n['inactive'] ) ),
			'icon'  => 'plug',
			'bar'   => $pct,
			'url'   => admin_url( 'plugins.php' ),
		),
		array(
			'label' => __( 'Active', 'w87-command-center' ),
			'value' => number_format_i18n( $n['active'] ),
			/* translators: %d: percent */
			'meta'  => sprintf( __( '%d%% of total', 'w87-command-center' ), $pct ),
			'icon'  => 'check',
			'bar'   => $pct,
			'url'   => admin_url( 'plugins.php?plugin_status=active' ),
		),
		array(
			'label' => __( 'Update Available', 'w87-command-center' ),
			'value' => number_format_i18n( $n['updates'] ),
			'meta'  => $n['updates'] ? _n( 'Plugin needs an update', 'Plugins need updates', $n['updates'], 'w87-command-center' ) : __( 'All up to date', 'w87-command-center' ),
			'icon'  => 'download',
			'bar'   => $n['total'] ? (int) round( $n['updates'] / $n['total'] * 100 ) : 0,
			'url'   => admin_url( 'plugins.php?plugin_status=upgrade' ),
		),
		array(
			'label' => __( 'Auto-updates', 'w87-command-center' ),
			'value' => number_format_i18n( $n['auto'] ),
			'meta'  => __( 'Enabled', 'w87-command-center' ),
			'icon'  => 'refresh',
			'bar'   => $n['total'] ? (int) round( $n['auto'] / $n['total'] * 100 ) : 0,
			'url'   => admin_url( 'plugins.php?plugin_status=auto-update-enabled' ),
		),
	);
}

/**
 * Hook into the Plugins screen.
 *
 * @param WP_Screen $screen Screen.
 */
function w87cc_plugins_screen( $screen ) {
	if ( ! w87cc_enabled() || 'plugins' !== $screen->id ) {
		return;
	}
	add_filter( 'manage_plugins_columns', 'w87cc_plugin_columns', 99999 );
	add_action( 'manage_plugins_custom_column', 'w87cc_plugin_cell', 10, 3 );
	add_action( 'admin_head', 'w87cc_plugin_icon_css' );
}
add_action( 'current_screen', 'w87cc_plugins_screen' );

/**
 * Add Version and Status columns before Auto-updates.
 *
 * @param array $columns Columns.
 * @return array
 */
function w87cc_plugin_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'auto-updates' === $key ) {
			$out['w87_version'] = __( 'Version', 'w87-command-center' );
			$out['w87_status']  = __( 'Status', 'w87-command-center' );
		}
		$out[ $key ] = $label;
	}
	if ( ! isset( $out['w87_version'] ) ) {
		$out['w87_version'] = __( 'Version', 'w87-command-center' );
		$out['w87_status']  = __( 'Status', 'w87-command-center' );
	}
	return $out;
}

/**
 * Column cells.
 *
 * @param string $column      Column.
 * @param string $plugin_file Plugin file.
 * @param array  $plugin_data Header data.
 */
function w87cc_plugin_cell( $column, $plugin_file, $plugin_data ) {
	if ( 'w87_version' === $column ) {
		$author = ! empty( $plugin_data['AuthorName'] ) ? $plugin_data['AuthorName'] : ( isset( $plugin_data['Author'] ) ? $plugin_data['Author'] : '' );
		printf(
			'<span class="w87cc-ver"><strong>%1$s</strong>%2$s</span>',
			esc_html( $plugin_data['Version'] ? 'v' . $plugin_data['Version'] : '—' ),
			$author ? '<small>' . esc_html( sprintf( /* translators: %s: author */ __( 'by %s', 'w87-command-center' ), wp_strip_all_tags( $author ) ) ) . '</small>' : ''
		);
	}
	if ( 'w87_status' === $column ) {
		$active  = is_plugin_active( $plugin_file );
		$updates = get_site_transient( 'update_plugins' );
		$has_up  = $updates && isset( $updates->response[ $plugin_file ] );
		echo '<span class="w87cc-pill is-' . ( $active ? 'ok' : 'muted' ) . '">' . ( $active ? esc_html__( 'Active', 'w87-command-center' ) : esc_html__( 'Inactive', 'w87-command-center' ) ) . '</span>';
		if ( $has_up ) {
			echo '<span class="w87cc-pill-note is-update">' . esc_html__( 'Update available', 'w87-command-center' ) . '</span>';
		}
	}
}

/**
 * Plugin icons: WordPress.org artwork when the update check supplied it,
 * otherwise a branded letter tile.
 */
function w87cc_plugin_icon_css() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$updates = get_site_transient( 'update_plugins' );
	$pool    = array();
	if ( $updates ) {
		foreach ( array( 'response', 'no_update' ) as $bucket ) {
			if ( ! empty( $updates->$bucket ) ) {
				foreach ( (array) $updates->$bucket as $file => $info ) {
					$info = (array) $info;
					if ( ! empty( $info['icons'] ) ) {
						$icons         = (array) $info['icons'];
						$pool[ $file ] = ! empty( $icons['svg'] ) ? $icons['svg'] : ( ! empty( $icons['2x'] ) ? $icons['2x'] : ( ! empty( $icons['1x'] ) ? $icons['1x'] : '' ) );
					}
				}
			}
		}
	}
	$tones = array( '#C90078,#7751AA', '#008FE0,#7751AA', '#7751AA,#09132F', '#E0329B,#F59E0B', '#0EA5E9,#22D3EE', '#9B5CF6,#C90078' );
	$css   = '';
	$i     = 0;
	foreach ( get_plugins() as $file => $data ) {
		$sel = '.plugins tr[data-plugin="' . esc_attr( $file ) . '"] .plugin-title::before';
		if ( ! empty( $pool[ $file ] ) ) {
			$css .= $sel . '{background-image:url("' . esc_url( $pool[ $file ] ) . '");content:""}';
		} else {
			$letter = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) $data['Name'] ), 0, 1 ) );
			$tone   = $tones[ abs( crc32( $file ) ) % count( $tones ) ];
			$css   .= $sel . '{content:"' . esc_attr( $letter ) . '";background-image:linear-gradient(135deg,' . $tone . ')}';
		}
		$i++;
	}
	echo '<style id="w87cc-plugin-icons">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
