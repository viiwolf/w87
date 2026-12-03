<?php
/**
 * Admin: menu, tabbed settings screen, playlist manager, live preview.
 * Follows the W87 Admin Design System, with Lumi 1.0.1 as the reference.
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Admin {

	const SLUG = 'w87-sona';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 12 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_w87_sona_pages', array( __CLASS__, 'ajax_pages' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( W87_SONA_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ), 10, 2 );
		add_filter( 'admin_title', array( __CLASS__, 'admin_title' ), 10, 2 );
	}

	public static function tabs() {
		return array(
			'player'     => __( 'Playlist', 'w87-sona' ),
			'appearance' => __( 'Appearance', 'w87-sona' ),
			'navigation' => __( 'Navigation', 'w87-sona' ),
			'converter'  => __( 'Converter', 'w87-sona' ),
			'notes'      => __( 'Experiment notes', 'w87-sona' ),
		);
	}

	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'player'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'player';
	}

	private static function is_screen() {
		return isset( $_GET['page'] ) && self::SLUG === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/* ------------------------------------------------------------------
	 * Registration
	 * ---------------------------------------------------------------- */

	public static function register() {
		register_setting(
			'w87_sona',
			W87_Sona_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'W87_Sona_Settings', 'sanitize' ),
				'default'           => W87_Sona_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * When W87 Core 0.7+ is active its W87 Medi menu holds Lumi and Sona, so
	 * this plugin's settings sit there instead of in a second top-level menu.
	 * Without Core the plugin keeps its own menu. Filter to opt out.
	 */
	public static function in_medi() {
		return class_exists( 'W87\\Core\\Admin\\MediaGallery' ) && (bool) apply_filters( 'w87_sona_in_medi', true );
	}

	public static function menu() {
		if ( self::in_medi() ) {
			add_submenu_page( 'w87-core-medi', __( 'W87 Sona Settings', 'w87-sona' ), __( 'Sona Settings', 'w87-sona' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
			return;
		}
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M2 9h1.6v2H2zm3-3h1.6v8H5zm3-3h1.6v14H8zm3 4h1.6v6H11zm3-2h1.6v10H14zm3 4h1.6v2H17z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		add_menu_page( __( 'W87 Sona', 'w87-sona' ), __( 'W87 Sona', 'w87-sona' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ), $icon, 82 );
		foreach ( self::tabs() as $tab => $label ) {
			add_submenu_page(
				self::SLUG,
				$label,
				$label,
				self::CAP,
				'player' === $tab ? self::SLUG : self::SLUG . '&tab=' . $tab,
				'player' === $tab ? array( __CLASS__, 'render' ) : '__return_null'
			);
		}
	}

	public static function submenu_file( $submenu_file, $parent_file ) {
		if ( self::SLUG === $parent_file && self::is_screen() ) {
			$tab = self::current_tab();
			return 'player' === $tab ? self::SLUG : self::SLUG . '&tab=' . $tab;
		}
		return $submenu_file;
	}

	public static function admin_title( $admin_title, $title ) {
		if ( self::is_screen() ) {
			$tabs = self::tabs();
			return str_replace( $title, 'W87 Sona › ' . $tabs[ self::current_tab() ], $admin_title );
		}
		return $admin_title;
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'w87-sona' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( ! self::is_screen() ) {
			return;
		}
		$min = W87_Sona::asset_suffix();
		$tab = self::current_tab();

		wp_enqueue_style( 'w87-sona-admin', W87_SONA_URL . 'assets/admin/admin' . $min . '.css', array(), W87_SONA_VERSION );

		$deps = array();
		if ( 'player' === $tab || 'appearance' === $tab ) {
			wp_enqueue_media();
			$deps[] = 'jquery';
			$deps[] = 'jquery-ui-sortable';
		}
		if ( 'appearance' === $tab ) {
			W87_Sona_Frontend::enqueue_assets();
			$s    = W87_Sona_Settings::all();
			$conf = W87_Sona_Frontend::config();
			$conf = array(
				'preview'    => true,
				'tracks'     => $conf['tracks'] ? $conf['tracks'] : array( self::demo_track() ),
				'appearance' => $conf['appearance'],
				'player'     => $conf['player'],
				'logo'       => $conf['logo'],
				'i18n'       => $conf['i18n'],
			);
			wp_add_inline_script( 'w87-sona', 'window.W87SonaConfig=' . wp_json_encode( $conf ) . ';', 'before' );
			$deps[] = 'w87-sona';
		}

		wp_enqueue_script( 'w87-sona-admin', W87_SONA_URL . 'assets/admin/admin' . $min . '.js', $deps, W87_SONA_VERSION, true );
		wp_localize_script(
			'w87-sona-admin',
			'w87SonaAdmin',
			array(
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( 'w87_sona_pages' ),
				'option' => W87_Sona_Settings::OPTION,
				'i18n'   => array(
					'addTracks'  => __( 'Add tracks to the playlist', 'w87-sona' ),
					'addButton'  => __( 'Add to playlist', 'w87-sona' ),
					'pickLogo'   => __( 'Choose a logo', 'w87-sona' ),
					'useLogo'    => __( 'Use this logo', 'w87-sona' ),
					'remove'     => __( 'Remove', 'w87-sona' ),
					'edit'       => __( 'Edit details', 'w87-sona' ),
					'noResults'  => __( 'No pages found.', 'w87-sona' ),
					'confirm'    => __( 'Reset this tab to its defaults?', 'w87-sona' ),
					'untitled'   => __( 'Untitled track', 'w87-sona' ),
					'unsaved'    => __( 'Preview shows unsaved changes. Save to publish them.', 'w87-sona' ),
				),
			)
		);
	}

	/**
	 * A silent placeholder so the preview works before any track is added.
	 */
	private static function demo_track() {
		return array(
			'id'       => 1,
			'src'      => 'data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEAQB8AAIA+AAACABAAZGF0YQAAAAA=',
			'title'    => __( 'Add tracks on the Playlist tab', 'w87-sona' ),
			'artist'   => 'W87 Sona',
			'album'    => '',
			'duration' => 207,
			'art'      => '',
			'thumb'    => '',
		);
	}

	/* ------------------------------------------------------------------
	 * AJAX page search (visibility rules)
	 * ---------------------------------------------------------------- */

	public static function ajax_pages() {
		check_ajax_referer( 'w87_sona_pages', 'nonce' );
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$q    = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$args = array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => array( 'publish', 'private', 'draft', 'future', 'pending' ),
			'posts_per_page' => 20,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);
		if ( '' !== $q ) {
			if ( ctype_digit( $q ) ) {
				$args['post__in'] = array( (int) $q );
			} else {
				$args['s'] = $q;
			}
		} else {
			$args['post_type'] = 'page';
		}
		$out = array();
		foreach ( get_posts( $args ) as $p ) {
			$out[] = array(
				'id'    => $p->ID,
				'title' => self::page_label( $p ),
			);
		}
		wp_send_json_success( $out );
	}

	private static function page_label( $p ) {
		$title = get_the_title( $p );
		$title = '' === $title ? sprintf( '#%d', $p->ID ) : $title;
		if ( $p->post_parent ) {
			$parent = get_the_title( $p->post_parent );
			$title  = $parent ? $parent . ' › ' . $title : $title;
		}
		if ( 'post' === $p->post_type ) {
			$title .= ' (' . __( 'post', 'w87-sona' ) . ')';
		}
		if ( 'publish' !== $p->post_status ) {
			$title .= ' (' . $p->post_status . ')';
		}
		return wp_strip_all_tags( $title );
	}

	/* ------------------------------------------------------------------
	 * Rendering helpers
	 * ---------------------------------------------------------------- */

	private static function name( $key ) {
		return W87_Sona_Settings::OPTION . '[' . $key . ']';
	}

	private static function toggle( $key, $label, $desc = '' ) {
		$id = 'w87-' . $key;
		?>
		<div class="w87-row">
			<div class="w87-row-text">
				<label for="<?php echo esc_attr( $id ); ?>" class="w87-row-label"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?>
					<p class="w87-row-desc"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<span class="w87-switch">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="1" data-key="<?php echo esc_attr( $key ); ?>" <?php checked( (bool) W87_Sona_Settings::get( $key ) ); ?>>
				<span class="w87-switch-track" aria-hidden="true"></span>
			</span>
		</div>
		<?php
	}

	private static function range( $key, $label, $min, $max, $unit, $desc = '' ) {
		$id = 'w87-' . $key;
		$v  = (int) W87_Sona_Settings::get( $key );
		?>
		<div class="w87-row">
			<div class="w87-row-text">
				<label for="<?php echo esc_attr( $id ); ?>" class="w87-row-label"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?>
					<p class="w87-row-desc"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<span class="w87-range" data-unit="<?php echo esc_attr( $unit ); ?>">
				<input type="range" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" value="<?php echo (int) $v; ?>" data-key="<?php echo esc_attr( $key ); ?>">
				<output for="<?php echo esc_attr( $id ); ?>"><?php echo (int) $v . esc_html( $unit ); ?></output>
			</span>
		</div>
		<?php
	}

	/**
	 * @param string $key     Setting.
	 * @param array  $options value => label.
	 * @param string $label   Accessible group label.
	 */
	private static function segmented( $key, $options, $label ) {
		$current = (string) W87_Sona_Settings::get( $key );
		echo '<div class="w87-seg" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $value => $text ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s" data-key="%3$s" %4$s><span>%5$s</span></label>',
				esc_attr( self::name( $key ) ),
				esc_attr( $value ),
				esc_attr( $key ),
				checked( $current, (string) $value, false ),
				esc_html( $text )
			);
		}
		echo '</div>';
	}

	private static function seg_row( $key, $options, $label, $desc = '' ) {
		?>
		<div class="w87-row">
			<div class="w87-row-text">
				<span class="w87-row-label"><?php echo esc_html( $label ); ?></span>
				<?php if ( $desc ) : ?>
					<p class="w87-row-desc"><?php echo esc_html( $desc ); ?></p>
				<?php endif; ?>
			</div>
			<?php self::segmented( $key, $options, $label ); ?>
		</div>
		<?php
	}

	private static function card_open( $title, $desc = '', $icon = '' ) {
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

	private static function card_close() {
		echo '</div></section>';
	}

	/* ------------------------------------------------------------------
	 * Screen
	 * ---------------------------------------------------------------- */

	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tab  = self::current_tab();
		$form = in_array( $tab, array( 'player', 'appearance', 'navigation' ), true );
		?>
		<div class="wrap w87-sona-admin">
			<header class="w87-hero">
				<img class="w87-hero-logo" src="<?php echo esc_url( W87_Sona::logo_url( 480 ) ); ?>" width="180" height="63" alt="W87">
				<div class="w87-hero-text">
					<h1>SONA <small><?php esc_html_e( 'AUDIO PLAYER & MEDIA CONVERTER', 'w87-sona' ); ?></small></h1>
					<p><?php esc_html_e( 'A seamless audio player that keeps playing while visitors move between pages.', 'w87-sona' ); ?></p>
				</div>
				<span class="w87-version is-lab"><?php echo esc_html( W87_SONA_VERSION ); ?> · <?php esc_html_e( 'Experimental', 'w87-sona' ); ?></span>
			</header>
			<nav class="w87-tabs" aria-label="<?php esc_attr_e( 'W87 Sona settings sections', 'w87-sona' ); ?>">
				<?php foreach ( self::tabs() as $key => $label ) : ?>
					<a class="w87-tab<?php echo $key === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . ( 'player' === $key ? '' : '&tab=' . $key ) ) ); ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<hr class="wp-header-end"><?php // WordPress places admin notices after this marker. ?>

			<?php if ( $form ) : ?>
				<form method="post" action="options.php" class="w87-form" data-tab="<?php echo esc_attr( $tab ); ?>">
					<?php settings_fields( 'w87_sona' ); ?>
					<input type="hidden" name="<?php echo esc_attr( self::name( '_tab' ) ); ?>" value="<?php echo esc_attr( $tab ); ?>">
					<?php call_user_func( array( __CLASS__, 'tab_' . $tab ) ); ?>
					<footer class="w87-actions">
						<button type="submit" class="button button-primary w87-save"><?php esc_html_e( 'Save Changes', 'w87-sona' ); ?></button>
						<button type="submit" class="button w87-reset" name="<?php echo esc_attr( self::name( '_action' ) ); ?>" value="reset"><?php esc_html_e( 'Reset this tab', 'w87-sona' ); ?></button>
						<span class="w87-foot"><?php esc_html_e( 'W87 Sona · Wolf 1987', 'w87-sona' ); ?></span>
					</footer>
				</form>
			<?php else : ?>
				<?php call_user_func( array( __CLASS__, 'tab_' . $tab ) ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- Playlist ---------- */

	private static function track_row( $t ) {
		?>
		<li class="w87-track" data-id="<?php echo (int) $t['id']; ?>">
			<span class="w87-handle dashicons dashicons-menu" aria-hidden="true"></span>
			<span class="w87-track-art" aria-hidden="true">
				<?php if ( $t['thumb'] ) : ?>
					<img src="<?php echo esc_url( $t['thumb'] ); ?>" alt="">
				<?php else : ?>
					<span class="dashicons dashicons-format-audio"></span>
				<?php endif; ?>
			</span>
			<span class="w87-track-text">
				<strong><?php echo esc_html( $t['title'] ); ?></strong>
				<span><?php echo esc_html( trim( $t['artist'] . ( $t['album'] ? ' · ' . $t['album'] : '' ) ) ); ?></span>
			</span>
			<span class="w87-track-dur"><?php echo $t['duration'] ? esc_html( W87_Sona_Tracks::fmt( $t['duration'] ) ) : ''; ?></span>
			<span class="w87-track-actions">
				<a class="w87-icon-btn" href="<?php echo esc_url( get_edit_post_link( $t['id'] ) ); ?>" title="<?php esc_attr_e( 'Edit details', 'w87-sona' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: track title */ __( 'Edit details of %s', 'w87-sona' ), $t['title'] ) ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span></a>
				<button type="button" class="w87-icon-btn w87-track-remove" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: track title */ __( 'Remove %s', 'w87-sona' ), $t['title'] ) ); ?>" title="<?php esc_attr_e( 'Remove', 'w87-sona' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			</span>
			<input type="hidden" name="<?php echo esc_attr( self::name( 'playlist' ) ); ?>[]" value="<?php echo (int) $t['id']; ?>">
		</li>
		<?php
	}

	private static function tab_player() {
		$tracks = W87_Sona_Tracks::get( W87_Sona_Settings::get( 'playlist' ) );
		$medi   = W87_Sona_Tracks::site_source();
		?>
		<?php if ( $medi ) : ?>
			<div class="notice notice-info inline"><p>
				<?php
				printf(
					/* translators: %s: playlist name */
					esc_html__( 'The player plays the W87 Medi playlist "%s". Change it in W87 Medi > Sona > Playlists. The list below is used again if that playlist is switched off.', 'w87-sona' ),
					esc_html( isset( $medi['name'] ) ? $medi['name'] : '' )
				);
				?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=w87-core-sona&tab=playlists' ) ); ?>"><?php esc_html_e( 'Open Playlists', 'w87-sona' ); ?></a>
			</p></div>
		<?php endif; ?>
		<div class="w87-grid-admin">
			<?php self::card_open( __( 'Default playlist', 'w87-sona' ), __( 'What the docked player plays. Drag to reorder. Title, artist, album and cover art come from each audio file.', 'w87-sona' ), 'playlist-audio' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::name( 'playlist' ) ); ?>" value="">
				<ul class="w87-tracks" id="w87-tracks"><?php
				foreach ( $tracks as $t ) {
					self::track_row( $t );
				}
				?></ul>
				<p class="w87-empty"><?php esc_html_e( 'No tracks yet. Add MP3, M4A, OGG or WAV files from the Media Library.', 'w87-sona' ); ?></p>
				<button type="button" class="w87-btn-grad" id="w87-add-tracks"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Add tracks', 'w87-sona' ); ?></button>
				<template id="w87-track-tpl">
					<li class="w87-track" data-id="">
						<span class="w87-handle dashicons dashicons-menu" aria-hidden="true"></span>
						<span class="w87-track-art" aria-hidden="true"><span class="dashicons dashicons-format-audio"></span></span>
						<span class="w87-track-text"><strong></strong><span></span></span>
						<span class="w87-track-dur"></span>
						<span class="w87-track-actions">
							<a class="w87-icon-btn w87-track-edit" href="#"><span class="dashicons dashicons-edit" aria-hidden="true"></span></a>
							<button type="button" class="w87-icon-btn w87-track-remove"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
						</span>
						<input type="hidden" name="<?php echo esc_attr( self::name( 'playlist' ) ); ?>[]" value="">
					</li>
				</template>
			<?php self::card_close(); ?>

			<div class="w87-stack">
				<?php
				self::card_open( __( 'Playback', 'w87-sona' ), __( 'How the player behaves for each visitor.', 'w87-sona' ), 'controls-play' );
				self::toggle( 'enabled', __( 'Show the player on the site', 'w87-sona' ), __( 'Turn off to remove Sona from the front end without losing settings.', 'w87-sona' ) );
				self::toggle( 'autoplay_next', __( 'Play the next track automatically', 'w87-sona' ) );
				self::toggle( 'remember', __( 'Remember the track and position', 'w87-sona' ), __( 'Within a browser tab, the player picks up where the visitor left off after a full page load.', 'w87-sona' ) );
				self::toggle( 'resume', __( 'Try to keep playing after a full page load', 'w87-sona' ), __( 'Browsers may block this; the player then asks the visitor to press play.', 'w87-sona' ) );
				self::toggle( 'start_collapsed', __( 'Start minimised', 'w87-sona' ), __( 'First-time visitors see a small play button instead of the full bar.', 'w87-sona' ) );
				self::card_close();

				self::card_open( __( 'Play from pages', 'w87-sona' ), __( 'Any page can send tracks to the docked player.', 'w87-sona' ), 'shortcode' );
				?>
				<div class="w87-docs">
					<h3><?php esc_html_e( 'Track list (grid or list)', 'w87-sona' ); ?></h3>
					<pre>[w87_sona]
[w87_sona ids="12,15,18" layout="list" title="Latest releases"]</pre>
					<h3><?php esc_html_e( 'Button', 'w87-sona' ); ?></h3>
					<pre>[w87_sona_button ids="12" label="Listen now"]</pre>
					<h3><?php esc_html_e( 'Links, e.g. an Avada button', 'w87-sona' ); ?></h3>
					<pre>#sona-play        play / pause
#sona-play-12     play attachment 12
#sona-next  #sona-prev  #sona-playlist</pre>
				</div>
				<?php self::card_close(); ?>
			</div>
		</div>
		<?php
	}

	/* ---------- Appearance ---------- */

	private static function tab_appearance() {
		$s = W87_Sona_Settings::all();
		?>
		<div class="w87-two">
			<div class="w87-stack">
				<?php self::card_open( __( 'Theme', 'w87-sona' ), __( 'A starting point for colours and effects.', 'w87-sona' ), 'art' ); ?>
					<div class="w87-choices" role="radiogroup" aria-label="<?php esc_attr_e( 'Theme', 'w87-sona' ); ?>">
						<?php
						$themes = array(
							'signature' => array( __( 'W87 Signature', 'w87-sona' ), __( 'Neon gradient, glass, glow.', 'w87-sona' ) ),
							'dark'      => array( __( 'Dark', 'w87-sona' ), __( 'Quiet, solid, one accent.', 'w87-sona' ) ),
							'light'     => array( __( 'Light', 'w87-sona' ), __( 'Clean white for bright sites.', 'w87-sona' ) ),
							'minimal'   => array( __( 'Minimal', 'w87-sona' ), __( 'Monochrome, no effects.', 'w87-sona' ) ),
						);
						foreach ( $themes as $key => $t ) :
							?>
							<label class="w87-choice">
								<input type="radio" name="<?php echo esc_attr( self::name( 'theme' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" data-key="theme" <?php checked( $s['theme'], $key ); ?>>
								<span class="w87-choice-card"><span class="w87-swatch w87-swatch-<?php echo esc_attr( $key ); ?>"></span><strong><?php echo esc_html( $t[0] ); ?></strong><em><?php echo esc_html( $t[1] ); ?></em></span>
							</label>
						<?php endforeach; ?>
					</div>
					<?php
					self::seg_row( 'layout', array( 'floating' => __( 'Floating', 'w87-sona' ), 'docked' => __( 'Docked', 'w87-sona' ) ), __( 'Layout', 'w87-sona' ), __( 'Floating sits inset with rounded corners; docked spans the full width.', 'w87-sona' ) );
					?>
				<?php self::card_close(); ?>

				<?php self::card_open( __( 'Colours and background', 'w87-sona' ), '', 'admin-appearance' ); ?>
					<?php self::toggle( 'custom_colors', __( 'Use custom colours', 'w87-sona' ), __( 'Override the theme palette.', 'w87-sona' ) ); ?>
					<div class="w87-colors<?php echo $s['custom_colors'] ? '' : ' is-off'; ?>" id="w87-colors">
						<?php
						$colors = array(
							'accent'  => __( 'Accent', 'w87-sona' ),
							'accent2' => __( 'Second accent', 'w87-sona' ),
							'bg'      => __( 'Background', 'w87-sona' ),
							'fg'      => __( 'Text', 'w87-sona' ),
						);
						foreach ( $colors as $key => $label ) :
							?>
							<label class="w87-color"><input type="color" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>" data-key="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</div>
					<?php
					self::toggle( 'gradient', __( 'Gradient accents', 'w87-sona' ), __( 'Blend the two accents on the play button, progress and borders.', 'w87-sona' ) );
					self::seg_row( 'background', array( 'glass' => __( 'Glass', 'w87-sona' ), 'gradient' => __( 'Gradient', 'w87-sona' ), 'solid' => __( 'Solid', 'w87-sona' ) ), __( 'Background', 'w87-sona' ) );
					?>
				<?php self::card_close(); ?>

				<?php self::card_open( __( 'Type, size and effects', 'w87-sona' ), '', 'editor-textcolor' ); ?>
					<?php
					self::seg_row( 'font', array( 'jost' => 'Jost', 'theme' => __( 'Site font', 'w87-sona' ), 'system' => __( 'System', 'w87-sona' ) ), __( 'Typeface', 'w87-sona' ), __( 'Jost is bundled with the plugin; no font service is contacted.', 'w87-sona' ) );
					self::range( 'height', __( 'Height', 'w87-sona' ), 56, 120, 'px' );
					self::range( 'opacity', __( 'Background opacity', 'w87-sona' ), 50, 100, '%' );
					self::range( 'radius', __( 'Corner radius', 'w87-sona' ), 0, 32, 'px' );
					self::range( 'glow', __( 'Glow intensity', 'w87-sona' ), 0, 100, '%' );
					self::seg_row( 'seekbar', array( 'wave' => __( 'Wave', 'w87-sona' ), 'line' => __( 'Line', 'w87-sona' ) ), __( 'Seek bar', 'w87-sona' ), __( 'The wave is decorative: its shape is drawn per track, not measured from the audio.', 'w87-sona' ) );
					?>
				<?php self::card_close(); ?>

				<?php self::card_open( __( 'Controls', 'w87-sona' ), __( 'Play, pause, previous, next and the seek bar are always shown.', 'w87-sona' ), 'admin-settings' ); ?>
					<?php
					self::toggle( 'show_artwork', __( 'Album artwork', 'w87-sona' ) );
					self::toggle( 'show_shuffle', __( 'Shuffle', 'w87-sona' ) );
					self::toggle( 'show_repeat', __( 'Repeat', 'w87-sona' ) );
					self::toggle( 'show_time', __( 'Elapsed and total time', 'w87-sona' ) );
					self::toggle( 'show_volume', __( 'Volume', 'w87-sona' ), __( 'Hidden automatically on iPhone and iPad, where the hardware buttons set volume.', 'w87-sona' ) );
					self::toggle( 'show_playlist', __( 'Playlist button', 'w87-sona' ) );
					self::toggle( 'show_collapse', __( 'Minimise button', 'w87-sona' ) );
					?>
				<?php self::card_close(); ?>

				<?php self::card_open( __( 'Branding', 'w87-sona' ), __( 'Shown at the left of the player on wide screens.', 'w87-sona' ), 'format-image' ); ?>
					<?php self::seg_row( 'branding', array( 'w87' => __( 'W87 Sona', 'w87-sona' ), 'custom' => __( 'Client brand', 'w87-sona' ), 'none' => __( 'None', 'w87-sona' ) ), __( 'Brand mark', 'w87-sona' ) ); ?>
					<div class="w87-brand-custom" id="w87-brand-custom"<?php echo 'custom' === $s['branding'] ? '' : ' hidden'; ?>>
						<div class="w87-brand-pick">
							<span class="w87-brand-thumb" id="w87-brand-thumb">
								<?php if ( $s['brand_logo'] ) : ?>
									<img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $s['brand_logo'], 'medium' ) ); ?>" alt="">
								<?php endif; ?>
							</span>
							<input type="hidden" name="<?php echo esc_attr( self::name( 'brand_logo' ) ); ?>" id="w87-brand-logo" value="<?php echo (int) $s['brand_logo']; ?>" data-key="brand_logo">
							<button type="button" class="button" id="w87-brand-choose"><?php esc_html_e( 'Choose logo', 'w87-sona' ); ?></button>
							<button type="button" class="button-link" id="w87-brand-clear"<?php echo $s['brand_logo'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'w87-sona' ); ?></button>
						</div>
						<div class="w87-field">
							<label for="w87-brand-text"><?php esc_html_e( 'Brand name (used as alt text, or shown when there is no logo)', 'w87-sona' ); ?></label>
							<input type="text" id="w87-brand-text" name="<?php echo esc_attr( self::name( 'brand_text' ) ); ?>" value="<?php echo esc_attr( $s['brand_text'] ); ?>" maxlength="40" data-key="brand_text">
						</div>
					</div>
				<?php self::card_close(); ?>
			</div>

			<div class="w87-sticky">
				<?php self::card_open( __( 'Live preview', 'w87-sona' ), __( 'A working player with your playlist. Changes show here before you save.', 'w87-sona' ), 'visibility' ); ?>
					<div class="w87-preview-tools">
						<div class="w87-seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Preview size', 'w87-sona' ); ?>">
							<label><input type="radio" name="w87_preview_size" value="desktop" checked><span><?php esc_html_e( 'Desktop', 'w87-sona' ); ?></span></label>
							<label><input type="radio" name="w87_preview_size" value="phone"><span><?php esc_html_e( 'Phone', 'w87-sona' ); ?></span></label>
						</div>
						<div class="w87-seg" role="radiogroup" aria-label="<?php esc_attr_e( 'Preview site background', 'w87-sona' ); ?>">
							<label><input type="radio" name="w87_preview_site" value="dark" checked><span><?php esc_html_e( 'Dark site', 'w87-sona' ); ?></span></label>
							<label><input type="radio" name="w87_preview_site" value="light"><span><?php esc_html_e( 'Light site', 'w87-sona' ); ?></span></label>
						</div>
					</div>
					<div class="w87-stage-wrap">
						<div class="w87-stage" id="w87-stage">
							<div class="w87-stage-page" aria-hidden="true"><i class="h"></i><i class="s"></i><i></i><i class="s"></i><i class="b"></i></div>
						</div>
					</div>
					<p class="w87-hint" id="w87-preview-note"><?php esc_html_e( 'The preview plays the first track of your playlist.', 'w87-sona' ); ?></p>
				<?php self::card_close(); ?>
			</div>
		</div>
		<?php
	}

	/* ---------- Navigation ---------- */

	private static function tab_navigation() {
		$s         = W87_Sona_Settings::all();
		$sensitive = W87_Sona_Frontend::sensitive_pages();
		?>
		<div class="w87-grid-admin">
			<div class="w87-stack">
				<?php self::card_open( __( 'Seamless playback', 'w87-sona' ), __( 'Keep the music playing while visitors move between pages.', 'w87-sona' ), 'controls-repeat' ); ?>
					<?php self::toggle( 'seamless', __( 'Keep playing across pages', 'w87-sona' ), __( 'Once a visitor presses play, pages on this site open inside the player\'s window, so the audio never stops. The address bar, page title and back and forward buttons keep working.', 'w87-sona' ) ); ?>
					<?php self::seg_row( 'external', array( 'same' => __( 'Same tab', 'w87-sona' ), 'new' => __( 'New tab', 'w87-sona' ) ), __( 'Links to other websites while listening', 'w87-sona' ), __( 'Same tab stops the music, as on any website. New tab keeps it playing.', 'w87-sona' ) ); ?>
				<?php self::card_close(); ?>

				<?php self::card_open( __( 'Always load normally', 'w87-sona' ), __( 'These pages open with a full page load, so the music stops. The player never resumes on them.', 'w87-sona' ), 'lock' ); ?>
					<?php self::toggle( 'exclude_woo', __( 'Checkout and account pages', 'w87-sona' ), __( 'WooCommerce and Easy Digital Downloads checkout and account pages, when installed.', 'w87-sona' ) ); ?>
					<?php if ( $sensitive ) : ?>
						<p class="w87-row-desc">
							<?php esc_html_e( 'Detected:', 'w87-sona' ); ?>
							<?php
							foreach ( $sensitive as $url ) {
								echo ' <code class="w87-code">' . esc_html( (string) wp_parse_url( $url, PHP_URL_PATH ) ) . '</code>';
							}
							?>
						</p>
					<?php endif; ?>
					<div class="w87-field">
						<label for="w87-exclude-paths"><?php esc_html_e( 'More paths, one per line', 'w87-sona' ); ?></label>
						<textarea id="w87-exclude-paths" name="<?php echo esc_attr( self::name( 'exclude_paths' ) ); ?>" rows="4" placeholder="/members&#10;/donate*&#10;?add-to-cart"><?php echo esc_textarea( $s['exclude_paths'] ); ?></textarea>
						<p class="w87-row-desc"><?php esc_html_e( 'A path matches itself and everything below it. End with * to match any path that starts with it. Start with ? to match a URL parameter. The admin area, login and REST API are always excluded.', 'w87-sona' ); ?></p>
					</div>
				<?php self::card_close(); ?>
			</div>

			<?php self::card_open( __( 'Where the player appears', 'w87-sona' ), __( 'Decides where the player first shows up. Once a visitor is listening, it follows them; on hidden pages it shrinks to the small play button.', 'w87-sona' ), 'visibility' ); ?>
				<?php self::seg_row( 'visibility', array( 'all' => __( 'Every page', 'w87-sona' ), 'only' => __( 'Only these', 'w87-sona' ), 'except' => __( 'All except these', 'w87-sona' ) ), __( 'Show on', 'w87-sona' ) ); ?>
				<div class="w87-pickers" id="w87-pages-wrap"<?php echo 'all' === $s['visibility'] ? ' hidden' : ''; ?>>
					<div class="w87-picker" data-key="pages" data-name="<?php echo esc_attr( self::name( 'pages' ) ); ?>[]">
						<p class="w87-picker-title"><?php esc_html_e( 'Pages and posts', 'w87-sona' ); ?></p>
						<input type="hidden" name="<?php echo esc_attr( self::name( 'pages' ) ); ?>" value="">
						<ul class="w87-chips" aria-live="polite">
							<?php
							foreach ( (array) $s['pages'] as $id ) {
								$p = get_post( $id );
								if ( ! $p ) {
									continue;
								}
								$label = self::page_label( $p );
								?>
								<li class="w87-chip" data-id="<?php echo (int) $id; ?>">
									<span class="dashicons dashicons-media-default" aria-hidden="true"></span>
									<span class="w87-chip-label"><?php echo esc_html( $label ); ?></span>
									<input type="hidden" name="<?php echo esc_attr( self::name( 'pages' ) ); ?>[]" value="<?php echo (int) $id; ?>">
									<button type="button" class="w87-chip-remove" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: page title */ __( 'Remove %s', 'w87-sona' ), $label ) ); ?>">&times;</button>
								</li>
								<?php
							}
							?>
						</ul>
						<div class="w87-search">
							<span class="dashicons dashicons-search" aria-hidden="true"></span>
							<input type="search" class="w87-search-input" placeholder="<?php esc_attr_e( 'Search for a page or post…', 'w87-sona' ); ?>" aria-label="<?php esc_attr_e( 'Search pages and posts', 'w87-sona' ); ?>" autocomplete="off" role="combobox" aria-expanded="false" aria-autocomplete="list">
							<ul class="w87-results" role="listbox" hidden></ul>
						</div>
					</div>
				</div>
			<?php self::card_close(); ?>
		</div>
		<?php
	}

	/* ---------- Converter ---------- */

	private static function tab_converter() {
		$loaded     = W87_Sona_Converter::loaded();
		$standalone = W87_Sona_Converter::standalone();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['handover'] ) && $loaded ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Sona now runs the media converter. All settings and converted files carried over.', 'w87-sona' ) . '</p></div>';
		}
		?>
		<div class="w87-grid-admin">
			<?php self::card_open( __( 'Media converter', 'w87-sona' ), __( 'Sona grows out of W87 WebP&M Converter. Its 2.0.0 code ships inside Sona unchanged.', 'w87-sona' ), 'images-alt2' ); ?>
				<?php if ( $loaded ) : ?>
					<span class="w87-status is-on"><?php esc_html_e( 'Running inside Sona', 'w87-sona' ); ?></span>
					<dl class="w87-kv">
						<dt><?php esc_html_e( 'Version', 'w87-sona' ); ?></dt><dd><?php echo esc_html( W87_Sona_Converter::version() ); ?> <?php esc_html_e( '(unchanged)', 'w87-sona' ); ?></dd>
						<dt><?php esc_html_e( 'Converts', 'w87-sona' ); ?></dt><dd><?php esc_html_e( 'JPEG and PNG to WebP; video to WebM', 'w87-sona' ); ?></dd>
						<dt><?php esc_html_e( 'Screen', 'w87-sona' ); ?></dt><dd><?php esc_html_e( 'Media › W87 WebP&M Converter', 'w87-sona' ); ?></dd>
					</dl>
					<p><a class="button button-primary" href="<?php echo esc_url( W87_Sona_Converter::screen_url() ); ?>"><?php esc_html_e( 'Open the converter', 'w87-sona' ); ?></a></p>
				<?php elseif ( $standalone ) : ?>
					<span class="w87-status is-off"><?php esc_html_e( 'Paused: the standalone plugin is active', 'w87-sona' ); ?></span>
					<p class="w87-row-desc"><?php esc_html_e( 'W87 WebP&M Converter is still installed as its own plugin, so Sona leaves the converter to it. Hand it over to let Sona run the converter. Settings, conversion records and every WebP and WebM file carry over, because both use the same data.', 'w87-sona' ); ?></p>
					<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
						<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=w87_sona_converter_handover' ), 'w87_sona_converter_handover' ) ); ?>"><?php esc_html_e( 'Hand the converter over to Sona', 'w87-sona' ); ?></a></p>
					<?php endif; ?>
					<p><a href="<?php echo esc_url( W87_Sona_Converter::screen_url() ); ?>"><?php esc_html_e( 'Open the converter', 'w87-sona' ); ?></a></p>
				<?php else : ?>
					<span class="w87-status is-off"><?php esc_html_e( 'Off', 'w87-sona' ); ?></span>
					<p class="w87-row-desc"><?php esc_html_e( 'The converter module was switched off by the w87_sona_load_converter filter.', 'w87-sona' ); ?></p>
				<?php endif; ?>
			<?php self::card_close(); ?>

			<?php self::card_open( __( 'Scope of this experiment', 'w87-sona' ), '', 'info-outline' ); ?>
				<ul class="w87-list">
					<li><?php esc_html_e( 'The converter is outside this experiment: no converter code was changed.', 'w87-sona' ); ?></li>
					<li><?php esc_html_e( 'Do not activate the standalone W87 WebP&M Converter while Sona runs the converter; WordPress will refuse it, because both contain the same code.', 'w87-sona' ); ?></li>
					<li><?php esc_html_e( 'Editions (Sona, Sona Beta, Sona Alpha) are not implemented. Everything is unlocked.', 'w87-sona' ); ?></li>
				</ul>
			<?php self::card_close(); ?>
		</div>
		<?php
	}

	/* ---------- Notes ---------- */

	private static function tab_notes() {
		?>
		<div class="w87-grid-admin">
			<?php self::card_open( __( 'How seamless playback works', 'w87-sona' ), '', 'lightbulb' ); ?>
				<div class="w87-notes">
					<p><?php esc_html_e( 'Until a visitor presses play, the site behaves exactly as before. Once they are listening, a click on a link to another page of the site loads that page inside a full-screen frame. The page that holds the audio never unloads, so playback is never interrupted.', 'w87-sona' ); ?></p>
					<p><?php esc_html_e( 'Each page still loads in full, with its own scripts. That is why it works with Avada, page builders and plugins that a content-swapping (AJAX) loader would break.', 'w87-sona' ); ?></p>
					<p><?php esc_html_e( 'Sona keeps the address bar, page title and history in step with the frame, so links can be shared and back and forward work. Excluded pages, other websites and anything that refuses the frame load normally.', 'w87-sona' ); ?></p>
				</div>
			<?php self::card_close(); ?>
			<?php self::card_open( __( 'Known limitations', 'w87-sona' ), '', 'warning' ); ?>
				<ul class="w87-list">
					<li><?php esc_html_e( 'Reloading the page, opening a link in the same tab to another website and excluded pages stop the music. Sona remembers the track and position and tries to continue; browsers may require a tap.', 'w87-sona' ); ?></li>
					<li><?php esc_html_e( 'The address bar on phones stays visible while listening, because the page scrolls inside the frame.', 'w87-sona' ); ?></li>
					<li><?php esc_html_e( 'Each page still loads its own analytics, so page views count as usual. Session-recording tools may see the frame as a separate window.', 'w87-sona' ); ?></li>
					<li><?php esc_html_e( 'Older browsers without container queries (before Safari 16, Chrome 105, Firefox 110) show the desktop layout on phones.', 'w87-sona' ); ?></li>
					<li><?php esc_html_e( 'The wave seek bar is decorative. True waveforms need audio analysis on the server, a natural job for Sona\'s converter.', 'w87-sona' ); ?></li>
				</ul>
				<p class="w87-hint"><?php esc_html_e( 'Full notes: README.md in the plugin folder.', 'w87-sona' ); ?></p>
			<?php self::card_close(); ?>
		</div>
		<?php
	}
}
