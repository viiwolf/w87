<?php
/**
 * W87 Noto brands: names, palettes and logos.
 *
 * @package W87Core
 */

namespace W87\Core\Noto;

use W87\Core\Profile\Profile;
use W87\Core\Profile\Schema;
use W87\Core\Tokens;

defined( 'ABSPATH' ) || exit;

/**
 * One source of truth: the active brand's colours ARE the Site Profile's
 * branding colours, which the token layer already turns into CSS for every
 * W87 screen. Noto keeps the other brands (and every brand's name and logos)
 * in its own option and swaps colours into the profile when a brand becomes
 * active. Logos are Media Library attachments, used exactly as uploaded.
 */
final class Brands {

	const OPTION = 'w87_noto';
	const MAX    = 20;

	/**
	 * Noto colour role => Site Profile colour name.
	 */
	const ROLES = array(
		'primary'   => 'magenta',
		'secondary' => 'cyan',
		'accent'    => 'pink',
		'deep'      => 'navy',
		'light'     => 'light',
		'highlight' => 'highlight',
	);

	/**
	 * Logo slots.
	 */
	const LOGOS = array( 'primary', 'dark', 'mark', 'favicon', 'banner' );

	/**
	 * Profile.
	 *
	 * @var Profile
	 */
	private $profile;

	/**
	 * Constructor.
	 *
	 * @param Profile $profile Profile.
	 */
	public function __construct( Profile $profile ) {
		$this->profile = $profile;
	}

	/**
	 * The W87 palette by role. Pure.
	 *
	 * @return array<string,string>
	 */
	public static function default_colors() {
		$d   = Tokens::defaults()['colors'];
		$out = array();
		foreach ( self::ROLES as $role => $name ) {
			$out[ $role ] = $d[ $name ];
		}
		return $out;
	}

	/**
	 * A clean brand record. Pure.
	 *
	 * @param mixed  $raw Raw record.
	 * @param string $id  Brand ID.
	 * @return array{id:string,name:string,colors:array<string,string>,logos:array<string,int>,folder:int,updated:int}
	 */
	public static function clean_brand( $raw, $id ) {
		$raw    = is_array( $raw ) ? $raw : array();
		$colors = self::default_colors();
		if ( isset( $raw['colors'] ) && is_array( $raw['colors'] ) ) {
			foreach ( array_keys( $colors ) as $role ) {
				$hex = isset( $raw['colors'][ $role ] ) ? Schema::hex( $raw['colors'][ $role ] ) : '';
				if ( '' !== $hex ) {
					$colors[ $role ] = $hex;
				}
			}
		}
		$logos = array();
		foreach ( self::LOGOS as $slot ) {
			$logos[ $slot ] = isset( $raw['logos'][ $slot ] ) ? max( 0, (int) $raw['logos'][ $slot ] ) : 0;
		}
		$name = isset( $raw['name'] ) && is_scalar( $raw['name'] ) ? trim( wp_strip_all_tags( (string) $raw['name'] ) ) : '';
		return array(
			'id'      => $id,
			'name'    => '' !== $name ? mb_substr( $name, 0, 60 ) : __( 'Untitled brand', 'w87-core' ),
			'colors'  => $colors,
			'logos'   => $logos,
			'folder'  => isset( $raw['folder'] ) ? max( 0, (int) $raw['folder'] ) : 0,
			'updated' => isset( $raw['updated'] ) ? max( 0, (int) $raw['updated'] ) : 0,
		);
	}

	/**
	 * A clean option. Pure. Always holds at least one brand and a valid active ID.
	 *
	 * @param mixed  $raw     Raw option.
	 * @param string $fallback Name for the first brand.
	 * @return array{active:string,brands:array<string,array>}
	 */
	public static function clean( $raw, $fallback = 'W87' ) {
		$raw    = is_array( $raw ) ? $raw : array();
		$brands = array();
		if ( isset( $raw['brands'] ) && is_array( $raw['brands'] ) ) {
			foreach ( $raw['brands'] as $id => $brand ) {
				$id = Schema::key( $id );
				if ( '' !== $id && count( $brands ) < self::MAX ) {
					$brands[ $id ] = self::clean_brand( $brand, $id );
				}
			}
		}
		if ( ! $brands ) {
			$brands['w87'] = self::clean_brand( array( 'name' => $fallback ), 'w87' );
		}
		$active = isset( $raw['active'] ) ? Schema::key( $raw['active'] ) : '';
		if ( ! isset( $brands[ $active ] ) ) {
			$active = (string) array_key_first( $brands );
		}
		return array(
			'active' => $active,
			'brands' => $brands,
		);
	}

