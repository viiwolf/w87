<?php
/**
 * Maps WordPress capabilities to the Studio and Client experiences.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Studio: users with the Studio capability (manage_options by default).
 * Client: users with the Client capability (edit_posts by default) who are not Studio.
 *
 * Two virtual capabilities are granted at runtime through user_has_cap, so no role
 * is changed in the database. A role editor can still grant or deny them explicitly;
 * an explicit value always wins over the default mapping.
 */
final class Permissions {

	const CAP_ACCESS = 'w87_view_command_center';
	const CAP_STUDIO = 'w87_view_studio';

	const STUDIO = 'studio';
	const CLIENT = 'client';
	const NONE   = 'none';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'user_has_cap', array( $this, 'filter_user_has_cap' ), 10, 4 );
	}

	/**
	 * Capability that defines Studio users.
	 *
	 * @return string
	 */
	public static function studio_capability() {
		$cap = apply_filters( 'w87_core_studio_capability', 'manage_options' );
		return is_string( $cap ) && '' !== $cap ? $cap : 'manage_options';
	}

	/**
	 * Capability that defines Client users.
	 *
	 * @return string
	 */
	public static function client_capability() {
		$cap = apply_filters( 'w87_core_client_capability', 'edit_posts' );
		return is_string( $cap ) && '' !== $cap ? $cap : 'edit_posts';
	}

	/**
	 * Grant the virtual capabilities from the user's real capabilities.
	 *
	 * @param array<string,bool> $allcaps All capabilities of the user.
	 * @param string[]           $caps    Primitive capabilities being checked.
	 * @param array              $args    Arguments to has_cap.
	 * @param \WP_User|null      $user    The user.
	 * @return array<string,bool>
	 */
	public function filter_user_has_cap( $allcaps, $caps, $args, $user = null ) {
		unset( $args, $user );
		if ( ! is_array( $caps ) ) {
			return $allcaps;
		}
		if ( ! in_array( self::CAP_STUDIO, $caps, true ) && ! in_array( self::CAP_ACCESS, $caps, true ) ) {
			return $allcaps;
		}
		return self::resolve_virtual_caps( (array) $allcaps, self::studio_capability(), self::client_capability() );
	}

	/**
	 * Pure mapping, kept separate so it can be unit tested.
	 *
	 * @param array<string,bool> $allcaps    Capabilities of the user.
	 * @param string             $studio_cap Studio capability.
	 * @param string             $client_cap Client capability.
	 * @return array<string,bool>
	 */
	public static function resolve_virtual_caps( array $allcaps, $studio_cap, $client_cap ) {
		if ( ! array_key_exists( self::CAP_STUDIO, $allcaps ) ) {
			$allcaps[ self::CAP_STUDIO ] = ! empty( $allcaps[ $studio_cap ] );
		}
		if ( ! array_key_exists( self::CAP_ACCESS, $allcaps ) ) {
			$allcaps[ self::CAP_ACCESS ] = ! empty( $allcaps[ self::CAP_STUDIO ] ) || ! empty( $allcaps[ $client_cap ] );
		}
		return $allcaps;
	}

	/**
	 * Experience for a user.
	 *
	 * @param \WP_User|int|null $user User object or ID. Null means the current user.
	 * @return string One of studio, client, none.
	 */
	public function experience_for( $user = null ) {
		if ( null === $user ) {
			$user = wp_get_current_user();
		}
		if ( ! $user instanceof \WP_User ) {
			$user = get_userdata( (int) $user );
		}
		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return self::NONE;
		}
		if ( user_can( $user, self::CAP_STUDIO ) ) {
			return self::STUDIO;
		}
		if ( user_can( $user, self::CAP_ACCESS ) ) {
			return self::CLIENT;
		}
		return self::NONE;
	}
}
