<?php
/**
 * W87 Forj engine: manifest, archive safety, portable content.
 *
 * @package W87Core
 */

use W87\Core\Forj\Archive;
use W87\Core\Forj\Content;
use W87\Core\Forj\Manifest;
use W87\Core\Forj\Packages;

final class ForjTest extends W87_Core_TestCase {

	/**
	 * Temporary files.
	 *
	 * @var string[]
	 */
	private $tmp = array();

	protected function tearDown(): void {
		foreach ( $this->tmp as $f ) {
			if ( is_file( $f ) ) {
				unlink( $f );
			}
		}
		parent::tearDown();
	}

	private function tmp() {
		$f           = tempnam( sys_get_temp_dir(), 'forj' );
		$this->tmp[] = $f;
		return $f;
	}

	private static function png() {
		return base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
	}

	private function files() {
		return array(
			'profile.json'      => '{"format":"w87-profile","schema":1,"profile":{}}',
			'pages/home.json'   => '{"title":"Home","content":"<p>Hi</p>"}',
			'media/logo.png'    => self::png(),
		);
	}

	public function test_paths_allow_only_json_and_images() {
		$this->assertTrue( Manifest::allowed_path( 'profile.json' ) );
		$this->assertTrue( Manifest::allowed_path( 'pages/about-us.json' ) );
		$this->assertTrue( Manifest::allowed_path( 'media/hero-1.webp' ) );
		foreach ( array( '../profile.json', '/profile.json', 'media/x.svg', 'media/x.php', 'pages/a.php', 'evil.json', 'media/../x.png', 'media\\x.png', 'pages/Home.json', 'media/x.png.php', '' ) as $bad ) {
			$this->assertFalse( Manifest::allowed_path( $bad ), $bad );
		}
	}

	public function test_build_and_validate_manifest() {
		$m = Manifest::build(
			array( 'name' => 'Wellness <b>starter</b>' ),
			$this->files(),
			array(
				'w87-core'          => '0.19.0',
				'plugin:woocommerce' => '8.0',
				'bad key'           => '1.0',
				'w87-tema'          => 'latest',
			)
		);
		$this->assertSame( 'w87-forj', $m['format'] );
		$this->assertSame( 'wellness-b-starter-b', $m['id'] );
		$this->assertSame( array( 'profile', 'pages', 'media' ), $m['sections'] );
		$this->assertSame( array( 'plugin:woocommerce' => '8.0', 'w87-core' => '0.19.0' ), $m['requires'] );
		$this->assertCount( 3, $m['files'] );
		$this->assertSame( array(), Manifest::validate( $m ) );

		$newer            = $m;
		$newer['version'] = 2;
		$this->assertStringContainsString( 'newer W87 Core', Manifest::validate( $newer )[0] );
		$this->assertSame( array( 'This file is not a W87 Forj package.' ), Manifest::validate( array( 'format' => 'x' ) ) );
		$bad                     = $m;
		$bad['files'][0]['path'] = '../x.json';
		$this->assertNotEmpty( Manifest::validate( $bad ) );
	}

	public function test_requirements() {
		$r = Manifest::check_requirements(
			array(
				'w87-core'           => '0.19.0',
				'w87-tema'           => '1.0.0',
				'plugin:woocommerce' => '0',
			),
			array(
				'w87-core'           => '0.19.1',
				'w87-tema'           => '1.0.0-rc4',
				'plugin:woocommerce' => '',
			)
		);
		$this->assertTrue( $r[0]['ok'] );
		$this->assertFalse( $r[1]['ok'], 'A release candidate does not meet the release.' );
		$this->assertFalse( $r[2]['ok'], 'Missing plugin.' );
	}

	public function test_archive_round_trip() {
		$f = $this->tmp();
		$w = Archive::write( $f, array( 'name' => 'Test' ), $this->files(), array( 'w87-core' => '0.19.0' ) );
		$this->assertTrue( $w['ok'], $w['error'] );
		$r = Archive::read( $f );
		$this->assertTrue( $r['ok'], implode( ' ', $r['errors'] ) );
		$this->assertSame( $this->files()['media/logo.png'], $r['files']['media/logo.png'] );
		$this->assertSame( 'Test', $r['manifest']['name'] );
	}

	public function test_archive_refuses_disallowed_files_when_writing() {
		$w = Archive::write( $this->tmp(), array(), array( 'x.php' => '<?php' ), array() );
		$this->assertFalse( $w['ok'] );
	}

