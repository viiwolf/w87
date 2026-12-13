<?php
/**
 * Fleet updates, hub side. The hub keeps W87 plugin and theme zips and
 * offers each one to the connected sites chosen for it. Sites ask with the
 * same key they report with; nothing is pushed into a site that has not
 * turned on "Updates from the hub".
 *
 * @package W87Core
 */

namespace W87\Core\Fleet;

use W87\Core\Reporting\Hub;
use W87\Core\Workspace;

defined( 'ABSPATH' ) || exit;

/**
 * Releases kept on the hub.
 */
final class Releases {

	const OPTION = 'w87_core_fleet_releases';
	const FOLDER = 'w87-fleet';

	/**
	 * Report hub, for key checks.
	 *
	 * @var Hub
	 */
	private $hub;

	/**
	 * Constructor.
	 *
	 * @param Hub $hub Hub.
	 */
	public function __construct( Hub $hub ) {
		$this->hub = $hub;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * REST routes for sites: their offers, and the zips.
	 *
	 * @return void
	 */
	public function routes() {
		register_rest_route(
			'w87/v1',
			'/fleet/offers',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_offers' ),
				// The key in the Authorization header is checked in the callback.
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'w87/v1',
			'/fleet/package/(?P<type>plugin|theme)/(?P<slug>w87-[a-z0-9\-]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_package' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * All releases, keyed "type:slug".
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Save releases. Not autoloaded.
	 *
	 * @param array $releases Releases.
	 * @return void
	 */
	private static function store( array $releases ) {
		ksort( $releases );
		update_option( self::OPTION, $releases, false );
	}

	/**
	 * Folder for the zips, made on first use, closed to browsers.
	 *
	 * @return string|\WP_Error Path with a trailing slash.
	 */
	public static function dir() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return new \WP_Error( 'w87_fleet_dir', __( 'The uploads folder cannot be written.', 'w87-core' ) );
		}
		$dir = trailingslashit( $uploads['basedir'] ) . self::FOLDER . '/';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'w87_fleet_dir', __( 'The uploads folder cannot be written.', 'w87-core' ) );
		}
		if ( ! file_exists( $dir . 'index.php' ) ) {
			file_put_contents( $dir . 'index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Guard files in our own folder.
			file_put_contents( $dir . '.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return $dir;
	}

	/**
	 * Add an uploaded zip. A release of the same plugin or theme is replaced,
	 * keeping its chosen sites; a new release goes to no site until chosen.
	 *
	 * @param string $tmp  Uploaded file path.
	 * @param int    $user User ID.
	 * @return array|\WP_Error The release.
	 */
	public function add( $tmp, $user ) {
		if ( ! is_readable( $tmp ) || filesize( $tmp ) > Package::MAX_BYTES ) {
			return new \WP_Error( 'w87_fleet_size', __( 'The zip is missing or larger than 50 MB.', 'w87-core' ) );
		}
		if ( ! class_exists( '\ZipArchive' ) ) {
			return new \WP_Error( 'w87_fleet_zip', __( 'This server cannot read zip files (PHP zip extension missing).', 'w87-core' ) );
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $tmp ) ) {
			return new \WP_Error( 'w87_fleet_zip', __( 'That file is not a zip.', 'w87-core' ) );
		}
		$names = array();
		for ( $i = 0; $i < $zip->numFiles; $i++ ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive.
			$names[] = (string) $zip->getNameIndex( $i );
		}
		$info = Package::describe(
			$names,
			static function ( $path ) use ( $zip ) {
				return (string) $zip->getFromName( $path, 8192 );
			}
		);
		$zip->close();
		if ( is_wp_error( $info ) ) {
			return $info;
		}
		$dir = self::dir();
		if ( is_wp_error( $dir ) ) {
			return $dir;
		}
		$file = $info['slug'] . '-' . bin2hex( random_bytes( 12 ) ) . '.zip';
		if ( ! @copy( $tmp, $dir . $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Reported below.
			return new \WP_Error( 'w87_fleet_dir', __( 'The zip could not be saved.', 'w87-core' ) );
		}
		$key      = $info['type'] . ':' . $info['slug'];
		$releases = self::all();
		$sites    = array();
		if ( isset( $releases[ $key ] ) ) {
			$sites = $releases[ $key ]['sites'];
			self::delete_file( $releases[ $key ]['file'] );
		}
		$releases[ $key ] = array_merge(
			$info,
			array(
				'key'    => $key,
				'file'   => $file,
				'sha256' => hash_file( 'sha256', $dir . $file ),
				'size'   => (int) filesize( $dir . $file ),
				'added'  => time(),
				'by'     => (int) $user,
				'sites'  => $sites,
			)
		);
		self::store( $releases );
		return $releases[ $key ];
	}

	/**
	 * Choose the sites a release goes to. Only connected site records count.
	 *
	 * @param string $key   Release key.
	 * @param int[]  $sites Site record IDs.
	 * @return bool
	 */
	public function target( $key, array $sites ) {
		$releases = self::all();
		if ( ! isset( $releases[ $key ] ) ) {
			return false;
		}
		$connected                    = wp_list_pluck( $this->sites(), 'id' );
		$releases[ $key ]['sites']    = array_values( array_intersect( array_map( 'absint', $sites ), $connected ) );
		$releases[ $key ]['targeted'] = time();
		self::store( $releases );
		return true;
	}

	/**
	 * Stop offering a release and delete its zip.
	 *
	 * @param string $key Release key.
	 * @return void
	 */
	public function remove( $key ) {
		$releases = self::all();
		if ( isset( $releases[ $key ] ) ) {
			self::delete_file( $releases[ $key ]['file'] );
			unset( $releases[ $key ] );
			self::store( $releases );
		}
	}

	/**
	 * Delete a stored zip by its file name.
	 *
	 * @param string $file File name.
	 * @return void
	 */
	private static function delete_file( $file ) {
		$dir  = self::dir();
		$file = basename( (string) $file );
		if ( ! is_wp_error( $dir ) && '' !== $file && file_exists( $dir . $file ) ) {
			wp_delete_file( $dir . $file );
		}
	}

	/**
	 * Path of a release's zip.
	 *
	 * @param array $release Release.
	 * @return string
	 */
	public static function path( array $release ) {
		$dir = self::dir();
		return is_wp_error( $dir ) ? '' : $dir . basename( (string) $release['file'] );
	}

	/**
	 * Connected site records (those with a key), with their last report.
	 *
	 * @return array<int,array{id:int,title:string,url:string,state:string,report:array|null}>
	 */
	public function sites() {
		$ids = get_posts(
			array(
				'post_type'        => Workspace::SITE,
				'post_status'      => array( 'publish', 'private' ),
				'posts_per_page'   => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only; a hub has far fewer sites.
				'fields'           => 'ids',
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
				'meta_key'         => Hub::META_HASH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin screen only.
			)
		);
		$out = array();
		$now = time();
		foreach ( $ids as $id ) {
			$state = Hub::state( (int) $id, $now );
			$out[] = array(
				'id'     => (int) $id,
				'title'  => get_the_title( $id ),
				'url'    => (string) get_post_meta( $id, 'ws_url', true ),
				'state'  => $state['state'],
				'report' => $state['report'],
			);
		}
		return $out;
	}

	/**
	 * Offers for one site record.
	 *
	 * @param int $site_id Site record ID.
	 * @return array<int,array>
	 */
	public static function offers_for( $site_id ) {
		$out = array();
		foreach ( self::all() as $release ) {
			if ( in_array( (int) $site_id, array_map( 'intval', (array) $release['sites'] ), true ) ) {
				$out[] = array(
					'type'    => $release['type'],
					'slug'    => $release['slug'],
					'name'    => $release['name'],
					'version' => $release['version'],
					'sha256'  => $release['sha256'],
					'size'    => (int) $release['size'],
					// The version in the link means a cache in front of the hub can never hand out an older zip.
					'package' => add_query_arg( 'v', substr( (string) $release['sha256'], 0, 12 ), rest_url( 'w87/v1/fleet/package/' . $release['type'] . '/' . $release['slug'] ) ),
				);
			}
		}
		return $out;
	}

	/**
	 * Site record for the Bearer key of a request, or 0.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return int
	 */
	private function site_for( $request ) {
		$header = (string) $request->get_header( 'authorization' );
		$key    = 0 === stripos( $header, 'Bearer ' ) ? trim( substr( $header, 7 ) ) : '';
		return '' === $key ? 0 : $this->hub->site_for_key( $key );
	}

	/**
	 * GET /w87/v1/fleet/offers.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function rest_offers( $request ) {
		$site = $this->site_for( $request );
		if ( ! $site ) {
			return new \WP_Error( 'w87_report_key', __( 'This key is not connected.', 'w87-core' ), array( 'status' => 401 ) );
		}
		$response = rest_ensure_response(
			array(
				'fleet'  => 1,
				'offers' => self::offers_for( $site ),
			)
		);
		// Offers change whenever a release or its sites change: never cache them.
		foreach ( wp_get_nocache_headers() as $name => $value ) {
			$response->header( $name, $value );
		}
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
		return $response;
	}

	/**
	 * GET /w87/v1/fleet/package/{type}/{slug}: the zip, only to a site it is offered to.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_Error|void
	 */
	public function rest_package( $request ) {
		$site     = $this->site_for( $request );
		$key      = $request['type'] . ':' . $request['slug'];
		$releases = self::all();
		if ( ! $site || ! isset( $releases[ $key ] ) || ! in_array( $site, array_map( 'intval', (array) $releases[ $key ]['sites'] ), true ) ) {
			// One answer for a wrong key and a package not offered.
			return new \WP_Error( 'w87_fleet_package', __( 'Not offered.', 'w87-core' ), array( 'status' => 404 ) );
		}
		$path = self::path( $releases[ $key ] );
		if ( '' === $path || ! is_readable( $path ) ) {
			return new \WP_Error( 'w87_fleet_package', __( 'Not offered.', 'w87-core' ), array( 'status' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: attachment; filename="' . $releases[ $key ]['slug'] . '.' . $releases[ $key ]['version'] . '.zip"' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams the zip.
		exit;
	}

	/**
	 * Ask one site to check its offers now ("Update now"). The site then asks
	 * this hub itself; this request carries no package and no key.
	 *
	 * @param int $site_id Site record ID.
	 * @return true|\WP_Error
	 */
	public function nudge( $site_id ) {
		$hash = (string) get_post_meta( $site_id, Hub::META_HASH, true );
		$url  = (string) get_post_meta( $site_id, 'ws_url', true );
		$host = Hub::host( $url );
		if ( '' === $hash || '' === $host ) {
			return new \WP_Error( 'w87_fleet_site', __( 'Not connected.', 'w87-core' ) );
		}
		if ( Hub::host( home_url() ) === $host ) {
			// This hub is also the site: run the check here.
			do_action( Client::EVENT ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- w87_core_fleet_check.
			return true;
		}
		$time     = time();
		$response = wp_remote_post(
			untrailingslashit( $url ) . '/wp-json/w87/v1/fleet/check',
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'headers'     => array(
					'X-W87-Time'      => (string) $time,
					'X-W87-Signature' => Package::nudge_signature( $hash, $time, $host ),
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'w87_fleet_reach', __( 'Could not reach the site.', 'w87-core' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && is_array( $body ) && ! empty( $body['queued'] ) ) {
			return true;
		}
		if ( 404 === $code ) {
			return new \WP_Error( 'w87_fleet_old', __( 'The site needs W87 Core 0.25.0 or later.', 'w87-core' ) );
		}
		$message = is_array( $body ) && ! empty( $body['message'] ) ? sanitize_text_field( (string) $body['message'] ) : '';
		/* translators: %d: HTTP status code. */
		return new \WP_Error( 'w87_fleet_refused', '' !== $message ? $message : sprintf( __( 'The site answered with error %d.', 'w87-core' ), $code ) );
	}
}
