<?php
/**
 * Smaller resized copies: when an image is uploaded, WordPress saves its
 * thumbnails and resized sizes as WebP instead of JPEG/PNG.
 *
 * - The uploaded original is never changed (it still gets its WebP copy
 *   from the converter as before).
 * - Images that are already in the Media Library are not touched.
 * - Only runs when the server's image editor can write WebP.
 * - Turn it off any time under Settings > "Resized sizes".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wolfshark_WebP_Sizes {

	private static $checking  = false;
	private static $supported = null;

	public static function init() {
		add_filter( 'image_editor_output_format', array( __CLASS__, 'output_format' ), 10, 3 );
		add_filter( 'wp_editor_set_quality', array( __CLASS__, 'quality' ), 10, 2 );
	}

	public static function enabled() {
		$s = Wolfshark_WebP::settings();
		return ! empty( $s['sizes'] );
	}

	/** Can WordPress' own image editor write WebP on this server? */
	public static function supported() {
		if ( null === self::$supported ) {
			self::$checking  = true;
			self::$supported = (bool) wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
			self::$checking  = false;
		}
		return self::$supported;
	}

	public static function output_format( $formats, $filename, $mime_type ) {
		if ( self::$checking || ! self::enabled() ) {
			return $formats;
		}
		if ( ! in_array( $mime_type, Wolfshark_WebP::MIMES, true ) || ! empty( $formats[ $mime_type ] ) ) {
			return $formats; // Not JPEG/PNG, or another plugin already chose a format.
		}
		if ( ! self::supported() ) {
			return $formats;
		}
		$formats[ $mime_type ] = 'image/webp';
		return $formats;
	}

	public static function quality( $quality, $mime_type ) {
		if ( 'image/webp' !== $mime_type || ! self::enabled() ) {
			return $quality;
		}
		return (int) Wolfshark_WebP::settings()['quality'];
	}
}
