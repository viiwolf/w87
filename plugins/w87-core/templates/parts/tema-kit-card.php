<?php
/**
 * One site kit card. Expects $w87_core_kit and $w87_core_state.
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

use W87\Core\Admin\Tema;
use W87\Core\Tema\Library;

defined( 'ABSPATH' ) || exit;

$w87_core_cover = '' !== $w87_core_kit['cover'] ? Library::url( 'kits/' . $w87_core_kit['slug'] . '/images/' . $w87_core_kit['cover'] ) : '';
$w87_core_tags  = array(
	'new'       => '',
	'draft'     => __( 'Applied as drafts', 'w87-core' ),
	'published' => __( 'Live on this site', 'w87-core' ),
);
$w87_core_sel   = isset( $w87_core_selected ) && $w87_core_selected === $w87_core_kit['slug'];
?>
<article class="w87-tema-kit<?php echo $w87_core_sel ? ' is-selected' : ''; ?>">
	<a class="w87-tema-kit__img" href="<?php echo esc_url( Tema::url( 'kits', array( 'kit' => $w87_core_kit['slug'] ) ) ); ?>">
		<?php if ( '' !== $w87_core_cover ) : ?>
			<img src="<?php echo esc_url( $w87_core_cover ); ?>" alt="" loading="lazy">
		<?php endif; ?>
		<span class="w87-tema-tag"><?php echo esc_html( $w87_core_kit['industry'] ); ?></span>
		<?php if ( '' !== $w87_core_tags[ $w87_core_state['state'] ] ) : ?>
			<span class="w87-tema-tag is-state"><?php echo esc_html( $w87_core_tags[ $w87_core_state['state'] ] ); ?></span>
		<?php endif; ?>
	</a>
	<div class="w87-tema-kit__body">
		<h3><?php echo esc_html( $w87_core_kit['name'] ); ?></h3>
		<p><?php echo esc_html( $w87_core_kit['tagline'] ); ?></p>
		<div class="w87-tema-kit__acts">
			<button type="button" class="w87-noto-btn is-sm"
			<?php
			$w87_core_pv(
				array(
					'type' => 'kit',
					'id'   => $w87_core_kit['slug'],
				),
				$w87_core_kit['name']
			);
			?>
			><?php echo $w87_core_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Live Preview', 'w87-core' ); ?></button>
			<?php if ( 'new' === $w87_core_state['state'] ) : ?>
				<?php
				/* translators: %s: kit name. */
				$w87_core_ask = sprintf( __( 'Use the %s kit? Its pages are added as drafts and its images go to Medi. Nothing becomes public until you publish, and you can undo it from Overview.', 'w87-core' ), $w87_core_kit['name'] );
				?>
				<form method="post" action="<?php echo esc_url( $w87_core_post ); ?>" class="w87-tema-kit__use" onsubmit="return window.confirm(this.dataset.ask);" data-ask="<?php echo esc_attr( $w87_core_ask ); ?>">
					<?php $w87_core_form( 'kit_apply', $w87_core_kit['slug'], 'kits' ); ?>
					<button type="submit" class="w87-noto-btn is-sm is-primary"><?php esc_html_e( 'Use Kit', 'w87-core' ); ?></button>
				</form>
			<?php elseif ( 'draft' === $w87_core_state['state'] ) : ?>
				<a class="w87-noto-btn is-sm is-primary" href="<?php echo esc_url( Tema::url( 'kits', array( 'kit' => $w87_core_kit['slug'] ) ) . '#w87-tema-publish' ); ?>"><?php esc_html_e( 'Publish', 'w87-core' ); ?></a>
			<?php else : ?>
				<a class="w87-noto-btn is-sm is-primary" href="<?php echo esc_url( Tema::url( 'kits', array( 'kit' => $w87_core_kit['slug'] ) ) ); ?>"><?php esc_html_e( 'Manage', 'w87-core' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</article>
