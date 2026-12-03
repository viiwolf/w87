<?php
/**
 * Connect dialog: shows a new key once (Site Reporting, hub side).
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data: 'new_key' {site, key, title, url}, 'hub'.
 */

use W87\Core\Reporting\Hub;
use W87\Core\UI;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

$w87_core_k    = $w87_core['new_key'];
$w87_core_host = Hub::host( $w87_core_k['url'] );
?>
			<div class="w87-ws-overlay" data-w87-connect="<?php echo esc_attr( (string) (int) $w87_core_k['site'] ); ?>" data-w87-status="<?php echo esc_attr( rest_url( 'w87/v1/sites/' . (int) $w87_core_k['site'] . '/report' ) ); ?>" data-w87-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
				<section class="w87-ws-modal" role="dialog" aria-modal="true" aria-labelledby="w87-ws-connect-title">
					<h2 id="w87-ws-connect-title">
						<?php echo UI::icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<?php
						/* translators: %s: site name. */
						echo esc_html( sprintf( __( 'Connect %s', 'w87-core' ), $w87_core_k['title'] ) );
						?>
					</h2>
					<p>
						<?php
						/* translators: %s: site name. */
						echo esc_html( sprintf( __( '%s will send core a short report twice a day: updates waiting, Site Health, and its WordPress, PHP and W87 Core versions. Nothing personal is sent.', 'w87-core' ), $w87_core_k['title'] ) );
						?>
					</p>
					<div class="w87-ws-step"><b>1</b>
						<div>
							<strong><?php esc_html_e( 'Copy this key', 'w87-core' ); ?></strong>
							<div class="w87-ws-key">
								<label class="screen-reader-text" for="w87-ws-key"><?php esc_html_e( 'Connection key', 'w87-core' ); ?></label>
								<input id="w87-ws-key" type="text" readonly value="<?php echo esc_attr( $w87_core_k['key'] ); ?>">
								<button type="button" class="w87-cc-btn" data-w87-copy="#w87-ws-key" data-w87-copied="<?php esc_attr_e( 'Copied', 'w87-core' ); ?>"><?php echo UI::icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Copy', 'w87-core' ); ?></span></button>
							</div>
							<p class="w87-ws-warn"><?php esc_html_e( 'This key is shown only now. Core keeps a scrambled copy it cannot read back. If you lose it, make a new one.', 'w87-core' ); ?></p>
						</div>
					</div>
					<div class="w87-ws-step"><b>2</b>
						<div>
							<strong>
								<?php
								/* translators: %s: site host name. */
								echo esc_html( sprintf( __( 'Paste it on %s', 'w87-core' ), $w87_core_host ) );
								?>
							</strong>
							<span class="w87-ws-muted"><?php esc_html_e( 'W87 Core > Reporting. Core\'s address:', 'w87-core' ); ?> <b><?php echo esc_html( untrailingslashit( $w87_core['hub'] ) ); ?></b></span>
						</div>
					</div>
					<p class="w87-ws-wait" data-w87-wait data-w87-done="<?php esc_attr_e( 'First report received.', 'w87-core' ); ?>"><span class="w87-ws-dot2 is-wait" aria-hidden="true"></span><?php esc_html_e( 'Waiting for the first report. This card updates by itself.', 'w87-core' ); ?></p>
					<div class="w87-ws-actions w87-ws-actions--end">
						<a class="w87-cc-btn" href="<?php echo esc_url( Workspace::list_url( Workspace::SITE ) ); ?>"><?php esc_html_e( 'Done', 'w87-core' ); ?></a>
					</div>
				</section>
			</div>
