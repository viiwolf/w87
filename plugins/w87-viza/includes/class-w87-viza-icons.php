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
		'handshake' => array( 'M2 12l4-4 4 2 4-3 4 3 4 4', 'M6 8v6l5 4 3-2 3 2 3-3', 'M10 15l2 2', 'M13 13l2 2' ),
		'target'   => array( 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 'M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 'M12 12h.01' ),
		'document' => array( 'M6 3h9l4 4v14H6z', 'M14 3v5h5', 'M9 13h6', 'M9 17h4' ),
		'database' => array( 'M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3z', 'M4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6', 'M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3' ),
		'scales'   => array( 'M12 3v18', 'M7 21h10', 'M4 7h16', 'M4 7l-2 6a3 3 0 0 0 6 0z', 'M20 7l2 6a3 3 0 0 1-6 0z' ),
		'search'   => array( 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z', 'M21 21l-5-5' ),
		'trend'    => array( 'M3 20h18', 'M4 16l5-5 4 3 7-8', 'M15 6h5v5' ),
		'trophy'   => array( 'M8 4h8v5a4 4 0 0 1-8 0z', 'M8 6H4v1a4 4 0 0 0 4 4', 'M16 6h4v1a4 4 0 0 1-4 4', 'M12 13v4', 'M8 21h8', 'M10 17h4v4h-4z' ),
		'building' => array( 'M4 21V5l8-2v18', 'M12 8l8 2v11', 'M2 21h20', 'M7 8h2', 'M7 12h2', 'M7 16h2', 'M15 13h2', 'M15 17h2' ),
		'bridge'   => array( 'M2 17h20', 'M6 6v14', 'M18 6v14', 'M6 8c2 4 4 6 6 6s4-2 6-6', 'M2 12c1.5 0 3-1 4-2', 'M22 12c-1.5 0-3-1-4-2' ),
		'palm'     => array( 'M12 22V11', 'M12 11C10 7 6 6 3 7', 'M12 11c2-4 6-5 9-4', 'M12 11c-1-3-4-6-7-6', 'M12 11c1-3 4-6 7-6', 'M8 22h8' ),
		'linkedin' => array( 'M4 4h16v16H4z', 'M8 10v6', 'M8 7h.01', 'M12 16v-6', 'M12 12.5c0-1.5 1-2.5 2.2-2.5S16 11 16 12.5V16' ),
		'briefcase' => array( 'M3 7h18v13H3z', 'M8 7V4h8v3', 'M3 12h18' ),
		'bulb'     => array( 'M9 18h6', 'M10 21h4', 'M12 3a6 6 0 0 0-4 10.5c.8.8 1 1.5 1 2.5h6c0-1 .2-1.7 1-2.5A6 6 0 0 0 12 3z' ),
		'coins'    => array( 'M8 9c3.3 0 6-1.1 6-2.5S11.3 4 8 4 2 5.1 2 6.5 4.7 9 8 9z', 'M2 6.5v4C2 11.9 4.7 13 8 13s6-1.1 6-2.5', 'M10 15.5c.6.1 1.3.1 2 .1 3.3 0 6-1.1 6-2.5', 'M14 9.6c2.3.3 4 1.2 4 2.4v5c0 1.4-2.7 2.5-6 2.5s-6-1.1-6-2.5V13' ),
		'video'    => array( 'M3 6h13v12H3z', 'M16 10l5-3v10l-5-3' ),
		'megaphone' => array( 'M3 10v4h4l8 5V5L7 10z', 'M18 9a4 4 0 0 1 0 6' ),
		'gear'     => array( 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 0 0 5 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z' ),
		'arrow'    => array( 'M4 12h16', 'M14 6l6 6-6 6' ),
		'quote'    => array( 'M10 7H5v6h4c0 2-1 3-3 4', 'M20 7h-5v6h4c0 2-1 3-3 4' ),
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
