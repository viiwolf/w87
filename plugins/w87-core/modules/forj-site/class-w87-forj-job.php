<?php
/**
 * Long work done in short steps, so no request runs out of time: making a
 * package or backup (database, then files, then checks), and restoring one
 * (files, then database into side tables, then one atomic swap that can be
 * undone). The screen calls step() again and again until the job is done.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Jobs.
 */
final class W87_Forj_Job {

	const OPTION = 'w87_forj_job';
	const UNDO   = 'w87_forj_undo';
	const NEW    = 'fjn_';
	const OLD    = 'fjo_';
	const BUDGET = 8.0;

	/**
	 * The current job.
	 *
	 * @return array|null
	 */
	public static function current() {
		$j = get_option( self::OPTION );
		return is_array( $j ) ? $j : null;
	}

	/**
	 * Save job state.
	 *
	 * @param array|null $j Job, or null to clear.
	 * @return void
	 */
	private static function save( $j ) {
		if ( null === $j ) {
			delete_option( self::OPTION );
			return;
		}
		update_option( self::OPTION, $j, false );
	}

	/**
	 * Is a job running (and not stale)?
	 *
	 * @return bool
	 */
	public static function busy() {
		$j = self::current();
		return $j && ! in_array( $j['state'], array( 'done', 'failed' ), true ) && ( time() - (int) $j['touched'] ) < 15 * MINUTE_IN_SECONDS;
	}

