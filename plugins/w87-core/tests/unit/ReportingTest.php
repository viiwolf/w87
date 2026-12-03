<?php
use Brain\Monkey\Functions;
use W87\Core\Reporting\Hub;
use W87\Core\Reporting\Reporter;

class ReportingTest extends W87_Core_TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\stubs(
			array(
				'wp_parse_url'        => static function ( $url, $part = -1 ) {
					return parse_url( $url, $part );
				},
				'sanitize_text_field' => static function ( $s ) {
					return trim( strip_tags( (string) $s ) );
				},
				'esc_url_raw'         => static function ( $s ) {
					return 0 === strpos( (string) $s, 'http' ) ? (string) $s : '';
				},
			)
		);
	}

	public function test_state_follows_key_and_report_times() {
		$now = 1000000;
		$this->assertSame( 'off', Hub::state_of( false, $now - 60, 0, $now ) );
		$this->assertSame( 'waiting', Hub::state_of( true, 0, $now - 60, $now ) );
		// A report sent before the latest key does not count.
		$this->assertSame( 'waiting', Hub::state_of( true, $now - 120, $now - 60, $now ) );
		$this->assertSame( 'ok', Hub::state_of( true, $now - 60, $now - 120, $now ) );
		$this->assertSame( 'stale', Hub::state_of( true, $now - Hub::STALE_AFTER - 1, $now - Hub::STALE_AFTER - 10, $now ) );
	}

	public function test_host_ignores_www_and_case() {
		$this->assertSame( 'wolf1987.com', Hub::host( 'https://WWW.Wolf1987.com/path' ) );
		$this->assertSame( 'core.wolf1987.com', Hub::host( 'https://core.wolf1987.com' ) );
		$this->assertSame( '', Hub::host( 'not a url' ) );
	}

	public function test_keys_are_stored_as_hashes() {
		$this->assertSame( hash( 'sha256', 'w87k_abc' ), Hub::hash( 'w87k_abc' ) );
		$this->assertNotSame( 'w87k_abc', Hub::hash( 'w87k_abc' ) );
	}

	public function test_total_updates_is_null_until_checked() {
		$this->assertNull( Hub::total_updates( array( 'core' => null, 'plugins' => null, 'themes' => null ) ) );
		$this->assertSame( 4, Hub::total_updates( array( 'core' => 1, 'plugins' => 3, 'themes' => null ) ) );
	}

	public function test_clean_keeps_only_listed_fields_and_limits_them() {
		$plugins = array();
		for ( $n = 0; $n < 60; $n++ ) {
			$plugins[] = array( 'name' => 'Plugin ' . $n, 'from' => '1.0', 'to' => '1.1', 'secret' => 'x' );
		}
		$out = Hub::clean(
			array(
				'url'     => 'https://example.com/',
				'wp'      => '7.1.5<script>',
				'php'     => '8.3',
				'core'    => '0.14.0',
				'updates' => array( 'core' => '-3', 'plugins' => 99999, 'themes' => '' ),
				'plugins' => $plugins,
				'health'  => array( 'good' => 18, 'recommended' => 2, 'critical' => 'x' ),
				'users'   => array( 'admin@example.com' ),
			)
		);
		$this->assertSame( array( 'url', 'wp', 'php', 'core', 'updates', 'plugins', 'health' ), array_keys( $out ) );
		$this->assertSame( '7.1.5', $out['wp'] );
		$this->assertSame( array( 'core' => 0, 'plugins' => 9999, 'themes' => null ), $out['updates'] );
		$this->assertCount( 50, $out['plugins'] );
		$this->assertSame( array( 'name', 'from', 'to' ), array_keys( $out['plugins'][0] ) );
		$this->assertSame( array( 'good' => 18, 'recommended' => 2, 'critical' => 0 ), $out['health'] );
	}

	public function test_clean_refuses_a_report_without_an_address() {
		$this->assertNull( Hub::clean( array( 'wp' => '7.1' ) ) );
		$this->assertNull( Hub::clean( 'nope' ) );
		$this->assertNull( Hub::clean( array( 'url' => 'javascript:alert(1)' ) ) );
	}

	public function test_reports_go_only_over_https_or_to_a_local_host() {
		$this->assertTrue( Reporter::allowed_hub( 'https://core.wolf1987.com' ) );
		$this->assertTrue( Reporter::allowed_hub( 'http://localhost:8087' ) );
		$this->assertTrue( Reporter::allowed_hub( 'http://core.test' ) );
		$this->assertTrue( Reporter::allowed_hub( 'http://site.localhost' ) );
		$this->assertFalse( Reporter::allowed_hub( 'http://core.wolf1987.com' ) );
		$this->assertFalse( Reporter::allowed_hub( 'http://localhost.evil.com' ) );
		$this->assertFalse( Reporter::allowed_hub( 'ftp://core.wolf1987.com' ) );
		$this->assertFalse( Reporter::allowed_hub( '' ) );
	}

	public function test_new_keys_match_the_pattern_the_site_accepts() {
		$key = Hub::KEY_PREFIX . bin2hex( random_bytes( 24 ) );
		$this->assertMatchesRegularExpression( '/^' . Hub::KEY_PREFIX . '[a-f0-9]{48}$/', $key );
	}
}
