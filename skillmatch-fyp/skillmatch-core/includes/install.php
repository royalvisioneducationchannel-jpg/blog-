<?php
/**
 * INSTALLER — runs when the plugin is activated.
 * 1. Creates the custom MySQL tables (dbDelta can be run again safely).
 * 2. Adds the Student and Supervisor roles.
 * 3. Saves default settings and a starter catalogue of skills and project ideas.
 * 4. Builds the Elementor pages and schedules the daily deadline alerts.
 *
 * See docs/DATABASE.md for the ERD and a description of every table.
 */
defined( 'ABSPATH' ) || exit;

function sm_activate() {
	sm_create_tables();
	sm_add_roles();
	sm_register_catalog();
	sm_default_settings();
	sm_seed_catalog();
	sm_build_pages();
	sm_private_dir();
	if ( ! wp_next_scheduled( 'sm_daily_alerts' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 08:00' ), 'daily', 'sm_daily_alerts' );
	}
	update_option( 'sm_db_version', SM_VERSION );
	flush_rewrite_rules();
}

function sm_deactivate() {
	wp_clear_scheduled_hook( 'sm_daily_alerts' );
}

/** Re-run table creation after a plugin update that changes the schema. */
add_action( 'plugins_loaded', function () {
	if ( get_option( 'sm_db_version' ) !== SM_VERSION ) {
		sm_create_tables();
		update_option( 'sm_db_version', SM_VERSION );
	}
} );

/**
 * Version 1.1 added the "AI Assistant" pages. When they are missing, create them and rebuild the
 * portal layouts once so every sidebar shows the new menu item. (Runs on init: page links need
 * WordPress's rewrite rules, which are not ready yet on plugins_loaded.)
 */
add_action( 'init', function () {
	$pages = get_option( 'sm_pages', array() );
	if ( $pages && empty( $pages['student_ai'] ) ) {
		sm_build_pages( true );
	}
}, 20 );

function sm_create_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	$p = $wpdb->prefix . 'sm_';

	// NOTE: dbDelta needs two spaces after PRIMARY KEY and one field per line.
	$sql = array(
		"CREATE TABLE {$p}teams (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(80) NOT NULL,
			leader_id BIGINT UNSIGNED NOT NULL,
			supervisor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			project_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'forming',
			project_status VARCHAR(20) NOT NULL DEFAULT 'none',
			repo_url VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY supervisor_id (supervisor_id),
			KEY project_id (project_id)
		) $c;",
		"CREATE TABLE {$p}team_members (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			role VARCHAR(10) NOT NULL DEFAULT 'member',
			status VARCHAR(10) NOT NULL DEFAULT 'invited',
			invited_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY team_user (team_id,user_id),
			KEY user_id (user_id)
		) $c;",
		"CREATE TABLE {$p}project_requests (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			project_id BIGINT UNSIGNED NOT NULL,
			score TINYINT UNSIGNED NOT NULL DEFAULT 0,
			note VARCHAR(300) NOT NULL DEFAULT '',
			status VARCHAR(10) NOT NULL DEFAULT 'pending',
			feedback TEXT NULL,
			reviewed_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			reviewed_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id),
			KEY project_id (project_id)
		) $c;",
		"CREATE TABLE {$p}tasks (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			title VARCHAR(190) NOT NULL,
			description TEXT NULL,
			assigned_to BIGINT UNSIGNED NOT NULL DEFAULT 0,
			required_skills VARCHAR(255) NOT NULL DEFAULT '',
			start_date DATE NULL,
			due_date DATE NULL,
			priority VARCHAR(10) NOT NULL DEFAULT 'medium',
			weight TINYINT UNSIGNED NOT NULL DEFAULT 1,
			status VARCHAR(20) NOT NULL DEFAULT 'todo',
			suggested TINYINT(1) NOT NULL DEFAULT 0,
			created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NULL,
			completed_at DATETIME NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id),
			KEY assigned_to (assigned_to),
			KEY due_date (due_date)
		) $c;",
		"CREATE TABLE {$p}submissions (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			task_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			note TEXT NOT NULL,
			file_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(10) NOT NULL DEFAULT 'submitted',
			feedback TEXT NULL,
			reviewed_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
			reviewed_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY task_id (task_id)
		) $c;",
		"CREATE TABLE {$p}files (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			task_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			file_name VARCHAR(190) NOT NULL,
			stored_name VARCHAR(64) NOT NULL,
			mime VARCHAR(120) NOT NULL,
			size BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id)
		) $c;",
		"CREATE TABLE {$p}messages (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			type VARCHAR(10) NOT NULL DEFAULT 'text',
			message TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id)
		) $c;",
		"CREATE TABLE {$p}milestones (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			title VARCHAR(190) NOT NULL,
			due_date DATE NULL,
			status VARCHAR(10) NOT NULL DEFAULT 'open',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id)
		) $c;",
		"CREATE TABLE {$p}meetings (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			supervisor_id BIGINT UNSIGNED NOT NULL,
			meeting_at DATETIME NOT NULL,
			agenda VARCHAR(200) NOT NULL DEFAULT '',
			notes TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id)
		) $c;",
		"CREATE TABLE {$p}weekly_updates (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			week_start DATE NOT NULL,
			done TEXT NOT NULL,
			next_steps TEXT NULL,
			blockers TEXT NULL,
			supervisor_comment TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY team_user_week (team_id,user_id,week_start)
		) $c;",
		"CREATE TABLE {$p}ai_messages (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			role VARCHAR(10) NOT NULL,
			content TEXT NOT NULL,
			actions TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id)
		) $c;",
		"CREATE TABLE {$p}activity (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			team_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			action VARCHAR(20) NOT NULL DEFAULT 'info',
			message VARCHAR(255) NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY team_id (team_id)
		) $c;",
	);
	foreach ( $sql as $q ) {
		dbDelta( $q );
	}
}

