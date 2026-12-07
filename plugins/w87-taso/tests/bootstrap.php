<?php
/**
 * Unit test bootstrap. Uses Brain Monkey, so no WordPress install is needed.
 *
 * Run from the repository root: W87_TASO_VENDOR=vendor vendor/bin/phpunit -c plugins/w87-taso/phpunit.xml.dist
 */

$w87_taso_autoload = getenv( 'W87_TASO_VENDOR' ) ? getenv( 'W87_TASO_VENDOR' ) . '/autoload.php' : dirname( __DIR__, 3 ) . '/vendor/autoload.php';
require_once $w87_taso_autoload;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
define( 'W87_TASO_VERSION', '0.1.1' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'ARRAY_A', 'ARRAY_A' );

// Minimal stand-ins for the WordPress classes Taso touches.
class WP_Error {
	private $code;
	private $message;
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_message() {
		return $this->message;
	}
	public $data;
}
class WP_Post {
}
class WP_REST_Posts_Controller {
	public $post_type;
	public function __construct( $post_type ) {
		$this->post_type = $post_type;
	}
	public function get_items_permissions_check( $request ) {
		return true;
	}
	public function get_item_permissions_check( $request ) {
		return true;
	}
}
class W87_Taso_Fake_Role {
	public $caps = array();
	public function has_cap( $cap ) {
		return ! empty( $this->caps[ $cap ] );
	}
	public function add_cap( $cap ) {
		$this->caps[ $cap ] = true;
	}
	public function remove_cap( $cap ) {
		unset( $this->caps[ $cap ] );
	}
}

$w87_taso_src = dirname( __DIR__ ) . '/src/';
foreach ( array( 'Money', 'Capabilities', 'PostTypes', 'Installer', 'Privacy', 'Plugin', 'PrivateRestController' ) as $w87_taso_class ) {
	require_once $w87_taso_src . $w87_taso_class . '.php';
}

abstract class W87_Taso_TestCase extends \PHPUnit\Framework\TestCase {
	protected function setUp(): void {
		parent::setUp();
		\Brain\Monkey\setUp();
		\Brain\Monkey\Functions\stubTranslationFunctions();
		\Brain\Monkey\Functions\stubEscapeFunctions();
		\Brain\Monkey\Functions\stubs(
			array(
				'is_wp_error'   => static function ( $thing ) {
					return $thing instanceof WP_Error;
				},
				'sanitize_title' => static function ( $s ) {
					return strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', (string) $s ), '-' ) );
				},
			)
		);
	}

	protected function tearDown(): void {
		\Brain\Monkey\tearDown();
		parent::tearDown();
	}
}
