<?php
/**
 * W87 Medi > Convert: the WebP&M converter, drawn in the Medi design.
 *
 * @package W87Core
 */

namespace W87\Core\Admin;

use W87\Core\UI;

defined( 'ABSPATH' ) || exit;

/**
 * Medi owns the screen, the converter owns the work. There is one engine (the
 * W87 WebP&M Converter, standalone or inside W87 Sona) and one set of
 * settings (its w87c_settings option). This screen reads the converter's
 * numbers, saves through its registered setting and runs through its own
 * AJAX actions and admin.js, so nothing is converted or stored twice and the
 * converter keeps working on its own on sites without W87 Core.
 */
final class MediConvert {

	const LATEST = 6;
	const VIDEOS = 8;

	/**
	 * Is a converter with the API this screen needs loaded?
	 *
	 * @return bool
	 */
	public static function ready() {
		return class_exists( 'W87_Converter' )
			&& method_exists( 'W87_Converter', 'instance' )
			&& method_exists( 'W87_Converter', 'stats' )
			&& method_exists( 'W87_Converter', 'settings' )
			&& defined( 'W87_CONVERTER_URL' );
	}

	/**
	 * One line for an image the converter has seen. Pure.
	 *
	 * @param string $status converted, skipped or error.
	 * @param int    $orig   Original bytes.
	 * @param int    $webp   WebP bytes.
	 * @param string $note   Converter note.
	 * @return array{0:string,1:string} Status class and detail text.
	 */
	public static function detail( $status, $orig, $webp, $note = '' ) {
		$orig = (int) $orig;
		$webp = (int) $webp;
		if ( 'converted' === $status ) {
			if ( $orig > 0 && $webp > 0 ) {
				return array(
					'converted',
					sprintf(
						/* translators: 1: size before, 2: size after, 3: percent smaller */
						__( '%1$s → %2$s · %3$d%% smaller', 'w87-core' ),
						size_format( $orig, 1 ),
						size_format( $webp, 1 ),
						max( 0, (int) round( 100 - $webp / $orig * 100 ) )
					),
				);
			}
			return array( 'converted', __( 'Converted', 'w87-core' ) );
		}
		if ( 'skipped' === $status ) {
			return array( 'skipped', '' !== $note ? $note : __( 'Kept original', 'w87-core' ) );
		}
		return array( 'error', '' !== $note ? $note : __( 'Failed', 'w87-core' ) );
	}