	/**
	 * A new ID from a name that is not taken yet. Pure.
	 *
	 * @param string   $name  Name.
	 * @param string[] $taken IDs in use.
	 * @return string
	 */
	public static function new_id( $name, array $taken ) {
		$base = Schema::key( str_replace( ' ', '-', strtolower( (string) $name ) ) );
		$base = '' !== $base ? substr( $base, 0, 40 ) : 'brand';
		$id   = $base;
		$n    = 2;
		while ( in_array( $id, $taken, true ) ) {
			$id = $base . '-' . $n;
			++$n;
		}
		return $id;
	}

	/**
	 * WCAG contrast ratio between two hex colours, one decimal. Pure.
	 *
	 * @param string $a Hex.
	 * @param string $b Hex.
	 * @return float
	 */
	public static function contrast( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return round( ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 ), 1 );
	}

	/**
	 * Relative luminance. Pure.
	 *
	 * @param string $hex Hex.
	 * @return float
	 */
	private static function luminance( $hex ) {
		$hex = ltrim( (string) Schema::hex( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return 0.0;
		}
		$c = array();
		foreach ( array( 0, 2, 4 ) as $i ) {
			$v   = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/**
	 * The better text colour on a background, with its ratio and grade. Pure.
	 *
	 * @param string $bg Background hex.
	 * @return array{text:string,ratio:float,grade:string} grade: aa, large or fail.
	 */
	public static function readable( $bg ) {
		$white = self::contrast( $bg, '#ffffff' );
		$navy  = self::contrast( $bg, Tokens::defaults()['colors']['navy'] );
		$text  = $white >= $navy ? '#ffffff' : 'navy';
		$ratio = max( $white, $navy );
		return array(
			'text'  => $text,
			'ratio' => $ratio,
			'grade' => $ratio >= 4.5 ? 'aa' : ( $ratio >= 3 ? 'large' : 'fail' ),
		);
	}

	/**
	 * Profile colours => role colours. Pure.
	 *
	 * @param array $profile_colors Profile branding colours (may be empty strings).
	 * @return array<string,string>
	 */
	public static function from_profile( array $profile_colors ) {
		$resolved = Tokens::resolve( array( 'colors' => $profile_colors ) )['colors'];
		$out      = array();
		foreach ( self::ROLES as $role => $name ) {
			$out[ $role ] = $resolved[ $name ];
		}
		return $out;
	}

	/**
	 * Role colours => profile colours. Defaults are stored as empty, so a
	 * default palette prints no extra CSS. Pure.
	 *
	 * @param array $colors Role colours.
	 * @return array<string,string>
	 */
	public static function to_profile( array $colors ) {
		$d   = Tokens::defaults()['colors'];
		$out = array();
		foreach ( self::ROLES as $role => $name ) {
			$hex          = isset( $colors[ $role ] ) ? Schema::hex( $colors[ $role ] ) : '';
			$out[ $name ] = ( '' === $hex || strtolower( $hex ) === strtolower( $d[ $name ] ) ) ? '' : $hex;
		}
		return $out;
	}

	/**
	 * The stored option, cleaned, with the active brand's colours taken from
	 * the Site Profile.
	 *
	 * @return array{active:string,brands:array<string,array>}
	 */
	public function all() {
		$label                                       = (string) $this->profile->value( 'site.label', '' );
		$data                                        = self::clean( get_option( self::OPTION, array() ), '' !== $label ? $label : (string) get_bloginfo( 'name' ) );
		$data['brands'][ $data['active'] ]['colors'] = self::from_profile( (array) $this->profile->value( 'branding.colors', array() ) );
		return $data;
	}

	/**
	 * One brand, or null.
	 *
	 * @param string $id ID.
	 * @return array|null
	 */
	public function brand( $id ) {
		$all = $this->all();
		return isset( $all['brands'][ $id ] ) ? $all['brands'][ $id ] : null;
	}

	/**
	 * The active brand.
	 *
	 * @return array
	 */
	public function active() {
		$all = $this->all();
		return $all['brands'][ $all['active'] ];
	}

	/**
	 * Write the option, and the active brand's colours into the profile.
	 *
	 * @param array $data Option.
	 * @return void
	 */
	private function store( array $data ) {
		$data                          = self::clean( $data );
		$profile                       = $this->profile->get();
		$profile['branding']['colors'] = self::to_profile( $data['brands'][ $data['active'] ]['colors'] );
		$profile['branding']['font']   = '';
		$this->profile->save( $profile );
		update_option( self::OPTION, $data, false );
	}

	/**
	 * Save a brand's name, colours, logos and folder.
	 *
	 * @param string $id   ID.
	 * @param array  $data Fields to change.
	 * @return true|\WP_Error
	 */
	public function save( $id, array $data ) {
		$all = $this->all();
		if ( ! isset( $all['brands'][ $id ] ) ) {
			return new \WP_Error( 'w87_noto_missing', __( 'That brand no longer exists.', 'w87-core' ) );
		}
		$brand = $all['brands'][ $id ];
		if ( isset( $data['name'] ) ) {
			$brand['name'] = $data['name'];
		}
		if ( isset( $data['colors'] ) && is_array( $data['colors'] ) ) {
			foreach ( $data['colors'] as $role => $hex ) {
				if ( isset( $brand['colors'][ $role ] ) && '' !== Schema::hex( $hex ) ) {
					$brand['colors'][ $role ] = Schema::hex( $hex );
				}
			}
		}
		if ( isset( $data['logos'] ) && is_array( $data['logos'] ) ) {
			foreach ( $data['logos'] as $slot => $att ) {
				if ( in_array( $slot, self::LOGOS, true ) ) {
					$att                     = (int) $att;
					$brand['logos'][ $slot ] = ( $att > 0 && wp_attachment_is_image( $att ) ) ? $att : 0;
				}
			}
		}
		if ( isset( $data['folder'] ) ) {
			$brand['folder'] = max( 0, (int) $data['folder'] );
		}
		$brand['updated']     = time();
		$all['brands'][ $id ] = self::clean_brand( $brand, $id );
		$this->store( $all );
		return true;
	}

	/**
	 * Add a brand, empty or as a copy.
	 *
	 * @param string $name Name.
	 * @param string $from Brand to copy, or ''.
	 * @return string|\WP_Error New ID.
	 */
	public function create( $name, $from = '' ) {
		$all = $this->all();
		if ( count( $all['brands'] ) >= self::MAX ) {
			return new \WP_Error( 'w87_noto_full', __( 'A site can hold up to 20 brands.', 'w87-core' ) );
		}
		$id                   = self::new_id( $name, array_keys( $all['brands'] ) );
		$base                 = ( '' !== $from && isset( $all['brands'][ $from ] ) ) ? $all['brands'][ $from ] : array();
		$base['name']         = $name;
		$base['updated']      = time();
		$all['brands'][ $id ] = self::clean_brand( $base, $id );
		$this->store( $all );
		return $id;
	}

	/**
	 * Make a brand the active one.
	 *
	 * @param string $id ID.
	 * @return true|\WP_Error
	 */
	public function activate( $id ) {
		$all = $this->all();
		if ( ! isset( $all['brands'][ $id ] ) ) {
			return new \WP_Error( 'w87_noto_missing', __( 'That brand no longer exists.', 'w87-core' ) );
		}
		$all['active'] = $id;
		$this->store( $all );
		return true;
	}

	/**
	 * Delete a brand that is not active. Logos stay in the Media Library.
	 *
	 * @param string $id ID.
	 * @return true|\WP_Error
	 */
	public function delete( $id ) {
		$all = $this->all();
		if ( $id === $all['active'] ) {
			return new \WP_Error( 'w87_noto_active', __( 'Make another brand active before deleting this one.', 'w87-core' ) );
		}
		unset( $all['brands'][ $id ] );
		$this->store( $all );
		return true;
	}

	/**
	 * A portable brand kit: name, colours, font and logo addresses.
	 *
	 * @param string $id ID.
	 * @return array|null
	 */
	public function kit( $id ) {
		$brand = $this->brand( $id );
		if ( ! $brand ) {
			return null;
		}
		$logos = array();
		foreach ( $brand['logos'] as $slot => $att ) {
			$url = $att ? wp_get_attachment_url( $att ) : '';
			if ( $url ) {
				$logos[ $slot ] = $url;
			}
		}
		return array(
			'format'  => 'w87-brand-kit',
			'version' => 1,
			'name'    => $brand['name'],
			'colors'  => $brand['colors'],
			'font'    => 'Jost',
			'logos'   => $logos,
			'made'    => gmdate( 'c' ),
		);
	}
}
