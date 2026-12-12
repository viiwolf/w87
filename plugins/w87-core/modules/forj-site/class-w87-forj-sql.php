<?php
/**
 * Database dump format: one SQL statement per line (newlines inside values
 * are escaped), so a dump can be written and read back in small steps.
 * Every function here is pure.
 *
 * @package W87Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * SQL helpers.
 */
final class W87_Forj_Sql {

	/**
	 * Quote a value for MySQL.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function quote( $v ) {
		if ( null === $v ) {
			return 'NULL';
		}
		return "'" . strtr(
			(string) $v,
			array(
				'\\'   => '\\\\',
				"\0"   => '\\0',
				"\n"   => '\\n',
				"\r"   => '\\r',
				"'"    => "\\'",
				'"'    => '\\"',
				"\x1a" => '\\Z',
			)
		) . "'";
	}

	/**
	 * Quote an identifier.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function name( $name ) {
		return '`' . str_replace( '`', '``', (string) $name ) . '`';
	}

	/**
	 * One INSERT line for a batch of rows.
	 *
	 * @param string $table Table.
	 * @param array  $rows  Rows (associative, same columns).
	 * @return string
	 */
	public static function insert( $table, array $rows ) {
		if ( ! $rows ) {
			return '';
		}
		$cols = array_map( array( __CLASS__, 'name' ), array_keys( reset( $rows ) ) );
		$vals = array();
		foreach ( $rows as $r ) {
			$vals[] = '(' . implode( ',', array_map( array( __CLASS__, 'quote' ), array_values( $r ) ) ) . ')';
		}
		return 'INSERT INTO ' . self::name( $table ) . ' (' . implode( ',', $cols ) . ') VALUES ' . implode( ',', $vals ) . ";\n";
	}

	/**
	 * A CREATE TABLE statement on one line.
	 *
	 * @param string $create SHOW CREATE TABLE output.
	 * @return string
	 */
	public static function create( $create ) {
		return preg_replace( '/\s*\R\s*/', ' ', trim( (string) $create ) ) . ";\n";
	}

	/**
	 * Point a dump line at another table name: the table is renamed from the
	 * package's prefix to the target prefix, with a staging mark in front.
	 *
	 * @param string $line   SQL line.
	 * @param string $from   Package table prefix.
	 * @param string $to     Target prefix.
	 * @param string $mark   Staging mark (fjn_).
	 * @return array [line, original table or ''].
	 */
	public static function retarget( $line, $from, $to, $mark ) {
		if ( ! preg_match( '/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) `((?:[^`]|``)+)`/', $line, $m ) ) {
			return array( $line, '' );
		}
		$table = str_replace( '``', '`', $m[2] );
		$base  = 0 === strpos( $table, $from ) ? $to . substr( $table, strlen( $from ) ) : $table;
		return array( $m[1] . ' ' . self::name( $mark . $base ) . substr( $line, strlen( $m[0] ) ), $base );
	}

	/**
	 * The ORDER BY for stable paging, from SHOW KEYS rows.
	 *
	 * @param array $keys SHOW KEYS rows.
	 * @return string
	 */
	public static function order_by( array $keys ) {
		$cols = array();
		foreach ( $keys as $k ) {
			if ( 'PRIMARY' === ( isset( $k['Key_name'] ) ? $k['Key_name'] : '' ) ) {
				$cols[ (int) $k['Seq_in_index'] ] = self::name( $k['Column_name'] );
			}
		}
		ksort( $cols );
		return $cols ? ' ORDER BY ' . implode( ',', $cols ) : '';
	}

	/**
	 * Should a wp-content path go in a package? Leaves out Forj itself, its
	 * storage, caches and other backup plugins' folders.
	 *
	 * @param string $rel     Path relative to wp-content.
	 * @param string $storage Forj storage folder name.
	 * @return bool
	 */
	public static function keep_path( $rel, $storage ) {
		$rel  = ltrim( str_replace( '\\', '/', $rel ), '/' );
		$skip = array(
			'plugins/w87-forj/',
			'plugins/w87-core/',
			'uploads/' . $storage . '/',
			'cache/',
			'upgrade/',
			'upgrade-temp-backup/',
			'wflogs/',
			'uploads/backup',
			'uploads/updraft',
			'ai1wm-backups/',
			'backups-dup-',
			'uploads/wp-staging',
		);
		foreach ( $skip as $s ) {
			if ( 0 === strpos( $rel . '/', $s ) || 0 === strpos( $rel, $s ) ) {
				return false;
			}
		}
		return '' !== $rel && false === strpos( $rel, '/.git/' ) && '.DS_Store' !== basename( $rel );
	}

	/**
	 * May a zip entry be written back into wp-content?
	 *
	 * @param string $name    Entry.
	 * @param string $storage Storage folder name.
	 * @return bool
	 */
	public static function safe_entry( $name, $storage ) {
		$name = str_replace( '\\', '/', (string) $name );
		if ( '' === $name || preg_match( '#(^|/)\.\.(/|$)#', $name ) || '/' === $name[0] || preg_match( '#^[a-z]:#i', $name ) ) {
			return false;
		}
		if ( ! preg_match( '#^(themes|plugins|mu-plugins|uploads)/#', $name ) ) {
			return false;
		}
		return self::keep_path( $name, $storage );
	}

	/**
	 * Stored without compression (already compressed formats).
	 *
	 * @param string $path File.
	 * @return bool
	 */
	public static function store_only( $path ) {
		return (bool) preg_match( '/\.(jpe?g|png|gif|webp|avif|heic|mp4|m4v|mov|webm|mp3|m4a|ogg|zip|gz|bz2|7z|rar|woff2?|pdf)$/i', $path );
	}
}
