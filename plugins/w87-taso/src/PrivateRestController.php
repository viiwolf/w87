<?php
/**
 * REST access for the catalogue while it is private.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Posts controller that only answers people who can edit the catalogue.
 *
 * WordPress normally lets anyone read published entries of a post type that is
 * shown in REST, even when the type is not public. The block editor needs REST,
 * so the catalogue keeps it, but this controller refuses visitors until the
 * catalogue is made public.
 */
class PrivateRestController extends \WP_REST_Posts_Controller {

	/**
	 * Refuse listing unless the user can edit the catalogue.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		$denied = $this->require_editor();
		return $denied ? $denied : parent::get_items_permissions_check( $request );
	}

	/**
	 * Refuse reading one entry unless the user can edit the catalogue.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		$denied = $this->require_editor();
		return $denied ? $denied : parent::get_item_permissions_check( $request );
	}

	/**
	 * Error for anyone who cannot edit this post type, otherwise null.
	 *
	 * @return \WP_Error|null
	 */
	private function require_editor() {
		$type = get_post_type_object( $this->post_type );
		if ( $type && current_user_can( $type->cap->edit_posts ) ) {
			return null;
		}
		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to view the booking catalogue.', 'w87-taso' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
