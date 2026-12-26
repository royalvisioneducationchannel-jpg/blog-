<?php
defined( 'ABSPATH' ) || exit;

/** Private storage for photos, company logos and receipts. */
class AFEIC_MP_Files {

	const MAX_BYTES = 6291456;

	public static function dir() {
		$name = get_option( 'afeic_mp_dir' );
		if ( ! $name ) {
			$name = 'afeic-private-' . bin2hex( random_bytes( 8 ) );
			add_option( 'afeic_mp_dir', $name, '', false );
			$name = get_option( 'afeic_mp_dir' );
		}
		$dir = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . $name . '/';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '.htaccess' ) ) {
			file_put_contents( $dir . '.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n" );
			file_put_contents( $dir . 'index.php', "<?php // Silence is golden.\n" );
		}
		return $dir;
	}

	/**
	 * Validates an uploaded image and stores a re-encoded copy, which drops
	 * location data and anything hidden in the original file.
	 *
	 * @return string|WP_Error Stored file name.
	 */
	public static function store( $file, $kind, $label ) {
		if ( empty( $file['tmp_name'] ) || ( $file['error'] ?? 1 ) !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'afeic_file', "Please add your $label again. The upload did not finish.", array( 'status' => 400 ) );
		}
		if ( filesize( $file['tmp_name'] ) > self::MAX_BYTES ) {
			return new WP_Error( 'afeic_file', "Your $label is larger than 6 MB. Please choose a smaller image.", array( 'status' => 400 ) );
		}
		$info = @getimagesize( $file['tmp_name'] );
		if ( ! $info || ! in_array( $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG ), true ) ) {
			return new WP_Error( 'afeic_file', "Your $label must be a JPG, JPEG or PNG image.", array( 'status' => 400 ) );
		}
		if ( $info[0] < 60 || $info[1] < 60 || $info[0] * $info[1] > 25000000 ) {
			return new WP_Error( 'afeic_file', "Your $label has a size we cannot use. Please choose another image.", array( 'status' => 400 ) );
		}
		wp_raise_memory_limit( 'image' );
		$png = IMAGETYPE_PNG === $info[2];
		$src = $png ? @imagecreatefrompng( $file['tmp_name'] ) : @imagecreatefromjpeg( $file['tmp_name'] );
		if ( ! $src ) {
			return new WP_Error( 'afeic_file', "We could not read your $label. Please choose another image.", array( 'status' => 400 ) );
		}
		$max   = 'receipt' === $kind ? 1800 : 1200;
		$scale = min( 1, $max / max( $info[0], $info[1] ) );
		$w     = max( 1, (int) round( $info[0] * $scale ) );
		$h     = max( 1, (int) round( $info[1] * $scale ) );
		$dst   = imagecreatetruecolor( $w, $h );
		$keep  = $png && 'logo' === $kind;
		if ( $keep ) {
			imagealphablending( $dst, false );
			imagesavealpha( $dst, true );
			imagefill( $dst, 0, 0, imagecolorallocatealpha( $dst, 255, 255, 255, 127 ) );
		} else {
			imagefill( $dst, 0, 0, imagecolorallocate( $dst, 255, 255, 255 ) );
		}
		imagecopyresampled( $dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1] );
		$name = $kind . '-' . bin2hex( random_bytes( 16 ) ) . ( $keep ? '.png' : '.jpg' );
		$ok   = $keep ? imagepng( $dst, self::dir() . $name, 7 ) : imagejpeg( $dst, self::dir() . $name, 88 );
		return $ok ? $name : new WP_Error( 'afeic_file', "We could not save your $label. Please try again.", array( 'status' => 500 ) );
	}

	public static function delete( $name ) {
		if ( $name && preg_match( '/^[a-z]+-[a-f0-9]{32}\.(jpg|png)$/', $name ) ) {
			wp_delete_file( self::dir() . $name );
		}
	}

	/** Link to one private file that stops working after an hour. */
	public static function url( $row, $kind ) {
		if ( empty( $row->$kind ) ) {
			return '';
		}
		$exp = time() + HOUR_IN_SECONDS;
		return add_query_arg(
			array(
				'm' => $row->id,
				'k' => $kind,
				'e' => $exp,
				's' => AFEIC_MP_Settings::sign( "file|{$row->id}|$kind|{$row->$kind}|$exp" ),
			),
			rest_url( 'afeic/v1/file' )
		);
	}

	public static function serve( WP_REST_Request $r ) {
		$kind = (string) $r['k'];
		$exp  = (int) $r['e'];
		$row  = in_array( $kind, array( 'photo', 'logo', 'receipt' ), true ) ? AFEIC_MP_Members::get( (int) $r['m'] ) : null;
		if ( ! $row || ! $row->$kind || $exp < time() || ! hash_equals( AFEIC_MP_Settings::sign( "file|{$row->id}|$kind|{$row->$kind}|$exp" ), (string) $r['s'] ) ) {
			return new WP_Error( 'afeic_file', 'This image link has expired. Open the page again.', array( 'status' => 403 ) );
		}
		$path = self::dir() . $row->$kind;
		if ( ! is_file( $path ) ) {
			return new WP_Error( 'afeic_file', 'Image not found.', array( 'status' => 404 ) );
		}
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		header( 'Content-Type: ' . ( str_ends_with( $path, '.png' ) ? 'image/png' : 'image/jpeg' ) );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );
		readfile( $path );
		exit;
	}
}
