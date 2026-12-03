<?php
/**
 * W87 Tema > Overview.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Tema;
use W87\Core\Tema\Library;

defined( 'ABSPATH' ) || exit;

$w87_core_recent = array_slice( $w87_core['history'], 0, 6 );
$w87_core_colors = isset( $w87_core['brand']['colors'] ) && is_array( $w87_core['brand']['colors'] ) ? $w87_core['brand']['colors'] : array();
$w87_core_looks  = array(
	'light' => __( 'Light', 'w87-core' ),
	'dark'  => __( 'Dark', 'w87-core' ),
	'auto'  => __( 'Auto', 'w87-core' ),
);
$w87_core_first  = $w87_core['kits'] ? reset( $w87_core['kits'] ) : null;
require __DIR__ . '/tema-stats.php';
?>
<div class="w87-tema-grid">
	<div class="w87-tema-col">
		<section class="w87-noto-card w87-tema-steps">
			<header><h2><?php echo $w87_core_icon( 'zap' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Your website, in 3 simple steps', 'w87-core' ); ?></h2></header>
			<ol>
				<li><a href="<?php echo esc_url( Tema::url( 'kits' ) ); ?>"><?php echo $w87_core_icon( 'grid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b>1</b><span><strong><?php esc_html_e( 'Choose a kit', 'w87-core' ); ?></strong><small><?php esc_html_e( 'or start from scratch', 'w87-core' ); ?></small></span></a></li>
				<li><a href="<?php echo esc_url( Tema::url( 'settings' ) ); ?>"><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b>2</b><span><strong><?php esc_html_e( 'Customize', 'w87-core' ); ?></strong><small><?php esc_html_e( 'brand, layout, content', 'w87-core' ); ?></small></span></a></li>
				<li class="is-launch"><a href="<?php echo esc_url( Tema::url( 'settings' ) . '#w87-tema-activate' ); ?>"><?php echo $w87_core_icon( 'rocket' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><b>3</b><span><strong><?php esc_html_e( 'Launch', 'w87-core' ); ?></strong><small><?php esc_html_e( 'preview, then go live', 'w87-core' ); ?></small></span></a></li>
			</ol>
		</section>

		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Site Kits', 'w87-core' ); ?> <small><?php esc_html_e( 'A complete, professional website to start from.', 'w87-core' ); ?></small></h2><a class="w87-noto-more" href="<?php echo esc_url( Tema::url( 'kits' ) ); ?>"><?php esc_html_e( 'View all kits', 'w87-core' ); ?> →</a></header>
			<div class="w87-tema-kits is-row">
				<?php
				foreach ( array_slice( $w87_core['kits'], 0, 4 ) as $w87_core_kit ) {
					$w87_core_state = $w87_core['states'][ $w87_core_kit['slug'] ];
					require __DIR__ . '/tema-kit-card.php';
				}
				$w87_core_next_limit = max( 0, 4 - count( $w87_core['kits'] ) );
				require __DIR__ . '/tema-kit-planned.php';
				?>
			</div>
		</section>

		<div class="w87-tema-trio">
			<section class="w87-noto-card w87-tema-lib">
				<header><h2><?php echo $w87_core_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Templates', 'w87-core' ); ?></h2></header>
				<p>
					<?php
					/* translators: %d: number of templates. */
					echo esc_html( sprintf( _n( '%d template for pages, posts, archives and more.', '%d templates for pages, posts, archives and more.', $w87_core_c['templates'], 'w87-core' ), $w87_core_c['templates'] ) );
					?>
				</p>
				<a class="w87-noto-btn" href="<?php echo esc_url( Tema::url( 'templates' ) ); ?>"><?php esc_html_e( 'Explore templates', 'w87-core' ); ?> →</a>
			</section>
			<section class="w87-noto-card w87-tema-lib">
				<header><h2><?php echo $w87_core_icon( 'cards' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Patterns', 'w87-core' ); ?></h2></header>
				<p>
					<?php
					/* translators: %d: number of patterns. */
					echo esc_html( sprintf( _n( '%d ready section: heroes, services, work, process, calls to action and contact.', '%d ready sections: heroes, services, work, process, calls to action and contact.', $w87_core_c['patterns'], 'w87-core' ), $w87_core_c['patterns'] ) );
					?>
				</p>
				<a class="w87-noto-btn" href="<?php echo esc_url( Tema::url( 'patterns' ) ); ?>"><?php esc_html_e( 'Explore patterns', 'w87-core' ); ?> →</a>
			</section>
			<section class="w87-noto-card w87-tema-lib">
				<header><h2><?php echo $w87_core_icon( 'box' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Global Sections', 'w87-core' ); ?></h2></header>
				<p><?php esc_html_e( 'Header, footer and sections you edit once and use on every page.', 'w87-core' ); ?></p>
				<a class="w87-noto-btn" href="<?php echo esc_url( Tema::url( 'sections' ) ); ?>"><?php esc_html_e( 'Manage sections', 'w87-core' ); ?> →</a>
			</section>
		</div>
	</div>

	<aside class="w87-tema-col is-side">
		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?></h2></header>
			<div class="w87-tema-pane" data-tema-pane="
			<?php
			echo esc_attr(
				wp_json_encode(
					$w87_core_status['active'] || ! $w87_core_first ? array( 'type' => 'site' ) : array(
						'type' => 'kit',
						'id'   => $w87_core_first['slug'],
					)
				)
			);
			?>
			" data-tema-device="desktop"></div>
			<p class="w87-tema-note">
				<?php
				echo esc_html(
					$w87_core_status['active']
						? __( 'Your home page as visitors see it.', 'w87-core' )
						: __( 'Your site with W87 Tema, before you activate it. Visitors still see your current theme.', 'w87-core' )
				);
				?>
			</p>
			<button type="button" class="w87-noto-btn is-primary"<?php $w87_core_pv( array( 'type' => 'site' ), __( 'Your site with W87 Tema', 'w87-core' ) ); ?>><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Open live preview', 'w87-core' ); ?></button>
		</section>

		<section class="w87-noto-card">
			<header><h2><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Customize & Activate', 'w87-core' ); ?></h2></header>
			<div class="w87-tema-quick">
				<a href="<?php echo esc_url( Tema::url( 'settings' ) ); ?>"><?php echo $w87_core_icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Theme Settings', 'w87-core' ); ?></span></a>
				<a href="<?php echo esc_url( Tema::url( 'parts' ) ); ?>"><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Header', 'w87-core' ); ?></span></a>
				<a href="<?php echo esc_url( Tema::url( 'parts' ) . '#w87-tema-footer' ); ?>"><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Footer', 'w87-core' ); ?></span></a>
				<a href="<?php echo esc_url( $w87_core['noto'] ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Brand (Noto)', 'w87-core' ); ?></span></a>
			</div>
			<dl class="w87-tema-facts">
				<dt><?php esc_html_e( 'Appearance', 'w87-core' ); ?></dt>
				<dd><?php echo esc_html( isset( $w87_core_looks[ $w87_core['look'] ] ) ? $w87_core_looks[ $w87_core['look'] ] : __( 'Each user’s choice', 'w87-core' ) ); ?></dd>
				<dt><?php esc_html_e( 'Brand colours', 'w87-core' ); ?></dt>
				<dd class="w87-tema-dots">
					<?php foreach ( array_slice( $w87_core_colors, 0, 6 ) as $w87_core_hex ) : ?>
						<?php if ( is_string( $w87_core_hex ) && preg_match( '/^#[0-9a-f]{3,6}$/i', $w87_core_hex ) ) : ?>
							<i style="background:<?php echo esc_attr( $w87_core_hex ); ?>" title="<?php echo esc_attr( strtoupper( $w87_core_hex ) ); ?>"></i>
						<?php endif; ?>
					<?php endforeach; ?>
					<a href="<?php echo esc_url( $w87_core['noto'] . '&tab=colors' ); ?>"><?php esc_html_e( 'Edit in Noto', 'w87-core' ); ?></a>
				</dd>
				<dt><?php esc_html_e( 'Layout', 'w87-core' ); ?></dt>
				<dd><?php echo esc_html( ucfirst( $w87_core['live']['layout'] ) . ' · ' . $w87_core['live']['container'] . ' px' ); ?></dd>
				<dt><?php esc_html_e( 'Typography', 'w87-core' ); ?></dt>
				<dd><?php esc_html_e( 'Jost, with Alata for numbers', 'w87-core' ); ?></dd>
			</dl>
		</section>

		<section class="w87-noto-card w87-tema-history">
			<header><h2><?php echo $w87_core_icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Restore points', 'w87-core' ); ?></h2></header>
			<?php if ( ! $w87_core_recent ) : ?>
				<p class="w87-tema-note"><?php esc_html_e( 'Nothing changed yet. Every change Tema makes to your live site is saved here first, so you can undo it.', 'w87-core' ); ?></p>
			<?php else : ?>
				<ul>
					<?php foreach ( $w87_core_recent as $w87_core_p ) : ?>
						<li class="<?php echo $w87_core_p['done'] ? 'is-done' : ''; ?>">
							<span><b><?php echo esc_html( $w87_core_p['label'] ); ?></b><small>
							<?php
							/* translators: %s: time ago. */
							echo esc_html( sprintf( __( '%s ago', 'w87-core' ), human_time_diff( (int) $w87_core_p['time'] ) ) );
							?>
							</small></span>
							<?php if ( $w87_core_p['done'] ) : ?>
								<em><?php esc_html_e( 'Undone', 'w87-core' ); ?></em>
							<?php else : ?>
								<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
									<?php $w87_core_form( 'undo', $w87_core_p['id'], 'overview' ); ?>
									<button type="submit" class="w87-noto-btn is-sm"><?php esc_html_e( 'Undo', 'w87-core' ); ?></button>
								</form>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</aside>
</div>

<ul class="w87-tema-strip">
	<li><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'One theme, many kits', 'w87-core' ); ?></b><small><?php esc_html_e( 'Industry kits, no theme forks', 'w87-core' ); ?></small></span></li>
	<li><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Preview first', 'w87-core' ); ?></b><small><?php esc_html_e( 'Desktop, tablet and mobile', 'w87-core' ); ?></small></span></li>
	<li><?php echo $w87_core_icon( 'WordPress' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Native WordPress', 'w87-core' ); ?></b><small><?php esc_html_e( 'Blocks, patterns, templates', 'w87-core' ); ?></small></span></li>
	<li><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Your Noto brand', 'w87-core' ); ?></b><small><?php esc_html_e( 'Colours and logo, one source', 'w87-core' ); ?></small></span></li>
	<li><?php echo $w87_core_icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><b><?php esc_html_e( 'Undo anything', 'w87-core' ); ?></b><small><?php esc_html_e( 'A restore point for every change', 'w87-core' ); ?></small></span></li>
</ul>