function sm_default_settings() {
	add_option( 'sm_ai_key', '', '', false ); // not autoloaded: only read when someone chats
	$defaults = array(
		'sm_departments'   => "Computer Science\nSoftware Engineering\nInformation Technology\nData Science\nElectrical Engineering",
		'sm_semesters'     => "6th\n7th\n8th",
		'sm_interests'     => "Artificial Intelligence\nWeb Development\nMobile Apps\nData Science\nCybersecurity\nIoT\nHealthcare\nEducation\nE-commerce",
		'sm_team_min'      => 3,
		'sm_team_max'      => 4,
		'sm_top_n'         => 5,
		'sm_max_upload_mb' => 10,
		'sm_alert_emails'  => 1,
	);
	foreach ( $defaults as $k => $v ) {
		add_option( $k, $v ); // add_option never overwrites an existing value
	}
}

/** Starter skills (with free learning resources) and project ideas. Runs only once. */
function sm_seed_catalog() {
	if ( get_option( 'sm_seeded' ) ) {
		return;
	}
	$skills = array(
		'Python'            => 'https://docs.python.org/3/tutorial/',
		'Django'            => 'https://docs.djangoproject.com/en/stable/intro/tutorial01/',
		'PHP'               => 'https://www.php.net/manual/en/tutorial.php',
		'JavaScript'        => 'https://developer.mozilla.org/en-US/docs/Learn/JavaScript',
		'React'             => 'https://react.dev/learn',
		'Flutter'           => 'https://docs.flutter.dev/get-started/codelab',
		'UI/UX Design'      => 'https://www.figma.com/resource-library/design-basics/',
		'SQL / Databases'   => 'https://www.w3schools.com/sql/',
		'Machine Learning'  => 'https://developers.google.com/machine-learning/crash-course',
		'NLP'               => 'https://huggingface.co/learn/nlp-course',
		'Computer Vision'   => 'https://opencv.org/university/free-courses/',
		'Data Analysis'     => 'https://pandas.pydata.org/docs/getting_started/intro_tutorials/',
		'Cloud & DevOps'    => 'https://docs.docker.com/get-started/',
		'Cybersecurity'     => 'https://owasp.org/www-project-top-ten/',
		'IoT / Arduino'     => 'https://docs.arduino.cc/learn/',
		'Testing & QA'      => 'https://www.selenium.dev/documentation/',
		'Technical Writing' => 'https://developers.google.com/tech-writing',
	);
	foreach ( $skills as $name => $url ) {
		$t = term_exists( $name, 'sm_skill' );
		if ( ! $t ) {
			$t = wp_insert_term( $name, 'sm_skill' );
		}
		if ( ! is_wp_error( $t ) ) {
			update_term_meta( (int) $t['term_id'], 'sm_resource', $url );
		}
	}

	// title, area, difficulty, complexity, size, technologies, requirements (skill => level), task plan, description
	$projects = array(
		array( 'Resume Analysis and Job Recommendation System', 'Artificial Intelligence', 'Medium', 'Medium', 4, 'Python, Django, spaCy, React, MySQL',
			array( 'Python' => 3, 'Django' => 2, 'NLP' => 1, 'UI/UX Design' => 2, 'SQL / Databases' => 2, 'Testing & QA' => 1 ),
			"Python backend and resume analysis | Python, Django, NLP | 5 | 35 | high\nUser interface and dashboard design | UI/UX Design, React | 4 | 28 | high\nDatabase design and management | SQL / Databases | 3 | 21 | medium\nJob matching algorithm | Python, NLP | 4 | 42 | high\nTesting and quality assurance | Testing & QA | 3 | 56 | medium\nDocumentation and user manual | Technical Writing | 2 | 63 | low",
			'Students upload CVs; the system extracts skills and experience and recommends matching job posts with a fit score.' ),
		array( 'AI Attendance System using Face Recognition', 'Artificial Intelligence', 'Hard', 'High', 4, 'Python, OpenCV, Flask, MySQL',
			array( 'Python' => 3, 'Computer Vision' => 2, 'Machine Learning' => 2, 'SQL / Databases' => 2 ),
			"Face dataset collection and model training | Computer Vision, Machine Learning | 5 | 35 | high\nAttendance API and anti-spoofing | Python | 4 | 42 | high\nTeacher dashboard | JavaScript, UI/UX Design | 3 | 35 | medium\nDatabase and reports | SQL / Databases | 3 | 28 | medium\nTesting and documentation | Testing & QA, Technical Writing | 2 | 63 | low",
			'Camera-based class attendance with liveness detection and a teacher dashboard with monthly reports.' ),
		array( 'Smart Campus Parking using IoT', 'IoT', 'Medium', 'Medium', 3, 'Arduino/ESP32, Firebase, Flutter',
			array( 'IoT / Arduino' => 3, 'Flutter' => 2, 'Cloud & DevOps' => 1 ),
			"Sensor hardware and firmware | IoT / Arduino | 5 | 35 | high\nMobile app for live availability | Flutter, UI/UX Design | 4 | 42 | high\nCloud database and API | Cloud & DevOps | 3 | 28 | medium\nTesting and report | Testing & QA, Technical Writing | 2 | 56 | low",
			'Ultrasonic sensors detect free parking slots and a mobile app shows live availability across campus.' ),
		array( 'Urdu Fake News Detection', 'Artificial Intelligence', 'Hard', 'High', 3, 'Python, Transformers, FastAPI, React',
			array( 'Python' => 3, 'NLP' => 3, 'Machine Learning' => 2, 'React' => 1 ),
			"Urdu news dataset collection | Data Analysis, Python | 3 | 21 | high\nClassifier training and evaluation | NLP, Machine Learning | 5 | 49 | high\nWeb app for checking news | React, JavaScript | 3 | 42 | medium\nEvaluation report | Technical Writing | 2 | 63 | low",
			'Classifies Urdu news headlines as real or fake and highlights the words that influenced the decision.' ),
		array( 'Blood Donor Finder App', 'Healthcare', 'Easy', 'Low', 3, 'Flutter, Firebase, Google Maps',
			array( 'Flutter' => 2, 'UI/UX Design' => 2, 'SQL / Databases' => 1 ),
			"App UI design | UI/UX Design | 3 | 21 | high\nDonor search and map | Flutter | 4 | 35 | high\nDatabase and notifications | SQL / Databases, Cloud & DevOps | 3 | 35 | medium\nTesting | Testing & QA | 2 | 49 | low",
			'Location-based blood donor matching with emergency alerts and donor availability status.' ),
		array( 'Phishing URL Detection Browser Extension', 'Cybersecurity', 'Medium', 'Medium', 3, 'JavaScript, Python, scikit-learn',
			array( 'JavaScript' => 2, 'Cybersecurity' => 2, 'Machine Learning' => 2, 'Python' => 2 ),
			"URL feature extraction and model | Machine Learning, Python | 5 | 35 | high\nChrome extension | JavaScript | 4 | 35 | high\nThreat research and test set | Cybersecurity | 3 | 28 | medium\nTesting and documentation | Testing & QA, Technical Writing | 2 | 56 | low",
			'A browser extension that scores links in real time and warns students before they open phishing pages.' ),
		array( 'University Marketplace for Student Services', 'E-commerce', 'Medium', 'Medium', 4, 'PHP, Laravel or WordPress, React, MySQL',
			array( 'PHP' => 2, 'React' => 2, 'SQL / Databases' => 2, 'UI/UX Design' => 2 ),
			"Backend and payments workflow | PHP | 5 | 42 | high\nFrontend pages | React, JavaScript | 4 | 42 | high\nUX research and design | UI/UX Design | 3 | 21 | medium\nDatabase design | SQL / Databases | 3 | 21 | medium\nTesting | Testing & QA | 2 | 56 | low",
			'Students offer services (tutoring, design, coding help) with milestone-based orders and reviews.' ),
		array( 'Crop Disease Detection from Leaf Images', 'Artificial Intelligence', 'Hard', 'High', 4, 'Python, TensorFlow Lite, Flutter',
			array( 'Python' => 2, 'Computer Vision' => 3, 'Machine Learning' => 2, 'Flutter' => 2 ),
			"Leaf image dataset and augmentation | Data Analysis, Computer Vision | 3 | 21 | high\nCNN model training | Machine Learning, Python | 5 | 42 | high\nMobile app with camera | Flutter | 4 | 42 | high\nUrdu treatment content | Technical Writing | 2 | 49 | low\nField testing | Testing & QA | 2 | 63 | medium",
			'Farmers take a photo of a leaf and get the disease name and treatment advice in Urdu, offline.' ),
		array( 'Online Exam Proctoring System', 'Education', 'Medium', 'High', 4, 'JavaScript, Python, WebRTC, MySQL',
			array( 'JavaScript' => 2, 'Python' => 2, 'Computer Vision' => 1, 'SQL / Databases' => 2 ),
			"Exam portal frontend | JavaScript, UI/UX Design | 4 | 35 | high\nProctoring detection service | Python, Computer Vision | 5 | 42 | high\nQuestion bank database | SQL / Databases | 3 | 28 | medium\nSecurity review | Cybersecurity | 2 | 49 | medium\nTesting and manual | Testing & QA, Technical Writing | 2 | 63 | low",
			'Browser-based exams with webcam monitoring, tab-switch detection and an invigilator review screen.' ),
		array( 'Student Performance Analytics Dashboard', 'Data Science', 'Easy', 'Medium', 3, 'Python, Pandas, Plotly Dash, MySQL',
			array( 'Data Analysis' => 2, 'Python' => 2, 'SQL / Databases' => 2 ),
			"Data cleaning pipeline | Data Analysis, Python | 4 | 28 | high\nPrediction of at-risk students | Machine Learning | 3 | 42 | medium\nDashboard UI | UI/UX Design, JavaScript | 3 | 42 | medium\nDatabase and reports | SQL / Databases | 2 | 28 | low",
			'Visualises results and attendance and flags students at risk of failing early in the semester.' ),
	);
	foreach ( $projects as $p ) {
		$id = wp_insert_post( array( 'post_type' => 'sm_project', 'post_status' => 'publish', 'post_title' => $p[0], 'post_excerpt' => $p[8], 'post_content' => $p[8] ) );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		$req = array();
		foreach ( $p[6] as $name => $lvl ) {
			$t = get_term_by( 'name', $name, 'sm_skill' );
			if ( $t ) {
				$req[ (int) $t->term_id ] = $lvl;
			}
		}
		update_post_meta( $id, '_sm_domain', $p[1] );
		update_post_meta( $id, '_sm_difficulty', $p[2] );
		update_post_meta( $id, '_sm_complexity', $p[3] );
		update_post_meta( $id, '_sm_team_size', $p[4] );
		update_post_meta( $id, '_sm_technologies', $p[5] );
		update_post_meta( $id, '_sm_requirements', $req );
		update_post_meta( $id, '_sm_task_plan', $p[7] );
		wp_set_object_terms( $id, array_keys( $req ), 'sm_skill' );
	}
	update_option( 'sm_seeded', 1 );
}
