<?php
defined( 'ABSPATH' ) || exit;

/** Emails to the member and to the AFEIC office. */
class AFEIC_MP_Mail {

	public static function office() {
		return sanitize_email( AFEIC_MP_Settings::get( 'office_email' ) );
	}

	/** Called after an application is saved, sent again or decided. */
	public static function notify( $row, $event ) {
		$no   = AFEIC_MP_Members::application_no( $row );
		$card = AFEIC_MP_Members::card_url( $row );

		if ( in_array( $event, array( 'submitted', 'resubmitted' ), true ) && self::office() ) {
			$new = 'unpaid' === $row->fee_status;
			self::send(
				$row,
				self::office(),
				( 'submitted' === $event ? 'New application ' : 'Payment sent again: ' ) . $no . ', ' . $row->full_name,
				'New application to check',
				array( AFEIC_MP_Members::what_to_check( $row ) . ' Then approve or reject it in the Google Sheet or in AFEIC Members.' ),
				array_filter(
					array(
						'Application ID' => $no,
						'Full name'      => $row->full_name,
						'Company'        => $row->company,
						'City'           => $row->city,
						'Mobile'         => AFEIC_MP_Settings::pretty_mobile( $row->mobile ),
						'Email'          => $row->email,
						'Fee'            => $new ? 'New payment' : 'Says already paid',
						'Amount'         => $new ? 'Rs. ' . $row->paid_amount : '',
						'Transaction ID' => $new ? $row->txn_id : '',
						'Sent by'        => $new ? $row->payer : '',
					)
				),
				'Open the application',
				admin_url( 'admin.php?page=afeic-members&id=' . $row->id ),
				'office'
			);
		}

		if ( ! $row->email ) {
			return null;
		}
		$hello = 'Assalam o Alaikum ' . $row->full_name . ',';
		switch ( $event ) {
			case 'submitted':
			case 'resubmitted':
			case 'received':
				return self::send(
					$row,
					$row->email,
					"We have received your AFEIC application $no",
					'Application received',
					array( $hello, 'Thank you for applying to AFEIC Pakistan. The office will now check your membership fee. We will email you when your card is ready.' ),
					array( 'Application ID' => $no, 'Company' => $row->company ),
					'See my application',
					$card
				);
			case 'approved':
				return self::send(
					$row,
					$row->email,
					'Welcome to AFEIC Pakistan, ' . $row->full_name,
					'Welcome to AFEIC Pakistan',
					array( $hello, 'Your membership is approved. You are now a verified member of the Association of Foreign Education Industry Consultants.', 'Your digital member card is ready. Open it to download it or share it on WhatsApp, Facebook and LinkedIn.' ),
					array( 'Membership ID' => $row->membership_id, 'Company' => $row->company, 'City' => $row->city ),
					'Open my member card',
					$card
				);
			case 'rejected':
				return self::send(
					$row,
					$row->email,
					"Your AFEIC application $no needs a correction",
					'Your application needs a correction',
					array( $hello, 'We could not approve your application yet. Please read the reason below, then open your application and send your payment details again.' ),
					array( 'Application ID' => $no, 'Reason' => $row->reason ),
					'Correct my application',
					$card
				);
		}
		return null;
	}

	public static function test() {
		return self::mail( self::office(), 'Test email from the AFEIC member portal', self::html( 'Email is working', array( 'This is a test from the AFEIC member portal. Members receive their emails from this same address.' ) ) );
	}

	private static function send( $row, $to, $subject, $title, array $text, array $facts, $button, $url, $who = 'member' ) {
		$ok = self::mail( $to, $subject, self::html( $title, $text, $facts, $button, $url, 'member' === $who ) );
		AFEIC_MP_Members::log( $row->id, $ok ? 'emailed' : 'email failed', $subject, $to, 'email' );
		return $ok;
	}

	private static function mail( $to, $subject, $html ) {
		$office  = self::office();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $office ) {
			$headers[] = 'Reply-To: AFEIC Pakistan <' . $office . '>';
			// Only an address on this website's own domain can be the sender, otherwise inboxes treat it as fake.
			$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			if ( str_ends_with( strtolower( $office ), '@' . strtolower( $host ) ) ) {
				$headers[] = 'From: AFEIC Pakistan <' . $office . '>';
			}
		}
		return $to && wp_mail( $to, wp_specialchars_decode( $subject, ENT_QUOTES ), $html, $headers );
	}

	private static function html( $title, array $text, array $facts = array(), $button = '', $url = '', $private = false ) {
		$logo     = AFEIC_MP_Settings::logo_url();
		$office   = self::office();
		$whatsapp = AFEIC_MP_Settings::normalize_mobile( AFEIC_MP_Settings::get( 'whatsapp' ) );
		ob_start();
		require AFEIC_MP_DIR . 'templates/email.php';
		return ob_get_clean();
	}
}
