<?php
/**
 * PSR-4 style autoloader for the W87\Core namespace.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Maps W87\Core\Foo\Bar to src/Foo/Bar.php.
 */
final class Autoloader {

	/**
	 * Base directory with a trailing slash.
	 *
	 * @var string
	 */
	private static $base = '';

	/**
	 * Register the autoloader.
	 *
	 * @param string $base Base directory of the namespace.
	 * @return void
	 */
	public static function register( $base ) {
		self::$base = $base;
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file when it belongs to this namespace.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function load( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		if ( ! preg_match( '/^[A-Za-z0-9_\\\\]+$/', $relative ) ) {
			return;
		}
		$file = self::$base . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
