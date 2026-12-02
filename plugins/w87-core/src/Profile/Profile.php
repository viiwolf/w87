<?php
/**
 * The site profile: one versioned settings document.
 *
 * @package W87Core
 */

namespace W87\Core\Profile;

defined( 'ABSPATH' ) || exit;

/**
 * Stores, exports and imports the profile. Every import is previewed first and
 * keeps a checkpoint of the previous profile so it can be undone.
 */
final class Profile {

	const OPTION     = 'w87_profile';
	const CHECKPOINT = 'w87_profile_checkpoint';
	const FORMAT     = 'w87-profile';
	const MAX_BYTES  = 65536;

	/**
	 * The current profile, always complete and clean.
	 *
	 * @return array<string,mixed>
	 */
	public function get() {
		$stored        = get_option( self::OPTION, array() );
		list( $clean ) = Schema::sanitize( is_array( $stored ) ? $stored : array() );
		return $clean;
	}

	/**
	 * One value by dotted path, such as "branding.colors.navy".
	 *
	 * @param string $path    Path.
	 * @param mixed  $fallback Value when missing.
	 * @return mixed
	 */
	public function value( $path, $fallback = null ) {
		$node = $this->get();
		foreach ( explode( '.', (string) $path ) as $part ) {
			if ( ! is_array( $node ) || ! array_key_exists( $part, $node ) ) {
				return $fallback;
			}
			$node = $node[ $part ];
		}
		return $node;
	}

	/**
	 * Save a profile after cleaning it.
	 *
	 * @param array $profile Profile.
	 * @return string[] Warnings.
	 */
	public function save( array $profile ) {
		list( $clean, $warnings ) = Schema::sanitize( $profile );
		update_option( self::OPTION, $clean, true );
		/**
		 * Fires after the W87 profile is saved.
		 *
		 * @param array $clean The saved profile.
		 */
		do_action( 'w87_core_profile_saved', $clean );
		return $warnings;
	}

	/**
	 * Export envelope.
	 *
	 * @return array<string,mixed>
	 */
	public function export() {
		return self::envelope( $this->get(), W87_CORE_VERSION, gmdate( 'c' ) );
	}

	/**
	 * Build an export envelope. Pure.
	 *
	 * @param array  $profile Profile.
	 * @param string $version Core version.
	 * @param string $time    ISO time.
	 * @return array<string,mixed>
	 */
	public static function envelope( array $profile, $version, $time ) {
		return array(
			'format'   => self::FORMAT,
			'schema'   => Schema::VERSION,
			'w87_core' => (string) $version,
			'exported' => (string) $time,
			'profile'  => $profile,
		);
	}

	/**
	 * Read an export file. Pure, so it is unit tested.
	 *
	 * @param string $json File contents.
	 * @return array{ok:bool,profile:array,warnings:string[],error:string}
	 */
	public static function parse( $json ) {
		$fail = static function ( $error ) {
			return array(
				'ok'       => false,
				'profile'  => array(),
				'warnings' => array(),
				'error'    => $error,
			);
		};
		if ( ! is_string( $json ) || '' === trim( $json ) ) {
			return $fail( 'The file is empty.' );
		}
		if ( strlen( $json ) > self::MAX_BYTES ) {
			return $fail( 'The file is larger than 64 KB, which is too large for a profile.' );
		}
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) ) {
			return $fail( 'The file is not valid JSON.' );
		}
		if ( ! isset( $data['format'] ) || self::FORMAT !== $data['format'] || ! isset( $data['profile'] ) ) {
			return $fail( 'The file is not a W87 profile export.' );
		}
		$schema = isset( $data['schema'] ) ? (int) $data['schema'] : 0;
		if ( $schema < 1 ) {
			return $fail( 'The file has no schema version.' );
		}
		if ( $schema > Schema::VERSION ) {
			return $fail( sprintf( 'The file uses profile schema %d, which needs a newer W87 Core. This site understands schema %d.', $schema, Schema::VERSION ) );
		}
		list( $clean, $warnings ) = Schema::sanitize( $data['profile'] );
		return array(
			'ok'       => true,
			'profile'  => $clean,
			'warnings' => $warnings,
			'error'    => '',
		);
	}

	/**
	 * Preview an import without saving.
	 *
	 * @param string $json File contents.
	 * @return array<string,mixed>
	 */
	public function preview( $json ) {
		$parsed = self::parse( $json );
		if ( $parsed['ok'] ) {
			$parsed['changes'] = Schema::diff( $this->get(), $parsed['profile'] );
		}
		return $parsed;
	}

	/**
	 * Apply an import. Keeps the current profile as a checkpoint first.
	 *
	 * @param string $json File contents.
	 * @return array<string,mixed> Same shape as preview().
	 */
	public function import( $json ) {
		$result = $this->preview( $json );
		if ( ! $result['ok'] ) {
			return $result;
		}
		update_option(
			self::CHECKPOINT,
			array(
				'saved'   => gmdate( 'c' ),
				'profile' => $this->get(),
			),
			false
		);
		$this->save( $result['profile'] );
		return $result;
	}

	/**
	 * The stored checkpoint, if any.
	 *
	 * @return array{saved:string,profile:array}|null
	 */
	public function checkpoint() {
		$stored = get_option( self::CHECKPOINT, null );
		if ( ! is_array( $stored ) || ! isset( $stored['profile'] ) || ! is_array( $stored['profile'] ) ) {
			return null;
		}
		return array(
			'saved'   => isset( $stored['saved'] ) ? (string) $stored['saved'] : '',
			'profile' => $stored['profile'],
		);
	}

	/**
	 * Put the checkpoint back and remove it.
	 *
	 * @return bool False when there is no checkpoint.
	 */
	public function restore() {
		$checkpoint = $this->checkpoint();
		if ( null === $checkpoint ) {
			return false;
		}
		$this->save( $checkpoint['profile'] );
		delete_option( self::CHECKPOINT );
		return true;
	}
}
