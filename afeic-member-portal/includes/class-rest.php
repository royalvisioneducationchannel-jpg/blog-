<?php
defined( 'ABSPATH' ) || exit;

/** Public API used by the portal page. No login, so every route checks a token, ticket or limit itself. */
class AFEIC_MP_Rest {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'no_cache' ), 10, 3 );
	}

	public static function routes() {
		$post = array(
			'ticket'   => 'ticket',
			'register' => 'register',
			'card'     => 'card',
			'resubmit' => 'resubmit',
			'verify'   => 'verify',
		);
		foreach ( $post as $path => $method ) {
			register_rest_route(
				'afeic/v1',
				'/' . $path,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, $method ),
					'permission_callback' => '__return_true',
				)
			);
		}
		register_rest_route(
			'afeic/v1',
			'/file',
			array(
				'methods'             => 'GET',
				'callback'            => array( 'AFEIC_MP_Files', 'serve' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function no_cache( $response, $server, $request ) {
		if ( str_starts_with( $request->get_route(), '/afeic/v1/' ) && $response instanceof WP_HTTP_Response ) {
			$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
			$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		}
		return $response;
	}

	/** One text value from a request. Lists and objects count as empty. */
	private static function str( WP_REST_Request $r, $key ) {
		return is_scalar( $r[ $key ] ) ? (string) $r[ $key ] : '';
	}

	private static function limit( $what, $max, $seconds ) {
		$key  = 'afeic_l_' . $what . '_' . substr( AFEIC_MP_Settings::sign( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 20 );
		$hits = (int) get_transient( $key );
		if ( $hits >= $max ) {
			return new WP_Error( 'afeic_limit', 'Too many tries from this connection. Please wait a few minutes.', array( 'status' => 429 ) );
		}
		set_transient( $key, $hits + 1, $seconds );
		return null;
	}

	/** Proves the form was opened in a browser first. Works on cached pages, unlike a nonce. */
	public static function ticket() {
		$time = time();
		return array(
			'ticket'   => $time . '.' . AFEIC_MP_Settings::sign( "ticket|$time" ),
			'open'     => (bool) AFEIC_MP_Settings::get( 'open' ),
			'fee'      => (string) AFEIC_MP_Settings::get( 'fee' ),
			'accounts' => (string) AFEIC_MP_Settings::get( 'accounts' ),
		);
	}

	private static function ticket_ok( $ticket ) {
		list( $time, $sign ) = array_pad( explode( '.', (string) $ticket, 2 ), 2, '' );
		$age                 = time() - (int) $time;
		return hash_equals( AFEIC_MP_Settings::sign( 'ticket|' . (int) $time ), $sign ) && $age >= 3 && $age < DAY_IN_SECONDS;
	}

	private static function text( WP_REST_Request $r, $key, $label, $min, $max ) {
		$value = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( self::str( $r, $key ) ) ) );
		if ( mb_strlen( $value ) < $min ) {
			return new WP_Error( 'afeic_field', "Please enter $label.", array( 'status' => 400, 'field' => $key ) );
		}
		if ( mb_strlen( $value ) > $max ) {
			return new WP_Error( 'afeic_field', ucfirst( $label ) . " can be up to $max characters.", array( 'status' => 400, 'field' => $key ) );
		}
		return $value;
	}

	/** Checks the payment fields without storing the receipt. */
	private static function payment( WP_REST_Request $r ) {
		$out = array();
		foreach ( array(
			'txn_id' => array( 'the transaction ID', 4, 80 ),
			'payer'  => array( 'the name on the sending account', 2, 120 ),
		) as $key => $rule ) {
			$out[ $key ] = self::text( $r, $key, ...$rule );
			if ( is_wp_error( $out[ $key ] ) ) {
				return $out[ $key ];
			}
		}
		$amount = preg_replace( '/[^\d.]/', '', self::str( $r, 'paid_amount' ) );
		if ( ! is_numeric( $amount ) || $amount <= 0 || strlen( $amount ) > 12 ) {
			return new WP_Error( 'afeic_field', 'Please enter the amount you paid.', array( 'status' => 400, 'field' => 'paid_amount' ) );
		}
		$date  = DateTime::createFromFormat( '!Y-m-d', self::str( $r, 'paid_on' ) );
		$limit = time() + DAY_IN_SECONDS;
		if ( ! $date || $date->format( 'Y-m-d' ) !== self::str( $r, 'paid_on' ) || $date->getTimestamp() > $limit || $date->format( 'Y' ) < 2015 ) {
			return new WP_Error( 'afeic_field', 'Please enter the date you paid.', array( 'status' => 400, 'field' => 'paid_on' ) );
		}
		$out['txn_key']     = mb_substr( strtoupper( preg_replace( '/[^a-z0-9]/i', '', $out['txn_id'] ) ), 0, 80 );
		$out['paid_amount'] = $amount;
		$out['paid_on']     = $date->format( 'Y-m-d' );
		return $out;
	}

	/** The member fields, shared with the admin edit form. */
	public static function details( WP_REST_Request $r, $need_email = true ) {
		$data = array();
		foreach ( array(
			'full_name' => array( 'your full name', 3, 80 ),
			'company'   => array( 'your company name', 2, 100 ),
			'city'      => array( 'your city', 2, 50 ),
		) as $key => $rule ) {
			$data[ $key ] = self::text( $r, $key, ...$rule );
			if ( is_wp_error( $data[ $key ] ) ) {
				return $data[ $key ];
			}
			// These are repeated in emails, so web addresses are not allowed.
			if ( preg_match( '~://|www\.~i', $data[ $key ] ) ) {
				return new WP_Error( 'afeic_field', 'Please remove the web address.', array( 'status' => 400, 'field' => $key ) );
			}
		}
		$data['mobile'] = AFEIC_MP_Settings::normalize_mobile( self::str( $r, 'mobile' ) );
		if ( ! $data['mobile'] ) {
			return new WP_Error( 'afeic_field', 'Please enter a correct mobile number, like +92 300 1234567. Pakistan numbers have 10 digits after +92.', array( 'status' => 400, 'field' => 'mobile' ) );
		}
		$data['email'] = sanitize_email( trim( self::str( $r, 'email' ) ) );
		if ( ! $need_email && '' === trim( self::str( $r, 'email' ) ) ) {
			$data['email'] = '';
			return $data;
		}
		if ( ! is_email( $data['email'] ) || strlen( $data['email'] ) > 190 ) {
			return new WP_Error( 'afeic_field', 'Please enter a correct email address, like name@example.com.', array( 'status' => 400, 'field' => 'email' ) );
		}
		return $data;
	}

	public static function register( WP_REST_Request $r ) {
		if ( ! AFEIC_MP_Settings::get( 'open' ) ) {
			return new WP_Error( 'afeic_closed', 'Registration is closed at the moment.', array( 'status' => 403 ) );
		}
		if ( '' !== self::str( $r, 'website' ) || ! self::ticket_ok( self::str( $r, 'ticket' ) ) ) {
			return new WP_Error( 'afeic_ticket', 'Please reload the page and send the form again.', array( 'status' => 400 ) );
		}
		// The same form sent again after a dropped connection gets the application it already made.
		global $wpdb;
		$once = self::str( $r, 'once' );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $once ) ) {
			return self::save( $r );
		}
		$lock = 'afeic_' . $once;
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 25)', $lock ) ) ) {
			return new WP_Error( 'afeic_busy', 'Your application is still being saved. Please try again in a moment.', array( 'status' => 503 ) );
		}
		try {
			$row = AFEIC_MP_Members::get( (int) get_transient( $lock ) );
			if ( $row ) {
				return self::saved( $row );
			}
			$reply = self::save( $r );
			if ( is_array( $reply ) ) {
				set_transient( $lock, (int) $reply['token'], DAY_IN_SECONDS );
			}
			return $reply;
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function saved( $row ) {
		return array(
			'token' => AFEIC_MP_Members::token( $row ),
			'card'  => self::own( $row ),
		);
	}

	private static function save( WP_REST_Request $r ) {
		$limited = self::limit( 'register', 40, HOUR_IN_SECONDS );
		if ( $limited ) {
			return $limited;
		}
		$data = self::details( $r );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$data['fee_status'] = self::str( $r, 'fee_status' );
		if ( 'paid' === $data['fee_status'] ) {
			if ( '1' !== self::str( $r, 'declare' ) ) {
				return new WP_Error( 'afeic_field', 'Please tick the declaration.', array( 'status' => 400, 'field' => 'declare' ) );
			}
			$data['statement'] = AFEIC_MP_STATEMENT;
		} elseif ( 'unpaid' === $data['fee_status'] ) {
			$payment = self::payment( $r );
			if ( is_wp_error( $payment ) ) {
				return $payment;
			}
			$data += $payment;
		} else {
			return new WP_Error( 'afeic_field', 'Please choose Yes or No for the membership fee.', array( 'status' => 400, 'field' => 'fee_status' ) );
		}

		$files = $r->get_file_params();
		$want  = array( 'photo' => 'photo', 'logo' => 'company logo' );
		if ( 'unpaid' === $data['fee_status'] ) {
			$want['receipt'] = 'payment screenshot';
		}
		$stored = array();
		$error  = null;
		foreach ( $want as $kind => $label ) {
			$name = AFEIC_MP_Files::store( $files[ $kind ] ?? array(), $kind, $label );
			if ( is_wp_error( $name ) ) {
				$error = $name;
				break;
			}
			$stored[ $kind ] = $name;
		}
		$row = $error ? $error : AFEIC_MP_Members::create( $data + $stored );
		if ( is_wp_error( $row ) ) {
			array_map( array( 'AFEIC_MP_Files', 'delete' ), $stored );
			return $row;
		}
		return self::saved( $row );
	}

	/** Card data plus the button that tells the office about a waiting application. */
	private static function own( $row ) {
		$data   = AFEIC_MP_Members::card_data( $row );
		$office = AFEIC_MP_Settings::normalize_mobile( AFEIC_MP_Settings::get( 'whatsapp' ) );
		if ( $office ) {
			$no                 = AFEIC_MP_Members::application_no( $row );
			$data['officeChat'] = 'https://wa.me/' . $office . '?text=' . rawurlencode( "Assalam o Alaikum, I have sent my AFEIC membership application $no. Name: {$row->full_name}, {$row->company}." );
		}
		return $data;
	}

	public static function card( WP_REST_Request $r ) {
		$limited = self::limit( 'card', 200, 10 * MINUTE_IN_SECONDS );
		if ( $limited ) {
			return $limited;
		}
		$row = AFEIC_MP_Members::by_token( self::str( $r, 'token' ) );
		return $row ? self::own( $row ) : new WP_Error( 'afeic_missing', 'This card link is not correct. Please copy the full link again.', array( 'status' => 404 ) );
	}

	public static function resubmit( WP_REST_Request $r ) {
		$limited = self::limit( 'register', 40, HOUR_IN_SECONDS );
		if ( $limited ) {
			return $limited;
		}
		$row = AFEIC_MP_Members::by_token( self::str( $r, 'token' ) );
		if ( ! $row ) {
			return new WP_Error( 'afeic_missing', 'This card link is not correct.', array( 'status' => 404 ) );
		}
		if ( 'rejected' !== $row->status ) {
			return new WP_Error( 'afeic_state', 'This application is already being checked.', array( 'status' => 409 ) );
		}
		$payment = self::payment( $r );
		if ( is_wp_error( $payment ) ) {
			return $payment;
		}
		$name = AFEIC_MP_Files::store( $r->get_file_params()['receipt'] ?? array(), 'receipt', 'payment screenshot' );
		if ( is_wp_error( $name ) ) {
			return $name;
		}
		$new = AFEIC_MP_Members::resubmit( $row, $payment + array( 'receipt' => $name ) );
		if ( is_wp_error( $new ) ) {
			AFEIC_MP_Files::delete( $name );
			return $new;
		}
		return self::own( $new );
	}

	/** Public check of a membership ID. Never returns the mobile number or payment. The photo needs the code from the card. */
	public static function verify( WP_REST_Request $r ) {
		global $wpdb;
		$limited = self::limit( 'verify', 60, 10 * MINUTE_IN_SECONDS );
		if ( $limited ) {
			return $limited;
		}
		$id = strtoupper( preg_replace( '/\s+/', '', self::str( $r, 'id' ) ) );
		if ( preg_match( '/^\d{1,6}$/', $id ) ) {
			$id = sprintf( 'AFEIC-%06d', $id );
		}
		if ( ! preg_match( AFEIC_MP_Members::ID_FORMAT, $id ) ) {
			return new WP_Error( 'afeic_format', 'Enter the full ID, like AFEIC-000251.', array( 'status' => 400 ) );
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . AFEIC_MP_Members::table() . " WHERE membership_id = %s AND status = 'approved'", $id ) );
		if ( ! $row ) {
			return array( 'found' => false, 'id' => $id );
		}
		return array(
			'found'   => true,
			'id'      => $id,
			'name'    => $row->full_name,
			'company' => $row->company,
			'city'    => $row->city,
			'since'   => AFEIC_MP_Settings::date( $row->approved_at, 'd M Y' ),
			'photo'   => hash_equals( AFEIC_MP_Members::scan_code( $row ), self::str( $r, 'c' ) ) ? AFEIC_MP_Files::url( $row, 'photo' ) : '',
		);
	}
}
