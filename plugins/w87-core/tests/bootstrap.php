<?php
/**
 * Unit test bootstrap. Uses Brain Monkey, so no WordPress install is needed.
 *
 * Run: composer require --dev phpunit/phpunit:^9.6 brain/monkey:^2.6 yoast/phpunit-polyfills:^2.0
 *      vendor/bin/phpunit
 */

$w87_core_autoload = getenv( 'W87_CORE_VENDOR' ) ? getenv( 'W87_CORE_VENDOR' ) . '/autoload.php' : dirname( __DIR__ ) . '/vendor/autoload.php';
require_once $w87_core_autoload;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'W87_CORE_VERSION' ) ) {
	define( 'W87_CORE_VERSION', '0.4.0' );
	define( 'W87_CORE_DIR', dirname( __DIR__ ) . '/' );
	define( 'W87_CORE_FILE', dirname( __DIR__ ) . '/w87-core.php' );
	define( 'W87_CORE_URL', 'https://example.test/wp-content/plugins/w87-core/' );
}

require_once dirname( __DIR__ ) . '/src/Autoloader.php';
\W87\Core\Autoloader::register( dirname( __DIR__ ) . '/src/' );

abstract class W87_Core_TestCase extends \PHPUnit\Framework\TestCase {
	protected function setUp(): void {
		parent::setUp();
		\Brain\Monkey\setUp();
		\Brain\Monkey\Functions\stubTranslationFunctions();
		\Brain\Monkey\Functions\stubEscapeFunctions();
		\Brain\Monkey\Functions\stubs(
			array(
				'untrailingslashit' => static function ( $s ) {
					return rtrim( $s, '/\\' );
				},
				'_doing_it_wrong'   => null,
				'wp_strip_all_tags' => static function ( $s ) {
					return strip_tags( (string) $s );
				},
			)
		);
	}

	protected function tearDown(): void {
		\Brain\Monkey\tearDown();
		parent::tearDown();
	}
}
