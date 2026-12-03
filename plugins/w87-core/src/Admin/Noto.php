<?php
/**
 * W87 Noto: the Branding & Design System screen.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\Medi\Folders;
use W87\Core\Noto\Brands;
use W87\Core\Plugin;
use W87\Core\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Built to Vincent's Noto mockup (3 Dec 2026): navy #09132F, Jost only, the
 * official logos used unmodified, and honest empty states for the parts that
 * arrive with W87 Tema and Viza.
 */
final class Noto {

	const SLUG   = 'w87-core-noto';
	const ACTION = 'w87_noto';
	const TABS   = array( 'brand', 'colors', 'typography', 'assets', 'components', 'templates', 'themes', 'export', 'settings' );

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Brands.
	 *
	 * @var Brands
	 */
	private $brands;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 * @param Brands $brands Brands.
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
		return is_string( $raw ) && in_array( $raw, self::TABS, true ) ? $raw : 'brand';
	}

	/**
	 * Link to a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = 'brand', array $args = array() ) {
		$args = array_merge( array( 'page' => self::SLUG ), 'brand' === $tab ? array() : array( 'tab' => $tab ), $args );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Submenu page under W87 Core.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page( Redirects::PAGE_SLUG, __( 'W87 Noto', 'w87-core' ), __( 'Noto', 'w87-core' ), 'manage_options', self::SLUG, array( $this, 'render' ) );
	}

	/**
	 * Media modal and the small screen script.
	 *
	 * @return void
	 */
	public function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		wp_enqueue_media();
		$url = W87_CORE_URL . 'assets/';
		wp_enqueue_style( 'w87-core-noto', $url . 'css/noto.css', array( 'w87-core-command-center' ), W87_CORE_VERSION );
		wp_enqueue_script( 'w87-core-noto', $url . 'js/noto.js', array(), W87_CORE_VERSION, true );
		wp_localize_script(
			'w87-core-noto',
			'w87Noto',
			array(
				'pick'   => __( 'Choose a logo', 'w87-core' ),
				'use'    => __( 'Use this file', 'w87-core' ),
				'none'   => __( 'No file chosen', 'w87-core' ),
				'delete' => __( 'Delete this brand? Its logos stay in the Media Library.', 'w87-core' ),
			)
		);
	}

	/**
	 * Logo slot labels.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function slots() {
		return array(
			'primary' => array( __( 'Primary logo', 'w87-core' ), __( 'Main logo, for light backgrounds', 'w87-core' ) ),
			'dark'    => array( __( 'Logo on dark', 'w87-core' ), __( 'For dark headers and the admin sidebar', 'w87-core' ) ),
			'mark'    => array( __( 'Mark', 'w87-core' ), __( 'Square icon for small spaces', 'w87-core' ) ),
			'favicon' => array( __( 'Favicon', 'w87-core' ), __( 'Browser tab icon, square, 512 × 512 or larger', 'w87-core' ) ),
			'banner'  => array( __( 'Banner', 'w87-core' ), __( 'Wide artwork for the brand card', 'w87-core' ) ),
		);
	}

	/**
	 * Colour role labels.
	 *
	 * @return array<string,string>
	 */
	public static function roles() {
		return array(
			'primary'   => __( 'Primary', 'w87-core' ),
			'secondary' => __( 'Secondary', 'w87-core' ),
			'accent'    => __( 'Accent', 'w87-core' ),
			'deep'      => __( 'Deep', 'w87-core' ),
			'light'     => __( 'Light', 'w87-core' ),
			'highlight' => __( 'Highlight', 'w87-core' ),
		);
	}

	/**
	 * Images, videos and audio in a Medi folder (with its sub-folders).
	 *
	 * @param int $folder Folder ID.
	 * @return array{image:int,video:int,audio:int}
	 */
	private static function folder_counts( $folder ) {
		$out = array(
			'image' => 0,
			'video' => 0,
			'audio' => 0,
		);
		if ( $folder <= 0 || ! taxonomy_exists( Folders::TAXONOMY ) ) {
			return $out;
		}
		foreach ( array_keys( $out ) as $kind ) {
			$q            = new \WP_Query(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'post_mime_type' => $kind,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						array(
							'taxonomy' => Folders::TAXONOMY,
							'terms'    => array( (int) $folder ),
						),
					),
				)
			);
			$out[ $kind ] = (int) $q->found_posts;
		}
		return $out;
	}

	/**
	 * Medi folders for the folder picker: [id => path].
	 *
	 * @return array<int,string>
	 */
	private function folders() {
		$out = array();
		if ( ! taxonomy_exists( Folders::TAXONOMY ) ) {
			return $out;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => Folders::TAXONOMY,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $out;
		}
		foreach ( $terms as $term ) {
			$out[ (int) $term->term_id ] = \W87\Core\Medi\Playlists::path( $terms, $term->term_id );
		}
		asort( $out, SORT_NATURAL | SORT_FLAG_CASE );
		return $out;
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
		$user   = wp_get_current_user();
		$all    = $this->brands->all();
		$active = $all['brands'][ $all['active'] ];
		$logos  = 0;
		foreach ( $active['logos'] as $att ) {
			$logos += $att ? 1 : 0;
		}
		$counts = self::folder_counts( $active['folder'] );
		CommandCenter::template(
			'noto',
			array(
				'user'     => $user,
				'frame'    => CommandCenter::frame( $this->plugin, $user ),
				'base_url' => Redirects::command_center_url(),
				'current'  => 'noto',
				'noto_tab' => $tab,
				'hero'     => true,
				'tab'      => $tab,
				'notice'   => $notice,
				'all'      => $all,
				'active'   => $active,
				'logos'    => $logos,
				'counts'   => $counts,
				'assets'   => $logos + array_sum( $counts ),
				'folders'  => $this->folders(),
				'medi'     => admin_url( 'admin.php?page=' . MediaGallery::SLUG . '&tab=library' . ( $active['folder'] ? '&folder=' . (int) $active['folder'] : '' ) ),
				'icon'     => (int) get_option( 'site_icon' ),
				'look'     => (string) $this->plugin->profile()->value( 'branding.appearance', '' ),
			)
		);
	}

	/**
	 * Form posts: save, create, duplicate, activate, delete, settings, export.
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
		$id   = isset( $_POST['brand'] ) ? sanitize_key( wp_unslash( $_POST['brand'] ) ) : '';
		$back = self::tab( isset( $_POST['back'] ) ? sanitize_key( wp_unslash( $_POST['back'] ) ) : '' );
		$res  = true;
		$msg  = 'saved';

		if ( 'save' === $do ) {
			$data = array();
			if ( isset( $_POST['name'] ) ) {
				$data['name'] = sanitize_text_field( wp_unslash( $_POST['name'] ) );
			}
			if ( isset( $_POST['colors'] ) && is_array( $_POST['colors'] ) ) {
				$data['colors'] = array_map( 'sanitize_text_field', wp_unslash( $_POST['colors'] ) );
			}
			if ( isset( $_POST['logos'] ) && is_array( $_POST['logos'] ) ) {
				$data['logos'] = array_map( 'absint', wp_unslash( $_POST['logos'] ) );
			}
			if ( isset( $_POST['folder'] ) ) {
				$data['folder'] = absint( $_POST['folder'] );
			}
			$res = $this->brands->save( $id, $data );
		} elseif ( 'reset_colors' === $do ) {
			$res = $this->brands->save( $id, array( 'colors' => Brands::default_colors() ) );
			$msg = 'reset';
		} elseif ( 'create' === $do || 'duplicate' === $do ) {
			$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$from = 'duplicate' === $do ? $id : '';
			if ( 'duplicate' === $do && '' === $name ) {
				$src = $this->brands->brand( $id );
				/* translators: %s: brand name */
				$name = $src ? sprintf( __( '%s copy', 'w87-core' ), $src['name'] ) : '';
			}
			$res = '' === $name ? new \WP_Error( 'w87_noto_name', __( 'Give the brand a name.', 'w87-core' ) ) : $this->brands->create( $name, $from );
			$msg = 'created';
		} elseif ( 'activate' === $do ) {
			$res = $this->brands->activate( $id );
			$msg = 'activated';
		} elseif ( 'delete' === $do ) {
			$res = $this->brands->delete( $id );
			$msg = 'deleted';
		} elseif ( 'settings' === $do ) {
			$profile                           = $this->plugin->profile()->get();
			$look                              = isset( $_POST['appearance'] ) ? sanitize_key( wp_unslash( $_POST['appearance'] ) ) : '';
			$profile['branding']['appearance'] = in_array( $look, array( 'auto', 'light', 'dark' ), true ) ? $look : '';
			$this->plugin->profile()->save( $profile );
			if ( ! empty( $_POST['site_icon'] ) ) {
				$fav = $this->brands->active()['logos']['favicon'];
				if ( $fav ) {
					update_option( 'site_icon', $fav );
				}
			}
		} elseif ( 'export' === $do ) {
			$kit = $this->brands->kit( $id );
			if ( $kit ) {
				nocache_headers();
				header( 'Content-Type: application/json; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( 'w87-brand-' . $id . '.json' ) . '"' );
				echo wp_json_encode( $kit, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				exit;
			}
			$res = new \WP_Error( 'w87_noto_missing', __( 'That brand no longer exists.', 'w87-core' ) );
		}
		// phpcs:enable

		if ( is_wp_error( $res ) ) {
			set_transient( 'w87_noto_err_' . get_current_user_id(), $res->get_error_message(), 60 );
			$msg = 'error';
		}
		wp_safe_redirect( self::url( $back, array( 'w87_msg' => $msg ) ) );
		exit;
	}
}
