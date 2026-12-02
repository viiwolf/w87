<?php
/**
 * Per-user choice to keep the classic WordPress Dashboard.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Permissions;
use W87\Core\Plugin;
use W87\Core\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Adds one checkbox to the user profile screen.
 */
final class Profile {

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'show_user_profile', array( $this, 'field' ) );
		add_action( 'edit_user_profile', array( $this, 'field' ) );
		add_action( 'personal_options_update', array( $this, 'save' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save' ) );
	}

	/**
	 * Print the field.
	 *
	 * @param \WP_User $user User being edited.
	 * @return void
	 */
	public function field( $user ) {
		if ( ! $user instanceof \WP_User || Permissions::NONE === $this->plugin->permissions()->experience_for( $user ) ) {
			return;
		}
		wp_nonce_field( 'w87_core_profile_' . $user->ID, 'w87_core_profile_nonce' );
		?>
		<h2><?php esc_html_e( 'W87 Command Center', 'w87-core' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Dashboard', 'w87-core' ); ?></th>
				<td>
					<label for="w87_core_classic_dashboard">
						<input type="checkbox" name="w87_core_classic_dashboard" id="w87_core_classic_dashboard" value="1" <?php checked( Redirects::prefers_classic( $user->ID ) ); ?>>
						<?php esc_html_e( 'Use the classic WordPress Dashboard instead of the Command Center', 'w87-core' ); ?>
					</label>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the field.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function save( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		$nonce = isset( $_POST['w87_core_profile_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['w87_core_profile_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'w87_core_profile_' . $user_id ) ) {
			return;
		}
		if ( ! empty( $_POST['w87_core_classic_dashboard'] ) ) {
			update_user_meta( $user_id, Redirects::CLASSIC_META, '1' );
		} else {
			delete_user_meta( $user_id, Redirects::CLASSIC_META );
		}
	}
}
