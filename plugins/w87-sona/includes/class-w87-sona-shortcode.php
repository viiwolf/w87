<?php
/**
 * Shortcodes that hand tracks to the docked player.
 *
 *   [w87_sona]                          Track list of the default playlist.
 *   [w87_sona ids="12,15" layout="list" title="Latest releases"]
 *   [w87_sona folder="studio-sessions"]  A W87 Medi playlist (needs W87 Core).
 *   [w87_sona_button ids="12" label="Listen now"]
 *
 * Avada (or any builder) buttons can also use plain links:
 *   #sona-play  #sona-next  #sona-prev  #sona-playlist  #sona-play-123
 *
 * @package W87_Sona
 */

defined( 'ABSPATH' ) || exit;

final class W87_Sona_Shortcode {

	public static function init() {
		add_shortcode( 'w87_sona', array( __CLASS__, 'render_list' ) );
		add_shortcode( 'w87_sona_button', array( __CLASS__, 'render_button' ) );
	}

	private static function ids( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return (array) W87_Sona_Settings::get( 'playlist' );
		}
		return array_filter( array_map( 'absint', preg_split( '/[\s,]+/', $raw ) ) );
	}

	/**
	 * Tracks for a shortcode: a Medi folder, listed IDs, or the default playlist.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return array[]
	 */
	private static function tracks( $atts ) {
		if ( isset( $atts['folder'] ) && '' !== trim( (string) $atts['folder'] ) ) {
			$folder = trim( (string) $atts['folder'] );
			return W87_Sona_Tracks::folder( ctype_digit( $folder ) ? absint( $folder ) : sanitize_title( $folder ) );
		}
		if ( '' === trim( (string) $atts['ids'] ) ) {
			return W87_Sona_Tracks::site();
		}
		return W87_Sona_Tracks::get( self::ids( $atts['ids'] ) );
	}

	private static function ready() {
		if ( ! W87_Sona_Frontend::should_run() ) {
			return false;
		}
		// The shortcode can render after wp_enqueue_scripts; make sure the player loads.
		if ( ! wp_script_is( 'w87-sona', 'enqueued' ) ) {
			W87_Sona_Frontend::enqueue();
		}
		return true;
	}

	public static function render_list( $atts ) {
		$atts   = shortcode_atts(
			array(
				'ids'    => '',
				'folder' => '',
				'layout' => 'grid',
				'title'  => '',
			),
			$atts,
			'w87_sona'
		);
		$tracks = self::tracks( $atts );
		if ( ! $tracks || ! self::ready() ) {
			return '';
		}
		$layout = 'list' === $atts['layout'] ? 'list' : 'grid';

		ob_start();
		?>
		<div class="w87-sona-list w87-sona-list--<?php echo esc_attr( $layout ); ?>" data-sona-tracks="<?php echo esc_attr( wp_json_encode( $tracks ) ); ?>">
			<?php if ( '' !== $atts['title'] ) : ?>
				<h3 class="w87-sona-list-title"><?php echo esc_html( $atts['title'] ); ?></h3>
			<?php endif; ?>
			<ol class="w87-sona-items">
				<?php foreach ( $tracks as $i => $t ) : ?>
					<li>
						<button type="button" class="w87-sona-item" data-sona-index="<?php echo (int) $i; ?>" data-sona-id="<?php echo (int) $t['id']; ?>">
							<span class="w87-sona-item-art" aria-hidden="true">
								<?php if ( $t['art'] ) : ?>
									<img src="<?php echo esc_url( 'list' === $layout && $t['thumb'] ? $t['thumb'] : $t['art'] ); ?>" alt="" loading="lazy" decoding="async">
								<?php endif; ?>
								<span class="w87-sona-item-play"></span>
							</span>
							<span class="w87-sona-item-text">
								<span class="w87-sona-sr"><?php esc_html_e( 'Play', 'w87-sona' ); ?> </span>
								<span class="w87-sona-item-title"><?php echo esc_html( $t['title'] ); ?></span>
								<?php if ( $t['artist'] ) : ?>
									<span class="w87-sona-item-artist"><?php echo esc_html( $t['artist'] ); ?></span>
								<?php endif; ?>
							</span>
							<?php if ( $t['duration'] ) : ?>
								<span class="w87-sona-item-dur"><?php echo esc_html( W87_Sona_Tracks::fmt( $t['duration'] ) ); ?></span>
							<?php endif; ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_button( $atts ) {
		$atts   = shortcode_atts(
			array(
				'ids'    => '',
				'folder' => '',
				'label'  => __( 'Listen now', 'w87-sona' ),
			),
			$atts,
			'w87_sona_button'
		);
		$tracks = self::tracks( $atts );
		if ( ! $tracks || ! self::ready() ) {
			return '';
		}
		return sprintf(
			'<button type="button" class="w87-sona-btn" data-sona-tracks="%s" data-sona-index="0"><span class="w87-sona-btn-icon" aria-hidden="true"></span>%s</button>',
			esc_attr( wp_json_encode( $tracks ) ),
			esc_html( $atts['label'] )
		);
	}

}
