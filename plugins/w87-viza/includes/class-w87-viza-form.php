<?php
/**
 * The built-in contact form of the Form element: name, email, optional
 * phone and a message, emailed to the site owner. No form plugin needed.
 *
 * Each message is also kept as a private "Message" in the admin, so nothing
 * is lost when the host cannot send email. Spam is held back by a hidden
 * field, a signed time stamp (too fast or too old is refused), an optional
 * human check (a small sum) and a limit per visitor. The recipient never appears in the page: the handler reads
 * it from the saved page layout.
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact form.
 */
final class W87_Viza_Form {

	const ACTION    = 'w87_viza_form';
	const POST_TYPE = 'w87vz_message';
	const QUERY     = 'w87vz_form';
	const MIN_TIME  = 3;
	const MAX_AGE   = 604800; // A week: cached pages keep working.
	const LIMIT     = 5;      // Messages per visitor ...
	const WINDOW    = 600;    // ... in ten minutes.

	/**
	 * Forms drawn so far on each page, to number them.
	 *
	 * @var int[]
	 */
	private static $count = array();

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Messages, private to the admin.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Messages', 'w87-viza' ),
					'singular_name' => __( 'Message', 'w87-viza' ),
					'menu_name'     => __( 'Messages', 'w87-viza' ),
					'all_items'     => __( 'All messages', 'w87-viza' ),
					'edit_item'     => __( 'Message', 'w87-viza' ),
					'search_items'  => __( 'Search messages', 'w87-viza' ),
					'not_found'     => __( 'No messages yet.', 'w87-viza' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 26,
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'page',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Draw the form.
	 *
	 * @param array  $a    Element attributes (cleaned).
	 * @param string $wrap Wrapper attributes.
	 * @param bool   $edit Editor.
	 * @return string
	 */
	public static function render( array $a, $wrap, $edit ) {
		$post = (int) get_the_ID();
		$n    = isset( self::$count[ $post ] ) ? self::$count[ $post ] + 1 : 1;

		self::$count[ $post ] = $n;

		$uid    = 'w87vz-form-' . $post . '-' . $n;
		$status = '';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! $edit && isset( $_GET[ self::QUERY ], $_GET['w87vz_n'] ) && (int) $_GET['w87vz_n'] === $n ) {
			$status = sanitize_key( wp_unslash( $_GET[ self::QUERY ] ) );
		}
		// phpcs:enable
		$note = '';
		if ( 'sent' === $status ) {
			$note = '<div class="w87v-form__note is-ok" role="status" tabindex="-1">' . esc_html( $a['success'] ) . '</div>';
		} elseif ( '' !== $status ) {
			$msgs = array(
				'invalid' => __( 'Please fill in your name, a valid email address and your message.', 'w87-viza' ),
				'slow'    => __( 'Please try again in a few minutes.', 'w87-viza' ),
				'expired' => __( 'This page was open for a long time. Please send your message again.', 'w87-viza' ),
				'check'   => __( 'The answer to the human check was not right. Please try again.', 'w87-viza' ),
				'error'   => __( 'Sorry, your message could not be sent. Please try again or email us directly.', 'w87-viza' ),
			);
			$text = isset( $msgs[ $status ] ) ? $msgs[ $status ] : $msgs['error'];
			$note = '<div class="w87v-form__note is-error" role="alert" tabindex="-1">' . esc_html( $text ) . '</div>';
		}

		$ts    = time();
		$token = $ts . '.' . self::sign( $post, $n, $ts );
		$req   = '<span class="w87v-form__req" aria-hidden="true">*</span>';

		$field = static function ( $name, $label, $type, $auto, $required ) use ( $uid, $req ) {
			$id   = $uid . '-' . $name;
			$attr = ' id="' . esc_attr( $id ) . '" name="w87vz_' . esc_attr( $name ) . '" autocomplete="' . esc_attr( $auto ) . '"' . ( $required ? ' required aria-required="true"' : '' );
			$ctl  = 'textarea' === $type
				? '<textarea' . $attr . ' rows="6" maxlength="5000"></textarea>'
				: '<input type="' . esc_attr( $type ) . '"' . $attr . ' maxlength="200">';
			return '<p class="w87v-form__field is-' . esc_attr( $name ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $required ? ' ' . $req : '' ) . '</label>' . $ctl . '</p>';
		};

		$html  = '<div' . $wrap . ' id="' . esc_attr( $uid ) . '">';
		$html .= $note;
		$html .= '<form class="w87v-form__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$html .= '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		$html .= '<input type="hidden" name="w87vz_post" value="' . esc_attr( $post ) . '">';
		$html .= '<input type="hidden" name="w87vz_n" value="' . esc_attr( $n ) . '">';
		$html .= '<input type="hidden" name="w87vz_token" value="' . esc_attr( $token ) . '">';
		$html .= '<div class="w87v-form__grid">';
		// Rows read across: Name | Company, then Email | Phone.
		$html .= $field( 'name', $a['label_name'], 'text', 'name', true );
		if ( '1' === $a['company'] ) {
			$html .= $field( 'company', $a['label_company'], 'text', 'organization', false );
		}
		$html .= $field( 'email', $a['label_email'], 'email', 'email', true );
		if ( '1' === $a['phone'] ) {
			$html .= $field( 'phone', $a['label_phone'], 'tel', 'tel', false );
		}
		$html .= '</div>';
		$html .= $field( 'message', $a['label_message'], 'textarea', 'off', true );
		if ( '1' === $a['check'] ) {
			list( $x, $y ) = self::sum( $ts );
			$id            = $uid . '-check';
			/* translators: 1: label, 2: first number, 3: second number. */
			$ask   = sprintf( __( '%1$s: %2$d + %3$d = ?', 'w87-viza' ), $a['label_check'], $x, $y );
			$html .= '<p class="w87v-form__field is-check"><label for="' . esc_attr( $id ) . '">' . esc_html( $ask ) . ' ' . $req . '</label><input type="text" id="' . esc_attr( $id ) . '" name="w87vz_check" inputmode="numeric" pattern="[0-9]*" maxlength="3" autocomplete="off" required aria-required="true"></p>';
		}
		// Hidden from people; bots fill it in.
		$html .= '<p class="w87v-form__hp" aria-hidden="true"><label for="' . esc_attr( $uid ) . '-website">Website</label><input type="text" id="' . esc_attr( $uid ) . '-website" name="w87vz_website" tabindex="-1" autocomplete="off"></p>';
		$html .= '<p class="w87v-form__actions"><button type="submit" class="w87v-btn is-primary w87v-form__send"' . ( $edit ? ' disabled' : '' ) . '>' . esc_html( $a['button'] ) . '</button></p>';
		$html .= '</form></div>';
		return $html;
	}

