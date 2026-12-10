<?php
/**
 * The Command Center admin screen.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Modules\Context;
use W87\Core\Permissions;
use W87\Core\Plugin;
use W87\Core\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the menu and renders the Studio or Client view.
 */
final class CommandCenter {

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
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( W87_CORE_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Admin menu.
	 *
	 * @return void
	 */
	public function menu() {
		add_menu_page(
			__( 'W87 Command Center', 'w87-core' ),
			__( 'W87 Core', 'w87-core' ),
			Permissions::CAP_ACCESS,
			Redirects::PAGE_SLUG,
			array( $this, 'render' ),
			'dashicons-layout',
			3
		);
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Command Center', 'w87-core' ), __( 'Command Center', 'w87-core' ), Permissions::CAP_ACCESS, Redirects::PAGE_SLUG, array( $this, 'render' ) );
		add_submenu_page( Redirects::PAGE_SLUG, __( 'WordPress Dashboard', 'w87-core' ), __( 'WordPress Dashboard', 'w87-core' ), Permissions::CAP_ACCESS, 'index.php?' . Redirects::NATIVE_ARG . '=1' );
	}

	/**
	 * Whether a screen is a W87 screen whose whole page follows the W87
	 * appearance: Core's own screens and every screen under W87 Medi,
	 * which includes the Lumi and Sona settings. Pure.
	 *
	 * @param string $screen_id Screen id.
	 * @return bool
	 */
	public static function is_w87_screen( $screen_id ) {
		return false !== strpos( $screen_id, 'w87-core' ) || 0 === strpos( $screen_id, 'w87-medi_page_' );
	}

	/**
	 * Body class on W87 Core screens.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::is_w87_screen( (string) $screen->id ) ) {
			$classes .= ' w87-core-screen';
		}
		// The guided client template keeps the WordPress menu, as on the reference site.
		if ( $screen && 'toplevel_page_' . Redirects::PAGE_SLUG === $screen->id && $this->guided_view() ) {
			return $classes . ' w87-gc-screen';
		}
		// Screens drawn in the Command Center frame, with its own sidebar.
		if ( $screen && ( 'toplevel_page_' . Redirects::PAGE_SLUG === $screen->id || WorkspaceScreens::is_screen( $screen->id ) ) ) {
			$classes .= ' w87-cc-frame';
		}
		return $classes;
	}

	/**
	 * Whether this request shows the guided client template.
	 *
	 * @return bool
	 */
	private function guided_view() {
		$experience   = $this->plugin->permissions()->experience_for( wp_get_current_user() );
		list( $view ) = self::resolve_view( $experience );
		return Permissions::CLIENT === $view && \W87\Core\ClientCenter::guided( $this->plugin->profile() );
	}

	/**
	 * Plugins list link.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		if ( current_user_can( Permissions::CAP_ACCESS ) ) {
			array_unshift( $links, '<a href="' . esc_url( Redirects::command_center_url() ) . '">' . esc_html__( 'Open Command Center', 'w87-core' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * Which view to show. Studio users may preview the Client view.
	 *
	 * @param string $experience Real experience.
	 * @return array{0:string,1:bool} View and preview flag.
	 */
	public static function resolve_view( $experience ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.
		$requested = isset( $_GET['w87_view'] ) ? sanitize_key( wp_unslash( $_GET['w87_view'] ) ) : '';
		if ( Permissions::STUDIO === $experience ) {
			return Permissions::CLIENT === $requested ? array( Permissions::CLIENT, true ) : array( Permissions::STUDIO, false );
		}
		return array( Permissions::CLIENT, false );
	}

	/**
	 * Sidebar navigation for a view, filtered by real capabilities.
	 *
	 * @param string   $view View.
	 * @param \WP_User $user User.
	 * @return array<int,array{label:string,items:array}>
	 */
	public static function navigation( $view, $user ) {
		$studio = Permissions::STUDIO === $view;
		$groups = array(
			array(
				'label' => __( 'Command', 'w87-core' ),
				'items' => array(
					array( 'home', __( 'Overview', 'w87-core' ), Redirects::command_center_url() . ( $studio ? '' : '&w87_view=client' ), 'read', true, true ),
				),
			),
			array(
				'label' => __( 'WordPress', 'w87-core' ),
				'items' => array(
					array( 'page', __( 'Pages', 'w87-core' ), admin_url( 'edit.php?post_type=page' ), 'edit_pages', true, false ),
					array( 'post', __( 'Posts', 'w87-core' ), admin_url( 'edit.php' ), 'edit_posts', true, false ),
					array( 'media', __( 'Media', 'w87-core' ), admin_url( 'upload.php' ), 'upload_files', true, false ),
					array( 'comment', __( 'Comments', 'w87-core' ), admin_url( 'edit-comments.php' ), 'moderate_comments', true, false ),
					array( 'brush', __( 'Appearance', 'w87-core' ), admin_url( 'themes.php' ), 'switch_themes', $studio, false ),
					array( 'plugin', __( 'Plugins', 'w87-core' ), admin_url( 'plugins.php' ), 'activate_plugins', $studio, false ),
					array( 'users', __( 'Users', 'w87-core' ), admin_url( 'users.php' ), 'list_users', $studio, false ),
					array( 'user', __( 'Your profile', 'w87-core' ), admin_url( 'profile.php' ), 'read', ! $studio, false ),
				),
			),
			array(
				'label' => __( 'Configure', 'w87-core' ),
				'items' => array(
					array( 'grid', __( 'Modules', 'w87-core' ), '#w87-module-products', Permissions::CAP_STUDIO, $studio, false ),
					array( 'health', __( 'Diagnostics', 'w87-core' ), '#w87-module-system', Permissions::CAP_STUDIO, $studio, false ),
					array( 'settings', __( 'Settings', 'w87-core' ), admin_url( 'admin.php?page=' . SettingsPage::SLUG ), 'manage_options', $studio, false ),
					array( 'wordpress', __( 'WordPress Dashboard', 'w87-core' ), Redirects::native_dashboard_url(), 'read', true, false ),
				),
			),
		);
		foreach ( $groups as $g => $group ) {
			$groups[ $g ]['items'] = array_values(
				array_filter(
					$group['items'],
					static function ( $item ) use ( $user ) {
						return $item[4] && user_can( $user, $item[3] );
					}
				)
			);
			if ( ! $groups[ $g ]['items'] ) {
				unset( $groups[ $g ] );
			}
		}
		return array_values( $groups );
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Permissions::CAP_ACCESS ) ) {
			wp_die( esc_html__( 'You do not have permission to open the Command Center.', 'w87-core' ), 403 );
		}
		$user                = wp_get_current_user();
		$experience          = $this->plugin->permissions()->experience_for( $user );
		list( $view, $prev ) = self::resolve_view( $experience );
		$context             = new Context( $view, $prev, $user );
		$registry            = $this->plugin->registry();
		$can                 = static function ( $capability ) use ( $user ) {
			return user_can( $user, $capability );
		};