	/**
	 * Start a package or backup.
	 *
	 * @param array $in kind (package|backup), label, reason, include (db, themes, plugins, uploads).
	 * @return array|WP_Error Job.
	 */
	public static function start_package( array $in ) {
		global $wpdb;
		if ( self::busy() ) {
			return new WP_Error( 'w87_forj_busy', __( 'Another Forj job is running. Wait for it to finish.', 'w87-core' ) );
		}
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'w87_forj_zip', __( 'This server has no ZipArchive (PHP zip extension). Ask your host to turn it on.', 'w87-core' ) );
		}
		$kind = isset( $in['kind'] ) && 'backup' === $in['kind'] ? 'backup' : 'package';
		$inc  = array();
		foreach ( array( 'db', 'themes', 'plugins', 'uploads' ) as $k ) {
			$inc[ $k ] = 'backup' === $kind || ! isset( $in['include'] ) || ! empty( $in['include'][ $k ] );
		}
		if ( ! array_filter( $inc ) ) {
			return new WP_Error( 'w87_forj_empty', __( 'Choose at least one thing to include.', 'w87-core' ) );
		}
		$id = W87_Forj_Store::new_id();
		wp_mkdir_p( W87_Forj_Store::path( $id ) );
		$like   = $wpdb->esc_like( $wpdb->prefix ) . '%';
		$tables = $inc['db'] ? array_values( array_filter( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) ), array( __CLASS__, 'own_table' ) ) ) : array(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$theme  = wp_get_theme();
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = array();
		foreach ( get_plugins() as $file => $p ) {
			$plugins[] = array(
				'file'    => $file,
				'name'    => $p['Name'],
				'version' => $p['Version'],
				'php'     => isset( $p['RequiresPHP'] ) ? $p['RequiresPHP'] : '',
				'wp'      => isset( $p['RequiresWP'] ) ? $p['RequiresWP'] : '',
				'active'  => is_plugin_active( $file ),
			);
		}
		$label = sanitize_text_field( isset( $in['label'] ) ? $in['label'] : '' );
		W87_Forj_Store::write_manifest(
			array(
				'id'      => $id,
				'kind'    => $kind,
				'label'   => '' !== $label ? $label : ( 'backup' === $kind ? __( 'Backup', 'w87-core' ) : get_bloginfo( 'name' ) . ' ' . wp_date( 'M j' ) ),
				'reason'  => sanitize_text_field( isset( $in['reason'] ) ? $in['reason'] : '' ),
				'status'  => 'building',
				'created' => gmdate( 'Y-m-d H:i:s' ),
				'by'      => get_current_user_id(),
				'site'    => home_url(),
				'siteurl' => site_url(),
				'name'    => get_bloginfo( 'name' ),
				'wp'      => get_bloginfo( 'version' ),
				'db'      => (int) get_option( 'db_version' ),
				'php'     => PHP_VERSION,
				'prefix'  => $wpdb->prefix,
				'forj'    => W87_CORE_VERSION,
				'theme'   => array(
					'name'       => $theme->get( 'Name' ),
					'version'    => $theme->get( 'Version' ),
					'stylesheet' => $theme->get_stylesheet(),
					'template'   => $theme->get_template(),
				),
				'plugins' => $plugins,
				'include' => $inc,
				'tables'  => array(),
				'files'   => 0,
				'hash'    => array(),
			)
		);
		$job = array(
			'type'    => 'package',
			'id'      => $id,
			'state'   => $inc['db'] ? 'db' : 'list',
			'tables'  => $tables,
			'ti'      => 0,
			'offset'  => 0,
			'rows'    => array(),
			'fi'      => 0,
			'files'   => 0,
			'done'    => 0,
			'total'   => 0,
			'message' => __( 'Starting', 'w87-core' ),
			'started' => time(),
			'touched' => time(),
			'user'    => get_current_user_id(),
		);
		file_put_contents( W87_Forj_Store::path( $id ) . '/database.sql', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		self::save( $job );
		return $job;
	}

	/**
	 * Is this table this site's (and not a Forj side table)?
	 *
	 * @param string $t Table.
	 * @return bool
	 */
	public static function own_table( $t ) {
		return 0 !== strpos( $t, self::NEW ) && 0 !== strpos( $t, self::OLD ) && 0 !== strpos( $t, 'fjx_' );
	}

	/**
	 * Start a restore of a backup or package onto this site.
	 *
	 * @param string $id Package.
	 * @return array|WP_Error
	 */
	public static function start_restore( $id ) {
		if ( self::busy() ) {
			return new WP_Error( 'w87_forj_busy', __( 'Another Forj job is running. Wait for it to finish.', 'w87-core' ) );
		}
		$m = W87_Forj_Store::manifest( $id );
		if ( ! $m || 'ready' !== $m['status'] ) {
			return new WP_Error( 'w87_forj_missing', __( 'That backup is not complete.', 'w87-core' ) );
		}
		$check = W87_Forj_Checks::integrity( $m );
		if ( 'passed' !== $check['status'] ) {
			return new WP_Error( 'w87_forj_integrity', $check['detail'] );
		}
		$zip = W87_Forj_Store::path( $id ) . '/files.zip';
		$job = array(
			'type'    => 'restore',
			'id'      => $m['id'],
			'state'   => file_exists( $zip ) ? 'files' : 'db',
			'fi'      => 0,
			'offset'  => 0,
			'lines'   => 0,
			'tables'  => array(),
			'done'    => 0,
			'total'   => (int) $m['files'],
			'message' => __( 'Starting', 'w87-core' ),
			'started' => time(),
			'touched' => time(),
			'user'    => get_current_user_id(),
		);
		self::save( $job );
		return $job;
	}

	/**
	 * Do as much of the current job as fits in the time budget.
	 *
	 * @return array|WP_Error Job.
	 */
	public static function step() {
		$j = self::current();
		if ( ! $j || in_array( $j['state'], array( 'done', 'failed' ), true ) ) {
			return $j ? $j : new WP_Error( 'w87_forj_none', __( 'No job is running.', 'w87-core' ) );
		}
		if ( get_transient( 'w87_forj_step' ) ) {
			return $j;
		}
		set_transient( 'w87_forj_step', 1, 60 );
		$until = microtime( true ) + self::BUDGET;
		try {
			$j = 'package' === $j['type'] ? self::package_step( $j, $until ) : self::restore_step( $j, $until );
		} catch ( Throwable $e ) {
			$j['state']   = 'failed';
			$j['message'] = $e->getMessage();
			if ( 'package' === $j['type'] ) {
				$m = W87_Forj_Store::manifest( $j['id'] );
				if ( $m ) {
					$m['status'] = 'failed';
					$m['error']  = $e->getMessage();
					W87_Forj_Store::write_manifest( $m );
				}
			}
		}
		$j['touched'] = time();
		self::save( $j );
		delete_transient( 'w87_forj_step' );
		return $j;
	}

	/**
	 * Clear a finished or stuck job.
	 *
	 * @return void
	 */
	public static function clear() {
		$j = self::current();
		if ( $j && 'package' === $j['type'] && ! in_array( $j['state'], array( 'done' ), true ) ) {
			$m = W87_Forj_Store::manifest( $j['id'] );
			if ( $m && 'ready' !== $m['status'] ) {
				W87_Forj_Store::delete( $j['id'] );
			}
		}
		self::save( null );
		delete_transient( 'w87_forj_step' );
	}

	/* Package ------------------------------------------------------------ */

	/**
	 * Package work.
	 *
	 * @param array $j     Job.
	 * @param float $until Stop time.
	 * @return array
	 * @throws RuntimeException On write errors.
	 */
	private static function package_step( array $j, $until ) {
		global $wpdb;
		$dir = W87_Forj_Store::path( $j['id'] );
		if ( 'db' === $j['state'] ) {
			$fh = fopen( $dir . '/database.sql', 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $fh ) {
				throw new RuntimeException( esc_html__( 'Could not write the database file.', 'w87-core' ) );
			}
			while ( microtime( true ) < $until && $j['ti'] < count( $j['tables'] ) ) {  // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops -- The list grows no longer inside the loop; kept as merged.
				$t = $j['tables'][ $j['ti'] ];
				if ( 0 === $j['offset'] ) {
					$c = $wpdb->get_row( 'SHOW CREATE TABLE ' . W87_Forj_Sql::name( $t ), ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
					if ( ! $c ) {
						++$j['ti'];
						continue;
					}
					fwrite( $fh, 'DROP TABLE IF EXISTS ' . W87_Forj_Sql::name( $t ) . ";\n" . W87_Forj_Sql::create( $c[1] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
					$j['rows'][ $t ] = 0;
				}
				$where = '';
				if ( $t === $wpdb->options ) {
					$where = " WHERE option_name NOT LIKE 'w87\\_forj%' AND option_name NOT LIKE '\\_transient\\_%' AND option_name NOT LIKE '\\_site\\_transient\\_%'";
				}
				$order = W87_Forj_Sql::order_by( (array) $wpdb->get_results( 'SHOW KEYS FROM ' . W87_Forj_Sql::name( $t ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
				$rows  = (array) $wpdb->get_results( 'SELECT * FROM ' . W87_Forj_Sql::name( $t ) . $where . $order . ' LIMIT ' . (int) $j['offset'] . ', 400', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
				if ( $rows ) {
					fwrite( $fh, W87_Forj_Sql::insert( $t, $rows ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
					$j['offset']     += count( $rows );
					$j['rows'][ $t ] += count( $rows );
				}
				if ( count( $rows ) < 400 ) {
					++$j['ti'];
					$j['offset'] = 0;
				}
				/* translators: 1: table, 2: done, 3: total. */
				$j['message'] = sprintf( __( 'Database: %1$s (%2$d of %3$d tables)', 'w87-core' ), $t, $j['ti'], count( $j['tables'] ) );
			}
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$j['done']  = $j['ti'];
			$j['total'] = count( $j['tables'] );
			if ( $j['ti'] >= count( $j['tables'] ) ) {
				$j['state'] = 'list';
			}
			return $j;
		}
		$m = W87_Forj_Store::manifest( $j['id'] );
		if ( 'list' === $j['state'] ) {
			$list  = array();
			$base  = trailingslashit( str_replace( '\\', '/', WP_CONTENT_DIR ) );
			$up    = wp_upload_dir( null, false );
			$roots = array();
			foreach ( array(
				'themes'  => get_theme_root(),
				'plugins' => WP_PLUGIN_DIR,
				'uploads' => $up['basedir'],
			) as $k => $root ) {
				if ( ! empty( $m['include'][ $k ] ) ) {
					$roots[] = $root;
				}
			}
			if ( ! empty( $m['include']['plugins'] ) && defined( 'WPMU_PLUGIN_DIR' ) && is_dir( WPMU_PLUGIN_DIR ) ) {
				$roots[] = WPMU_PLUGIN_DIR;
			}
			$store = W87_Forj_Store::dir_name();
			foreach ( $roots as $root ) {
				$root = str_replace( '\\', '/', $root );
				if ( ! is_dir( $root ) || 0 !== strpos( trailingslashit( $root ), $base ) ) {
					continue;
				}
				$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
				foreach ( $it as $f ) {
					if ( $f->isLink() || ! $f->isFile() || ! $f->isReadable() || $f->getSize() > 512 * MB_IN_BYTES ) {
						continue;
					}
					$rel = substr( str_replace( '\\', '/', $f->getPathname() ), strlen( $base ) );
					if ( W87_Forj_Sql::keep_path( $rel, $store ) ) {
						$list[] = $rel;
					}
				}
			}
			file_put_contents( $dir . '/files.json', wp_json_encode( $list ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$j['files'] = count( $list );
			$j['fi']    = 0;
			$j['done']  = 0;
			$j['total'] = count( $list );
			$j['state'] = $list ? 'zip' : 'finish';
			/* translators: %d: files. */
			$j['message'] = sprintf( __( 'Found %d files', 'w87-core' ), count( $list ) );
			return $j;
		}
		if ( 'zip' === $j['state'] ) {
			$list = json_decode( (string) file_get_contents( $dir . '/files.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$zip  = new ZipArchive();
			if ( true !== $zip->open( $dir . '/files.zip', 0 === $j['fi'] ? ZipArchive::CREATE | ZipArchive::OVERWRITE : ZipArchive::CREATE ) ) {
				throw new RuntimeException( esc_html__( 'Could not write the files archive.', 'w87-core' ) );
			}
			$bytes = 0;
			$n     = 0;
			while ( $j['fi'] < count( $list ) && $n < 600 && $bytes < 96 * MB_IN_BYTES && microtime( true ) < $until - 2.5 ) {  // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops -- As above.
				$rel  = $list[ $j['fi'] ];
				$path = WP_CONTENT_DIR . '/' . $rel;
				if ( is_readable( $path ) ) {
					$zip->addFile( $path, $rel );
					if ( W87_Forj_Sql::store_only( $rel ) && method_exists( $zip, 'setCompressionName' ) ) {
						$zip->setCompressionName( $rel, ZipArchive::CM_STORE );
					}
					$bytes += (int) filesize( $path );
				}
				++$j['fi'];
				++$n;
			}
			if ( ! $zip->close() ) {
				throw new RuntimeException( esc_html__( 'Could not finish the files archive.', 'w87-core' ) );
			}
			$j['done'] = $j['fi'];
			/* translators: 1: done, 2: total. */
			$j['message'] = sprintf( __( 'Files: %1$d of %2$d', 'w87-core' ), $j['fi'], count( $list ) );
			if ( $j['fi'] >= count( $list ) ) {
				$j['state'] = 'finish';
			}
			return $j;
		}
		// Finish: hashes, a record of the content for comparisons, done.
		$m['tables'] = array();
		foreach ( (array) $j['rows'] as $t => $n ) {
			$m['tables'][] = array(
				'name' => $t,
				'rows' => (int) $n,
			);
		}
		$m['files'] = (int) $j['files'];
		$m['hash']  = array();
		foreach ( array( 'database.sql', 'files.zip' ) as $f ) {
			if ( file_exists( $dir . '/' . $f ) && ( 'database.sql' !== $f || ! empty( $m['include']['db'] ) ) ) {
				$m['hash'][ $f ] = hash_file( 'sha256', $dir . '/' . $f );
			}
		}
		if ( empty( $m['include']['db'] ) ) {
			wp_delete_file( $dir . '/database.sql' );
		}
		wp_delete_file( $dir . '/files.json' );
		file_put_contents( $dir . '/content.json', wp_json_encode( W87_Forj_Checks::fingerprints() ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$m['status']   = 'ready';
		$m['finished'] = gmdate( 'Y-m-d H:i:s' );
		$m['size']     = W87_Forj_Store::size( $m );
		W87_Forj_Store::write_manifest( $m );
		if ( 'backup' === $m['kind'] ) {
			W87_Forj_Store::prune();
		}
		$j['state']   = 'done';
		$j['message'] = 'backup' === $m['kind'] ? __( 'Backup ready', 'w87-core' ) : __( 'Package ready', 'w87-core' );
		return $j;
	}

	/* Restore ------------------------------------------------------------ */

	/**
	 * Restore work.
	 *
	 * @param array $j     Job.
	 * @param float $until Stop time.
	 * @return array
	 * @throws RuntimeException On errors.
	 */
	private static function restore_step( array $j, $until ) {
		global $wpdb;
		$m   = W87_Forj_Store::manifest( $j['id'] );
		$dir = W87_Forj_Store::path( $j['id'] );
		if ( ! $m ) {
			throw new RuntimeException( esc_html__( 'The backup is gone.', 'w87-core' ) );
		}
		if ( 'files' === $j['state'] ) {
			$zip = new ZipArchive();
			if ( true !== $zip->open( $dir . '/files.zip' ) ) {
				throw new RuntimeException( esc_html__( 'Could not open the files archive.', 'w87-core' ) );
			}
			$store = W87_Forj_Store::dir_name();
			$batch = array();
			$n     = $zip->numFiles; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive.
			while ( $j['fi'] < $n && count( $batch ) < 400 ) {  // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops -- $batch grows inside the loop.
				$name = $zip->getNameIndex( $j['fi'] );
				if ( W87_Forj_Sql::safe_entry( $name, $store ) ) {
					$batch[] = $name;
				}
				++$j['fi'];
			}
			if ( $batch && ! $zip->extractTo( WP_CONTENT_DIR, $batch ) ) {
				$zip->close();
				throw new RuntimeException( esc_html__( 'Could not write files into wp-content. Check folder permissions.', 'w87-core' ) );
			}
			$zip->close();
			$j['done']  = $j['fi'];
			$j['total'] = $n;
			/* translators: 1: done, 2: total. */
			$j['message'] = sprintf( __( 'Files: %1$d of %2$d', 'w87-core' ), $j['fi'], $n );
			if ( $j['fi'] >= $n ) {
				$j['state'] = ! empty( $m['include']['db'] ) ? 'db' : 'done';
				if ( 'done' === $j['state'] ) {
					$j['message'] = __( 'Restored', 'w87-core' );
				}
			}
			return $j;
		}
		if ( 'db' === $j['state'] ) {
			$fh = fopen( $dir . '/database.sql', 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $fh ) {
				throw new RuntimeException( esc_html__( 'Could not read the database file.', 'w87-core' ) );
			}
			if ( 0 === $j['offset'] ) {
				// Clear side tables left from an earlier attempt.
				foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( self::NEW ) . '%' ) ) as $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->query( 'DROP TABLE IF EXISTS ' . W87_Forj_Sql::name( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
				}
			}
			fseek( $fh, (int) $j['offset'] );
			$size = (int) filesize( $dir . '/database.sql' );
			$wpdb->query( "SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 0' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			while ( microtime( true ) < $until ) {
				$line = fgets( $fh );
				if ( false === $line ) {
					break;
				}
				$j['offset'] = ftell( $fh );
				$line        = rtrim( $line, "\r\n" );
				if ( '' === $line ) {
					continue;
				}
				list( $sql, $table ) = W87_Forj_Sql::retarget( $line, $m['prefix'], $wpdb->prefix, self::NEW );
				if ( '' !== $table && ! in_array( $table, $j['tables'], true ) ) {
					$j['tables'][] = $table;
				}
				if ( false === $wpdb->query( $sql ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
					fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
					/* translators: %s: database error. */
					throw new RuntimeException( esc_html( sprintf( __( 'Database error while restoring: %s', 'w87-core' ), $wpdb->last_error ) ) );
				}
				++$j['lines'];
			}
			$eof = feof( $fh ) || $j['offset'] >= $size;
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$j['done']  = (int) $j['offset'];
			$j['total'] = $size;
			/* translators: %d: percent. */
			$j['message'] = sprintf( __( 'Database: %d%%', 'w87-core' ), $size ? round( $j['offset'] / $size * 100 ) : 100 );
			if ( $eof ) {
				$j['state'] = 'swap';
			}
			return $j;
		}
		if ( 'swap' === $j['state'] ) {
			$j = self::swap( $j );
		}
		return $j;
	}

	/**
	 * Swap the restored side tables in, in one atomic RENAME, keeping the
	 * old tables for undo. Forj's own settings and your login are kept.
	 *
	 * @param array $j Job.
	 * @return array
	 * @throws RuntimeException On errors.
	 */
	private static function swap( array $j ) {
		global $wpdb;
		$job_copy = $j;
		// Drop tables kept from an earlier restore.
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( self::OLD ) . '%' ) ) as $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( 'DROP TABLE IF EXISTS ' . W87_Forj_Sql::name( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
		$have  = (array) $wpdb->get_col( 'SHOW TABLES' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$pairs = array();
		$moved = array();
		foreach ( $j['tables'] as $t ) {
			if ( ! in_array( self::NEW . $t, $have, true ) ) {
				continue;
			}
			if ( in_array( $t, $have, true ) ) {
				$pairs[] = W87_Forj_Sql::name( $t ) . ' TO ' . W87_Forj_Sql::name( self::OLD . $t );
				$moved[] = $t;
			}
			$pairs[] = W87_Forj_Sql::name( self::NEW . $t ) . ' TO ' . W87_Forj_Sql::name( $t );
		}
		if ( ! $pairs ) {
			throw new RuntimeException( esc_html__( 'The backup had no tables to restore.', 'w87-core' ) );
		}
		$keep_user = (int) $j['user'];
		if ( false === $wpdb->query( 'RENAME TABLE ' . implode( ', ', $pairs ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
			/* translators: %s: database error. */
			throw new RuntimeException( esc_html( sprintf( __( 'Could not swap the tables in: %s', 'w87-core' ), $wpdb->last_error ) ) );
		}
		self::carry_over( self::OLD, $keep_user );
		update_option(
			self::UNDO,
			array(
				'tables' => $moved,
				'added'  => array_values( array_diff( $j['tables'], $moved ) ),
				'id'     => $j['id'],
				'at'     => gmdate( 'Y-m-d H:i:s' ),
				'user'   => $keep_user,
			),
			false
		);
		wp_cache_flush();
		$job_copy['state']   = 'done';
		$job_copy['message'] = __( 'Restored', 'w87-core' );
		return $job_copy;
	}

	/**
	 * After a swap, copy Forj's own settings and the signed-in person's
	 * login sessions from the tables that were swapped out.
	 *
	 * @param string $from Prefix mark of the tables that hold the values (fjo_ or fjx_).
	 * @param int    $user User ID.
	 * @return void
	 */
	private static function carry_over( $from, $user ) {
		global $wpdb;
		$src = $from . $wpdb->options;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $src ) ) === $src ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'w87\\_forj%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) SELECT option_name, option_value, autoload FROM " . W87_Forj_Sql::name( $src ) . " WHERE option_name LIKE 'w87\\_forj%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		}
		$um = $from . $wpdb->usermeta;
		if ( $user && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $um ) ) === $um ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$tokens = $wpdb->get_var( $wpdb->prepare( 'SELECT meta_value FROM ' . W87_Forj_Sql::name( $um ) . " WHERE user_id = %d AND meta_key = 'session_tokens'", $user ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE ID = %d", $user ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $tokens && $exists ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'session_tokens'", $user ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Puts the session back after the tables are swapped.
				$wpdb->insert(
					$wpdb->usermeta,
					array(
						'user_id'    => $user,
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One user's row.
						'meta_key'   => 'session_tokens',
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One user's row.
						'meta_value' => $tokens,
					)
				); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery
			}
		}
	}

	/**
	 * Is there a restore that can be undone?
	 *
	 * @return array|null
	 */
	public static function undo_info() {
		$u = get_option( self::UNDO );
		return is_array( $u ) ? $u : null;
	}

	/**
	 * Put the database back how it was before the last restore. Files the
	 * restore wrote stay as they are.
	 *
	 * @return true|WP_Error
	 */
	public static function undo() {
		global $wpdb;
		$u = self::undo_info();
		if ( ! $u || self::busy() ) {
			return new WP_Error( 'w87_forj_undo', __( 'There is no restore to undo.', 'w87-core' ) );
		}
		$have  = (array) $wpdb->get_col( 'SHOW TABLES' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$pairs = array();
		foreach ( $u['tables'] as $t ) {
			if ( in_array( self::OLD . $t, $have, true ) ) {
				$pairs[] = W87_Forj_Sql::name( $t ) . ' TO ' . W87_Forj_Sql::name( 'fjx_' . $t );
				$pairs[] = W87_Forj_Sql::name( self::OLD . $t ) . ' TO ' . W87_Forj_Sql::name( $t );
			}
		}
		foreach ( $u['added'] as $t ) {
			if ( in_array( $t, $have, true ) ) {
				$pairs[] = W87_Forj_Sql::name( $t ) . ' TO ' . W87_Forj_Sql::name( 'fjx_' . $t );
			}
		}
		if ( ! $pairs || false === $wpdb->query( 'RENAME TABLE ' . implode( ', ', $pairs ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
			return new WP_Error( 'w87_forj_undo', __( 'Could not undo the restore.', 'w87-core' ) . ' ' . $wpdb->last_error );
		}
		self::carry_over( 'fjx_', (int) get_current_user_id() );
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( 'fjx_' ) . '%' ) ) as $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( 'DROP TABLE IF EXISTS ' . W87_Forj_Sql::name( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
		delete_option( self::UNDO );
		delete_option( self::OPTION );
		wp_cache_flush();
		return true;
	}

	/**
	 * Drop the tables kept for undo.
	 *
	 * @return int Tables dropped.
	 */
	public static function cleanup() {
		global $wpdb;
		$n = 0;
		foreach ( array( self::OLD, self::NEW, 'fjx_' ) as $mark ) {
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $mark ) . '%' ) ) as $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->query( 'DROP TABLE IF EXISTS ' . W87_Forj_Sql::name( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
				++$n;
			}
		}
		delete_option( self::UNDO );
		return $n;
	}
}
