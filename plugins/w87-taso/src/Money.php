<?php
/**
 * Exact price handling for the booking catalogue.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Converts between typed prices and stored minor units.
 *
 * Prices are stored as whole numbers of the currency's ISO 4217 minor unit
 * (cents for USD, yen for JPY, fils for KWD), together with the currency code.
 * The scale never depends on WooCommerce's display setting for decimals, so
 * changing that setting cannot change a stored price.
 */
final class Money {

	/**
	 * Largest price Taso accepts, in minor units. Fits 32-bit PHP integers.
	 */
	const MAX_MINOR = 2000000000;

	/**
	 * Currencies whose ISO 4217 minor unit is not two digits.
	 *
	 * @var array<string,int>
	 */
	const EXPONENTS = array(
		'BIF' => 0,
		'CLP' => 0,
		'DJF' => 0,
		'GNF' => 0,
		'ISK' => 0,
		'JPY' => 0,
		'KMF' => 0,
		'KRW' => 0,
		'PYG' => 0,
		'RWF' => 0,
		'UGX' => 0,
		'UYI' => 0,
		'VND' => 0,
		'VUV' => 0,
		'XAF' => 0,
		'XOF' => 0,
		'XPF' => 0,
		'BHD' => 3,
		'IQD' => 3,
		'JOD' => 3,
		'KWD' => 3,
		'LYD' => 3,
		'OMR' => 3,
		'TND' => 3,
	);

	/**
	 * The site's currency code: WooCommerce's when present, otherwise USD.
	 *
	 * @return string Three-letter upper-case code.
	 */
	public static function currency() {
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : get_option( 'woocommerce_currency', 'USD' );
		$currency = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $currency ) );
		return 3 === strlen( $currency ) ? $currency : 'USD';
	}

	/**
	 * Number of minor-unit digits for a currency.
	 *
	 * @param string $currency Three-letter code.
	 * @return int 0, 2 or 3.
	 */
	public static function exponent( $currency ) {
		$currency = strtoupper( (string) $currency );
		return isset( self::EXPONENTS[ $currency ] ) ? self::EXPONENTS[ $currency ] : 2;
	}

	/**
	 * Convert a typed amount such as "45", "45.5" or "45.555" to minor units.
	 *
	 * Extra digits beyond the currency's precision are rounded half up
	 * ("45.555" USD becomes 4556). Done on the digits as text, so there is no
	 * floating-point drift.
	 *
	 * @param mixed  $value    Submitted amount.
	 * @param string $currency Three-letter code.
	 * @return int|\WP_Error Minor units, or an error saying why the amount was refused.
	 */
	public static function parse( $value, $currency ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value ) {
			return 0;
		}
		if ( ! preg_match( '/^(\d+)(?:\.(\d*))?$/', $value, $match ) ) {
			return new \WP_Error( 'w87_taso_price_format', __( 'Enter the price as a plain number, such as 45 or 45.50.', 'w87-taso' ) );
		}
		$exponent = self::exponent( $currency );
		$whole    = ltrim( $match[1], '0' );
		$fraction = isset( $match[2] ) ? $match[2] : '';
		$kept     = substr( str_pad( $fraction, $exponent, '0' ), 0, $exponent );
		$next     = strlen( $fraction ) > $exponent ? (int) $fraction[ $exponent ] : 0;
		$digits   = ltrim( $whole . $kept, '0' );
		if ( '' === $digits ) {
			$digits = '0';
		}
		// Compare as text first so huge inputs never overflow an integer.
		if ( strlen( $digits ) > strlen( (string) self::MAX_MINOR ) ) {
			return self::too_large( $currency );
		}
		$amount = (int) $digits + ( $next >= 5 ? 1 : 0 );
		if ( $amount > self::MAX_MINOR ) {
			return self::too_large( $currency );
		}
		return $amount;
	}

	/**
	 * Format minor units as a plain decimal string for an input field.
	 *
	 * @param int    $amount   Minor units.
	 * @param string $currency Three-letter code.
	 * @return string
	 */
	public static function format( $amount, $currency ) {
		$amount   = max( 0, (int) $amount );
		$exponent = self::exponent( $currency );
		if ( 0 === $exponent ) {
			return (string) $amount;
		}
		$digits = str_pad( (string) $amount, $exponent + 1, '0', STR_PAD_LEFT );
		return substr( $digits, 0, -$exponent ) . '.' . substr( $digits, -$exponent );
	}

	/**
	 * Re-express an amount stored with one precision in another, rounding half up.
	 *
	 * @param int $amount        Minor units at the old precision.
	 * @param int $from_exponent Old number of decimal digits.
	 * @param int $to_exponent   New number of decimal digits.
	 * @return int
	 */
	public static function rescale( $amount, $from_exponent, $to_exponent ) {
		$amount = max( 0, (int) $amount );
		$diff   = (int) $to_exponent - (int) $from_exponent;
		if ( 0 === $diff ) {
			return $amount;
		}
		if ( $diff > 0 ) {
			return min( self::MAX_MINOR, $amount * (int) pow( 10, $diff ) );
		}
		$divisor = (int) pow( 10, -$diff );
		return intdiv( $amount, $divisor ) + ( ( $amount % $divisor ) * 2 >= $divisor ? 1 : 0 );
	}

	/**
	 * The step attribute for a price input.
	 *
	 * @param string $currency Three-letter code.
	 * @return string
	 */
	public static function step( $currency ) {
		$exponent = self::exponent( $currency );
		return 0 === $exponent ? '1' : '0.' . str_repeat( '0', $exponent - 1 ) . '1';
	}

	/**
	 * Error for an amount above the limit.
	 *
	 * @param string $currency Three-letter code.
	 * @return \WP_Error
	 */
	private static function too_large( $currency ) {
		return new \WP_Error(
			'w87_taso_price_too_large',
			sprintf(
				/* translators: 1: largest allowed price, 2: currency code. */
				__( 'That price is too large. The most Taso accepts is %1$s %2$s.', 'w87-taso' ),
				self::format( self::MAX_MINOR, $currency ),
				$currency
			)
		);
	}
}
