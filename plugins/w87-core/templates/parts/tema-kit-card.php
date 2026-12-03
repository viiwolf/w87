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
			<a class="w87-noto-btn is-sm is-primary" href="<?php echo esc_url( Tema::url( 'kits', array( 'kit' => $w87_core_kit['slug'] ) ) ); ?>"><?php echo esc_html( 'new' === $w87_core_state['state'] ? __( 'Use Kit', 'w87-core' ) : __( 'Manage', 'w87-core' ) ); ?></a>
		</div>
	</div>
</article>
