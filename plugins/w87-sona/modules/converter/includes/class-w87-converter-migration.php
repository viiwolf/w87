<?php
/**
 * One-time upgrade from the plugin's earlier identifiers (1.x) to the W87 ones (2.0).
 *
 * Every earlier identifier lives in this file only, so the rest of the plugin uses
 * W87 names. Nothing is deleted from the Media Library: settings, image records,
 * backed-up originals and the uploads/.htaccess rule are carried over.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class W87_Converter_Migration {

	const DONE_OPTION   = 'w87c_migrated';
	const BACKUP_OPTION = 'w87c_backup_dir';

	/** Earlier plugin file, used only to switch the earlier copy off. */
	const OLD_PLUGIN = 'wolfshark-webp/wolfshark-webp.php';

	/** Earlier option names => W87 option names. */
	const OPTIONS = array(
		'wsw_settings'       => 'w87c_settings',
		'wsw_video_settings' => 'w87c_video_settings',
	);

	const OLD_META_PREFIX = '_wsw_';
	const NEW_META_PREFIX = '_w87c_';
	const OLD_MARKER      = 'Wolf Shark WebP';
	const OLD_CRON        = 'wsw_video_check';
	const OLD_PAGE        = 'wolfshark-webp';
	const OLD_DIRS        = array(
		'wsw-originals'  => 'w87c-originals',
		'wsw-video-jobs' => 'w87c-video-jobs',
	);

	public static function hooks() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_run' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'redirect_old_page' ) );
	}

	/** Run once per site. Cheap check on every load: one autoloaded option. */
	public static function maybe_run() {
		if ( get_option( self::DONE_OPTION ) ) {
			return;
		}
		self::run();
	}

	/**
	 * Carry everything over. Safe to run twice: each step only acts on what is still
	 * under an earlier name.
	 *
	 * @return array<string,mixed> What was done, for the record and for tests on a real site.
	 */
	public static function run() {
		global $wpdb;
		$report = array();

		// 1. Make sure the earlier copy is not running next to this one.
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( self::OLD_PLUGIN ) ) {
			deactivate_plugins( self::OLD_PLUGIN, true );
			$report['old_plugin'] = 'deactivated';
		}

		// 2. Settings.
		foreach ( self::OPTIONS as $old => $new ) {
			$value = get_option( $old, null );
			if ( null === $value ) {
				continue;
			}
			if ( false === get_option( $new, false ) ) {
				update_option( $new, $value );
			}
			delete_option( $old );
			$report['options'][] = $new;
		}

		// 3. Image and video records on attachments (one query, keys only; values untouched).
		$like                  = $wpdb->esc_like( self::OLD_META_PREFIX ) . '%';
		$report['meta_rows']   = (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_key = CONCAT( %s, SUBSTRING( meta_key, %d ) ) WHERE meta_key LIKE %s",
				self::NEW_META_PREFIX,
				strlen( self::OLD_META_PREFIX ) + 1,
				$like
			)
		);
		if ( $report['meta_rows'] > 0 ) {
			wp_cache_flush();
		}

		// 4. Folders in uploads: renamed in place (same disk, no copying). If a rename is not
		// possible, the earlier backup folder keeps being used, so restores still work.
		$base = trailingslashit( wp_normalize_path( wp_get_upload_dir()['basedir'] ) );
		foreach ( self::OLD_DIRS as $old => $new ) {
			if ( ! is_dir( $base . $old ) ) {
				continue;
			}
			if ( ! file_exists( $base . $new ) && @rename( $base . $old, $base . $new ) ) { // phpcs:ignore
				$report['dirs'][ $old ] = 'renamed';
				continue;
			}
			$report['dirs'][ $old ] = 'kept';
			if ( 'wsw-originals' === $old ) {
				update_option( self::BACKUP_OPTION, $old, false );
			}
		}

		// 5. Server rule: remove the earlier block; the W87 block is written by sync_htaccess().
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		$htaccess = $base . '.htaccess';
		if ( file_exists( $htaccess ) && wp_is_writable( $htaccess ) ) {
			$contents = (string) file_get_contents( $htaccess ); // phpcs:ignore
			if ( false !== strpos( $contents, '# BEGIN ' . self::OLD_MARKER ) ) {
				insert_with_markers( $htaccess, self::OLD_MARKER, array() );
				self::strip_empty_block( $htaccess, self::OLD_MARKER );
				$report['htaccess'] = 'moved';
			}
		}
		if ( class_exists( 'W87_Converter', false ) ) {
			W87_Converter::instance()->sync_htaccess();
		}

		// 6. Scheduled video check.
		if ( wp_next_scheduled( self::OLD_CRON ) ) {
			wp_clear_scheduled_hook( self::OLD_CRON );
			if ( class_exists( 'W87_Converter_Video', false ) && ! wp_next_scheduled( W87_Converter_Video::CHECK_HOOK ) ) {
				wp_schedule_single_event( time() + 60, W87_Converter_Video::CHECK_HOOK );
			}
			$report['cron'] = 'moved';
		}

		$report['time'] = time();
		update_option( self::DONE_OPTION, $report, true );
		return $report;
	}

	/** insert_with_markers() leaves empty BEGIN/END lines; remove them. */
	private static function strip_empty_block( $path, $marker ) {
		$contents = (string) file_get_contents( $path ); // phpcs:ignore
		$pattern  = '/\n?# BEGIN ' . preg_quote( $marker, '/' ) . '\s*# END ' . preg_quote( $marker, '/' ) . '\n?/';
		$cleaned  = preg_replace( $pattern, "\n", $contents );
		if ( is_string( $cleaned ) && $cleaned !== $contents ) {
			file_put_contents( $path, ltrim( $cleaned, "\n" ) ); // phpcs:ignore
		}
	}

	/** Bookmarks to the earlier admin page still open the converter. */
	public static function redirect_old_page() {
		if ( isset( $_GET['page'] ) && self::OLD_PAGE === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( admin_url( 'upload.php?page=w87-converter' ) );
			exit;
		}
	}

	/**
	 * Undo the rename before going back to 1.5.1. Run it with WP-CLI:
	 * wp eval 'W87_Converter_Migration::reverse();'
	 * then install 1.5.1. Files, settings and records go back to their earlier names.
	 *
	 * @return array<string,mixed>
	 */
	public static function reverse() {
		global $wpdb;
		$report = array();
		foreach ( self::OPTIONS as $old => $new ) {
			$value = get_option( $new, null );
			if ( null !== $value ) {
				update_option( $old, $value );
				delete_option( $new );
				$report['options'][] = $old;
			}
		}
		$report['meta_rows'] = (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_key = CONCAT( %s, SUBSTRING( meta_key, %d ) ) WHERE meta_key LIKE %s",
				self::OLD_META_PREFIX,
				strlen( self::NEW_META_PREFIX ) + 1,
				$wpdb->esc_like( self::NEW_META_PREFIX ) . '%'
			)
		);
		$base = trailingslashit( wp_normalize_path( wp_get_upload_dir()['basedir'] ) );
		foreach ( self::OLD_DIRS as $old => $new ) {
			if ( is_dir( $base . $new ) && ! file_exists( $base . $old ) && @rename( $base . $new, $base . $old ) ) { // phpcs:ignore
				$report['dirs'][ $new ] = 'renamed back';
			}
		}
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		$htaccess = $base . '.htaccess';
		if ( file_exists( $htaccess ) && wp_is_writable( $htaccess ) && class_exists( 'W87_Converter', false ) ) {
			$rules = ( 'htaccess' === W87_Converter::effective_delivery() ) ? W87_Converter::htaccess_rules() : array();
			insert_with_markers( $htaccess, W87_Converter::MARKER, array() );
			self::strip_empty_block( $htaccess, W87_Converter::MARKER );
			insert_with_markers( $htaccess, self::OLD_MARKER, $rules );
		}
		wp_clear_scheduled_hook( 'w87c_video_check' );
		delete_option( self::DONE_OPTION );
		delete_option( self::BACKUP_OPTION );
		wp_cache_flush();
		return $report;
	}
}
