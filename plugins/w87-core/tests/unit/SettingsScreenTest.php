<?php
use Brain\Monkey\Functions;
use W87\Core\Admin\SettingsPage;
use W87\Core\Profile\Schema;
use W87\Core\UI;

class SettingsScreenTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\stubs(
			array(
				'admin_url'      => static function ( $p = '' ) {
					return 'https://example.test/wp-admin/' . $p;
				},
				'add_query_arg'  => static function ( ...$a ) {
					if ( is_array( $a[0] ) ) {
						return $a[1] . '?' . http_build_query( $a[0] );
					}
					return $a[2] . '?' . $a[0] . '=' . $a[1];
				},
				'wp_parse_args'  => static function ( $args, $defaults = array() ) {
					return array_merge( $defaults, (array) $args );
				},
				'wp_nonce_field' => static function () {
					echo '<input type="hidden" name="_wpnonce" value="n">';
				},
				'settings_fields' => static function ( $group ) {
					echo '<input type="hidden" name="option_page" value="' . $group . '">';
				},
				'checked'        => static function ( $a, $b = true ) {
					echo (string) $a === (string) $b ? ' checked' : '';
				},
				'disabled'       => static function ( $a, $b = true ) {
					echo (string) $a === (string) $b ? ' disabled' : '';
				},
				'get_option'     => array(),
				'home_url'       => 'https://example.test/',
			)
		);
	}

	private function data( $tab, array $more = array() ) {
		return array_merge(
			array(
				'tab'        => $tab,
				'notice'     => '',
				'settings'   => array( 'redirect_dashboard' => true, 'redirect_login' => false ),
				'killed'     => false,
				'option'     => 'w87_core_settings',
				'group'      => 'w87_core_settings_group',
				'look'       => 'dark',
				'shell'      => true,
				'cc_url'     => 'https://example.test/wp-admin/admin.php?page=w87-command-center',
				'products'   => array(
					array( 'slug' => 'lumi', 'name' => 'W87 Lumi', 'icon' => 'spark', 'link' => 'https://example.test/lumi', 'button' => 'Settings', 'switch' => true, 'status' => '' ),
					array( 'slug' => 'sona', 'name' => 'W87 Sona', 'icon' => 'wave', 'link' => '', 'button' => 'Settings', 'switch' => null, 'status' => 'Not installed' ),
				),
				'profile'    => Schema::defaults(),
				'pending'    => false,
				'checkpoint' => null,
				'noto'       => 'https://example.test/wp-admin/admin.php?page=w87-core-noto',
				'later'      => 'Viza, Taso',
				'cc_url'     => 'https://example.test/wp-admin/admin.php?page=w87-core',
			),
			$more
		);
	}

	private function render( array $w87_core ) {
		$w87_core_icon   = static function ( $n ) {
			return UI::icon( $n );
		};
		$w87_core_post   = 'https://example.test/wp-admin/admin-post.php';
		$w87_core_switch = static function ( $name, $title, $on, $help = '' ) {
			echo '<label><b>' . $title . '</b><input type="checkbox" name="' . $name . '"' . ( $on ? ' checked' : '' ) . '></label>';
		};
		$w87_core_link   = static function ( $url, $label ) {
			echo '<a class="w87-set-link" href="' . $url . '">' . $label . '</a>';
		};
		ob_start();
		require W87_CORE_DIR . 'templates/parts/settings-' . $w87_core['tab'] . '.php';
		return ob_get_clean();
	}

	public function test_every_tab_renders_with_balanced_forms() {
		foreach ( array_keys( SettingsPage::tabs() ) as $tab ) {
			$html = $this->render( $this->data( $tab ) );
			$this->assertNotSame( '', trim( $html ), $tab );
			$this->assertSame( substr_count( $html, '<form' ), substr_count( $html, '</form>' ), $tab . ': balanced forms' );
		}
	}

	public function test_general_has_start_screen_and_appearance() {
		$html = $this->render( $this->data( 'general' ) );
		$this->assertStringContainsString( 'w87_core_settings[redirect_dashboard]" checked', $html );
		$this->assertStringContainsString( 'w87_core_profile_appearance', $html );
		$this->assertStringContainsString( 'value="dark"  checked', $html );
		$this->assertStringContainsString( 'name="w87_wp_default"', $html );
		$this->assertStringContainsString( 'Edit branding in Noto', $html );
	}

	public function test_shell_tab_saves_through_its_own_option() {
		$html = $this->render( $this->data( 'shell' ) );
		$this->assertStringContainsString( 'value="w87cc_settings"', $html );
		$this->assertStringContainsString( 'w87cc_settings[mode]', $html );
		$this->assertStringContainsString( 'Managed in W87 Noto', $html );
		$plain = $this->render( $this->data( 'shell', array( 'settings' => array( 'wp_default' => true ) ) ) );
		$this->assertStringContainsString( 'WordPress default appearance', $plain );
		$off = $this->render( $this->data( 'shell', array( 'shell' => false ) ) );
		$this->assertStringNotContainsString( 'w87cc_settings[mode]', $off );
	}

	public function test_products_switch_only_for_active_plugins() {
		$html = $this->render( $this->data( 'products' ) );
		$this->assertSame( 1, substr_count( $html, 'name="product"' ) );
		$this->assertStringContainsString( 'Not installed', $html );
		$this->assertStringContainsString( 'Viza, Taso', $html );
	}

	public function test_backup_without_and_with_checkpoint() {
		$html = $this->render( $this->data( 'backup' ) );
		$this->assertStringContainsString( 'w87_core_profile_export', $html );
		$this->assertStringContainsString( 'w87_core_profile_preview', $html );
		$this->assertStringContainsString( 'Available after an import', $html );
		$this->assertStringNotContainsString( 'w87_core_profile_restore', $html );

		$html = $this->render(
			$this->data(
				'backup',
				array(
					'pending'    => array(
						'ok'       => true,
						'warnings' => array(),
						'changes'  => array( array( 'path' => 'modules.sona', 'from' => 'off', 'to' => 'on' ) ),
						'error'    => '',
					),
					'checkpoint' => array( 'saved' => '2026-12-02 00:00', 'profile' => Schema::defaults() ),
				)
			)
		);
		$this->assertStringContainsString( 'w87_core_profile_apply', $html );
		$this->assertStringContainsString( 'modules.sona', $html );
		$this->assertStringContainsString( 'w87_core_profile_restore', $html );
	}

	public function test_backup_shows_import_error() {
		$html = $this->render( $this->data( 'backup', array( 'pending' => array( 'ok' => false, 'error' => 'The file is not valid JSON.', 'warnings' => array() ) ) ) );
		$this->assertStringContainsString( 'The file is not valid JSON.', $html );
		$this->assertStringNotContainsString( 'w87_core_profile_apply', $html );
	}

	public function test_tabs_urls_and_old_addresses() {
		$this->assertSame( 'general', SettingsPage::tab( 'nope' ) );
		$this->assertSame( 'backup', SettingsPage::tab( 'backup' ) );
		$this->assertSame( 'backup', SettingsPage::legacy_tab( 'w87-core-profile' ) );
		$this->assertSame( 'shell', SettingsPage::legacy_tab( 'w87cc-settings' ) );
		$this->assertSame( '', SettingsPage::legacy_tab( 'w87-core' ) );
		$this->assertStringNotContainsString( 'tab=', SettingsPage::url() );
		$this->assertStringContainsString( 'tab=help', SettingsPage::url( 'help' ) );
	}
}
