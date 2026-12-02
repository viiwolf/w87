<?php
/**
 * Command Center, Studio view. Built to Vincent's Command Center mockup
 * (2 Dec 2026). Every number on it is counted from this site; where there is
 * nothing to count, the card says so instead of showing a made-up value.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from CommandCenter::render().
 */

use W87\Core\Admin\MediaGallery;
use W87\Core\Admin\SettingsPage;
use W87\Core\Redirects;
use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_d       = $w87_core['dash'];
$w87_core_sum     = $w87_core_d['summary'];
$w87_core_user    = $w87_core['user'];
$w87_core_ws      = $w87_core_sum['available'];
$w87_core_records = $w87_core_d['can_records'] && $w87_core_ws;
$w87_core_logo    = function_exists( 'w87cc_logo' ) ? w87cc_logo() : array( 'url' => UI::badge_url() );
$w87_core_labels  = Workspace::task_labels();
$w87_core_cols    = $w87_core_sum['columns'];
$w87_core_icon    = static function ( $name ) {
	return UI::icon( $name ); // Fixed SVG markup.
};
$w87_core_num     = static function ( $value ) {
	return null === $value ? '—' : number_format_i18n( (int) $value );
};
$w87_core_health  = $w87_core_d['health'];
$w87_core_good    = null !== $w87_core_health && $w87_core_health >= 80;
$w87_core_role    = '';
if ( ! empty( $w87_core_user->roles ) ) {
	$w87_core_roles = wp_roles()->role_names;
	$w87_core_first = reset( $w87_core_user->roles );
	$w87_core_role  = isset( $w87_core_roles[ $w87_core_first ] ) ? translate_user_role( $w87_core_roles[ $w87_core_first ] ) : '';
}

