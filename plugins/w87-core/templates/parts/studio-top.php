<?php
/**
 * Shared W87 Studio header: title, search, client preview, updates and account.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data. Uses 'frame', 'user', 'base_url', and
 *                      optionally 'title', 'subtitle' (the dashboard
 *                      shows a welcome line instead) and 'action'
 *                      ([url, label] for the header button).
 */

use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_d    = $w87_core['frame'];
$w87_core_user = $w87_core['user'];
$w87_core_icon = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_role = '';
if ( ! empty( $w87_core_user->roles ) ) {
	$w87_core_roles = wp_roles()->role_names;
	$w87_core_first = reset( $w87_core_user->roles );
	$w87_core_role  = isset( $w87_core_roles[ $w87_core_first ] ) ? translate_user_role( $w87_core_roles[ $w87_core_first ] ) : '';
}
?>
			<header class="w87-cc-top">
				<div class="w87-cc-top__title">
					<?php if ( ! empty( $w87_core['hero'] ) ) : ?>
						<?php // The screen draws its own hero title below. ?>
					<?php elseif ( ! empty( $w87_core['title'] ) ) : ?>
						<h1><?php echo esc_html( $w87_core['title'] ); ?></h1>
						<p><?php echo esc_html( $w87_core['subtitle'] ); ?></p>
					<?php else : ?>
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
					<?php endif; ?>
				</div>
				<div class="w87-cc-top__end">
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
				<?php if ( ! empty( $w87_core['action'] ) ) : ?>
					<a class="w87-cc-btn w87-cc-top__action" href="<?php echo esc_url( $w87_core['action'][0] ); ?>"><?php echo $w87_core_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $w87_core['action'][1] ); ?></a>
				<?php endif; ?>
				</div>
			</header>
