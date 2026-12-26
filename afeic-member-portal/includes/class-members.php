<?php
defined( 'ABSPATH' ) || exit;

/** Applications, membership IDs and decisions. Every change goes through here. */
class AFEIC_MP_Members {

	const ID_FORMAT = '/^AFEIC-(\d{4}-)?\d{3,8}$/';

	public static function table() {
		return $GLOBALS['wpdb']->prefix . 'afeic_members';
	}

	public static function log_table() {
		return $GLOBALS['wpdb']->prefix . 'afeic_member_log';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  nonce varchar(32) NOT NULL,
  membership_id varchar(20) DEFAULT NULL,
  full_name varchar(120) NOT NULL,
  company varchar(160) NOT NULL,
  city varchar(80) NOT NULL,
  mobile varchar(20) NOT NULL,
  email varchar(190) NOT NULL DEFAULT '',
  fee_status varchar(10) NOT NULL,
  statement varchar(191) NOT NULL DEFAULT '',
  txn_id varchar(80) NOT NULL DEFAULT '',
  txn_key varchar(80) NOT NULL DEFAULT '',
  paid_amount varchar(20) NOT NULL DEFAULT '',
  paid_on date DEFAULT NULL,
  payer varchar(120) NOT NULL DEFAULT '',
  photo varchar(80) NOT NULL DEFAULT '',
  logo varchar(80) NOT NULL DEFAULT '',
  receipt varchar(80) NOT NULL DEFAULT '',
  status varchar(10) NOT NULL DEFAULT 'pending',
  reason varchar(500) NOT NULL DEFAULT '',
  decided_by varchar(120) NOT NULL DEFAULT '',
  decided_via varchar(20) NOT NULL DEFAULT '',
  decided_at datetime DEFAULT NULL,
  approved_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  rev bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY membership_id (membership_id),
  KEY status (status),
  KEY rev (rev),
  KEY mobile (mobile),
  KEY txn_key (txn_key)
) $charset;"
		);
		dbDelta(
			'CREATE TABLE ' . self::log_table() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  member_id bigint(20) unsigned NOT NULL,
  action varchar(30) NOT NULL,
  note varchar(500) NOT NULL DEFAULT '',
  who varchar(120) NOT NULL DEFAULT '',
  via varchar(20) NOT NULL DEFAULT '',
  at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY member_id (member_id)
) $charset;"
		);
		AFEIC_MP_Settings::secret();
		AFEIC_MP_Files::dir();
		// Settings saved before the office contacts were known get them once.
		$saved = get_option( AFEIC_MP_Settings::OPTION );
		if ( is_array( $saved ) && 2 > (int) get_option( 'afeic_mp_contacts' ) ) {
			update_option( AFEIC_MP_Settings::OPTION, array_filter( $saved, fn( $v, $k ) => ! in_array( $k, array( 'whatsapp', 'fee', 'accounts' ), true ) || '' !== trim( (string) $v ), ARRAY_FILTER_USE_BOTH ) );
		}
		update_option( 'afeic_mp_contacts', 2, false );
		update_option( 'afeic_mp_db', AFEIC_MP_VERSION );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	public static function application_no( $row ) {
		return sprintf( 'APP-%04d', $row->id );
	}

	/* ---------- Private member link ---------- */

	public static function token( $row ) {
		return $row->id . '-' . substr( AFEIC_MP_Settings::sign( "card|{$row->id}|{$row->nonce}" ), 0, 40 );
	}

	public static function by_token( $token ) {
		if ( ! preg_match( '/^(\d{1,18})-[a-f0-9]{40}$/', (string) $token, $m ) ) {
			return null;
		}
		$row = self::get( $m[1] );
		return $row && hash_equals( self::token( $row ), $token ) ? $row : null;
	}

	/** The token sits after # so it never reaches server logs or other websites. */
	public static function card_url( $row ) {
		return AFEIC_MP_Settings::portal_url() . '#card=' . self::token( $row );
	}

	public static function verify_url( $row ) {
		return $row->membership_id ? add_query_arg( array( 'verify' => $row->membership_id, 'c' => self::scan_code( $row ) ), AFEIC_MP_Settings::portal_url() ) : '';
	}

	/** Only the code on the card carries this. It lets the scan show the photo, which typing an ID does not. */
	public static function scan_code( $row ) {
		return substr( AFEIC_MP_Settings::sign( "scan|{$row->id}|{$row->nonce}" ), 0, 12 );
	}

	/* ---------- Writing ---------- */

	/** Writes one history line. */
	public static function log( $id, $action, $note = '', $who = '', $via = '' ) {
		global $wpdb;
		$wpdb->insert(
			self::log_table(),
			array(
				'member_id' => $id,
				'action'    => $action,
				'note'      => mb_substr( $note, 0, 500 ),
				'who'       => mb_substr( $who, 0, 120 ),
				'via'       => $via,
				'at'        => current_time( 'mysql', true ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/** Records a change. The history line's id is also the revision number the sheet syncs by. */
	private static function touch( $id, ...$line ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'rev' => self::log( $id, ...$line ) ), array( 'id' => $id ) );
	}

	/** @param string $by Name of the office user when the office adds the member. */
	public static function create( array $data, $by = '' ) {
		global $wpdb;
		$data['nonce']      = bin2hex( random_bytes( 16 ) );
		$data['created_at'] = current_time( 'mysql', true );
		$data['status']     = 'pending';
		if ( ! $wpdb->insert( self::table(), $data ) ) {
			return new WP_Error( 'afeic_db', 'We could not save your registration. Please try again.', array( 'status' => 500 ) );
		}
		$id = (int) $wpdb->insert_id;
		if ( $by ) {
			self::touch( $id, 'added', self::fee_label( (object) $data ), $by, 'admin' );
			return self::get( $id );
		}
		self::touch( $id, 'submitted', 'paid' === $data['fee_status'] ? 'Says the fee is already paid' : 'Sent a new payment', $data['full_name'], 'portal' );
		$row = self::get( $id );
		AFEIC_MP_Mail::notify( $row, 'submitted' );
		return $row;
	}

	/** A rejected member sends payment proof again. */
	public static function resubmit( $row, array $payment ) {
		global $wpdb;
		$changed = $wpdb->update(
			self::table(),
			$payment + array(
				'fee_status'  => 'unpaid',
				'statement'   => '',
				'status'      => 'pending',
				'reason'      => '',
				'decided_by'  => '',
				'decided_via' => '',
				'decided_at'  => null,
			),
			array(
				'id'     => $row->id,
				'status' => 'rejected',
			)
		);
		if ( ! $changed ) {
			return new WP_Error( 'afeic_state', 'This application is already being checked.', array( 'status' => 409 ) );
		}
		AFEIC_MP_Files::delete( $row->receipt );
		self::touch( $row->id, 'resubmitted', 'Sent payment details again', $row->full_name, 'portal' );
		$row = self::get( $row->id );
		AFEIC_MP_Mail::notify( $row, 'resubmitted' );
		return $row;
	}

	public static function edit( $row, array $data, $who ) {
		global $wpdb;
		$wpdb->update( self::table(), $data, array( 'id' => $row->id ) );
		self::touch( $row->id, 'edited', 'Member details corrected', $who, 'admin' );
		return self::get( $row->id );
	}

	/**
	 * Approve, reject or return to pending. Used by both the admin panel and the sheet.
	 *
	 * @return object|WP_Error Updated row.
	 */
	public static function decide( $id, $status, $reason, $who, $via ) {
		$before = self::get( $id );
		$row    = self::save_decision( $id, $status, $reason, $who, $via );
		// Sent after the lock is released, and only when something really changed.
		if ( ! is_wp_error( $row ) && $before && $row->rev !== $before->rev ) {
			AFEIC_MP_Mail::notify( $row, $row->status );
		}
		return $row;
	}

	private static function save_decision( $id, $status, $reason, $who, $via ) {
		global $wpdb;
		if ( ! in_array( $status, array( 'approved', 'rejected', 'pending' ), true ) ) {
			return new WP_Error( 'afeic_decision', 'Unknown decision.', array( 'status' => 400 ) );
		}
		$reason = trim( mb_substr( (string) $reason, 0, 500 ) );
		if ( 'rejected' === $status && '' === $reason ) {
			return new WP_Error( 'afeic_reason', 'Write a reason first. The member will see it.', array( 'status' => 400 ) );
		}
		// One decision at a time, so two people can never create the same membership ID.
		$lock = $wpdb->prefix . 'afeic_decide';
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ) ) {
			return new WP_Error( 'afeic_busy', 'Another approval is being saved. Try again in a moment.', array( 'status' => 503 ) );
		}
		try {
			$row = self::get( $id );
			if ( ! $row ) {
				return new WP_Error( 'afeic_missing', 'This application no longer exists.', array( 'status' => 404 ) );
			}
			if ( $row->status === $status && 'rejected' !== $status ) {
				return $row;
			}
			$now  = current_time( 'mysql', true );
			$data = array(
				'status'      => $status,
				'reason'      => 'rejected' === $status ? $reason : '',
				'decided_by'  => mb_substr( $who, 0, 120 ),
				'decided_via' => $via,
				'decided_at'  => 'pending' === $status ? null : $now,
			);
			if ( 'approved' === $status ) {
				$data['approved_at'] = $now;
				if ( 'due' === $row->fee_status ) {
					$data['fee_status'] = 'office';
					$data['statement']  = 'The office confirmed the fee when approving.';
				}
				if ( ! $row->membership_id ) {
					$data['membership_id'] = self::take_membership_id();
				}
			}
			if ( false === $wpdb->update( self::table(), $data, array( 'id' => $row->id ) ) ) {
				return new WP_Error( 'afeic_db', 'The decision could not be saved. Try again.', array( 'status' => 500 ) );
			}
			self::touch( $row->id, $status, $reason, $who, $via );
			return self::get( $row->id );
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	/** The counter is kept, so a deleted member's ID is never given to someone else. */
	private static function take_membership_id() {
		global $wpdb;
		$id = self::next_id();
		while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE membership_id = %s', $id ) ) ) {
			$id = self::after( $id );
		}
		update_option( 'afeic_mp_next_id', self::after( $id ), false );
		return $id;
	}

	/** The ID the next approved member gets. The office can change it in Settings. */
	public static function next_id() {
		wp_cache_delete( 'afeic_mp_next_id', 'options' );
		return (string) get_option( 'afeic_mp_next_id', 'AFEIC-000251' );
	}

	private static function after( $id ) {
		preg_match( '/^(.*?)(\d+)$/', $id, $m );
		return $m[1] . str_pad( (string) ( (int) $m[2] + 1 ), strlen( $m[2] ), '0', STR_PAD_LEFT );
	}

	public static function delete( $row ) {
		global $wpdb;
		foreach ( array( 'photo', 'logo', 'receipt' ) as $kind ) {
			AFEIC_MP_Files::delete( $row->$kind );
		}
		$wpdb->delete( self::log_table(), array( 'member_id' => $row->id ) );
		$wpdb->delete( self::table(), array( 'id' => $row->id ) );
	}

	/* ---------- Reading ---------- */

	/** Things the person checking should notice. */
	public static function warnings( $row ) {
		global $wpdb;
		$out = array();
		if ( $row->txn_key ) {
			$other = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE txn_key = %s AND id <> %d LIMIT 1', $row->txn_key, $row->id ) );
			if ( $other ) {
				$out[] = sprintf( 'Same transaction ID as APP-%04d', $other );
			}
		}
		$other = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE mobile = %s AND id <> %d LIMIT 1', $row->mobile, $row->id ) );
		if ( $other ) {
			$out[] = sprintf( 'Same mobile number as APP-%04d', $other );
		}
		$fee = (float) preg_replace( '/[^\d.]/', '', (string) AFEIC_MP_Settings::get( 'fee' ) );
		if ( 'unpaid' === $row->fee_status && $fee > 0 && (float) $row->paid_amount < $fee ) {
			$out[] = 'Amount is less than the fee';
		}
		return $out;
	}

	public static function fee_label( $row ) {
		$labels = array(
			'unpaid' => 'New payment',
			'office' => 'Paid to the office',
			'due'    => 'Not paid yet',
		);
		return $labels[ $row->fee_status ] ?? 'Says already paid';
	}

	public static function what_to_check( $row ) {
		if ( 'due' === $row->fee_status ) {
			return 'Added by the office. Approve when the fee has arrived.';
		}
		if ( 'office' === $row->fee_status ) {
			return 'The office has confirmed this fee.';
		}
		return 'paid' === $row->fee_status
			? 'Find this name or mobile number in your paid members record.'
			: 'Find this amount and transaction ID in the bank or wallet account.';
	}

	public static function counts() {
		global $wpdb;
		$out = array( 'pending' => 0, 'approved' => 0, 'rejected' => 0 );
		foreach ( $wpdb->get_results( 'SELECT status, COUNT(*) n FROM ' . self::table() . ' GROUP BY status' ) as $r ) {
			$out[ $r->status ] = (int) $r->n;
		}
		return $out;
	}

	public static function history( $row ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::log_table() . ' WHERE member_id = %d ORDER BY id DESC LIMIT 50', $row->id ) );
	}

	/** What the card and the member's own page may show. */
	public static function card_data( $row ) {
		$ok = 'approved' === $row->status;
		return array(
			'status'        => $row->status,
			'reason'        => $row->reason,
			'applicationId' => self::application_no( $row ),
			'membershipId'  => $ok ? $row->membership_id : '',
			'name'          => $row->full_name,
			'company'       => $row->company,
			'city'          => $row->city,
			'mobile'        => AFEIC_MP_Settings::get( 'show_mobile' ) ? AFEIC_MP_Settings::pretty_mobile( $row->mobile ) : '',
			'photo'         => AFEIC_MP_Files::url( $row, 'photo' ),
			'logo'          => AFEIC_MP_Files::url( $row, 'logo' ),
			'verifyUrl'     => $ok ? self::verify_url( $row ) : '',
			'cardUrl'       => self::card_url( $row ),
		);
	}

	/** WhatsApp message to the member about the decision. */
	public static function whatsapp_url( $row ) {
		if ( 'approved' === $row->status ) {
			$text = "Assalam o Alaikum {$row->full_name}, your AFEIC Pakistan membership is approved. Your Membership ID is {$row->membership_id}. Open your card here: " . self::card_url( $row );
		} elseif ( 'rejected' === $row->status ) {
			$text = "Assalam o Alaikum {$row->full_name}, we could not approve your AFEIC Pakistan application yet. Reason: {$row->reason}. You can send your payment details again here: " . self::card_url( $row );
		} else {
			$text = "Assalam o Alaikum {$row->full_name}, we have received your AFEIC Pakistan application " . self::application_no( $row ) . '.';
		}
		return 'https://wa.me/' . $row->mobile . '?text=' . rawurlencode( $text );
	}
}