// Sidebar: the mockup's order. Items whose screen this user cannot open are left out.
$w87_core_nav   = array(
	array( 'home', __( 'Dashboard', 'w87-core' ), $w87_core['base_url'], true, true ),
	array( 'globe', __( 'Sites', 'w87-core' ), Workspace::list_url( Workspace::SITE ), $w87_core_records, false ),
	array( 'layers', __( 'Projects', 'w87-core' ), Workspace::list_url( Workspace::PROJECT ), $w87_core_records, false ),
	array( 'tasks', __( 'Tasks', 'w87-core' ), Workspace::list_url( Workspace::TASK ), $w87_core_records, false ),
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

// Stat cards.
$w87_core_stats     = array(
	array( 'globe', __( 'Connected Sites', 'w87-core' ), $w87_core_ws ? $w87_core_num( $w87_core_sum['sites'] ) : '—', $w87_core_ws ? sprintf( /* translators: %s: number of live sites. */ __( '%s live', 'w87-core' ), number_format_i18n( $w87_core_sum['sites_live'] ) ) : __( 'No site records', 'w87-core' ), 'magenta' ),
	array( 'layers', __( 'Active Projects', 'w87-core' ), $w87_core_ws ? $w87_core_num( $w87_core_sum['projects_active'] ) : '—', $w87_core_ws ? sprintf( /* translators: %s: number of projects. */ __( '%s in total', 'w87-core' ), number_format_i18n( $w87_core_sum['projects'] ) ) : __( 'No project records', 'w87-core' ), 'magenta' ),
	array( 'tasks', __( 'Open Tasks', 'w87-core' ), $w87_core_ws ? $w87_core_num( $w87_core_sum['tasks_open'] ) : '—', $w87_core_ws ? sprintf( /* translators: %s: number of finished tasks. */ __( '%s done', 'w87-core' ), number_format_i18n( $w87_core_cols['done'] ) ) : __( 'No task records', 'w87-core' ), 'magenta' ),
	array( 'puzzle', __( 'Plugin Updates', 'w87-core' ), $w87_core_num( $w87_core_d['plugin_upd'] ), null === $w87_core_d['plugin_upd'] ? __( 'Not checked yet', 'w87-core' ) : ( $w87_core_d['plugin_upd'] ? __( 'Ready to install', 'w87-core' ) : __( 'Up to date', 'w87-core' ) ), 'cyan' ),
	array( 'pulse', __( 'System Health', 'w87-core' ), null === $w87_core_health ? '—' : $w87_core_health . '%', null === $w87_core_health ? __( 'Not checked yet', 'w87-core' ) : ( $w87_core_good ? __( 'Good', 'w87-core' ) : __( 'Should be improved', 'w87-core' ) ), 'cyan' ),
);
$w87_core_stat_urls = array(
	$w87_core_records ? Workspace::list_url( Workspace::SITE ) : '',
	$w87_core_records ? Workspace::list_url( Workspace::PROJECT ) : '',
	$w87_core_records ? Workspace::list_url( Workspace::TASK ) : '',
	current_user_can( 'update_plugins' ) ? admin_url( 'update-core.php' ) : '',
	current_user_can( 'view_site_health_checks' ) ? admin_url( 'site-health.php' ) : '',
);

// Big tiles.
$w87_core_tiles = array(
	array( 'monitor', __( 'Sites', 'w87-core' ), __( 'Manage your websites', 'w87-core' ), $w87_core_stat_urls[0] ),
	array( 'layers', __( 'Projects', 'w87-core' ), __( 'Plan, build and track', 'w87-core' ), $w87_core_stat_urls[1] ),
	array( 'image', __( 'Media', 'w87-core' ), __( 'Photos, videos and assets', 'w87-core' ), current_user_can( 'upload_files' ) ? add_query_arg( 'tab', 'library', $w87_core_d['medi'] ) : '' ),
	array( 'users', __( 'Clients', 'w87-core' ), __( 'Client sites and access', 'w87-core' ), current_user_can( 'list_users' ) ? admin_url( 'users.php' ) : '' ),
	array( 'chart', __( 'Site Health', 'w87-core' ), __( 'Performance and checks', 'w87-core' ), $w87_core_stat_urls[4] ),
);

// Donut: task share per column, drawn with a conic gradient.
$w87_core_total = max( 0, (int) $w87_core_sum['tasks'] );
$w87_core_tones = array(
	'progress' => '#008fe0',
	'review'   => '#9b5cf6',
	'todo'     => '#f84db3',
	'done'     => '#2ee6a6',
);
$w87_core_stops = array();
$w87_core_at    = 0.0;
foreach ( array( 'progress', 'review', 'todo', 'done' ) as $w87_core_key ) {
	if ( $w87_core_total < 1 || ! $w87_core_cols[ $w87_core_key ] ) {
		continue;
	}
	$w87_core_to      = $w87_core_at + $w87_core_cols[ $w87_core_key ] * 100 / $w87_core_total;
	$w87_core_stops[] = sprintf( '%s %.2f%% %.2f%%', $w87_core_tones[ $w87_core_key ], $w87_core_at, $w87_core_to );
	$w87_core_at      = $w87_core_to;
}
$w87_core_donut = $w87_core_stops ? 'conic-gradient(' . implode( ', ', $w87_core_stops ) . ')' : '';

$w87_core_initials = static function ( $name ) {
	$name  = trim( (string) $name );
	$parts = preg_split( '/\s+/', $name );
	$out   = '';
	foreach ( array_slice( (array) $parts, 0, 2 ) as $part ) {
		$out .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
	}
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out ) : strtoupper( $out );
};
?>
<div class="w87-core-app w87-cc" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="studio" data-w87-rest="<?php echo esc_attr( $w87_core_d['rest']['url'] ); ?>" data-w87-nonce="<?php echo esc_attr( $w87_core_d['rest']['nonce'] ); ?>">
	<div class="w87-cc-shell">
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

		<main class="w87-cc-main">
			<header class="w87-cc-top">
				<div class="w87-cc-top__title">
					<h1>
						<?php
						/* translators: %s: user's first name. */
						echo esc_html( sprintf( __( 'Welcome back, %s', 'w87-core' ), $w87_core_d['first_name'] ) );
						?>
						<span aria-hidden="true">👋</span>
					</h1>
					<p>
						<?php
						/* translators: %s: site name. */
						echo esc_html( sprintf( __( 'Your %s Command Center: Build · Manage · Create · Deliver', 'w87-core' ), $w87_core_d['site_name'] ) );
						?>
					</p>
				</div>
				<div class="w87-cc-top__tools">
					<form class="w87-cc-search" role="search" method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
						<input type="hidden" name="post_type" value="page">
						<?php echo $w87_core_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<label class="screen-reader-text" for="w87-cc-q"><?php esc_html_e( 'Search pages', 'w87-core' ); ?></label>
						<input id="w87-cc-q" type="search" name="s" placeholder="<?php esc_attr_e( 'Search pages…', 'w87-core' ); ?>" autocomplete="off">
						<kbd>⌘K</kbd>
					</form>
					<a class="w87-cc-pill" href="<?php echo esc_url( add_query_arg( 'w87_view', 'client', $w87_core['base_url'] ) ); ?>" title="<?php esc_attr_e( 'See the Command Center the way a client sees it', 'w87-core' ); ?>"><?php echo $w87_core_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Client preview', 'w87-core' ); ?></a>
					<?php if ( current_user_can( 'update_plugins' ) || current_user_can( 'update_core' ) ) : ?>
						<a class="w87-cc-iconbtn" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>" title="<?php echo esc_attr( $w87_core_d['all_upd'] ? sprintf( /* translators: %d: updates. */ _n( '%d update available', '%d updates available', (int) $w87_core_d['all_upd'], 'w87-core' ), (int) $w87_core_d['all_upd'] ) : __( 'Everything is up to date', 'w87-core' ) ); ?>">
							<?php echo $w87_core_icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
							<?php if ( $w87_core_d['all_upd'] ) : ?>
								<span class="w87-cc-iconbtn__count"><?php echo esc_html( number_format_i18n( (int) $w87_core_d['all_upd'] ) ); ?></span>
							<?php endif; ?>
							<span class="screen-reader-text"><?php esc_html_e( 'Updates', 'w87-core' ); ?></span>
						</a>
					<?php endif; ?>
					<a class="w87-cc-user" href="<?php echo esc_url( get_edit_profile_url( $w87_core_user->ID ) ); ?>">
						<span class="w87-cc-user__avatar"><img src="<?php echo esc_url( UI::badge_url() ); ?>" alt=""></span>
						<span class="w87-cc-user__txt"><strong><?php echo esc_html( $w87_core_user->display_name ); ?></strong><small><?php echo esc_html( $w87_core_role ); ?></small></span>
						<?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					</a>
				</div>
			</header>

			<section class="w87-cc-hero" style="--w87-hero: url('<?php echo esc_url( $w87_core_d['hero'] ); ?>');" aria-labelledby="w87-cc-hero-title">
				<div class="w87-cc-hero__text">
					<h2 id="w87-cc-hero-title">
						<span class="w87-cc-hero__name"><?php echo esc_html( $w87_core_d['site_name'] ); ?></span>
						<span class="w87-cc-hero__sub"><?php esc_html_e( 'Command Center', 'w87-core' ); ?></span>
					</h2>
					<nav class="w87-cc-hero__links" aria-label="<?php esc_attr_e( 'Sections', 'w87-core' ); ?>">
						<?php
						$w87_core_links = array(
							array( __( 'Sites', 'w87-core' ), $w87_core_stat_urls[0] ),
							array( __( 'Projects', 'w87-core' ), $w87_core_stat_urls[1] ),
							array( __( 'Media', 'w87-core' ), $w87_core_tiles[2][3] ),
							array( __( 'Tools', 'w87-core' ), current_user_can( 'manage_options' ) ? admin_url( 'tools.php' ) : '' ),
							array( __( 'Clients', 'w87-core' ), $w87_core_tiles[3][3] ),
						);
						foreach ( $w87_core_links as $w87_core_link ) {
							if ( '' !== $w87_core_link[1] ) {
								echo '<a href="' . esc_url( $w87_core_link[1] ) . '">' . esc_html( $w87_core_link[0] ) . '</a>';
							}
						}
						?>
					</nav>
					<p class="w87-cc-hero__tag"><?php esc_html_e( 'Design. Build. Elevate.', 'w87-core' ); ?></p>
				</div>
			</section>

			<div class="w87-cc-stats">
				<?php foreach ( $w87_core_stats as $w87_core_i => $w87_core_stat ) : ?>
					<?php $w87_core_tag = '' !== $w87_core_stat_urls[ $w87_core_i ] ? 'a' : 'div'; ?>
					<<?php echo esc_attr( $w87_core_tag ); ?> class="w87-cc-stat w87-cc-stat--<?php echo esc_attr( $w87_core_stat[4] ); ?>"<?php echo 'a' === $w87_core_tag ? ' href="' . esc_url( $w87_core_stat_urls[ $w87_core_i ] ) . '"' : ''; ?>>
						<span class="w87-cc-stat__icon"><?php echo $w87_core_icon( $w87_core_stat[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						<span class="w87-cc-stat__body">
							<span class="w87-cc-stat__label"><?php echo esc_html( $w87_core_stat[1] ); ?></span>
							<span class="w87-cc-stat__row">
								<strong><?php echo esc_html( $w87_core_stat[2] ); ?></strong>
								<small><?php echo esc_html( $w87_core_stat[3] ); ?></small>
							</span>
						</span>
					</<?php echo esc_attr( $w87_core_tag ); ?>>
				<?php endforeach; ?>
			</div>

			<nav class="w87-cc-tiles" aria-label="<?php esc_attr_e( 'Workspaces', 'w87-core' ); ?>">
				<?php foreach ( $w87_core_tiles as $w87_core_tile ) : ?>
					<?php
					if ( '' === $w87_core_tile[3] ) {
						continue;
					}
					?>
					<a class="w87-cc-tile" href="<?php echo esc_url( $w87_core_tile[3] ); ?>">
						<span class="w87-cc-tile__art"><?php echo $w87_core_icon( $w87_core_tile[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						<strong><?php echo esc_html( $w87_core_tile[1] ); ?></strong>
						<span><?php echo esc_html( $w87_core_tile[2] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="w87-cc-work">
				<div class="w87-cc-work__side">
					<section class="w87-cc-panel w87-cc-overview" aria-labelledby="w87-cc-ov-title">
						<header class="w87-cc-panel__head">
							<h2 id="w87-cc-ov-title"><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Project Overview', 'w87-core' ); ?></h2>
							<?php if ( $w87_core_records ) : ?>
								<a class="w87-cc-more" href="<?php echo esc_url( Workspace::list_url( Workspace::PROJECT ) ); ?>"><?php esc_html_e( 'View All', 'w87-core' ); ?><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
							<?php endif; ?>
						</header>
						<div class="w87-cc-overview__body">
							<div class="w87-cc-donut<?php echo $w87_core_donut ? '' : ' is-empty'; ?>"<?php echo $w87_core_donut ? ' style="--w87-donut: ' . esc_attr( $w87_core_donut ) . ';"' : ''; ?>>
								<span>
									<strong><?php echo null === $w87_core_sum['progress'] ? '—' : esc_html( $w87_core_sum['progress'] . '%' ); ?></strong>
									<small><?php esc_html_e( 'Tasks done', 'w87-core' ); ?></small>
								</span>
							</div>
							<ul class="w87-cc-legend">
								<?php
								foreach ( array(
									'progress' => __( 'In Progress', 'w87-core' ),
									'review'   => __( 'Review', 'w87-core' ),
									'todo'     => __( 'To Do', 'w87-core' ),
									'done'     => __( 'Completed', 'w87-core' ),
								) as $w87_core_key => $w87_core_label ) :
									?>
									<li><span class="w87-cc-legend__dot" style="background: <?php echo esc_attr( $w87_core_tones[ $w87_core_key ] ); ?>"></span><?php echo esc_html( $w87_core_label ); ?><strong><?php echo esc_html( number_format_i18n( $w87_core_cols[ $w87_core_key ] ) ); ?></strong></li>
								<?php endforeach; ?>
							</ul>
						</div>
					</section>

					<section class="w87-cc-panel w87-cc-actions" aria-labelledby="w87-cc-qa-title">
						<header class="w87-cc-panel__head">
							<h2 id="w87-cc-qa-title"><?php echo $w87_core_icon( 'zap' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Quick Actions', 'w87-core' ); ?></h2>
						</header>
						<div class="w87-cc-actions__grid">
							<?php
							/** This filter is documented in src/Modules/Builtin/Cards.php */
							$w87_core_support = apply_filters( 'w87_core_support_url', 'https://wolf1987.com/contact/', $w87_core['context'] );
							$w87_core_actions = array(
								array( 'plus', __( 'New Project', 'w87-core' ), $w87_core_records ? Workspace::new_url( Workspace::PROJECT ) : ( current_user_can( 'edit_pages' ) ? admin_url( 'post-new.php?post_type=page' ) : '' ), 'magenta' ),
								array( 'upload', __( 'Upload Media', 'w87-core' ), current_user_can( 'upload_files' ) ? admin_url( 'media-new.php' ) : '', 'cyan' ),
								array( 'refresh', __( 'Deploy Update', 'w87-core' ), current_user_can( 'update_plugins' ) ? admin_url( 'update-core.php' ) : '', 'cyan' ),
								array( 'headset', __( 'Get Support', 'w87-core' ), is_string( $w87_core_support ) ? $w87_core_support : '', 'magenta' ),
							);
							foreach ( $w87_core_actions as $w87_core_action ) :
								if ( '' === $w87_core_action[2] ) {
									continue;
								}
								?>
								<a class="w87-cc-action w87-cc-action--<?php echo esc_attr( $w87_core_action[3] ); ?>" href="<?php echo esc_url( $w87_core_action[2] ); ?>"><?php echo $w87_core_icon( $w87_core_action[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php echo esc_html( $w87_core_action[1] ); ?></span></a>
							<?php endforeach; ?>
						</div>
					</section>
				</div>

				<section class="w87-cc-panel w87-cc-board" aria-labelledby="w87-cc-board-title">
					<header class="w87-cc-board__head">
						<h2 id="w87-cc-board-title"><?php echo $w87_core_icon( 'tasks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Task Board', 'w87-core' ); ?></h2>
						<p><?php esc_html_e( 'Plan, prioritize and keep our work moving.', 'w87-core' ); ?></p>
						<?php if ( $w87_core_records ) : ?>
							<nav class="w87-cc-seg" aria-label="<?php esc_attr_e( 'Task views', 'w87-core' ); ?>">
								<span class="is-active" aria-current="page"><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Board', 'w87-core' ); ?></span>
								<a href="<?php echo esc_url( Workspace::list_url( Workspace::TASK ) ); ?>"><?php echo $w87_core_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'List', 'w87-core' ); ?></a>
							</nav>
							<a class="w87-cc-btn" href="<?php echo esc_url( Workspace::new_url( Workspace::TASK ) ); ?>"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Add Task', 'w87-core' ); ?></a>
						<?php endif; ?>
					</header>

					<?php if ( ! $w87_core_ws ) : ?>
						<?php UI::empty_state( __( 'No task records on this site', 'w87-core' ), __( 'Sites, projects and tasks appear here once they are added.', 'w87-core' ), 'tasks' ); ?>
					<?php else : ?>
						<div class="w87-cc-cols">
							<?php foreach ( $w87_core_d['board'] as $w87_core_status => $w87_core_tasks ) : ?>
								<?php
								$w87_core_limit = 'done' === $w87_core_status ? 3 : 4;
								$w87_core_rest  = count( $w87_core_tasks ) - $w87_core_limit;
								?>
								<div class="w87-cc-col w87-cc-col--<?php echo esc_attr( $w87_core_status ); ?>" data-status="<?php echo esc_attr( $w87_core_status ); ?>">
									<h3><span class="w87-cc-col__ring" aria-hidden="true"></span><?php echo esc_html( $w87_core_labels[ $w87_core_status ] ); ?><span class="w87-cc-col__count"><?php echo esc_html( number_format_i18n( count( $w87_core_tasks ) ) ); ?></span></h3>
									<ul class="w87-cc-cards">
										<?php foreach ( array_slice( $w87_core_tasks, 0, $w87_core_limit ) as $w87_core_task ) : ?>
											<?php $w87_core_done = 'done' === $w87_core_status; ?>
											<li class="w87-cc-card<?php echo $w87_core_done ? ' is-done' : ''; ?>" data-task="<?php echo esc_attr( (string) $w87_core_task['id'] ); ?>">
												<?php if ( $w87_core_task['edit'] ) : ?>
													<button type="button" class="w87-cc-check" aria-pressed="<?php echo $w87_core_done ? 'true' : 'false'; ?>" data-next="<?php echo esc_attr( $w87_core_done ? 'todo' : 'done' ); ?>" title="<?php echo $w87_core_done ? esc_attr__( 'Move back to To Do', 'w87-core' ) : esc_attr__( 'Mark as done', 'w87-core' ); ?>"><span class="screen-reader-text"><?php echo $w87_core_done ? esc_html__( 'Move back to To Do', 'w87-core' ) : esc_html__( 'Mark as done', 'w87-core' ); ?></span></button>
												<?php else : ?>
													<span class="w87-cc-check" aria-hidden="true"></span>
												<?php endif; ?>
												<span class="w87-cc-card__body">
													<?php if ( $w87_core_task['edit'] ) : ?>
														<a class="w87-cc-card__title" href="<?php echo esc_url( $w87_core_task['edit'] ); ?>"><?php echo esc_html( $w87_core_task['title'] ); ?></a>
													<?php else : ?>
														<span class="w87-cc-card__title"><?php echo esc_html( $w87_core_task['title'] ); ?></span>
													<?php endif; ?>
													<?php if ( '' !== $w87_core_task['tag'] ) : ?>
														<span class="w87-cc-tag"><?php echo esc_html( $w87_core_task['tag'] ); ?></span>
													<?php endif; ?>
												</span>
												<?php if ( '' !== $w87_core_task['assignee'] ) : ?>
													<span class="w87-cc-avatar" title="<?php echo esc_attr( $w87_core_task['assignee'] ); ?>"><?php echo esc_html( $w87_core_initials( $w87_core_task['assignee'] ) ); ?></span>
												<?php endif; ?>
											</li>
										<?php endforeach; ?>
										<?php if ( ! $w87_core_tasks ) : ?>
											<li class="w87-cc-cards__empty"><?php esc_html_e( 'Nothing here yet', 'w87-core' ); ?></li>
										<?php endif; ?>
									</ul>
									<?php if ( $w87_core_rest > 0 ) : ?>
										<a class="w87-cc-col__more" href="<?php echo esc_url( Workspace::list_url( Workspace::TASK ) ); ?>">
											<?php
											/* translators: %s: number of further tasks. */
											echo esc_html( sprintf( __( '+%s more', 'w87-core' ), number_format_i18n( $w87_core_rest ) ) );
											?>
										</a>
									<?php endif; ?>
									<?php if ( $w87_core_records ) : ?>
										<?php if ( 'done' === $w87_core_status ) : ?>
											<a class="w87-cc-col__add" href="<?php echo esc_url( Workspace::list_url( Workspace::TASK ) ); ?>"><?php esc_html_e( 'View Completed', 'w87-core' ); ?><?php echo $w87_core_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
										<?php else : ?>
											<a class="w87-cc-col__add" href="<?php echo esc_url( Workspace::new_url( Workspace::TASK, $w87_core_status ) ); ?>"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Add Task', 'w87-core' ); ?></a>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<section class="w87-cc-eco" aria-labelledby="w87-cc-eco-title">
				<div class="w87-cc-eco__intro">
					<?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<div>
						<h2 id="w87-cc-eco-title"><?php esc_html_e( 'W87 Ecosystem', 'w87-core' ); ?></h2>
						<p><?php esc_html_e( 'Your tools. A unified workflow.', 'w87-core' ); ?></p>
					</div>
				</div>
				<div class="w87-cc-eco__list">
					<?php foreach ( $w87_core_d['eco'] as $w87_core_p ) : ?>
						<a class="w87-cc-prod" href="<?php echo esc_url( $w87_core_p[5] ); ?>">
							<span class="w87-cc-prod__icon"><?php echo $w87_core_icon( $w87_core_p[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
							<span class="w87-cc-prod__txt"><strong><?php echo esc_html( $w87_core_p[1] ); ?></strong><small><?php echo esc_html( $w87_core_p[2] ); ?></small></span>
							<span class="w87-cc-badge w87-cc-badge--<?php echo esc_attr( $w87_core_p[4] ); ?>"><?php echo esc_html( $w87_core_p[3] ); ?></span>
						</a>
					<?php endforeach; ?>
					<a class="w87-cc-prod w87-cc-prod--more" href="#w87-cc-details">
						<span class="w87-cc-prod__icon"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						<span class="w87-cc-prod__txt"><strong><?php esc_html_e( 'More Tools', 'w87-core' ); ?></strong><small>
							<?php
							/* translators: %s: number of planned products. */
							echo esc_html( $w87_core_d['planned'] ? sprintf( _n( '%s planned', '%s planned', $w87_core_d['planned'], 'w87-core' ), number_format_i18n( $w87_core_d['planned'] ) ) : __( 'Expanding…', 'w87-core' ) );
							?>
						</small></span>
					</a>
				</div>
			</section>

			<?php if ( $w87_core['main'] || $w87_core['side'] ) : ?>
				<details class="w87-cc-details" id="w87-cc-details">
					<summary><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Modules, diagnostics and activity', 'w87-core' ); ?><?php echo $w87_core_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></summary>
					<div class="w87-grid">
						<?php foreach ( array_merge( $w87_core['main'], $w87_core['side'] ) as $w87_core_module ) : ?>
							<?php
							if ( 'quick-actions' === $w87_core_module->id() ) {
								continue;
							}
							?>
							<section id="<?php echo esc_attr( 'w87-module-' . $w87_core_module->id() ); ?>" class="w87-card w87-card--<?php echo esc_attr( $w87_core_module->id() ); ?>" aria-labelledby="<?php echo esc_attr( 'w87-title-' . $w87_core_module->id() ); ?>">
								<h2 class="w87-card__title" id="<?php echo esc_attr( 'w87-title-' . $w87_core_module->id() ); ?>"><?php echo esc_html( $w87_core_module->label() ); ?></h2>
								<?php echo $w87_core['registry']->render( $w87_core_module, $w87_core['context'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Modules escape their own output. ?>
							</section>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endif; ?>
		</main>
	</div>
</div>
