<?php
/**
 * Booking catalog content types.
 *
 * @package W87Taso
 */

namespace W87\Taso;

defined( 'ABSPATH' ) || exit;

/**
 * Registers services, practitioners, and group experiences.
 */
final class PostTypes {

	/**
	 * Register catalog editing fields.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_w87_taso_service', array( $this, 'save_service' ), 10, 2 );
		add_action( 'save_post_w87_taso_event', array( $this, 'save_event' ), 10, 2 );
	}

	/**
	 * Register Taso content types.
	 *
	 * @return void
	 */
	public function register() {
		$this->register_type(
			'w87_taso_service',
			__( 'Services', 'w87-taso' ),
			__( 'Service', 'w87-taso' ),
			__( 'Services offered by the business, with duration and pricing.', 'w87-taso' ),
			false
		);
		$this->register_type(
			'w87_taso_practitioner',
			__( 'Practitioners', 'w87-taso' ),
			__( 'Practitioner', 'w87-taso' ),
			__( 'Public profiles for the people who provide bookable services.', 'w87-taso' ),
			false
		);
		$this->register_type(
			'w87_taso_event',
			__( 'Classes & Workshops', 'w87-taso' ),
			__( 'Class or Workshop', 'w87-taso' ),
			__( 'Scheduled group sessions with attendee capacity.', 'w87-taso' ),
			true
		);
	}

	/**
	 * Register the first fields used by the booking catalog.
	 *
	 * @return void
	 */
	public function register_meta() {
		$this->register_integer_meta( 'w87_taso_service', '_w87_taso_duration_minutes', 60, 5, 1440 );
		$this->register_integer_meta( 'w87_taso_service', '_w87_taso_price_minor', 0, 0, 100000000 );
		$this->register_integer_meta( 'w87_taso_service', '_w87_taso_buffer_minutes', 0, 0, 1440 );
		$this->register_integer_meta( 'w87_taso_event', '_w87_taso_capacity', 1, 1, 100000 );
		$this->register_integer_meta( 'w87_taso_event', '_w87_taso_price_minor', 0, 0, 100000000 );
	}

	/**
	 * Add the service and event fields used by the initial catalog.
	 *
	 * @return void
	 */
	public function add_meta_boxes() {
		add_meta_box( 'w87-taso-service-details', __( 'Service Details', 'w87-taso' ), array( $this, 'render_service_fields' ), 'w87_taso_service', 'normal', 'high' );
		add_meta_box( 'w87-taso-event-details', __( 'Event Details', 'w87-taso' ), array( $this, 'render_event_fields' ), 'w87_taso_event', 'normal', 'high' );
		add_meta_box( 'w87-taso-practitioner-note', __( 'Availability setup', 'w87-taso' ), array( $this, 'render_practitioner_note' ), 'w87_taso_practitioner', 'side', 'default' );
	}

