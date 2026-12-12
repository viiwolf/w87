<?php
/**
 * Preflight checks and content differences. The rules are pure functions
 * (tested on their own); gathering the facts is kept separate.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks.
 */
final class W87_Forj_Checks {

	/**
	 * A record of this site's content, used to spot what would be lost:
	 * posts of every kind, comments and users.
	 *
	 * @return array
	 */
	public static function fingerprints() {
		global $wpdb;
		$out  = array(
			'at'       => gmdate( 'Y-m-d H:i:s' ),
			'posts'    => array(),
			'comments' => array(),
			'users'    => array(),
		);
		$rows = $wpdb->get_results( "SELECT ID, post_type, post_status, post_title, post_modified_gmt, MD5(CONCAT(post_title, '|', post_status, '|', post_content, '|', post_excerpt)) AS h FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','customize_changeset','oembed_cache','user_request') AND post_status NOT IN ('auto-draft','trash','inherit') ORDER BY ID", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( (array) $rows as $r ) {
			$out['posts'][ (int) $r['ID'] ] = array( $r['post_type'], $r['post_status'], mb_substr( (string) $r['post_title'], 0, 80 ), $r['post_modified_gmt'], $r['h'] );
		}
		foreach ( (array) $wpdb->get_results( "SELECT comment_ID, comment_date_gmt FROM {$wpdb->comments} WHERE comment_approved NOT IN ('spam','trash')", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out['comments'][ (int) $r['comment_ID'] ] = $r['comment_date_gmt'];
		}
		foreach ( (array) $wpdb->get_results( "SELECT ID, user_registered, user_login FROM {$wpdb->users}", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out['users'][ (int) $r['ID'] ] = array( $r['user_registered'], $r['user_login'] );
		}
		return $out;
	}

	/**
	 * What a release would overwrite or remove on the destination. Pure.
	 *
	 * Lost: posts changed on the destination after the package was made,
	 * posts, comments and users that exist only on the destination.
	 * Also counted: what the release adds and updates (normal changes).
	 *
	 * @param array $pkg  Package fingerprints.
	 * @param array $dest Destination fingerprints.
	 * @return array
	 */
	public static function diff( array $pkg, array $dest ) {
		$at  = isset( $pkg['at'] ) ? $pkg['at'] : '';
		$out = array(
			'changed'  => array(),
			'only'     => array(),
			'comments' => 0,
			'users'    => array(),
			'added'    => 0,
			'updated'  => 0,
		);
		$pp  = isset( $pkg['posts'] ) ? (array) $pkg['posts'] : array();
		foreach ( isset( $dest['posts'] ) ? (array) $dest['posts'] : array() as $id => $d ) {
			if ( ! isset( $pp[ $id ] ) ) {
				$out['only'][] = array( (int) $id, $d[0], $d[2], $d[3] );
			} elseif ( $pp[ $id ][4] !== $d[4] ) {
				if ( $d[3] > $at ) {
					$out['changed'][] = array( (int) $id, $d[0], $d[2], $d[3] );
				} else {
					++$out['updated'];
				}
			}
		}
		foreach ( $pp as $id => $p ) {
			if ( ! isset( $dest['posts'][ $id ] ) ) {
				++$out['added'];
			}
		}
		$pc = isset( $pkg['comments'] ) ? (array) $pkg['comments'] : array();
		foreach ( isset( $dest['comments'] ) ? (array) $dest['comments'] : array() as $id => $d ) {
			if ( ! isset( $pc[ $id ] ) ) {
				++$out['comments'];
			}
		}
		$pu = isset( $pkg['users'] ) ? (array) $pkg['users'] : array();
		foreach ( isset( $dest['users'] ) ? (array) $dest['users'] : array() as $id => $d ) {
			if ( ! isset( $pu[ $id ] ) ) {
				$out['users'][] = array( (int) $id, $d[1], $d[0] );
			}
		}
		$out['lost'] = count( $out['changed'] ) + count( $out['only'] ) + $out['comments'] + count( $out['users'] );
		return $out;
	}

	/**
	 * Check a package's files against its manifest.
	 *
	 * @param array $m Manifest.
	 * @return array status, detail.
	 */
	public static function integrity( array $m ) {
		if ( 'ready' !== $m['status'] ) {
			return self::r( 'failed', __( 'The package is not complete.', 'w87-core' ) );
		}
		$dir = W87_Forj_Store::path( $m['id'] );
		foreach ( (array) $m['hash'] as $f => $h ) {
			if ( ! file_exists( $dir . '/' . $f ) ) {
				/* translators: %s: file. */
				return self::r( 'failed', sprintf( __( '%s is missing.', 'w87-core' ), $f ) );
			}
			if ( ! hash_equals( (string) $h, (string) hash_file( 'sha256', $dir . '/' . $f ) ) ) {
				/* translators: %s: file. */
				return self::r( 'failed', sprintf( __( '%s has changed since it was made.', 'w87-core' ), $f ) );
			}
		}
		if ( isset( $m['hash']['files.zip'] ) ) {
			$zip = new ZipArchive();
			if ( true !== $zip->open( $dir . '/files.zip' ) ) {
				return self::r( 'failed', __( 'The files archive does not open.', 'w87-core' ) );
			}
			$n = $zip->numFiles; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive property.
			$zip->close();
			if ( (int) $n !== (int) $m['files'] ) {
				/* translators: 1: in archive, 2: expected. */
				return self::r( 'failed', sprintf( __( 'The archive holds %1$d files; the manifest lists %2$d.', 'w87-core' ), $n, $m['files'] ) );
			}
		}
		return self::r( 'passed', __( 'Archive opens and manifest matches', 'w87-core' ) );
	}

	/**
	 * WordPress, PHP and plugin requirements against the destination. Pure.
	 *
	 * @param array $m    Manifest.
	 * @param array $info Destination info.
	 * @return array
	 */
	public static function compat( array $m, array $info ) {
		if ( (int) $info['db'] < (int) $m['db'] ) {
			/* translators: 1: destination version, 2: package version. */
			return self::r( 'failed', sprintf( __( 'The destination runs WordPress %1$s; this package comes from %2$s. Update WordPress there first.', 'w87-core' ), $info['wp'], $m['wp'] ) );
		}
		if ( empty( $info['zip'] ) ) {
			return self::r( 'failed', __( 'The destination has no PHP zip extension.', 'w87-core' ) );
		}
		$need = array();
		foreach ( (array) $m['plugins'] as $p ) {
			if ( ! empty( $p['active'] ) && '' !== (string) $p['php'] && version_compare( $info['php'], $p['php'], '<' ) ) {
				$need[] = $p['name'] . ' (PHP ' . $p['php'] . ')';
			}
		}
		if ( $need ) {
			/* translators: 1: PHP version, 2: plugins. */
			return self::r( 'failed', sprintf( __( 'The destination runs PHP %1$s; these need newer: %2$s', 'w87-core' ), $info['php'], implode( ', ', $need ) ) );
		}
		/* translators: 1: WordPress, 2: PHP. */
		return self::r( 'passed', sprintf( __( 'WordPress %1$s · PHP %2$s · plugins compatible', 'w87-core' ), $info['wp'], $info['php'] ) );
	}

	/**
	 * Room on the destination: the package, a backup and unpacking. Pure.
	 *
	 * @param int       $size Package bytes.
	 * @param int|false $free Free bytes (false = unknown).
	 * @return array
	 */
	public static function space( $size, $free ) {
		$need = (int) ceil( $size * 2.5 ) + 50 * 1024 * 1024;
		/* translators: 1: needed, 2: free. */
		$text = sprintf( __( 'Estimated %1$s · %2$s free', 'w87-core' ), W87_Forj_Store::bytes( $need ), false === $free ? '?' : W87_Forj_Store::bytes( $free ) );
		if ( false === $free || null === $free ) {
			return self::r( 'review', __( 'The destination does not report free space. Check it with your host.', 'w87-core' ) );
		}
		return self::r( $free >= $need ? 'passed' : 'failed', $text );
	}

	/**
	 * Somewhere to keep a restore point on the destination. Pure.
	 *
	 * @param array $info Destination info.
	 * @return array
	 */
	public static function backup( array $info ) {
		if ( empty( $info['writable'] ) ) {
			return self::r( 'failed', __( 'The destination cannot write its backup folder.', 'w87-core' ) );
		}
		return self::r( 'passed', __( 'Restore point storage available', 'w87-core' ) );
	}

	/**
	 * The content check from a diff. Pure.
	 *
	 * @param array $d Diff.
	 * @return array
	 */
	public static function content( array $d ) {
		if ( ! $d['lost'] ) {
			return self::r( 'passed', __( 'Nothing on the destination would be lost', 'w87-core' ) );
		}
		/* translators: %d: items. */
		return self::r( 'review', sprintf( _n( '%d destination item differs from this package', '%d destination items differ from this package', $d['lost'], 'w87-core' ), $d['lost'] ) );
	}

	/**
	 * Run all five checks for a plan and store the results.
	 *
	 * @param string $plan_id Plan.
	 * @return array|WP_Error Plan.
	 */
	public static function run( $plan_id ) {
		$plan = W87_Forj_Store::plan( $plan_id );
		if ( ! $plan ) {
			return new WP_Error( 'w87_forj_plan', __( 'That release plan was not found.', 'w87-core' ) );
		}
		$m              = ! empty( $plan['package'] ) ? W87_Forj_Store::manifest( $plan['package'] ) : null;
		$site           = ! empty( $plan['site'] ) ? W87_Forj_Store::site( $plan['site'] ) : null;
		$c              = array();
		$c['integrity'] = $m ? self::integrity( $m ) : self::r( 'failed', __( 'Choose a package.', 'w87-core' ) );
		$info           = $site ? W87_Forj_Remote::call( $site, '/remote/info' ) : new WP_Error( 'w87_forj_site', __( 'Choose a destination.', 'w87-core' ) );
		$diff           = array();
		if ( is_wp_error( $info ) ) {
			$skip         = self::r( 'failed', $info->get_error_message() );
			$c['compat']  = $skip;
			$c['space']   = $skip;
			$c['backup']  = $skip;
			$c['content'] = $skip;
		} else {
			$c['compat'] = $m ? self::compat( $m, $info ) : self::r( 'failed', __( 'Choose a package.', 'w87-core' ) );
			$c['space']  = self::space( $m ? W87_Forj_Store::size( $m ) : 0, isset( $info['free'] ) ? $info['free'] : false );
			$c['backup'] = self::backup( $info );
			$dest        = W87_Forj_Remote::call( $site, '/remote/content' );
			$pkgc        = $m && file_exists( W87_Forj_Store::path( $m['id'] ) . '/content.json' ) ? json_decode( (string) file_get_contents( W87_Forj_Store::path( $m['id'] ) . '/content.json' ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( is_wp_error( $dest ) || ! is_array( $pkgc ) ) {
				$c['content'] = self::r( 'failed', is_wp_error( $dest ) ? $dest->get_error_message() : __( 'The package has no content record.', 'w87-core' ) );
			} elseif ( empty( $m['include']['db'] ) ) {
				$c['content'] = self::r( 'passed', __( 'This package does not include the database', 'w87-core' ) );
			} else {
				$diff         = self::diff( $pkgc, $dest );
				$c['content'] = self::content( $diff );
			}
			W87_Forj_Store::save_site(
				array(
					'id'   => $site['id'],
					'url'  => $site['url'],
					'info' => $info,
					'seen' => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		}
		W87_Forj_Store::save_plan(
			array(
				'id'      => $plan_id,
				'checks'  => $c,
				'diff'    => $diff,
				'checked' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		return W87_Forj_Store::plan( $plan_id );
	}

	/**
	 * Ready count: passed, or review that a person marked as reviewed. Pure.
	 *
	 * @param array $checks   Checks.
	 * @param bool  $reviewed Differences reviewed.
	 * @return int
	 */
	public static function ready( array $checks, $reviewed ) {
		$n = 0;
		foreach ( $checks as $c ) {
			if ( 'passed' === $c['status'] || ( 'review' === $c['status'] && $reviewed ) ) {
				++$n;
			}
		}
		return $n;
	}

	/**
	 * Result.
	 *
	 * @param string $status passed|review|failed.
	 * @param string $detail Text.
	 * @return array
	 */
	private static function r( $status, $detail ) {
		return array(
			'status' => $status,
			'detail' => $detail,
		);
	}
}
