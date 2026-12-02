<?php
/**
 * Display-mode rules.
 *
 * Precedence (highest first):
 *   1. Gallery override  - data-lumi-mode on a link or its gallery (resolved in JS).
 *   2. Specific page     - page lists on the Page Rules tab (resolved here).
 *   3. Device            - "Minimal on mobile & tablet" (resolved in JS, so it
 *                          works behind full-page caches).
 *   4. Global default    - Display Modes tab.
 *
 * @package W87_Lumi
 */

defined( 'ABSPATH' ) || exit;

final class W87_Lumi_Rules {

	/**
	 * ID of the page the current request represents, or 0.
	 */
	public static function current_page_id() {
		$id = 0;
		if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) ) {
			$id = (int) wc_get_page_id( 'shop' );
		} elseif ( is_front_page() && 'page' === get_option( 'show_on_front' ) ) {
			$id = (int) get_option( 'page_on_front' );
		} elseif ( is_home() && 'page' === get_option( 'show_on_front' ) ) {
			$id = (int) get_option( 'page_for_posts' );
		} elseif ( is_singular() ) {
			$id = (int) get_queried_object_id();
		}

		/**
		 * Filter the page ID used for page rules.
		 */
		return (int) apply_filters( 'w87_lumi_rule_page_id', $id );
	}

	/**
	 * Mode set by a page rule for this request: 'studio', 'minimal' or ''.
	 */
	public static function page_mode( $page_id = null ) {
		if ( ! W87_Lumi_Settings::get( 'page_rules' ) ) {
			return '';
		}
		$page_id = null === $page_id ? self::current_page_id() : (int) $page_id;
		$mode    = '';
		if ( $page_id ) {
			if ( in_array( $page_id, (array) W87_Lumi_Settings::get( 'minimal_pages' ), true ) ) {
				$mode = 'minimal';
			} elseif ( in_array( $page_id, (array) W87_Lumi_Settings::get( 'studio_pages' ), true ) ) {
				$mode = 'studio';
			}
		}

		/**
		 * Filter the page-rule mode ('studio', 'minimal' or '' for no rule).
		 */
		$mode = apply_filters( 'w87_lumi_page_mode', $mode, $page_id );
		return in_array( $mode, array( 'studio', 'minimal' ), true ) ? $mode : '';
	}
}