	/**
	 * The two numbers of the human check, fixed by the signed time stamp, so
	 * the answer needs no storage and works on cached pages.
	 *
	 * @param int $ts Time stamp.
	 * @return int[]
	 */
	public static function sum( $ts ) {
		$h = hexdec( substr( wp_hash( 'w87vz-check|' . (int) $ts, 'nonce' ), 0, 4 ) );
		return array( 2 + ( $h % 8 ), 3 + ( intdiv( $h, 8 ) % 7 ) );
	}

	/**
	 * Signature for one form on one page at one time.
	 *
	 * @param int $post Page.
	 * @param int $n    Form number.
	 * @param int $ts   Time.
	 * @return string
	 */
	private static function sign( $post, $n, $ts ) {
		return substr( wp_hash( 'w87vz-form|' . (int) $post . '|' . (int) $n . '|' . (int) $ts, 'nonce' ), 0, 20 );
	}

	/**
	 * Settings of the nth form on a page, from its published layout.
	 *
	 * @param int $post Page.
	 * @param int $n    Form number, from 1.
	 * @return array|null Attributes, or null when there is no such form.
	 */
	public static function settings( $post, $n ) {
		$p = get_post( $post );
		if ( ! $p || 'publish' !== $p->post_status || ! W87_Viza_Format::is_viza( $p->post_content ) ) {
			return null;
		}
		$nodes = W87_Viza_Elements::clean( W87_Viza_Format::parse( $p->post_content, W87_Viza_Elements::CONTAINERS ) );
		$found = array();
		$walk  = static function ( array $nodes ) use ( &$walk, &$found ) {
			foreach ( $nodes as $node ) {
				if ( isset( $node['type'] ) && 'form' === $node['type'] ) {
					$a = W87_Viza_Elements::atts( 'form', isset( $node['atts'] ) ? (array) $node['atts'] : array() );
					if ( '' === trim( $a['shortcode'] ) ) {
						$found[] = $a;
					} else {
						$found[] = false; // A plugin's form: counted, not ours.
					}
				}
				if ( ! empty( $node['children'] ) ) {
					$walk( (array) $node['children'] );
				}
			}
		};
		$walk( $nodes );
		return isset( $found[ $n - 1 ] ) && is_array( $found[ $n - 1 ] ) ? $found[ $n - 1 ] : null;
	}

