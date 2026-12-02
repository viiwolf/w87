<?php
/**
 * Settings template.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from SettingsPage::render().
 */

use W87\Core\Redirects;

defined( 'ABSPATH' ) || exit;

$w87_core_opt = $w87_core['option'];
?>
<div class="wrap w87-core-settings">
	<h1><?php esc_html_e( 'W87 Core Settings', 'w87-core' ); ?></h1>
	<p><?php esc_html_e( 'Both redirects are off until you turn them on. Native WordPress screens always stay available.', 'w87-core' ); ?></p>

	<?php if ( $w87_core['killed'] ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Redirects are switched off in wp-config.php (W87_CORE_DISABLE_REDIRECTS). The settings below are saved but have no effect.', 'w87-core' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( $w87_core['group'] ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Dashboard', 'w87-core' ); ?></th>
				<td>
					<label for="w87-redirect-dashboard">
						<input type="checkbox" id="w87-redirect-dashboard" name="<?php echo esc_attr( $w87_core_opt ); ?>[redirect_dashboard]" value="1" <?php checked( ! empty( $w87_core['settings']['redirect_dashboard'] ) ); ?>>
						<?php esc_html_e( 'Open the Command Center instead of the WordPress Dashboard', 'w87-core' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Applies to Studio and Client users only. Requests from scripts, forms and the network admin are never redirected.', 'w87-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'After login', 'w87-core' ); ?></th>
				<td>
					<label for="w87-redirect-login">
						<input type="checkbox" id="w87-redirect-login" name="<?php echo esc_attr( $w87_core_opt ); ?>[redirect_login]" value="1" <?php checked( ! empty( $w87_core['settings']['redirect_login'] ) ); ?>>
						<?php esc_html_e( 'Open the Command Center after login', 'w87-core' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Only when no other page was requested. Links that carry their own destination, such as a page you were sent from or a cPanel login link, are respected.', 'w87-core' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button(); ?>
	</form>

	<h2><?php esc_html_e( 'Ways back to native WordPress', 'w87-core' ); ?></h2>
	<ol>
		<li>
			<?php esc_html_e( 'Open the WordPress Dashboard directly:', 'w87-core' ); ?>
			<a href="<?php echo esc_url( Redirects::native_dashboard_url() ); ?>"><code><?php echo esc_html( Redirects::native_dashboard_url() ); ?></code></a>
		</li>
		<li><?php esc_html_e( 'Each user can choose the classic Dashboard on their profile screen.', 'w87-core' ); ?></li>
		<li><?php esc_html_e( 'Turn the redirects off on this screen.', 'w87-core' ); ?></li>
		<li>
			<?php esc_html_e( 'Add this line to wp-config.php to switch every redirect off:', 'w87-core' ); ?>
			<code>define( 'W87_CORE_DISABLE_REDIRECTS', true );</code>
		</li>
		<li><?php esc_html_e( 'Deactivate W87 Core on the Plugins screen.', 'w87-core' ); ?></li>
	</ol>
</div>
