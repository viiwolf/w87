<?php
use Brain\Monkey\Functions;
use W87\Taso\Installer;
use W87\Taso\Privacy;

/**
 * In-memory stand-in for $wpdb holding the bookings table.
 */
class W87_Taso_Fake_Wpdb {
	public $prefix = 'wp_';
	public $rows   = array();
	public $queries = array();
	public function prepare( $sql, ...$args ) {
		return array( $sql, $args );
	}
	public function esc_like( $s ) {
		return $s;
	}
	public function get_var( $query ) {
		return 'wp_w87_taso_bookings';
	}
	public function get_charset_collate() {
		return '';
	}
	public function get_results( $query, $output ) {
		list( , $args ) = $query;
		list( $email, $limit, $offset ) = $args;
		$found = array_values(
			array_filter(
				$this->rows,
				static function ( $row ) use ( $email ) {
					return $row['customer_email'] === $email;
				}
			)
		);
		return array_slice( $found, $offset, $limit );
	}
	public function update( $table, $data, $where ) {
		foreach ( $this->rows as &$row ) {
			if ( (int) $row['id'] === $where['id'] ) {
				$row = array_merge( $row, $data );
				return 1;
			}
		}
		return 0;
	}
	public function query( $sql ) {
		$this->queries[] = $sql;
		return true;
	}
}

