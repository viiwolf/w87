<?php
/**
 * W87 Tema theme settings: layout, components and brand elements. Colours,
 * logos and fonts are NOT here: they live in W87 Noto (one source of truth).
 *
 * Settings have a live copy and a draft. "Save Draft" writes the draft only;
 * "Publish" copies the draft to live and keeps the old live copy as a
 * rollback point. The Universal Preview shows the draft without saving.
 *
 * @package W87Core
 */

namespace W87\Core\Tema;

defined( 'ABSPATH' ) || exit;

/**
 * Tema settings.
 */
class Settings {

	const OPTION   = 'w87_tema_settings';
	const DRAFT    = 'w87_tema_settings_draft';
	const PREVIOUS = 'w87_tema_settings_previous';

	/**
	 * Choices for the select fields. Pure.
	 *
	 * @return array<string,int[]>
	 */
	public static function choices() {
		return array(
			'container' => array( 1140, 1220, 1280, 1440, 1600 ),
			'spacing'   => array( 48, 64, 80, 96, 120 ),
			'radius'    => array( 0, 6, 8, 12, 14, 18, 24 ),
		);
	}

	/**
	 * Layout modes. Pure.
	 *
	 * @return string[]
	 */
	public static function layouts() {
		return array( 'boxed', 'wide', 'full', 'container' );
	}

	/**
	 * Header behaviours: 'sticky' stays at the top while visitors scroll,
	 * 'static' scrolls away with the page. Pure.
	 *
	 * @return string[]
	 */
	public static function headers() {
		return array( 'sticky', 'static' );
	}

	/**
	 * Phone menu styles: 'fullscreen' opens the menu over the whole screen
	 * in the brand colours, 'dropdown' is WordPress's plain menu. Pure.
	 *
	 * @return string[]
	 */
	public static function menus() {
		return array( 'fullscreen', 'dropdown' );
	}

	/**
	 * Defaults, matching wolf1987.com's design. Pure.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'layout'     => 'wide',
			'container'  => 1600,
			'spacing'    => 96,
			'radius'     => 14,
			'header'     => 'sticky',
			'menu'       => 'fullscreen',
			'components' => array(
				'buttons' => true,
				'cards'   => true,
				'forms'   => true,
				'badges'  => true,
			),
			'brand'      => array(
				'logo'   => true,
				'colors' => true,
				'fonts'  => true,
			),
		);
	}

	/**
	 * Clean settings: unknown keys dropped, values limited to the choices.
	 * Pure.
	 *
	 * @param array $raw Raw settings.
	 * @return array
	 */
	public static function clean( array $raw ) {
		$d       = self::defaults();
		$choices = self::choices();
		$out     = $d;
		if ( isset( $raw['layout'] ) && in_array( $raw['layout'], self::layouts(), true ) ) {
			$out['layout'] = $raw['layout'];
		}
		if ( isset( $raw['header'] ) && in_array( $raw['header'], self::headers(), true ) ) {
			$out['header'] = $raw['header'];
		}
		if ( isset( $raw['menu'] ) && in_array( $raw['menu'], self::menus(), true ) ) {
			$out['menu'] = $raw['menu'];
		}
		foreach ( $choices as $key => $list ) {
			if ( isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) && in_array( (int) $raw[ $key ], $list, true ) ) {
				$out[ $key ] = (int) $raw[ $key ];
			}
		}
		foreach ( array( 'components', 'brand' ) as $group ) {
			// A submitted group replaces the defaults: unticked boxes are absent.
			if ( isset( $raw[ $group ] ) && is_array( $raw[ $group ] ) ) {
				foreach ( $d[ $group ] as $key => $unused ) {
					$out[ $group ][ $key ] = ! empty( $raw[ $group ][ $key ] ) && 'off' !== $raw[ $group ][ $key ];
				}
			}
		}
		return $out;
	}

	/**
	 * Live settings.
	 *
	 * @return array
	 */
	public static function live() {
		$raw = get_option( self::OPTION, array() );
		return self::clean( is_array( $raw ) ? $raw : array() );
	}

	/**
	 * Draft settings, or the live ones when there is no draft.
	 *
	 * @return array
	 */
	public static function draft() {
		$raw = get_option( self::DRAFT, null );
		return is_array( $raw ) ? self::clean( $raw ) : self::live();
	}

	/**
	 * Is there a draft that differs from live?
	 *
	 * @return bool
	 */
	public static function has_draft() {
		$raw = get_option( self::DRAFT, null );
		return is_array( $raw ) && self::clean( $raw ) !== self::live();
	}

	/**
	 * Save a draft. Visitors see nothing.
	 *
	 * @param array $raw Raw settings.
	 * @return void
	 */
	public static function save_draft( array $raw ) {
		update_option( self::DRAFT, self::clean( $raw ), false );
	}

	/**
	 * Publish the draft: live gets the draft, the old live copy is kept so
	 * "Undo last publish" can put it back.
	 *
	 * @return void
	 */
	public static function publish() {
		update_option( self::PREVIOUS, self::live(), false );
		update_option( self::OPTION, self::draft(), false );
		delete_option( self::DRAFT );
	}

	/**
	 * Put back the settings from before the last publish.
	 *
	 * @return bool False when there is nothing to undo.
	 */
	public static function undo_publish() {
		$prev = get_option( self::PREVIOUS, null );
		if ( ! is_array( $prev ) ) {
			return false;
		}
		update_option( self::OPTION, self::clean( $prev ), false );
		delete_option( self::PREVIOUS );
		delete_option( self::DRAFT );
		return true;
	}

	/**
	 * Discard the draft.
	 *
	 * @return void
	 */
	public static function discard_draft() {
		delete_option( self::DRAFT );
	}
}
