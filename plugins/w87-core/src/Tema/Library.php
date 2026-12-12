<?php
/**
 * W87 Tema library: reads the W87 Tema theme's own files (patterns,
 * templates, template parts and site kits). It works whether or not Tema is
 * the active theme, so Core can show and preview Tema before activation.
 * Nothing here writes anything.
 *
 * @package W87Core
 */

namespace W87\Core\Tema;

defined( 'ABSPATH' ) || exit;

/**
 * Tema theme files.
 */
class Library {

	/**
	 * Theme folder name.
	 */
	const THEME = 'w87-tema';

	/**
	 * Child theme folder name. When installed, Tema runs through it so that
	 * per-site code and CSS survive theme updates.
	 */
	const CHILD = 'w87-tema-child';

	/**
	 * The stylesheet Tema runs as on this site: the child theme when it is
	 * installed, otherwise W87 Tema itself.
	 *
	 * @return string
	 */
	public static function site_theme() {
		$child = wp_get_theme( self::CHILD );
		return self::pick_site_theme( $child->exists() ? (string) $child->get_template() : '' );
	}

	/**
	 * The child only counts when it really is a child of W87 Tema. Pure.
	 *
	 * @param string $child_parent The installed child's parent folder, or ''.
	 * @return string
	 */
	public static function pick_site_theme( $child_parent ) {
		return self::THEME === $child_parent ? self::CHILD : self::THEME;
	}

	/**
	 * Whether W87 Tema (or its child) is the active theme.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return self::THEME === get_template();
	}

	/**
	 * Pattern categories that make a pattern a Global Section.
	 */
	const GLOBAL_CATEGORY = 'w87-tema-global';

	/**
	 * Absolute theme folder with a trailing slash, or '' when Tema is not installed.
	 *
	 * @return string
	 */
	public static function dir() {
		$theme = wp_get_theme( self::THEME );
		return $theme->exists() ? trailingslashit( $theme->get_stylesheet_directory() ) : '';
	}

	/**
	 * Theme status for the Overview card.
	 *
	 * @return array{installed:bool,active:bool,version:string,name:string}
	 */
	public static function status() {
		$theme = wp_get_theme( self::THEME );
		return array(
			'installed' => $theme->exists(),
			'active'    => $theme->exists() && self::is_active(),
			'child'     => self::CHILD === self::site_theme(),
			'version'   => $theme->exists() ? (string) $theme->get( 'Version' ) : '',
			'name'      => $theme->exists() ? (string) $theme->get( 'Name' ) : 'W87 Tema',
		);
	}

	/**
	 * Header fields of a pattern file. Pure apart from reading the file.
	 *
	 * @param string $file Pattern PHP file.
	 * @return array{slug:string,title:string,categories:string[],description:string,keywords:string[],inserter:bool,file:string}|null
	 */
	public static function pattern_header( $file ) {
		$h = get_file_data(
			$file,
			array(
				'title'       => 'Title',
				'slug'        => 'Slug',
				'categories'  => 'Categories',
				'description' => 'Description',
				'keywords'    => 'Keywords',
				'inserter'    => 'Inserter',
				'blocktypes'  => 'Block Types',
			)
		);
		return self::clean_header( $h, $file );
	}

