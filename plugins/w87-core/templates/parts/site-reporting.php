<?php
/**
 * One site card's reporting line and details (Site Reporting, hub side).
 *
 * @package W87Core
 *
 * @var array $w87_core_site Site row with 'reporting' from Hub::state().
 * @var array $w87_core      Screen data ('now').
 */

use W87\Core\Admin\WorkspaceScreens;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_rep = $w87_core_site['reporting'];
$w87_core_ago = static function ( $time ) use ( $w87_core ) {
	/* translators: %s: time span, e.g. 12 minutes. */
	return sprintf( __( '%s ago', 'w87-core' ), human_time_diff( (int) $time, (int) $w87_core['now'] ) );
};
?>
						<?php if ( 'off' === $w87_core_rep['state'] ) : ?>
							<p class="w87-ws-rep"><span class="w87-ws-dot2 is-off" aria-hidden="true"></span><?php esc_html_e( 'Not connected', 'w87-core' ); ?></p>
						<?php else : ?>
							<details class="w87-ws-repbox">
								<summary class="w87-ws-rep">
									<?php if ( 'waiting' === $w87_core_rep['state'] ) : ?>
										<span class="w87-ws-dot2 is-wait" aria-hidden="true"></span><b><?php esc_html_e( 'Waiting for the first report', 'w87-core' ); ?></b>
										<?php if ( $w87_core_rep['keyed'] ) : ?>
											<span>
												<?php
												/* translators: %s: e.g. "5 minutes ago". */
												echo esc_html( sprintf( __( 'key made %s', 'w87-core' ), $w87_core_ago( $w87_core_rep['keyed'] ) ) );
												?>
											</span>
										<?php endif; ?>
									<?php elseif ( 'stale' === $w87_core_rep['state'] ) : ?>
										<span class="w87-ws-dot2 is-late" aria-hidden="true"></span><b class="is-late">
											<?php
											/* translators: %s: e.g. "3 days ago". */
											echo esc_html( sprintf( __( 'Last report %s', 'w87-core' ), $w87_core_ago( $w87_core_rep['at'] ) ) );
											?>
										</b>
									<?php else : ?>
										<span class="w87-ws-dot2" aria-hidden="true"></span><b>
											<?php
											/* translators: %s: e.g. "12 minutes ago". */
											echo esc_html( sprintf( __( 'Reported %s', 'w87-core' ), $w87_core_ago( $w87_core_rep['at'] ) ) );
											?>
										</b>
									<?php endif; ?>
									<span class="w87-ws-rep__more"><?php esc_html_e( 'Details', 'w87-core' ); ?><?php echo UI::icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
								</summary>
								<?php $w87_core_r = $w87_core_rep['report']; ?>
								<?php if ( 'waiting' !== $w87_core_rep['state'] && is_array( $w87_core_r ) ) : ?>
									<dl class="w87-ws-repfacts">
										<dt><?php esc_html_e( 'WordPress', 'w87-core' ); ?></dt><dd><?php echo esc_html( isset( $w87_core_r['wp'] ) ? $w87_core_r['wp'] : '' ); ?></dd>
										<dt><?php esc_html_e( 'PHP', 'w87-core' ); ?></dt><dd><?php echo esc_html( isset( $w87_core_r['php'] ) ? $w87_core_r['php'] : '' ); ?></dd>
										<dt><?php esc_html_e( 'W87 Core', 'w87-core' ); ?></dt><dd><?php echo esc_html( isset( $w87_core_r['core'] ) ? $w87_core_r['core'] : '' ); ?></dd>
										<dt><?php esc_html_e( 'Plugin updates', 'w87-core' ); ?></dt>
										<dd>
											<?php if ( empty( $w87_core_r['plugins'] ) ) : ?>
												<?php esc_html_e( 'None waiting', 'w87-core' ); ?>
											<?php else : ?>
												<?php foreach ( $w87_core_r['plugins'] as $w87_core_p ) : ?>
													<span class="w87-ws-repplug"><?php echo esc_html( $w87_core_p['name'] . ( '' !== $w87_core_p['to'] ? ' ' . $w87_core_p['from'] . ' → ' . $w87_core_p['to'] : '' ) ); ?></span>
												<?php endforeach; ?>
											<?php endif; ?>
										</dd>
									</dl>
								<?php elseif ( 'waiting' === $w87_core_rep['state'] ) : ?>
									<p class="w87-ws-note">
										<?php
										/* translators: %s: site host name. */
										echo esc_html( sprintf( __( 'Paste the key on %s under W87 Core > Reporting. If the key is lost, make a new one.', 'w87-core' ), $w87_core_site['host'] ) );
										?>
									</p>
								<?php endif; ?>
								<?php if ( $w87_core_site['edit'] ) : ?>
									<form class="w87-ws-actions" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<?php wp_nonce_field( WorkspaceScreens::ACTION_SITE ); ?>
										<input type="hidden" name="action" value="<?php echo esc_attr( WorkspaceScreens::ACTION_SITE ); ?>">
										<input type="hidden" name="site" value="<?php echo esc_attr( (string) $w87_core_site['id'] ); ?>">
										<button type="submit" class="w87-ws-btn" name="do" value="connect"><?php echo UI::icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Make a new key', 'w87-core' ); ?></button>
										<button type="submit" class="w87-ws-btn w87-ws-btn--ghost" name="do" value="disconnect"><?php echo UI::icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Disconnect', 'w87-core' ); ?></button>
									</form>
								<?php endif; ?>
							</details>
						<?php endif; ?>
