<?php
/**
 * Drawn artwork for the Taso screens (SVG, no image files): a night
 * skyline, a howling wolf on a ridge, a spa still life and a float pod,
 * plus the small bookings chart. Photos chosen in Settings replace the
 * spa and float pod pictures.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Art.
 */
final class W87_Taso_Art {

	/**
	 * Night skyline with a sunset glow (for the header).
	 *
	 * @return string
	 */
	public static function skyline() {
		$b    = '';
		$x    = 0;
		$seed = 7;
		while ( $x < 1200 ) {
			$seed = ( $seed * 1103515245 + 12345 ) & 0x7fffffff;
			$w    = 18 + $seed % 34;
			$h    = 22 + ( $seed >> 8 ) % 70 + ( abs( 600 - $x ) < 260 ? ( $seed >> 4 ) % 60 : 0 );
			$b   .= '<rect x="' . $x . '" y="' . ( 120 - $h ) . '" width="' . $w . '" height="' . $h . '"/>';
			if ( 0 === ( $seed >> 3 ) % 5 ) {
				$b .= '<rect x="' . ( $x + (int) ( $w / 2 ) - 1 ) . '" y="' . ( 120 - $h - 16 ) . '" width="2" height="16"/>';
			}
			$win = '';
			for ( $wy = 120 - $h + 8; $wy < 116; $wy += 9 ) {
				for ( $wx = $x + 4; $wx < $x + $w - 4; $wx += 7 ) {
					if ( 0 === ( ( $wx * 31 + $wy * 17 + $seed ) % 7 ) ) {
						$win .= '<rect x="' . $wx . '" y="' . $wy . '" width="2" height="3"/>';
					}
				}
			}
			$b .= '<g fill="#ffc98a" opacity=".55">' . $win . '</g>';
			$x += $w + 2;
		}
		return '<svg class="t3-sky" viewBox="0 0 1200 120" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><defs><radialGradient id="t3sun" cx="50%" cy="100%" r="45%"><stop offset="0" stop-color="#ffb86b"/><stop offset=".35" stop-color="#ff4fa3" stop-opacity=".75"/><stop offset="1" stop-color="#ff4fa3" stop-opacity="0"/></radialGradient></defs><rect width="1200" height="120" fill="url(#t3sun)"/><g fill="#1a0f3d">' . $b . '</g></svg>';
	}

	/**
	 * Mountains, moon and a howling wolf (for the greeting).
	 *
	 * @return string
	 */
	public static function wolf() {
		return '<svg class="t3-wolf" viewBox="0 0 520 140" preserveAspectRatio="xMaxYMax meet" aria-hidden="true"><defs><linearGradient id="t3mtn" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5b3a8f"/><stop offset="1" stop-color="#1b1340" stop-opacity="0"/></linearGradient><radialGradient id="t3moon"><stop offset="0" stop-color="#ffd6f0"/><stop offset=".25" stop-color="#ff7ac8" stop-opacity=".55"/><stop offset="1" stop-color="#ff7ac8" stop-opacity="0"/></radialGradient></defs>' .
			'<circle cx="250" cy="40" r="62" fill="url(#t3moon)"/>' .
			'<path d="M0 140 L60 92 L95 112 L150 70 L205 104 L250 82 L300 110 L345 76 L380 96 L430 58 L470 88 L520 70 V140Z" fill="url(#t3mtn)" opacity=".7"/>' .
			'<path d="M150 140 L190 110 L222 98 L254 92 L290 100 L320 116 L350 140Z" fill="#120b2c"/>' .
			'<g transform="translate(224 30) scale(.62)" fill="#120b2c"><path d="M30 104 C26 88 26 72 32 60 C36 52 40 46 42 38 L45 26 L47 15 L51 22 L55 11 L58 21 C63 18 70 11 78 3 L81 6 C76 15 70 24 64 30 C61 33 61 39 62 45 C64 56 64 68 61 80 L60 96 L64 104 L55 104 L53 90 L50 88 L47 104 L40 104 L42 92 C38 96 34 100 30 104Z"/><path d="M33 100 C20 102 10 96 9 84 C15 92 23 95 32 92Z"/></g>' .
			'</svg>';
	}