	/**
	 * Render appointment service fields.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public function render_service_fields( $post ) {
		wp_nonce_field( 'w87_taso_save_catalog', 'w87_taso_catalog_nonce' );
		$duration = (int) get_post_meta( $post->ID, '_w87_taso_duration_minutes', true );
		$buffer   = (int) get_post_meta( $post->ID, '_w87_taso_buffer_minutes', true );
		$price    = (int) get_post_meta( $post->ID, '_w87_taso_price_minor', true );
		$duration = $duration > 0 ? $duration : 60;
		$price    = $this->minor_to_decimal( $price );
		?>
		<p>
			<label for="w87-taso-duration"><strong><?php esc_html_e( 'Appointment length (minutes)', 'w87-taso' ); ?></strong></label><br />
			<input id="w87-taso-duration" name="w87_taso_duration_minutes" type="number" min="5" max="1440" step="5" value="<?php echo esc_attr( $duration ); ?>" class="small-text" />
		</p>
		<p>
			<label for="w87-taso-buffer"><strong><?php esc_html_e( 'Buffer after appointment (minutes)', 'w87-taso' ); ?></strong></label><br />
			<input id="w87-taso-buffer" name="w87_taso_buffer_minutes" type="number" min="0" max="1440" step="5" value="<?php echo esc_attr( $buffer ); ?>" class="small-text" />
		</p>
		<p>
			<label for="w87-taso-service-price"><strong><?php echo esc_html( sprintf( __( 'Price (%s)', 'w87-taso' ), $this->currency_code() ) ); ?></strong></label><br />
			<input id="w87-taso-service-price" name="w87_taso_price" type="number" min="0" step="<?php echo esc_attr( $this->price_step() ); ?>" value="<?php echo esc_attr( $price ); ?>" class="regular-text" />
		</p>
		<p class="description"><?php esc_html_e( 'Availability and practitioner assignment are part of the next build stage.', 'w87-taso' ); ?></p>
		<?php
	}

	/**
	 * Render group event fields.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public function render_event_fields( $post ) {
		wp_nonce_field( 'w87_taso_save_catalog', 'w87_taso_catalog_nonce' );
		$capacity = (int) get_post_meta( $post->ID, '_w87_taso_capacity', true );
		$price    = (int) get_post_meta( $post->ID, '_w87_taso_price_minor', true );
		$capacity = $capacity > 0 ? $capacity : 1;
		$price    = $this->minor_to_decimal( $price );
		?>
		<p>
			<label for="w87-taso-capacity"><strong><?php esc_html_e( 'Attendee capacity', 'w87-taso' ); ?></strong></label><br />
			<input id="w87-taso-capacity" name="w87_taso_capacity" type="number" min="1" max="100000" step="1" value="<?php echo esc_attr( $capacity ); ?>" class="small-text" />
		</p>
		<p>
			<label for="w87-taso-event-price"><strong><?php echo esc_html( sprintf( __( 'Price per attendee (%s)', 'w87-taso' ), $this->currency_code() ) ); ?></strong></label><br />
			<input id="w87-taso-event-price" name="w87_taso_price" type="number" min="0" step="<?php echo esc_attr( $this->price_step() ); ?>" value="<?php echo esc_attr( $price ); ?>" class="regular-text" />
		</p>
		<p class="description"><?php esc_html_e( 'Event dates and registration are part of a later build stage.', 'w87-taso' ); ?></p>
		<?php
	}

	/**
	 * Explain the current practitioner editing limit.
	 *
	 * @return void
	 */
	public function render_practitioner_note() {
		echo '<p>' . esc_html__( 'Use the title, description, excerpt, and featured image for this public profile. Weekly hours, time off, and service assignment are coming with the availability editor.', 'w87-taso' ) . '</p>';
	}

