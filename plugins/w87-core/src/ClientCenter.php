<?php
/**
 * The Guided client Command Center: a welcome banner with the brand's logo,
 * quick actions for the content this site actually has, a safe editing guide
 * for the page builder it actually uses, and a live overview. Modelled on the
 * Koller Search Command Center (kollersearch.com, December 2026).
 *
 * Everything is worked out from the site; the wording can be changed in
 * W87 Core settings, and every list can be changed with a filter.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Guided client Command Center.
 */
final class ClientCenter {

	const OPTION  = 'w87_core_client_center';
	const CLASSIC = 'classic';
	const GUIDED  = 'guided';
	const ACTION  = 'w87_core_client_center';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'save' ) );
	}

	/**
	 * Save the settings card on Settings > General.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot change these settings.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned in clean().
		$raw = isset( $_POST['w87_cc'] ) && is_array( $_POST['w87_cc'] ) ? (array) $_POST['w87_cc'] : array();
		update_option( self::OPTION, self::clean( $raw ), false );
		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=w87-core-settings' ) ) );
		exit;
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'layout'    => self::CLASSIC,
			'eyebrow'   => __( 'Administrative dashboard', 'w87-core' ),
			'title'     => __( 'Welcome to your Command Center', 'w87-core' ),
			'intro'     => __( 'Manage routine website updates from one place. Use the quick actions, then follow the safe editing guide before publishing.', 'w87-core' ),
			'tagline'   => '',
			'important' => __( 'Do not delete sections, templates, themes, or plugins. If a layout looks wrong, exit without updating and contact the web administrator.', 'w87-core' ),
			'tip_title' => '',
			'tip_text'  => '',
		);
	}

	/**
	 * Saved settings merged with defaults.
	 *
	 * @return array<string,string>
	 */
	public static function settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = self::defaults();
		foreach ( $out as $key => $default ) {
			if ( isset( $saved[ $key ] ) && is_scalar( $saved[ $key ] ) ) {
				$out[ $key ] = (string) $saved[ $key ];
			}
		}
		$out['layout'] = self::GUIDED === $out['layout'] ? self::GUIDED : self::CLASSIC;
		return $out;
	}

	/**
	 * Clean posted settings.
	 *
	 * @param array $raw Posted values.
	 * @return array<string,string>
	 */
	public static function clean( array $raw ) {
		$out = array();
		foreach ( self::defaults() as $key => $default ) {
			$value       = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) wp_unslash( $raw[ $key ] ) : '';
			$out[ $key ] = in_array( $key, array( 'intro', 'important', 'tip_text' ), true ) ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			if ( '' === $out[ $key ] && 'layout' !== $key && in_array( $key, array( 'eyebrow', 'title', 'intro', 'important' ), true ) ) {
				$out[ $key ] = $default;
			}
		}
		$out['layout'] = self::GUIDED === $out['layout'] ? self::GUIDED : self::CLASSIC;
		return $out;
	}

	/**
	 * Whether the client view uses the Guided layout.
	 *
	 * @return bool
	 */
	public static function guided() {
		$settings = self::settings();
		return self::GUIDED === $settings['layout'];
	}

	/**
	 * The page builder this site edits pages with.
	 *
	 * @return array{key:string,label:string}
	 */
	public static function builder() {
		if ( defined( 'W87_VIZA_VERSION' ) ) {
			return array( 'key' => 'viza', 'label' => 'Viza' );
		}
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			return array( 'key' => 'elementor', 'label' => 'Elementor' );
		}
		return array( 'key' => 'blocks', 'label' => __( 'Block editor', 'w87-core' ) );
	}

	/**
	 * Where to edit one page with the site's builder.
	 *
	 * @param int $post_id Page ID.
	 * @return string
	 */
	public static function edit_url( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! $post_id ) {
			return admin_url( 'edit.php?post_type=page' );
		}
		$builder = self::builder();
		if ( 'viza' === $builder['key'] ) {
			return admin_url( 'admin.php?page=w87-viza&post=' . $post_id );
		}
		if ( 'elementor' === $builder['key'] ) {
			return admin_url( 'post.php?post=' . $post_id . '&action=elementor' );
		}
		return admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	}

	/**
	 * The site's own content types, most-used first: public, shown in the
	 * admin, not pages or attachments. Posts count too.
	 *
	 * @return array<int,array{type:string,name:string,singular:string,count:int,list:string,add:string}>
	 */
	public static function content_types() {
		$out = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
			if ( in_array( $type->name, array( 'page', 'attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_font_family', 'wp_font_face' ), true ) ) {
				continue;
			}
			if ( 'post' !== $type->name && ( ! $type->public || 0 === strpos( $type->name, 'ws_' ) || 0 === strpos( $type->name, 'w87' ) ) ) {
				continue;
			}
			if ( ! current_user_can( $type->cap->edit_posts ) ) {
				continue;
			}
			$counts = wp_count_posts( $type->name );
			$out[]  = array(
				'type'     => $type->name,
				'name'     => (string) $type->labels->name,
				'singular' => (string) $type->labels->singular_name,
				'count'    => isset( $counts->publish ) ? (int) $counts->publish : 0,
				'list'     => admin_url( 'edit.php' . ( 'post' === $type->name ? '' : '?post_type=' . $type->name ) ),
				'add'      => admin_url( 'post-new.php' . ( 'post' === $type->name ? '' : '?post_type=' . $type->name ) ),
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				if ( 'post' === $a['type'] xor 'post' === $b['type'] ) {
					return 'post' === $a['type'] ? 1 : -1;
				}
				return $b['count'] - $a['count'];
			}
		);
		return $out;
	}

	/**
	 * The brand logo for a dark banner: the Noto "dark" logo, then the
	 * primary one, then the site icon.
	 *
	 * @param Noto\Brands|null $brands Brands.
	 * @return string URL or ''.
	 */
	public static function logo( $brands ) {
		$ids = array();
		if ( $brands ) {
			$brand = $brands->active();
			foreach ( array( 'dark', 'primary', 'mark' ) as $slot ) {
				if ( ! empty( $brand['logos'][ $slot ] ) ) {
					$ids[] = (int) $brand['logos'][ $slot ];
				}
			}
		}
		$ids[] = (int) get_option( 'site_icon', 0 );
		foreach ( $ids as $id ) {
			$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
			if ( $url ) {
				return (string) $url;
			}
		}
		return '';
	}

	/**
	 * The last Forj backup, or null.
	 *
	 * @return array{label:string,tone:string,url:string}
	 */
	public static function backup() {
		$url = admin_url( 'admin.php?page=w87-core-forj-site-backups' );
		if ( ! class_exists( 'W87_Forj_Store' ) ) {
			return array( 'label' => __( 'Not set up', 'w87-core' ), 'tone' => 'warn', 'url' => admin_url( 'plugins.php' ) );
		}
		$backups = \W87_Forj_Store::packages( 'backup' );
		if ( empty( $backups ) ) {
			return array( 'label' => __( 'Back up now', 'w87-core' ), 'tone' => 'warn', 'url' => $url );
		}
		$time = strtotime( $backups[0]['created'] . ' UTC' );
		/* translators: %s: how long ago, such as "2 days". */
		$label = $time ? sprintf( __( '%s ago', 'w87-core' ), human_time_diff( $time ) ) : __( 'Saved', 'w87-core' );
		$tone  = $time && time() - $time > 14 * DAY_IN_SECONDS ? 'warn' : 'good';
		return array( 'label' => $label, 'tone' => $tone, 'url' => $url );
	}

	/**
	 * Everything the Guided layout shows.
	 *
	 * @param Noto\Brands|null $brands Brands.
	 * @return array<string,mixed>
	 */
	public static function data( $brands = null ) {
		$settings = self::settings();
		$builder  = self::builder();
		$types    = self::content_types();
		$main     = isset( $types[0] ) ? $types[0] : null;
		$second   = isset( $types[1] ) ? $types[1] : null;
		$front    = (int) get_option( 'page_on_front' );

		$actions = array();
		if ( $main ) {
			/* translators: %s: content type, plural. */
			$actions[] = array( 'users', sprintf( __( 'Manage %s', 'w87-core' ), $main['name'] ), sprintf( __( 'Find, edit and organize your %s.', 'w87-core' ), strtolower( $main['name'] ) ), $main['list'] );
			/* translators: %s: content type, singular. */
			$actions[] = array( 'plus', sprintf( __( 'Add %s', 'w87-core' ), self::article( $main['singular'] ) ), sprintf( __( 'Create a new entry under %s.', 'w87-core' ), $main['name'] ), $main['add'] );
		}
		if ( $second ) {
			/* translators: %s: content type, singular. */
			$actions[] = array( 'check', sprintf( __( 'Add %s', 'w87-core' ), self::article( $second['singular'] ) ), sprintf( __( 'Publish a new entry under %s.', 'w87-core' ), $second['name'] ), $second['add'] );
		}
		$actions[] = array( 'layers', __( 'Manage Pages', 'w87-core' ), __( 'Find and update the pages of your website.', 'w87-core' ), admin_url( 'edit.php?post_type=page' ) );
		/* translators: %s: page builder name. */
		$actions[] = array( 'home', __( 'Edit Homepage', 'w87-core' ), sprintf( __( 'Open the homepage safely in %s.', 'w87-core' ), $builder['label'] ), self::edit_url( $front ) );
		$actions[] = array( 'image', __( 'Media Library', 'w87-core' ), __( 'Upload and organize logos, images and files.', 'w87-core' ), admin_url( 'upload.php' ) );

		$where = $main ? sprintf(
			/* translators: 1: main content type, 2: page builder. */
			__( '%1$s are managed under %1$s. Designed pages open in %2$s.', 'w87-core' ),
			$main['name'],
			$builder['label']
		) : sprintf(
			/* translators: %s: page builder. */
			__( 'Posts are managed under Posts. Designed pages open in %s.', 'w87-core' ),
			$builder['label']
		);
		$editor = array(
			'viza'      => __( 'For a designed page, click "Edit in Viza." Do not replace its layout in the standard WordPress editor.', 'w87-core' ),
			'elementor' => __( 'For a designed page, click "Edit with Elementor." Do not replace its layout in the standard WordPress editor.', 'w87-core' ),
			'blocks'    => __( 'Open the page in the WordPress editor and change only the block you need.', 'w87-core' ),
		);
		$guide = array(
			array( __( 'Choose the correct content area', 'w87-core' ), $where, __( 'Start', 'w87-core' ) ),
			array( __( 'Open the correct editor', 'w87-core' ), $editor[ $builder['key'] ], __( 'Edit', 'w87-core' ) ),
			array( __( 'Make one focused change', 'w87-core' ), __( 'Edit the text, image, entry, or category you need. Preserve established spacing, fonts, and colors.', 'w87-core' ), __( 'Review', 'w87-core' ) ),
			array( __( 'Preview, then update', 'w87-core' ), __( 'Review desktop, tablet, and mobile views. Confirm links, spelling, image quality, and alignment before updating.', 'w87-core' ), __( 'Publish', 'w87-core' ) ),
		);

		$overview = array(
			'0' === (string) get_option( 'blog_public', '1' )
				? array( __( 'Website status', 'w87-core' ), __( 'Hidden from search', 'w87-core' ), 'warn', admin_url( 'options-reading.php' ) )
				: array( __( 'Website status', 'w87-core' ), __( 'Online', 'w87-core' ), 'good', home_url( '/' ) ),
		);
		foreach ( array( $main, $second ) as $type ) {
			if ( $type ) {
				/* translators: %s: content type, plural, lower case. */
				$overview[] = array( sprintf( __( 'Published %s', 'w87-core' ), strtolower( $type['name'] ) ), (string) $type['count'], 'count', $type['list'] );
			}
		}
		$overview[] = array( __( 'Page builder', 'w87-core' ), $builder['label'], 'info', '' );
		$backup     = self::backup();
		$overview[] = array( __( 'Backup', 'w87-core' ), $backup['label'], $backup['tone'], $backup['url'] );

		$tip = array(
			'title' => '' !== $settings['tip_title'] ? $settings['tip_title'] : ( $main ? sprintf( /* translators: %s: content type. */ __( 'Before editing %s', 'w87-core' ), $main['name'] ) : '' ),
			'text'  => '' !== $settings['tip_text'] ? $settings['tip_text'] : __( 'Use a transparent, tightly cropped logo or image. Add meaningful alt text, and file each entry under the right category.', 'w87-core' ),
			'label' => $main ? sprintf( /* translators: %s: content type. */ __( 'Manage %s', 'w87-core' ), $main['name'] ) : __( 'Manage Pages', 'w87-core' ),
			'url'   => $main ? $main['list'] : admin_url( 'edit.php?post_type=page' ),
		);

		$data = array(
			'settings' => $settings,
			'site'     => (string) get_bloginfo( 'name' ),
			'tagline'  => '' !== $settings['tagline'] ? $settings['tagline'] : (string) get_bloginfo( 'description' ),
			'logo'     => self::logo( $brands ),
			'button'   => array( $main ? sprintf( /* translators: %s: content type. */ __( 'Manage %s', 'w87-core' ), $main['name'] ) : __( 'Manage Pages', 'w87-core' ), $main ? $main['list'] : admin_url( 'edit.php?post_type=page' ) ),
			'actions'  => array_slice( $actions, 0, 6 ),
			'all'      => admin_url( 'edit.php?post_type=page' ),
			'guide'    => $guide,
			'overview' => $overview,
			'tip'      => $tip,
		);
		/**
		 * Filters what the Guided client Command Center shows.
		 *
		 * @param array $data Banner, actions, guide, overview and tip.
		 */
		return (array) apply_filters( 'w87_core_client_center', $data );
	}

	/**
	 * "a Client", "an Event".
	 *
	 * @param string $word Singular noun.
	 * @return string
	 */
	public static function article( $word ) {
		return ( preg_match( '/^[aeiou]/i', $word ) ? __( 'an', 'w87-core' ) : __( 'a', 'w87-core' ) ) . ' ' . $word;
	}
}
