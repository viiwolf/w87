<?php
/**
 * Settings > Help: WordPress access and troubleshooting.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\SettingsPage;
use W87\Core\Redirects;

defined( 'ABSPATH' ) || exit;

$w87_core_native = Redirects::native_dashboard_url();
?>
<div class="w87-set-grid">
	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'WordPress access', 'w87-core' ); ?></h2></header>
		<div class="w87-set-access">
			<span class="w87-set-win is-wp is-big" aria-hidden="true"><i></i><b><em>W</em></b></span>
			<a class="w87-noto-btn is-green w87-set-wide" href="<?php echo esc_url( $w87_core_native ); ?>"><?php esc_html_e( 'Open WordPress Dashboard', 'w87-core' ); ?><?php echo $w87_core_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
			<p><?php esc_html_e( 'Use the native WordPress dashboard directly to manage your site.', 'w87-core' ); ?></p>
		</div>
	</section>

	<section class="w87-noto-card w87-set-card">
		<header><h2><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Troubleshooting', 'w87-core' ); ?></h2></header>
		<div class="w87-set-faq">
			<details>
				<summary><span><b><?php esc_html_e( 'Command Center redirects', 'w87-core' ); ?></b><small><?php esc_html_e( 'Fix unexpected redirects when opening the Command Center.', 'w87-core' ); ?></small></span><?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></summary>
				<ol>
					<li><?php esc_html_e( 'This address always opens the WordPress Dashboard:', 'w87-core' ); ?> <a href="<?php echo esc_url( $w87_core_native ); ?>"><code><?php echo esc_html( $w87_core_native ); ?></code></a></li>
					<li>
						<?php esc_html_e( 'Turn the start-screen switches off on', 'w87-core' ); ?>
						<a href="<?php echo esc_url( SettingsPage::url( 'general' ) ); ?>"><?php esc_html_e( 'General', 'w87-core' ); ?></a>.
						<?php esc_html_e( 'Each user can also choose the classic Dashboard on their profile screen.', 'w87-core' ); ?>
					</li>
					<li><?php esc_html_e( 'Switch every redirect off from wp-config.php:', 'w87-core' ); ?> <code>define( 'W87_CORE_DISABLE_REDIRECTS', true );</code></li>
				</ol>
			</details>
			<details>
				<summary><span><b><?php esc_html_e( 'Preview the Admin Shell', 'w87-core' ); ?></b><small><?php esc_html_e( 'Check or reset the Admin Shell preview on your site.', 'w87-core' ); ?></small></span><?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></summary>
				<p><?php esc_html_e( 'These links change only this browser. Everyone else keeps the mode set on the Admin Shell tab.', 'w87-core' ); ?></p>
				<ul class="w87-set-chips">
					<li><a href="<?php echo esc_url( add_query_arg( 'w87cc', 'preview', SettingsPage::url( 'help' ) ) ); ?>"><?php esc_html_e( 'Preview here', 'w87-core' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'w87cc', 'off', SettingsPage::url( 'help' ) ) ); ?>"><?php esc_html_e( 'Plain WordPress here', 'w87-core' ); ?></a></li>
					<li><a href="<?php echo esc_url( add_query_arg( 'w87cc', 'on', SettingsPage::url( 'help' ) ) ); ?>"><?php esc_html_e( 'Reset to the site setting', 'w87-core' ); ?></a></li>
				</ul>
			</details>
			<details>
				<summary><span><b><?php esc_html_e( 'Restore a site profile', 'w87-core' ); ?></b><small><?php esc_html_e( 'Revert a site to a previously saved profile.', 'w87-core' ); ?></small></span><?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></summary>
				<p>
					<?php esc_html_e( 'After an import, the profile from before it can be put back on', 'w87-core' ); ?>
					<a href="<?php echo esc_url( SettingsPage::url( 'backup' ) ); ?>"><?php esc_html_e( 'Backup', 'w87-core' ); ?></a>.
					<?php esc_html_e( 'To go further back, import a profile file you downloaded earlier.', 'w87-core' ); ?>
				</p>
			</details>
		</div>
	</section>
</div>
