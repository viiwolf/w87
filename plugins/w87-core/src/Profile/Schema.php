<?php
/**
 * The W87 site profile schema.
 *
 * @package W87Core
 */

namespace W87\Core\Profile;

defined( 'ABSPATH' ) || exit;

/**
 * Describes the one versioned settings document that W87 products share.
 * Pure functions only, so the whole class is unit tested.
 *
 * The profile holds choices, never secrets: no passwords, keys or customer data.
 * Redirect settings stay in w87_core_settings on purpose, so an imported profile
 * can never switch redirects on.
 */
final class Schema {

	const VERSION = 1;

	const MODULES = array( 'lumi', 'sona', 'tema', 'viza', 'medi', 'noto', 'forj', 'taso' );

	const APPEARANCES = array( 'auto', 'light', 'dark' );

	/**
	 * Brand colour names.
	 *
	 * @var string[]
	 */
	const COLORS = array( 'navy', 'magenta', 'cyan', 'pink', 'light', 'highlight' );

	/**
	 * Default profile.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'schema'       => self::VERSION,
			'site'         => array(
				'label' => '',
				'email' => '',
			),
			'modules'      => array_fill_keys( self::MODULES, false ),
			'client'       => array(
				'nav_hidden' => array(),
				'labels'     => array(),
				'welcome'    => '',
				'template'   => '',
				'guided'     => \W87\Core\ClientCenter::blank(),
			),
			'branding'     => array(
				'colors'     => array_fill_keys( self::COLORS, '' ),
				'font'       => '',
				'appearance' => '',
			),
			'integrations' => array(),
			'kit'          => '',
		);
	}

	/**
	 * Clean an incoming profile. Unknown keys are dropped and reported.
	 *
	 * @param mixed $input Raw profile.
	 * @return array{0:array<string,mixed>,1:string[]} Clean profile and warnings.
	 */
	public static function sanitize( $input ) {
		$warnings = array();
		$out      = self::defaults();
		if ( ! is_array( $input ) ) {
			return array( $out, array( 'The profile is not an object. Defaults were used.' ) );
		}

		foreach ( array_keys( $input ) as $key ) {
			if ( ! array_key_exists( $key, $out ) ) {
				$warnings[] = sprintf( 'Unknown setting "%s" was ignored.', self::plain( $key ) );
			}
		}

		if ( isset( $input['site']['label'] ) ) {
			$out['site']['label'] = self::text( $input['site']['label'], 80 );
		}

		if ( isset( $input['site']['email'] ) && '' !== $input['site']['email'] ) {
			$out['site']['email'] = self::email( $input['site']['email'] );
			if ( '' === $out['site']['email'] ) {
				$warnings[] = 'The contact email is not a valid email address and was ignored.';
			}
		}

		if ( isset( $input['modules'] ) && is_array( $input['modules'] ) ) {
			foreach ( $input['modules'] as $id => $on ) {
				if ( in_array( $id, self::MODULES, true ) ) {
					$out['modules'][ $id ] = (bool) $on;
				} else {
					$warnings[] = sprintf( 'Unknown module "%s" was ignored.', self::plain( $id ) );
				}
			}
		}

		if ( isset( $input['client'] ) && is_array( $input['client'] ) ) {
			$client = $input['client'];
			if ( isset( $client['nav_hidden'] ) && is_array( $client['nav_hidden'] ) ) {
				$out['client']['nav_hidden'] = array_values( array_unique( array_filter( array_map( array( __CLASS__, 'key' ), $client['nav_hidden'] ) ) ) );
			}
			if ( isset( $client['labels'] ) && is_array( $client['labels'] ) ) {
				foreach ( $client['labels'] as $id => $label ) {
					$id = self::key( $id );
					if ( '' !== $id && is_scalar( $label ) ) {
						$out['client']['labels'][ $id ] = self::text( $label, 60 );
					}
				}
			}
			if ( isset( $client['welcome'] ) ) {
				$out['client']['welcome'] = self::text( $client['welcome'], 280 );
			}
			if ( isset( $client['template'] ) ) {
				$out['client']['template'] = self::key( $client['template'] );
			}
			if ( isset( $client['guided'] ) ) {
				$out['client']['guided'] = \W87\Core\ClientCenter::sanitize( $client['guided'], $warnings );
			}
		}

		if ( isset( $input['branding'] ) && is_array( $input['branding'] ) ) {
			$branding = $input['branding'];
			if ( isset( $branding['colors'] ) && is_array( $branding['colors'] ) ) {
				foreach ( self::COLORS as $name ) {
					if ( ! isset( $branding['colors'][ $name ] ) || '' === $branding['colors'][ $name ] ) {
						continue;
					}
					$hex = self::hex( $branding['colors'][ $name ] );
					if ( '' === $hex ) {
						$warnings[] = sprintf( 'Color "%s" is not a hex color and was ignored.', $name );
					}
					$out['branding']['colors'][ $name ] = $hex;
				}
			}
			if ( isset( $branding['font'] ) ) {
				$out['branding']['font'] = self::font( $branding['font'] );
			}
			if ( isset( $branding['appearance'] ) && '' !== $branding['appearance'] ) {
				$appearance = self::appearance( $branding['appearance'] );
				if ( '' === $appearance ) {
					$warnings[] = 'Appearance must be auto, light or dark and was ignored.';
				}
				$out['branding']['appearance'] = $appearance;
			}
		}

		if ( isset( $input['integrations'] ) && is_array( $input['integrations'] ) ) {
			foreach ( $input['integrations'] as $id => $on ) {
				$id = self::key( $id );
				if ( '' !== $id ) {
					$out['integrations'][ $id ] = (bool) $on;
				}
			}
		}

		if ( isset( $input['kit'] ) ) {
			$out['kit'] = self::key( $input['kit'] );
		}

		return array( $out, $warnings );
	}

