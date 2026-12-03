<?php
/**
 * W87 Tema Universal Preview. One engine behind every Preview button: kits,
 * kit pages, templates, patterns, global sections, header, footer, and
 * unsaved theme settings or branding.
 *
 * A preview is a short-lived, signed link for one administrator. On that
 * request only, the site switches to Tema (filters, never switch_theme), shows
 * the chosen piece and applies the draft settings. Nothing is saved, visitors
 * never see it and search engines are told not to index it.
 *
 * @package W87Core
 */

namespace W87\Core\Tema;

defined( 'ABSPATH' ) || exit;

/**
 * Universal Preview.
 */
class Preview {

	const QUERY  = 'w87_tema_preview';
	const PREFIX = 'w87_tema_pv_';
	const TTL    = 1800;
	const TYPES  = array( 'site', 'kit', 'template', 'pattern', 'part' );

	/**
	 * The active preview for this request, or null.
	 *
	 * @var array|null
	 */
	private $active = null;

	/**
	 * The running preview, for the canvas template.
	 *
	 * @var Preview|null
	 */
	public static $current = null;

	/**
	 * Register hooks. Runs before the theme loads, so the switch applies to
	 * the whole request.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'setup_theme', array( $this, 'maybe_start' ), 1 );
		add_action( 'wp_ajax_w87_tema_preview', array( $this, 'ajax' ) );
	}

	/**
	 * A clean preview request. Pure.
	 *
	 * @param array $raw Raw request (type, id, page, look, settings, colors).
	 * @return array|null
	 */
	public static function clean( array $raw ) {
		$type = isset( $raw['type'] ) && in_array( $raw['type'], self::TYPES, true ) ? $raw['type'] : '';
		$id   = isset( $raw['id'] ) && is_string( $raw['id'] ) ? $raw['id'] : '';
		if ( '' === $type || ( 'site' !== $type && ! preg_match( '#^[a-z0-9-]+(/[a-z0-9-]+)?$#', $id ) ) ) {
			return null;
		}
		$colors = array();
		if ( isset( $raw['colors'] ) && is_array( $raw['colors'] ) ) {
			foreach ( $raw['colors'] as $slug => $hex ) {
				if ( is_string( $slug ) && preg_match( '/^[a-z]+$/', $slug ) && is_string( $hex ) && preg_match( '/^#[0-9a-f]{6}$/i', $hex ) ) {
					$colors[ $slug ] = strtolower( $hex );
				}
			}
		}
		return array(
			'type'     => $type,
			'id'       => 'site' === $type ? '' : $id,
			'page'     => isset( $raw['page'] ) && is_string( $raw['page'] ) ? sanitize_title( $raw['page'] ) : '',
			'look'     => isset( $raw['look'] ) && 'original' === $raw['look'] ? 'original' : 'noto',
			'settings' => Settings::clean( isset( $raw['settings'] ) && is_array( $raw['settings'] ) ? $raw['settings'] : array() ),
			'draft'    => ! empty( $raw['settings'] ),
			'colors'   => $colors,
		);
	}

	/**
	 * Create a preview link for the current user.
	 *
	 * @param array $request Clean request from clean().
	 * @return string URL.
	 */
	public static function create( array $request ) {
		$token = wp_generate_password( 24, false, false );
		$data  = $request + array( 'user' => get_current_user_id() );
		set_transient( self::PREFIX . $token, $data, self::TTL );
		return add_query_arg( self::QUERY, $token, self::start_url( $request ) );
	}

	/**
	 * Where a preview opens. Templates open a real page of that kind, so the
	 * preview is the real rendering; everything else opens the home page.
	 *
	 * @param array $request Clean request.
	 * @return string
	 */
	public static function start_url( array $request ) {
		if ( 'template' !== $request['type'] ) {
			return home_url( '/' );
		}
		switch ( $request['id'] ) {
			case 'single':
				$posts = get_posts(
					array(
						'numberposts' => 1,
						'post_status' => 'publish',
						'fields'      => 'ids',
					)
				);
				return $posts ? (string) get_permalink( $posts[0] ) : home_url( '/' );
			case 'page':
			case 'page-legal':
				$pages = get_posts(
					array(
						'post_type'   => 'page',
						'numberposts' => 1,
						'post_status' => 'publish',
						'fields'      => 'ids',
					)
				);
				return $pages ? (string) get_permalink( $pages[0] ) : home_url( '/' );
			case 'home':
			case 'index':
			case 'archive':
				$posts_page = (int) get_option( 'page_for_posts' );
				return $posts_page ? (string) get_permalink( $posts_page ) : home_url( '/' );
			case 'search':
				return add_query_arg( 's', 'w87', home_url( '/' ) );
			case '404':
				return home_url( '/w87-tema-preview-not-found/' );
		}
		return home_url( '/' );
	}

