<?php
/**
 * Activation and upgrade routines.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the stored version and settings in step with the code.
 */
final class Installer {

	const VERSION_OPTION  = 'w87_core_version';
	const PREVIOUS_OPTION = 'w87_core_previous_version';

	/**
	 * Runs on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::maybe_upgrade();
	}

	/**
	 * Store defaults and the current version. Redirects stay off.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$stored = get_option( self::VERSION_OPTION, '' );
		if ( W87_CORE_VERSION === $stored ) {
			return;
		}
		// 0.1.0 stored nothing, so an empty value means an upgrade from 0.1.0 or a new install.
		update_option( self::PREVIOUS_OPTION, '' === $stored ? '0.1.0-or-new' : $stored, false );
		if ( false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, Settings::defaults(), '', true );
		}
		Migrations::run();
		update_option( self::VERSION_OPTION, W87_CORE_VERSION, true );
	}
}
