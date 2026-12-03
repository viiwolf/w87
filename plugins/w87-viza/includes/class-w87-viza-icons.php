<?php
/**
 * Line icons for Viza elements, drawn as inline SVG.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icons.
 */
final class W87_Viza_Icons {

	/**
	 * Name => SVG path data (24 x 24, stroked).
	 */
	const PATHS = array(
		'star'     => array( 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9z' ),
		'sparkle'  => array( 'M12 3c.6 4.6 3.4 7.4 8 8-4.6.6-7.4 3.4-8 8-.6-4.6-3.4-7.4-8-8 4.6-.6 7.4-3.4 8-8z' ),
		'monitor'  => array( 'M3 4h18v12H3z', 'M8 20h8', 'M12 16v4' ),
		'layers'   => array( 'M12 3 2 8l10 5 10-5-10-5z', 'M2 13l10 5 10-5', 'M2 18l10 5 10-5' ),
		'palette'  => array( 'M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.9 1.2-1.8-.5-1-.1-2.2 1.1-2.2H17a4 4 0 0 0 4-4c0-5.5-4-10-9-10z', 'M7.5 11.5h.01', 'M10 7.5h.01', 'M14.5 7.5h.01' ),
		'rocket'   => array( 'M5 15c-1.5 1.5-2 5-2 5s3.5-.5 5-2', 'M9 11a12 12 0 0 1 11-8 12 12 0 0 1-8 11l-3 1-1-1z', 'M15 9h.01' ),
		'heart'    => array( 'M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z' ),
		'shield'   => array( 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z', 'M9 12l2 2 4-4' ),
		'chat'     => array( 'M4 5h16v11H8l-4 4z' ),
		'bolt'     => array( 'M13 2 4 14h7l-1 8 9-12h-7z' ),
		'check'    => array( 'M4 12l5 5L20 6' ),
		'pin'      => array( 'M12 22s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12z', 'M12 10h.01' ),
		'phone'    => array( 'M5 3h4l2 5-3 2a11 11 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z' ),
		'mail'     => array( 'M3 5h18v14H3z', 'M3 6l9 7 9-7' ),
		'calendar' => array( 'M3 5h18v16H3z', 'M3 10h18', 'M8 3v4', 'M16 3v4' ),
		'camera'   => array( 'M3 7h4l2-3h6l2 3h4v13H3z', 'M12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z' ),
		'music'    => array( 'M9 18V5l12-2v13', 'M6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'M18 19a3 3 0 1 0 0-6 3 3 0 0 0 0 6z' ),
		'cart'     => array( 'M3 4h2l2.5 11h11L21 7H6.5', 'M9 20h.01', 'M18 20h.01' ),
		'leaf'     => array( 'M5 21c0-9 5-15 16-16-1 11-7 16-16 16z', 'M5 21l8-8' ),
		'globe'    => array( 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 'M3 12h18', 'M12 3c3 3.5 3 14.5 0 18', 'M12 3c-3 3.5-3 14.5 0 18' ),
		'users'    => array( 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 'M2 21c0-4 3-6 7-6s7 2 7 6', 'M17 11a3 3 0 1 0 0-6', 'M22 21c0-3-2-5-5-5.5' ),
		'clock'    => array( 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 'M12 7v5l3 2' ),
		'tools'    => array( 'M14 7l3-3 3 3-3 3', 'M4 20l9-9', 'M15 4a4 4 0 0 0-5 5L4 15l5 5 6-6a4 4 0 0 0 5-5' ),
		'chart'    => array( 'M4 20V10', 'M10 20V4', 'M16 20v-7', 'M22 20H2' ),
	);

	/**
	 * One icon as SVG.
	 *
	 * @param string $name Icon.
	 * @param int    $size Pixels.
	 * @return string
	 */
	public static function svg( $name, $size = 40 ) {
		$paths = isset( self::PATHS[ $name ] ) ? self::PATHS[ $name ] : self::PATHS['star'];
		$size  = max( 12, min( 240, (int) $size ) );
		$out   = '<svg class="w87v-svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">';
		foreach ( $paths as $d ) {
			$out .= '<path d="' . esc_attr( $d ) . '"/>';
		}
		return $out . '</svg>';
	}

	/**
	 * Every icon as SVG, for the editor's icon picker.
	 *
	 * @return array<string,string>
	 */
	public static function all() {
		$out = array();
		foreach ( array_keys( self::PATHS ) as $name ) {
			$out[ $name ] = self::svg( $name, 22 );
		}
		return $out;
	}
}
