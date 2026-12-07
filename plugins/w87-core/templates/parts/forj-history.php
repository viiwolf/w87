<?php
/**
 * Forj > History: every deploy on this site, with Undo.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="w87-noto-card">
	<header><h2><?php echo $w87_core_icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Deploys on this site', 'w87-core' ); ?></h2><small class="w87-tema-note"><?php esc_html_e( 'The newest 20 are kept.', 'w87-core' ); ?></small></header>
	<?php if ( ! $w87_core['history'] ) : ?>
		<p class="w87-tema-note"><?php esc_html_e( 'No deploys yet.', 'w87-core' ); ?></p>
	<?php else : ?>
		<table class="w87-forj-table">
			<thead><tr><th><?php esc_html_e( 'Package', 'w87-core' ); ?></th><th><?php esc_html_e( 'From', 'w87-core' ); ?></th><th><?php esc_html_e( 'Added', 'w87-core' ); ?></th><th><?php esc_html_e( 'Deployed', 'w87-core' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $w87_core['history'] as $w87_core_h ) : ?>
				<tr>
					<td><b><?php echo esc_html( $w87_core_h['name'] ); ?></b>
						<?php if ( ! empty( $w87_core_h['skipped'] ) ) : ?>
							<details><summary><?php /* translators: %d: notes. */ echo esc_html( sprintf( _n( '%d note', '%d notes', count( $w87_core_h['skipped'] ), 'w87-core' ), count( $w87_core_h['skipped'] ) ) ); ?></summary><ul>
							<?php foreach ( (array) $w87_core_h['skipped'] as $w87_core_s ) : ?>
								<li><?php echo esc_html( $w87_core_s ); ?></li>
							<?php endforeach; ?>
							</ul></details>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( (string) wp_parse_url( $w87_core_h['source'], PHP_URL_HOST ) ); ?></td>
					<td>
						<?php
						/* translators: 1: pages, 2: images. */
						echo esc_html( sprintf( __( '%1$d draft pages, %2$d images', 'w87-core' ), count( (array) $w87_core_h['pages'] ), count( (array) $w87_core_h['media'] ) ) );
						?>
					</td>
					<td><?php echo esc_html( $w87_core_when( $w87_core_h['time'] ) ); ?></td>
					<td class="w87-forj-row-acts">
						<?php if ( ! empty( $w87_core_h['undone'] ) ) : ?>
							<span class="w87-tema-pill"><?php /* translators: %s: date. */ echo esc_html( sprintf( __( 'Undone %s', 'w87-core' ), $w87_core_when( $w87_core_h['undone'] ) ) ); ?></span>
						<?php else : ?>
							<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>"><?php $w87_core_form( 'undo', $w87_core_h['id'], 'history' ); ?><button class="w87-noto-btn is-sm" type="submit"><?php echo $w87_core_icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Undo deploy', 'w87-core' ); ?></button></form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="w87-tema-note"><?php esc_html_e( 'Undo moves the deploy\'s pages to the trash (30 days), and puts the site profile, Noto brands, Tema draft, header and footer back. Images stay in Media in case other pages use them.', 'w87-core' ); ?></p>
	<?php endif; ?>
</section>
