<?php
/**
 * Detects W87 products without depending on them.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Reads installed plugins and themes. Never installs, activates or changes anything.
 *
 * A product is found by the "W87 Product" file header (for example "W87 Product: lumi")
 * or, as a fallback, by its known plugin file or theme folder.
 */
final class Products {

	const HEADER = 'W87 Product';

	const ACTIVE       = 'active';
	const INACTIVE     = 'inactive';
	const MISSING      = 'not-installed';
	const PLANNED      = 'planned';
	const NEEDS_UPDATE = 'needs-update';
	const IN_CORE      = 'in-core';

	/**
	 * Cached detection result for this request.
	 *
	 * @var array|null
	 */
	private $cache = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'extra_plugin_headers', array( __CLASS__, 'add_header' ) );
		add_filter( 'extra_theme_headers', array( __CLASS__, 'add_header' ) );
	}

	/**
	 * Teach WordPress to read the W87 Product header.
	 *
	 * @param string[] $headers Extra headers.
	 * @return string[]
	 */
	public static function add_header( $headers ) {
		$headers   = (array) $headers;
		$headers[] = self::HEADER;
		return array_values( array_unique( $headers ) );
	}

	/**
	 * Plugin file of converter 1.x, used only to report an install that still needs the 2.0 upgrade.
	 */
	const LEGACY_CONVERTER = 'wolfshark-webp/wolfshark-webp.php';

	/**
	 * Old product keys that a "W87 Product" header may still use.
	 */
	const ALIASES = array(
		'theme'          => 'tema',
		'visual-builder' => 'viza',
		'builder'        => 'viza',
		'media'          => 'medi',
		'branding'       => 'noto',
		'forge'          => 'forj',
		'booking'        => 'taso',
	);

	/**
	 * Build one definition.
	 *
	 * @param string   $name        Name.
	 * @param string   $description Description.
	 * @param string   $type        plugin, theme or module.
	 * @param string[] $files       Known plugin files or theme folders.
	 * @param bool     $planned     Not released yet.
	 * @return array<string,mixed>
	 */
	private static function def( $name, $description, $type, array $files, $planned = false ) {
		return array(
			'name'        => $name,
			'description' => $description,
			'type'        => $type,
			'files'       => $files,
			'min_version' => '',
			'planned'     => $planned,
		);
	}

	/**
	 * Current key for a header value, mapping retired names.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function canonical( $key ) {
		$key = (string) $key;
		return isset( self::ALIASES[ $key ] ) ? self::ALIASES[ $key ] : $key;
	}

	/**
	 * Known products. Filterable so later products can add themselves.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function definitions() {
		$defs = array(
			'lumi'      => self::def( 'W87 Lumi', __( 'Photo and video galleries, lightbox', 'w87-core' ), 'plugin', array( 'w87-lumi/w87-lumi.php' ) ),
			'sona'      => self::def( 'W87 Sona', __( 'Audio player, playlists and podcasts', 'w87-core' ), 'plugin', array( 'w87-sona/w87-sona.php' ) ),
			'converter' => self::def( 'W87 WebP&M Converter', __( 'Image conversion, moving into Medi', 'w87-core' ), 'plugin', array( 'w87-converter/w87-converter.php', self::LEGACY_CONVERTER ) ),
			'tema'      => self::def( 'W87 Tema', __( 'Block theme and kits', 'w87-core' ), 'theme', array( 'w87-tema', 'w87-theme', 'w87' ), true ),
			'viza'      => self::def( 'W87 Viza', __( 'Visual builder on the block editor', 'w87-core' ), 'plugin', array( 'w87-viza/w87-viza.php', 'w87-visual-builder/w87-visual-builder.php' ), true ),
			'medi'      => array_merge( self::def( 'W87 Medi', __( 'Media library, folders and usage', 'w87-core' ), 'module', array() ), array( 'core' => true ) ),
			'noto'      => array_merge( self::def( 'W87 Noto', __( 'Logos, favicon and brand settings', 'w87-core' ), 'module', array() ), array( 'core' => true ) ),
			'taso'      => self::def( 'W87 Taso', __( 'Booking, scheduling and reservations', 'w87-core' ), 'plugin', array( 'w87-taso/w87-taso.php' ), true ),
			'forj'      => array_merge( self::def( 'W87 Forj', __( 'Site packages and deployment', 'w87-core' ), 'module', array() ), array( 'core' => true ) ),
		);
		$defs = apply_filters( 'w87_core_products', $defs );
		return is_array( $defs ) ? $defs : array();
	}

	/**
	 * Detected products with their status.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function detect() {
		if ( null !== $this->cache ) {
			return $this->cache;
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = array();
		foreach ( (array) get_plugins() as $file => $data ) {
			$plugins[ $file ] = array(
				'version' => isset( $data['Version'] ) ? (string) $data['Version'] : '',
				'product' => isset( $data[ self::HEADER ] ) ? sanitize_key( $data[ self::HEADER ] ) : '',
				'active'  => is_plugin_active( $file ),
			);
		}
		$themes     = array();
		$stylesheet = get_stylesheet();
		$template   = get_template();
		foreach ( wp_get_themes() as $slug => $theme ) {
			$themes[ $slug ] = array(
				'version' => (string) $theme->get( 'Version' ),
				'product' => sanitize_key( (string) $theme->get( self::HEADER ) ),
				'active'  => ( $slug === $stylesheet || $slug === $template ),
			);
		}
		$this->cache = self::match( self::definitions(), $plugins, $themes );
		return $this->cache;
	}

	/**
	 * Pure matching of definitions against installed items. Unit tested.
	 *
	 * @param array $defs    Product definitions.
	 * @param array $plugins file => [version, product, active].
	 * @param array $themes  slug => [version, product, active].
	 * @return array<string,array<string,mixed>>
	 */
	public static function match( array $defs, array $plugins, array $themes ) {
		$out = array();
		foreach ( $defs as $key => $def ) {
			$def   = (array) $def;
			$type  = isset( $def['type'] ) && in_array( $def['type'], array( 'theme', 'module' ), true ) ? $def['type'] : 'plugin';
			$items = 'theme' === $type ? $themes : ( 'module' === $type ? array() : $plugins );
			$found = null;
			$where = '';
			foreach ( $items as $id => $item ) {
				if ( isset( $item['product'] ) && self::canonical( $item['product'] ) === (string) $key ) {
					$found = $item;
					$where = (string) $id;
					break;
				}
			}
			if ( null === $found && ! empty( $def['files'] ) ) {
				foreach ( (array) $def['files'] as $file ) {
					if ( isset( $items[ $file ] ) ) {
						$found = $items[ $file ];
						$where = (string) $file;
						break;
					}
				}
			}
			if ( null === $found && ! empty( $def['core'] ) ) {
				$status = self::IN_CORE;
			} elseif ( null === $found ) {
				$status = ! empty( $def['planned'] ) ? self::PLANNED : self::MISSING;
			} elseif ( ! empty( $def['min_version'] ) && version_compare( (string) $found['version'], (string) $def['min_version'], '<' ) ) {
				$status = self::NEEDS_UPDATE;
			} else {
				$status = ! empty( $found['active'] ) ? self::ACTIVE : self::INACTIVE;
			}
			$out[ (string) $key ] = array(
				'key'         => (string) $key,
				'name'        => isset( $def['name'] ) ? (string) $def['name'] : (string) $key,
				'description' => isset( $def['description'] ) ? (string) $def['description'] : '',
				'type'        => $type,
				'status'      => $status,
				'version'     => null !== $found ? (string) $found['version'] : '',
				'location'    => $where,
			);
		}
		return $out;
	}

	/**
	 * Human label for a status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	public static function status_label( $status ) {
		$labels = array(
			self::ACTIVE       => __( 'Active', 'w87-core' ),
			self::INACTIVE     => __( 'Installed, inactive', 'w87-core' ),
			self::MISSING      => __( 'Not installed', 'w87-core' ),
			self::PLANNED      => __( 'Planned', 'w87-core' ),
			self::NEEDS_UPDATE => __( 'Needs update', 'w87-core' ),
			self::IN_CORE      => __( 'In Core', 'w87-core' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}
}
