<?php
/**
 * Admin screen building blocks of the W87 Admin Design System.
 *
 * Markup only; looks come from assets/kit-admin.css. Everything is scoped to
 * a wrapper with the class w87-kit, opened with screen_open().
 *
 * @package W87\Lumi\Kit
 */

namespace W87\Lumi\Kit\Admin;

use W87\Lumi\Kit\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings screen helpers bound to one settings store.
 */
final class Ui {

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Prefix for field ids, e.g. 'lumi-' gives id="lumi-zoom".
	 *
	 * @var string
	 */
	private $id_prefix;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings  Settings store.
	 * @param string   $id_prefix Field id prefix.
	 */
	public function __construct( Settings $settings, $id_prefix ) {
		$this->settings  = $settings;
		$this->id_prefix = (string) $id_prefix;
	}

	/**
	 * Form field name for a key.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public function name( $key ) {
		return $this->settings->option() . '[' . $key . ']';
	}

	/**
	 * Field id for a key.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public function id( $key ) {
		return $this->id_prefix . $key;
	}

	/**
	 * Default strings and endpoints for kit-admin.js, as a data attribute value.
	 *
	 * @param array $config Overrides: ajax, action, nonce, i18n.
	 * @return string JSON.
	 */
	public static function js_config( array $config = array() ) {
		$defaults = array(
			'ajax'   => admin_url( 'admin-ajax.php' ),
			'action' => '',
			'nonce'  => '',
			'i18n'   => array(
				'noResults' => __( 'No pages found.', 'w87-lumi' ),
				'remove'    => __( 'Remove', 'w87-lumi' ),
				'confirm'   => __( 'Reset every setting on this tab to its default?', 'w87-lumi' ),
			),
		);
		if ( isset( $config['i18n'] ) ) {
			$config['i18n'] = array_merge( $defaults['i18n'], (array) $config['i18n'] );
		}
		return (string) wp_json_encode( array_merge( $defaults, $config ) );
	}

	/**
	 * Open the screen wrapper.
	 *
	 * @param string $product_class Product class, e.g. 'w87-lumi-admin'.
	 * @param array  $config        Passed to js_config().
	 * @return void
	 */
	public static function screen_open( $product_class, array $config = array() ) {
		printf( '<div class="wrap w87-kit %1$s" data-w87-kit="%2$s">', esc_attr( $product_class ), esc_attr( self::js_config( $config ) ) );
	}

	/**
	 * Close the screen wrapper.
	 *
	 * @return void
	 */
	public static function screen_close() {
		echo '</div>';
	}

	/**
	 * Hero header.
	 *
	 * @param array $a logo (URL), title (HTML, escaped by the caller), text, version (label, e.g. v1.1.3).
	 * @return void
	 */
	public static function hero( array $a ) {
		?>
		<header class="w87-hero">
			<img class="w87-hero-logo" src="<?php echo esc_url( $a['logo'] ); ?>" width="180" height="63" alt="W87">
			<div class="w87-hero-text">
				<h1><?php echo $a['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller. ?></h1>
				<?php if ( ! empty( $a['text'] ) ) : ?>
					<p><?php echo esc_html( $a['text'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $a['version'] ) ) : ?>
				<span class="w87-version"><?php echo esc_html( $a['version'] ); ?></span>
			<?php endif; ?>
		</header>
		<?php
	}

	/**
	 * Tab navigation, followed by the marker WordPress places notices after.
	 *
	 * @param array    $tabs    key => label.
	 * @param string   $current Current tab.
	 * @param callable $url     Returns the URL of a tab: function( $key ).
	 * @param string   $label   Accessible name of the navigation.
	 * @return void
	 */
	public static function tabs( array $tabs, $current, $url, $label ) {
		?>
		<nav class="w87-tabs" aria-label="<?php echo esc_attr( $label ); ?>">
			<?php foreach ( $tabs as $key => $text ) : ?>
				<a href="<?php echo esc_url( call_user_func( $url, $key ) ); ?>" class="w87-tab<?php echo $key === $current ? ' is-active' : ''; ?>" <?php echo $key === $current ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $text ); ?></a>
			<?php endforeach; ?>
		</nav>

		<hr class="wp-header-end"><?php // WordPress moves admin notices below this marker instead of into the header. ?>
		<?php
	}

	/**
	 * Open the settings form for one tab.
	 *
	 * @param string $group Settings group passed to register_setting().
	 * @param string $tab   Tab key.
	 * @return void
	 */
	public function form_open( $group, $tab ) {
		?>
		<form method="post" action="options.php" class="w87-form">
			<?php settings_fields( $group ); ?>
			<input type="hidden" name="<?php echo esc_attr( $this->name( '_tab' ) ); ?>" value="<?php echo esc_attr( $tab ); ?>">
			<div class="w87-grid-admin">
		<?php
	}

