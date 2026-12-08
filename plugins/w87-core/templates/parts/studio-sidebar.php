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

// The W87 Ecosystem sidebar is retired (0.18.4): the main WordPress sidebar on
// the left holds the W87 navigation. Screens use the full width.
if ( ! apply_filters( 'w87_core_ecosystem_sidebar', false ) ) {
	return;
}

$w87_core_d       = $w87_core['frame'];
$w87_core_current = isset( $w87_core['current'] ) ? $w87_core['current'] : 'dashboard';
$w87_core_records = $w87_core_d['can_records'] && $w87_core_d['available'];
$w87_core_logo    = function_exists( 'w87cc_logo' ) ? w87cc_logo() : array( 'url' => UI::badge_url() );
$w87_core_health  = $w87_core_d['health'];
$w87_core_good    = null !== $w87_core_health && $w87_core_health >= 80;
$w87_core_icon    = static function ( $name ) {
	return UI::icon( $name );
};

// Sidebar: the W87 Ecosystem list from Vincent's Noto mockup (3 Dec 2026).
// The open product shows its own pages underneath. Products that are not
// built yet say so instead of pretending to work.
$w87_core_core_pages = array( 'dashboard', 'sites', 'projects', 'tasks', 'reporting', 'updates' );
$w87_core_open       = in_array( $w87_core_current, $w87_core_core_pages, true ) ? 'core' : ( 0 === strpos( $w87_core_current, 'noto' ) ? 'noto' : ( in_array( $w87_core_current, array( 'tema', 'forj' ), true ) ? $w87_core_current : '' ) );
$w87_core_tema_tab   = isset( $w87_core['tema_tab'] ) ? $w87_core['tema_tab'] : '';
$w87_core_tema_subs  = array();
foreach ( \W87\Core\Admin\Tema::tabs() as $w87_core_tk => $w87_core_tv ) {
	$w87_core_tema_subs[] = array( $w87_core_tv[1], \W87\Core\Admin\Tema::url( $w87_core_tk ), true, $w87_core_tk === $w87_core_tema_tab );
}
$w87_core_forj_subs = array();
foreach ( \W87\Core\Admin\Forj::tabs() as $w87_core_fk => $w87_core_fv ) {
	$w87_core_forj_subs[] = array( $w87_core_fv[1], \W87\Core\Admin\Forj::url( $w87_core_fk ), true, 'forj' === $w87_core_current && isset( $w87_core['tab'] ) && $w87_core_fk === $w87_core['tab'] );
}
$w87_core_noto_tab = isset( $w87_core['noto_tab'] ) ? $w87_core['noto_tab'] : '';
$w87_core_noto_url = static function ( $tab ) {
	return admin_url( 'admin.php?page=' . \W87\Core\Admin\Noto::SLUG . ( 'brand' === $tab ? '' : '&tab=' . $tab ) );
};
$w87_core_planned  = admin_url( 'admin.php?page=' . Redirects::PAGE_SLUG ) . '#w87-module-products';
$w87_core_media    = current_user_can( 'upload_files' );

