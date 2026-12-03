<?php
/**
 * W87 Tema > Header & Footer.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Tema\Sections;

defined( 'ABSPATH' ) || exit;

$w87_core_areas = array(
	'header' => __( 'Header', 'w87-core' ),
	'footer' => __( 'Footer', 'w87-core' ),
);
$w87_core_live  = $w87_core['status']['active'];
require __DIR__ . '/tema-stats.php';
?>
<div class="w87-tema-grid">
	<div class="w87-tema-col">
		<?php foreach ( $w87_core_areas as $w87_core_area => $w87_core_label ) : ?>
			<?php
			$w87_core_ps      = $w87_core['parts'][ $w87_core_area ];
			$w87_core_presets = Sections::presets( $w87_core['patterns'], $w87_core_area );
			$w87_core_now     = '' !== $w87_core_ps['preset'] && isset( $w87_core_presets[ $w87_core_ps['preset'] ] ) ? $w87_core_presets[ $w87_core_ps['preset'] ]['title'] : ( $w87_core_ps['custom'] ? __( 'Customised', 'w87-core' ) : __( 'Tema original', 'w87-core' ) );
			$w87_core_from    = 0 === strpos( $w87_core_ps['preset'], 'kit:' ) ? substr( $w87_core_ps['preset'], 4 ) : '';
			if ( '' !== $w87_core_from && isset( $w87_core['kits'][ $w87_core_from ] ) ) {
				/* translators: %s: kit name. */
				$w87_core_now = sprintf( __( 'From the %s kit', 'w87-core' ), $w87_core['kits'][ $w87_core_from ]['name'] );
			}
			?>
			<section class="w87-noto-card w87-tema-part" id="w87-tema-<?php echo esc_attr( $w87_core_area ); ?>">
				<header>
					<h2><?php echo $w87_core_icon( 'monitor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<?php
					/* translators: %s: Header or Footer. */
					echo esc_html( sprintf( __( 'Active %s', 'w87-core' ), $w87_core_label ) );
					?>
					<small>— <?php echo esc_html( $w87_core_now ); ?></small>
					<span class="w87-tema-pill <?php echo $w87_core_live ? 'is-good' : ''; ?>"><?php echo esc_html( $w87_core_live ? __( 'Live', 'w87-core' ) : __( 'Staged', 'w87-core' ) ); ?></span></h2>
					<?php if ( $w87_core_ps['modified'] ) : ?>
						<small>
						<?php
						/* translators: %s: time ago. */
						echo esc_html( sprintf( __( 'Updated %s ago', 'w87-core' ), human_time_diff( $w87_core_ps['modified'] ) ) );
						?>
						</small>
					<?php endif; ?>
				</header>
				<div class="w87-tema-pane is-part" data-tema-pane="
				<?php
				echo esc_attr(
					wp_json_encode(
						array(
							'type' => 'part',
							'id'   => $w87_core_area,
						)
					)
				);
				?>
																	" data-tema-device="desktop" data-tema-controls></div>
				<div class="w87-tema-actions is-row">
					<button type="button" class="w87-noto-btn"
					<?php
					$w87_core_pv(
						array(
							'type' => 'part',
							'id'   => $w87_core_area,
						),
						$w87_core_label
					);
					?>
																><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?></button>
					<?php if ( $w87_core_live ) : ?>
						<a class="w87-noto-btn is-primary" href="<?php echo esc_url( Sections::editor_url( 'wp_template_part', $w87_core_area ) ); ?>"><?php echo $w87_core_icon( 'pen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Edit in Site Editor', 'w87-core' ); ?></a>
					<?php endif; ?>
					<?php if ( $w87_core_ps['custom'] ) : ?>
						<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
							<?php $w87_core_form( 'reset_part', $w87_core_area, 'parts' ); ?>
							<button type="submit" class="w87-noto-btn"><?php echo $w87_core_icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Back to Tema original', 'w87-core' ); ?></button>
						</form>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>

	<aside class="w87-noto-card w87-tema-col is-side">
		<header><h2><?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Presets', 'w87-core' ); ?></h2></header>
		<?php foreach ( $w87_core_areas as $w87_core_area => $w87_core_label ) : ?>
			<h3><?php echo esc_html( 'header' === $w87_core_area ? __( 'Headers', 'w87-core' ) : __( 'Footers', 'w87-core' ) ); ?></h3>
			<ul class="w87-tema-presets">
				<?php foreach ( Sections::presets( $w87_core['patterns'], $w87_core_area ) as $w87_core_slug => $w87_core_p ) : ?>
					<li class="<?php echo $w87_core_slug === $w87_core['parts'][ $w87_core_area ]['preset'] ? 'is-selected' : ''; ?>">
						<span class="w87-tema-tile__thumb is-strip" data-tema-thumb="
						<?php
						echo esc_attr(
							wp_json_encode(
								array(
									'type' => 'pattern',
									'id'   => $w87_core_slug,
								)
							)
						);
						?>
						"></span>
						<b><?php echo esc_html( $w87_core_p['title'] ); ?></b>
						<small><?php echo esc_html( $w87_core_p['description'] ); ?></small>
						<div class="w87-tema-kit__acts">
							<button type="button" class="w87-noto-btn is-sm"
							<?php
							$w87_core_pv(
								array(
									'type' => 'pattern',
									'id'   => $w87_core_slug,
								),
								$w87_core_p['title']
							);
							?>
							><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Preview', 'w87-core' ); ?></button>
							<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>">
								<?php $w87_core_form( 'assign', $w87_core_slug, 'parts', array( 'area' => $w87_core_area ) ); ?>
								<button type="submit" class="w87-noto-btn is-sm is-cyan"><?php esc_html_e( 'Use this', 'w87-core' ); ?></button>
							</form>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
	</aside>
</div>

<section class="w87-tema-bar">
	<?php echo $w87_core_icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
	<p>
		<?php if ( $w87_core_live ) : ?>
			<b><?php esc_html_e( 'Live update', 'w87-core' ); ?></b><?php esc_html_e( 'W87 Tema is your active theme, so a new header or footer goes live right away. Each change is a restore point you can undo from Overview.', 'w87-core' ); ?>
		<?php else : ?>
			<b><?php esc_html_e( 'Staging', 'w87-core' ); ?></b><?php esc_html_e( 'W87 Tema is not active yet, so these changes are staged: visitors see nothing until you activate Tema in Theme Settings.', 'w87-core' ); ?>
		<?php endif; ?>
	</p>
</section>