	/**
	 * The stored preview for a token, if it belongs to the current user.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function load( $token ) {
		if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{24}$/', $token ) ) {
			return null;
		}
		$data = get_transient( self::PREFIX . $token );
		if ( ! is_array( $data ) || empty( $data['user'] ) || get_current_user_id() !== (int) $data['user'] || ! current_user_can( 'manage_options' ) ) {
			return null;
		}
		return $data + array( 'token' => $token );
	}

	/**
	 * Start preview mode when the request carries a valid token.
	 *
	 * @return void
	 */
	public function maybe_start() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed, user-bound token; read-only request.
		$token = isset( $_GET[ self::QUERY ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::QUERY ] ) ) : '';
		if ( '' === $token || is_admin() || '' === Library::dir() ) {
			return;
		}
		$data = self::load( $token );
		if ( ! $data ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page switch inside a valid preview.
		$page = isset( $_GET['w87_tema_page'] ) ? sanitize_title( wp_unslash( $_GET['w87_tema_page'] ) ) : '';
		if ( '' !== $page ) {
			$data['page'] = $page;
		}
		$this->active  = $data;
		self::$current = $this;
		$sheet         = Library::site_theme();
		$theme         = static function () use ( $sheet ) {
			return $sheet;
		};
		$parent        = static function () {
			return Library::THEME;
		};
		add_filter( 'pre_option_stylesheet', $theme );
		add_filter( 'pre_option_template', $parent );
		add_filter( 'stylesheet', $theme );
		add_filter( 'template', $parent );
		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_action( 'send_headers', 'nocache_headers' );
		add_filter( 'w87_tema_brand_colors', array( $this, 'colors' ), 20 );
		add_filter( 'w87_tema_settings', array( $this, 'settings' ), 20 );
		add_filter( 'template_include', array( $this, 'template' ), 99 );
		if ( 'template' === $data['type'] ) {
			$slug = $data['id'];
			foreach ( self::hierarchy_types() as $type ) {
				add_filter(
					$type . '_template_hierarchy',
					static function ( $templates ) use ( $slug ) {
						return array_merge( array( $slug ), (array) $templates );
					}
				);
			}
		}
		add_action( 'wp_footer', array( $this, 'keep_links' ), 99 );
	}

	/**
	 * Template hierarchy filter types, so a template preview always uses the
	 * chosen template whatever page it opens on. Pure.
	 *
	 * @return string[]
	 */
	public static function hierarchy_types() {
		return array( 'index', '404', 'archive', 'author', 'category', 'tag', 'taxonomy', 'date', 'home', 'frontpage', 'privacypolicy', 'page', 'paged', 'search', 'single', 'singular', 'attachment' );
	}

	/**
	 * Is a preview running on this request?
	 *
	 * @return array|null
	 */
	public function active() {
		return $this->active;
	}

	/**
	 * Brand colours for the preview: original design, draft colours, or Noto.
	 *
	 * @param array $colors Noto colours.
	 * @return array
	 */
	public function colors( $colors ) {
		if ( 'original' === $this->active['look'] ) {
			// The item's own design: a kit's colours, else Tema's built-in palette.
			if ( 'kit' === $this->active['type'] ) {
				$kits = Library::kits();
				return isset( $kits[ $this->active['id'] ] ) ? $kits[ $this->active['id'] ]['colors'] : array();
			}
			return array();
		}
		return $this->active['colors'] ? array_merge( (array) $colors, $this->active['colors'] ) : $colors;
	}

	/**
	 * Draft layout settings for the preview.
	 *
	 * @param array $settings Saved settings.
	 * @return array
	 */
	public function settings( $settings ) {
		return $this->active['draft'] ? $this->active['settings'] : $settings;
	}

	/**
	 * Use the preview canvas for kits, patterns and parts.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public function template( $template ) {
		if ( in_array( $this->active['type'], array( 'kit', 'pattern', 'part' ), true ) ) {
			return W87_CORE_DIR . 'templates/tema-preview.php';
		}
		return $template;
	}

	/**
	 * Block markup for the preview canvas.
	 *
	 * @return array{header:bool,footer:bool,content:string}
	 */
	public function canvas() {
		$a = $this->active;
		if ( 'part' === $a['type'] ) {
			// A header or footer in context: the part with a sample section.
			$sample = Library::pattern_content( 'header' === $a['id'] ? 'w87-tema/hero-page' : 'w87-tema/cta-band' );
			return array(
				'header'  => 'header' === $a['id'],
				'footer'  => 'footer' === $a['id'],
				'content' => $sample,
			);
		}
		if ( 'pattern' === $a['type'] ) {
			$all  = Library::patterns();
			$p    = isset( $all[ $a['id'] ] ) ? $all[ $a['id'] ] : null;
			$html = Library::pattern_content( $a['id'] );
			if ( $p && in_array( 'core/template-part/header', $p['blocktypes'], true ) ) {
				return array(
					'header'  => false,
					'footer'  => false,
					'content' => $html . "\n\n" . Library::pattern_content( 'w87-tema/hero-page' ),
				);
			}
			if ( $p && in_array( 'core/template-part/footer', $p['blocktypes'], true ) ) {
				return array(
					'header'  => false,
					'footer'  => false,
					'content' => Library::pattern_content( 'w87-tema/cta-band' ) . "\n\n" . $html,
				);
			}
			return array(
				'header'  => true,
				'footer'  => true,
				'content' => $html,
			);
		}
		$kits = Library::kits();
		$kit  = isset( $kits[ $a['id'] ] ) ? $kits[ $a['id'] ] : null;
		if ( ! $kit || ! $kit['pages'] ) {
			return array(
				'header'  => true,
				'footer'  => true,
				'content' => '',
			);
		}
		$page = $kit['pages'][0];
		foreach ( $kit['pages'] as $p ) {
			if ( $p['slug'] === $a['page'] ) {
				$page = $p;
			}
		}
		$token = $a['token'];
		$link  = static function ( $slug ) use ( $token ) {
			return add_query_arg(
				array(
					self::QUERY     => $token,
					'w87_tema_page' => '' === $slug ? 'home' : $slug,
				),
				home_url( '/' )
			);
		};
		return array(
			'header'  => true,
			'footer'  => true,
			'kit'     => $kit,
			'page'    => $page['slug'],
			'content' => Library::kit_page_content( $kit, $page, $link ),
		);
	}

	/**
	 * Keep clicks inside the preview: same-site links carry the token, so the
	 * next page is previewed too instead of leaving to the live site.
	 *
	 * @return void
	 */
	public function keep_links() {
		$token = $this->active['token'];
		$host  = wp_parse_url( home_url(), PHP_URL_HOST );
		?>
		<script>
		(function(){var t=<?php echo wp_json_encode( $token ); ?>,h=<?php echo wp_json_encode( $host ); ?>,k=<?php echo wp_json_encode( self::QUERY ); ?>;
		document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(!a)return;try{var u=new URL(a.href,location.href);}catch(x){return;}
		if(u.hostname!==h||u.pathname.indexOf('/wp-admin')===0)return;e.preventDefault();u.searchParams.set(k,t);location.href=u.toString();},true);
		document.addEventListener('submit',function(e){var f=e.target;if(f.method&&f.method.toLowerCase()!=='get'){e.preventDefault();return;}var i=document.createElement('input');i.type='hidden';i.name=k;i.value=t;f.appendChild(i);},true);})();
		</script>
		<?php
	}

	/**
	 * AJAX: make a preview link. The admin screen calls this for every
	 * Preview button, so there is one preview path for everything.
	 *
	 * @return void
	 */
	public function ajax() {
		check_ajax_referer( 'w87_tema_preview' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to preview themes.', 'w87-core' ) ), 403 );
		}
		if ( '' === Library::dir() ) {
			wp_send_json_error( array( 'message' => __( 'W87 Tema is not installed. Upload the W87 Tema theme under Appearance > Themes first.', 'w87-core' ) ), 400 );
		}
		$raw = array();
		foreach ( array( 'type', 'id', 'page', 'look' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
			$raw[ $key ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked above; cleaned in clean().
		$raw['settings'] = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked above; cleaned in clean().
		$raw['colors'] = isset( $_POST['colors'] ) && is_array( $_POST['colors'] ) ? wp_unslash( $_POST['colors'] ) : array();
		$request       = self::clean( $raw );
		if ( ! $request ) {
			wp_send_json_error( array( 'message' => __( 'That item cannot be previewed.', 'w87-core' ) ), 400 );
		}
		wp_send_json_success( array( 'url' => self::create( $request ) ) );
	}
}
