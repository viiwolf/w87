<?php
/**
 * Shared W87 Studio sidebar: Command Center, Sites, Projects and Tasks.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data. Uses $w87_core['frame'] and $w87_core['current'].
 */

use W87\Core\Admin\MediaGallery;
use W87\Core\Admin\SettingsPage;
use W87\Core\Admin\WorkspaceScreens;
use W87\Core\Redirects;
use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_d       = $w87_core['frame'];
$w87_core_current = isset( $w87_core['current'] ) ? $w87_core['current'] : 'dashboard';
$w87_core_records = $w87_core_d['can_records'] && $w87_core_d['available'];
$w87_core_logo    = function_exists( 'w87cc_logo' ) ? w87cc_logo() : array( 'url' => UI::badge_url() );
$w87_core_health  = $w87_core_d['health'];
$w87_core_good    = null !== $w87_core_health && $w87_core_health >= 80;
$w87_core_icon    = static function ( $name ) {
	return UI::icon( $name );
};

// Sidebar: the mockup's order. Items whose screen this user cannot open are left out.
$w87_core_nav   = array(
	array( 'home', __( 'Dashboard', 'w87-core' ), $w87_core['base_url'], true, 'dashboard' === $w87_core_current ),
	array( 'globe', __( 'Sites', 'w87-core' ), Workspace::list_url( Workspace::SITE ), $w87_core_records, 'sites' === $w87_core_current ),
	array( 'layers', __( 'Projects', 'w87-core' ), Workspace::list_url( Workspace::PROJECT ), $w87_core_records, 'projects' === $w87_core_current ),
	array( 'tasks', __( 'Tasks', 'w87-core' ), Workspace::list_url( Workspace::TASK ), $w87_core_records, 'tasks' === $w87_core_current ),
	array( 'image', __( 'Media Library', 'w87-core' ), add_query_arg( 'tab', 'library', $w87_core_d['medi'] ), current_user_can( 'upload_files' ), false ),
	array( 'users', __( 'Clients', 'w87-core' ), admin_url( 'users.php' ), current_user_can( 'list_users' ), false ),
	array( 'pulse', __( 'Site Health', 'w87-core' ), admin_url( 'site-health.php' ), current_user_can( 'view_site_health_checks' ), false ),
);
$w87_core_tools = array(
	array( 'camera', __( 'Lumi', 'w87-core' ), __( 'Gallery & Lightbox', 'w87-core' ), $w87_core_d['medi'], current_user_can( 'upload_files' ) ),
	array( 'wave', __( 'Sona', 'w87-core' ), __( 'Audio & Media', 'w87-core' ), admin_url( 'admin.php?page=' . MediaGallery::SONA_SLUG ), current_user_can( 'upload_files' ) ),
	array( 'image', __( 'Medi', 'w87-core' ), __( 'Media Hub', 'w87-core' ), add_query_arg( 'tab', 'library', $w87_core_d['medi'] ), current_user_can( 'upload_files' ) ),
	array( 'refresh', __( 'Convert', 'w87-core' ), __( 'WebP + More', 'w87-core' ), add_query_arg( 'tab', 'convert', $w87_core_d['medi'] ), current_user_can( 'upload_files' ) ),
	array( 'wrench', __( 'Tools', 'w87-core' ), __( 'Utilities', 'w87-core' ), admin_url( 'tools.php' ), current_user_can( 'manage_options' ) ),
);

?>
		<aside class="w87-cc-side" aria-label="<?php esc_attr_e( 'W87 navigation', 'w87-core' ); ?>">
			<a class="w87-cc-brand" href="<?php echo esc_url( $w87_core['base_url'] ); ?>">
				<img src="<?php echo esc_url( $w87_core_logo['url'] ); ?>" alt="<?php echo esc_attr( $w87_core_d['site_name'] ); ?>">
				<span><?php esc_html_e( 'Command Center', 'w87-core' ); ?></span>
			</a>

			<nav class="w87-cc-nav">
				<?php foreach ( $w87_core_nav as $w87_core_item ) : ?>
					<?php
					if ( ! $w87_core_item[3] ) {
						continue;
					}
					?>
					<a class="w87-cc-nav__item<?php echo $w87_core_item[4] ? ' is-current' : ''; ?>" href="<?php echo esc_url( $w87_core_item[2] ); ?>"<?php echo $w87_core_item[4] ? ' aria-current="page"' : ''; ?>>
						<?php echo $w87_core_icon( $w87_core_item[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span><?php echo esc_html( $w87_core_item[1] ); ?></span>
						<?php if ( $w87_core_item[4] ) : ?>
							<?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="w87-cc-nav__label"><?php esc_html_e( 'W87 Tools', 'w87-core' ); ?></div>
			<nav class="w87-cc-nav w87-cc-nav--tools">
				<?php foreach ( $w87_core_tools as $w87_core_item ) : ?>
					<?php
					if ( ! $w87_core_item[4] ) {
						continue;
					}
					?>
					<a class="w87-cc-nav__item" href="<?php echo esc_url( $w87_core_item[3] ); ?>">
						<?php echo $w87_core_icon( $w87_core_item[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span><?php echo esc_html( $w87_core_item[1] ); ?></span>
						<small><?php echo esc_html( $w87_core_item[2] ); ?></small>
					</a>
				<?php endforeach; ?>
			</nav>

			<nav class="w87-cc-nav w87-cc-nav--end">
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a class="w87-cc-nav__item<?php echo 'reporting' === $w87_core_current ? ' is-current' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . WorkspaceScreens::REPORTING ) ); ?>"<?php echo 'reporting' === $w87_core_current ? ' aria-current="page"' : ''; ?>><?php echo $w87_core_icon( 'send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Reporting', 'w87-core' ); ?></span></a>
					<a class="w87-cc-nav__item" href="<?php echo esc_url( admin_url( 'admin.php?page=' . SettingsPage::SLUG ) ); ?>"><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Settings', 'w87-core' ); ?></span></a>
				<?php endif; ?>
				<a class="w87-cc-nav__item" href="<?php echo esc_url( Redirects::native_dashboard_url() ); ?>"><?php echo $w87_core_icon( 'WordPress' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'WordPress', 'w87-core' ); ?></span></a>
			</nav>

			<div class="w87-cc-side__foot">
				<div class="w87-cc-version">
					<strong>
						<?php
						/* translators: %s: plugin version. */
						echo esc_html( sprintf( __( 'W87 Core v%s', 'w87-core' ), W87_CORE_VERSION ) );
						?>
					</strong>
					<span class="<?php echo $w87_core_good ? 'is-good' : 'is-muted'; ?>">
						<?php echo $w87_core_icon( $w87_core_good ? 'check' : 'pulse' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<?php
						if ( null === $w87_core_health ) {
							esc_html_e( 'Health not checked yet', 'w87-core' );
						} elseif ( $w87_core_good ) {
							esc_html_e( 'System Healthy', 'w87-core' );
						} else {
							esc_html_e( 'Health needs a look', 'w87-core' );
						}
						?>
					</span>
				</div>
			</div>
		</aside>
