<?php
use Brain\Monkey\Functions;
use W87\Core\Shell;

/**
 * Runs after BootSmokeTest has loaded the shell (alphabetical order); loads it itself otherwise.
 */
class ShellTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\stubs(
			array(
				'is_admin'        => true,
				'home_url'        => 'https://example.test/',
				'esc_url_raw'     => static function ( $u ) {
					return $u;
				},
				'sanitize_text_field' => static function ( $s ) {
					return trim( strip_tags( (string) $s ) );
				},
				'absint'          => static function ( $n ) {
					return abs( (int) $n );
				},
				'is_ssl'          => false,
			)
		);
		if ( ! function_exists( 'w87cc_get' ) ) {
			Shell::load();
		}
	}

	public function test_shell_loaded_from_core() {
		$this->assertTrue( function_exists( 'w87cc_enabled' ) );
		$this->assertSame( W87_CORE_VERSION, W87CC_VERSION );
	}

	public function test_off_by_default() {
		Functions\when( 'get_option' )->justReturn( array() );
		$this->assertSame( 'off', w87cc_defaults()['mode'] );
		$this->assertSame( 'off', w87cc_sanitize( array() )['mode'] );
		$this->assertSame( 'on', w87cc_sanitize( array( 'mode' => 'on' ) )['mode'] );
		$this->assertArrayNotHasKey( 'landing', w87cc_defaults() );
	}

	public function test_sanitize_keeps_fields_not_on_the_form() {
		Functions\when( 'get_option' )->justReturn( array( 'brand_name' => 'WOLF 1987', 'promo_title' => 'Portfolio' ) );
		$out = w87cc_sanitize( array( 'mode' => 'on', 'hide_toolbar' => '1' ) );
		$this->assertSame( 'WOLF 1987', $out['brand_name'] );
		$this->assertSame( 'Portfolio', $out['promo_title'] );
		$this->assertSame( 1, $out['hide_toolbar'] );
		$this->assertSame( 0, $out['seo_column'] );
	}

	public function test_menu_rules() {
		$this->assertTrue( w87cc_rule_match( 'w87-lumi', '~^w87-' ) );
		$this->assertTrue( w87cc_rule_match( 'w87-core', 'w87-core' ) );
		$this->assertFalse( w87cc_rule_match( 'edit.php', 'edit.php?post_type=page' ) );
	}

	public function test_no_old_records_or_dashboard() {
		$this->assertFalse( function_exists( 'w87cc_has_records' ) );
		$this->assertFalse( function_exists( 'w87cc_render_command_center' ) );
		$groups = w87cc_menu_groups();
		$this->assertSame( array( 'w87-core', '~^w87-' ), $groups['command']['items'] );
	}

	public function test_site_mode_matrix() {
		$none = array();
		$this->assertFalse( w87cc_decide( 'off', '', $none, 'tok' ) );
		$this->assertFalse( w87cc_decide( 'off', 'preview', $none, 'tok' ), 'A browser cannot opt in while the site is Off.' );
		$this->assertFalse( w87cc_decide( 'off', 'on', $none, 'tok' ) );
		$this->assertFalse( w87cc_decide( 'preview', '', $none, 'tok' ), 'Preview is invisible to browsers that did not opt in.' );
		$this->assertTrue( w87cc_decide( 'preview', 'preview', $none, 'tok' ) );
		$this->assertTrue( w87cc_decide( 'on', '', $none, 'tok' ) );
		$this->assertFalse( w87cc_decide( 'bogus', '', $none, 'tok' ), 'Unknown modes fail closed.' );
	}

	public function test_preview_cookie_belongs_to_one_user() {
		$cookie = array( 'w87cc_preview' => 'tok-alice' );
		$this->assertTrue( w87cc_decide( 'preview', '', $cookie, 'tok-alice' ) );
		$this->assertFalse( w87cc_decide( 'preview', '', $cookie, 'tok-bob' ), 'Another account on the same browser does not inherit a preview.' );
		$this->assertFalse( w87cc_decide( 'preview', '', $cookie, '' ), 'Signed-out requests never match.' );
		$this->assertFalse( w87cc_decide( 'preview', '', array( 'w87cc_preview' => '1' ), 'tok-alice' ), 'Old 0.4.0 cookies are ignored.' );
		$this->assertTrue( w87cc_decide( 'on', '', $cookie, 'tok-bob' ), 'Preview cookies do not matter when the site is On.' );
	}

	public function test_preview_token_is_per_user() {
		Functions\when( 'wp_hash' )->alias(
			static function ( $data ) {
				return hash( 'sha256', 'salt|' . $data );
			}
		);
		$this->assertSame( w87cc_preview_token( 1 ), w87cc_preview_token( 1 ) );
		$this->assertNotSame( w87cc_preview_token( 1 ), w87cc_preview_token( 2 ) );
		$this->assertSame( 16, strlen( w87cc_preview_token( 1 ) ) );
	}

	public function test_recovery_switches_win() {
		$preview = array( 'w87cc_preview' => 'tok' );
		$this->assertFalse( w87cc_decide( 'on', '', $preview, 'tok', true ), 'W87CC_DISABLE beats everything.' );
		$this->assertFalse( w87cc_decide( 'on', 'off', $preview, 'tok' ), '?w87cc=off turns it off for this browser.' );
		$this->assertFalse( w87cc_decide( 'on', '', array( 'w87cc_off' => '1' ), 'tok' ), 'The off cookie keeps it off.' );
		$this->assertTrue( w87cc_decide( 'on', 'on', array( 'w87cc_off' => '1' ), 'tok' ), '?w87cc=on undoes the off cookie.' );
	}

	public function test_shell_and_redirect_recovery_are_independent() {
		$shell     = file_get_contents( W87CC_PATH . 'includes/settings.php' ) . file_get_contents( W87CC_PATH . 'includes/shell.php' );
		$redirects = file_get_contents( dirname( W87CC_PATH ) . '/src/Redirects.php' );
		$this->assertStringNotContainsString( 'W87_CORE_DISABLE_REDIRECTS', $shell );
		$this->assertStringNotContainsString( 'Redirects', $shell );
		$this->assertStringNotContainsString( 'w87cc', $redirects );
		$this->assertStringNotContainsString( 'W87CC', $redirects );
	}

	/**
	 * @dataProvider step_aside_cases
	 */
	public function test_step_aside_rules( $haystack, $page, $is_block, $hero, $skin ) {
		$this->assertSame(
			array(
				'hero' => $hero,
				'skin' => $skin,
			),
			w87cc_decide_support( $haystack, $page, $is_block )
		);
	}

	public function step_aside_cases() {
		return array(
			'posts list'        => array( 'edit-post ', '', false, true, true ),
			'plugins'           => array( 'plugins ', '', false, true, true ),
			'block editor'      => array( 'post ', '', true, false, false ),
			'avada options'     => array( 'toplevel_page_avada avada', 'avada', false, true, false ),
			'fusion live'       => array( 'fusion-builder-live ', '', false, false, false ),
			'site editor'       => array( 'site-editor ', '', false, false, false ),
			'customizer'        => array( 'customize ', '', false, false, false ),
			'elementor'         => array( 'toplevel_page_elementor elementor', 'elementor', false, true, false ),
			'novamira'          => array( 'toplevel_page_novamira novamira', 'novamira', false, true, false ),
			'wp toolkit'        => array( 'toplevel_page_wp-toolkit wp-toolkit', 'wp-toolkit', false, true, false ),
			'wpvibe'            => array( 'toplevel_page_wpvibe wpvibe', 'wpvibe', false, true, false ),
			'core command'      => array( 'toplevel_page_w87-core w87-core', 'w87-core', false, false, false ),
			'core site profile' => array( 'w87-core_page_w87-core-profile w87-core-profile', 'w87-core-profile', false, false, false ),
			'medi sona'         => array( 'w87-medi_page_w87-core-sona w87-core-sona', 'w87-core-sona', false, false, false ),
			'sona plugin'       => array( 'w87-medi_page_w87-sona w87-sona', 'w87-sona', false, false, false ),
			'lumi plugin'       => array( 'w87-medi_page_w87-lumi w87-lumi', 'w87-lumi', false, false, false ),
			'converter'         => array( 'media_page_w87-converter w87-converter', 'w87-converter', false, false, false ),
			'shell settings'    => array( 'w87-core_page_w87cc-settings w87cc-settings', 'w87cc-settings', false, true, true ),
		);
	}

	public function test_toolbar_items_move_into_the_tray() {
		$nodes = array(
			array( 'id' => 'top-secondary', 'group' => true ),
			array( 'id' => 'root-default', 'group' => true ),
			array( 'id' => 'wp-logo', 'parent' => 'root-default', 'title' => '<span class="ab-icon"></span>', 'href' => '/about' ),
			array( 'id' => 'site-name', 'parent' => 'root-default', 'title' => 'Site', 'href' => '/' ),
			array( 'id' => 'comments', 'parent' => 'root-default', 'title' => '<span class="ab-icon"></span><span class="count">0</span> <span class="screen-reader-text">0 Comments in moderation</span>', 'href' => '/wp-admin/edit-comments.php' ),
			array( 'id' => 'new-content', 'parent' => 'root-default', 'title' => '<span class="ab-label">New</span>', 'href' => '/wp-admin/post-new.php' ),
			array( 'id' => 'new-post', 'parent' => 'new-content', 'title' => 'Post', 'href' => '/wp-admin/post-new.php' ),
			array( 'id' => 'new-page', 'parent' => 'new-content', 'title' => 'Page', 'href' => '/wp-admin/post-new.php?post_type=page' ),
			array( 'id' => 'novamira', 'parent' => 'root-default', 'title' => 'Novamira <b>ON</b>', 'href' => '' ),
			array( 'id' => 'novamira-group', 'parent' => 'novamira', 'group' => true ),
			array( 'id' => 'novamira-off', 'parent' => 'novamira-group', 'title' => 'Turn Off AI Abilities', 'href' => '/wp-admin/admin.php?page=novamira&off=1' ),
			array( 'id' => 'empty', 'parent' => 'root-default', 'title' => '', 'href' => '/x' ),
			array( 'id' => 'nolink', 'parent' => 'root-default', 'title' => 'Label only', 'href' => '' ),
			array( 'id' => 'my-account', 'parent' => 'top-secondary', 'title' => 'Howdy', 'href' => '/profile' ),
			array( 'id' => 'logout', 'parent' => 'user-actions', 'title' => 'Log out', 'href' => '/logout' ),
		);
		$items = w87cc_toolbar_items( $nodes );
		$this->assertSame( array( 'comments', 'new-content', 'novamira' ), array_column( $items, 'id' ) );
		$this->assertSame( '0 Comments in moderation', $items[0]['label'] );
		$this->assertSame( array( 'Post', 'Page' ), array_column( $items[1]['children'], 'label' ) );
		$this->assertSame( 'Novamira ON', $items[2]['label'] );
		$this->assertSame( '', $items[2]['href'] );
		$this->assertSame( 'Turn Off AI Abilities', $items[2]['children'][0]['label'], 'Children inside a group are found.' );
		$this->assertSame( array(), w87cc_toolbar_items( array() ) );
	}

	public function test_inbox_on_by_default() {
		Functions\when( 'get_option' )->justReturn( array() );
		$this->assertSame( 1, w87cc_defaults()['notice_inbox'] );
		$this->assertSame( 0, w87cc_sanitize( array() )['notice_inbox'] );
	}

	public function test_toolbar_nodes_are_kept_after_capture() {
		w87cc_toolbar_nodes( array( array( 'id' => 'comments', 'parent' => 'root-default', 'title' => 'Comments', 'href' => '/c' ) ) );
		$this->assertSame( 'comments', w87cc_toolbar_items( w87cc_toolbar_nodes() )[0]['id'] );
		w87cc_toolbar_nodes( array() );
	}
}