		$data = array(
			'view'        => $view,
			'is_preview'  => $prev,
			'experience'  => $experience,
			'user'        => $user,
			'context'     => $context,
			'registry'    => $registry,
			'main'        => $registry->for_view( $view, 'main', $can ),
			'side'        => $registry->for_view( $view, 'side', $can ),
			'nav'         => self::navigation( $view, $user ),
			'environment' => wp_get_environment_type(),
			'base_url'    => Redirects::command_center_url(),
		);
		if ( Permissions::STUDIO === $view ) {
			$data['dash']  = $this->dashboard( $user );
			$data['frame'] = $data['dash'];
			self::template( 'command-center-studio', $data );
			return;
		}
		$template         = \W87\Core\ClientCenter::active( $this->plugin->profile() );
		$data['template'] = $template;
		if ( \W87\Core\ClientCenter::GUIDED === $template['id'] ) {
			$data['guided'] = \W87\Core\ClientCenter::data( $this->plugin->profile(), $this->plugin->noto_brands() );
		}
		if ( \W87\Core\ClientCenter::CLASSIC !== $template['id'] && \W87\Core\ClientCenter::GUIDED !== $template['id'] ) {
			$w87_core = $data;
			include $template['file'];
			return;
		}
		self::template( $template['file'], $data );
	}

	/**
	 * WordPress's own Site Health score, worked out the way the Site Health
	 * screen does it, from the result WordPress saved after its last check.
	 *
	 * @param array{good:int,recommended:int,critical:int}|null $result Saved result.
	 * @return int|null Null when WordPress has not run the check yet.
	 */
	public static function health_score( $result ) {
		if ( ! is_array( $result ) ) {
			return null;
		}
		$total  = (int) $result['good'] + (int) $result['recommended'] + (int) $result['critical'] * 1.5;
		$failed = (int) $result['recommended'] * 0.5 + (int) $result['critical'] * 1.5;
		if ( $total <= 0 ) {
			return null;
		}
		return max( 0, (int) ( 100 - ceil( $failed / $total * 100 ) ) );
	}

	/**
	 * Everything the Studio dashboard shows. Counted from this site only.
	 *
	 * @param \WP_User $user User.
	 * @return array<string,mixed>
	 */
	private function dashboard( $user ) {
		$workspace = $this->plugin->workspace();
		$stats     = $this->plugin->stats();
		$updates   = $stats->updates();
		$products  = $this->plugin->products()->detect();
		$frame     = self::frame( $this->plugin, $user );

		$plugin_updates = null === $updates['plugins'] ? null : (int) $updates['plugins'];

		$medi = $frame['medi'];
		$eco  = array(
			array( 'box', __( 'Core', 'w87-core' ), __( 'Platform', 'w87-core' ), 'v' . W87_CORE_VERSION, 'good', admin_url( 'admin.php?page=' . SettingsPage::SLUG ) ),
		);
		foreach ( array(
			'tema'      => array( 'layers', __( 'Tema', 'w87-core' ), __( 'Theme & Site Kits', 'w87-core' ), Tema::url() ),
			'viza'      => array( 'globe', __( 'Viza', 'w87-core' ), __( 'Visual Builder', 'w87-core' ), Tema::viza() ? Tema::builder_url() : '#w87-cc-details' ),
			'lumi'      => array( 'camera', __( 'Lumi', 'w87-core' ), __( 'Gallery & Lightbox', 'w87-core' ), $medi ),
			'sona'      => array( 'wave', __( 'Sona', 'w87-core' ), __( 'Audio & Media', 'w87-core' ), admin_url( 'admin.php?page=' . MediaGallery::SONA_SLUG ) ),
			'converter' => array( 'refresh', __( 'Convert', 'w87-core' ), __( 'WebP + More', 'w87-core' ), add_query_arg( 'tab', 'convert', $medi ) ),
		) as $key => $def ) {
			$product = isset( $products[ $key ] ) ? $products[ $key ] : array();
			$status  = isset( $product['status'] ) ? (string) $product['status'] : '';
			$version = isset( $product['version'] ) ? (string) $product['version'] : '';
			if ( 'active' === $status && '' !== $version ) {
				$badge = array( 'v' . $version, 'good' );
			} elseif ( \W87\Core\Products::PLANNED === $status ) {
				$badge = array( __( 'Planned', 'w87-core' ), 'muted' );
			} elseif ( 'converter' === $key ) {
				$badge = array( __( 'In Medi', 'w87-core' ), 'info' );
			} else {
				$badge = array( \W87\Core\Products::status_label( $status ), 'muted' );
			}
			$eco[] = array( $def[0], $def[1], $def[2], $badge[0], $badge[1], $def[3] );
			if ( 'sona' === $key ) {
				$eco[] = array( 'image', __( 'Medi', 'w87-core' ), __( 'Media Hub', 'w87-core' ), __( 'In Core', 'w87-core' ), 'info', add_query_arg( 'tab', 'library', $medi ) );
				$eco[] = array( 'pen', __( 'Noto', 'w87-core' ), __( 'Brand & Logos', 'w87-core' ), __( 'In Core', 'w87-core' ), 'info', admin_url( 'admin.php?page=' . Noto::SLUG ) );
			}
		}
		$planned = 0;
		foreach ( $products as $product ) {
			if ( isset( $product['status'] ) && 'planned' === $product['status'] ) {
				++$planned;
			}
		}

		return array_merge(
			$frame,
			array(
				'summary'    => $workspace->summary(),
				'board'      => $workspace->board(),
				'plugin_upd' => $plugin_updates,
				'eco'        => $eco,
				'planned'    => $planned,
				'hero'       => W87_CORE_URL . 'assets/img/command-center-hero.webp',
			)
		);
	}

	/**
	 * What the shared Studio sidebar and header need, on every Studio screen.
	 *
	 * @param Plugin   $plugin Plugin.
	 * @param \WP_User $user   User.
	 * @return array<string,mixed>
	 */
	public static function frame( Plugin $plugin, $user ) {
		$stats   = $plugin->stats();
		$updates = $stats->updates();
		$label   = (string) $plugin->profile()->value( 'site.label', '' );
		$first   = trim( (string) get_user_meta( $user->ID, 'first_name', true ) );
		$all     = null;
		if ( null !== $updates['plugins'] || null !== $updates['themes'] || null !== $updates['core'] ) {
			$all = (int) $updates['plugins'] + (int) $updates['themes'] + (int) $updates['core'];
		}
		return array(
			'first_name'  => '' !== $first ? $first : (string) $user->display_name,
			'site_name'   => '' !== $label ? $label : (string) get_bloginfo( 'name' ),
			'all_upd'     => $all,
			'health'      => self::health_score( $stats->site_health() ),
			'medi'        => admin_url( 'admin.php?page=' . MediaGallery::SLUG ),
			'available'   => $plugin->workspace()->available(),
			'can_records' => current_user_can( 'manage_options' ),
			'rest'        => array(
				'url'   => esc_url_raw( rest_url( \W87\Core\Rest::NS . '/tasks/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			),
		);
	}

	/**
	 * Include a template with data.
	 *
	 * @param string              $name Template name.
	 * @param array<string,mixed> $data Data.
	 * @return void
	 */
	public static function template( $name, array $data ) {
		$file = W87_CORE_DIR . 'templates/' . sanitize_file_name( $name ) . '.php';
		if ( is_readable( $file ) ) {
			$w87_core = $data;
			include $file;
		}
	}
}
