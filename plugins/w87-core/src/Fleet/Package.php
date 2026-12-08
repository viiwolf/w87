<?php
/**
 * Fleet updates: reads a W87 plugin or theme zip and decides what a site
 * may be offered. Pure rules, no WordPress state.
 *
 * @package W87Core
 */

namespace W87\Core\Fleet;

defined( 'ABSPATH' ) || exit;

/**
 * Package rules.
 */
final class Package {

	const PLUGIN = 'plugin';
	const THEME  = 'theme';

	/**
	 * Largest zip accepted, in bytes.
	 */
	const MAX_BYTES = 52428800;

	/**
	 * Only W87 products travel through fleet updates.
	 *
	 * @param string $slug Folder name.
	 * @return bool
	 */
	public static function allowed_slug( $slug ) {
		return (bool) preg_match( '/^w87-[a-z0-9][a-z0-9\-]{0,58}$/', (string) $slug );
	}

	/**
	 * A plain version number such as 1.0.3 or 0.25.0-beta1.
	 *
	 * @param string $version Version.
	 * @return bool
	 */
	public static function valid_version( $version ) {
		return (bool) preg_match( '/^\d{1,4}(\.\d{1,4}){0,3}(-[a-z0-9.]{1,20})?$/i', (string) $version );
	}

	/**
	 * One header value from the top of a PHP or CSS file, as get_file_data() reads it.
	 *
	 * @param string $text   File start.
	 * @param string $header Header name.
	 * @return string
	 */
	public static function header( $text, $header ) {
		$text = str_replace( "\r", "\n", substr( (string) $text, 0, 8192 ) );
		if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':(.*)$/mi', $text, $m ) ) {
			return trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $m[1] ) );
		}
		return '';
	}

	/**
	 * What a zip holds, from its file list and the files it asks for.
	 *
	 * @param string[] $names List of paths in the zip.
	 * @param callable $read  Returns the start of a file in the zip by path, or ''.
	 * @return array{slug:string,type:string,name:string,version:string,main:string}|\WP_Error
	 */
	public static function describe( array $names, callable $read ) {
		$tops = array();
		foreach ( $names as $name ) {
			$name = str_replace( '\\', '/', (string) $name );
			if ( '' === $name || false !== strpos( $name, '../' ) || '/' === $name[0] ) {
				return new \WP_Error( 'w87_fleet_zip', __( 'The zip has unsafe file paths.', 'w87-core' ) );
			}
			if ( 0 === strpos( $name, '__MACOSX/' ) ) {
				continue;
			}
			$top          = strtok( $name, '/' );
			$tops[ $top ] = true;
		}
		if ( 1 !== count( $tops ) ) {
			return new \WP_Error( 'w87_fleet_zip', __( 'The zip must hold one plugin or theme folder.', 'w87-core' ) );
		}
		$slug = (string) key( $tops );
		if ( ! self::allowed_slug( $slug ) ) {
			return new \WP_Error( 'w87_fleet_slug', __( 'Only W87 plugins and themes (folders named w87-…) can be sent to sites.', 'w87-core' ) );
		}
		$style = $slug . '/style.css';
		if ( in_array( $style, $names, true ) ) {
			$css = (string) $read( $style );
			if ( '' !== self::header( $css, 'Theme Name' ) ) {
				return self::found( $slug, self::THEME, self::header( $css, 'Theme Name' ), self::header( $css, 'Version' ), 'style.css' );
			}
		}
		foreach ( $names as $name ) {
			if ( preg_match( '#^' . preg_quote( $slug, '#' ) . '/([^/]+\.php)$#', (string) $name, $m ) ) {
				$php = (string) $read( $name );
				if ( '' !== self::header( $php, 'Plugin Name' ) ) {
					return self::found( $slug, self::PLUGIN, self::header( $php, 'Plugin Name' ), self::header( $php, 'Version' ), $slug . '/' . $m[1] );
				}
			}
		}
		return new \WP_Error( 'w87_fleet_zip', __( 'No plugin or theme header was found in the zip.', 'w87-core' ) );
	}

	/**
	 * Result of describe(), with the version checked.
	 *
	 * @param string $slug    Slug.
	 * @param string $type    plugin or theme.
	 * @param string $name    Name.
	 * @param string $version Version.
	 * @param string $main    Main file (plugin basename, or style.css).
	 * @return array|\WP_Error
	 */
	private static function found( $slug, $type, $name, $version, $main ) {
		if ( ! self::valid_version( $version ) ) {
			return new \WP_Error( 'w87_fleet_version', __( 'The package has no usable Version header.', 'w87-core' ) );
		}
		return array(
			'slug'    => $slug,
			'type'    => $type,
			'name'    => substr( wp_strip_all_tags( $name ), 0, 80 ),
			'version' => $version,
			'main'    => $main,
		);
	}

	/**
	 * Whether a site should be offered a release.
	 *
	 * @param string|null $installed Installed version, null when not installed.
	 * @param string      $offered   Released version.
	 * @return bool
	 */
	public static function should_offer( $installed, $offered ) {
		return null !== $installed && '' !== (string) $installed && version_compare( (string) $offered, (string) $installed, '>' );
	}

	/**
	 * State of one release on one site, for the hub screen.
	 *
	 * @param array|null $report  Site's last report, or null.
	 * @param array      $release Release.
	 * @return string done, waiting, missing, off, old or unknown.
	 */
	public static function site_state( $report, array $release ) {
		if ( ! is_array( $report ) ) {
			return 'unknown';
		}
		if ( ! isset( $report['w87'] ) || ! is_array( $report['w87'] ) ) {
			return 'old';
		}
		$key = $release['type'] . ':' . $release['slug'];
		if ( ! isset( $report['w87'][ $key ] ) ) {
			return 'missing';
		}
		if ( version_compare( (string) $report['w87'][ $key ], (string) $release['version'], '>=' ) ) {
			return 'done';
		}
		return isset( $report['fleet'] ) && 'off' === $report['fleet'] ? 'off' : 'waiting';
	}

	/**
	 * HMAC a hub sends with a "check now" request. The secret is the stored
	 * hash of the site's key, which both sides know and neither sends.
	 *
	 * @param string $key_hash SHA-256 of the key.
	 * @param int    $time     Unix time.
	 * @param string $host     Site host the request is for.
	 * @return string
	 */
	public static function nudge_signature( $key_hash, $time, $host ) {
		return hash_hmac( 'sha256', 'w87-fleet-nudge|' . (int) $time . '|' . strtolower( (string) $host ), (string) $key_hash );
	}
}
