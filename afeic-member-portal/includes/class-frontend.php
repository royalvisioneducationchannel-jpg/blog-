<?php
defined( 'ABSPATH' ) || exit;

/** Assets and Elementor widgets for the portal page. */
class AFEIC_MP_Frontend {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function register() {
		$url = AFEIC_MP_URL . 'assets/';
		wp_register_style( 'afeic-portal', $url . 'portal.css', array(), AFEIC_MP_VERSION );
		// Full addresses, because cache plugins move the stylesheet and break relative font paths.
		$fonts = '';
		foreach ( array( '500' => '400 500', '700' => '600 700', '800' => '800' ) as $file => $weight ) {
			$fonts .= '@font-face{font-family:"AFEIC Inter";src:url(' . esc_url( $url . "fonts/inter-latin-$file-normal.woff2" ) . ') format("woff2");font-weight:' . $weight . ';font-display:swap}';
		}
		wp_add_inline_style( 'afeic-portal', $fonts );
		wp_register_script( 'afeic-qrcode', $url . 'vendor/qrcode.js', array(), '2', true );
		wp_register_script( 'afeic-card', $url . 'card.js', array( 'afeic-qrcode' ), AFEIC_MP_VERSION, true );
		wp_register_script( 'afeic-portal', $url . 'portal.js', array( 'afeic-card' ), AFEIC_MP_VERSION, true );
		wp_localize_script( 'afeic-card', 'AFEIC_CARD', self::card_config() );
		wp_localize_script(
			'afeic-portal',
			'AFEIC_PORTAL',
			array(
				'api'  => rest_url( 'afeic/v1/' ),
				'page' => AFEIC_MP_Settings::portal_url(),
			)
		);
	}

	public static function card_config() {
		return array(
			'logo'       => AFEIC_MP_Settings::logo_url(),
			'map'        => AFEIC_MP_URL . 'assets/img/card-map.png',
			'fonts'      => AFEIC_MP_URL . 'assets/fonts/',
			'showMobile' => (bool) AFEIC_MP_Settings::get( 'show_mobile' ),
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'afeic', array( 'title' => 'AFEIC Member Portal', 'icon' => 'eicon-person' ) );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'header', 'form', 'verify' ) as $name ) {
			require_once AFEIC_MP_DIR . "includes/widgets/class-$name.php";
		}
		$manager->register( new AFEIC_MP_Widget_Header() );
		$manager->register( new AFEIC_MP_Widget_Form() );
		$manager->register( new AFEIC_MP_Widget_Verify() );
	}

	/** Verification links name real members, so search engines should not list them. */
	public static function robots( $robots ) {
		if ( isset( $_GET['verify'] ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
}
