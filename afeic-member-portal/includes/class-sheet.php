<?php
defined( 'ABSPATH' ) || exit;

/** Two-way link with the Google Sheet. The sheet always calls the website, with a signed request. */
class AFEIC_MP_Sheet {

	public static function init() {
		add_action(
			'rest_api_init',
			function () {
				foreach ( array( 'pull', 'decide' ) as $method ) {
					register_rest_route(
						'afeic/v1',
						'/sheet/' . $method,
						array(
							'methods'             => 'POST',
							'callback'            => array( __CLASS__, $method ),
							'permission_callback' => array( __CLASS__, 'allowed' ),
						)
					);
				}
			}
		);
	}

	public static function key( $renew = false ) {
		$key = get_option( 'afeic_mp_sheet_key' );
		if ( ! $key || $renew ) {
			$key = bin2hex( random_bytes( 32 ) );
			update_option( 'afeic_mp_sheet_key', $key, false );
		}
		return $key;
	}

	public static function allowed( WP_REST_Request $r ) {
		$time = (string) $r->get_header( 'x_afeic_time' );
		$sign = (string) $r->get_header( 'x_afeic_sign' );
		$want = hash_hmac( 'sha256', $time . '.' . $r->get_route() . '.' . $r->get_body(), self::key() );
		if ( abs( time() - (int) $time ) > 600 || ! hash_equals( $want, $sign ) ) {
			return new WP_Error( 'afeic_sheet_key', 'The sheet key is not correct. Copy the script again from the AFEIC Members > Google Sheet page.', array( 'status' => 401 ) );
		}
		return true;
	}

	public static function row( $row ) {
		$new = 'unpaid' === $row->fee_status;
		return array(
			'id'          => (int) $row->id,
			'application' => AFEIC_MP_Members::application_no( $row ),
			'status'      => ucfirst( $row->status ),
			'fee'         => $new ? 'New payment' : 'Says already paid',
			'check'       => implode( '. ', array_merge( array_map( fn( $w ) => 'WARNING: ' . $w, AFEIC_MP_Members::warnings( $row ) ), array( AFEIC_MP_Members::what_to_check( $row ) ) ) ),
			'name'        => $row->full_name,
			'company'     => $row->company,
			'city'        => $row->city,
			'mobile'      => AFEIC_MP_Settings::pretty_mobile( $row->mobile ),
			'email'       => $row->email,
			'amount'      => $new ? $row->paid_amount : '',
			'paidOn'      => $new ? (string) $row->paid_on : '',
			'txn'         => $new ? $row->txn_id : '',
			'payer'       => $new ? $row->payer : '',
			'details'     => AFEIC_MP_Review::url( $row ),
			'whatsapp'    => AFEIC_MP_Members::whatsapp_url( $row ),
			'membership'  => 'approved' === $row->status ? (string) $row->membership_id : '',
			'reason'      => $row->reason,
			'submitted'   => AFEIC_MP_Settings::date( $row->created_at ),
			'decided'     => AFEIC_MP_Settings::date( $row->decided_at ),
			'decidedBy'   => 'pending' === $row->status ? '' : $row->decided_by,
		);
	}

	/** Rows changed since the revision the sheet already has. */
	public static function pull( WP_REST_Request $r ) {
		global $wpdb;
		$since = max( 0, (int) $r['since'] );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . AFEIC_MP_Members::table() . ' WHERE rev > %d ORDER BY rev LIMIT 200', $since ) );
		update_option( 'afeic_mp_sheet_seen', time(), false );
		return array(
			'rev'    => $rows ? (int) end( $rows )->rev : $since,
			'more'   => 200 === count( $rows ),
			'rows'   => array_map( array( __CLASS__, 'row' ), $rows ),
			'counts' => AFEIC_MP_Members::counts(),
		);
	}

	public static function decide( WP_REST_Request $r ) {
		$map    = array( 'Approve' => 'approved', 'Reject' => 'rejected', 'Back to pending' => 'pending' );
		$status = $map[ (string) $r['decision'] ] ?? '';
		$who    = sanitize_text_field( (string) $r['by'] );
		$row    = AFEIC_MP_Members::decide( (int) $r['id'], $status, sanitize_text_field( (string) $r['reason'] ), $who ? $who : 'Google Sheet', 'sheet' );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		return array( 'row' => self::row( $row ), 'counts' => AFEIC_MP_Members::counts() );
	}

	/** The Apps Script with this site's address and key filled in. */
	public static function script() {
		return strtr(
			file_get_contents( AFEIC_MP_DIR . 'templates/google-sheet.gs' ),
			array(
				'{{API}}' => rest_url( 'afeic/v1/sheet/' ),
				'{{KEY}}' => self::key(),
			)
		);
	}
}
