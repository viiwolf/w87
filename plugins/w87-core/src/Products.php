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
	 * Known products. Filterable so later products can add themselves.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function definitions() {
		$defs = array(
			'lumi'           => array(
				'name'        => 'W87 Lumi',
				'description' => __( 'Image and video lightbox', 'w87-core' ),
				'type'        => 'plugin',
				'files'       => array( 'w87-lumi/w87-lumi.php' ),
				'min_version' => '',
				'planned'     => false,
			),
			'sona'           => array(
				'name'        => 'W87 Sona',
				'description' => __( 'Audio toolkit', 'w87-core' ),
				'type'        => 'plugin',
				'files'       => array( 'w87-sona/w87-sona.php' ),
				'min_version' => '',
				'planned'     => false,
			),
			'theme'          => array(
				'name'        => 'W87 Theme',
				'description' => __( 'Optional companion theme', 'w87-core' ),
				'type'        => 'theme',
				'files'       => array( 'w87-theme', 'w87' ),
				'min_version' => '',
				'planned'     => true,
			),
			'visual-builder' => array(
				'name'        => 'W87 Visual Builder',
				'description' => __( 'Future editing environment', 'w87-core' ),
				'type'        => 'plugin',
				'files'       => array( 'w87-visual-builder/w87-visual-builder.php' ),
				'min_version' => '',
				'planned'     => true,
			),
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
			$type  = isset( $def['type'] ) && 'theme' === $def['type'] ? 'theme' : 'plugin';
			$items = 'theme' === $type ? $themes : $plugins;
			$found = null;
			$where = '';
			foreach ( $items as $id => $item ) {
				if ( isset( $item['product'] ) && (string) $key === $item['product'] ) {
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
			if ( null === $found ) {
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
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}
}
