<?php
/**
 * Plugin Name:       SkillMatch Core
 * Description:       Skill-based FYP recommendation, team management and progress tracking. Student, Supervisor and Administrator portals built with Elementor + shortcodes.
 * Version:           1.1.1
 * Author:            SkillMatch FYP Team
 * Text Domain:       skillmatch
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * HOW THIS PLUGIN IS ORGANISED (read this first)
 * ------------------------------------------------
 * includes/install.php     Creates the database tables, roles, demo data and Elementor pages.
 * includes/db.php          Small helper functions that read/write our custom tables.
 * includes/roles.php       Login, registration, role redirects and page protection.
 * includes/ui.php          Re-usable HTML pieces (cards, badges, progress bars, notices).
 * includes/catalog.php     Project ideas (custom post type) and skills (taxonomy).
 * includes/profile.php     Student profile and skills.
 * includes/teams.php       Team creation, invitations and team skill analysis.
 * includes/recommend.php   Weighted project recommendation algorithm.
 * includes/tasks.php       Task distribution algorithm, tasks and submissions.
 * includes/progress.php    Progress, contribution and risk calculations.
 * includes/workspace.php   Team chat, file sharing, repository and weekly updates.
 * includes/supervisor.php  Supervisor portal.
 * includes/admin.php       Administrator portal and wp-admin settings.
 * includes/dashboards.php  Overview widgets for each portal + deadline alerts.
 * includes/elementor.php   Builds the Elementor pages (containers + standard widgets).
 * includes/ai.php          AI Assistant chat: the tools Claude may use in each portal.
 * includes/ai-client.php   The only file that calls the Claude API (needs PHP 8.1+, vendor/).
 */

defined( 'ABSPATH' ) || exit;

define( 'SM_VERSION', '1.1.1' );
define( 'SM_FILE', __FILE__ );
define( 'SM_PATH', plugin_dir_path( __FILE__ ) );
define( 'SM_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'db', 'ui', 'roles', 'catalog', 'profile', 'teams', 'recommend', 'tasks', 'progress', 'workspace', 'supervisor', 'admin', 'dashboards', 'ai', 'elementor', 'install' ) as $sm_file ) {
	require_once SM_PATH . 'includes/' . $sm_file . '.php';
}

register_activation_hook( __FILE__, 'sm_activate' );
register_deactivation_hook( __FILE__, 'sm_deactivate' );

/** Front-end CSS and JS (loaded on every page, both files are small). */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'sm-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'skillmatch', SM_URL . 'assets/skillmatch.css', array(), SM_VERSION );
	wp_enqueue_script( 'skillmatch', SM_URL . 'assets/skillmatch.js', array(), SM_VERSION, true );
	wp_localize_script( 'skillmatch', 'SM', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'sm_ajax' ),
	) );
} );