	/**
	 * A plain email address, or ''. Pure.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function email( $value ) {
		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		return strlen( $value ) <= 120 && false !== filter_var( $value, FILTER_VALIDATE_EMAIL ) ? $value : '';
	}

	/**
	 * Flattened differences between two profiles, for the import preview.
	 *
	 * @param array $current  Current profile.
	 * @param array $proposed Proposed profile.
	 * @return array<int,array{path:string,from:string,to:string}>
	 */
	public static function diff( array $current, array $proposed ) {
		$a     = self::flatten( $current );
		$b     = self::flatten( $proposed );
		$paths = array_unique( array_merge( array_keys( $a ), array_keys( $b ) ) );
		sort( $paths );
		$out = array();
		foreach ( $paths as $path ) {
			$from = array_key_exists( $path, $a ) ? $a[ $path ] : '';
			$to   = array_key_exists( $path, $b ) ? $b[ $path ] : '';
			if ( $from !== $to ) {
				$out[] = array(
					'path' => $path,
					'from' => $from,
					'to'   => $to,
				);
			}
		}
		return $out;
	}

	/**
	 * Flatten to dotted paths with string values. Lists become comma lists.
	 *
	 * @param array  $data   Data.
	 * @param string $prefix Path prefix.
	 * @return array<string,string>
	 */
	public static function flatten( array $data, $prefix = '' ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			$path = '' === $prefix ? (string) $key : $prefix . '.' . $key;
			if ( is_array( $value ) && ! empty( $value ) && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
				$out = array_merge( $out, self::flatten( $value, $path ) );
			} elseif ( is_array( $value ) && array_filter( $value, 'is_array' ) ) {
				// A list of records, such as quick actions: one path per item.
				foreach ( $value as $i => $item ) {
					$out = array_merge( $out, is_array( $item ) ? self::flatten( $item, $path . '.' . $i ) : array( $path . '.' . $i => (string) $item ) );
				}
			} elseif ( is_array( $value ) ) {
				$out[ $path ] = implode( ', ', array_map( 'strval', $value ) );
			} elseif ( is_bool( $value ) ) {
				$out[ $path ] = $value ? 'on' : 'off';
			} else {
				$out[ $path ] = (string) $value;
			}
		}
		return $out;
	}

	/**
	 * Lowercase key: letters, digits, dash and underscore.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function key( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		return substr( (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ), 0, 64 );
	}

	/**
	 * A #rrggbb color, or empty.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function hex( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = strtolower( trim( $value ) );
		if ( preg_match( '/^#([0-9a-f]{3})$/', $value, $m ) ) {
			$value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		}
		return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : '';
	}

	/**
	 * Shared appearance: auto (follow the system), light or dark. '' when invalid.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function appearance( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $value, self::APPEARANCES, true ) ? $value : '';
	}

	/**
	 * A font family name: letters, digits, spaces and dashes.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function font( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		return trim( substr( (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', $value ), 0, 60 ) );
	}

	/**
	 * Plain single-line text with no tags.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Maximum length.
	 * @return string
	 */
	private static function text( $value, $max ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $value ) ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * A key safe to show in a warning.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function plain( $value ) {
		return substr( (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value ), 0, 40 );
	}
}