	/**
	 * Spa still life: stones, candles, an orchid (for the banner).
	 *
	 * @return string
	 */
	public static function spa() {
		$petals = '';
		foreach ( array( 0, 72, 144, 216, 288 ) as $a ) {
			$petals .= '<ellipse cx="0" cy="-15" rx="10" ry="16" transform="rotate(' . $a . ')" fill="url(#t3pet)"/>';
		}
		return '<svg class="t3-spa" viewBox="0 0 440 140" preserveAspectRatio="xMidYMax meet" aria-hidden="true"><defs>' .
			'<radialGradient id="t3flame" cx="50%" cy="60%" r="50%"><stop offset="0" stop-color="#fff6c8"/><stop offset=".4" stop-color="#ffb347"/><stop offset="1" stop-color="#ff7a1a" stop-opacity="0"/></radialGradient>' .
			'<radialGradient id="t3glow"><stop offset="0" stop-color="#ffb347" stop-opacity=".55"/><stop offset="1" stop-color="#ffb347" stop-opacity="0"/></radialGradient>' .
			'<linearGradient id="t3stone" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4a4a5c"/><stop offset="1" stop-color="#0e0e16"/></linearGradient>' .
			'<linearGradient id="t3wax" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#f1d8b0"/><stop offset=".5" stop-color="#fff1d8"/><stop offset="1" stop-color="#d9b88c"/></linearGradient>' .
			'<radialGradient id="t3pet" cx="50%" cy="80%"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#ff9fe0"/><stop offset="1" stop-color="#d4148a"/></radialGradient>' .
			'<linearGradient id="t3towel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8f6fa8"/><stop offset="1" stop-color="#3b2a52"/></linearGradient></defs>' .
			'<ellipse cx="220" cy="134" rx="220" ry="10" fill="#000" opacity=".35"/>' .
			'<circle cx="92" cy="70" r="70" fill="url(#t3glow)"/><circle cx="160" cy="78" r="60" fill="url(#t3glow)"/>' .
			'<rect x="66" y="78" width="48" height="56" rx="4" fill="url(#t3wax)"/><ellipse cx="90" cy="78" rx="24" ry="5" fill="#fff4e0"/><rect x="89" y="64" width="2" height="12" fill="#3a2a1a"/><ellipse cx="90" cy="54" rx="7" ry="16" fill="url(#t3flame)"/>' .
			'<rect x="136" y="94" width="44" height="40" rx="4" fill="url(#t3wax)"/><ellipse cx="158" cy="94" rx="22" ry="5" fill="#fff4e0"/><rect x="157" y="81" width="2" height="11" fill="#3a2a1a"/><ellipse cx="158" cy="72" rx="6" ry="14" fill="url(#t3flame)"/>' .
			'<rect x="300" y="104" width="140" height="30" rx="14" fill="url(#t3towel)"/><path d="M308 112 H432 M308 122 H432" stroke="#b79ad0" stroke-width="1.5" opacity=".5"/>' .
			'<ellipse cx="250" cy="122" rx="62" ry="16" fill="url(#t3stone)"/><ellipse cx="256" cy="100" rx="50" ry="14" fill="url(#t3stone)"/><ellipse cx="250" cy="81" rx="38" ry="12" fill="url(#t3stone)"/><ellipse cx="246" cy="65" rx="26" ry="9" fill="url(#t3stone)"/>' .
			'<path d="M286 70 C300 50 316 40 330 36" stroke="#3f6b3a" stroke-width="3" fill="none"/>' .
			'<g transform="translate(330 40)">' . $petals . '<circle r="6" fill="#ffd54a"/><circle r="3" fill="#d4148a"/></g>' .
			'</svg>';
	}

	/**
	 * A float pod with a soft blue glow (for Get started).
	 *
	 * @return string
	 */
	public static function pod() {
		return '<svg class="t3-pod" viewBox="0 0 260 150" preserveAspectRatio="xMaxYMax meet" aria-hidden="true"><defs>' .
			'<radialGradient id="t3water" cx="50%" cy="40%"><stop offset="0" stop-color="#8ff3ff"/><stop offset=".6" stop-color="#1e9bff"/><stop offset="1" stop-color="#0b3a8a"/></radialGradient>' .
			'<linearGradient id="t3shell" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f4f1fb"/><stop offset="1" stop-color="#9d93b8"/></linearGradient>' .
			'<radialGradient id="t3halo"><stop offset="0" stop-color="#36c6ff" stop-opacity=".5"/><stop offset="1" stop-color="#36c6ff" stop-opacity="0"/></radialGradient></defs>' .
			'<ellipse cx="150" cy="100" rx="120" ry="60" fill="url(#t3halo)"/>' .
			'<ellipse cx="150" cy="140" rx="104" ry="9" fill="#000" opacity=".35"/>' .
			'<path d="M50 104 C50 78 92 66 150 66 C208 66 250 78 250 104 C250 128 210 140 150 140 C90 140 50 128 50 104Z" fill="url(#t3shell)"/>' .
			'<ellipse cx="150" cy="96" rx="86" ry="20" fill="url(#t3water)"/>' .
			'<path d="M70 92 C70 44 110 20 160 22 C206 24 232 52 232 86 C214 66 186 58 150 58 C112 58 84 70 70 92Z" fill="url(#t3shell)" opacity=".95"/>' .
			'<path d="M86 84 C96 60 122 44 160 44" stroke="#36c6ff" stroke-width="3" fill="none" opacity=".8"/>' .
			'<rect x="10" y="118" width="40" height="22" rx="5" fill="#d9d2ea" opacity=".85"/><rect x="14" y="110" width="32" height="10" rx="4" fill="#efe9f8" opacity=".9"/>' .
			'</svg>';
	}

	/**
	 * Area chart of a series. Pure.
	 *
	 * @param int[] $vals Values.
	 * @return string
	 */
	public static function spark( array $vals ) {
		$n   = max( 2, count( $vals ) );
		$max = max( 1, max( $vals ? $vals : array( 0 ) ) );
		$pts = array();
		foreach ( array_values( $vals ) as $i => $v ) {
			$pts[] = round( $i / ( $n - 1 ) * 240, 1 ) . ',' . round( 54 - $v / $max * 46, 1 );
		}
		$line = implode( ' ', $pts );
		return '<svg class="t3-spark" viewBox="0 0 240 60" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="t3area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff4fd8" stop-opacity=".55"/><stop offset="1" stop-color="#ff4fd8" stop-opacity="0"/></linearGradient></defs>' .
			'<polygon points="0,60 ' . esc_attr( $line ) . ' 240,60" fill="url(#t3area)"/><polyline points="' . esc_attr( $line ) . '" fill="none" stroke="#ff6be0" stroke-width="2.2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></svg>';
	}
}
