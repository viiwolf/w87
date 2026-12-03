<?php
/**
 * W87 Tema screens in W87 Core: Overview, Site Kits, Templates, Patterns,
 * Global Sections, Header & Footer and Theme Settings. Built to Vincent's six
 * Tema mockups (3 Dec 2026). Every number on these screens is real; every
 * Preview button uses the one Universal Preview; nothing changes the live
 * site without an explicit button and a restore point.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Noto\Brands;
use W87\Core\Plugin;
use W87\Core\Redirects;
use W87\Core\Tema\Kits;
use W87\Core\Tema\Library;
use W87\Core\Tema\Recovery;
use W87\Core\Tema\Sections;
use W87\Core\Tema\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Tema admin.
 */
final class Tema {

	const SLUG   = 'w87-core-tema';
	const ACTION = 'w87_tema';
	const TABS   = array( 'overview', 'builder', 'kits', 'templates', 'patterns', 'sections', 'parts', 'settings' );

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Noto brands.
	 *
	 * @var Brands
	 */
	private $brands;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 * @param Brands $brands Noto brands.
	 */
	public function __construct( Plugin $plugin, Brands $brands ) {
		$this->plugin = $plugin;
		$this->brands = $brands;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 12 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Current tab. Pure.
	 *
	 * @param mixed $raw Raw value.
	 * @return string
	 */
	public static function tab( $raw ) {
		if ( 'builder' === $raw && ! self::viza() ) {
			return 'overview';
		}
		return is_string( $raw ) && in_array( $raw, self::TABS, true ) ? $raw : 'overview';
	}

	/**
	 * Whether the W87 Viza plugin is active. It brings the Builder tab.
	 *
	 * @return bool
	 */
	public static function viza() {
		return defined( 'W87_VIZA_VERSION' );
	}

	/**
	 * The Viza builder for one page, or '' without Viza.
	 *
	 * @param int $post_id Page ID.
	 * @return string
	 */
	public static function builder_url( $post_id = 0 ) {
		if ( ! self::viza() ) {
			return '';
		}
		return self::url( 'builder', $post_id ? array( 'post' => (int) $post_id ) : array() );
	}

	/**
	 * Tab labels and icons. Pure.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function tabs() {
		$tabs = array(
			'overview'  => array( 'grid', __( 'Overview', 'w87-core' ) ),
			'builder'   => array( 'pen', __( 'Builder', 'w87-core' ) ),
			'kits'      => array( 'layers', __( 'Site Kits', 'w87-core' ) ),
			'templates' => array( 'calendar', __( 'Templates', 'w87-core' ) ),
			'patterns'  => array( 'cards', __( 'Patterns', 'w87-core' ) ),
			'sections'  => array( 'box', __( 'Global Sections', 'w87-core' ) ),
			'parts'     => array( 'monitor', __( 'Header & Footer', 'w87-core' ) ),
			'settings'  => array( 'settings', __( 'Theme Settings', 'w87-core' ) ),
		);
		if ( ! self::viza() ) {
			unset( $tabs['builder'] );
		}
		return $tabs;
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = 'overview', array $args = array() ) {
		$args = array_merge( array( 'page' => self::SLUG ), 'overview' === $tab ? array() : array( 'tab' => $tab ), $args );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Submenu page under W87 Core.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Tema', 'w87-core' ), __( 'Tema', 'w87-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Screen styles and the Universal Preview script.
	 *
	 * @return void
	 */
	public function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$url = W87_CORE_URL . 'assets/';
		wp_enqueue_style( 'w87-core-noto', $url . 'css/noto.css', array( 'w87-core-command-center' ), W87_CORE_VERSION );
		wp_enqueue_style( 'w87-core-tema', $url . 'css/tema.css', array( 'w87-core-noto' ), W87_CORE_VERSION );
		wp_enqueue_script( 'w87-core-tema', $url . 'js/tema.js', array(), W87_CORE_VERSION, true );
		wp_localize_script(
			'w87-core-tema',
			'w87Tema',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'w87_tema_preview' ),
				'loading'   => __( 'Preparing preview…', 'w87-core' ),
				'failed'    => __( 'The preview could not be opened.', 'w87-core' ),
				'installed' => '' !== Library::dir(),
			)
		);
	}

	/**
	 * Real counts for the stats rows.
	 *
	 * @param array $patterns Patterns.
	 * @param array $kits     Kits.
	 * @return array<string,int>
	 */
	public static function counts( array $patterns, array $kits ) {
		$sections = Sections::not_parts( $patterns );
		$global   = Library::filter_global( $sections, true );
		return array(
			'kits'      => count( $kits ),
			'templates' => count( Library::files( 'templates' ) ),
			'patterns'  => count( $sections ),
			'global'    => count( $global ) + count( Sections::synced() ) + count( Library::files( 'parts' ) ),
			'headers'   => count( Sections::presets( $patterns, 'header' ) ),
			'footers'   => count( Sections::presets( $patterns, 'footer' ) ),
			'kitpages'  => array_sum(
				array_map(
					static function ( $k ) {
						return count( $k['pages'] );
					},
					$kits
				)
			),
		);
	}

	/**
	 * Group pattern categories into plain names. Pure.
	 *
	 * @param string[] $cats Category slugs.
	 * @return string
	 */
	public static function category( array $cats ) {
		$names = array(
			'w87-tema-hero'     => __( 'Hero', 'w87-core' ),
			'w87-tema-sections' => __( 'Sections', 'w87-core' ),
			'w87-tema-cta'      => __( 'Call to action', 'w87-core' ),
			'w87-tema-contact'  => __( 'Contact', 'w87-core' ),
			'w87-tema-global'   => __( 'Global', 'w87-core' ),
		);
		foreach ( $cats as $c ) {
			if ( isset( $names[ $c ] ) ) {
				return $names[ $c ];
			}
		}
		return __( 'Sections', 'w87-core' );
	}

	/**
	 * Settings from the form: unticked boxes are absent, so an empty group
	 * means everything in it is off. Pure.
	 *
	 * @param array $raw Posted tema[] values.
	 * @return array
	 */
	public static function posted_settings( array $raw ) {
		foreach ( array( 'components', 'brand' ) as $group ) {
			if ( empty( $raw[ $group ] ) || ! is_array( $raw[ $group ] ) ) {
				$raw[ $group ] = array( 'none' => 1 );
			}
		}
		return $raw;
	}

	/**
	 * The screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this screen.', 'w87-core' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$tab    = self::tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' );
		$notice = isset( $_GET['w87_msg'] ) ? sanitize_key( wp_unslash( $_GET['w87_msg'] ) ) : '';
		// phpcs:enable
		$user     = wp_get_current_user();
		$patterns = Library::patterns();
		$kits     = Library::kits();
		$states   = array();
		foreach ( $kits as $slug => $unused ) {
			$states[ $slug ] = Kits::state( $slug );
		}
		CommandCenter::template(
			'tema',
			array(
				'user'      => $user,
				'frame'     => CommandCenter::frame( $this->plugin, $user ),
				'base_url'  => Redirects::command_center_url(),
				'current'   => 'tema',
				'tema_tab'  => $tab,
				'tab'       => $tab,
				'notice'    => $notice,
				'status'    => Library::status(),
				'theme'     => wp_get_theme(),
				'patterns'  => $patterns,
				'kits'      => $kits,
				'states'    => $states,
				'counts'    => self::counts( $patterns, $kits ),
				'templates' => Library::files( 'templates' ),
				'parts'     => array(
					'header' => Sections::part_state( 'header' ),
					'footer' => Sections::part_state( 'footer' ),
				),
				'synced'    => Sections::synced(),
				'history'   => Recovery::all(),
				'settings'  => Settings::draft(),
				'live'      => Settings::live(),
				'has_draft' => Settings::has_draft(),
				'brand'     => $this->brands->active(),
				'noto'      => admin_url( 'admin.php?page=' . Noto::SLUG ),
				'look'      => (string) $this->plugin->profile()->value( 'branding.appearance', '' ),
				'email'     => (string) $this->plugin->profile()->value( 'site.email', '' ),
			)
		);
	}

	/**
	 * Save the site's contact email in the Site Profile ('' clears it).
	 *
	 * @param string $email Email.
	 * @return true|\WP_Error
	 */
	private function save_email( $email ) {
		$clean = \W87\Core\Profile\Schema::email( $email );
		if ( '' !== trim( $email ) && '' === $clean ) {
			return new \WP_Error( 'w87_tema_email', __( 'That contact email does not look right. Nothing was saved.', 'w87-core' ) );
		}
		$profile                  = $this->plugin->profile()->get();
		$profile['site']['email'] = $clean;
		$this->plugin->profile()->save( $profile );
		return true;
	}

	/**
	 * Form posts. Each one is an explicit button; each live change records
	 * a restore point first (see Recovery).
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$id   = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		$back = self::tab( isset( $_POST['back'] ) ? sanitize_key( wp_unslash( $_POST['back'] ) ) : '' );
		$res  = true;
		$msg  = $do;
		$go   = '';

		// The contact email sits on the Theme Settings form but lives in the
		// Site Profile: it is saved straight away, whichever button was used.
		if ( in_array( $do, array( 'activate', 'settings_draft', 'settings_publish' ), true ) && isset( $_POST['contact_email'] ) ) {
			$res = $this->save_email( sanitize_text_field( wp_unslash( $_POST['contact_email'] ) ) );
			if ( is_wp_error( $res ) ) {
				$do = 'error';
			}
		}

		switch ( $do ) {
			case 'error':
				break;
			case 'activate':
				// Activate from Theme Settings: the settings on screen go live with it.
				if ( isset( $_POST['tema'] ) && is_array( $_POST['tema'] ) ) {
					Settings::save_draft( self::posted_settings( map_deep( wp_unslash( $_POST['tema'] ), 'sanitize_text_field' ) ) );
				}
				$res = Recovery::activate();
				if ( true === $res && Settings::has_draft() ) {
					Recovery::record( 'settings', __( 'Published theme settings', 'w87-core' ), array() );
					Settings::publish();
				}
				$back = 'overview';
				break;
			case 'undo':
				$res = Recovery::undo( sanitize_key( $id ) );
				break;
			case 'kit_apply':
				$res = Kits::apply( sanitize_key( $id ) );
				break;
			case 'kit_publish':
				$res = Kits::publish( sanitize_key( $id ), ! empty( $_POST['front'] ) );
				break;
			case 'assign':
				$area = isset( $_POST['area'] ) ? sanitize_key( wp_unslash( $_POST['area'] ) ) : '';
				$res  = Sections::assign( $area, $id );
				break;
			case 'reset_part':
				$res = Sections::reset( sanitize_key( $id ) );
				break;
			case 'synced':
				$res = Sections::make_synced( $id );
				if ( ! is_wp_error( $res ) ) {
					$go = (string) get_edit_post_link( (int) $res, 'raw' );
				}
				break;
			case 'insert':
				$all = Library::patterns();
				if ( ! isset( $all[ $id ] ) ) {
					$res = new \WP_Error( 'w87_tema_pattern', __( 'That pattern was not found in W87 Tema.', 'w87-core' ) );
					break;
				}
				// A new draft page with the pattern, opened in the block editor.
				$res = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'draft',
						'post_title'   => $all[ $id ]['title'],
						'post_content' => wp_slash( Library::pattern_content( $id ) ),
						'meta_input'   => array( '_wp_page_template' => 'page-canvas' ),
					),
					true
				);
				if ( ! is_wp_error( $res ) ) {
					$go = (string) get_edit_post_link( (int) $res, 'raw' );
				}
				break;
			case 'settings_draft':
			case 'settings_publish':
				$raw = isset( $_POST['tema'] ) && is_array( $_POST['tema'] ) ? self::posted_settings( map_deep( wp_unslash( $_POST['tema'] ), 'sanitize_text_field' ) ) : array();
				Settings::save_draft( $raw );
				if ( 'settings_publish' === $do ) {
					Recovery::record( 'settings', __( 'Published theme settings', 'w87-core' ), array() );
					Settings::publish();
				}
				break;
			case 'discard':
				Settings::discard_draft();
				break;
			default:
				$res = new \WP_Error( 'w87_tema_do', __( 'Unknown action.', 'w87-core' ) );
		}
		// phpcs:enable

		if ( is_wp_error( $res ) ) {
			set_transient( 'w87_tema_err_' . get_current_user_id(), $res->get_error_message(), 60 );
			$msg = 'error';
		} elseif ( '' !== $go ) {
			wp_safe_redirect( $go );
			exit;
		}
		$args = array( 'w87_msg' => $msg );
		// After a kit action, come back to that kit so its next step is in view.
		if ( 'kits' === $back && in_array( $do, array( 'kit_apply', 'kit_publish' ), true ) && '' !== $id ) {
			$args['kit'] = sanitize_key( $id );
		}
		wp_safe_redirect( self::url( $back, $args ) );
		exit;
	}
}
