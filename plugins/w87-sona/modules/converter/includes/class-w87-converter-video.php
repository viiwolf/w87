<?php
/**
 * W87 WebP&M Converter: video module.
 *
 * Makes a .webm copy (VP9 video + Opus audio) of every MP4 / MOV in the Media Library
 * using ffmpeg on the server, and adds it to video players on the site so browsers that
 * play WebM download the smaller file. Originals are never changed.
 *
 * Conversions run in the background, one at a time, so uploads and page loads stay fast.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class W87_Converter_Video {

	const OPTION      = 'w87c_video_settings';
	const META_STATUS = '_w87c_webm_status'; // queued | converting | converted | skipped | error
	const META_BYTES  = '_w87c_webm_bytes';
	const META_NOTE   = '_w87c_webm_note';
	const MIMES       = array( 'video/mp4', 'video/quicktime', 'video/x-m4v' );
	const CHECK_HOOK  = 'w87c_video_check';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'add_attachment', array( $this, 'on_upload' ) );
		add_action( 'delete_attachment', array( $this, 'on_delete' ) );
		add_action( self::CHECK_HOOK, array( $this, 'tick' ) );

		add_filter( 'do_shortcode_tag', array( $this, 'filter_shortcode' ), 20, 2 );
		add_filter( 'wp_video_shortcode', array( $this, 'add_webm_source' ), 20 );

		add_action( 'w87c_after_page', array( $this, 'render_panel' ) );
		add_action( 'admin_post_w87c_video', array( $this, 'handle_action' ) );

		// Piece-by-piece uploader: gets around the web server's ~128 MB limit per request.
		add_action( 'wp_ajax_w87c_video_chunk', array( $this, 'ajax_chunk' ) );
		add_action( 'wp_ajax_w87c_video_finish', array( $this, 'ajax_finish' ) );
	}

	/* ------------------------------------------------------------------
	 * Chunked upload (large videos)
	 * ---------------------------------------------------------------- */

	const CHUNK_BYTES = 16777216;   // 16 MB per request, well under the server limit.
	const MAX_UPLOAD  = 4294967296; // 4 GB per video.

	private static function tmp_dir() {
		$dir = self::jobs_dir() . '/incoming';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
		}
		return $dir;
	}

	private static function upload_check() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => 'You do not have permission to upload files.' ), 403 );
		}
		check_ajax_referer( 'w87c_video_chunk', 'nonce' );
		$uid = isset( $_POST['upload_id'] ) ? sanitize_key( wp_unslash( $_POST['upload_id'] ) ) : ''; // phpcs:ignore
		if ( ! preg_match( '/^[a-z0-9]{16,40}$/', $uid ) ) {
			wp_send_json_error( array( 'message' => 'Bad upload id.' ), 400 );
		}
		return self::tmp_dir() . '/' . get_current_user_id() . '-' . $uid . '.part';
	}

	private static function allowed_name( $name ) {
		return (bool) preg_match( '/\.(mp4|m4v|mov)$/i', $name );
	}

	public function ajax_chunk() {
		$part   = self::upload_check();
		$offset = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : -1; // phpcs:ignore
		$total  = isset( $_POST['total'] ) ? (int) $_POST['total'] : 0; // phpcs:ignore
		$name   = isset( $_POST['name'] ) ? sanitize_file_name( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore
		if ( ! self::allowed_name( $name ) ) {
			wp_send_json_error( array( 'message' => 'Only MP4, M4V or MOV videos can be uploaded here.' ), 400 );
		}
		if ( $total <= 0 || $total > self::MAX_UPLOAD ) {
			wp_send_json_error( array( 'message' => 'Videos can be up to 4 GB.' ), 400 );
		}
		if ( empty( $_FILES['chunk']['tmp_name'] ) || ! is_uploaded_file( $_FILES['chunk']['tmp_name'] ) ) { // phpcs:ignore
			wp_send_json_error( array( 'message' => 'A piece of the file did not arrive. Retrying…' ), 400 );
		}
		$tmp = $_FILES['chunk']['tmp_name']; // phpcs:ignore
		$len = (int) filesize( $tmp );
		if ( $len <= 0 || $len > self::CHUNK_BYTES || $offset < 0 || $offset + $len > $total ) {
			wp_send_json_error( array( 'message' => 'Unexpected piece size.' ), 400 );
		}

		if ( 0 === $offset ) {
			// New upload: clear out abandoned uploads older than a day.
			foreach ( (array) glob( self::tmp_dir() . '/*.part' ) as $old ) {
				if ( $old && filemtime( $old ) < time() - DAY_IN_SECONDS ) {
					@unlink( $old ); // phpcs:ignore
				}
			}
			@unlink( $part ); // phpcs:ignore
		}
		clearstatcache( true, $part );
		$have = file_exists( $part ) ? (int) filesize( $part ) : 0;
		if ( $have === $offset + $len ) {
			wp_send_json_success( array( 'received' => $have ) ); // A retry of a piece we already have.
		}
		if ( $have !== $offset ) {
			wp_send_json_error( array( 'message' => 'Pieces arrived out of order.', 'received' => $have ), 409 );
		}
		$in  = fopen( $tmp, 'rb' );
		$out = fopen( $part, 'ab' );
		if ( ! $in || ! $out ) {
			wp_send_json_error( array( 'message' => 'Could not write the upload to disk.' ), 500 );
		}
		stream_copy_to_stream( $in, $out );
		fclose( $in );
		fclose( $out );
		clearstatcache( true, $part );
		wp_send_json_success( array( 'received' => (int) filesize( $part ) ) );
	}

	public function ajax_finish() {
		$part  = self::upload_check();
		$total = isset( $_POST['total'] ) ? (int) $_POST['total'] : 0; // phpcs:ignore
		$name  = isset( $_POST['name'] ) ? sanitize_file_name( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore
		clearstatcache( true, $part );
		if ( ! file_exists( $part ) || (int) filesize( $part ) !== $total ) {
			wp_send_json_error( array( 'message' => 'The upload is incomplete. Please try again.' ), 400 );
		}
		if ( ! self::allowed_name( $name ) ) {
			@unlink( $part ); // phpcs:ignore
			wp_send_json_error( array( 'message' => 'Only MP4, M4V or MOV videos can be uploaded here.' ), 400 );
		}
		$check = wp_check_filetype_and_ext( $part, $name );
		if ( empty( $check['type'] ) || ! in_array( $check['type'], self::MIMES, true ) ) {
			@unlink( $part ); // phpcs:ignore
			wp_send_json_error( array( 'message' => 'That file does not look like an MP4 or MOV video.' ), 400 );
		}
		@set_time_limit( 300 ); // phpcs:ignore
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$post_data = $title ? array( 'post_title' => $title ) : array();
		$id        = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $part ), 0, null, $post_data );
		if ( is_wp_error( $id ) ) {
			@unlink( $part ); // phpcs:ignore
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 500 );
		}
		// Uploads made here are always converted, whatever the auto setting says.
		$this->queue( $id );
		$this->tick();
		wp_send_json_success(
			array(
				'id'    => $id,
				'title' => get_the_title( $id ),
				'edit'  => get_edit_post_link( $id, 'raw' ),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Settings and environment
	 * ---------------------------------------------------------------- */

	public static function settings() {
		$s = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array(
				'auto'    => 1,   // Convert new video uploads automatically.
				'crf'     => 33,  // VP9 quality: lower = better quality, bigger file.
				'threads' => 4,
			)
		);
	}

	/** Path to the ffmpeg binary, or '' when none is available. */
	public static function ffmpeg() {
		static $path = null;
		if ( null !== $path ) {
			return $path;
		}
		$path       = '';
		$candidates = array();
		if ( defined( 'W87_CONVERTER_FFMPEG' ) ) {
			$candidates[] = W87_CONVERTER_FFMPEG;
		} elseif ( defined( 'WSW_FFMPEG' ) ) {
			// Older wp-config.php files may still use the previous constant name.
			$candidates[] = constant( 'WSW_FFMPEG' );
		}
		if ( function_exists( 'posix_getpwuid' ) && function_exists( 'posix_geteuid' ) ) {
			$pw = posix_getpwuid( posix_geteuid() );
			if ( ! empty( $pw['dir'] ) ) {
				$candidates[] = $pw['dir'] . '/bin/ffmpeg';
			}
		}
		$candidates[] = '/usr/local/bin/ffmpeg';
		$candidates[] = '/usr/bin/ffmpeg';
		foreach ( $candidates as $c ) {
			if ( @is_file( $c ) && @is_executable( $c ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$path = $c;
				break;
			}
		}
		return $path;
	}

	public static function can_run() {
		return '' !== self::ffmpeg() && function_exists( 'proc_open' );
	}

	private static function jobs_dir() {
		$u   = wp_get_upload_dir();
		$dir = trailingslashit( $u['basedir'] ) . 'w87c-video-jobs';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			@file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
			@file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
		}
		return $dir;
	}

	private static function webm_path( $file ) {
		return preg_replace( '/\.[^.\/]+$/', '', $file ) . '.webm';
	}

	/** Phone-friendly H.264 copy (720p, fast start). Plays on every phone, iPhones included. */
	private static function mobile_path( $file ) {
		return preg_replace( '/\.[^.\/]+$/', '', $file ) . '-web.mp4';
	}

	const META_MOBILE = '_w87c_mobile_bytes';

	private static function is_video( $id ) {
		return in_array( get_post_mime_type( $id ), self::MIMES, true );
	}

	/* ------------------------------------------------------------------
	 * Queue
	 * ---------------------------------------------------------------- */

	public function on_upload( $id ) {
		if ( ! self::is_video( $id ) || ! self::settings()['auto'] ) {
			return;
		}
		$this->queue( $id );
	}

	public function queue( $id ) {
		$status = get_post_meta( $id, self::META_STATUS, true );
		if ( 'converting' === $status ) {
			return;
		}
		update_post_meta( $id, self::META_STATUS, 'queued' );
		delete_post_meta( $id, self::META_NOTE );
		$this->schedule( 5 );
	}

	private function schedule( $delay ) {
		if ( ! wp_next_scheduled( self::CHECK_HOOK ) ) {
			wp_schedule_single_event( time() + $delay, self::CHECK_HOOK );
		}
	}

	private static function ids_with_status( $status ) {
		return get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => self::MIMES,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'meta_key'       => self::META_STATUS, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $status, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/**
	 * Background heartbeat: finish jobs that are done, start the next queued one,
	 * and keep checking while anything is still running or waiting.
	 */
	public function tick() {
		$running = self::ids_with_status( 'converting' );
		foreach ( $running as $id ) {
			$this->finish_if_done( $id );
		}
		$running = self::ids_with_status( 'converting' );
		if ( ! $running ) {
			$queued = self::ids_with_status( 'queued' );
			if ( $queued ) {
				$this->start( (int) $queued[0] );
				$running = array( $queued[0] );
			}
		}
		if ( $running || self::ids_with_status( 'queued' ) ) {
			wp_schedule_single_event( time() + 60, self::CHECK_HOOK );
		}
	}

	private function start( $id ) {
		$src = get_attached_file( $id );
		if ( ! $src || ! file_exists( $src ) ) {
			$this->mark( $id, 'error', 'The original video file is missing.' );
			return;
		}
		if ( ! self::can_run() ) {
			$this->mark( $id, 'error', 'ffmpeg is not available on this server.' );
			return;
		}
		$dst    = self::webm_path( $src );
		$part   = $dst . '.part';
		$dir    = self::jobs_dir();
		$status = $dir . '/' . $id . '.status';
		$log    = $dir . '/' . $id . '.log';
		@unlink( $status ); // phpcs:ignore
		$s = self::settings();

		$ff  = escapeshellarg( self::ffmpeg() );
		$cmd = $ff . ' -nostdin -y -i ' . escapeshellarg( $src )
			. ' -map 0:v:0 -map 0:a:0? -c:v libvpx-vp9 -b:v 0 -crf ' . (int) $s['crf']
			. ' -deadline good -cpu-used 4 -row-mt 1 -threads ' . (int) $s['threads']
			. ' -pix_fmt yuv420p -c:a libopus -b:a 96k -f webm ' . escapeshellarg( $part )
			. ' && mv -f ' . escapeshellarg( $part ) . ' ' . escapeshellarg( $dst );
		// Then the phone-friendly MP4: shortest side 720 px, H.264 High, AAC, index at the front.
		$mob  = self::mobile_path( $src );
		$mpart = $mob . '.part';
		$cmd .= ' && ' . $ff . ' -nostdin -y -i ' . escapeshellarg( $src )
			. ' -map 0:v:0 -map 0:a:0? -vf ' . escapeshellarg( "scale=w='if(gt(iw,ih),-2,min(720,iw))':h='if(gt(iw,ih),min(720,ih),-2)'" )
			. ' -c:v libx264 -preset slow -crf 23 -profile:v high -level 4.0 -pix_fmt yuv420p'
			. ' -threads ' . (int) $s['threads'] . ' -c:a aac -b:a 128k -ac 2 -movflags +faststart -f mp4 ' . escapeshellarg( $mpart )
			. ' && mv -f ' . escapeshellarg( $mpart ) . ' ' . escapeshellarg( $mob );
		$job = 'nice -n 15 sh -c ' . escapeshellarg( $cmd . '; echo $? > ' . escapeshellarg( $status ) );
		$full = 'nohup setsid ' . $job . ' > ' . escapeshellarg( $log ) . ' 2>&1 < /dev/null &';

		$p = proc_open( $full, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
		if ( ! is_resource( $p ) ) {
			$this->mark( $id, 'error', 'Could not start ffmpeg.' );
			return;
		}
		foreach ( $pipes as $pipe ) {
			fclose( $pipe );
		}
		proc_close( $p );
		update_post_meta( $id, self::META_STATUS, 'converting' );
		update_post_meta( $id, '_w87c_webm_started', time() );
	}

	private function finish_if_done( $id ) {
		$status = self::jobs_dir() . '/' . $id . '.status';
		if ( ! file_exists( $status ) ) {
			$started = (int) get_post_meta( $id, '_w87c_webm_started', true );
			if ( $started && time() - $started > 3 * HOUR_IN_SECONDS ) {
				$this->mark( $id, 'error', 'The conversion did not finish within 3 hours.' );
			}
			return;
		}
		$code = (int) trim( (string) file_get_contents( $status ) );
		@unlink( $status ); // phpcs:ignore
		$src  = get_attached_file( $id );
		$dst  = self::webm_path( $src );
		@unlink( $dst . '.part' ); // phpcs:ignore
		$mob = self::mobile_path( $src );
		@unlink( $mob . '.part' ); // phpcs:ignore
		if ( file_exists( $mob ) && filesize( $mob ) > 0 && filesize( $mob ) < filesize( $src ) ) {
			update_post_meta( $id, self::META_MOBILE, (int) filesize( $mob ) );
		} else {
			if ( file_exists( $mob ) ) {
				@unlink( $mob ); // phpcs:ignore
			}
			delete_post_meta( $id, self::META_MOBILE );
		}
		if ( 0 !== $code || ! file_exists( $dst ) ) {
			$this->mark( $id, 'error', 'ffmpeg stopped with an error (code ' . $code . '). See w87c-video-jobs/' . $id . '.log.' );
			return;
		}
		$orig = (int) filesize( $src );
		$webm = (int) filesize( $dst );
		if ( $webm >= $orig ) {
			@unlink( $dst ); // phpcs:ignore
			$this->mark( $id, 'skipped', 'The WebM came out larger than the original, so the original is used.' );
			return;
		}
		update_post_meta( $id, self::META_BYTES, $webm );
		$this->mark( $id, 'converted', '' );
		@unlink( self::jobs_dir() . '/' . $id . '.log' ); // phpcs:ignore
		if ( function_exists( 'WP_Optimize' ) ) {
			try {
				WP_Optimize()->get_page_cache()->purge();
			} catch ( \Throwable $e ) { // phpcs:ignore
			}
		}
	}

	private function mark( $id, $status, $note ) {
		update_post_meta( $id, self::META_STATUS, $status );
		if ( $note ) {
			update_post_meta( $id, self::META_NOTE, $note );
		} else {
			delete_post_meta( $id, self::META_NOTE );
		}
	}

	public function on_delete( $id ) {
		if ( ! self::is_video( $id ) ) {
			return;
		}
		$src = get_attached_file( $id );
		if ( $src ) {
			@unlink( self::webm_path( $src ) ); // phpcs:ignore
			@unlink( self::mobile_path( $src ) ); // phpcs:ignore
		}
	}

	/* ------------------------------------------------------------------
	 * Front end. Source order: phone-friendly MP4 (plays everywhere, smallest),
	 * then WebM (for browsers without H.264), then the original as the last resort.
	 * WebM is not listed first because iPhone Safari can claim WebM support and
	 * then fail to play it.
	 * ---------------------------------------------------------------- */

	public function filter_shortcode( $output, $tag ) {
		if ( 'fusion_video' !== $tag && 'video' !== $tag ) {
			return $output;
		}
		return $this->add_webm_source( $output );
	}

	public function add_webm_source( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<source' ) || false !== stripos( $html, 'data-w87c' ) ) {
			return $html;
		}
		$u       = wp_get_upload_dir();
		$baseurl = preg_replace( '#^https?:#i', '', $u['baseurl'] );
		$basedir = trailingslashit( $u['basedir'] );
		$changed = false;
		$html    = preg_replace_callback(
			'#<source\b[^>]*\bsrc=(["\'])((?:https?:)?' . preg_quote( $baseurl, '#' ) . '/([^"\'?]+?)\.(?:mp4|m4v|mov))(?:\?[^"\']*)?\1[^>]*>#i',
			function ( $m ) use ( $basedir, &$changed ) {
				$rel  = rawurldecode( $m[3] );
				if ( '-web' === substr( $rel, -4 ) ) {
					return $m[0];
				}
				$base = preg_replace( '/\.(mp4|m4v|mov)$/i', '', $m[2] );
				$add  = '';
				if ( file_exists( $basedir . $rel . '-web.mp4' ) ) {
					$add .= '<source src="' . esc_url( $base . '-web.mp4' ) . '" type="video/mp4" data-w87c="mobile">';
				}
				if ( file_exists( $basedir . $rel . '.webm' ) ) {
					$add .= '<source src="' . esc_url( $base . '.webm' ) . '" type="video/webm" data-w87c="webm">';
				}
				if ( '' === $add ) {
					return $m[0];
				}
				$changed = true;
				return $add . $m[0];
			},
			$html
		);
		if ( $changed ) {
			// Drop any other WebM source (e.g. a theme "WebM" field) so the order above wins.
			$html = preg_replace( '#<source\b(?![^>]*data-w87c)[^>]*type=(["\'])video/webm\1[^>]*>#i', '', $html );
		}
		return $html;
	}

	/* ------------------------------------------------------------------
	 * Admin panel (shown under the image tools on Media > WebP Converter)
	 * ---------------------------------------------------------------- */

	public function handle_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to do this.', 403 );
		}
		check_admin_referer( 'w87c_video' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : ''; // phpcs:ignore
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore

		if ( 'convert' === $do && $id && self::is_video( $id ) ) {
			$this->queue( $id );
		} elseif ( 'convert_all' === $do ) {
			foreach ( $this->all_videos() as $vid ) {
				$st = get_post_meta( $vid, self::META_STATUS, true );
				if ( ! in_array( $st, array( 'converted', 'converting', 'queued' ), true ) ) {
					$this->queue( $vid );
				}
			}
		} elseif ( 'remove' === $do && $id && self::is_video( $id ) ) {
			$src = get_attached_file( $id );
			if ( $src ) {
				@unlink( self::webm_path( $src ) ); // phpcs:ignore
				@unlink( self::mobile_path( $src ) ); // phpcs:ignore
			}
			delete_post_meta( $id, self::META_STATUS );
			delete_post_meta( $id, self::META_BYTES );
			delete_post_meta( $id, self::META_MOBILE );
			delete_post_meta( $id, self::META_NOTE );
		} elseif ( 'auto' === $do ) {
			$s         = self::settings();
			$s['auto'] = empty( $_POST['auto'] ) ? 0 : 1; // phpcs:ignore
			update_option( self::OPTION, $s, false );
		}
		// Start work straight away instead of waiting for the next visitor to trigger WP-Cron.
		$this->tick();
		wp_safe_redirect( admin_url( 'upload.php?page=w87-converter#w87c-videos' ) );
		exit;
	}

	private function all_videos() {
		return get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => self::MIMES,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'DESC',
			)
		);
	}

	public function render_panel() {
		$this->tick();
		$s      = self::settings();
		$ok     = self::can_run();
		$videos = $this->all_videos();
		$labels = array(
			'queued'     => 'Waiting',
			'converting' => 'Converting…',
			'converted'  => 'Done',
			'skipped'    => 'Kept original',
			'error'      => 'Failed',
		);
		$form = function ( $do, $label, $id = 0, $class = 'button' ) {
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
				<?php wp_nonce_field( 'w87c_video' ); ?>
				<input type="hidden" name="action" value="w87c_video">
				<input type="hidden" name="do" value="<?php echo esc_attr( $do ); ?>">
				<?php if ( $id ) : ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php endif; ?>
				<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
			</form>
			<?php
		};
		?>
		<section class="w87c-panel" id="w87c-videos">
			<h2>Videos → Phone MP4 + WebM</h2>
			<p class="description">Makes two smaller copies of every MP4 / MOV video: a phone-friendly 720p MP4 that plays on every phone and browser (iPhones included), and a .webm for browsers without MP4 support. Originals are never changed. Conversions run in the background, one at a time, and a one-minute video usually takes a few minutes.</p>
			<?php if ( ! $ok ) : ?>
				<p><strong>ffmpeg was not found on this server, so videos cannot be converted.</strong></p>
			<?php else : ?>
				<p>
					<?php $form( 'convert_all', 'Convert all videos', 0, 'button button-primary' ); ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:12px">
						<?php wp_nonce_field( 'w87c_video' ); ?>
						<input type="hidden" name="action" value="w87c_video">
						<input type="hidden" name="do" value="auto">
						<label><input type="checkbox" name="auto" value="1" <?php checked( $s['auto'] ); ?> onchange="this.form.submit()"> Convert new video uploads automatically</label>
					</form>
				</p>
				<div class="w87c-upload" id="w87c-video-upload" style="max-width:980px;margin:18px 0;padding:16px 18px;border:2px dashed #c3c4c7;border-radius:8px;background:#fff">
					<h3 style="margin:0 0 6px">Upload a large video</h3>
					<p class="description" style="margin:0 0 12px">Use this for videos over 128 MB (up to 4 GB). The file is sent in small pieces, added to the Media Library, and converted to WebM automatically. MP4, M4V or MOV. Keep this tab open until it says Done.</p>
					<p style="margin:0 0 10px">
						<input type="file" id="w87c-vu-file" accept="video/mp4,video/quicktime,video/x-m4v,.mp4,.m4v,.mov">
						<button type="button" class="button button-primary" id="w87c-vu-go" disabled>Upload video</button>
						<button type="button" class="button" id="w87c-vu-cancel" style="display:none">Cancel</button>
					</p>
					<div id="w87c-vu-bar" style="display:none;height:14px;background:#f0f0f1;border-radius:7px;overflow:hidden;max-width:620px"><div id="w87c-vu-fill" style="height:100%;width:0;background:#2271b1;transition:width .2s"></div></div>
					<p id="w87c-vu-msg" style="margin:8px 0 0"></p>
				</div>
				<script>
				(function () {
					var CHUNK = <?php echo (int) self::CHUNK_BYTES; ?>, MAX = <?php echo (int) self::MAX_UPLOAD; ?>;
					var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
					var nonce = <?php echo wp_json_encode( wp_create_nonce( 'w87c_video_chunk' ) ); ?>;
					var input = document.getElementById('w87c-vu-file'), go = document.getElementById('w87c-vu-go'),
						cancel = document.getElementById('w87c-vu-cancel'), bar = document.getElementById('w87c-vu-bar'),
						fill = document.getElementById('w87c-vu-fill'), msg = document.getElementById('w87c-vu-msg');
					var stop = false, busy = false;
					function mb(b) { return (b / 1048576).toFixed(1) + ' MB'; }
					function say(t, err) { msg.textContent = t; msg.style.color = err ? '#b32d2e' : ''; }
					input.addEventListener('change', function () {
						var f = input.files[0];
						go.disabled = !f;
						if (!f) { say(''); return; }
						if (!/\.(mp4|m4v|mov)$/i.test(f.name)) { go.disabled = true; say('Please choose an MP4, M4V or MOV video.', true); return; }
						if (f.size > MAX) { go.disabled = true; say('This video is larger than 4 GB.', true); return; }
						say(f.name + ' (' + mb(f.size) + ')');
					});
					window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
					function post(fields) {
						var fd = new FormData();
						fd.append('nonce', nonce);
						Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
						return fetch(ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
							return r.json().catch(function () { throw new Error('The server answered with an error (' + r.status + ').'); });
						}).then(function (j) {
							if (!j || !j.success) { var e = new Error((j && j.data && j.data.message) || 'Upload failed.'); e.data = j && j.data; throw e; }
							return j.data;
						});
					}
					async function sendPiece(base, offset, blob) {
						for (var attempt = 1; ; attempt++) {
							try {
								var d = Object.assign({ action: 'w87c_video_chunk', offset: offset }, base);
								d.chunk = blob;
								return await post(d);
							} catch (e) {
								if (stop || attempt >= 4) { throw e; }
								say('Connection hiccup, retrying… (' + attempt + '/3)');
								await new Promise(function (r) { setTimeout(r, 2000 * attempt); });
							}
						}
					}
					cancel.addEventListener('click', function () { stop = true; say('Cancelling…'); });
					go.addEventListener('click', async function () {
						var f = input.files[0];
						if (!f || busy) { return; }
						busy = true; stop = false;
						go.disabled = true; input.disabled = true; cancel.style.display = '';
						bar.style.display = ''; fill.style.width = '0';
						var id = (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2)).replace(/[^a-z0-9]/g, '').slice(0, 32);
						var base = { upload_id: id, name: f.name, total: f.size };
						try {
							for (var off = 0; off < f.size; off += CHUNK) {
								if (stop) { throw new Error('Upload cancelled.'); }
								await sendPiece(base, off, f.slice(off, Math.min(off + CHUNK, f.size)));
								var done = Math.min(off + CHUNK, f.size);
								fill.style.width = (done / f.size * 100).toFixed(1) + '%';
								say('Uploading… ' + mb(done) + ' of ' + mb(f.size));
							}
							say('Adding to the Media Library…');
							var title = f.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ');
							var res = await post(Object.assign({ action: 'w87c_video_finish', title: title }, base));
							busy = false;
							say('Done: "' + res.title + '" is in the Media Library and converting to WebM now. Reloading…');
							setTimeout(function () { location.href = location.pathname + location.search + '#w87c-videos'; location.reload(); }, 1500);
						} catch (e) {
							busy = false;
							say(e.message, true);
							go.disabled = false; input.disabled = false; cancel.style.display = 'none';
						}
					});
				})();
				</script>
			<?php endif; ?>
			<?php if ( ! $videos ) : ?>
				<p>No videos in the Media Library yet.</p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:980px">
					<thead><tr><th>Video</th><th>Original</th><th>WebM</th><th>Phone MP4</th><th>Status</th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $videos as $id ) :
						$file  = get_attached_file( $id );
						$orig  = ( $file && file_exists( $file ) ) ? filesize( $file ) : 0;
						$st    = get_post_meta( $id, self::META_STATUS, true );
						$webm  = (int) get_post_meta( $id, self::META_BYTES, true );
						$note  = get_post_meta( $id, self::META_NOTE, true );
						$title = get_the_title( $id ) ? get_the_title( $id ) : basename( (string) $file );
						?>
						<tr>
							<td><a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>"><?php echo esc_html( $title ); ?></a></td>
							<td><?php echo esc_html( $orig ? size_format( $orig, 1 ) : '—' ); ?></td>
							<td><?php echo esc_html( ( 'converted' === $st && $webm ) ? size_format( $webm, 1 ) . ( $orig ? ' (' . round( 100 - $webm / $orig * 100 ) . '% smaller)' : '' ) : '—' ); ?></td>
							<?php $mob = (int) get_post_meta( $id, self::META_MOBILE, true ); ?>
							<td><?php echo esc_html( ( 'converted' === $st && $mob ) ? size_format( $mob, 1 ) . ( $orig ? ' (' . round( 100 - $mob / $orig * 100 ) . '% smaller)' : '' ) : '—' ); ?></td>
							<td><?php echo esc_html( $st ? $labels[ $st ] : 'Not converted' ); ?><?php if ( $note ) : ?><br><small><?php echo esc_html( $note ); ?></small><?php endif; ?></td>
							<td>
								<?php
								if ( $ok && ! in_array( $st, array( 'queued', 'converting' ), true ) ) {
									$form( 'convert', 'converted' === $st ? 'Convert again' : 'Convert', $id );
								}
								if ( 'converted' === $st ) {
									echo ' ';
									$form( 'remove', 'Remove WebM', $id, 'button w87c-danger' );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( self::ids_with_status( 'converting' ) || self::ids_with_status( 'queued' ) ) : ?>
					<p class="description">A conversion is running. Reload this page in a minute or two to see the result.</p>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}
}