class DataTest extends W87_Taso_TestCase {

	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['wpdb'] = new W87_Taso_Fake_Wpdb();
		Functions\when( 'sanitize_email' )->returnArg();
		Functions\when( 'get_the_title' )->justReturn( 'Deep tissue massage' );
		Functions\when( 'wp_privacy_anonymize_data' )->alias(
			static function ( $type ) {
				return 'email' === $type ? 'deleted@site.invalid' : '[deleted]';
			}
		);
	}

	private function booking( $id, $email ) {
		return array(
			'id'              => (string) $id,
			'booking_type'    => 'appointment',
			'service_id'      => '5',
			'practitioner_id' => '2',
			'event_id'        => '0',
			'starts_at_utc'   => '2026-12-10 15:00:00',
			'ends_at_utc'     => '2026-12-10 16:00:00',
			'status'          => 'confirmed',
			'customer_name'   => 'Sam Rivera',
			'customer_email'  => $email,
			'customer_phone'  => '555-0100',
			'party_size'      => '1',
			'created_at_utc'  => '2026-12-01 09:00:00',
			'updated_at_utc'  => '2026-12-01 09:00:00',
		);
	}

	public function test_registers_exporter_and_eraser() {
		$this->assertArrayHasKey( 'w87-taso', Privacy::register_exporter( array() ) );
		$this->assertArrayHasKey( 'w87-taso', Privacy::register_eraser( array() ) );
	}

	public function test_export_returns_only_that_customer_in_pages() {
		for ( $i = 1; $i <= 150; $i++ ) {
			$GLOBALS['wpdb']->rows[] = $this->booking( $i, 'sam@example.test' );
		}
		$GLOBALS['wpdb']->rows[] = $this->booking( 999, 'other@example.test' );

		$first = Privacy::export( 'sam@example.test', 1 );
		$this->assertCount( 100, $first['data'] );
		$this->assertFalse( $first['done'] );
		$second = Privacy::export( 'sam@example.test', 2 );
		$this->assertCount( 50, $second['data'] );
		$this->assertTrue( $second['done'] );

		$item   = $first['data'][0];
		$values = array_column( $item['data'], 'value', 'name' );
		$this->assertSame( 'w87-taso-booking-1', $item['item_id'] );
		$this->assertSame( 'Sam Rivera', $values['Name'] );
		$this->assertSame( '555-0100', $values['Phone'] );
		$this->assertSame( 'Deep tissue massage', $values['Booked item'] );
	}

	public function test_erase_anonymises_and_keeps_other_customers() {
		for ( $i = 1; $i <= 120; $i++ ) {
			$GLOBALS['wpdb']->rows[] = $this->booking( $i, 'sam@example.test' );
		}
		$GLOBALS['wpdb']->rows[] = $this->booking( 999, 'other@example.test' );

		$first = Privacy::erase( 'sam@example.test', 1 );
		$this->assertTrue( $first['items_removed'] );
		$this->assertFalse( $first['done'] );
		$second = Privacy::erase( 'sam@example.test', 2 );
		$this->assertTrue( $second['done'] );

		$this->assertSame( array( 'data' => array(), 'done' => true ), Privacy::export( 'sam@example.test', 1 ) );
		foreach ( $GLOBALS['wpdb']->rows as $row ) {
			if ( '999' === $row['id'] ) {
				$this->assertSame( 'Sam Rivera', $row['customer_name'] );
				continue;
			}
			$this->assertSame( '[deleted]', $row['customer_name'] );
			$this->assertSame( 'deleted@site.invalid', $row['customer_email'] );
			$this->assertSame( '', $row['customer_phone'] );
			$this->assertSame( '2026-12-10 15:00:00', $row['starts_at_utc'], 'The booking itself is kept.' );
		}
	}

	public function test_upgrade_runs_only_when_schema_is_older() {
		$options = array( 'w87_taso_schema_version' => '2' );
		Functions\when( 'get_option' )->alias(
			static function ( $key, $fallback = false ) use ( &$options ) {
				return array_key_exists( $key, $options ) ? $options[ $key ] : $fallback;
			}
		);
		Functions\expect( 'dbDelta' )->never();
		Installer::maybe_upgrade();
		$this->addToAssertionCount( 1 );
	}

	public function test_upgrade_from_0_1_0_converts_prices_once() {
		$options = array(
			'w87_taso_schema_version' => '1',
		);
		$meta    = array(
			11 => array( '_w87_taso_price_minor' => 450000 ), // 4500.00 typed with 2 display decimals.
			12 => array(
				'_w87_taso_price_minor'    => 3000,
				'_w87_taso_price_currency' => 'JPY',
			),
		);
		Functions\when( 'get_option' )->alias(
			static function ( $key, $fallback = false ) use ( &$options ) {
				return array_key_exists( $key, $options ) ? $options[ $key ] : $fallback;
			}
		);
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$options ) {
				$options[ $key ] = $value;
			}
		);
		Functions\when( 'delete_option' )->alias(
			static function ( $key ) use ( &$options ) {
				unset( $options[ $key ] );
			}
		);
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'JPY' );
		Functions\when( 'wc_get_price_decimals' )->justReturn( 2 );
		Functions\when( 'get_role' )->justReturn( null );
		Functions\when( 'did_action' )->justReturn( 0 );
		Functions\when( 'get_posts' )->justReturn( array( 11, 12 ) );
		Functions\when( 'get_post_stati' )->justReturn( array( 'publish' => 'publish' ) );
		Functions\when( 'get_post_meta' )->alias(
			static function ( $id, $key ) use ( &$meta ) {
				return isset( $meta[ $id ][ $key ] ) ? $meta[ $id ][ $key ] : '';
			}
		);
		Functions\when( 'update_post_meta' )->alias(
			static function ( $id, $key, $value ) use ( &$meta ) {
				$meta[ $id ][ $key ] = $value;
			}
		);
		Functions\expect( 'dbDelta' )->once();
		if ( ! is_dir( ABSPATH . 'wp-admin/includes' ) ) {
			mkdir( ABSPATH . 'wp-admin/includes', 0777, true );
			file_put_contents( ABSPATH . 'wp-admin/includes/upgrade.php', "<?php\n" );
		}

		Installer::maybe_upgrade();

		$this->assertSame( 4500, $meta[11]['_w87_taso_price_minor'] );
		$this->assertSame( 'JPY', $meta[11]['_w87_taso_price_currency'] );
		$this->assertSame( 3000, $meta[12]['_w87_taso_price_minor'], 'Already-stamped prices are left alone.' );
		$this->assertSame( '2', $options['w87_taso_schema_version'] );
		$this->assertSame( '0.1.1', $options['w87_taso_version'] );
		$this->assertArrayNotHasKey( 'w87_taso_rewrite_state', $options );
	}

	public static function tearDownAfterClass(): void {
		$dir = ABSPATH . 'wp-admin';
		if ( is_dir( $dir ) ) {
			unlink( $dir . '/includes/upgrade.php' );
			rmdir( $dir . '/includes' );
			rmdir( $dir );
		}
	}
}
