<?php
/**
 * Client Command Center templates.
 *
 * "classic" is the original client view (W87 modules). "guided" is modelled on
 * the Command Center built for kollersearch.com (screen verified 7 December
 * 2026): a welcome banner with the brand logo, quick actions, a four-step safe
 * editing guide, a live overview and a tip.
 *
 * The choice and every per-client setting live in the site profile under
 * client.template and client.guided, so they export, import, preview and roll
 * back with the rest of the profile. Brand colours and logo come from Noto,
 * with the W87 defaults when a site has none.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Client Command Center templates.
 */
final class ClientCenter {

	const CLASSIC = 'classic';
	const GUIDED  = 'guided';
	const ACTION  = 'w87_core_client_center';

	/** Option used by Core 0.23.0 only; moved into the profile by a migration. */
	const LEGACY_OPTION = 'w87_core_client_center';

	/** Widgets of the guided template, in screen order, with their area. */
	const WIDGETS = array(
		'hero'     => 'top',
		'actions'  => 'top',
		'guide'    => 'main',
		'overview' => 'side',
		'tip'      => 'side',
	);

	/** Quick action types a client may configure. */
	const ACTION_TYPES = array( 'content-list', 'content-add', 'pages', 'home', 'media', 'link' );

	/** Icons a configured quick action may use. */
	const ICONS = array( 'users', 'plus', 'check', 'layers', 'home', 'image', 'page', 'post', 'calendar', 'folder', 'tag', 'pen', 'bell', 'list', 'file' );

	const TEXT_LIMITS = array(
		'eyebrow'   => 60,
		'title'     => 90,
		'intro'     => 280,
		'tagline'   => 80,
		'important' => 280,
		'tip_title' => 80,
		'tip_text'  => 280,
	);

	/**
	 * Registered templates, each with an explicit version. Templates from other
	 * plugins name a readable PHP file under "file".
	 *
	 * @return array<string,array{label:string,version:string,description:string,file:string}>
	 */
	public static function templates() {
		$builtin = array(
			self::CLASSIC => array(
				'label'       => __( 'Classic', 'w87-core' ),
				'version'     => '1.0.0',
				'description' => __( 'W87 modules and widgets.', 'w87-core' ),
				'file'        => 'command-center',
			),
			self::GUIDED  => array(
				'label'       => __( 'Guided', 'w87-core' ),
				'version'     => '1.0.0',
				'description' => __( 'Banner, quick actions, a safe editing guide and a live overview.', 'w87-core' ),
				'file'        => 'command-center-guided',
			),
		);
		/**
		 * Filters the client Command Center templates. Built-in templates cannot be replaced.
		 *
		 * @param array $templates id => label, version, description, file (an absolute .php path).
		 */
		$all = apply_filters( 'w87_core_client_templates', $builtin );
		$out = $builtin;
		if ( is_array( $all ) ) {
			foreach ( $all as $id => $def ) {
				$id = Profile\Schema::key( $id );
				if ( '' === $id || isset( $builtin[ $id ] ) || ! is_array( $def ) || empty( $def['file'] ) || empty( $def['version'] ) || ! is_readable( (string) $def['file'] ) ) {
					continue;
				}
				$out[ $id ] = array(
					'label'       => isset( $def['label'] ) ? (string) $def['label'] : $id,
					'version'     => (string) $def['version'],
					'description' => isset( $def['description'] ) ? (string) $def['description'] : '',
					'file'        => (string) $def['file'],
				);
			}
		}
		return $out;
	}

	/**
	 * Default wording for the guided template.
	 *
	 * @return array<string,string>
	 */
	public static function default_text() {
		return array(
			'eyebrow'   => __( 'Administrative dashboard', 'w87-core' ),
			'title'     => __( 'Welcome to your Command Center', 'w87-core' ),
			'intro'     => __( 'Manage routine website updates from one place. Use the quick actions, then follow the safe editing guide before publishing.', 'w87-core' ),
			'tagline'   => '',
			'important' => __( 'Do not delete sections, templates, themes, or plugins. If a layout looks wrong, exit without updating and contact the web administrator.', 'w87-core' ),
			'tip_title' => '',
			'tip_text'  => __( 'Use a transparent, tightly cropped logo or image. Add meaningful alt text, and file each entry under the right category.', 'w87-core' ),
		);
	}

