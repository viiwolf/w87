<?php
use Brain\Monkey\Functions;
use W87\Core\Admin\Tema;
use W87\Core\Tema\Library;
use W87\Core\Tema\Settings;
use W87\Core\UI;

/**
 * Renders every Tema tab with real theme data (patterns, templates and the
 * Creative Agency kit) and stubbed WordPress, to catch template errors.
 */
class TemaScreenTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		$dir   = dirname( __DIR__, 4 ) . '/themes/w87-tema';
		$theme = new class( $dir ) {
			private $dir;
			public function __construct( $dir ) {
				$this->dir = $dir;
			}
			public function exists() {
				return true;
			}
			public function get_stylesheet_directory() {
				return $this->dir;
			}
			public function get_stylesheet_directory_uri() {
				return 'https://example.test/wp-content/themes/w87-tema';
			}
			public function get( $k ) {
				return 'Name' === $k ? 'W87 Tema' : '1.0.0-rc1';
			}
		};
		Functions\stubs(
			array(
				'wp_get_theme'          => $theme,
				'get_file_data'         => static function ( $file, $headers ) {
					$src = (string) file_get_contents( $file );
					$out = array();
					foreach ( $headers as $k => $label ) {
						$out[ $k ] = preg_match( '/^[ \t\/*#@]*' . preg_quote( $label, '/' ) . ':(.*)$/mi', $src, $m ) ? trim( $m[1] ) : '';
					}
					return $out;
				},
				'admin_url'             => static function ( $p = '' ) {
					return 'https://example.test/wp-admin/' . $p;
				},
				'home_url'              => 'https://example.test/',
				'add_query_arg'         => static function ( $args, $url ) {
					return $url . '?' . http_build_query( $args );
				},
				'trailingslashit'       => static function ( $s ) {
					return rtrim( $s, '/' ) . '/';
				},
				'sanitize_title'        => static function ( $s ) {
					return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', $s ) );
				},
				'sanitize_key'          => static function ( $s ) {
					return strtolower( preg_replace( '/[^a-z0-9_-]/i', '', $s ) );
				},
				'sanitize_text_field'   => static function ( $s ) {
					return $s;
				},
				'wp_unslash'            => static function ( $s ) {
					return $s;
				},
				'sanitize_file_name'    => static function ( $s ) {
					return $s;
				},
				'wp_json_encode'        => 'json_encode',
				'wp_nonce_field'        => null,
				'number_format_i18n'    => static function ( $n ) {
					return (string) $n;
				},
				'_n'                    => static function ( $a, $b, $n ) {
					return 1 === $n ? $a : $b;
				},
				'human_time_diff'       => '5 mins',
				'get_transient'         => false,
				'get_edit_post_link'    => 'https://example.test/wp-admin/post.php?post=1&action=edit',
				'wp_get_attachment_image_url' => '',
				'get_bloginfo'          => 'Wolf 1987',
				'selected'              => static function ( $a, $b ) {
					echo (string) $a === (string) $b ? ' selected' : '';
				},
				'checked'               => static function ( $a, $b = true ) {
					echo (string) $a === (string) $b ? ' checked' : '';
				},
				'current_user_can'      => true,
				'get_current_user_id'   => 1,
				'get_option'            => false,
				'get_post'              => null,
			)
		);
	}

	private function data( $tab ) {
		$patterns = Library::patterns();
		$kits     = Library::kits();
		$states   = array();
		foreach ( $kits as $slug => $k ) {
			$states[ $slug ] = array( 'state' => 'new', 'pages' => array(), 'front' => 0 );
		}
		$colors = array( 'primary' => '#c90078', 'secondary' => '#008fe0', 'accent' => '#f84db3', 'deep' => '#09132f', 'light' => '#f3f0fa', 'highlight' => '#ffc857' );
		return array(
			'tab'       => $tab,
			'notice'    => '',
			'status'    => array( 'installed' => true, 'active' => false, 'version' => '1.0.0-rc1', 'name' => 'W87 Tema' ),
			'theme'     => wp_get_theme(),
			'patterns'  => $patterns,
			'kits'      => $kits,
			'states'    => $states,
			'counts'    => array( 'kits' => count( $kits ), 'templates' => 10, 'patterns' => 11, 'global' => 2, 'headers' => 3, 'footers' => 2, 'kitpages' => 5 ),
			'templates' => array( 'page' => 'Page', 'page-canvas' => 'Canvas page', 'single' => 'Single post' ),
			'parts'     => array(
				'header' => array( 'custom' => false, 'modified' => 0, 'preset' => '' ),
				'footer' => array( 'custom' => true, 'modified' => time(), 'preset' => 'w87-tema/footer-minimal' ),
			),
			'synced'    => array(),
			'history'   => array( array( 'id' => 'abc', 'type' => 'theme', 'label' => 'Activated W87 Tema', 'time' => time(), 'done' => false ) ),
			'settings'  => Settings::defaults(),
			'live'      => Settings::defaults(),
			'has_draft' => false,
			'brand'     => array( 'name' => 'Wolf 1987', 'colors' => $colors, 'logos' => array( 'primary' => 0, 'dark' => 0, 'mark' => 0, 'favicon' => 0, 'banner' => 0 ) ),
			'noto'      => 'https://example.test/wp-admin/admin.php?page=w87-core-noto',
			'look'      => 'dark',
			'email'     => 'hello@example.test',
		);
	}

	public function test_every_tab_renders() {
		foreach ( Tema::TABS as $tab ) {
			$w87_core       = $this->data( $tab );
			$w87_core_icon  = static function ( $n ) {
				return UI::icon( $n );
			};
			$w87_core_c     = $w87_core['counts'];
			$w87_core_status = $w87_core['status'];
			$w87_core_post  = 'https://example.test/wp-admin/admin-post.php';
			$w87_core_form  = static function () {};
			$w87_core_pv    = static function ( array $req, $title ) {
				echo ' data-tema-preview="' . htmlspecialchars( json_encode( $req ), ENT_QUOTES ) . '"';
			};
			ob_start();
			require W87_CORE_DIR . 'templates/parts/tema-' . $tab . '.php';
			$html = ob_get_clean();
			$this->assertNotSame( '', trim( $html ), $tab );
			$this->assertSame( substr_count( $html, '<form' ), substr_count( $html, '</form>' ), $tab . ': balanced forms' );
			if ( in_array( $tab, array( 'overview', 'kits' ), true ) ) {
				$this->assertStringContainsString( 'Creative Agency', $html, $tab );
			}
			if ( 'kits' === $tab ) {
				$this->assertStringContainsString( 'Restaurant', $html, 'Every kit in the theme is listed.' );
			}
		}
		$this->assertStringContainsString( 'Activate W87 Tema?', $html, 'Settings shows the activate dialog when Tema is not active.' );
		$this->assertStringContainsString( 'form="w87-tema-settings-form"', $html );
	}
}
