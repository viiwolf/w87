<?php
/**
 * W87 Core > Settings: one screen for every W87 setting on the site.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Plugin;
use W87\Core\Products;
use W87\Core\Profile\Schema;
use W87\Core\Redirects;
use W87\Core\Settings;
use W87\Core\Shell;

defined( 'ABSPATH' ) || exit;

/**
 * Tabs: General (start screen, appearance), Admin Shell, Products, Backup
 * (site profile) and Help. Site Profile and Admin Shell used to be separate
 * screens; their old addresses open the matching tab.
 *
 * Each form keeps its own save path: redirects through options.php, the shell
 * through options.php (w87cc_settings), appearance and backup through the
 * ProfileTools handlers, product switches through admin-post below.
 */
final class SettingsPage {

	const SLUG   = 'w87-core-settings';
	const ACTION = 'w87_core_settings';

	/**
	 * Old screen slug => tab that replaces it.
	 */
	const LEGACY = array(
		'w87-core-profile' => 'backup',
		'w87cc-settings'   => 'shell',
	);

	/**
	 * Products whose on/off switch lives in their own option's "enabled" key.
	 */
	const SWITCHES = array(
		'lumi' => 'w87_lumi_settings',
		'sona' => 'w87_sona_settings',
	);

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 10 );
		add_action( 'admin_init', array( $this, 'legacy_redirect' ), 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_filter( 'w87cc_enabled', array( __CLASS__, 'shell_filter' ) );
	}

	/**
	 * Whether the site uses the WordPress default appearance.
	 *
	 * @return bool
	 */
	public static function wp_default() {
		$opt = get_option( Settings::OPTION, array() );
		return is_array( $opt ) && ! empty( $opt['wp_default'] );
	}

	/**
	 * Keep the Admin Shell off everywhere while the site uses the WordPress
	 * default appearance. The saved shell mode is kept for when it is turned off.
	 *
	 * @param bool $on Shell on.
	 * @return bool
	 */
	public static function shell_filter( $on ) {
		return $on && ! self::wp_default();
	}

	/**
	 * Tabs: key => [icon, label].
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function tabs() {
		return array(
			'general'  => array( 'settings', __( 'General', 'w87-core' ) ),
			'shell'    => array( 'monitor', __( 'Admin Shell', 'w87-core' ) ),
			'products' => array( 'box', __( 'Products', 'w87-core' ) ),
			'backup'   => array( 'layers', __( 'Backup', 'w87-core' ) ),
			'help'     => array( 'grid', __( 'Help', 'w87-core' ) ),
		);
	}

	/**
	 * A known tab, or General. Pure.
	 *
	 * @param string $tab Requested tab.
	 * @return string
	 */
	public static function tab( $tab ) {
		return array_key_exists( (string) $tab, self::tabs() ) ? (string) $tab : 'general';
	}

	/**
	 * Screen URL.
	 *
	 * @param string               $tab  Tab.
	 * @param array<string,string> $args More query args.
	 * @return string
	 */
	public static function url( $tab = 'general', array $args = array() ) {
		$query = array( 'page' => self::SLUG );
		if ( 'general' !== self::tab( $tab ) ) {
			$query['tab'] = self::tab( $tab );
		}
		return add_query_arg( array_merge( $query, $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Where an old screen now lives, or '' if the page is not an old one. Pure.
	 *
	 * @param string $page Requested page slug.
	 * @return string Tab, or ''.
	 */
	public static function legacy_tab( $page ) {
		return isset( self::LEGACY[ $page ] ) ? self::LEGACY[ $page ] : '';
	}

	/**
	 * Send the old Site Profile and Admin Shell addresses to their tab.
	 *
	 * @return void
	 */
	public function legacy_redirect() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only redirect.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = self::legacy_tab( $page );
		if ( '' === $tab || wp_doing_ajax() ) {
			return;
		}
		$args = array();
		foreach ( array( 'w87_notice', 'w87cc', 'settings-updated' ) as $keep ) {
			if ( isset( $_GET[ $keep ] ) ) {
				$args[ $keep ] = sanitize_key( wp_unslash( $_GET[ $keep ] ) );
			}
		}
		// phpcs:enable
		wp_safe_redirect( self::url( $tab, $args ) );
		exit;
	}

	/**
	 * Submenu.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Settings', 'w87-core' ), __( 'Settings', 'w87-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Shared Noto and Tema styles for this screen.
	 *
	 * @return void
	 */
	public function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$url = W87_CORE_URL . 'assets/css/';
		wp_enqueue_style( 'w87-core-noto', $url . 'noto.css', array( 'w87-core-command-center' ), W87_CORE_VERSION );
		wp_enqueue_style( 'w87-core-tema', $url . 'tema.css', array( 'w87-core-noto' ), W87_CORE_VERSION );
		wp_enqueue_style( 'w87-core-settings', $url . 'settings.css', array( 'w87-core-tema' ), W87_CORE_VERSION );
	}

	/**
	 * Product cards, from what is installed on this site. Lumi and Sona get an
	 * on/off switch only when their plugin is active.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function products() {
		$found = $this->plugin->products()->detect();
		$out   = array();
		$rows  = array(
			'lumi' => array( 'spark', admin_url( 'admin.php?page=w87-lumi' ), __( 'Settings', 'w87-core' ) ),
			'sona' => array( 'wave', admin_url( 'admin.php?page=w87-sona' ), __( 'Settings', 'w87-core' ) ),
			'medi' => array( 'plus', admin_url( 'admin.php?page=w87-core-medi' ), __( 'Open', 'w87-core' ) ),
			'noto' => array( 'page', admin_url( 'admin.php?page=' . Noto::SLUG ), __( 'Open', 'w87-core' ) ),
			'tema' => array( 'layers', admin_url( 'admin.php?page=' . Tema::SLUG ), __( 'Open', 'w87-core' ) ),
		);
		if ( Tema::viza() ) {
			$rows['viza'] = array( 'globe', Tema::builder_url(), __( 'Open', 'w87-core' ) );
		}
		foreach ( $rows as $slug => $row ) {
			$p      = isset( $found[ $slug ] ) ? $found[ $slug ] : array();
			$status = isset( $p['status'] ) ? (string) $p['status'] : '';
			$plugin = isset( self::SWITCHES[ $slug ] );
			$active = ! $plugin || Products::ACTIVE === $status;
			$switch = null;
			if ( $plugin && $active ) {
				$opt    = get_option( self::SWITCHES[ $slug ], array() );
				$switch = ! is_array( $opt ) || ! array_key_exists( 'enabled', $opt ) || ! empty( $opt['enabled'] );
			}
			$out[] = array(
				'slug'   => $slug,
				'name'   => 'W87 ' . ucfirst( $slug ),
				'icon'   => $row[0],
				'link'   => $active ? $row[1] : '',
				'button' => $row[2],
				'switch' => $switch,
				'status' => $active ? '' : Products::status_label( $status ),
			);
		}
		return $out;
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change W87 Core settings.', 'w87-core' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$tab    = self::tab( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '' );
		$notice = isset( $_GET['w87_notice'] ) ? sanitize_key( wp_unslash( $_GET['w87_notice'] ) ) : '';
		if ( '' === $notice && isset( $_GET['settings-updated'] ) ) {
			$notice = 'saved';
		}
		// phpcs:enable
		$user    = wp_get_current_user();
		$profile = $this->plugin->profile();
		$look    = Schema::appearance( (string) $profile->value( 'branding.appearance', '' ) );
		CommandCenter::template(
			'settings',
			array(
				'user'       => $user,
				'frame'      => CommandCenter::frame( $this->plugin, $user ),
				'base_url'   => Redirects::command_center_url(),
				'current'    => 'settings',
				'tab'        => $tab,
				'notice'     => $notice,
				'settings'   => $this->plugin->settings()->all(),
				'killed'     => Redirects::killed(),
				'option'     => Settings::OPTION,
				'group'      => Settings::GROUP,
				'look'       => '' === $look ? 'light' : $look,
				'shell'      => Shell::loaded() && function_exists( 'w87cc_get' ),
				'products'   => 'products' === $tab ? $this->products() : array(),
				'profile'    => $profile->get(),
				'later'      => Tema::viza() ? 'Taso' : 'Viza, Taso',
				'pending'    => get_transient( ProfileTools::PENDING . get_current_user_id() ),
				'checkpoint' => $profile->checkpoint(),
				'noto'       => admin_url( 'admin.php?page=' . Noto::SLUG ),
				'cc_url'     => \W87\Core\Redirects::command_center_url(),
			)
		);
	}

	/**
	 * Product on/off switch.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change W87 Core settings.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$slug = isset( $_POST['product'] ) ? sanitize_key( wp_unslash( $_POST['product'] ) ) : '';
		$on   = ! empty( $_POST['enabled'] );
		// phpcs:enable
		$notice = 'nothing';
		if ( isset( self::SWITCHES[ $slug ] ) ) {
			$opt = get_option( self::SWITCHES[ $slug ], array() );
			$opt = is_array( $opt ) ? $opt : array();
			// Both products treat a write without a tab marker as "change only these keys".
			unset( $opt['_tab'], $opt['_reset'], $opt['_action'] );
			$opt['enabled'] = $on ? 1 : 0;
			update_option( self::SWITCHES[ $slug ], $opt );
			$notice = $on ? 'product_on' : 'product_off';
		}
		wp_safe_redirect( self::url( 'products', array( 'w87_notice' => $notice ) ) );
		exit;
	}
}