	/**
	 * Empty guided settings, as stored in the profile. Pure.
	 *
	 * @return array
	 */
	public static function blank() {
		return array(
			'text'    => array_fill_keys( array_keys( self::TEXT_LIMITS ), '' ),
			'actions' => array(),
			'hidden'  => array(),
		);
	}

	/**
	 * Clean the profile's client.guided section. Pure.
	 *
	 * @param mixed    $raw      Raw section.
	 * @param string[] $warnings Warnings, appended to.
	 * @return array
	 */
	public static function sanitize( $raw, array &$warnings = array() ) {
		$out = self::blank();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		if ( isset( $raw['text'] ) && is_array( $raw['text'] ) ) {
			foreach ( self::TEXT_LIMITS as $key => $max ) {
				if ( isset( $raw['text'][ $key ] ) && is_scalar( $raw['text'][ $key ] ) ) {
					$out['text'][ $key ] = self::line( $raw['text'][ $key ], $max );
				}
			}
		}
		if ( isset( $raw['hidden'] ) && is_array( $raw['hidden'] ) ) {
			foreach ( $raw['hidden'] as $id ) {
				if ( is_string( $id ) && isset( self::WIDGETS[ $id ] ) ) {
					$out['hidden'][] = $id;
				}
			}
			$out['hidden'] = array_values( array_unique( $out['hidden'] ) );
		}
		if ( isset( $raw['actions'] ) && is_array( $raw['actions'] ) ) {
			if ( count( $raw['actions'] ) > 6 ) {
				$warnings[] = 'Only the first 6 quick actions are kept.';
			}
			foreach ( array_slice( array_values( $raw['actions'] ), 0, 6 ) as $i => $action ) {
				$clean = self::clean_action( $action );
				if ( null === $clean ) {
					$warnings[] = sprintf( 'Quick action %d is not valid and was ignored.', (int) $i + 1 );
					continue;
				}
				$out['actions'][] = $clean;
			}
		}
		return $out;
	}

