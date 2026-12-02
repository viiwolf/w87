<?php
/**
 * Command Center template.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from CommandCenter::render().
 */

use W87\Core\Permissions;
use W87\Core\Redirects;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_studio   = Permissions::STUDIO === $w87_core['view'];
$w87_core_user     = $w87_core['user'];
$w87_core_initials = strtoupper( substr( (string) $w87_core_user->display_name, 0, 1 ) );
?>
<div class="w87-core-app" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="<?php echo esc_attr( $w87_core['view'] ); ?>">
	<div class="w87-shell">
		<aside class="w87-sidebar" aria-label="<?php esc_attr_e( 'W87 navigation', 'w87-core' ); ?>">
			<a class="w87-brand" href="<?php echo esc_url( $w87_core['base_url'] ); ?>">
				<img class="w87-brand__badge" src="<?php echo esc_url( UI::badge_url() ); ?>" width="96" height="96" alt="<?php esc_attr_e( 'W87', 'w87-core' ); ?>">
				<span class="w87-brand__name"><?php echo $w87_core_studio ? esc_html__( 'W87 Studio', 'w87-core' ) : esc_html__( 'W87', 'w87-core' ); ?></span>
				<span class="w87-brand__sub"><?php echo $w87_core_studio ? esc_html__( 'Command Center', 'w87-core' ) : esc_html__( 'Client workspace', 'w87-core' ); ?></span>
			</a>
			<?php foreach ( $w87_core['nav'] as $w87_core_group ) : ?>
				<div class="w87-nav-group">
					<div class="w87-nav-label"><?php echo esc_html( $w87_core_group['label'] ); ?></div>
					<?php foreach ( $w87_core_group['items'] as $w87_core_item ) : ?>
						<a class="w87-nav-item<?php echo $w87_core_item[5] ? ' is-current' : ''; ?>" href="<?php echo esc_url( $w87_core_item[2] ); ?>"<?php echo $w87_core_item[5] ? ' aria-current="page"' : ''; ?>>
							<?php echo UI::icon( $w87_core_item[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
							<span><?php echo esc_html( $w87_core_item[1] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
			<div class="w87-sidebar__foot">
				<span class="w87-dot w87-dot--good" aria-hidden="true"></span>
				<?php
				/* translators: %s: plugin version. */
				echo esc_html( sprintf( __( 'W87 Core %s', 'w87-core' ), W87_CORE_VERSION ) );
				?>
			</div>
		</aside>

		<main class="w87-main">
			<header class="w87-topbar">
				<div class="w87-topbar__title">
					<h1><?php echo $w87_core_studio ? esc_html__( 'W87 Studio Command Center', 'w87-core' ) : esc_html__( 'Your Command Center', 'w87-core' ); ?></h1>
					<p><?php echo $w87_core_studio ? esc_html__( 'A modern WordPress workspace for this site, its content and W87 modules.', 'w87-core' ) : esc_html__( 'Everything you need to look after your website, in one place.', 'w87-core' ); ?></p>
				</div>
				<div class="w87-topbar__tools">
					<?php if ( Permissions::STUDIO === $w87_core['experience'] ) : ?>
						<span class="w87-pill w87-pill--env" title="<?php esc_attr_e( 'WordPress environment type', 'w87-core' ); ?>"><?php echo UI::icon( 'code' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( ucfirst( $w87_core['environment'] ) ); ?></span>
						<nav class="w87-switch" aria-label="<?php esc_attr_e( 'Command Center view', 'w87-core' ); ?>">
							<a class="<?php echo $w87_core_studio ? 'is-active' : ''; ?>" href="<?php echo esc_url( $w87_core['base_url'] ); ?>"<?php echo $w87_core_studio ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Studio', 'w87-core' ); ?></a>
							<a class="<?php echo $w87_core_studio ? '' : 'is-active'; ?>" href="<?php echo esc_url( add_query_arg( 'w87_view', 'client', $w87_core['base_url'] ) ); ?>"<?php echo $w87_core_studio ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Client preview', 'w87-core' ); ?></a>
						</nav>
					<?php endif; ?>
					<a class="w87-pill w87-pill--user" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>">
						<span class="w87-avatar" aria-hidden="true"><?php echo esc_html( $w87_core_initials ); ?></span>
						<span class="w87-pill__text"><strong><?php echo esc_html( $w87_core_user->display_name ); ?></strong><small><?php echo Permissions::STUDIO === $w87_core['experience'] ? esc_html__( 'Studio', 'w87-core' ) : esc_html__( 'Client', 'w87-core' ); ?></small></span>
					</a>
				</div>
			</header>

			<?php if ( $w87_core['is_preview'] ) : ?>
				<div class="w87-preview-note" role="status">
					<?php echo UI::icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<span><?php esc_html_e( 'You are previewing the Client layout. Your own permissions have not changed, so some links may show tools a client account would not have.', 'w87-core' ); ?></span>
				</div>
			<?php endif; ?>

			<div class="w87-layout">
				<div class="w87-layout__main">
					<section class="w87-hero" aria-labelledby="w87-hero-title">
						<div class="w87-hero__text">
							<div class="w87-hero__kicker"><?php echo $w87_core_studio ? esc_html__( 'W87 Studio', 'w87-core' ) : esc_html__( 'W87', 'w87-core' ); ?></div>
							<h2 id="w87-hero-title"><?php esc_html_e( 'The power of WordPress.', 'w87-core' ); ?><br><?php esc_html_e( 'The simplicity of W87.', 'w87-core' ); ?></h2>
							<p><?php echo $w87_core_studio ? esc_html__( 'Welcome to the W87 Studio Command Center, your workspace to build, manage and grow this WordPress site.', 'w87-core' ) : esc_html__( 'Your pages, posts and media, organised in one clean workspace.', 'w87-core' ); ?></p>
							<div class="w87-hero__actions">
								<?php if ( current_user_can( 'edit_pages' ) ) : ?>
									<a class="w87-btn w87-btn--primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php echo UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'New page', 'w87-core' ); ?></a>
								<?php elseif ( current_user_can( 'edit_posts' ) ) : ?>
									<a class="w87-btn w87-btn--primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php echo UI::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'New post', 'w87-core' ); ?></a>
								<?php endif; ?>
								<a class="w87-btn w87-btn--ghost" href="<?php echo esc_url( Redirects::native_dashboard_url() ); ?>"><?php echo UI::icon( 'WordPress' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Open WordPress', 'w87-core' ); ?></a>
							</div>
						</div>
						<img class="w87-hero__badge" src="<?php echo esc_url( UI::badge_url() ); ?>" width="256" height="256" alt="">
					</section>

					<div class="w87-grid">
						<?php foreach ( $w87_core['main'] as $w87_core_module ) : ?>
							<section id="<?php echo esc_attr( 'w87-module-' . $w87_core_module->id() ); ?>" class="w87-card w87-card--<?php echo esc_attr( $w87_core_module->id() ); ?>" aria-labelledby="<?php echo esc_attr( 'w87-title-' . $w87_core_module->id() ); ?>">
								<h2 class="w87-card__title" id="<?php echo esc_attr( 'w87-title-' . $w87_core_module->id() ); ?>"><?php echo esc_html( $w87_core_module->label() ); ?></h2>
								<?php echo $w87_core['registry']->render( $w87_core_module, $w87_core['context'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Modules escape their own output. ?>
							</section>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="w87-layout__side">
					<?php foreach ( $w87_core['side'] as $w87_core_module ) : ?>
						<section id="<?php echo esc_attr( 'w87-module-' . $w87_core_module->id() ); ?>" class="w87-card w87-card--<?php echo esc_attr( $w87_core_module->id() ); ?>" aria-labelledby="<?php echo esc_attr( 'w87-title-' . $w87_core_module->id() ); ?>">
							<h2 class="w87-card__title" id="<?php echo esc_attr( 'w87-title-' . $w87_core_module->id() ); ?>"><?php echo esc_html( $w87_core_module->label() ); ?></h2>
							<?php echo $w87_core['registry']->render( $w87_core_module, $w87_core['context'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Modules escape their own output. ?>
						</section>
					<?php endforeach; ?>
				</div>
			</div>

			<footer class="w87-footer">
				<span><?php esc_html_e( 'W87 Command Center for WordPress', 'w87-core' ); ?></span>
				<span>
					<?php
					/* translators: %s: year. */
					echo esc_html( sprintf( __( '© %s Wolf 1987', 'w87-core' ), gmdate( 'Y' ) ) );
					?>
				</span>
			</footer>
		</main>
	</div>
</div>