// [icon, label, url, can, key, planned, sub-pages [label, url, can, current]].
$w87_core_eco = array(
	array(
		'box',
		__( 'Core', 'w87-core' ),
		$w87_core['base_url'],
		true,
		'core',
		false,
		array(
			array( __( 'Dashboard', 'w87-core' ), $w87_core['base_url'], true, 'dashboard' === $w87_core_current ),
			array( __( 'Sites', 'w87-core' ), Workspace::list_url( Workspace::SITE ), $w87_core_records, 'sites' === $w87_core_current ),
			array( __( 'Projects', 'w87-core' ), Workspace::list_url( Workspace::PROJECT ), $w87_core_records, 'projects' === $w87_core_current ),
			array( __( 'Tasks', 'w87-core' ), Workspace::list_url( Workspace::TASK ), $w87_core_records, 'tasks' === $w87_core_current ),
			array( __( 'Clients', 'w87-core' ), admin_url( 'users.php' ), current_user_can( 'list_users' ), false ),
			array( __( 'Site Health', 'w87-core' ), admin_url( 'site-health.php' ), current_user_can( 'view_site_health_checks' ), false ),
			array( __( 'Reporting', 'w87-core' ), admin_url( 'admin.php?page=' . WorkspaceScreens::REPORTING ), current_user_can( 'manage_options' ), 'reporting' === $w87_core_current ),
			array( __( 'Site Updates', 'w87-core' ), admin_url( 'admin.php?page=' . WorkspaceScreens::UPDATES ), current_user_can( 'manage_options' ), 'updates' === $w87_core_current ),
			array( __( 'Tools', 'w87-core' ), admin_url( 'tools.php' ), current_user_can( 'manage_options' ), false ),
			array( __( 'Settings', 'w87-core' ), admin_url( 'admin.php?page=' . SettingsPage::SLUG ), current_user_can( 'manage_options' ), false ),
		),
	),
	array( 'layers', __( 'Tema', 'w87-core' ), \W87\Core\Admin\Tema::url(), current_user_can( 'manage_options' ), 'tema', false, $w87_core_tema_subs ),
	\W87\Core\Admin\Tema::viza()
		? array( 'globe', __( 'Viza', 'w87-core' ), \W87\Core\Admin\Tema::builder_url(), current_user_can( 'manage_options' ), 'viza', false, array() )
		: array( 'globe', __( 'Viza', 'w87-core' ), $w87_core_planned, true, 'viza', true, array() ),
	array( 'zap', __( 'Forj', 'w87-core' ), \W87\Core\Admin\Forj::url(), current_user_can( 'manage_options' ), 'forj', false, $w87_core_forj_subs ),
	array( 'calendar', __( 'Taso', 'w87-core' ), $w87_core_planned, true, 'taso', true, array() ),
	array( 'image', __( 'Medi', 'w87-core' ), add_query_arg( 'tab', 'library', $w87_core_d['medi'] ), $w87_core_media, 'medi', false, array() ),
	array( 'camera', __( 'Lumi', 'w87-core' ), $w87_core_d['medi'], $w87_core_media, 'lumi', false, array() ),
	array( 'wave', __( 'Sona', 'w87-core' ), admin_url( 'admin.php?page=' . MediaGallery::SONA_SLUG ), $w87_core_media, 'sona', false, array() ),
	array(
		'pen',
		__( 'Noto', 'w87-core' ),
		$w87_core_noto_url( 'brand' ),
		current_user_can( 'manage_options' ),
		'noto',
		false,
		array(
			array( __( 'Brands', 'w87-core' ), $w87_core_noto_url( 'brand' ), true, 'brand' === $w87_core_noto_tab ),
			array( __( 'Style Kits', 'w87-core' ), $w87_core_noto_url( 'themes' ), true, 'themes' === $w87_core_noto_tab ),
			array( __( 'Assets', 'w87-core' ), $w87_core_noto_url( 'assets' ), true, 'assets' === $w87_core_noto_tab ),
			array( __( 'Templates', 'w87-core' ), $w87_core_noto_url( 'templates' ), true, 'templates' === $w87_core_noto_tab ),
			array( __( 'Settings', 'w87-core' ), $w87_core_noto_url( 'settings' ), true, 'settings' === $w87_core_noto_tab ),
		),
	),
);

?>
		<aside class="w87-cc-side" aria-label="<?php esc_attr_e( 'W87 navigation', 'w87-core' ); ?>">
			<a class="w87-cc-brand" href="<?php echo esc_url( $w87_core['base_url'] ); ?>">
				<img src="<?php echo esc_url( $w87_core_logo['url'] ); ?>" alt="<?php echo esc_attr( $w87_core_d['site_name'] ); ?>">
				<span><?php esc_html_e( 'Command Center', 'w87-core' ); ?></span>
			</a>

			<div class="w87-cc-nav__label"><?php esc_html_e( 'W87 Ecosystem', 'w87-core' ); ?></div>
			<nav class="w87-cc-nav w87-cc-econav">
				<?php foreach ( $w87_core_eco as $w87_core_item ) : ?>
					<?php
					if ( ! $w87_core_item[3] ) {
						continue;
					}
					$w87_core_is_open = $w87_core_open === $w87_core_item[4];
					$w87_core_subs    = $w87_core_is_open ? array_filter(
						$w87_core_item[6],
						static function ( $sub ) {
							return $sub[2];
						}
					) : array();
					?>
					<a class="w87-cc-nav__item w87-cc-eco__item is-<?php echo esc_attr( $w87_core_item[4] ); ?><?php echo $w87_core_is_open ? ' is-current' : ''; ?><?php echo $w87_core_item[5] ? ' is-planned' : ''; ?>" href="<?php echo esc_url( $w87_core_item[2] ); ?>"<?php echo $w87_core_is_open && ! $w87_core_subs ? ' aria-current="page"' : ''; ?>>
						<?php echo $w87_core_icon( $w87_core_item[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span><?php echo esc_html( $w87_core_item[1] ); ?></span>
						<?php if ( $w87_core_item[5] ) : ?>
							<small><?php esc_html_e( 'Planned', 'w87-core' ); ?></small>
						<?php elseif ( $w87_core_is_open ) : ?>
							<?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<?php endif; ?>
					</a>
					<?php if ( $w87_core_subs ) : ?>
						<div class="w87-cc-eco__subs">
							<?php foreach ( $w87_core_subs as $w87_core_sub ) : ?>
								<a class="w87-cc-eco__sub<?php echo $w87_core_sub[3] ? ' is-current' : ''; ?>" href="<?php echo esc_url( $w87_core_sub[1] ); ?>"<?php echo $w87_core_sub[3] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $w87_core_sub[0] ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</nav>

			<nav class="w87-cc-nav w87-cc-nav--end">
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