	/**
	 * One configured quick action, or null. Links must be wp-admin paths, so a
	 * profile can never send a client to another site. Pure.
	 *
	 * @param mixed $raw Raw action.
	 * @return array|null
	 */
	public static function clean_action( $raw ) {
		if ( ! is_array( $raw ) || empty( $raw['type'] ) || ! in_array( $raw['type'], self::ACTION_TYPES, true ) ) {
			return null;
		}
		$out = array( 'type' => $raw['type'] );
		if ( in_array( $raw['type'], array( 'content-list', 'content-add' ), true ) ) {
			$type = isset( $raw['post_type'] ) && is_string( $raw['post_type'] ) ? strtolower( $raw['post_type'] ) : '';
			if ( ! preg_match( '/^[a-z0-9_\-]{1,20}$/', $type ) ) {
				return null;
			}
			$out['post_type'] = $type;
		}
		if ( 'link' === $raw['type'] ) {
			$path = isset( $raw['path'] ) && is_string( $raw['path'] ) ? trim( $raw['path'] ) : '';
			if ( ! preg_match( '#^[a-z0-9\-_]+\.php(\?[a-zA-Z0-9_\-=&%.]*)?$#', $path ) || empty( $raw['label'] ) ) {
				return null;
			}
			$cap         = isset( $raw['cap'] ) && is_string( $raw['cap'] ) ? strtolower( $raw['cap'] ) : '';
			$out['path'] = $path;
			$out['cap']  = preg_match( '/^[a-z0-9_]{1,60}$/', $cap ) ? $cap : 'edit_posts';
		}
		foreach ( array(
			'label' => 40,
			'text'  => 120,
		) as $key => $max ) {
			if ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && '' !== trim( (string) $raw[ $key ] ) ) {
				$out[ $key ] = self::line( $raw[ $key ], $max );
			}
		}
		if ( isset( $raw['icon'] ) && in_array( $raw['icon'], self::ICONS, true ) ) {
			$out['icon'] = $raw['icon'];
		}
		return $out;
	}

	/**
	 * One plain line. Pure.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Length.
	 * @return string
	 */
	private static function line( $value, $max ) {
		$value = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $value ) ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * The template id chosen in a profile, falling back to Classic. Pure.
	 *
	 * @param array    $profile Profile.
	 * @param string[] $known   Known template ids.
	 * @return string
	 */
	public static function chosen( array $profile, array $known ) {
		$id = isset( $profile['client']['template'] ) ? (string) $profile['client']['template'] : '';
		return in_array( $id, $known, true ) ? $id : self::CLASSIC;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'save' ) );
	}

	/**
	 * Save the Client Command Center card on Settings > General. Goes through a
	 * profile import, so the previous profile is kept as the restore checkpoint.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot change these settings.', 'w87-core' ), 403 );
		}
		check_admin_referer( self::ACTION );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned by the profile schema.
		$raw     = isset( $_POST['w87_cc'] ) && is_array( $_POST['w87_cc'] ) ? wp_unslash( (array) $_POST['w87_cc'] ) : array();
		$plugin  = Plugin::instance();
		$profile = $plugin->profile()->get();
		$guided  = self::sanitize( isset( $profile['client']['guided'] ) ? $profile['client']['guided'] : array() );

		$profile['client']['template'] = isset( $raw['template'] ) && is_string( $raw['template'] ) ? $raw['template'] : self::CLASSIC;
		foreach ( array_keys( self::TEXT_LIMITS ) as $key ) {
			$guided['text'][ $key ] = isset( $raw['text'][ $key ] ) && is_scalar( $raw['text'][ $key ] ) ? (string) $raw['text'][ $key ] : '';
		}
		$guided['hidden']            = isset( $raw['hidden'] ) && is_array( $raw['hidden'] ) ? array_values( $raw['hidden'] ) : array();
		$profile['client']['guided'] = $guided;

		$result = $plugin->profile()->import( (string) wp_json_encode( Profile\Profile::envelope( $profile, W87_CORE_VERSION, time() ) ) );
		wp_safe_redirect( add_query_arg( 'w87_notice', ! empty( $result['ok'] ) ? 'cc-saved' : 'cc-failed', admin_url( 'admin.php?page=' . Admin\SettingsPage::SLUG ) ) );
		exit;
	}

	/**
	 * Move Core 0.23.0's option into the profile. Leaves the old option in
	 * place, as migrations never delete data. Safe to run again.
	 *
	 * @return bool
	 */
	public static function migrate_legacy() {
		$old = get_option( self::LEGACY_OPTION, null );
		if ( ! is_array( $old ) ) {
			return true;
		}
		// Migrations run before Core's services are built, so open the profile directly.
		$store   = new Profile\Profile();
		$profile = $store->get();
		if ( empty( $profile['client']['template'] ) ) {
			$profile['client']['template'] = isset( $old['layout'] ) && self::GUIDED === $old['layout'] ? self::GUIDED : self::CLASSIC;
		}
		$current = self::sanitize( isset( $profile['client']['guided'] ) ? $profile['client']['guided'] : array() );
		if ( self::blank() === $current ) {
			$guided = self::blank();
			foreach ( array_keys( self::TEXT_LIMITS ) as $key ) {
				if ( isset( $old[ $key ] ) && is_scalar( $old[ $key ] ) ) {
					$guided['text'][ $key ] = (string) $old[ $key ];
				}
			}
			$profile['client']['guided'] = $guided;
		}
		$store->save( $profile );
		return true;
	}

	/**
	 * The chosen template for this site.
	 *
	 * @param Profile\Profile $profile Profile.
	 * @return array{id:string,label:string,version:string,description:string,file:string}
	 */
	public static function active( Profile\Profile $profile ) {
		$templates = self::templates();
		$id        = self::chosen( $profile->get(), array_keys( $templates ) );
		return array_merge( array( 'id' => $id ), $templates[ $id ] );
	}

	/**
	 * Whether the client view uses the guided template.
	 *
	 * @param Profile\Profile $profile Profile.
	 * @return bool
	 */
	public static function guided( Profile\Profile $profile ) {
		$active = self::active( $profile );
		return self::GUIDED === $active['id'];
	}

	/**
	 * The page builder this site edits pages with.
	 *
	 * @return array{key:string,label:string}
	 */
	public static function builder() {
		if ( defined( 'W87_VIZA_VERSION' ) ) {
			return array(
				'key'   => 'viza',
				'label' => 'Viza',
			);
		}
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			return array(
				'key'   => 'elementor',
				'label' => 'Elementor',
			);
		}
		return array(
			'key'   => 'blocks',
			'label' => __( 'Block editor', 'w87-core' ),
		);
	}

	/**
	 * Where to edit one page with the site's builder.
	 *
	 * @param int $post_id Page ID.
	 * @return string
	 */
	public static function edit_url( $post_id ) {
		$post_id = (int) $post_id;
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
	 * One content type as the template needs it, or null when it is not
	 * registered, not shown in the admin, or this user cannot edit it.
	 *
	 * @param string $name Post type.
	 * @return array|null
	 */
	public static function content_type( $name ) {
		$type = get_post_type_object( $name );
		if ( ! $type || ! $type->show_ui || ! current_user_can( $type->cap->edit_posts ) ) {
			return null;
		}
		$counts = wp_count_posts( $type->name );
		$query  = 'post' === $type->name ? '' : '?post_type=' . $type->name;
		return array(
			'type'     => $type->name,
			'name'     => (string) $type->labels->name,
			'singular' => (string) $type->labels->singular_name,
			'count'    => isset( $counts->publish ) ? (int) $counts->publish : 0,
			'list'     => admin_url( 'edit.php' . $query ),
			'add'      => admin_url( 'post-new.php' . $query ),
			'can_add'  => current_user_can( $type->cap->create_posts ),
		);
	}

	/**
	 * The site's own content types this user can edit, most-used first, Posts last.
	 *
	 * @return array[]
	 */
	public static function content_types() {
		$out  = array();
		$skip = array( 'page', 'attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_font_family', 'wp_font_face', 'wp_global_styles' );
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
			if ( in_array( $type->name, $skip, true ) || ( 'post' !== $type->name && ( ! $type->public || 0 === strpos( $type->name, 'ws_' ) || 0 === strpos( $type->name, 'w87' ) ) ) ) {
				continue;
			}
			$row = self::content_type( $type->name );
			if ( $row ) {
				$out[] = $row;
			}
		}
		usort( $out, array( __CLASS__, 'compare_types' ) );
		return $out;
	}

	/**
	 * Sort order for content types: custom types by count, Posts last. Pure.
	 *
	 * @param array $a Type.
	 * @param array $b Type.
	 * @return int
	 */
	public static function compare_types( $a, $b ) {
		if ( 'post' === $a['type'] xor 'post' === $b['type'] ) {
			return 'post' === $a['type'] ? 1 : -1;
		}
		return $b['count'] - $a['count'];
	}

	/**
	 * The quick actions a site gets when its profile configures none. Pure.
	 *
	 * @param array[] $types Content types, already sorted.
	 * @return array[]
	 */
	public static function default_actions( array $types ) {
		$out = array();
		if ( isset( $types[0] ) ) {
			$out[] = array(
				'type'      => 'content-list',
				'post_type' => $types[0]['type'],
			);
			$out[] = array(
				'type'      => 'content-add',
				'post_type' => $types[0]['type'],
			);
		}
		if ( isset( $types[1] ) ) {
			$out[] = array(
				'type'      => 'content-add',
				'post_type' => $types[1]['type'],
				'icon'      => 'check',
			);
		}
		$out[] = array( 'type' => 'pages' );
		$out[] = array( 'type' => 'home' );
		$out[] = array( 'type' => 'media' );
		return $out;
	}

	/**
	 * Turn actions into cards this user may open. An action whose content type
	 * or homepage is missing, or that this user cannot use, is left out and
	 * counted, so the screen never links to a page the user would be refused.
	 *
	 * @param array[] $actions Configured actions.
	 * @param array   $builder Page builder.
	 * @return array{0:array[],1:array{missing:int,denied:int}} Cards and skipped counts.
	 */
	public static function resolve_actions( array $actions, array $builder ) {
		$cards   = array();
		$skipped = array(
			'missing' => 0,
			'denied'  => 0,
		);
		foreach ( $actions as $action ) {
			$card   = null;
			$denied = false;
			switch ( $action['type'] ) {
				case 'content-list':
				case 'content-add':
					if ( ! get_post_type_object( $action['post_type'] ) ) {
						++$skipped['missing'];
						break;
					}
					$row = self::content_type( $action['post_type'] );
					if ( ! $row || ( 'content-add' === $action['type'] && ! $row['can_add'] ) ) {
						$denied = true;
						break;
					}
					$card = 'content-list' === $action['type']
						/* translators: %s: content type, plural. */
						? array( 'users', sprintf( __( 'Manage %s', 'w87-core' ), $row['name'] ), sprintf( __( 'Find, edit and organize your %s.', 'w87-core' ), strtolower( $row['name'] ) ), $row['list'] )
						/* translators: %s: content type, singular, with "a" or "an". */
						: array( 'plus', sprintf( __( 'Add %s', 'w87-core' ), self::article( $row['singular'] ) ), sprintf( __( 'Create a new entry under %s.', 'w87-core' ), $row['name'] ), $row['add'] );
					break;
				case 'pages':
					$denied = ! current_user_can( 'edit_pages' );
					$card   = $denied ? null : array( 'layers', __( 'Manage Pages', 'w87-core' ), __( 'Find and update the pages of your website.', 'w87-core' ), admin_url( 'edit.php?post_type=page' ) );
					break;
				case 'home':
					$front = (int) get_option( 'page_on_front' );
					if ( ! $front || 'page' !== get_option( 'show_on_front' ) ) {
						++$skipped['missing'];
						break;
					}
					$denied = ! current_user_can( 'edit_page', $front );
					/* translators: %s: page builder. */
					$card = $denied ? null : array( 'home', __( 'Edit Homepage', 'w87-core' ), sprintf( __( 'Open the homepage safely in %s.', 'w87-core' ), $builder['label'] ), self::edit_url( $front ) );
					break;
				case 'media':
					$denied = ! current_user_can( 'upload_files' );
					$card   = $denied ? null : array( 'image', __( 'Media Library', 'w87-core' ), __( 'Upload and organize logos, images and files.', 'w87-core' ), admin_url( 'upload.php' ) );
					break;
				case 'link':
					$denied = ! current_user_can( $action['cap'] );
					$card   = $denied ? null : array( 'page', $action['label'], isset( $action['text'] ) ? $action['text'] : '', admin_url( $action['path'] ) );
					break;
			}
			if ( $denied ) {
				++$skipped['denied'];
			}
			if ( $card ) {
				foreach ( array(
					0 => 'icon',
					1 => 'label',
					2 => 'text',
				) as $slot => $key ) {
					if ( isset( $action[ $key ] ) ) {
						$card[ $slot ] = $action[ $key ];
					}
				}
				$cards[] = $card;
			}
		}
		return array( $cards, $skipped );
	}

	/**
	 * The brand logo for a dark banner: the Noto "dark" logo, then primary,
	 * then mark, then the site icon. '' shows the site name instead.
	 *
	 * @param Noto\Brands|null $brands Brands.
	 * @return string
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
	 * Backup status from Forj. Links only for people who may open Forj.
	 *
	 * @return array{label:string,tone:string,url:string}
	 */
	public static function backup() {
		if ( ! class_exists( 'W87_Forj_Store' ) ) {
			return array(
				'label' => __( 'Not set up', 'w87-core' ),
				'tone'  => 'warn',
				'url'   => '',
			);
		}
		$url     = current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=w87-core-forj-site-backups' ) : '';
		$backups = \W87_Forj_Store::packages( 'backup' );
		if ( empty( $backups ) ) {
			return array(
				'label' => __( 'None yet', 'w87-core' ),
				'tone'  => 'warn',
				'url'   => $url,
			);
		}
		$time = strtotime( $backups[0]['created'] . ' UTC' );
		/* translators: %s: how long ago, such as "2 days". */
		$label = $time ? sprintf( __( '%s ago', 'w87-core' ), human_time_diff( $time ) ) : __( 'Saved', 'w87-core' );
		return array(
			'label' => $label,
			'tone'  => $time && time() - $time > 14 * DAY_IN_SECONDS ? 'warn' : 'good',
			'url'   => $url,
		);
	}

	/**
	 * Everything the guided template shows, for the current user.
	 *
	 * @param Profile\Profile  $profile Profile.
	 * @param Noto\Brands|null $brands  Brands.
	 * @return array<string,mixed>
	 */
	public static function data( Profile\Profile $profile, $brands = null ) {
		$p      = $profile->get();
		$guided = self::sanitize( isset( $p['client']['guided'] ) ? $p['client']['guided'] : array() );
		$text   = self::default_text();
		foreach ( $guided['text'] as $key => $value ) {
			if ( '' !== $value ) {
				$text[ $key ] = $value;
			}
		}
		$builder = self::builder();
		$types   = self::content_types();
		$main    = isset( $types[0] ) ? $types[0] : null;
		$second  = isset( $types[1] ) ? $types[1] : null;
		$actions = ! empty( $guided['actions'] ) ? $guided['actions'] : self::default_actions( $types );

		list( $cards, $skipped ) = self::resolve_actions( $actions, $builder );

		$where = $main
			/* translators: 1: main content type, 2: page builder. */
			? sprintf( __( '%1$s are managed under %1$s. Designed pages open in %2$s.', 'w87-core' ), $main['name'], $builder['label'] )
			/* translators: %s: page builder. */
			: sprintf( __( 'Posts are managed under Posts. Designed pages open in %s.', 'w87-core' ), $builder['label'] );
		$editor = array(
			'viza'      => __( 'For a designed page, click "Edit in Viza." Do not replace its layout in the standard WordPress editor.', 'w87-core' ),
			'elementor' => __( 'For a designed page, click "Edit with Elementor." Do not replace its layout in the standard WordPress editor.', 'w87-core' ),
			'blocks'    => __( 'Open the page in the WordPress editor and change only the block you need.', 'w87-core' ),
		);

		$overview = array(
			'0' === (string) get_option( 'blog_public', '1' )
				? array( __( 'Website status', 'w87-core' ), __( 'Hidden from search', 'w87-core' ), 'warn', current_user_can( 'manage_options' ) ? admin_url( 'options-reading.php' ) : '' )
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

		$button = null;
		if ( $main ) {
			/* translators: %s: content type. */
			$button = array( sprintf( __( 'Manage %s', 'w87-core' ), $main['name'] ), $main['list'] );
		} elseif ( current_user_can( 'edit_pages' ) ) {
			$button = array( __( 'Manage Pages', 'w87-core' ), admin_url( 'edit.php?post_type=page' ) );
		}

		$data = array(
			'template' => self::active( $profile ),
			'text'     => $text,
			'hidden'   => $guided['hidden'],
			'site'     => (string) get_bloginfo( 'name' ),
			'tagline'  => '' !== $text['tagline'] ? $text['tagline'] : (string) get_bloginfo( 'description' ),
			'logo'     => self::logo( $brands ),
			'button'   => $button,
			'actions'  => array_slice( $cards, 0, 6 ),
			'skipped'  => $skipped,
			'all'      => current_user_can( 'edit_pages' ) ? admin_url( 'edit.php?post_type=page' ) : '',
			'guide'    => array(
				array( __( 'Choose the correct content area', 'w87-core' ), $where, __( 'Start', 'w87-core' ) ),
				array( __( 'Open the correct editor', 'w87-core' ), $editor[ $builder['key'] ], __( 'Edit', 'w87-core' ) ),
				array( __( 'Make one focused change', 'w87-core' ), __( 'Edit the text, image, entry, or category you need. Preserve established spacing, fonts, and colors.', 'w87-core' ), __( 'Review', 'w87-core' ) ),
				array( __( 'Preview, then update', 'w87-core' ), __( 'Review desktop, tablet, and mobile views. Confirm links, spelling, image quality, and alignment before updating.', 'w87-core' ), __( 'Publish', 'w87-core' ) ),
			),
			'overview' => $overview,
			'tip'      => $main ? array(
				/* translators: %s: content type. */
				'title' => '' !== $text['tip_title'] ? $text['tip_title'] : sprintf( __( 'Before editing %s', 'w87-core' ), $main['name'] ),
				'text'  => $text['tip_text'],
				/* translators: %s: content type. */
				'label' => sprintf( __( 'Manage %s', 'w87-core' ), $main['name'] ),
				'url'   => $main['list'],
			) : null,
		);
		/**
		 * Filters what the guided client Command Center shows.
		 *
		 * @param array $data Banner, actions, guide, overview and tip.
		 */
		return (array) apply_filters( 'w87_core_client_center', $data );
	}

	/**
	 * "a Client", "an Event". Pure.
	 *
	 * @param string $word Singular noun.
	 * @return string
	 */
	public static function article( $word ) {
		return ( preg_match( '/^[aeiou]/i', $word ) ? __( 'an', 'w87-core' ) : __( 'a', 'w87-core' ) ) . ' ' . $word;
	}
}
