<?php
defined( 'ABSPATH' ) || exit;

/** Read-only page that opens from the sheet, so receipts can be checked without a WordPress login. */
class AFEIC_MP_Review {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_show' ), 0 );
	}

	/** Changing the sheet key also switches off every old review link. */
	private static function sign( $id ) {
		return substr( hash_hmac( 'sha256', "review|$id", AFEIC_MP_Sheet::key() ), 0, 40 );
	}

	public static function url( $row ) {
		return add_query_arg( array( 'afeic_review' => $row->id, 'k' => self::sign( $row->id ) ), home_url( '/' ) );
	}

	public static function maybe_show() {
		if ( ! isset( $_GET['afeic_review'] ) ) {
			return;
		}
		$id  = absint( $_GET['afeic_review'] );
		$row = is_string( $_GET['k'] ?? null ) && hash_equals( self::sign( $id ), $_GET['k'] ) ? AFEIC_MP_Members::get( $id ) : null;
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		nocache_headers();
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: no-referrer' );
		if ( ! $row ) {
			wp_die( 'This link is not correct or has been switched off. Open the link again from the Google Sheet.', 'AFEIC application', array( 'response' => 403 ) );
		}
		include AFEIC_MP_DIR . 'templates/review.php';
		exit;
	}
}
