<?php
/**
 * The Viza page format: [w87_*] shortcodes in the page content, like Avada.
 *
 *     [w87_section bg="gradient"][w87_column width="1/2"]
 *         [w87_heading tag="h1"]The power of WordPress[/w87_heading]
 *     [/w87_column][/w87_section]
 *
 * This class turns that text into the editor's tree and back. Pure: no
 * WordPress calls, so it is unit tested on its own.
 *
 * A node is array( 'id' => string, 'type' => string, 'atts' => array,
 * 'content' => string, 'children' => array ). Containers (section, column)
 * have children; other elements may have text content.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Format.
 */
final class W87_Viza_Format {

	const PREFIX = 'w87_';

	/**
	 * Shortcodes to a tree.
	 *
	 * @param string   $text       Page content.
	 * @param string[] $containers Types that hold other elements.
	 * @return array Nodes.
	 */
	public static function parse( $text, array $containers = array( 'section', 'column' ) ) {
		$text  = (string) $text;
		$root  = array( 'children' => array() );
		$stack = array( &$root );
		$pos   = 0;
		$n     = 0;
		$re    = '#\[(/?)' . self::PREFIX . '([a-z][a-z0-9_]*)((?:\s+[a-z_]+="[^"]*")*)\s*(/?)\]#';
		while ( preg_match( $re, $text, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
			$tag_at  = $m[0][1];
			$between = substr( $text, $pos, $tag_at - $pos );
			$pos     = $tag_at + strlen( $m[0][0] );
			$closing = '/' === $m[1][0];
			$type    = $m[2][0];
			$self    = '/' === $m[4][0];
			$top     = &$stack[ count( $stack ) - 1 ];

			if ( $closing ) {
				if ( isset( $top['type'] ) && $top['type'] !== $type && ! in_array( $top['type'], $containers, true ) ) {
					// A stray closing tag inside text stays text.
					$top['content'] .= $between . $m[0][0];
					unset( $top );
					continue;
				}
				if ( count( $stack ) > 1 && isset( $top['type'] ) && $top['type'] === $type ) {
					if ( ! in_array( $type, $containers, true ) ) {
						$top['content'] = self::trim_content( $top['content'] . $between );
					}
					array_pop( $stack );
				}
				unset( $top );
				continue;
			}
			if ( isset( $top['type'] ) && ! in_array( $top['type'], $containers, true ) ) {
				// Inside a text element: a W87 tag here is just text.
				$top['content'] .= $between . $m[0][0];
				unset( $top );
				continue;
			}
			$node                = array(
				'id'       => 'n' . ( ++$n ),
				'type'     => $type,
				'atts'     => self::parse_atts( $m[3][0] ),
				'content'  => '',
				'children' => array(),
			);
			$top['children'][]   = $node;
			$index               = count( $top['children'] ) - 1;
			if ( ! $self ) {
				$stack[] = &$top['children'][ $index ];
			}
			unset( $top );
		}
		return $root['children'];
	}

	/**
	 * Attributes: name="value" pairs, values entity-encoded. Pure.
	 *
	 * @param string $raw Attribute text.
	 * @return array<string,string>
	 */
	public static function parse_atts( $raw ) {
		$out = array();
		if ( preg_match_all( '#([a-z_]+)="([^"]*)"#', (string) $raw, $all, PREG_SET_ORDER ) ) {
			foreach ( $all as $a ) {
				$out[ $a[1] ] = self::decode( $a[2] );
			}
		}
		return $out;
	}

	/**
	 * A tree to shortcodes. Empty attribute values are left out.
	 *
	 * @param array    $nodes      Nodes.
	 * @param string[] $containers Container types.
	 * @param int      $depth      Indent depth (sections start a line).
	 * @return string
	 */
	public static function serialize( array $nodes, array $containers = array( 'section', 'column' ), $depth = 0 ) {
		$out = '';
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) || empty( $node['type'] ) || ! preg_match( '/^[a-z][a-z0-9_]*$/', (string) $node['type'] ) ) {
				continue;
			}
			$tag  = self::PREFIX . $node['type'];
			$atts = '';
			foreach ( isset( $node['atts'] ) && is_array( $node['atts'] ) ? $node['atts'] : array() as $k => $v ) {
				if ( ! preg_match( '/^[a-z_]+$/', (string) $k ) || is_array( $v ) || null === $v || '' === (string) $v ) {
					continue;
				}
				if ( is_bool( $v ) ) {
					$v = $v ? '1' : '';
					if ( '' === $v ) {
						continue;
					}
				}
				$atts .= ' ' . $k . '="' . self::encode( (string) $v ) . '"';
			}
			if ( in_array( $node['type'], $containers, true ) ) {
				$inner = self::serialize( isset( $node['children'] ) ? (array) $node['children'] : array(), $containers, $depth + 1 );
				$out  .= '[' . $tag . $atts . ']' . $inner . '[/' . $tag . ']';
			} else {
				$content = isset( $node['content'] ) ? (string) $node['content'] : '';
				$out    .= '' === $content
					? '[' . $tag . $atts . ' /]'
					: '[' . $tag . $atts . ']' . self::protect( $content ) . '[/' . $tag . ']';
			}
			if ( 0 === $depth ) {
				$out .= "\n\n";
			}
		}
		return 0 === $depth ? rtrim( $out ) . ( $out ? "\n" : '' ) : $out;
	}

	/**
	 * Encode an attribute value so quotes and brackets cannot end it. Pure.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function encode( $v ) {
		return str_replace( array( '&', '"', '[', ']', '<', '>', "\r\n", "\r", "\n" ), array( '&amp;', '&quot;', '&#91;', '&#93;', '&lt;', '&gt;', '&#10;', '&#10;', '&#10;' ), (string) $v );
	}

	/**
	 * Decode an attribute value. Pure.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function decode( $v ) {
		return str_replace( array( '&quot;', '&#91;', '&#93;', '&lt;', '&gt;', '&#10;', '&amp;' ), array( '"', '[', ']', '<', '>', "\n", '&' ), (string) $v );
	}

	/**
	 * Text content: square brackets become entities, so text can never open
	 * or close a shortcode. They show as [ and ] on the page. Pure.
	 *
	 * @param string $html Content.
	 * @return string
	 */
	public static function protect( $html ) {
		return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), (string) $html );
	}

	/**
	 * Remove the blank lines and stray paragraph tags editors add around
	 * shortcode text. Pure.
	 *
	 * @param string $html Content.
	 * @return string
	 */
	public static function trim_content( $html ) {
		$html = trim( (string) $html );
		$html = preg_replace( '#^(</p>\s*)+|(\s*<p>)+$#', '', $html );
		return trim( (string) $html );
	}

	/**
	 * Whether content uses the Viza format. Pure.
	 *
	 * @param string $text Content.
	 * @return bool
	 */
	public static function is_viza( $text ) {
		return false !== strpos( (string) $text, '[' . self::PREFIX . 'section' );
	}
}
