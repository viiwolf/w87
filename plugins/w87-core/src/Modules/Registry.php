<?php
/**
 * Registry of Command Center modules.
 *
 * @package W87Core
 */

namespace W87\Core\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Holds modules, filters them per user and renders each inside an error guard.
 */
final class Registry {

	/**
	 * Registered modules keyed by id.
	 *
	 * @var array<string,Module>
	 */
	private $modules = array();

	/**
	 * Register a module. The first module with an id wins.
	 *
	 * @param Module $module Module.
	 * @return bool True when registered.
	 */
	public function register( Module $module ) {
		$id = (string) $module->id();
		if ( '' === $id || ! preg_match( '/^[a-z0-9][a-z0-9-]*$/', $id ) ) {
			self::doing_it_wrong( sprintf( 'Module id "%s" must use lowercase letters, numbers and dashes.', $id ) );
			return false;
		}
		if ( isset( $this->modules[ $id ] ) ) {
			self::doing_it_wrong( sprintf( 'A module with the id "%s" is already registered.', $id ) );
			return false;
		}
		$this->modules[ $id ] = $module;
		return true;
	}

	/**
	 * Remove a module.
	 *
	 * @param string $id Module id.
	 * @return void
	 */
	public function unregister( $id ) {
		unset( $this->modules[ $id ] );
	}

	/**
	 * Get a module.
	 *
	 * @param string $id Module id.
	 * @return Module|null
	 */
	public function get( $id ) {
		return isset( $this->modules[ $id ] ) ? $this->modules[ $id ] : null;
	}

	/**
	 * All modules sorted by priority, then id.
	 *
	 * @return Module[]
	 */
	public function all() {
		$modules = array_values( $this->modules );
		usort(
			$modules,
			static function ( Module $a, Module $b ) {
				$order = (int) $a->priority() <=> (int) $b->priority();
				return 0 !== $order ? $order : strcmp( $a->id(), $b->id() );
			}
		);
		return $modules;
	}

	/**
	 * Modules for a view, an area and a permission check.
	 *
	 * @param string   $view    Experience: studio or client.
	 * @param string   $area    Area: main or side. Empty for all.
	 * @param callable $can     Receives a capability, returns bool.
	 * @return Module[]
	 */
	public function for_view( $view, $area, callable $can ) {
		$out = array();
		foreach ( $this->all() as $module ) {
			if ( ! in_array( $view, (array) $module->experiences(), true ) ) {
				continue;
			}
			if ( '' !== $area && $area !== $module->area() ) {
				continue;
			}
			if ( ! $can( $module->capability() ) ) {
				continue;
			}
			$out[] = $module;
		}
		return $out;
	}

	/**
	 * Render a module. An error inside the module is contained to its own card.
	 *
	 * @param Module  $module  Module.
	 * @param Context $context Context.
	 * @return string HTML.
	 */
	public function render( Module $module, Context $context ) {
		$level = ob_get_level();
		ob_start();
		try {
			$module->render( $context );
			return (string) ob_get_clean();
		} catch ( \Throwable $error ) {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Logged only in debug mode.
				error_log( sprintf( 'W87 Core: module "%s" failed: %s', $module->id(), $error->getMessage() ) );
			}
			return '<div class="w87-empty w87-empty--error" role="status"><strong>'
				. esc_html__( 'This section could not load.', 'w87-core' )
				. '</strong><span>'
				. esc_html__( 'The rest of the Command Center still works. Details are in the PHP error log when debug logging is on.', 'w87-core' )
				. '</span></div>';
		}
	}

	/**
	 * Report a developer mistake without breaking the page.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private static function doing_it_wrong( $message ) {
		if ( function_exists( '_doing_it_wrong' ) ) {
			_doing_it_wrong( __CLASS__ . '::register', esc_html( $message ), '0.2.0' );
		}
	}
}