	private function zip( array $entries ) {
		$f   = $this->tmp();
		$zip = new ZipArchive();
		$zip->open( $f, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		foreach ( $entries as $name => $bytes ) {
			$zip->addFromString( $name, $bytes );
		}
		$zip->close();
		return $f;
	}

	public function test_archive_rejects_tampering_and_extra_files() {
		$files    = $this->files();
		$manifest = json_encode( Manifest::build( array( 'name' => 'T' ), $files, array() ) );

		// Changed after building: checksum fails.
		$changed                   = $files;
		$changed['pages/home.json'] = '{"title":"Hacked"}';
		$r                         = Archive::read( $this->zip( array( 'manifest.json' => $manifest ) + $changed ) );
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'checksum', implode( ' ', $r['errors'] ) );

		// Code smuggled in.
		$r = Archive::read( $this->zip( array( 'manifest.json' => $manifest, 'shell.php' => '<?php' ) + $files ) );
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'does not accept', implode( ' ', $r['errors'] ) );

		// Path traversal.
		$r = Archive::read( $this->zip( array( 'manifest.json' => $manifest, '../../wp-config.json' => '{}' ) + $files ) );
		$this->assertFalse( $r['ok'] );

		// Allowed name but not in the manifest.
		$r = Archive::read( $this->zip( array( 'manifest.json' => $manifest, 'brand.json' => '{}' ) + $files ) );
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'not in its manifest', implode( ' ', $r['errors'] ) );

		// No manifest at all.
		$r = Archive::read( $this->zip( $files ) );
		$this->assertFalse( $r['ok'] );
	}

	public function test_archive_rejects_fake_images() {
		$files                   = $this->files();
		$files['media/logo.png'] = '<?php echo 1; ?>';
		$manifest                = json_encode( Manifest::build( array(), $files, array() ) );
		$r                       = Archive::read( $this->zip( array( 'manifest.json' => $manifest ) + $files ) );
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'not the image', implode( ' ', $r['errors'] ) );
	}

	public function test_sniff() {
		$this->assertSame( 'image/png', Archive::sniff( self::png() ) );
		$this->assertSame( 'image/jpeg', Archive::sniff( "\xFF\xD8\xFF\xE0rest" ) );
		$this->assertSame( 'image/webp', Archive::sniff( 'RIFF0000WEBPVP8 ' ) );
		$this->assertSame( '', Archive::sniff( '<svg/>' ) );
	}

	public function test_content_round_trip() {
		$html = '<!-- wp:image {"id":12,"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="https://a.test/wp-content/uploads/2026/12/hero-1024x512.jpg" class="wp-image-12"/></figure><!-- /wp:image -->'
			. '<!-- wp:cover {"url":"https://a.test/wp-content/uploads/2026/12/hero.jpg","id":12} --><div class="wp-block-cover"></div><!-- /wp:cover -->'
			. '<!-- wp:paragraph --><p><a href="https://a.test/about/">About</a> <a href="https://a.test/?page_id=7">Team</a> <a href="https://a.test/elsewhere/">Other</a> <img src="https://a.test/wp-content/uploads/x.jpg" class="wp-image-99"/></p><!-- /wp:paragraph -->';
		$media = array(
			12 => array(
				'file' => 'hero.jpg',
				'urls' => array( 'https://a.test/wp-content/uploads/2026/12/hero.jpg', 'https://a.test/wp-content/uploads/2026/12/hero-1024x512.jpg' ),
			),
		);
		$out   = Content::export( $html, $media, array( 'https://a.test/about/' => 'about' ), array( 7 => 'team' ), 'https://a.test/' );

		$this->assertStringNotContainsString( 'a.test/wp-content/uploads/2026', $out );
		$this->assertStringContainsString( '"id":{{forj-id:hero.jpg}}', $out );
		$this->assertStringContainsString( 'wp-image-{{forj-id:hero.jpg}}', $out );
		$this->assertStringContainsString( 'href="forj://page/about"', $out );
		$this->assertStringContainsString( 'href="forj://page/team"', $out );
		$this->assertStringContainsString( 'https://a.test/elsewhere/', $out, 'Pages outside the package keep their address.' );
		$this->assertStringContainsString( 'wp-image-99', $out, 'Images outside the package are left alone.' );

		$in = Content::import(
			$out,
			array(
				'hero.jpg' => array(
					'id'  => 501,
					'url' => 'https://b.test/wp-content/uploads/hero.jpg',
				),
			),
			array( 'about' => 'https://b.test/?page_id=40' ),
			'https://b.test/'
		);
		$this->assertStringContainsString( '{"id":501,"sizeSlug":"large"}', $in );
		$this->assertStringContainsString( 'class="wp-image-501"', $in );
		$this->assertStringContainsString( '"url":"https://b.test/wp-content/uploads/hero.jpg","id":501', $in );
		$this->assertStringContainsString( 'href="https://b.test/?page_id=40"', $in );
		$this->assertStringContainsString( 'href="https://b.test/">Team', $in, 'Links to pages that did not come along go home.' );
		$this->assertStringNotContainsString( 'forj', $in );
	}

	public function test_attachment_ids() {
		$html = '<!-- wp:image {"id":5} --><img class="wp-image-5"/><!-- /wp:image --><!-- wp:media-text {"mediaId":8,"mediaType":"image"} --><!-- /wp:media-text --><!-- wp:navigation {"ref":3} /-->';
		$this->assertSame( array( 5, 8 ), Content::attachment_ids( $html ) );
	}

	public function test_plugin_blocks_and_media_names() {
		$this->assertSame( array( 'w87-lumi', 'woocommerce' ), Packages::plugin_blocks( '<!-- wp:woocommerce/cart /--><!-- wp:w87-lumi/gallery /--><!-- wp:core/x /--><!-- wp:w87-lumi/x /-->' ) );
		$this->assertSame( 'hero.jpg', Packages::pick_media_name( 'Hero.JPG', 4, array() ) );
		$this->assertSame( '4-hero.jpg', Packages::pick_media_name( 'hero.jpg', 4, array( 'hero.jpg' ) ) );
		$this->assertSame( 'image.png', Packages::pick_media_name( 'ü.png', 9, array() ) );
	}

	public function test_screen_queue_and_activity() {
		$this->assertSame( 'active', \W87\Core\Admin\Forj::queue( 'on-track' ) );
		$this->assertSame( 'active', \W87\Core\Admin\Forj::queue( 'at-risk' ) );
		$this->assertSame( 'queued', \W87\Core\Admin\Forj::queue( 'planning' ) );
		$this->assertSame( 'queued', \W87\Core\Admin\Forj::queue( '' ) );
		$this->assertSame( 'ready', \W87\Core\Admin\Forj::queue( 'completed' ) );
		$rows = \W87\Core\Admin\Forj::activity(
			array( array( 'name' => 'A', 'built' => 10 ) ),
			array( array( 'name' => 'A', 'time' => 20, 'undone' => 30 ) )
		);
		$this->assertSame( array( 30, 20, 10 ), wp_list_pluck_test( $rows ) );
		$this->assertSame( 'overview', \W87\Core\Admin\Forj::tab( 'nope' ) );
		$this->assertSame( 'deploy', \W87\Core\Admin\Forj::tab( 'deploy' ) );
	}

	public function test_link_signature_covers_time_route_and_checksum() {
		$key = str_repeat( 'k', 48 );
		$sha = hash( 'sha256', 'package' );
		$sig = \W87\Core\Forj\Link::sign( $key, 1000, '/remote/receive', $sha );
		$this->assertTrue( \W87\Core\Forj\Link::valid( $key, 1000, '/remote/receive', $sha, $sig, 1100 ) );
		$this->assertFalse( \W87\Core\Forj\Link::valid( $key, 1000, '/remote/receive', hash( 'sha256', 'other' ), $sig, 1100 ), 'swapped body' );
		$this->assertFalse( \W87\Core\Forj\Link::valid( $key, 1000, '/remote/info', $sha, $sig, 1100 ), 'other route' );
		$this->assertFalse( \W87\Core\Forj\Link::valid( $key, 1000, '/remote/receive', $sha, $sig, 1301 ), 'too old' );
		$this->assertFalse( \W87\Core\Forj\Link::valid( 'other-key', 1000, '/remote/receive', $sha, $sig, 1100 ), 'wrong key' );
		$this->assertFalse( \W87\Core\Forj\Link::valid( '', 1000, '/remote/receive', $sha, \W87\Core\Forj\Link::sign( '', 1000, '/remote/receive', $sha ), 1100 ), 'no key' );
		// Not interchangeable with the read-only route signatures.
		$this->assertNotSame( hash_hmac( 'sha256', "1000\n/remote/receive", $key ), $sig );
	}

	public function test_link_addresses_versions_and_messages() {
		$this->assertTrue( \W87\Core\Forj\Link::allowed_url( 'https://client.example.com' ) );
		$this->assertTrue( \W87\Core\Forj\Link::allowed_url( 'http://localhost:8088' ) );
		$this->assertTrue( \W87\Core\Forj\Link::allowed_url( 'http://studio.test' ) );
		$this->assertFalse( \W87\Core\Forj\Link::allowed_url( 'http://client.example.com' ) );
		$this->assertFalse( \W87\Core\Forj\Link::allowed_url( 'ftp://client.example.com' ) );
		$this->assertFalse( \W87\Core\Forj\Link::allowed_url( 'nope' ) );
		$this->assertTrue( \W87\Core\Forj\Link::can_receive( '' ) );
		$this->assertTrue( \W87\Core\Forj\Link::can_receive( '0.26.0' ) );
		$this->assertTrue( \W87\Core\Forj\Link::can_receive( '1.0.0' ) );
		$this->assertFalse( \W87\Core\Forj\Link::can_receive( '0.25.0' ) );
		$this->assertStringContainsString( '0.26.0', \W87\Core\Forj\Link::problem( 404 ) );
		$this->assertStringContainsString( 'larger', \W87\Core\Forj\Link::problem( 413 ) );
		$this->assertSame( 'Closed.', \W87\Core\Forj\Link::problem( 403, 'Closed.' ) );
		$this->assertStringContainsString( '500', \W87\Core\Forj\Link::problem( 500 ) );
	}

	public function test_inbox_entry_and_delivered_sends() {
		$read  = array(
			'manifest' => array(
				'name'     => 'Studio starter',
				'source'   => 'https://core.example.com/',
				'built'    => '2026-12-12T10:00:00+00:00',
				'sections' => array( 'brand', 'pages', 'media' ),
			),
			'files'    => array(
				'brand.json'      => '{}',
				'pages/home.json' => '{}',
				'pages/about.json' => '{}',
				'media/a.png'     => 'x',
			),
		);
		$sha   = hash( 'sha256', 'pkg' );
		$entry = \W87\Core\Forj\Inbox::entry( $read, $sha, 1234, 'https://core.example.com/', 99 );
		$this->assertSame( 'in-' . substr( $sha, 0, 16 ), $entry['id'] );
		$this->assertSame( 2, $entry['pages'] );
		$this->assertSame( 1, $entry['images'] );
		$this->assertSame( 0, $entry['deployed'] );
		$this->assertSame( 99, $entry['received'] );

		$p = array(
			'sent' => array(
				array( 'site' => 'b', 'name' => 'B', 'ok' => false ),
				array( 'site' => 'a', 'name' => 'A new', 'ok' => true, 'time' => 3 ),
				array( 'site' => 'a', 'name' => 'A old', 'ok' => true, 'time' => 1 ),
			),
		);
		$to = Packages::delivered( $p );
		$this->assertSame( array( 'a' ), array_keys( $to ) );
		$this->assertSame( 'A new', $to['a']['name'] );
		$this->assertSame( array(), Packages::delivered( array() ) );
	}

	public function test_sent_messages() {
		$this->assertStringContainsString( 'waiting for review on Client', \W87\Core\Admin\Forj::sent_message( 'Kit', 'Client', array( 'received' => true ) ) );
		$this->assertStringContainsString( 'already waiting', \W87\Core\Admin\Forj::sent_message( 'Kit', 'Client', array( 'existing' => true, 'deployed' => 0 ) ) );
		$this->assertStringContainsString( 'deployed it', \W87\Core\Admin\Forj::sent_message( 'Kit', 'Client', array( 'existing' => true, 'deployed' => 5 ) ) );
	}

	public function test_activity_includes_sends_and_received() {
		$rows = \W87\Core\Admin\Forj::activity(
			array(
				array(
					'name'  => 'A',
					'built' => 10,
					'sent'  => array(
						array( 'name' => 'Client', 'time' => 40, 'ok' => true ),
						array( 'name' => 'Client', 'time' => 30, 'ok' => false ),
					),
				),
			),
			array(),
			6,
			array( array( 'name' => 'B', 'received' => 50, 'from' => 'https://hub.example.com/', 'source' => '' ) )
		);
		$this->assertSame( array( 50, 40, 30, 10 ), wp_list_pluck_test( $rows ) );
		$this->assertSame( 'warn', $rows[2]['kind'] );
		$this->assertStringContainsString( 'hub.example.com', $rows[0]['text'] );
	}
}

function wp_list_pluck_test( array $rows ) {
	return array_map(
		static function ( $r ) {
			return $r['time'];
		},
		$rows
	);
}
