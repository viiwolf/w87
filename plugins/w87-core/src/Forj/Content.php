<?php
/**
 * W87 Forj: make page content portable between sites.
 *
 * @package W87Core
 */

namespace W87\Core\Forj;

defined( 'ABSPATH' ) || exit;

/**
 * Pages refer to images and other pages by this site's addresses and IDs. On
 * the way out those become placeholders; on the way in the placeholders become
 * the new site's addresses and IDs. Pure string work, so it is unit tested.
 *
 * Placeholders: forj://media/<file> (image address), {{forj-id:<file>}}
 * (attachment ID in image, cover and media & text blocks) and
 * forj://page/<slug> (link to another page in the package).
 */
final class Content {

	const MEDIA = 'forj://media/';
	const PAGE  = 'forj://page/';

	/**
	 * Blocks whose attributes hold an attachment ID, and the attribute name.
	 */
	const ID_BLOCKS = array(
		'image'      => 'id',
		'cover'      => 'id',
		'media-text' => 'mediaId',
	);

	/**
	 * Replace this site's addresses and IDs with placeholders.
	 *
	 * @param string                                           $content Content.
	 * @param array<int,array{file:string,urls:array<string>}> $media   Attachment ID => file name in the package and its addresses (full size first).
	 * @param array<string,string>                             $pages   Page address => package slug.
	 * @param array<int,string>                                $page_ids Page ID => package slug.
	 * @param string                                           $home    Home address, for ?page_id= links.
	 * @return string
	 */
	public static function export( $content, array $media, array $pages, array $page_ids = array(), $home = '' ) {
		$content = (string) $content;
		$map     = array();
		foreach ( $media as $att ) {
			foreach ( $att['urls'] as $url ) {
				if ( '' !== (string) $url ) {
					$map[ (string) $url ] = self::MEDIA . $att['file'];
				}
			}
		}
		foreach ( $pages as $url => $slug ) {
			$url = (string) $url;
			if ( '' !== $url ) {
				$map[ $url ]                      = self::PAGE . $slug;
				$map[ untrailingslashit( $url ) ] = self::PAGE . $slug;
			}
		}
		if ( '' !== $home ) {
			foreach ( $page_ids as $id => $slug ) {
				$base = untrailingslashit( $home ) . '/';
				foreach ( array( $base . '?page_id=' . $id, $base . '?p=' . $id ) as $u ) {
					$map[ $u ]                              = self::PAGE . $slug;
					$map[ str_replace( '&', '&amp;', $u ) ] = self::PAGE . $slug;
				}
			}
		}
		// Longest first, so a size variant or a deeper path is never cut short.
		uksort(
			$map,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		$content = strtr( $content, $map );

		$ids = array();
		foreach ( $media as $id => $att ) {
			$ids[ (int) $id ] = $att['file'];
		}
		$content = (string) preg_replace_callback(
			'/\bwp-image-(\d+)\b/',
			static function ( $m ) use ( $ids ) {
				return isset( $ids[ (int) $m[1] ] ) ? 'wp-image-{{forj-id:' . $ids[ (int) $m[1] ] . '}}' : $m[0];
			},
			$content
		);
		return self::block_ids(
			$content,
			static function ( $value ) use ( $ids ) {
				$value = (int) $value;
				return isset( $ids[ $value ] ) ? '{{forj-id:' . $ids[ $value ] . '}}' : null;
			}
		);
	}

	/**
	 * Replace placeholders with the new site's addresses and IDs.
	 *
	 * @param string                                 $content Content.
	 * @param array<string,array{id:int,url:string}> $media   Package file => new attachment.
	 * @param array<string,string>                   $pages   Package slug => new address.
	 * @param string                                 $home    Fallback for links to pages that did not come along.
	 * @return string
	 */
	public static function import( $content, array $media, array $pages, $home ) {
		$content = (string) preg_replace_callback(
			'#\{\{forj-id:([a-z0-9._-]+)\}\}#i',
			static function ( $m ) use ( $media ) {
				return isset( $media[ $m[1] ] ) ? (string) (int) $media[ $m[1] ]['id'] : '0';
			},
			(string) $content
		);
		$content = (string) preg_replace_callback(
			'#forj://media/([a-z0-9._-]+)#i',
			static function ( $m ) use ( $media ) {
				return isset( $media[ $m[1] ] ) ? (string) $media[ $m[1] ]['url'] : '';
			},
			$content
		);
		return (string) preg_replace_callback(
			'#forj://page/([a-z0-9-]*)#i',
			static function ( $m ) use ( $pages, $home ) {
				return isset( $pages[ $m[1] ] ) ? (string) $pages[ $m[1] ] : (string) $home;
			},
			$content
		);
	}

	/**
	 * Attachment IDs a page's blocks use (image, cover, media & text, and
	 * wp-image-N classes). Pure.
	 *
	 * @param string $content Content.
	 * @return int[]
	 */
	public static function attachment_ids( $content ) {
		$found = array();
		if ( preg_match_all( '/\bwp-image-(\d+)\b/', (string) $content, $m ) ) {
			foreach ( $m[1] as $id ) {
				$found[ (int) $id ] = true;
			}
		}
		self::block_ids(
			(string) $content,
			static function ( $value ) use ( &$found ) {
				$found[ (int) $value ] = true;
				return null;
			}
		);
		unset( $found[0] );
		$ids = array_keys( $found );
		sort( $ids );
		return $ids;
	}

	/**
	 * Visit the attachment ID attribute of image, cover and media & text block
	 * comments; the callback returns a replacement or null to keep it.
	 *
	 * @param string   $content Content.
	 * @param callable $swap    int-string => string|null.
	 * @return string
	 */
	private static function block_ids( $content, callable $swap ) {
		return (string) preg_replace_callback(
			'/<!--\s+wp:(image|cover|media-text)\s+(\{.*?\})\s+\/?-->/s',
			static function ( $m ) use ( $swap ) {
				$attr  = self::ID_BLOCKS[ $m[1] ];
				$attrs = (string) preg_replace_callback(
					'/("' . $attr . '"\s*:\s*)(\d+)/',
					static function ( $n ) use ( $swap ) {
						$new = $swap( $n[2] );
						return null === $new ? $n[0] : $n[1] . $new;
					},
					$m[2],
					1
				);
				return str_replace( $m[2], $attrs, $m[0] );
			},
			$content
		);
	}
}