	/**
	 * Where a form's messages go: its own address, else the site's.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public static function recipient( array $a ) {
		$to = sanitize_email( $a['to'] );
		return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
	}

	/**
	 * Receive a message.
	 *
	 * @return void
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Signed token below; works on cached pages.
		$post = isset( $_POST['w87vz_post'] ) ? absint( $_POST['w87vz_post'] ) : 0;
		$n    = isset( $_POST['w87vz_n'] ) ? absint( $_POST['w87vz_n'] ) : 0;
		$back = $post ? get_permalink( $post ) : home_url( '/' );
		if ( ! $back ) {
			$back = home_url( '/' );
		}
		$go = static function ( $status ) use ( $back, $post, $n ) {
			$url = add_query_arg(
				array(
					self::QUERY => $status,
					'w87vz_n'   => $n,
				),
				$back
			) . '#w87vz-form-' . $post . '-' . $n;
			wp_safe_redirect( $url, 303 );
			exit;
		};

		$a = $post && $n ? self::settings( $post, $n ) : null;
		if ( null === $a ) {
			$go( 'error' );
		}

		// Bots fill in the hidden field: pretend it worked.
		if ( ! empty( $_POST['w87vz_website'] ) ) {
			$go( 'sent' );
		}

		$token = isset( $_POST['w87vz_token'] ) ? sanitize_text_field( wp_unslash( $_POST['w87vz_token'] ) ) : '';
		$parts = explode( '.', $token, 2 );
		$ts    = (int) $parts[0];
		$now   = time();
		if ( 2 !== count( $parts ) || ! hash_equals( self::sign( $post, $n, $ts ), (string) $parts[1] ) ) {
			$go( 'expired' );
		}
		if ( $now - $ts > self::MAX_AGE ) {
			$go( 'expired' );
		}
		if ( $now - $ts < self::MIN_TIME ) {
			$go( 'sent' ); // Too fast for a person.
		}

		if ( '1' === $a['check'] ) {
			list( $x, $y ) = self::sum( $ts );
			$answer        = isset( $_POST['w87vz_check'] ) ? (int) preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['w87vz_check'] ) ) : -1;
			if ( $answer !== $x + $y ) {
				$go( 'check' );
			}
		}

		$who  = 'w87vz_rate_' . substr( wp_hash( self::ip() ), 0, 16 );
		$sent = (int) get_transient( $who );
		if ( $sent >= self::LIMIT ) {
			$go( 'slow' );
		}

		$one     = static function ( $key, $max ) {
			$v = isset( $_POST[ 'w87vz_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'w87vz_' . $key ] ) ) : '';
			return mb_substr( str_replace( array( "\r", "\n" ), ' ', $v ), 0, $max );
		};
		$name    = $one( 'name', 120 );
		$email   = sanitize_email( $one( 'email', 200 ) );
		$phone   = '1' === $a['phone'] ? $one( 'phone', 60 ) : '';
		$company = '1' === $a['company'] ? $one( 'company', 160 ) : '';
		$message = isset( $_POST['w87vz_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['w87vz_message'] ) ) : '';
		$message = mb_substr( $message, 0, 5000 );
		// phpcs:enable

		if ( '' === $name || ! is_email( $email ) || '' === trim( $message ) ) {
			$go( 'invalid' );
		}

		set_transient( $who, $sent + 1, self::WINDOW );

		$page = get_the_title( $post );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$rows = array(
			__( 'Name', 'w87-viza' )    => $name,
			__( 'Email', 'w87-viza' )   => $email,
			__( 'Phone', 'w87-viza' )   => $phone,
			__( 'Company', 'w87-viza' ) => $company,
		);
		$body = '';
		foreach ( $rows as $label => $value ) {
			if ( '' !== $value ) {
				$body .= $label . ': ' . $value . "\n";
			}
		}
		$body .= "\n" . $message . "\n\n--\n";
		/* translators: 1: page title, 2: page address. */
		$body .= sprintf( __( 'Sent from the %1$s page: %2$s', 'w87-viza' ), $page, get_permalink( $post ) ) . "\n";

		$subject = trim( $a['subject'] );
		$subject = '' !== $subject ? $subject : __( 'New message from your website', 'w87-viza' );
		$subject = str_replace( array( "\r", "\n" ), ' ', $subject . ' — ' . $name . ' (' . $site . ')' );

		// Keep a copy first, so a mail failure loses nothing.
		$saved = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'private',
				/* translators: 1: sender name, 2: page title. */
				'post_title'   => sprintf( __( '%1$s via %2$s', 'w87-viza' ), $name, $page ),
				'post_content' => $body,
			),
			true
		);
		if ( ! is_wp_error( $saved ) ) {
			update_post_meta( $saved, '_w87vz_email', $email );
			update_post_meta( $saved, '_w87vz_page', $post );
		}

		$headers = array( 'Reply-To: ' . str_replace( array( '<', '>', ',', '"' ), '', $name ) . ' <' . $email . '>' );
		$mailed  = wp_mail( self::recipient( $a ), $subject, $body, $headers );
		if ( ! is_wp_error( $saved ) ) {
			update_post_meta( $saved, '_w87vz_mailed', $mailed ? '1' : '0' );
		}

		if ( ! $mailed && is_wp_error( $saved ) ) {
			$go( 'error' );
		}
		$go( 'sent' );
	}

	/**
	 * Visitor address, for the rate limit only (hashed, never stored).
	 *
	 * @return string
	 */
	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}
}
