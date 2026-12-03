<?php
use Brain\Monkey\Functions;
use Brain\Monkey\Filters;
use W87\Taso\Capabilities;
use W87\Taso\PostTypes;
use W87\Taso\PrivateRestController;

class CatalogueTest extends W87_Taso_TestCase {

	private $registered;

	protected function setUp(): void {
		parent::setUp();
		$this->registered = array();
		Functions\when( 'register_post_type' )->alias(
			function ( $type, $args ) {
				$this->registered[ $type ] = $args;
			}
		);
	}

	public function test_catalogue_is_private_by_default() {
		( new PostTypes() )->register();
		$this->assertSame( array( 'w87_taso_service', 'w87_taso_practitioner', 'w87_taso_event' ), array_keys( $this->registered ) );
		foreach ( $this->registered as $args ) {
			$this->assertFalse( $args['public'] );
			$this->assertFalse( $args['publicly_queryable'] );
			$this->assertTrue( $args['exclude_from_search'] );
			$this->assertFalse( $args['has_archive'] );
			$this->assertFalse( $args['rewrite'] );
			$this->assertFalse( $args['query_var'] );
			$this->assertTrue( $args['show_ui'] );
			$this->assertTrue( $args['show_in_rest'], 'The block editor needs REST.' );
			$this->assertSame( PrivateRestController::class, $args['rest_controller_class'] );
			$this->assertSame( array( 'w87_taso_item', 'w87_taso_items' ), $args['capability_type'] );
			$this->assertTrue( $args['map_meta_cap'] );
			$this->assertContains( 'custom-fields', $args['supports'], 'REST meta needs custom-fields support.' );
		}
	}

	public function test_public_catalogue_uses_clean_addresses() {
		Filters\expectApplied( 'w87_taso_catalogue_public' )->andReturn( true );
		( new PostTypes() )->register();
		$this->assertSame( 'services', $this->registered['w87_taso_service']['rewrite']['slug'] );
		$this->assertSame( 'practitioners', $this->registered['w87_taso_practitioner']['rewrite']['slug'] );
		$this->assertSame( 'classes', $this->registered['w87_taso_event']['rewrite']['slug'] );
		$this->assertSame( 'classes', $this->registered['w87_taso_event']['has_archive'] );
		$this->assertFalse( $this->registered['w87_taso_service']['has_archive'] );
		$this->assertFalse( $this->registered['w87_taso_service']['rewrite']['with_front'] );
		$this->assertArrayNotHasKey( 'rest_controller_class', $this->registered['w87_taso_service'] );
	}

	public function test_addresses_can_be_changed_and_bad_values_fall_back() {
		Filters\expectApplied( 'w87_taso_catalogue_slugs' )->andReturn(
			array(
				'service' => 'Our Treatments',
				'event'   => '!!!',
			)
		);
		$this->assertSame(
			array(
				'service'      => 'our-treatments',
				'practitioner' => 'practitioners',
				'event'        => 'classes',
			),
			PostTypes::slugs()
		);
	}

	public function test_only_administrators_and_editors_get_catalogue_caps() {
		$roles = array(
			'administrator' => new W87_Taso_Fake_Role(),
			'editor'        => new W87_Taso_Fake_Role(),
			'author'        => new W87_Taso_Fake_Role(),
			'contributor'   => new W87_Taso_Fake_Role(),
		);
		Functions\when( 'get_role' )->alias(
			static function ( $name ) use ( $roles ) {
				return isset( $roles[ $name ] ) ? $roles[ $name ] : null;
			}
		);
		Capabilities::grant();
		Capabilities::grant(); // Repeat runs are harmless.
		foreach ( Capabilities::all() as $cap ) {
			$this->assertTrue( $roles['administrator']->has_cap( $cap ), $cap );
			$this->assertTrue( $roles['editor']->has_cap( $cap ), $cap );
			$this->assertFalse( $roles['author']->has_cap( $cap ), $cap );
			$this->assertFalse( $roles['contributor']->has_cap( $cap ), $cap );
		}
		$this->assertCount( 10, $roles['editor']->caps );

		Functions\when( 'wp_roles' )->justReturn( (object) array( 'roles' => array_fill_keys( array_keys( $roles ), array() ) ) );
		Capabilities::revoke();
		$this->assertSame( array(), $roles['administrator']->caps );
		$this->assertSame( array(), $roles['editor']->caps );
	}

