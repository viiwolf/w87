<?php
/**
 * Who may manage the booking catalogue.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Taso's own capabilities, granted to Administrators and Editors.
 *
 * Catalogue entries use the capability type "w87_taso_item" instead of
 * "post", so Authors and Contributors (who can write blog posts) cannot
 * create or change services, practitioners or classes.
 */
final class Capabilities {

	/**
	 * Singular and plural capability type for the catalogue post types.
	 */
	const TYPE = array( 'w87_taso_item', 'w87_taso_items' );

	/**
	 * Capability that opens the W87 Taso admin area.
	 */
	const MANAGE = 'edit_w87_taso_items';

	/**
	 * Roles that receive the catalogue capabilities.
	 *
	 * @return string[]
	 */
	public static function roles() {
		/**
		 * Filters the roles that may manage the Taso catalogue.
		 *
		 * @param string[] $roles Role slugs. Default administrator and editor.
		 */
		return (array) apply_filters( 'w87_taso_catalogue_roles', array( 'administrator', 'editor' ) );
	}

	/**
	 * Every primitive capability the catalogue post types use.
	 *
	 * @return string[]
	 */
	public static function all() {
		return array(
			'edit_w87_taso_items',
			'edit_others_w87_taso_items',
			'edit_private_w87_taso_items',
			'edit_published_w87_taso_items',
			'publish_w87_taso_items',
			'read_private_w87_taso_items',
			'delete_w87_taso_items',
			'delete_others_w87_taso_items',
			'delete_private_w87_taso_items',
			'delete_published_w87_taso_items',
		);
	}

	/**
	 * Give the catalogue roles every Taso capability. Safe to run repeatedly.
	 *
	 * @return void
	 */
	public static function grant() {
		foreach ( self::roles() as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( self::all() as $cap ) {
				if ( ! $role->has_cap( $cap ) ) {
					$role->add_cap( $cap );
				}
			}
		}
	}

	/**
	 * Remove Taso capabilities from every role.
	 *
	 * @return void
	 */
	public static function revoke() {
		$roles = wp_roles();
		foreach ( array_keys( $roles->roles ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( self::all() as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}
}
