<?php
use W87\Taso\Money;

class MoneyTest extends W87_Taso_TestCase {

	/** @dataProvider parse_cases */
	public function test_parse( $typed, $currency, $expected ) {
		$this->assertSame( $expected, Money::parse( $typed, $currency ) );
	}

	public function parse_cases() {
		return array(
			'whole dollars'             => array( '45', 'USD', 4500 ),
			'one decimal'               => array( '45.5', 'USD', 4550 ),
			'two decimals'              => array( '45.50', 'USD', 4550 ),
			'rounds half up'            => array( '45.555', 'USD', 4556 ),
			'rounds down'               => array( '45.554', 'USD', 4555 ),
			'rounds up into the dollar' => array( '0.995', 'USD', 100 ),
			'trailing dot'              => array( '12.', 'USD', 1200 ),
			'leading zeros'             => array( '007.10', 'USD', 710 ),
			'empty means free'          => array( '', 'USD', 0 ),
			'yen has no decimals'       => array( '1500', 'JPY', 1500 ),
			'yen rounds half up'        => array( '1500.5', 'JPY', 1501 ),
			'dinar has three decimals'  => array( '1.2345', 'KWD', 1235 ),
			'lower-case code'           => array( '1', 'jpy', 1 ),
			'largest allowed'           => array( '20000000', 'USD', Money::MAX_MINOR ),
		);
	}

	/** @dataProvider refused_cases */
	public function test_parse_refuses_without_capping( $typed, $code ) {
		$result = Money::parse( $typed, 'USD' );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( $code, $result->get_error_code() );
	}

	public function refused_cases() {
		return array(
			'negative'          => array( '-5', 'w87_taso_price_format' ),
			'comma decimal'     => array( '4,50', 'w87_taso_price_format' ),
			'letters'           => array( 'ten', 'w87_taso_price_format' ),
			'just over limit'   => array( '20000000.01', 'w87_taso_price_too_large' ),
			'rounds over limit' => array( '20000000.005', 'w87_taso_price_too_large' ),
			'huge'              => array( str_repeat( '9', 40 ), 'w87_taso_price_too_large' ),
		);
	}

	public function test_format_round_trips() {
		$this->assertSame( '45.50', Money::format( 4550, 'USD' ) );
		$this->assertSame( '0.05', Money::format( 5, 'USD' ) );
		$this->assertSame( '0.00', Money::format( 0, 'USD' ) );
		$this->assertSame( '1500', Money::format( 1500, 'JPY' ) );
		$this->assertSame( '1.235', Money::format( 1235, 'KWD' ) );
		foreach ( array( '45.50', '0.05', '19999999.99' ) as $typed ) {
			$this->assertSame( $typed, Money::format( Money::parse( $typed, 'USD' ), 'USD' ) );
		}
	}

	public function test_scale_ignores_woocommerce_display_decimals() {
		\Brain\Monkey\Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		\Brain\Monkey\Functions\when( 'wc_get_price_decimals' )->justReturn( 0 );
		$this->assertSame( 2, Money::exponent( Money::currency() ) );
		$this->assertSame( 4550, Money::parse( '45.50', Money::currency() ) );
	}

	public function test_currency_falls_back_to_usd() {
		\Brain\Monkey\Functions\when( 'get_woocommerce_currency' )->justReturn( 'not a code' );
		$this->assertSame( 'USD', Money::currency() );
	}

	public function test_rescale_rounds_half_up() {
		$this->assertSame( 4550, Money::rescale( 455, 1, 2 ) );
		$this->assertSame( 4556, Money::rescale( 45555, 3, 2 ) );
		$this->assertSame( 4555, Money::rescale( 45554, 3, 2 ) );
		$this->assertSame( 4500, Money::rescale( 45, 0, 2 ) );
		$this->assertSame( 46, Money::rescale( 4550, 2, 0 ) );
		$this->assertSame( 4550, Money::rescale( 4550, 2, 2 ) );
	}

	public function test_step() {
		$this->assertSame( '0.01', Money::step( 'USD' ) );
		$this->assertSame( '1', Money::step( 'JPY' ) );
		$this->assertSame( '0.001', Money::step( 'KWD' ) );
	}
}
