<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'sm_register_types' );
function sm_register_types() {
	$common = array(
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'skillmatch',
		'supports'     => array( 'title', 'editor' ),
	);

	register_post_type( 'sm_project', array_merge( $common, array(
		'labels'   => array( 'name' => 'FYP Projects', 'singular_name' => 'FYP Project', 'add_new_item' => 'Add Project Idea' ),
		'supports' => array( 'title', 'editor', 'excerpt' ),
	) ) );
	register_post_type( 'sm_group', array_merge( $common, array(
		'labels' => array( 'name' => 'Groups', 'singular_name' => 'Group', 'add_new_item' => 'Add Group' ),
	) ) );
	register_post_type( 'sm_task', array_merge( $common, array(
		'labels'   => array( 'name' => 'Tasks', 'singular_name' => 'Task', 'add_new_item' => 'Add Task' ),
		'supports' => array( 'title' ),
	) ) );

	register_taxonomy( 'sm_skill', 'sm_project', array(
		'labels'            => array( 'name' => 'Skills', 'singular_name' => 'Skill' ),
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'hierarchical'      => false,
	) );
}

/** Demo skills and unique project ideas so the site is usable right after activation. */
function sm_seed_demo_data() {
	if ( get_option( 'sm_seeded' ) ) {
		return;
	}
	$skills = array( 'PHP', 'JavaScript', 'Python', 'Machine Learning', 'UI/UX Design', 'Flutter', 'SQL / Databases', 'Cloud & DevOps', 'Cybersecurity', 'IoT / Arduino', 'React', 'Data Analysis' );
	foreach ( $skills as $skill ) {
		if ( ! term_exists( $skill, 'sm_skill' ) ) {
			wp_insert_term( $skill, 'sm_skill' );
		}
	}

	$projects = array(
		array( 'AI Attendance via Face Recognition', 'Computer Vision', 'Hard', array( 'Python', 'Machine Learning', 'SQL / Databases' ), 'Camera-based attendance with anti-spoofing and a teacher dashboard.' ),
		array( 'Smart Campus Parking (IoT)', 'IoT', 'Medium', array( 'IoT / Arduino', 'Flutter', 'Cloud & DevOps' ), 'Sensors detect free slots and a mobile app shows live availability.' ),
		array( 'Urdu Fake-News Detector', 'NLP', 'Hard', array( 'Python', 'Machine Learning', 'Data Analysis' ), 'Classifies Urdu news headlines and explains why a story looks fake.' ),
		array( 'Blood Donor Finder App', 'Healthcare', 'Easy', array( 'Flutter', 'SQL / Databases', 'UI/UX Design' ), 'Location-based donor matching with emergency push alerts.' ),
		array( 'Phishing URL Scanner Extension', 'Security', 'Medium', array( 'JavaScript', 'Cybersecurity', 'Machine Learning' ), 'Browser extension that scores links in real time before you click.' ),
		array( 'Freelancer Skill Marketplace for Students', 'Web', 'Medium', array( 'PHP', 'React', 'SQL / Databases', 'UI/UX Design' ), 'Students sell micro-services; escrow-style milestones and reviews.' ),
		array( 'Crop Disease Detection from Leaf Photos', 'AgriTech', 'Hard', array( 'Python', 'Machine Learning', 'Flutter' ), 'Farmers snap a leaf photo and get disease name plus treatment in Urdu.' ),
		array( 'University Bus Live Tracker', 'Mobility', 'Easy', array( 'Flutter', 'Cloud & DevOps', 'JavaScript' ), 'GPS bus tracking with ETA per stop and route announcements.' ),
	);
	foreach ( $projects as $p ) {
		$id = wp_insert_post( array(
			'post_type'    => 'sm_project',
			'post_status'  => 'publish',
			'post_title'   => $p[0],
			'post_excerpt' => $p[4],
			'post_content' => $p[4],
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_sm_domain', $p[1] );
			update_post_meta( $id, '_sm_difficulty', $p[2] );
			wp_set_object_terms( $id, $p[3], 'sm_skill' );
		}
	}
	update_option( 'sm_seeded', 1 );
}
