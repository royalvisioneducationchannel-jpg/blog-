<?php
/**
 * Plugin Name: SkillMatch FYP
 * Description: Student skill analysis, unique FYP project recommendations, group & task management and GitHub contribution tracking. Works with Elementor via shortcodes.
 * Version:     1.0.0
 * Author:      Royal Vision
 * Text Domain: skillmatch-fyp
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'SM_VERSION', '1.0.0' );
define( 'SM_PATH', plugin_dir_path( __FILE__ ) );
define( 'SM_URL', plugin_dir_url( __FILE__ ) );

require_once SM_PATH . 'includes/helpers.php';
require_once SM_PATH . 'includes/cpt.php';
require_once SM_PATH . 'includes/admin.php';
require_once SM_PATH . 'includes/actions.php';
require_once SM_PATH . 'includes/skills.php';
require_once SM_PATH . 'includes/recommend.php';
require_once SM_PATH . 'includes/groups.php';
require_once SM_PATH . 'includes/github.php';

register_activation_hook( __FILE__, 'sm_activate' );
function sm_activate() {
	sm_register_types();
	sm_seed_demo_data();
	flush_rewrite_rules();
}

add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'skillmatch', SM_URL . 'assets/skillmatch.css', array(), SM_VERSION );
} );
