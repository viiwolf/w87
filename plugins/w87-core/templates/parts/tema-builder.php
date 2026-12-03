<?php
/**
 * W87 Tema > Builder. The screen belongs to W87 Viza: Core gives it a place
 * in Tema and Viza mounts its builder here (hook: w87_tema_builder).
 *
 * @package W87Core
 *
 * @var array $w87_core Screen data.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="w87-tema-builder" id="w87-viza-root" aria-label="<?php esc_attr_e( 'W87 Viza builder', 'w87-core' ); ?>">
	<?php
	/**
	 * W87 Viza renders its builder here.
	 */
	do_action( 'w87_tema_builder' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hook W87 Viza listens to.
	?>
</section>
