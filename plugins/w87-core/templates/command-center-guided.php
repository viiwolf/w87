<?php
/**
 * Client Command Center, template "guided" (version in ClientCenter::templates()).
 * Modelled on the Koller Search Command Center.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from CommandCenter::render(); $w87_core['guided'] from ClientCenter::data().
 */

use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_g    = $w87_core['guided'];
$w87_core_show = static function ( $widget ) use ( $w87_core_g ) {
	return ! in_array( $widget, $w87_core_g['hidden'], true );
};
$w87_core_side = $w87_core_show( 'overview' ) || ( $w87_core_show( 'tip' ) && ! empty( $w87_core_g['tip'] ) );
?>
<div class="w87-gc" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-template="<?php echo esc_attr( $w87_core_g['template']['id'] . '@' . $w87_core_g['template']['version'] ); ?>">
	<?php if ( ! empty( $w87_core['is_preview'] ) ) : ?>
		<p class="w87-gc__preview">
			<?php
			/* translators: 1: template name, 2: template version. */
			echo esc_html( sprintf( __( 'Client preview of the %1$s template, version %2$s. Clients see this screen.', 'w87-core' ), $w87_core_g['template']['label'], $w87_core_g['template']['version'] ) );
			if ( $w87_core_g['skipped']['missing'] > 0 ) {
				echo ' ';
				/* translators: %d: number of quick actions. */
				echo esc_html( sprintf( _n( '%d configured quick action is hidden because its content type or homepage does not exist.', '%d configured quick actions are hidden because their content type or homepage does not exist.', (int) $w87_core_g['skipped']['missing'], 'w87-core' ), (int) $w87_core_g['skipped']['missing'] ) );
			}
			?>
			<a href="<?php echo esc_url( $w87_core['base_url'] ); ?>"><?php esc_html_e( 'Back to Studio', 'w87-core' ); ?></a>
		</p>
	<?php endif; ?>

	<?php if ( $w87_core_show( 'hero' ) ) : ?>
		<section class="w87-gc__hero" aria-labelledby="w87-gc-title">
			<div class="w87-gc__hero-copy">
				<p class="w87-gc__eyebrow"><?php echo esc_html( $w87_core_g['text']['eyebrow'] ); ?></p>
				<h1 id="w87-gc-title"><?php echo esc_html( $w87_core_g['text']['title'] ); ?></h1>
				<p class="w87-gc__intro"><?php echo esc_html( $w87_core_g['text']['intro'] ); ?></p>
				<?php if ( $w87_core_g['button'] ) : ?>
					<a class="w87-gc__hero-btn" href="<?php echo esc_url( $w87_core_g['button'][1] ); ?>"><?php echo UI::icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $w87_core_g['button'][0] ); ?></a>
				<?php endif; ?>
			</div>
			<div class="w87-gc__hero-brand">
				<?php if ( '' !== $w87_core_g['logo'] ) : ?>
					<img src="<?php echo esc_url( $w87_core_g['logo'] ); ?>" alt="<?php echo esc_attr( $w87_core_g['site'] ); ?>">
				<?php else : ?>
					<strong class="w87-gc__site"><?php echo esc_html( $w87_core_g['site'] ); ?></strong>
				<?php endif; ?>
				<?php if ( '' !== $w87_core_g['tagline'] ) : ?>
					<span class="w87-gc__tagline"><?php echo esc_html( $w87_core_g['tagline'] ); ?></span>
				<?php endif; ?>
			</div>
		</section>
	<?php else : ?>
		<h1 class="screen-reader-text"><?php echo esc_html( $w87_core_g['text']['title'] ); ?></h1>
	<?php endif; ?>

	<?php if ( $w87_core_show( 'actions' ) && ! empty( $w87_core_g['actions'] ) ) : ?>
		<section class="w87-gc__actions" aria-labelledby="w87-gc-actions">
			<div class="w87-gc__head">
				<div>
					<h2 id="w87-gc-actions"><?php esc_html_e( 'Quick Actions', 'w87-core' ); ?></h2>
					<p><?php esc_html_e( 'Go directly to the areas updated most often.', 'w87-core' ); ?></p>
				</div>
				<?php if ( '' !== $w87_core_g['all'] ) : ?>
					<a class="w87-gc__all" href="<?php echo esc_url( $w87_core_g['all'] ); ?>"><?php esc_html_e( 'Open all pages', 'w87-core' ); ?><?php echo UI::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
				<?php endif; ?>
			</div>
			<div class="w87-gc__cards" style="--gc-cards:<?php echo (int) count( $w87_core_g['actions'] ); ?>">
				<?php foreach ( $w87_core_g['actions'] as $w87_core_a ) : ?>
					<a class="w87-gc__card" href="<?php echo esc_url( $w87_core_a[3] ); ?>">
						<span class="w87-gc__card-icon"><?php echo UI::icon( $w87_core_a[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						<span class="w87-gc__card-go" aria-hidden="true"><?php echo UI::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						<strong><?php echo esc_html( $w87_core_a[1] ); ?></strong>
						<span><?php echo esc_html( $w87_core_a[2] ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $w87_core_show( 'guide' ) || $w87_core_side ) : ?>
		<div class="w87-gc__grid<?php echo $w87_core_show( 'guide' ) && $w87_core_side ? '' : ' is-single'; ?>">
			<?php if ( $w87_core_show( 'guide' ) ) : ?>
				<section class="w87-gc__panel" aria-labelledby="w87-gc-guide">
					<header class="w87-gc__panel-head">
						<h2 id="w87-gc-guide"><?php esc_html_e( 'Page Management Guide', 'w87-core' ); ?></h2>
						<p><?php esc_html_e( 'A safe workflow for everyday website updates.', 'w87-core' ); ?></p>
					</header>
					<ol class="w87-gc__steps">
						<?php foreach ( $w87_core_g['guide'] as $w87_core_i => $w87_core_step ) : ?>
							<li>
								<span class="w87-gc__num" aria-hidden="true"><?php echo (int) $w87_core_i + 1; ?></span>
								<div>
									<h3><?php echo esc_html( $w87_core_step[0] ); ?></h3>
									<p><?php echo esc_html( $w87_core_step[1] ); ?></p>
								</div>
								<span class="w87-gc__tag"><?php echo esc_html( $w87_core_step[2] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
					<?php if ( '' !== $w87_core_g['text']['important'] ) : ?>
						<div class="w87-gc__important" role="note">
							<strong><?php esc_html_e( 'Important', 'w87-core' ); ?></strong>
							<p><?php echo esc_html( $w87_core_g['text']['important'] ); ?></p>
						</div>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<?php if ( $w87_core_side ) : ?>
				<aside class="w87-gc__panel" aria-labelledby="w87-gc-overview">
					<?php if ( $w87_core_show( 'overview' ) ) : ?>
						<header class="w87-gc__panel-head">
							<h2 id="w87-gc-overview"><?php esc_html_e( 'Website Overview', 'w87-core' ); ?></h2>
							<p><?php esc_html_e( 'Live information for routine administration.', 'w87-core' ); ?></p>
						</header>
						<dl class="w87-gc__rows">
							<?php foreach ( $w87_core_g['overview'] as $w87_core_row ) : ?>
								<div>
									<dt><?php echo esc_html( $w87_core_row[0] ); ?></dt>
									<dd>
										<?php if ( '' !== $w87_core_row[3] ) : ?>
											<a class="w87-gc__badge is-<?php echo esc_attr( $w87_core_row[2] ); ?>" href="<?php echo esc_url( $w87_core_row[3] ); ?>"><?php echo esc_html( $w87_core_row[1] ); ?></a>
										<?php else : ?>
											<span class="w87-gc__badge is-<?php echo esc_attr( $w87_core_row[2] ); ?>"><?php echo esc_html( $w87_core_row[1] ); ?></span>
										<?php endif; ?>
									</dd>
								</div>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
					<?php if ( $w87_core_show( 'tip' ) && ! empty( $w87_core_g['tip'] ) ) : ?>
						<div class="w87-gc__tip">
							<h3><?php echo esc_html( $w87_core_g['tip']['title'] ); ?></h3>
							<p><?php echo esc_html( $w87_core_g['tip']['text'] ); ?></p>
							<a href="<?php echo esc_url( $w87_core_g['tip']['url'] ); ?>"><?php echo esc_html( $w87_core_g['tip']['label'] ); ?></a>
						</div>
					<?php endif; ?>
				</aside>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<p class="w87-gc__foot">
		<?php
		/* translators: %s: site name. */
		echo esc_html( sprintf( __( '%s Admin Command Center', 'w87-core' ), $w87_core_g['site'] ) );
		?>
		<span aria-hidden="true">&middot;</span>
		<a href="<?php echo esc_url( add_query_arg( 'w87_native', '1', admin_url( 'index.php' ) ) ); ?>"><?php esc_html_e( 'WordPress Dashboard', 'w87-core' ); ?></a>
	</p>
</div>