	/**
	 * Close the settings form: Save, Reset this tab and a footer line.
	 *
	 * @param string $foot Footer text.
	 * @return void
	 */
	public function form_close( $foot ) {
		?>
			</div>
			<footer class="w87-actions">
				<button type="submit" class="button button-primary w87-save"><?php esc_html_e( 'Save Changes', 'w87-lumi' ); ?></button>
				<button type="submit" class="button w87-reset" name="<?php echo esc_attr( $this->name( '_reset' ) ); ?>" value="1"><?php esc_html_e( 'Reset this tab', 'w87-lumi' ); ?></button>
				<span class="w87-foot"><?php echo esc_html( $foot ); ?></span>
			</footer>
		</form>
		<?php
	}

	/**
	 * Card.
	 *
	 * @param string $title Title.
	 * @param string $desc  Description.
	 * @param string $icon  Dashicon name without the prefix.
	 * @return void
	 */
	public function card_open( $title, $desc = '', $icon = '' ) {
		echo '<section class="w87-card"><header class="w87-card-head">';
		if ( $icon ) {
			echo '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
		}
		echo '<div><h2>' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p>' . esc_html( $desc ) . '</p>';
		}
		echo '</div></header><div class="w87-card-body">';
	}

	/**
	 * Close a card.
	 *
	 * @return void
	 */
	public function card_close() {
		echo '</div></section>';
	}

	/**
	 * Switch row for a bool setting.
	 *
	 * @param string $key      Key.
	 * @param string $label    Label.
	 * @param string $desc     Description.
	 * @param bool   $disabled Disabled.
	 * @return void
	 */
	public function toggle( $key, $label, $desc = '', $disabled = false ) {
		$id = $this->id( $key );
		?>
		<div class="w87-row">
			<div class="w87-row-text">
				<label for="<?php echo esc_attr( $id ); ?>" class="w87-row-label"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?>
					<p class="w87-row-desc"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<span class="w87-switch">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $this->name( $key ) ); ?>" value="1" <?php checked( (bool) $this->settings->get( $key ) ); ?> <?php disabled( $disabled ); ?>>
				<span class="w87-switch-track" aria-hidden="true"></span>
			</span>
		</div>
		<?php
	}

	/**
	 * Page picker for an ids setting: chips plus a searchable combobox.
	 *
	 * @param string $key         Key.
	 * @param string $title_html  Title above the picker (HTML, escaped by the caller).
	 * @param string $search_label Accessible name of the search box.
	 * @param string $placeholder Search placeholder.
	 * @param string $group       Pickers with the same group share pages exclusively: adding a page to one removes it from the others.
	 * @return void
	 */
	public function page_picker( $key, $title_html, $search_label, $placeholder, $group = '' ) {
		$ids = (array) $this->settings->get( $key );
		?>
		<div class="w87-picker" data-key="<?php echo esc_attr( $key ); ?>" data-name="<?php echo esc_attr( $this->name( $key ) ); ?>[]"<?php echo '' !== $group ? ' data-exclusive="' . esc_attr( $group ) . '"' : ''; ?>>
			<p class="w87-picker-title"><?php echo $title_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller. ?></p>
			<input type="hidden" name="<?php echo esc_attr( $this->name( $key ) ); ?>" value="">
			<ul class="w87-chips" aria-live="polite">
				<?php
				foreach ( $ids as $id ) {
					$p = get_post( $id );
					if ( ! $p ) {
						continue;
					}
					$label = PageSearch::label( $p );
					?>
					<li class="w87-chip" data-id="<?php echo (int) $id; ?>">
						<span class="dashicons dashicons-media-default" aria-hidden="true"></span>
						<span class="w87-chip-label"><?php echo esc_html( $label ); ?></span>
						<input type="hidden" name="<?php echo esc_attr( $this->name( $key ) ); ?>[]" value="<?php echo (int) $id; ?>">
						<button type="button" class="w87-chip-remove" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'Remove %s', 'w87-lumi' ), $label ) ); ?>">&times;</button>
					</li>
					<?php
				}
				?>
			</ul>
			<div class="w87-search">
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<input type="search" class="w87-search-input" placeholder="<?php echo esc_attr( $placeholder ); ?>" aria-label="<?php echo esc_attr( $search_label ); ?>" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">
				<ul class="w87-results" role="listbox" hidden></ul>
			</div>
		</div>
		<?php
	}
}
