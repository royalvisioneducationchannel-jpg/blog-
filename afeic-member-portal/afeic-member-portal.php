<?php
/**
 * Plugin Name: AFEIC Member Portal
 * Description: Member registration, payment check, digital membership card, public verification and a live Google Sheet for approvals. Adds its own Elementor widgets.
 * Version: 1.1.1
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author: AFEIC Pakistan
 * License: GPL-2.0-or-later
 * Text Domain: afeic-member-portal
 */

defined( 'ABSPATH' ) || exit;

define( 'AFEIC_MP_VERSION', '1.1.1' );
define( 'AFEIC_MP_FILE', __FILE__ );
define( 'AFEIC_MP_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFEIC_MP_URL', plugin_dir_url( __FILE__ ) );
define( 'AFEIC_MP_STATEMENT', 'YES, I HAVE PAID THE SUBSCRIPTION FEES OF THE ASSOCIATION.' );
define( 'AFEIC_MP_NAME', 'ASSOCIATION OF FOREIGN EDUCATION INDUSTRY CONSULTANTS' );

foreach ( array( 'settings', 'files', 'members', 'mail', 'rest', 'sheet', 'review', 'frontend', 'page', 'admin' ) as $afeic_mp_part ) {
	require_once AFEIC_MP_DIR . 'includes/class-' . $afeic_mp_part . '.php';
}

register_activation_hook( __FILE__, array( 'AFEIC_MP_Members', 'install' ) );

add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'afeic_mp_db' ) !== AFEIC_MP_VERSION ) {
			AFEIC_MP_Members::install();
		}
		AFEIC_MP_Rest::init();
		AFEIC_MP_Sheet::init();
		AFEIC_MP_Review::init();
		AFEIC_MP_Frontend::init();
		if ( is_admin() ) {
			AFEIC_MP_Admin::init();
		}
	}
);
