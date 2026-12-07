<?php
/**
 * Booking emails: to the client (received, confirmed, cancelled) with a
 * link to manage the booking, and a notice to the business.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mail.
 */
final class W87_Taso_Mail {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'w87_taso_booked', array( __CLASS__, 'booked' ) );
		add_action( 'w87_taso_status', array( __CLASS__, 'status' ), 10, 3 );
	}

	/**
	 * A new booking: tell the client and the business.
	 *
	 * @param int $id Booking.
	 * @return void
	 */
	public static function booked( $id ) {
		$b = W87_Taso_Store::booking( $id );
		if ( ! $b ) {
			return;
		}
		$kind = array(
			'confirmed' => 'confirmed',
			'waitlist'  => 'waitlist',
		);
		self::client( $b, isset( $kind[ $b['status'] ] ) ? $kind[ $b['status'] ] : 'received' );
		if ( 'admin' !== $b['source'] ) {
			self::business( $b );
		}
		if ( 'waitlist' !== $b['status'] ) {
			self::staff( $b, 'new' );
		}
	}

	/**
	 * A status change the client should hear about.
	 *
	 * @param int    $id  Booking.
	 * @param string $new New status.
	 * @param string $old Old status.
	 * @return void
	 */
	public static function status( $id, $new, $old ) {
		$b = W87_Taso_Store::booking( $id );
		if ( ! $b ) {
			return;
		}
		if ( 'confirmed' === $new && 'pending' === $old ) {
			self::client( $b, 'confirmed' );
		} elseif ( 'confirmed' === $new && 'waitlist' === $old ) {
			self::client( $b, 'promoted' );
			self::staff( $b, 'new' );
		} elseif ( 'cancelled' === $new ) {
			self::client( $b, 'cancelled' );
			if ( in_array( $old, W87_Taso_Store::BUSY, true ) ) {
				self::staff( $b, 'cancelled' );
			}
		}
	}

	/**
	 * When, in words: "Tuesday, 9 December 2026 at 10:00".
	 *
	 * @param array $b Booking.
	 * @return string
	 */
	public static function when( array $b ) {
		$d = W87_Taso_Store::local( $b['starts_at'] );
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $d->getTimestamp() );
	}

	/**
	 * The client's link to see or cancel the booking.
	 *
	 * @param array $b Booking.
	 * @return string
	 */
	public static function manage_url( array $b ) {
		return add_query_arg( 'w87_taso_booking', $b['token'], home_url( '/' ) );
	}

	/**
	 * Email to the client.
	 *
	 * @param array  $b    Booking.
	 * @param string $kind received|confirmed|cancelled.
	 * @return void
	 */
	private static function client( array $b, $kind ) {
		if ( ! is_email( $b['email'] ) ) {
			return;
		}
		$s     = W87_Taso_Store::settings();
		$lines = array(
			/* translators: %s: client name. */
			sprintf( __( 'Hello %s,', 'w87-taso' ), '' !== $b['client'] ? $b['client'] : __( 'there', 'w87-taso' ) ),
			'',
		);
		if ( 'received' === $kind ) {
			/* translators: %s: business. */
			$subject = sprintf( __( 'We received your booking request: %s', 'w87-taso' ), $s['business'] );
			$lines[] = __( 'Thank you! We received your request and will confirm it shortly.', 'w87-taso' );
		} elseif ( 'confirmed' === $kind ) {
			/* translators: %s: business. */
			$subject = sprintf( __( 'Your booking is confirmed: %s', 'w87-taso' ), $s['business'] );
			$lines[] = __( 'Your booking is confirmed. We look forward to seeing you.', 'w87-taso' );
		} elseif ( 'waitlist' === $kind ) {
			/* translators: %s: business. */
			$subject = sprintf( __( 'You are on the waitlist: %s', 'w87-taso' ), $s['business'] );
			$lines[] = __( 'This session is full, so you are on the waitlist. If a seat opens up, it is yours and we will email you straight away.', 'w87-taso' );
		} elseif ( 'promoted' === $kind ) {
			/* translators: %s: business. */
			$subject = sprintf( __( 'A seat opened up, you are in: %s', 'w87-taso' ), $s['business'] );
			$lines[] = __( 'Good news: a seat opened up and your place is confirmed. We look forward to seeing you.', 'w87-taso' );
		} else {
			/* translators: %s: business. */
			$subject = sprintf( __( 'Your booking was cancelled: %s', 'w87-taso' ), $s['business'] );
			$lines[] = __( 'Your booking has been cancelled.', 'w87-taso' );
		}
		$lines[] = '';
		$lines[] = $b['service'];
		$lines[] = self::when( $b );
		if ( ! empty( $b['staff'] ) ) {
			/* translators: %s: practitioner. */
			$lines[] = sprintf( __( 'With %s', 'w87-taso' ), $b['staff'] );
		}
		if ( (float) $b['price'] > 0 ) {
			/* translators: %s: price. */
			$lines[] = sprintf( __( 'Price: %s, paid at your appointment', 'w87-taso' ), $s['currency'] . number_format_i18n( (float) $b['price'], 2 ) );
		}
		if ( 'cancelled' !== $kind ) {
			$lines[] = '';
			$lines[] = __( 'See or cancel your booking:', 'w87-taso' );
			$lines[] = self::manage_url( $b );
			if ( '' !== trim( $s['policy'] ) ) {
				$lines[] = '';
				$lines[] = $s['policy'];
			}
		}
		$lines[] = '';
		$lines[] = $s['business'];
		wp_mail( $b['email'], $subject, implode( "\n", $lines ), array( 'Reply-To: ' . $s['business'] . ' <' . $s['email'] . '>' ) );
	}

	/**
	 * Notice to the business.
	 *
	 * @param array $b Booking.
	 * @return void
	 */
	private static function business( array $b ) {
		$s = W87_Taso_Store::settings();
		/* translators: 1: service, 2: when. */
		$subject = sprintf( __( 'New booking: %1$s, %2$s', 'w87-taso' ), $b['service'], self::when( $b ) );
		$body    = implode(
			"\n",
			array(
				$b['service'] . ( ! empty( $b['staff'] ) ? ' · ' . $b['staff'] : '' ) . ( ! empty( $b['calendar'] ) ? ' · ' . $b['calendar'] : '' ),
				self::when( $b ),
				/* translators: %s: status. */
				sprintf( __( 'Status: %s', 'w87-taso' ), $b['status'] ),
				'',
				$b['client'],
				$b['email'],
				$b['phone'],
				'' !== $b['notes'] ? "\n" . $b['notes'] : '',
				'',
				admin_url( 'admin.php?page=w87-taso-bookings&booking=' . (int) $b['id'] ),
			)
		);
		wp_mail( $s['email'], $subject, $body, is_email( $b['email'] ) ? array( 'Reply-To: ' . $b['client'] . ' <' . $b['email'] . '>' ) : array() );
	}

	/**
	 * Notice to the practitioner, if they have an email and want notices.
	 *
	 * @param array  $b    Booking.
	 * @param string $kind new|cancelled.
	 * @return void
	 */
	private static function staff( array $b, $kind ) {
		if ( empty( $b['staff_email'] ) || ! is_email( $b['staff_email'] ) || empty( $b['staff_notify'] ) ) {
			return;
		}
		$subject = 'new' === $kind
			/* translators: 1: service, 2: when. */
			? sprintf( __( 'Booked with you: %1$s, %2$s', 'w87-taso' ), $b['service'], self::when( $b ) )
			/* translators: 1: service, 2: when. */
			: sprintf( __( 'Cancelled: %1$s, %2$s', 'w87-taso' ), $b['service'], self::when( $b ) );
		$body = implode(
			"\n",
			array(
				/* translators: %s: name. */
				sprintf( __( 'Hi %s,', 'w87-taso' ), $b['staff'] ),
				'',
				'new' === $kind ? __( 'You have a new booking.', 'w87-taso' ) : __( 'This booking was cancelled.', 'w87-taso' ),
				'',
				$b['service'] . ( ! empty( $b['calendar'] ) ? ' · ' . $b['calendar'] : '' ),
				self::when( $b ),
				$b['client'],
				'' !== (string) $b['notes'] ? "\n" . $b['notes'] : '',
				'',
				admin_url( 'admin.php?page=w87-taso-me' ),
			)
		);
		wp_mail( $b['staff_email'], $subject, $body );
	}
}
