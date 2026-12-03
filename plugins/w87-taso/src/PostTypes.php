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

	const SERVICE      = 'w87_taso_service';
	const PRACTITIONER = 'w87_taso_practitioner';
	const EVENT        = 'w87_taso_event';

	/**
	 * Meta key for a price in the currency's minor unit.
	 */
	const PRICE_KEY = '_w87_taso_price_minor';

	/**
	 * Meta key for the currency a price was entered in.
	 */
	const CURRENCY_KEY = '_w87_taso_price_currency';

	/**
	 * Register catalog editing fields.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::SERVICE, array( $this, 'save_service' ), 10, 2 );
		add_action( 'save_post_' . self::EVENT, array( $this, 'save_event' ), 10, 2 );
		add_action( 'added_post_meta', array( $this, 'stamp_currency' ), 10, 3 );
		add_action( 'updated_post_meta', array( $this, 'stamp_currency' ), 10, 3 );
	}

	/**
	 * Catalogue post types.
	 *
	 * @return string[]
	 */
	public static function types() {
		return array( self::SERVICE, self::PRACTITIONER, self::EVENT );
	}

	/**
	 * Register Taso content types.
	 *
	 * @return void
	 */
	public function register() {
		$slugs = self::slugs();
		$this->register_type(
			self::SERVICE,
			$slugs['service'],
			array(
				'name'               => __( 'Services', 'w87-taso' ),
				'singular_name'      => __( 'Service', 'w87-taso' ),
				'add_new_item'       => __( 'Add New Service', 'w87-taso' ),
				'edit_item'          => __( 'Edit Service', 'w87-taso' ),
				'new_item'           => __( 'New Service', 'w87-taso' ),
				'view_item'          => __( 'View Service', 'w87-taso' ),
				'search_items'       => __( 'Search Services', 'w87-taso' ),
				'not_found'          => __( 'No services found.', 'w87-taso' ),
				'not_found_in_trash' => __( 'No services found in Trash.', 'w87-taso' ),
				'all_items'          => __( 'Services', 'w87-taso' ),
				'menu_name'          => __( 'Services', 'w87-taso' ),
			),
			__( 'Services offered by the business, with duration and pricing.', 'w87-taso' ),
			false
		);
		$this->register_type(
			self::PRACTITIONER,
			$slugs['practitioner'],
			array(
				'name'               => __( 'Practitioners', 'w87-taso' ),
				'singular_name'      => __( 'Practitioner', 'w87-taso' ),
				'add_new_item'       => __( 'Add New Practitioner', 'w87-taso' ),
				'edit_item'          => __( 'Edit Practitioner', 'w87-taso' ),
				'new_item'           => __( 'New Practitioner', 'w87-taso' ),
				'view_item'          => __( 'View Practitioner', 'w87-taso' ),
				'search_items'       => __( 'Search Practitioners', 'w87-taso' ),
				'not_found'          => __( 'No practitioners found.', 'w87-taso' ),
				'not_found_in_trash' => __( 'No practitioners found in Trash.', 'w87-taso' ),
				'all_items'          => __( 'Practitioners', 'w87-taso' ),
				'menu_name'          => __( 'Practitioners', 'w87-taso' ),
			),
			__( 'Profiles for the people who provide bookable services.', 'w87-taso' ),
			false
		);
		$this->register_type(
			self::EVENT,
			$slugs['event'],
			array(
				'name'               => __( 'Classes & Workshops', 'w87-taso' ),
				'singular_name'      => __( 'Class or Workshop', 'w87-taso' ),
				'add_new_item'       => __( 'Add New Class or Workshop', 'w87-taso' ),
				'edit_item'          => __( 'Edit Class or Workshop', 'w87-taso' ),
				'new_item'           => __( 'New Class or Workshop', 'w87-taso' ),
				'view_item'          => __( 'View Class or Workshop', 'w87-taso' ),
				'search_items'       => __( 'Search Classes & Workshops', 'w87-taso' ),
				'not_found'          => __( 'No classes or workshops found.', 'w87-taso' ),
				'not_found_in_trash' => __( 'No classes or workshops found in Trash.', 'w87-taso' ),
				'all_items'          => __( 'Classes & Workshops', 'w87-taso' ),
				'menu_name'          => __( 'Classes & Workshops', 'w87-taso' ),
			),
			__( 'Scheduled group sessions with attendee capacity.', 'w87-taso' ),
			true
		);
	}

	/**
	 * Whether catalogue pages may be seen by visitors.
	 *
	 * Off until the public booking flow exists. While off, the catalogue has no
	 * front-end pages, no archive, no search results, no sitemap entries, and
	 * REST answers only people who can edit it.
	 *
	 * @return bool
	 */
	public static function is_public() {
		/**
		 * Filters whether the Taso catalogue has public pages.
		 *
		 * @param bool $public Default false.
		 */
		return (bool) apply_filters( 'w87_taso_catalogue_public', false );
	}

	/**
	 * Web addresses used once the catalogue is public.
	 *
	 * @return array{service:string,practitioner:string,event:string}
	 */
	public static function slugs() {
		$defaults = array(
			'service'      => 'services',
			'practitioner' => 'practitioners',
			'event'        => 'classes',
		);
		/**
		 * Filters the address bases for public catalogue pages, for sites that
		 * already have a page at /services/ or /classes/.
		 *
		 * @param array $slugs Keys service, practitioner and event.
		 */
		$wanted = (array) apply_filters( 'w87_taso_catalogue_slugs', $defaults );
		$slugs  = array();
		foreach ( $defaults as $key => $fallback ) {
			$slug          = isset( $wanted[ $key ] ) ? sanitize_title( $wanted[ $key ] ) : '';
			$slugs[ $key ] = '' !== $slug ? $slug : $fallback;
		}
		return $slugs;
	}

	/**
	 * Register the first fields used by the booking catalog.
	 *
	 * @return void
	 */
	public function register_meta() {
		$this->register_integer_meta( self::SERVICE, '_w87_taso_duration_minutes', 60, 5, 1440 );
		$this->register_integer_meta( self::SERVICE, self::PRICE_KEY, 0, 0, Money::MAX_MINOR );
		$this->register_integer_meta( self::SERVICE, '_w87_taso_buffer_minutes', 0, 0, 1440 );
		$this->register_integer_meta( self::EVENT, '_w87_taso_capacity', 1, 1, 100000 );
		$this->register_integer_meta( self::EVENT, self::PRICE_KEY, 0, 0, Money::MAX_MINOR );
		foreach ( array( self::SERVICE, self::EVENT ) as $post_type ) {
			register_post_meta(
				$post_type,
				self::CURRENCY_KEY,
				array(
					'single'            => true,
					'type'              => 'string',
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => static function ( $value ) {
						return strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $value ), 0, 3 ) );
					},
					// Read-only in REST: Taso sets it whenever a price is saved.
					'auth_callback'     => '__return_false',
				)
			);
		}
	}

	/**
	 * Record the site currency whenever a price is written by any route
	 * (editor, REST or code), so the stored amount always has a known scale.
	 *
	 * @param int    $meta_id  Meta row ID.
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 * @return void
	 */
	public function stamp_currency( $meta_id, $post_id, $meta_key ) {
		if ( self::PRICE_KEY !== $meta_key || ! in_array( get_post_type( $post_id ), array( self::SERVICE, self::EVENT ), true ) ) {
			return;
		}
		$currency = Money::currency();
		if ( get_post_meta( $post_id, self::CURRENCY_KEY, true ) !== $currency ) {
			update_post_meta( $post_id, self::CURRENCY_KEY, $currency );
		}
	}

	/**
	 * Add the service and event fields used by the initial catalog.
	 *
	 * @return void
	 */
	public function add_meta_boxes() {
		add_meta_box( 'w87-taso-service-details', __( 'Service Details', 'w87-taso' ), array( $this, 'render_service_fields' ), self::SERVICE, 'normal', 'high' );
		add_meta_box( 'w87-taso-event-details', __( 'Event Details', 'w87-taso' ), array( $this, 'render_event_fields' ), self::EVENT, 'normal', 'high' );
		add_meta_box( 'w87-taso-practitioner-note', __( 'Availability setup', 'w87-taso' ), array( $this, 'render_practitioner_note' ), self::PRACTITIONER, 'side', 'default' );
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
		$duration = $duration > 0 ? $duration : 60;
		$this->render_price_notices( $post );
		?>
		<p>
			<label for="w87-taso-duration"><strong><?php esc_html_e( 'Appointment length (minutes)', 'w87-taso' ); ?></strong></label><br />
			<input id="w87-taso-duration" name="w87_taso_duration_minutes" type="number" min="5" max="1440" step="5" value="<?php echo esc_attr( $duration ); ?>" class="small-text" />
		</p>
		<p>
			<label for="w87-taso-buffer"><strong><?php esc_html_e( 'Buffer after appointment (minutes)', 'w87-taso' ); ?></strong></label><br />
			<input id="w87-taso-buffer" name="w87_taso_buffer_minutes" type="number" min="0" max="1440" step="5" value="<?php echo esc_attr( $buffer ); ?>" class="small-text" />
		</p>
		<?php
		$this->render_price_field(
			$post,
			'w87-taso-service-price',
			/* translators: %s: currency code, such as USD. */
			__( 'Price (%s)', 'w87-taso' )
		);
		?>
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
		$capacity = $capacity > 0 ? $capacity : 1;
		$this->render_price_notices( $post );
		?>
		<p>
			<label for="w87-taso-capacity"><strong><?php esc_html_e( 'Attendee capacity', 'w87-taso' ); ?></strong></label><br />
			<input id="w87-taso-capacity" name="w87_taso_capacity" type="number" min="1" max="100000" step="1" value="<?php echo esc_attr( $capacity ); ?>" class="small-text" />
		</p>
		<?php
		$this->render_price_field(
			$post,
			'w87-taso-event-price',
			/* translators: %s: currency code, such as USD. */
			__( 'Price per attendee (%s)', 'w87-taso' )
		);
		?>
		<p class="description"><?php esc_html_e( 'Event dates and registration are part of a later build stage.', 'w87-taso' ); ?></p>
		<?php
	}

	/**
	 * Explain the current practitioner editing limit.
	 *
	 * @return void
	 */
	public function render_practitioner_note() {
		echo '<p>' . esc_html__( 'Use the title, description, excerpt, and featured image for this profile. Weekly hours, time off, and service assignment are coming with the availability editor.', 'w87-taso' ) . '</p>';
	}

	/**
	 * Save the appointment service fields.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_service( $post_id, $post ) {
		// Nonce checked in can_save_catalog().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! $this->can_save_catalog( $post_id, $post ) || ! isset( $_POST['w87_taso_duration_minutes'], $_POST['w87_taso_buffer_minutes'], $_POST['w87_taso_price'] ) ) {
			return;
		}
		$duration = $this->bounded_integer( sanitize_text_field( wp_unslash( $_POST['w87_taso_duration_minutes'] ) ), 5, 1440, 60 );
		$buffer   = $this->bounded_integer( sanitize_text_field( wp_unslash( $_POST['w87_taso_buffer_minutes'] ) ), 0, 1440, 0 );
		$price    = sanitize_text_field( wp_unslash( $_POST['w87_taso_price'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		update_post_meta( $post_id, '_w87_taso_duration_minutes', $duration );
		update_post_meta( $post_id, '_w87_taso_buffer_minutes', $buffer );
		$this->save_price( $post_id, $price );
	}

	/**
	 * Save the group event fields.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_event( $post_id, $post ) {
		// Nonce checked in can_save_catalog().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! $this->can_save_catalog( $post_id, $post ) || ! isset( $_POST['w87_taso_capacity'], $_POST['w87_taso_price'] ) ) {
			return;
		}
		$capacity = $this->bounded_integer( sanitize_text_field( wp_unslash( $_POST['w87_taso_capacity'] ) ), 1, 100000, 1 );
		$price    = sanitize_text_field( wp_unslash( $_POST['w87_taso_price'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		update_post_meta( $post_id, '_w87_taso_capacity', $capacity );
		$this->save_price( $post_id, $price );
	}

	/**
	 * Store a typed price, or keep the old one and explain why it was refused.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $typed   Amount as typed.
	 * @return void
	 */
	private function save_price( $post_id, $typed ) {
		$amount = Money::parse( $typed, Money::currency() );
		if ( is_wp_error( $amount ) ) {
			set_transient( $this->notice_key( $post_id ), $amount->get_error_message(), 10 * MINUTE_IN_SECONDS );
			return;
		}
		update_post_meta( $post_id, self::PRICE_KEY, $amount );
		// The meta hook stamps the currency; this covers an unchanged price.
		update_post_meta( $post_id, self::CURRENCY_KEY, Money::currency() );
	}

	/**
	 * Render the price input in the currency the price was saved in.
	 *
	 * @param \WP_Post $post   Current post.
	 * @param string   $id     Input ID.
	 * @param string   $label  Label with a %s for the currency code.
	 * @return void
	 */
	private function render_price_field( $post, $id, $label ) {
		$site_currency = Money::currency();
		$amount        = (int) get_post_meta( $post->ID, self::PRICE_KEY, true );
		$saved         = (string) get_post_meta( $post->ID, self::CURRENCY_KEY, true );
		$saved         = '' !== $saved ? $saved : $site_currency;
		?>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( sprintf( $label, $site_currency ) ); ?></strong></label><br />
			<input id="<?php echo esc_attr( $id ); ?>" name="w87_taso_price" type="text" inputmode="decimal" pattern="[0-9]+([.][0-9]+)?" value="<?php echo esc_attr( Money::format( $amount, $saved ) ); ?>" class="regular-text" />
		</p>
		<?php
		if ( $saved !== $site_currency ) {
			echo '<p class="notice notice-warning inline">' . esc_html(
				sprintf(
					/* translators: 1: currency the price was saved in, 2: the site's current currency. */
					__( 'This price was saved in %1$s, but the site now uses %2$s. Check the amount and update to save it in %2$s.', 'w87-taso' ),
					$saved,
					$site_currency
				)
			) . '</p>';
		}
	}

	/**
	 * Show, once, why the last price change was not saved.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	private function render_price_notices( $post ) {
		$key     = $this->notice_key( $post->ID );
		$message = get_transient( $key );
		if ( ! is_string( $message ) || '' === $message ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error inline"><p>' . esc_html(
			sprintf(
				/* translators: %s: reason the price was refused. */
				__( 'The price was not changed. %s', 'w87-taso' ),
				$message
			)
		) . '</p></div>';
	}

	/**
	 * Transient key for a per-user, per-post price message.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function notice_key( $post_id ) {
		return 'w87_taso_price_' . get_current_user_id() . '_' . (int) $post_id;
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
	 * @param mixed $value    Submitted value.
	 * @param int   $minimum  Minimum.
	 * @param int   $maximum  Maximum.
	 * @param int   $fallback Value used when the input is not a number.
	 * @return int
	 */
	private function bounded_integer( $value, $minimum, $maximum, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}
		return max( $minimum, min( $maximum, (int) $value ) );
	}

	/**
	 * Register a catalog post type.
	 *
	 * @param string $slug        Post type key.
	 * @param string $url_base    Address base used once the catalogue is public.
	 * @param array  $labels      Labels.
	 * @param string $description Description.
	 * @param bool   $has_archive Whether the type has an archive once public.
	 * @return void
	 */
	private function register_type( $slug, $url_base, $labels, $description, $has_archive ) {
		$public = self::is_public();
		$args   = array(
			'labels'              => $labels,
			'description'         => $description,
			'public'              => $public,
			'publicly_queryable'  => $public,
			'exclude_from_search' => ! $public,
			'show_in_nav_menus'   => $public,
			'show_ui'             => true,
			'show_in_menu'        => 'w87-taso',
			'show_in_rest'        => true,
			'rest_base'           => $slug,
			'has_archive'         => $public && $has_archive ? $url_base : false,
			'rewrite'             => $public ? array(
				'slug'       => $url_base,
				'with_front' => false,
			) : false,
			'query_var'           => $public,
			'menu_position'       => null,
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
			'capability_type'     => Capabilities::TYPE,
			'map_meta_cap'        => true,
		);
		if ( ! $public && class_exists( '\WP_REST_Posts_Controller' ) ) {
			require_once __DIR__ . '/PrivateRestController.php';
			$args['rest_controller_class'] = PrivateRestController::class;
		}
		register_post_type( $slug, $args );
	}

	/**
	 * Register a bounded integer field exposed through the REST API.
	 *
	 * REST requests outside the range are refused with an error by the schema;
	 * the sanitize callback only guards direct code calls.
	 *
	 * @param string $post_type Post type.
	 * @param string $key       Meta key.
	 * @param int    $fallback  Default value.
	 * @param int    $minimum   Minimum value.
	 * @param int    $maximum   Maximum value.
	 * @return void
	 */
	private function register_integer_meta( $post_type, $key, $fallback, $minimum, $maximum ) {
		register_post_meta(
			$post_type,
			$key,
			array(
				'single'            => true,
				'type'              => 'integer',
				'default'           => $fallback,
				'show_in_rest'      => array(
					'schema' => array(
						'type'    => 'integer',
						'minimum' => $minimum,
						'maximum' => $maximum,
					),
				),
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
