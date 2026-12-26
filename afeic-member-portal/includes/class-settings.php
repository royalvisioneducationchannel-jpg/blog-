<?php
defined( 'ABSPATH' ) || exit;

/** Plugin settings, secrets and small shared helpers. */
class AFEIC_MP_Settings {

	const OPTION = 'afeic_mp_settings';

	public static function defaults() {
		return array(
			'open'        => 1,
			'fee'         => '12000',
			'accounts'    => "Bank Name: Bank Islami\nAccount Name: AFEIC\nAccount No.: 207000569100001",
			'whatsapp'    => '+92 321 4424737',
			'office_email' => 'g.secretary@afeic.org.pk',
			'page_id'     => 0,
			'logo_id'     => 0,
			'show_mobile' => 1,
		);
	}

	public static function all() {
		return array_merge( self::defaults(), (array) get_option( self::OPTION, array() ) );
	}

	public static function get( $key ) {
		return self::all()[ $key ] ?? null;
	}

	/** Random per-site secret, created once and never printed. */
	public static function secret() {
		$secret = get_option( 'afeic_mp_secret' );
		if ( ! $secret ) {
			$secret = bin2hex( random_bytes( 32 ) );
			add_option( 'afeic_mp_secret', $secret, '', false );
			$secret = get_option( 'afeic_mp_secret' );
		}
		return $secret;
	}

	public static function sign( $text ) {
		return hash_hmac( 'sha256', $text, self::secret() );
	}

	public static function portal_url() {
		$id = (int) self::get( 'page_id' );
		return $id && get_post( $id ) ? get_permalink( $id ) : home_url( '/member-portal/' );
	}

	public static function logo_url() {
		$id = (int) self::get( 'logo_id' );
		if ( ! $id ) {
			$logo = get_theme_mod( 'custom_logo' );
			$id   = (int) ( is_array( $logo ) ? ( $logo['desktop'] ?? reset( $logo ) ) : $logo );
		}
		return $id ? (string) wp_get_attachment_image_url( $id, 'medium_large' ) : '';
	}

	/** The association works on Pakistan time whatever the site timezone is. */
	public static function date( $utc, $format = 'd M Y, g:i a' ) {
		if ( ! $utc || str_starts_with( (string) $utc, '0000' ) ) {
			return '';
		}
		return wp_date( $format, strtotime( $utc . ' UTC' ), new DateTimeZone( 'Asia/Karachi' ) );
	}

	/** Returns digits with country code, or an empty string when the number is not usable. */
	public static function normalize_mobile( $raw ) {
		$raw    = trim( (string) $raw );
		$digits = preg_replace( '/\D+/', '', $raw );
		if ( str_starts_with( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
		} elseif ( ! str_starts_with( $raw, '+' ) && preg_match( '/^0?3\d{9}$/', $digits ) ) {
			$digits = '92' . ltrim( $digits, '0' );
		}
		if ( str_starts_with( $digits, '920' ) ) {
			$digits = '92' . substr( $digits, 3 );
		}
		// A Pakistan mobile number has exactly 10 digits after 92.
		if ( str_starts_with( $digits, '92' ) && ! preg_match( '/^923\d{9}$/', $digits ) ) {
			return '';
		}
		if ( str_starts_with( $digits, '0' ) || strlen( $digits ) < 9 || strlen( $digits ) > 15 ) {
			return '';
		}
		return $digits;
	}

	public static function pretty_mobile( $digits ) {
		if ( preg_match( '/^92(3\d{2})(\d{7})$/', $digits, $m ) ) {
			return "+92 {$m[1]} {$m[2]}";
		}
		return '+' . $digits;
	}
}
