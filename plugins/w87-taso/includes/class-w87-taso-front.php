<?php
/**
 * On the site: the booking form ([w87_taso]) and the client's own page for
 * a booking (the link in their email), where they can cancel.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
final class W87_Taso_Front {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_shortcode( 'w87_taso', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'manage_page' ) );
	}

	/**
	 * Booking form. Attributes: service (one service ID), category.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'service'  => '',
				'category' => '',
			),
			$atts,
			'w87_taso'
		);
		wp_enqueue_style( 'w87-taso-front', W87_TASO_URL . 'assets/front.css', array(), W87_TASO_VERSION );
		wp_enqueue_script( 'w87-taso-front', W87_TASO_URL . 'assets/front.js', array(), W87_TASO_VERSION, true );
		$s = W87_Taso_Store::settings();
		wp_localize_script(
			'w87-taso-front',
			'w87TasoFront',
			array(
				'rest'     => esc_url_raw( rest_url( W87_Taso_Rest::NS ) ),
				'policy'   => $s['policy'],
				'weekdays' => array_map(
					static function ( $d ) {
						return wp_date( 'D', gmmktime( 12, 0, 0, 1, 1 + (int) $d, 2023 ) );
					},
					range( 0, 6 )
				),
				'months'   => array_map(
					static function ( $m ) {
						return wp_date( 'F', mktime( 12, 0, 0, $m, 1, 2026 ) );
					},
					range( 1, 12 )
				),
				'today'    => wp_date( 'Y-m-d' ),
			)
		);
		return '<div class="w87-taso" data-service="' . esc_attr( absint( $atts['service'] ) ) . '" data-category="' . esc_attr( $atts['category'] ) . '"><p class="w87-taso__loading">' . esc_html__( 'Loading booking…', 'w87-taso' ) . '</p><noscript>' . esc_html__( 'Booking needs JavaScript. Please contact us to book.', 'w87-taso' ) . '</noscript></div>';
	}

	/**
	 * The client's booking page (from their email): details and Cancel.
	 *
	 * @return void
	 */
	public static function manage_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The token is the credential.
		$token = isset( $_GET['w87_taso_booking'] ) ? sanitize_text_field( wp_unslash( $_GET['w87_taso_booking'] ) ) : '';
		if ( '' === $token ) {
			return;
		}
		$b = W87_Taso_Store::booking_by_token( $token );
		$s = W87_Taso_Store::settings();
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		$labels = array(
			'pending'   => __( 'Waiting for confirmation', 'w87-taso' ),
			'confirmed' => __( 'Confirmed', 'w87-taso' ),
			'completed' => __( 'Completed', 'w87-taso' ),
			'cancelled' => __( 'Cancelled', 'w87-taso' ),
			'no_show'   => __( 'Missed', 'w87-taso' ),
			'waitlist'  => __( 'On the waitlist', 'w87-taso' ),
		);
		$can    = $b && in_array( $b['status'], array( 'pending', 'confirmed', 'waitlist' ), true ) && W87_Taso_Store::local( $b['starts_at'] ) > new DateTimeImmutable( 'now', wp_timezone() );
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?php echo esc_html( $s['business'] ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( W87_TASO_URL . 'assets/front.css?ver=' . W87_TASO_VERSION ); ?>">
</head>
<body class="w87-taso-page">
<main class="w87-taso w87-taso--manage">
	<p class="w87-taso__brand"><?php echo esc_html( $s['business'] ); ?></p>
	<?php if ( ! $b ) : ?>
		<h1><?php esc_html_e( 'Booking not found', 'w87-taso' ); ?></h1>
		<p><?php esc_html_e( 'This link is not valid. Please check your email or contact us.', 'w87-taso' ); ?></p>
	<?php else : ?>
		<h1><?php echo esc_html( $b['service'] ); ?></h1>
		<p class="w87-taso__when"><?php echo esc_html( W87_Taso_Mail::when( $b ) ); ?></p>
		<?php if ( ! empty( $b['staff'] ) ) : ?>
			<p class="w87-taso__with"><?php echo esc_html( sprintf( /* translators: %s: practitioner. */ __( 'With %s', 'w87-taso' ), $b['staff'] ) ); ?></p>
		<?php endif; ?>
		<p class="w87-taso__status is-<?php echo esc_attr( $b['status'] ); ?>" data-taso-status><?php echo esc_html( $labels[ $b['status'] ] ); ?></p>
		<?php if ( (float) $b['price'] > 0 ) : ?>
			<p><?php echo esc_html( sprintf( /* translators: %s: price. */ __( 'Price: %s, paid at your appointment', 'w87-taso' ), $s['currency'] . number_format_i18n( (float) $b['price'], 2 ) ) ); ?></p>
		<?php endif; ?>
		<?php if ( $can ) : ?>
			<p class="w87-taso__policy"><?php echo esc_html( $s['policy'] ); ?></p>
			<div class="w87-taso__cancel" data-taso-box>
				<button type="button" class="w87-taso__btn is-quiet" data-taso-ask><?php echo esc_html( 'waitlist' === $b['status'] ? __( 'Leave the waitlist', 'w87-taso' ) : __( 'Cancel this booking', 'w87-taso' ) ); ?></button>
				<p class="w87-taso__sure" hidden><?php esc_html_e( 'Are you sure?', 'w87-taso' ); ?>
					<button type="button" class="w87-taso__btn" data-taso-cancel="<?php echo esc_attr( $token ); ?>"><?php esc_html_e( 'Yes, cancel', 'w87-taso' ); ?></button>
					<button type="button" class="w87-taso__btn is-quiet" data-taso-keep><?php esc_html_e( 'Keep it', 'w87-taso' ); ?></button>
				</p>
				<p class="w87-taso__error" role="alert" hidden></p>
			</div>
		<?php endif; ?>
	<?php endif; ?>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">← <?php echo esc_html( $s['business'] ); ?></a></p>
</main>
<script>
document.addEventListener( 'click', function ( e ) {
	var box = document.querySelector( '[data-taso-box]' );
	if ( ! box ) { return; }
	var ask = box.querySelector( '[data-taso-ask]' ), sure = box.querySelector( '.w87-taso__sure' ), err = box.querySelector( '.w87-taso__error' );
	if ( e.target.closest( '[data-taso-ask]' ) ) { ask.hidden = true; sure.hidden = false; return; }
	if ( e.target.closest( '[data-taso-keep]' ) ) { ask.hidden = false; sure.hidden = true; return; }
	var b = e.target.closest( '[data-taso-cancel]' );
	if ( ! b ) { return; }
	b.disabled = true;
	fetch( <?php echo wp_json_encode( esc_url_raw( rest_url( W87_Taso_Rest::NS . '/cancel' ) ) ); ?>, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { token: b.getAttribute( 'data-taso-cancel' ) } ) } )
		.then( function ( r ) { return r.json().then( function ( j ) { return { ok: r.ok, j: j }; } ); } )
		.then( function ( x ) {
			var s = document.querySelector( '[data-taso-status]' );
			if ( x.ok ) { s.textContent = <?php echo wp_json_encode( $labels['cancelled'] ); ?>; s.className = 'w87-taso__status is-cancelled'; box.remove(); }
			else { b.disabled = false; err.textContent = x.j.message || 'Error'; err.hidden = false; }
		} )
		.catch( function () { b.disabled = false; err.textContent = <?php echo wp_json_encode( __( 'Could not reach the site. Please try again.', 'w87-taso' ) ); ?>; err.hidden = false; } );
} );
</script>
</body>
</html>
		<?php
		exit;
	}
}
