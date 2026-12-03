<?php
/**
 * W87 Core > Settings. Built to the settings mockups approved on 3 Dec 2026:
 * one hero, one tab bar, cards with switch rows, in the Noto/Tema design.
 *
 * @package W87Core
 *
 * @var array $w87_core Data from Admin\SettingsPage::render().
 */

use W87\Core\Admin\SettingsPage;
use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

$w87_core_icon = static function ( $name ) {
	return UI::icon( $name );
};
$w87_core_tab  = $w87_core['tab'];
$w87_core_post = admin_url( 'admin-post.php' );

// One switch row, shared by every tab. Help text is optional.
$w87_core_switch = static function ( $name, $title, $on, $help = '' ) {
	printf(
		'<label class="w87-tema-toggle w87-set-switch"><span><b>%1$s</b>%2$s</span><input type="checkbox" name="%3$s" value="1"%4$s><i aria-hidden="true"></i></label>',
		esc_html( $title ),
		'' !== $help ? '<small>' . esc_html( $help ) . '</small>' : '',
		esc_attr( $name ),
		$on ? ' checked' : ''
	);
};

// A cyan text link with the external-link mark.
$w87_core_link = static function ( $url, $label ) {
	printf(
		'<a class="w87-set-link" href="%1$s">%2$s%3$s</a>',
		esc_url( $url ),
		esc_html( $label ),
		UI::icon( 'external' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
	);
};

$w87_core_msgs = array(
	'saved'       => array( '', __( 'Settings saved.', 'w87-core' ) ),
	'appearance'  => array( '', __( 'Appearance saved.', 'w87-core' ) ),
	'product_on'  => array( '', __( 'Turned on.', 'w87-core' ) ),
	'product_off' => array( '', __( 'Turned off. Its settings and content are kept.', 'w87-core' ) ),
	'imported'    => array( '', __( 'The profile was imported. The previous one is kept, so you can restore it.', 'w87-core' ) ),
	'restored'    => array( '', __( 'The previous profile was restored.', 'w87-core' ) ),
	'cancelled'   => array( '', __( 'The import was cancelled. Nothing changed.', 'w87-core' ) ),
	'failed'      => array( 'is-bad', __( 'The import failed. Nothing changed.', 'w87-core' ) ),
	'nothing'     => array( 'is-bad', __( 'There was nothing to apply.', 'w87-core' ) ),
);
?>
<div class="w87-core-app w87-cc w87-ws w87-noto w87-tema w87-set" data-w87-core="<?php echo esc_attr( W87_CORE_VERSION ); ?>" data-w87-view="settings">
	<main class="w87-cc-main">
		<?php require __DIR__ . '/parts/studio-top.php'; ?>

		<header class="w87-set-hero">
			<h1><i aria-hidden="true"></i>W87 <span><?php esc_html_e( 'Settings', 'w87-core' ); ?></span></h1>
		</header>

		<nav class="w87-set-tabs" aria-label="<?php esc_attr_e( 'W87 Settings', 'w87-core' ); ?>">
			<?php foreach ( SettingsPage::tabs() as $w87_core_key => $w87_core_t ) : ?>
				<a class="w87-set-tab<?php echo $w87_core_key === $w87_core_tab ? ' is-current' : ''; ?>" href="<?php echo esc_url( SettingsPage::url( $w87_core_key ) ); ?>"<?php echo $w87_core_key === $w87_core_tab ? ' aria-current="page"' : ''; ?>>
					<?php echo $w87_core_icon( $w87_core_t[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<span><?php echo esc_html( $w87_core_t[1] ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>

		<?php if ( isset( $w87_core_msgs[ $w87_core['notice'] ] ) ) : ?>
			<p class="w87-ws-flash <?php echo esc_attr( $w87_core_msgs[ $w87_core['notice'] ][0] ); ?>" role="status"><?php echo esc_html( $w87_core_msgs[ $w87_core['notice'] ][1] ); ?></p>
		<?php endif; ?>

		<?php require __DIR__ . '/parts/settings-' . $w87_core_tab . '.php'; ?>
	</main>
</div>
