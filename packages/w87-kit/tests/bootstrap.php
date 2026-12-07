<?php
/**
 * W87 Kit unit tests. Brain Monkey stands in for WordPress.
 */
require_once getenv( 'W87_KIT_VENDOR' ) ? getenv( 'W87_KIT_VENDOR' ) . '/autoload.php' : dirname( __DIR__, 3 ) . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once dirname( __DIR__ ) . '/src/Settings.php';

abstract class W87_Kit_TestCase extends \PHPUnit\Framework\TestCase {
	/** @var array Fake options table. */
	protected $options = array();

	protected function setUp(): void {
		parent::setUp();
		\Brain\Monkey\setUp();
		$this->options = array();
		$opts          = &$this->options;
		\Brain\Monkey\Functions\stubs(
			array(
				'get_option'             => static function ( $k, $d = false ) use ( &$opts ) {
					return array_key_exists( $k, $opts ) ? $opts[ $k ] : $d;
				},
				'update_option'          => static function ( $k, $v ) use ( &$opts ) {
					$opts[ $k ] = $v;
					return true;
				},
				'delete_option'          => static function ( $k ) use ( &$opts ) {
					unset( $opts[ $k ] );
					return true;
				},
				'wp_parse_args'          => static function ( $a, $d ) {
					return array_merge( $d, (array) $a );
				},
				'wp_unslash'             => static function ( $v ) {
					return is_array( $v ) ? array_map( 'stripslashes_deep_test', $v ) : stripslashes( $v );
				},
				'sanitize_key'           => static function ( $k ) {
					return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
				},
				'sanitize_hex_color'     => static function ( $c ) {
					return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $c ) ? $c : null;
				},
				'absint'                 => static function ( $v ) {
					return abs( (int) $v );
				},
				'sanitize_textarea_field' => static function ( $v ) {
					return trim( strip_tags( (string) $v ) );
				},
			)
		);
	}

	protected function tearDown(): void {
		\Brain\Monkey\tearDown();
		parent::tearDown();
	}
}

function stripslashes_deep_test( $v ) {
	return is_array( $v ) ? array_map( 'stripslashes_deep_test', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v );
}