	/**
	 * Clean pattern header fields. Pure.
	 *
	 * @param array  $h    Raw header fields.
	 * @param string $file File path.
	 * @return array|null Null when the pattern has no slug or title.
	 */
	public static function clean_header( array $h, $file ) {
		$slug  = isset( $h['slug'] ) ? trim( (string) $h['slug'] ) : '';
		$title = isset( $h['title'] ) ? trim( (string) $h['title'] ) : '';
		if ( '' === $slug || '' === $title || ! preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $slug ) ) {
			return null;
		}
		$list = static function ( $value ) {
			return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ) ) );
		};
		return array(
			'slug'        => $slug,
			'title'       => $title,
			'categories'  => $list( isset( $h['categories'] ) ? $h['categories'] : '' ),
			'description' => isset( $h['description'] ) ? trim( (string) $h['description'] ) : '',
			'keywords'    => $list( isset( $h['keywords'] ) ? $h['keywords'] : '' ),
			'blocktypes'  => $list( isset( $h['blocktypes'] ) ? $h['blocktypes'] : '' ),
			'inserter'    => ! in_array( strtolower( trim( isset( $h['inserter'] ) ? (string) $h['inserter'] : '' ) ), array( 'no', 'false' ), true ),
			'file'        => $file,
		);
	}

	/**
	 * Every Tema pattern, sorted by title.
	 *
	 * @return array<string,array> Keyed by slug.
	 */
	public static function patterns() {
		$dir = self::dir();
		$out = array();
		if ( '' === $dir ) {
			return $out;
		}
		foreach ( (array) glob( $dir . 'patterns/*.php' ) as $file ) {
			$p = self::pattern_header( $file );
			if ( $p ) {
				$out[ $p['slug'] ] = $p;
			}
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				return strcasecmp( $a['title'], $b['title'] );
			}
		);
		return $out;
	}

	/**
	 * Patterns split into sections and global sections. Pure.
	 *
	 * @param array $patterns From patterns().
	 * @param bool  $want     True for global sections.
	 * @return array
	 */
	public static function filter_global( array $patterns, $want ) {
		return array_filter(
			$patterns,
			static function ( $p ) use ( $want ) {
				return in_array( self::GLOBAL_CATEGORY, $p['categories'], true ) === $want;
			}
		);
	}

	/**
	 * The block markup of a pattern (runs its PHP, as WordPress does).
	 *
	 * @param string $slug Pattern slug.
	 * @return string
	 */
	public static function pattern_content( $slug ) {
		$all = self::patterns();
		if ( ! isset( $all[ $slug ] ) ) {
			return '';
		}
		ob_start();
		include $all[ $slug ]['file'];
		return (string) ob_get_clean();
	}

	/**
	 * Templates and template parts shipped by Tema, with their titles.
	 *
	 * @param string $kind 'templates' or 'parts'.
	 * @return array<string,string> slug => title.
	 */
	public static function files( $kind ) {
		$dir = self::dir();
		if ( '' === $dir || ! in_array( $kind, array( 'templates', 'parts' ), true ) ) {
			return array();
		}
		$titles = self::template_titles();
		$out    = array();
		foreach ( (array) glob( $dir . $kind . '/*.html' ) as $file ) {
			$slug         = basename( $file, '.html' );
			$out[ $slug ] = isset( $titles[ $slug ] ) ? $titles[ $slug ] : ucwords( str_replace( '-', ' ', $slug ) );
		}
		return $out;
	}

	/**
	 * Plain names for template slugs. Pure.
	 *
	 * @return array<string,string>
	 */
	public static function template_titles() {
		return array(
			'index'       => __( 'Fallback (index)', 'w87-core' ),
			'home'        => __( 'Blog / Insights', 'w87-core' ),
			'front-page'  => __( 'Home', 'w87-core' ),
			'page'        => __( 'Page', 'w87-core' ),
			'page-canvas' => __( 'Canvas page (kit pages)', 'w87-core' ),
			'page-legal'  => __( 'Legal page', 'w87-core' ),
			'single'      => __( 'Single post', 'w87-core' ),
			'archive'     => __( 'Archive', 'w87-core' ),
			'search'      => __( 'Search results', 'w87-core' ),
			'404'         => __( 'Page not found (404)', 'w87-core' ),
			'header'      => __( 'Header', 'w87-core' ),
			'footer'      => __( 'Footer', 'w87-core' ),
		);
	}

	/**
	 * Site kits from kits/<slug>/kit.json that this site may use. A kit
	 * whose manifest lists "sites" exists only on those addresses.
	 *
	 * @return array<string,array> Keyed by kit slug.
	 */
	public static function kits() {
		$host = \W87\Core\Reporting\Hub::host( home_url() );
		$dir  = self::dir();
		$out  = array();
		if ( '' === $dir ) {
			return $out;
		}
		foreach ( (array) glob( $dir . 'kits/*/kit.json' ) as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
			$kit = self::clean_kit( json_decode( (string) file_get_contents( $file ), true ), basename( dirname( $file ) ) );
			if ( $kit && self::kit_allowed( $kit, $host ) ) {
				$kit['dir']          = trailingslashit( dirname( $file ) );
				$kit['parts']        = array_values(
					array_filter(
						Sections::KIT_AREAS,
						static function ( $area ) use ( $kit ) {
							return is_readable( $kit['dir'] . $area . '.html' );
						}
					)
				);
				$out[ $kit['slug'] ] = $kit;
			}
		}
		return $out;
	}

	/**
	 * Whether a kit may be used on a site. Kits without a "sites" list are
	 * for every site. Pure.
	 *
	 * @param array  $kit  Cleaned kit.
	 * @param string $host Site host, lower case, without "www.".
	 * @return bool
	 */
	public static function kit_allowed( array $kit, $host ) {
		return empty( $kit['sites'] ) || in_array( strtolower( preg_replace( '/^www\./i', '', (string) $host ) ), $kit['sites'], true );
	}

	/**
	 * Hosts from a kit's "sites" list: lower case, without "www.". Pure.
	 *
	 * @param mixed $raw Manifest value.
	 * @return string[]
	 */
	public static function clean_sites( $raw ) {
		$out = array();
		foreach ( is_array( $raw ) ? array_slice( $raw, 0, 20 ) : array() as $site ) {
			$site = strtolower( trim( (string) ( is_scalar( $site ) ? $site : '' ) ) );
			$site = preg_replace( '#^https?://#', '', $site );
			$site = preg_replace( '/^www\./', '', (string) strtok( $site, '/' ) );
			if ( preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $site ) ) {
				$out[] = $site;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * A clean kit manifest. Pure.
	 *
	 * @param mixed  $raw  Decoded kit.json.
	 * @param string $slug Folder name.
	 * @return array|null
	 */
	public static function clean_kit( $raw, $slug ) {
		if ( ! is_array( $raw ) || empty( $raw['name'] ) || ! preg_match( '/^[a-z0-9-]+$/', (string) $slug ) ) {
			return null;
		}
		$text  = static function ( $v, $max = 200 ) {
			return is_scalar( $v ) ? mb_substr( trim( wp_strip_all_tags( (string) $v ) ), 0, $max ) : '';
		};
		$pages = array();
		if ( isset( $raw['pages'] ) && is_array( $raw['pages'] ) ) {
			foreach ( $raw['pages'] as $page ) {
				if ( ! is_array( $page ) || empty( $page['title'] ) || empty( $page['slug'] ) ) {
					continue;
				}
				$patterns = array();
				foreach ( isset( $page['patterns'] ) && is_array( $page['patterns'] ) ? $page['patterns'] : array() as $p ) {
					if ( is_string( $p ) && preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $p ) ) {
						$patterns[] = $p;
					}
				}
				$pages[] = array(
					'file'     => isset( $page['file'] ) && preg_match( '/^[a-z0-9-]+\.html$/', (string) $page['file'] ) ? (string) $page['file'] : '',
					'title'    => $text( $page['title'], 80 ),
					'slug'     => sanitize_title( (string) $page['slug'] ),
					'front'    => ! empty( $page['front'] ),
					'template' => isset( $page['template'] ) && in_array( $page['template'], array( 'page-canvas', 'page', 'page-legal', 'page-blank' ), true ) ? $page['template'] : 'page-canvas',
					'patterns' => $patterns,
				);
			}
		}
		$images = array();
		if ( isset( $raw['images'] ) && is_array( $raw['images'] ) ) {
			foreach ( $raw['images'] as $img ) {
				if ( is_array( $img ) && ! empty( $img['file'] ) && preg_match( '/^[a-z0-9._-]+\.(webp|jpe?g|png|svg)$/i', (string) $img['file'] ) ) {
					$images[] = array(
						'file'    => (string) $img['file'],
						'source'  => $text( isset( $img['source'] ) ? $img['source'] : '', 120 ),
						'licence' => $text( isset( $img['licence'] ) ? $img['licence'] : '', 120 ),
					);
				}
			}
		}
		$features = array();
		foreach ( isset( $raw['features'] ) && is_array( $raw['features'] ) ? $raw['features'] : array() as $f ) {
			$f = $text( $f, 80 );
			if ( '' !== $f ) {
				$features[] = $f;
			}
		}
		$colors = array();
		foreach ( isset( $raw['colors'] ) && is_array( $raw['colors'] ) ? $raw['colors'] : array() as $role => $hex ) {
			if ( is_string( $role ) && preg_match( '/^[a-z]+$/', $role ) && is_string( $hex ) && preg_match( '/^#[0-9a-f]{6}$/i', $hex ) ) {
				$colors[ $role ] = strtolower( $hex );
			}
		}
		return array(
			'slug'        => (string) $slug,
			'name'        => $text( $raw['name'], 60 ),
			'industry'    => $text( isset( $raw['industry'] ) ? $raw['industry'] : '', 60 ),
			'tagline'     => $text( isset( $raw['tagline'] ) ? $raw['tagline'] : '', 120 ),
			'description' => $text( isset( $raw['description'] ) ? $raw['description'] : '', 400 ),
			'cover'       => isset( $raw['cover'] ) && preg_match( '/^[a-z0-9._-]+\.(webp|jpe?g|png|svg)$/i', (string) $raw['cover'] ) ? (string) $raw['cover'] : '',
			'features'    => $features,
			'pages'       => $pages,
			'images'      => $images,
			'colors'      => $colors,
			'menu'        => self::clean_menu( isset( $raw['menu'] ) ? $raw['menu'] : array(), $pages ),
			'backend'     => self::clean_backend( isset( $raw['backend'] ) ? $raw['backend'] : array() ),
			'sites'       => self::clean_sites( isset( $raw['sites'] ) ? $raw['sites'] : array() ),
		);
	}

	/**
	 * Kit menu: up to 8 kit pages, in order, with optional labels. Pure.
	 *
	 * @param mixed $raw   Manifest menu: [{page, label}].
	 * @param array $pages Cleaned kit pages.
	 * @return array<int,array{page:string,label:string}>
	 */
	public static function clean_menu( $raw, array $pages ) {
		$slugs = wp_list_pluck( $pages, 'slug' );
		$out   = array();
		foreach ( is_array( $raw ) ? array_slice( $raw, 0, 8 ) : array() as $item ) {
			$page = is_array( $item ) && isset( $item['page'] ) ? sanitize_title( (string) $item['page'] ) : '';
			if ( in_array( $page, $slugs, true ) ) {
				$out[] = array(
					'page'  => $page,
					'label' => isset( $item['label'] ) && is_scalar( $item['label'] ) ? mb_substr( trim( wp_strip_all_tags( (string) $item['label'] ) ), 0, 40 ) : '',
				);
			}
		}
		return $out;
	}

	/**
	 * Kit backend: post categories to create and the client Command Center to
	 * set up. The Command Center part is cleaned again by the profile schema
	 * when the kit is published. Pure.
	 *
	 * @param mixed $raw Manifest backend.
	 * @return array{categories:array,command_center:array}
	 */
	public static function clean_backend( $raw ) {
		$raw  = is_array( $raw ) ? $raw : array();
		$cats = array();
		foreach ( isset( $raw['categories'] ) && is_array( $raw['categories'] ) ? array_slice( $raw['categories'], 0, 5 ) : array() as $cat ) {
			if ( is_array( $cat ) && ! empty( $cat['name'] ) ) {
				$cats[] = array(
					'name' => mb_substr( trim( wp_strip_all_tags( (string) $cat['name'] ) ), 0, 60 ),
					'slug' => sanitize_title( isset( $cat['slug'] ) ? (string) $cat['slug'] : (string) $cat['name'] ),
				);
			}
		}
		$cc = isset( $raw['command_center'] ) && is_array( $raw['command_center'] ) ? $raw['command_center'] : array();
		return array(
			'categories'     => $cats,
			'command_center' => $cc,
		);
	}

	/**
	 * Block markup of one kit page: its own file, or its patterns in order.
	 *
	 * Kit page files use three placeholders, filled in here:
	 * {{img:file.webp}} a kit image, {{page:slug}} a link to another kit page
	 * and {{tema}} the theme folder URL.
	 *
	 * @param array         $kit    Kit from kits().
	 * @param array         $page   Page from the kit.
	 * @param callable|null $link   slug => URL for {{page:slug}}; default /slug/.
	 * @param callable|null $image  file => URL for {{img:file}}; default the theme copy.
	 * @return string
	 */
	public static function kit_page_content( array $kit, array $page, $link = null, $image = null ) {
		$html = '';
		if ( '' !== $page['file'] && is_readable( $kit['dir'] . 'pages/' . $page['file'] ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
			$html = (string) file_get_contents( $kit['dir'] . 'pages/' . $page['file'] );
		} else {
			foreach ( $page['patterns'] as $slug ) {
				$html .= self::pattern_content( $slug ) . "\n\n";
			}
		}
		$link  = is_callable( $link ) ? $link : static function ( $slug ) {
			return home_url( '/' . $slug . '/' );
		};
		$image = is_callable( $image ) ? $image : static function ( $file ) use ( $kit ) {
			return self::url( 'kits/' . $kit['slug'] . '/images/' . $file );
		};
		return self::email( self::fill( $html, $link, $image, untrailingslashit( self::url( '' ) ) ) );
	}

	/**
	 * Put the site's contact email (Tema > Theme Settings) in place of the
	 * kits' sample address. Without one the sample stays, to be replaced.
	 *
	 * @param string $html Markup.
	 * @return string
	 */
	public static function email( $html ) {
		$email = function_exists( 'w87_core' ) ? (string) w87_core()->profile()->value( 'site.email', '' ) : '';
		return self::swap_email( $html, $email );
	}

	/**
	 * Replace the sample address. Pure.
	 *
	 * @param string $html  Markup.
	 * @param string $email Email, or ''.
	 * @return string
	 */
	public static function swap_email( $html, $email ) {
		return '' === $email ? (string) $html : str_replace( 'hello@example.com', $email, (string) $html );
	}

	/**
	 * A kit's own header or footer, with its links filled, or '' when the kit
	 * uses the theme's.
	 *
	 * @param array         $kit  Kit from kits().
	 * @param string        $area header or footer.
	 * @param callable|null $link slug => URL.
	 * @param int           $menu Menu ID for the kit's navigation, or 0.
	 * @return string
	 */
	public static function kit_part( array $kit, $area, $link = null, $menu = 0 ) {
		if ( empty( $kit['parts'] ) || ! in_array( $area, $kit['parts'], true ) ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
		$html = str_replace( '{{site}}', esc_html( get_bloginfo( 'name' ) ), (string) file_get_contents( $kit['dir'] . $area . '.html' ) );
		// {{menu}} is the kit menu's navigation ID; without one the navigation block lists the pages itself.
		$html = $menu ? str_replace( '{{menu}}', (string) (int) $menu, $html ) : str_replace( '"ref":{{menu}},', '', $html );
		$link = is_callable( $link ) ? $link : static function ( $slug ) {
			return home_url( '/' . $slug . '/' );
		};
		return self::email(
			self::fill(
				$html,
				$link,
				static function () {
					return '';
				},
				untrailingslashit( self::url( '' ) )
			)
		);
	}

	/**
	 * Replace kit placeholders. Pure.
	 *
	 * @param string   $html  Markup.
	 * @param callable $link  slug => URL.
	 * @param callable $image file => URL.
	 * @param string   $tema  Theme URL.
	 * @return string
	 */
	public static function fill( $html, callable $link, callable $image, $tema ) {
		$html = str_replace( '{{tema}}', $tema, (string) $html );
		$html = preg_replace_callback(
			'/\{\{page:([a-z0-9-]*)\}\}/',
			static function ( $m ) use ( $link ) {
				return esc_url( call_user_func( $link, $m[1] ) );
			},
			$html
		);
		return (string) preg_replace_callback(
			'/\{\{img:([a-z0-9._-]+)\}\}/i',
			static function ( $m ) use ( $image ) {
				return esc_url( call_user_func( $image, $m[1] ) );
			},
			$html
		);
	}

	/**
	 * URL of a file inside the Tema theme (kit covers, images).
	 *
	 * @param string $path Path relative to the theme folder.
	 * @return string
	 */
	public static function url( $path ) {
		$theme = wp_get_theme( self::THEME );
		return $theme->exists() ? trailingslashit( $theme->get_stylesheet_directory_uri() ) . ltrim( $path, '/' ) : '';
	}
}