	/**
	 * Images the converter handled most recently, newest first.
	 *
	 * @param int $limit How many.
	 * @return array<int,array{id:int,title:string,status:string,detail:string}>
	 */
	private static function latest( $limit ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only list of the converter's own post meta.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value AS status FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY post_id DESC LIMIT %d",
				\W87_Converter::META_STATUS,
				(int) $limit
			)
		);
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$id    = (int) $row->post_id;
			$d     = self::detail(
				(string) $row->status,
				(int) get_post_meta( $id, \W87_Converter::META_ORIG, true ),
				(int) get_post_meta( $id, \W87_Converter::META_WEBP, true ),
				(string) get_post_meta( $id, \W87_Converter::META_NOTE, true )
			);
			$title = get_the_title( $id );
			$out[] = array(
				'id'     => $id,
				'title'  => '' !== $title ? $title : '#' . $id,
				'status' => $d[0],
				'detail' => $d[1],
			);
		}
		return $out;
	}

	/**
	 * Images that failed, with the converter's note.
	 *
	 * @return array<int,array{id:int,title:string,note:string}>
	 */
	private static function failures() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only list of the converter's own post meta.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = 'error' ORDER BY post_id DESC LIMIT 20",
				\W87_Converter::META_STATUS
			)
		);
		$out = array();
		foreach ( (array) $ids as $id ) {
			$id    = (int) $id;
			$title = get_the_title( $id );
			$out[] = array(
				'id'    => $id,
				'title' => '' !== $title ? $title : '#' . $id,
				'note'  => (string) get_post_meta( $id, \W87_Converter::META_NOTE, true ),
			);
		}
		return $out;
	}

	/**
	 * Is the video part of the converter loaded?
	 *
	 * @return bool
	 */
	private static function video_ready() {
		return class_exists( 'W87_Converter_Video' ) && method_exists( 'W87_Converter_Video', 'can_run' );
	}

	/**
	 * Latest videos and their copies.
	 *
	 * @return array<int,array>
	 */
	private static function videos() {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => \W87_Converter_Video::MIMES,
				'posts_per_page' => self::VIDEOS,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'DESC',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$file  = get_attached_file( $id );
			$title = get_the_title( $id );
			$out[] = array(
				'id'     => (int) $id,
				'title'  => '' !== $title ? $title : wp_basename( (string) $file ),
				'orig'   => ( $file && file_exists( $file ) ) ? (int) filesize( $file ) : 0,
				'status' => (string) get_post_meta( $id, \W87_Converter_Video::META_STATUS, true ),
				'webm'   => (int) get_post_meta( $id, \W87_Converter_Video::META_BYTES, true ),
				'mobile' => defined( 'W87_Converter_Video::META_MOBILE' ) ? (int) get_post_meta( $id, \W87_Converter_Video::META_MOBILE, true ) : 0,
				'note'   => (string) get_post_meta( $id, \W87_Converter_Video::META_NOTE, true ),
			);
		}
		return $out;
	}

	/**
	 * Scripts: the converter's own admin.js runs the buttons; medi-convert.js
	 * adds the quality readout, the video toggle and the large video upload.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! self::ready() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ver = defined( 'W87_CONVERTER_VERSION' ) ? W87_CONVERTER_VERSION : W87_CORE_VERSION;
		wp_enqueue_script( 'w87c-admin', W87_CONVERTER_URL . 'assets/admin.js', array( 'jquery' ), $ver, true );
		wp_localize_script(
			'w87c-admin',
			'W87C',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'w87c_nonce' ),
			)
		);
		wp_enqueue_script( 'w87-core-convert', W87_CORE_URL . 'assets/js/medi-convert.js', array(), W87_CORE_VERSION, true );
		$video = self::video_ready() && defined( 'W87_Converter_Video::CHUNK_BYTES' );
		wp_localize_script(
			'w87-core-convert',
			'w87Convert',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => $video ? wp_create_nonce( 'w87c_video_chunk' ) : '',
				'chunk' => $video ? (int) \W87_Converter_Video::CHUNK_BYTES : 0,
				'max'   => $video ? (int) \W87_Converter_Video::MAX_UPLOAD : 0,
				'i18n'  => array(
					'pick'      => __( 'Please choose an MP4, M4V or MOV video.', 'w87-core' ),
					'tooBig'    => __( 'This video is larger than 4 GB.', 'w87-core' ),
					/* translators: 1: uploaded size, 2: total size */
					'uploading' => __( 'Uploading… %1$s of %2$s', 'w87-core' ),
					/* translators: %d: attempt number */
					'retrying'  => __( 'Connection hiccup, retrying… (%d/3)', 'w87-core' ),
					'adding'    => __( 'Adding to the Media Library…', 'w87-core' ),
					/* translators: %s: video title */
					'done'      => __( 'Done: “%s” is in the Media Library and converting now. Reloading…', 'w87-core' ),
					'cancelled' => __( 'Upload cancelled.', 'w87-core' ),
					'failed'    => __( 'Upload failed.', 'w87-core' ),
					'leave'     => __( 'An upload is still running.', 'w87-core' ),
				),
			)
		);
	}

	/**
	 * Buttons for the title bar.
	 *
	 * @return void
	 */
	public static function render_tools() {
		if ( ! self::ready() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$st     = \W87_Converter::instance()->stats();
		$engine = \W87_Converter::engine();
		printf(
			'<button type="button" class="w87-btn w87-btn--ghost" id="w87c-pause" hidden>%s</button>',
			esc_html__( 'Pause', 'w87-core' )
		);
		printf(
			'<button type="button" class="w87-btn w87-btn--primary" id="w87c-start"%1$s>%2$s</button>',
			disabled( ! $engine || 0 === (int) $st['remaining'], true, false ),
			esc_html( $st['converted'] ? __( 'Convert remaining images', 'w87-core' ) : __( 'Convert library', 'w87-core' ) )
		);
	}

	/**
	 * The screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			echo '<section class="w87-card w87-medi__panel"><p>' . esc_html__( 'Only site administrators can run the converter or change its settings.', 'w87-core' ) . '</p></section>';
			return;
		}
		$conv     = \W87_Converter::instance();
		$st       = $conv->stats();
		$s        = \W87_Converter::settings();
		$engine   = \W87_Converter::engine();
		$delivery = \W87_Converter::effective_delivery();
		$labels   = array(
			'htaccess' => __( 'server rule (.htaccess)', 'w87-core' ),
			'rewrite'  => __( 'page HTML rewrite', 'w87-core' ),
			'off'      => __( 'off', 'w87-core' ),
		);
		$opt      = \W87_Converter::OPTION;
		$fails    = self::failures();
		$latest   = self::latest( self::LATEST );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved = isset( $_GET['settings-updated'] ) && 'true' === sanitize_key( wp_unslash( $_GET['settings-updated'] ) );
		?>
		<div class="w87-cv">
		<?php if ( ! $engine ) : ?>
			<p class="w87-cv__alert"><strong><?php esc_html_e( 'This server cannot create WebP files.', 'w87-core' ); ?></strong> <?php esc_html_e( 'Neither Imagick nor GD has WebP support enabled. Ask your host to enable it, then reload this page.', 'w87-core' ); ?></p>
		<?php endif; ?>
		<?php if ( $saved ) : ?>
			<p class="w87-cv__saved" role="status"><?php esc_html_e( 'Settings saved.', 'w87-core' ); ?></p>
		<?php endif; ?>

		<section class="w87-cv__meter" aria-label="<?php esc_attr_e( 'Image conversion progress', 'w87-core' ); ?>">
			<div class="w87-cv__big">
				<b data-stat="saved_h"><?php echo esc_html( $st['saved'] ? $st['saved_h'] : '0 B' ); ?></b>
				<span><?php esc_html_e( 'saved so far', 'w87-core' ); ?><span data-stat="percent_label"><?php echo $st['percent'] ? esc_html( ', ' . $st['percent'] . '% smaller' ) : ''; ?></span></span>
				<em>
				<?php
				/* translators: %d: images per step */
				echo esc_html( sprintf( __( '%d images per step', 'w87-core' ), (int) $s['batch_size'] ) );
				?>
				</em>
			</div>
			<div class="w87-cv__bar w87c-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $st['progress'] ); ?>" aria-label="<?php esc_attr_e( 'Library progress', 'w87-core' ); ?>"><span style="width:<?php echo esc_attr( $st['progress'] ); ?>%"></span></div>
			<dl class="w87-cv__counts">
				<?php
				$counts = array(
					'total'     => __( 'Images', 'w87-core' ),
					'converted' => __( 'Converted', 'w87-core' ),
					'remaining' => __( 'Left to do', 'w87-core' ),
					'skipped'   => __( 'Kept as original', 'w87-core' ),
					'errors'    => __( 'Failed', 'w87-core' ),
				);
				foreach ( $counts as $key => $label ) {
					printf( '<div><dt>%1$s</dt><dd data-stat="%2$s">%3$s</dd></div>', esc_html( $label ), esc_attr( $key ), esc_html( number_format_i18n( (int) $st[ $key ] ) ) );
				}
				?>
			</dl>
			<p class="w87-cv__status" id="w87c-status" aria-live="polite">
				<?php
				if ( 0 === (int) $st['total'] ) {
					esc_html_e( 'No JPEG or PNG images in the Media Library yet.', 'w87-core' );
				} elseif ( 0 === (int) $st['remaining'] ) {
					esc_html_e( 'Every image has been processed.', 'w87-core' );
				} else {
					esc_html_e( 'Keep this tab open while it runs. You can pause and pick up later.', 'w87-core' );
				}
				?>
			</p>
		</section>

		<div class="w87-cv__grid">
			<div class="w87-cv__col">
				<section class="w87-card w87-cv__card">
					<div class="w87-cv__head">
						<h3><?php echo UI::icon( 'image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Images → WebP', 'w87-core' ); ?></h3>
					</div>
					<p class="w87-cv__hint"><?php esc_html_e( 'A WebP copy sits next to every JPEG and PNG. Visitors get the WebP and your pages keep their links.', 'w87-core' ); ?></p>
					<h4 class="w87-cv__sub"><?php esc_html_e( 'Latest images', 'w87-core' ); ?></h4>
					<ol class="w87-cv__log" id="w87c-log" aria-label="<?php esc_attr_e( 'Latest images', 'w87-core' ); ?>">
						<?php foreach ( $latest as $row ) : ?>
							<li class="is-<?php echo esc_attr( $row['status'] ); ?>"><span><?php echo esc_html( $row['title'] ); ?></span><em><?php echo esc_html( $row['detail'] ); ?></em></li>
						<?php endforeach; ?>
					</ol>
					<?php if ( ! $latest ) : ?>
						<p class="w87-cv__empty"><?php esc_html_e( 'Nothing converted yet. Press Convert library to start.', 'w87-core' ); ?></p>
					<?php endif; ?>
					<?php if ( $fails ) : ?>
						<details class="w87-cv__fails">
							<summary>
							<?php
							/* translators: %d: number of failed images */
							echo esc_html( sprintf( _n( 'Show %d failure', 'Show %d failures', count( $fails ), 'w87-core' ), count( $fails ) ) );
							?>
							</summary>
							<ul>
								<?php foreach ( $fails as $f ) : ?>
									<li><a href="<?php echo esc_url( (string) get_edit_post_link( $f['id'] ) ); ?>"><?php echo esc_html( $f['title'] ); ?></a> <span><?php echo esc_html( $f['note'] ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</details>
					<?php endif; ?>
				</section>

				<?php self::render_videos(); ?>

				<section class="w87-card w87-cv__card w87-cv__replace">
					<div class="w87-cv__head">
						<h3><?php echo UI::icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Replace originals with WebP', 'w87-core' ); ?></h3>
						<span class="w87-cv__chip is-planned"><?php esc_html_e( 'Optional', 'w87-core' ); ?></span>
					</div>
					<p class="w87-cv__hint"><?php esc_html_e( 'Turns each JPEG and PNG into a real WebP file and updates the links in pages, layouts, theme options and products. Originals move to a backup folder, so you can restore them any time.', 'w87-core' ); ?></p>
					<dl class="w87-cv__mini">
						<div><dd data-stat="replaced"><?php echo esc_html( number_format_i18n( (int) $st['replaced'] ) ); ?></dd><dt><?php esc_html_e( 'Replaced', 'w87-core' ); ?></dt></div>
						<div><dd data-stat="to_replace"><?php echo esc_html( number_format_i18n( (int) $st['to_replace'] ) ); ?></dd><dt><?php esc_html_e( 'Still JPEG/PNG', 'w87-core' ); ?></dt></div>
						<div><dd data-stat="backups"><?php echo esc_html( number_format_i18n( (int) $st['backups'] ) ); ?></dd><dt><?php esc_html_e( 'Restorable', 'w87-core' ); ?></dt></div>
					</dl>
					<p class="w87-cv__warn"><strong><?php esc_html_e( 'Back up the site first', 'w87-core' ); ?></strong> <?php esc_html_e( 'and try it on a staging copy. Images written into theme or plugin files keep their old links; on Apache and LiteSpeed those are redirected to the WebP automatically.', 'w87-core' ); ?></p>
					<div class="w87-cv__btns">
						<button type="button" class="w87-btn w87-btn--primary" id="w87c-replace" <?php disabled( ! $engine || 0 === (int) $st['to_replace'] ); ?>><?php esc_html_e( 'Replace originals', 'w87-core' ); ?></button>
						<button type="button" class="w87-btn w87-btn--ghost" id="w87c-replace-pause" hidden><?php esc_html_e( 'Pause', 'w87-core' ); ?></button>
						<button type="button" class="w87-btn w87-btn--ghost" id="w87c-restore" <?php disabled( 0 === (int) $st['replaced'] ); ?>><?php esc_html_e( 'Restore originals', 'w87-core' ); ?></button>
						<button type="button" class="w87-btn w87-cv__danger" id="w87c-purge" <?php disabled( 0 === (int) $st['backups'] ); ?>><?php esc_html_e( 'Delete backed-up originals', 'w87-core' ); ?></button>
					</div>
					<p class="w87-cv__status-line" id="w87c-replace-status" aria-live="polite"></p>
					<ol class="w87-cv__log" id="w87c-replace-log" aria-label="<?php esc_attr_e( 'Recently replaced', 'w87-core' ); ?>"></ol>
				</section>
			</div>

			<div class="w87-cv__col">
				<section class="w87-card w87-cv__card">
					<div class="w87-cv__head"><h3><?php echo UI::icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Settings', 'w87-core' ); ?></h3></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="w87-cv__form">
						<?php settings_fields( 'w87c_settings_group' ); ?>
						<div class="w87-cv__field">
							<div><label for="w87c-quality"><?php esc_html_e( 'Quality', 'w87-core' ); ?></label><span><?php esc_html_e( '82 suits most photos; 88–90 for hero images', 'w87-core' ); ?></span></div>
							<div class="w87-cv__range"><input type="range" id="w87c-quality" name="<?php echo esc_attr( $opt ); ?>[quality]" min="40" max="100" value="<?php echo esc_attr( $s['quality'] ); ?>" data-cv-range><output for="w87c-quality" data-cv-out><?php echo esc_html( $s['quality'] ); ?></output></div>
						</div>
						<div class="w87-cv__field">
							<div><label for="w87c-auto"><?php esc_html_e( 'Convert new uploads', 'w87-core' ); ?></label><span><?php esc_html_e( 'Automatically, as they arrive', 'w87-core' ); ?></span></div>
							<input type="checkbox" class="w87-cv__switch" id="w87c-auto" name="<?php echo esc_attr( $opt ); ?>[auto]" value="1" <?php checked( $s['auto'] ); ?>>
						</div>
						<fieldset class="w87-cv__field">
							<div><legend><?php esc_html_e( 'New uploads', 'w87-core' ); ?></legend><span><?php esc_html_e( 'What happens to the original', 'w87-core' ); ?></span></div>
							<div class="w87-cv__seg">
								<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[new_mode]" value="copy" <?php checked( $s['new_mode'], 'copy' ); ?>><span><?php esc_html_e( 'Add WebP copy', 'w87-core' ); ?></span></label>
								<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[new_mode]" value="replace" <?php checked( $s['new_mode'], 'replace' ); ?>><span><?php esc_html_e( 'Replace', 'w87-core' ); ?></span></label>
							</div>
						</fieldset>
						<div class="w87-cv__field">
							<div><label for="w87c-sizes"><?php esc_html_e( 'Resized sizes as WebP', 'w87-core' ); ?></label><span>
							<?php
							echo ( class_exists( 'W87_Converter_Sizes' ) && method_exists( 'W87_Converter_Sizes', 'supported' ) && ! \W87_Converter_Sizes::supported() )
								? esc_html__( 'Not available: this server’s image editor cannot write WebP.', 'w87-core' )
								: esc_html__( 'Thumbnails of new uploads written straight to WebP', 'w87-core' );
							?>
							</span></div>
							<input type="checkbox" class="w87-cv__switch" id="w87c-sizes" name="<?php echo esc_attr( $opt ); ?>[sizes]" value="1" <?php checked( $s['sizes'] ); ?>>
						</div>
						<div class="w87-cv__field">
							<div><label for="w87c-delivery"><?php esc_html_e( 'Serve WebP by', 'w87-core' ); ?></label><span>
							<?php
							/* translators: %s: delivery method */
							echo esc_html( sprintf( __( 'Using: %s', 'w87-core' ), isset( $labels[ $delivery ] ) ? $labels[ $delivery ] : $delivery ) );
							?>
							</span></div>
							<select id="w87c-delivery" class="w87-input" name="<?php echo esc_attr( $opt ); ?>[delivery]">
								<option value="auto" <?php selected( $s['delivery'], 'auto' ); ?>><?php esc_html_e( 'Automatic', 'w87-core' ); ?></option>
								<option value="htaccess" <?php selected( $s['delivery'], 'htaccess' ); ?>><?php esc_html_e( 'Server rule (Apache, LiteSpeed)', 'w87-core' ); ?></option>
								<option value="rewrite" <?php selected( $s['delivery'], 'rewrite' ); ?>><?php esc_html_e( 'Rewrite page HTML (Nginx)', 'w87-core' ); ?></option>
								<option value="off" <?php selected( $s['delivery'], 'off' ); ?>><?php esc_html_e( 'Don’t serve WebP yet', 'w87-core' ); ?></option>
							</select>
						</div>
						<div class="w87-cv__field">
							<div><label for="w87c-batch"><?php esc_html_e( 'Images per step', 'w87-core' ); ?></label><span><?php esc_html_e( 'Lower to 1–2 on slow shared hosting', 'w87-core' ); ?></span></div>
							<input type="number" id="w87c-batch" class="w87-input w87-cv__num" name="<?php echo esc_attr( $opt ); ?>[batch_size]" min="1" max="20" value="<?php echo esc_attr( $s['batch_size'] ); ?>">
						</div>
						<button type="submit" class="w87-btn w87-btn--primary w87-cv__full"><?php esc_html_e( 'Save settings', 'w87-core' ); ?></button>
					</form>
				</section>

				<section class="w87-card w87-cv__card">
					<div class="w87-cv__head"><h3><?php echo UI::icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Server check', 'w87-core' ); ?></h3></div>
					<ul class="w87-cv__checks">
						<?php
						$software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '';
						$checks   = array(
							array( (bool) $engine, __( 'WebP encoder', 'w87-core' ), $engine ? ( 'imagick' === $engine ? 'Imagick' : 'GD' ) : __( 'Not available', 'w87-core' ) ),
						);
						if ( self::video_ready() ) {
							$checks[] = array( \W87_Converter_Video::can_run(), __( 'Video engine', 'w87-core' ), \W87_Converter_Video::can_run() ? 'ffmpeg' : __( 'ffmpeg not found', 'w87-core' ) );
						}
						$checks[] = array( null, __( 'Web server', 'w87-core' ), '' !== $software ? $software : __( 'Unknown', 'w87-core' ) );
						if ( 'htaccess' === $delivery ) {
							$on       = \W87_Converter::htaccess_active();
							$checks[] = array( $on, __( 'Server rule', 'w87-core' ), $on ? __( 'Installed in uploads/.htaccess', 'w87-core' ) : __( 'Could not write uploads/.htaccess', 'w87-core' ) );
						}
						foreach ( $checks as $c ) {
							printf(
								'<li class="%1$s">%2$s<span>%3$s</span></li>',
								esc_attr( null === $c[0] ? 'is-info' : ( $c[0] ? 'is-ok' : 'is-bad' ) ),
								esc_html( $c[1] ),
								esc_html( $c[2] )
							);
						}
						?>
					</ul>
					<button type="button" class="w87-btn w87-btn--ghost" id="w87c-test"><?php esc_html_e( 'Test delivery', 'w87-core' ); ?></button>
					<p class="w87-cv__test w87c-test-result" id="w87c-test-result" aria-live="polite"></p>
				</section>

				<section class="w87-card w87-cv__card">
					<div class="w87-cv__head"><h3><?php echo UI::icon( 'convert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Start over', 'w87-core' ); ?></h3></div>
					<p class="w87-cv__hint"><?php esc_html_e( 'Retry images that were kept or failed, for example after raising the quality.', 'w87-core' ); ?></p>
					<button type="button" class="w87-btn w87-btn--ghost w87-cv__full" id="w87c-retry" <?php disabled( 0 === ( (int) $st['skipped'] + (int) $st['errors'] ) ); ?>><?php esc_html_e( 'Retry kept and failed images', 'w87-core' ); ?></button>
					<p class="w87-cv__hint"><?php esc_html_e( 'Remove every WebP copy. Originals are not touched.', 'w87-core' ); ?></p>
					<button type="button" class="w87-btn w87-cv__danger w87-cv__full" id="w87c-revert" <?php disabled( 0 === (int) $st['copies'] ); ?>><?php esc_html_e( 'Remove all WebP copies', 'w87-core' ); ?></button>
				</section>

				<p class="w87-cv__engine">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: version, 2: where it runs */
						__( 'Engine: W87 WebP&M Converter %1$s, %2$s. Medi shows it here with the same settings, so nothing is converted twice.', 'w87-core' ),
						defined( 'W87_CONVERTER_VERSION' ) ? W87_CONVERTER_VERSION : '',
						defined( 'W87_SONA_DIR' ) && 0 === strpos( (string) W87_CONVERTER_URL, plugins_url( 'w87-sona' ) ) ? __( 'inside W87 Sona', 'w87-core' ) : __( 'standalone plugin', 'w87-core' )
					)
				);
				?>
				</p>
			</div>
		</div>
		</div>
		<?php
	}

	/**
	 * The video card.
	 *
	 * @return void
	 */
	private static function render_videos() {
		if ( ! self::video_ready() ) {
			return;
		}
		$ok     = \W87_Converter_Video::can_run();
		$vs     = \W87_Converter_Video::settings();
		$videos = self::videos();
		$labels = array(
			'queued'     => array( 'mute', __( 'Waiting', 'w87-core' ) ),
			'converting' => array( 'run', __( 'Converting…', 'w87-core' ) ),
			'converted'  => array( 'ok', __( 'Done', 'w87-core' ) ),
			'skipped'    => array( 'mute', __( 'Kept original', 'w87-core' ) ),
			'error'      => array( 'bad', __( 'Failed', 'w87-core' ) ),
		);
		$post   = admin_url( 'admin-post.php' );
		?>
		<section class="w87-card w87-cv__card" id="w87c-videos">
			<div class="w87-cv__head">
				<h3><?php echo UI::icon( 'video' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Videos → Phone MP4 + WebM', 'w87-core' ); ?></h3>
				<span class="w87-cv__chip <?php echo $ok ? 'is-ok' : 'is-bad'; ?>"><?php echo $ok ? esc_html__( 'ffmpeg found', 'w87-core' ) : esc_html__( 'ffmpeg not found', 'w87-core' ); ?></span>
			</div>
			<p class="w87-cv__hint"><?php esc_html_e( 'Two smaller copies of every MP4 or MOV: a 720p MP4 that plays on every phone and a WebM for other browsers. Originals are never changed. Videos convert in the background, one at a time.', 'w87-core' ); ?></p>
			<?php if ( ! $ok ) : ?>
				<p class="w87-cv__alert"><?php esc_html_e( 'ffmpeg was not found on this server, so videos cannot be converted. Ask your host whether ffmpeg can be installed.', 'w87-core' ); ?></p>
			<?php endif; ?>
			<?php if ( $videos ) : ?>
				<div class="w87-cv__table">
				<table>
					<thead><tr><th><?php esc_html_e( 'Video', 'w87-core' ); ?></th><th><?php esc_html_e( 'Original', 'w87-core' ); ?></th><th><?php esc_html_e( 'Copies', 'w87-core' ); ?></th><th><?php esc_html_e( 'Status', 'w87-core' ); ?></th><th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'w87-core' ); ?></span></th></tr></thead>
					<tbody>
					<?php
					foreach ( $videos as $v ) :
						$copies = array();
						if ( 'converted' === $v['status'] ) {
							if ( $v['mobile'] ) {
								/* translators: %s: file size */
								$copies[] = sprintf( __( 'Phone MP4 %s', 'w87-core' ), size_format( $v['mobile'], 1 ) );
							}
							if ( $v['webm'] ) {
								/* translators: %s: file size */
								$copies[] = sprintf( __( 'WebM %s', 'w87-core' ), size_format( $v['webm'], 1 ) );
							}
						}
						$lab = isset( $labels[ $v['status'] ] ) ? $labels[ $v['status'] ] : array( 'mute', __( 'Not converted', 'w87-core' ) );
						?>
						<tr>
							<td><a href="<?php echo esc_url( (string) get_edit_post_link( $v['id'] ) ); ?>"><?php echo esc_html( $v['title'] ); ?></a></td>
							<td><?php echo esc_html( $v['orig'] ? size_format( $v['orig'], 1 ) : '—' ); ?></td>
							<td class="w87-cv__muted"><?php echo esc_html( $copies ? implode( ' · ', $copies ) : '—' ); ?></td>
							<td><span class="w87-cv__pill is-<?php echo esc_attr( $lab[0] ); ?>"<?php echo '' !== $v['note'] ? ' title="' . esc_attr( $v['note'] ) . '"' : ''; ?>><?php echo esc_html( $lab[1] ); ?></span></td>
							<td class="w87-cv__act">
								<?php
								if ( $ok && ! in_array( $v['status'], array( 'queued', 'converting' ), true ) ) {
									self::video_form( $post, 'convert', 'converted' === $v['status'] ? __( 'Convert again', 'w87-core' ) : __( 'Convert', 'w87-core' ), $v['id'], 'w87-btn w87-btn--ghost w87-btn--sm' );
								}
								if ( 'converted' === $v['status'] ) {
									self::video_form( $post, 'remove', __( 'Remove copies', 'w87-core' ), $v['id'], 'w87-btn w87-cv__danger w87-btn--sm' );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php else : ?>
				<p class="w87-cv__empty"><?php esc_html_e( 'No MP4 or MOV videos in the Media Library yet.', 'w87-core' ); ?></p>
			<?php endif; ?>
			<?php if ( $ok ) : ?>
				<div class="w87-cv__row">
					<?php self::video_form( $post, 'convert_all', __( 'Convert all videos', 'w87-core' ), 0, 'w87-btn w87-btn--primary' ); ?>
					<form method="post" action="<?php echo esc_url( $post ); ?>" class="w87-cv__inline" data-cv-autosubmit>
						<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'w87c_video' ) ); ?>">
						<input type="hidden" name="action" value="w87c_video">
						<input type="hidden" name="do" value="auto">
						<label><input type="checkbox" class="w87-cv__switch" name="auto" value="1" <?php checked( ! empty( $vs['auto'] ) ); ?>> <?php esc_html_e( 'Convert new video uploads automatically', 'w87-core' ); ?></label>
						<noscript><button type="submit" class="w87-btn w87-btn--ghost w87-btn--sm"><?php esc_html_e( 'Save', 'w87-core' ); ?></button></noscript>
					</form>
				</div>
				<?php if ( defined( 'W87_Converter_Video::CHUNK_BYTES' ) ) : ?>
				<div class="w87-cv__drop" data-cv-upload>
					<?php echo UI::icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					<div>
						<b><?php esc_html_e( 'Upload a large video', 'w87-core' ); ?></b>
						<span><?php esc_html_e( 'Over 128 MB, up to 4 GB. Sent in small pieces, added to the Library and converted for you. MP4, M4V or MOV. Keep this tab open until it says Done.', 'w87-core' ); ?></span>
						<div class="w87-cv__bar is-upload" hidden data-cv-bar><span data-cv-fill></span></div>
						<p class="w87-cv__status-line" data-cv-msg aria-live="polite"></p>
					</div>
					<label class="w87-btn w87-btn--ghost"><?php esc_html_e( 'Choose video', 'w87-core' ); ?><input type="file" class="screen-reader-text" accept="video/mp4,video/quicktime,video/x-m4v,.mp4,.m4v,.mov" data-cv-file></label>
					<button type="button" class="w87-btn w87-btn--primary" data-cv-go disabled><?php esc_html_e( 'Upload video', 'w87-core' ); ?></button>
					<button type="button" class="w87-btn w87-btn--ghost" data-cv-cancel hidden><?php esc_html_e( 'Cancel', 'w87-core' ); ?></button>
				</div>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * A one-button form for the converter's video actions.
	 *
	 * @param string $post  admin-post.php URL.
	 * @param string $what  convert, convert_all or remove.
	 * @param string $label Button text.
	 * @param int    $id    Attachment ID, or 0.
	 * @param string $classes Button classes.
	 * @return void
	 */
	private static function video_form( $post, $what, $label, $id, $classes ) {
		echo '<form method="post" action="' . esc_url( $post ) . '" class="w87-cv__inline">';
		echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'w87c_video' ) ) . '">';
		echo '<input type="hidden" name="action" value="w87c_video"><input type="hidden" name="do" value="' . esc_attr( $what ) . '">';
		if ( $id ) {
			echo '<input type="hidden" name="id" value="' . (int) $id . '">';
		}
		echo '<button type="submit" class="' . esc_attr( $classes ) . '">' . esc_html( $label ) . '</button></form>';
	}
}