	public function test_private_rest_refuses_visitors_and_admits_editors() {
		$type      = (object) array( 'cap' => (object) array( 'edit_posts' => 'edit_w87_taso_items' ) );
		$can_edit  = false;
		Functions\when( 'get_post_type_object' )->justReturn( $type );
		Functions\when( 'rest_authorization_required_code' )->justReturn( 401 );
		Functions\when( 'current_user_can' )->alias(
			static function ( $cap ) use ( &$can_edit ) {
				return 'edit_w87_taso_items' === $cap && $can_edit;
			}
		);
		$controller = new PrivateRestController( 'w87_taso_service' );

		$list = $controller->get_items_permissions_check( null );
		$one  = $controller->get_item_permissions_check( null );
		$this->assertInstanceOf( WP_Error::class, $list );
		$this->assertSame( 'rest_forbidden', $list->get_error_code() );
		$this->assertSame( 401, $list->data['status'] );
		$this->assertInstanceOf( WP_Error::class, $one );

		$can_edit = true;
		$this->assertTrue( $controller->get_items_permissions_check( null ) );
		$this->assertTrue( $controller->get_item_permissions_check( null ) );
	}

	public function test_price_meta_rejects_out_of_range_through_rest_schema() {
		$meta = array();
		Functions\when( 'register_post_meta' )->alias(
			static function ( $type, $key, $args ) use ( &$meta ) {
				$meta[ $type . ':' . $key ] = $args;
			}
		);
		( new PostTypes() )->register_meta();
		$price = $meta['w87_taso_service:_w87_taso_price_minor'];
		$this->assertSame( 0, $price['show_in_rest']['schema']['minimum'] );
		$this->assertSame( \W87\Taso\Money::MAX_MINOR, $price['show_in_rest']['schema']['maximum'] );
		$this->assertSame( '__return_false', $meta['w87_taso_event:_w87_taso_price_currency']['auth_callback'] );
	}

	public function test_saving_a_price_stores_minor_units_and_currency() {
		$saved = array();
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		Functions\when( 'update_post_meta' )->alias(
			static function ( $id, $key, $value ) use ( &$saved ) {
				$saved[ $key ] = $value;
			}
		);
		Functions\when( 'wp_is_post_autosave' )->justReturn( false );
		Functions\when( 'wp_is_post_revision' )->justReturn( false );
		Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'current_user_can' )->justReturn( true );
		$_POST = array(
			'w87_taso_catalog_nonce'    => 'x',
			'w87_taso_duration_minutes' => '90',
			'w87_taso_buffer_minutes'   => '15',
			'w87_taso_price'            => '120.005',
		);
		( new PostTypes() )->save_service( 7, new WP_Post() );
		$this->assertSame( 12001, $saved['_w87_taso_price_minor'] );
		$this->assertSame( 'USD', $saved['_w87_taso_price_currency'] );
		$this->assertSame( 90, $saved['_w87_taso_duration_minutes'] );
		$this->assertSame( 15, $saved['_w87_taso_buffer_minutes'] );
	}

	public function test_refused_price_keeps_old_value_and_explains() {
		$saved   = array();
		$notices = array();
		Functions\when( 'get_woocommerce_currency' )->justReturn( 'USD' );
		Functions\when( 'update_post_meta' )->alias(
			static function ( $id, $key, $value ) use ( &$saved ) {
				$saved[ $key ] = $value;
			}
		);
		Functions\when( 'set_transient' )->alias(
			static function ( $key, $value ) use ( &$notices ) {
				$notices[ $key ] = $value;
			}
		);
		Functions\when( 'get_current_user_id' )->justReturn( 3 );
		Functions\when( 'wp_is_post_autosave' )->justReturn( false );
		Functions\when( 'wp_is_post_revision' )->justReturn( false );
		Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'current_user_can' )->justReturn( true );
		$_POST = array(
			'w87_taso_catalog_nonce' => 'x',
			'w87_taso_capacity'      => '12',
			'w87_taso_price'         => '99999999',
		);
		( new PostTypes() )->save_event( 9, new WP_Post() );
		$this->assertArrayNotHasKey( '_w87_taso_price_minor', $saved );
		$this->assertSame( 12, $saved['_w87_taso_capacity'] );
		$this->assertArrayHasKey( 'w87_taso_price_3_9', $notices );
		$this->assertStringContainsString( 'too large', $notices['w87_taso_price_3_9'] );
	}

	public function test_authors_cannot_save_even_with_a_nonce() {
		$saved = false;
		Functions\when( 'update_post_meta' )->alias(
			static function () use ( &$saved ) {
				$saved = true;
			}
		);
		Functions\when( 'wp_is_post_autosave' )->justReturn( false );
		Functions\when( 'wp_is_post_revision' )->justReturn( false );
		Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'current_user_can' )->justReturn( false );
		$_POST = array(
			'w87_taso_catalog_nonce' => 'x',
			'w87_taso_capacity'      => '12',
			'w87_taso_price'         => '10',
		);
		( new PostTypes() )->save_event( 9, new WP_Post() );
		$this->assertFalse( $saved );
	}

	protected function tearDown(): void {
		$_POST = array();
		parent::tearDown();
	}
}