	/**
	 * Save the appointment service fields.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_service( $post_id, $post ) {
		if ( ! $this->can_save_catalog( $post_id, $post ) || ! isset( $_POST['w87_taso_duration_minutes'], $_POST['w87_taso_buffer_minutes'], $_POST['w87_taso_price'] ) ) {
			return;
		}
		$duration = $this->bounded_integer( wp_unslash( $_POST['w87_taso_duration_minutes'] ), 5, 1440, 60 );
		$buffer   = $this->bounded_integer( wp_unslash( $_POST['w87_taso_buffer_minutes'] ), 0, 1440, 0 );
		$price    = $this->decimal_to_minor( wp_unslash( $_POST['w87_taso_price'] ) );
		update_post_meta( $post_id, '_w87_taso_duration_minutes', $duration );
		update_post_meta( $post_id, '_w87_taso_buffer_minutes', $buffer );
		update_post_meta( $post_id, '_w87_taso_price_minor', $price );
	}

	/**
	 * Save the group event fields.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_event( $post_id, $post ) {
		if ( ! $this->can_save_catalog( $post_id, $post ) || ! isset( $_POST['w87_taso_capacity'], $_POST['w87_taso_price'] ) ) {
			return;
		}
		$capacity = $this->bounded_integer( wp_unslash( $_POST['w87_taso_capacity'] ), 1, 100000, 1 );
		$price    = $this->decimal_to_minor( wp_unslash( $_POST['w87_taso_price'] ) );
		update_post_meta( $post_id, '_w87_taso_capacity', $capacity );
		update_post_meta( $post_id, '_w87_taso_price_minor', $price );
	}

	/**
	 * Check the catalog save nonce and post permissions.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return bool
	 */
	private function can_save_catalog( $post_id, $post ) {
		if ( ! $post instanceof \WP_Post || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return false;
		}
		if ( ! isset( $_POST['w87_taso_catalog_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['w87_taso_catalog_nonce'] ) ), 'w87_taso_save_catalog' ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Clamp and normalize a whole-number field.
	 *
	 * @param mixed $value   Submitted value.
	 * @param int   $minimum Minimum.
	 * @param int   $maximum Maximum.
	 * @param int   $default Default.
	 * @return int
	 */
	private function bounded_integer( $value, $minimum, $maximum, $default ) {
		if ( ! is_numeric( $value ) ) {
			return $default;
		}
		return max( $minimum, min( $maximum, (int) $value ) );
	}

	/**
	 * Convert a decimal amount into the site's smallest currency unit.
	 *
	 * @param mixed $value Submitted amount.
	 * @return int
	 */
	private function decimal_to_minor( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( ! preg_match( '/^\d+(?:\.\d+)?$/', $value ) ) {
			return 0;
		}
		$decimals = $this->price_decimals();
		$parts    = explode( '.', $value, 2 );
		$whole    = (int) $parts[0];
		$fraction = isset( $parts[1] ) ? substr( str_pad( $parts[1], $decimals, '0' ), 0, $decimals ) : '';
		$scale    = (int) pow( 10, $decimals );
		$amount   = ( $whole * $scale ) + ( '' !== $fraction ? (int) $fraction : 0 );
		return max( 0, min( 100000000, $amount ) );
	}

	/**
	 * Format stored minor units for the catalog editor.
	 *
	 * @param int $amount Amount in minor units.
	 * @return string
	 */
	private function minor_to_decimal( $amount ) {
		$decimals = $this->price_decimals();
		$scale    = (int) pow( 10, $decimals );
		$whole    = (int) floor( $amount / $scale );
		if ( 0 === $decimals ) {
			return (string) $whole;
		}
		$fraction = str_pad( (string) ( $amount % $scale ), $decimals, '0', STR_PAD_LEFT );
		return $whole . '.' . $fraction;
	}

	/**
	 * Get the configured currency precision.
	 *
	 * @return int
	 */
	private function price_decimals() {
		$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : get_option( 'woocommerce_price_num_decimals', 2 );
		return max( 0, min( 4, (int) $decimals ) );
	}

	/**
	 * Get the site's currency code.
	 *
	 * @return string
	 */
	private function currency_code() {
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : get_option( 'woocommerce_currency', 'USD' );
		return sanitize_text_field( (string) $currency );
	}

	/**
	 * Get the step for decimal price inputs.
	 *
	 * @return string
	 */
	private function price_step() {
		$decimals = $this->price_decimals();
		return 0 === $decimals ? '1' : '0.' . str_repeat( '0', max( 0, $decimals - 1 ) ) . '1';
	}

	/**
	 * Register a catalog post type.
	 *
	 * @param string $slug        Post type slug.
	 * @param string $plural      Plural label.
	 * @param string $singular    Singular label.
	 * @param string $description Description.
	 * @param bool   $has_archive Whether the public content type has an archive.
	 * @return void
	 */
	private function register_type( $slug, $plural, $singular, $description, $has_archive ) {
		register_post_type(
			$slug,
			array(
				'labels'              => array(
					'name'                  => $plural,
					'singular_name'         => $singular,
					'add_new_item'          => sprintf( __( 'Add New %s', 'w87-taso' ), $singular ),
					'edit_item'             => sprintf( __( 'Edit %s', 'w87-taso' ), $singular ),
					'new_item'              => sprintf( __( 'New %s', 'w87-taso' ), $singular ),
					'view_item'             => sprintf( __( 'View %s', 'w87-taso' ), $singular ),
					'search_items'          => sprintf( __( 'Search %s', 'w87-taso' ), $plural ),
					'not_found'             => sprintf( __( 'No %s found.', 'w87-taso' ), strtolower( $plural ) ),
					'not_found_in_trash'    => sprintf( __( 'No %s found in Trash.', 'w87-taso' ), strtolower( $plural ) ),
					'all_items'             => $plural,
					'menu_name'             => $plural,
				),
				'description'         => $description,
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => 'w87-taso',
				'show_in_rest'        => true,
				'rest_base'           => $slug,
				'has_archive'         => $has_archive,
				'rewrite'             => array( 'slug' => str_replace( '_', '-', $slug ) ),
				'menu_position'       => null,
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'exclude_from_search' => false,
			)
		);
	}

	/**
	 * Register a bounded integer field exposed through the REST API.
	 *
	 * @param string $post_type Post type.
	 * @param string $key       Meta key.
	 * @param int    $default   Default value.
	 * @param int    $minimum   Minimum value.
	 * @param int    $maximum   Maximum value.
	 * @return void
	 */
	private function register_integer_meta( $post_type, $key, $default, $minimum, $maximum ) {
		register_post_meta(
			$post_type,
			$key,
			array(
				'single'            => true,
				'type'              => 'integer',
				'default'           => $default,
				'show_in_rest'      => true,
				'sanitize_callback' => static function ( $value ) use ( $minimum, $maximum ) {
					$value = is_numeric( $value ) ? (int) $value : $minimum;
					return max( $minimum, min( $maximum, $value ) );
				},
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}
}
