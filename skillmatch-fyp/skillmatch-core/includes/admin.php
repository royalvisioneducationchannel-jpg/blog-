<?php
/**
 * ADMINISTRATOR PORTAL
 * Front-end (Elementor pages):  [sm_admin_overview] [sm_admin_teams] [sm_admin_users] [sm_admin_reports]
 * wp-admin:  SkillMatch menu → FYP Projects, Skills, Settings (departments, semesters, interests,
 *            team size, algorithm weights, upload limits) and Demo data.
 */
defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ */
/* wp-admin menu + settings                                            */
/* ------------------------------------------------------------------ */

add_action( 'admin_menu', function () {
	add_menu_page( 'SkillMatch', 'SkillMatch', 'sm_manage', 'skillmatch', 'sm_settings_page', 'dashicons-welcome-learn-more', 25 );
	add_submenu_page( 'skillmatch', __( 'Skills', 'skillmatch' ), __( 'Skills', 'skillmatch' ), 'sm_manage', 'edit-tags.php?taxonomy=sm_skill&post_type=sm_project' );
	add_submenu_page( 'skillmatch', __( 'Settings', 'skillmatch' ), __( 'Settings', 'skillmatch' ), 'sm_manage', 'skillmatch', 'sm_settings_page' );
} );

/** Keep the SkillMatch menu open on the Skills screen. */
add_filter( 'parent_file', function ( $file ) {
	return ( isset( $_GET['taxonomy'] ) && 'sm_skill' === $_GET['taxonomy'] ) ? 'skillmatch' : $file;
} );

add_action( 'admin_init', function () {
	$text = array( 'sanitize_callback' => 'sanitize_textarea_field' );
	$int  = array( 'sanitize_callback' => 'absint' );
	register_setting( 'sm_settings', 'sm_departments', $text );
	register_setting( 'sm_settings', 'sm_semesters', $text );
	register_setting( 'sm_settings', 'sm_interests', $text );
	register_setting( 'sm_settings', 'sm_team_min', $int );
	register_setting( 'sm_settings', 'sm_team_max', $int );
	register_setting( 'sm_settings', 'sm_top_n', $int );
	register_setting( 'sm_settings', 'sm_max_upload_mb', $int );
	register_setting( 'sm_settings', 'sm_alert_emails', $int );
	register_setting( 'sm_settings', 'sm_weights', array( 'sanitize_callback' => function ( $v ) {
		return array_map( 'absint', (array) $v );
	} ) );
} );

function sm_settings_page() {
	$w = sm_weights();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SkillMatch settings', 'skillmatch' ); ?></h1>
		<p><a class="button button-primary" href="<?php echo esc_url( sm_page_url( 'admin_home' ) ); ?>"><?php esc_html_e( 'Open Administrator Portal', 'skillmatch' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=sm_project' ) ); ?>"><?php esc_html_e( 'FYP Projects', 'skillmatch' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=sm_skill&post_type=sm_project' ) ); ?>"><?php esc_html_e( 'Skills catalogue', 'skillmatch' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add user / supervisor', 'skillmatch' ); ?></a></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'sm_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Departments (one per line)', 'skillmatch' ); ?></th><td><textarea name="sm_departments" rows="5" class="large-text"><?php echo esc_textarea( get_option( 'sm_departments' ) ); ?></textarea></td></tr>
				<tr><th><?php esc_html_e( 'Semesters (one per line)', 'skillmatch' ); ?></th><td><textarea name="sm_semesters" rows="4" class="large-text"><?php echo esc_textarea( get_option( 'sm_semesters' ) ); ?></textarea></td></tr>
				<tr><th><?php esc_html_e( 'Interest areas (one per line)', 'skillmatch' ); ?></th><td><textarea name="sm_interests" rows="6" class="large-text"><?php echo esc_textarea( get_option( 'sm_interests' ) ); ?></textarea></td></tr>
				<tr><th><?php esc_html_e( 'Team size', 'skillmatch' ); ?></th><td><?php esc_html_e( 'Minimum', 'skillmatch' ); ?> <input type="number" min="1" max="6" name="sm_team_min" value="<?php echo esc_attr( get_option( 'sm_team_min', 3 ) ); ?>"> <?php esc_html_e( 'Maximum', 'skillmatch' ); ?> <input type="number" min="1" max="6" name="sm_team_max" value="<?php echo esc_attr( get_option( 'sm_team_max', 4 ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Recommendations shown', 'skillmatch' ); ?></th><td><input type="number" min="3" max="5" name="sm_top_n" value="<?php echo esc_attr( get_option( 'sm_top_n', 5 ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Algorithm weights (%)', 'skillmatch' ); ?></th><td>
					<?php foreach ( array( 'coverage' => 'Skill coverage', 'proficiency' => 'Proficiency', 'interest' => 'Interest', 'size' => 'Team size', 'experience' => 'Experience' ) as $k => $label ) : ?>
						<label style="margin-right:14px"><?php echo esc_html( $label ); ?> <input type="number" min="0" max="100" style="width:70px" name="sm_weights[<?php echo esc_attr( $k ); ?>]" value="<?php echo (int) $w[ $k ]; ?>"></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Defaults: 50 / 20 / 15 / 10 / 5. The score is normalised, so the total does not have to be exactly 100.', 'skillmatch' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Maximum file size (MB)', 'skillmatch' ); ?></th><td><input type="number" min="1" max="50" name="sm_max_upload_mb" value="<?php echo esc_attr( get_option( 'sm_max_upload_mb', 10 ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Deadline alert emails', 'skillmatch' ); ?></th><td><label><input type="checkbox" name="sm_alert_emails" value="1" <?php checked( (int) get_option( 'sm_alert_emails', 1 ), 1 ); ?>> <?php esc_html_e( 'Email students (and supervisors) daily about tasks due tomorrow and overdue tasks', 'skillmatch' ); ?></label></td></tr>
				<?php sm_ai_settings_rows(); ?>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2><?php esc_html_e( 'Demo data', 'skillmatch' ); ?></h2>
		<p><?php esc_html_e( 'Creates 1 supervisor and 4 students with skills, already grouped in a team and assigned to the supervisor — useful for the FYP demonstration. All demo accounts use the password you enter.', 'skillmatch' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sm_demo_data"><?php wp_nonce_field( 'sm_demo_data' ); ?>
			<input type="password" name="demo_password" minlength="8" required placeholder="<?php esc_attr_e( 'Password for demo accounts', 'skillmatch' ); ?>" autocomplete="new-password">
			<?php submit_button( __( 'Create demo accounts', 'skillmatch' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php if ( isset( $_GET['sm_demo'] ) ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Demo accounts created: supervisor demo_supervisor; students demo_ali, demo_sara, demo_ahmed, demo_hina.', 'skillmatch' ); ?></p></div>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_sm_demo_data', function () {
	if ( ! current_user_can( 'sm_manage' ) || ! check_admin_referer( 'sm_demo_data' ) ) {
		wp_die( 'Not allowed' );
	}
	$pass = isset( $_POST['demo_password'] ) ? (string) wp_unslash( $_POST['demo_password'] ) : '';
	if ( strlen( $pass ) < 8 ) {
		wp_die( esc_html__( 'Password must be at least 8 characters.', 'skillmatch' ) );
	}
	sm_create_demo_accounts( $pass );
	wp_safe_redirect( admin_url( 'admin.php?page=skillmatch&sm_demo=1' ) );
	exit;
} );

/** Demo: 1 supervisor + 4 students (skills match the "Resume Analysis" example from the proposal). */
function sm_create_demo_accounts( $pass ) {
	$skill = function ( $name ) {
		$t = get_term_by( 'name', $name, 'sm_skill' );
		return $t ? (int) $t->term_id : 0;
	};
	$sup = username_exists( 'demo_supervisor' );
	if ( ! $sup ) {
		$sup = wp_insert_user( array( 'user_login' => 'demo_supervisor', 'user_pass' => $pass, 'user_email' => 'demo_supervisor@example.com', 'display_name' => 'Dr. Ayesha Siddiqui', 'role' => 'sm_supervisor' ) );
		update_user_meta( $sup, 'sm_department', 'Computer Science' );
	}
	$students = array(
		array( 'demo_ali', 'Ali Raza', 'FA21-BCS-011', array( 'Python' => 3, 'Django' => 3, 'Machine Learning' => 2 ), array( 'Artificial Intelligence', 'Web Development' ), array( 'Python' ) ),
		array( 'demo_sara', 'Sara Khan', 'FA21-BCS-024', array( 'UI/UX Design' => 3, 'React' => 2, 'JavaScript' => 2 ), array( 'Web Development', 'Education' ), array( 'UI/UX Design' ) ),
		array( 'demo_ahmed', 'Ahmed Butt', 'FA21-BCS-037', array( 'SQL / Databases' => 3, 'PHP' => 2, 'Python' => 1 ), array( 'Data Science', 'Artificial Intelligence' ), array( 'SQL / Databases' ) ),
		array( 'demo_hina', 'Hina Malik', 'FA21-BCS-045', array( 'Testing & QA' => 3, 'Technical Writing' => 3, 'JavaScript' => 1 ), array( 'Artificial Intelligence', 'Education' ), array( 'Testing & QA' ) ),
	);
	$ids = array();
	foreach ( $students as $s ) {
		$id = username_exists( $s[0] );
		if ( ! $id ) {
			$id = wp_insert_user( array( 'user_login' => $s[0], 'user_pass' => $pass, 'user_email' => $s[0] . '@example.com', 'display_name' => $s[1], 'role' => 'sm_student' ) );
		}
		if ( is_wp_error( $id ) ) {
			continue;
		}
		$levels = array();
		foreach ( $s[3] as $name => $lvl ) {
			if ( $skill( $name ) ) {
				$levels[ $skill( $name ) ] = $lvl;
			}
		}
		update_user_meta( $id, 'sm_reg_no', $s[2] );
		update_user_meta( $id, 'sm_department', 'Computer Science' );
		update_user_meta( $id, 'sm_semester', '8th' );
		update_user_meta( $id, 'sm_skills', $levels );
		update_user_meta( $id, 'sm_interests', $s[4] );
		update_user_meta( $id, 'sm_skill_interest', array_filter( array_map( $skill, $s[5] ) ) );
		update_user_meta( $id, 'sm_experience_skills', array_filter( array_map( $skill, $s[5] ) ) );
		update_user_meta( $id, 'sm_experience', 'Semester project using ' . implode( ', ', array_keys( $s[3] ) ) . '.' );
		$ids[] = (int) $id;
	}
	if ( $ids && ! sm_user_team_id( $ids[0] ) ) {
		$team = sm_insert( 'teams', array( 'name' => 'Team Nova (demo)', 'leader_id' => $ids[0], 'supervisor_id' => (int) $sup, 'status' => 'forming', 'project_status' => 'none' ) );
		foreach ( $ids as $i => $id ) {
			if ( ! sm_user_team_id( $id ) ) {
				sm_insert( 'team_members', array( 'team_id' => $team, 'user_id' => $id, 'role' => 0 === $i ? 'leader' : 'member', 'status' => 'active' ) );
			}
		}
		sm_refresh_team_status( $team );
	}
}

/* ------------------------------------------------------------------ */
/* Front-end administrator portal                                      */
/* ------------------------------------------------------------------ */

function sm_count_role( $role ) {
	$c = count_users();
	return isset( $c['avail_roles'][ $role ] ) ? (int) $c['avail_roles'][ $role ] : 0;
}

add_shortcode( 'sm_admin_overview', function () {
	if ( ! current_user_can( 'sm_manage' ) ) {
		return '';
	}
	global $wpdb;
	$t        = sm_table( 'teams' );
	$active   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE project_status = 'approved' AND status <> 'completed' AND status <> 'archived'" );
	$complete = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'completed'" );
	$teams    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status <> 'archived'" );
	$no_sup   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status <> 'archived' AND ( supervisor_id IS NULL OR supervisor_id = 0 )" );
	$pending  = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sm_table( 'project_requests' ) . " WHERE status = 'pending'" );
	$overdue  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'tasks' ) . " WHERE status <> 'completed' AND due_date IS NOT NULL AND due_date < %s", current_time( 'Y-m-d' ) ) );

	$stats = '<div class="sm-stats">' . sm_stat( __( 'Students', 'skillmatch' ), sm_count_role( 'sm_student' ), '🎓' ) . sm_stat( __( 'Supervisors', 'skillmatch' ), sm_count_role( 'sm_supervisor' ), '👩‍🏫', 'info' )
		. sm_stat( __( 'Teams', 'skillmatch' ), $teams, '👥', 'primary' ) . sm_stat( __( 'Active projects', 'skillmatch' ), $active, '🚀', 'ok' ) . sm_stat( __( 'Completed projects', 'skillmatch' ), $complete, '🏁', 'ok' )
		. sm_stat( __( 'Pending approvals', 'skillmatch' ), $pending, '⏳', 'warn' ) . sm_stat( __( 'Teams without supervisor', 'skillmatch' ), $no_sup, '⚠', 'warn' ) . sm_stat( __( 'Overdue tasks', 'skillmatch' ), $overdue, '!', 'danger' ) . '</div>';

	$risky = '';
	foreach ( $wpdb->get_results( "SELECT * FROM $t WHERE status <> 'archived'" ) as $team ) {
		$r = sm_team_risk( $team->id );
		if ( 'Low' !== $r['level'] ) {
			$risky .= '<li class="sm-list-row"><span><strong>' . esc_html( $team->name ) . '</strong> <small>' . esc_html( implode( ' · ', $r['reasons'] ) ) . '</small></span>' . sm_risk_badge( $r ) . '</li>';
		}
	}
	$log = '';
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'activity' ) . ' ORDER BY id DESC LIMIT 12' ) as $a ) {
		$log .= '<li><small>' . esc_html( sm_date( $a->created_at, true ) ) . '</small> ' . esc_html( $a->message ) . '</li>';
	}
	$links = '<div class="sm-quick">'
		. '<a href="' . esc_url( admin_url( 'users.php' ) ) . '">' . esc_html__( 'Manage users', 'skillmatch' ) . '</a>'
		. '<a href="' . esc_url( admin_url( 'edit.php?post_type=sm_project' ) ) . '">' . esc_html__( 'FYP project ideas', 'skillmatch' ) . '</a>'
		. '<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=sm_skill&post_type=sm_project' ) ) . '">' . esc_html__( 'Skills catalogue', 'skillmatch' ) . '</a>'
		. '<a href="' . esc_url( admin_url( 'admin.php?page=skillmatch' ) ) . '">' . esc_html__( 'Departments, semesters & settings', 'skillmatch' ) . '</a></div>';
	return sm_wrap( $stats . '<div class="sm-split">' . sm_card( __( 'Teams at risk', 'skillmatch' ), $risky ? '<ul class="sm-list">' . $risky . '</ul>' : sm_empty( __( 'No teams at risk.', 'skillmatch' ) ) )
		. sm_card( __( 'Recent activity', 'skillmatch' ), $log ? '<ul class="sm-activity">' . $log . '</ul>' : sm_empty( __( 'No activity yet.', 'skillmatch' ) ) ) . '</div>' . sm_card( __( 'System management', 'skillmatch' ), $links ) );
} );

add_shortcode( 'sm_admin_teams', function () {
	if ( ! current_user_can( 'sm_manage' ) ) {
		return '';
	}
	global $wpdb;
	$sups = array( 0 => __( '— Not assigned —', 'skillmatch' ) );
	foreach ( get_users( array( 'role' => 'sm_supervisor', 'orderby' => 'display_name' ) ) as $u ) {
		$sups[ $u->ID ] = $u->display_name;
	}
	$statuses = array( 'forming' => 'Forming', 'active' => 'Active', 'completed' => 'Completed', 'archived' => 'Archived' );
	$rows     = '';
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'teams' ) . ' ORDER BY id DESC' ) as $t ) {
		$s     = sm_progress_stats( $t->id );
		$names = implode( ', ', array_map( 'sm_user_name', sm_team_member_ids( $t->id ) ) );
		$rows .= '<tr><td data-l="' . esc_attr__( 'Team', 'skillmatch' ) . '"><strong>' . esc_html( $t->name ) . '</strong><small>' . esc_html( $names ) . '</small></td>'
			. '<td data-l="' . esc_attr__( 'Project', 'skillmatch' ) . '">' . esc_html( $t->project_id ? get_the_title( $t->project_id ) : '—' ) . '<br>' . sm_project_status_badge( $t ) . '</td>'
			. '<td data-l="' . esc_attr__( 'Progress', 'skillmatch' ) . '">' . sm_progress( $s['percent'] ) . '<small>' . (int) $s['percent'] . '%</small></td>'
			. '<td data-l="' . esc_attr__( 'Supervisor & status', 'skillmatch' ) . '"><form method="post" class="sm-row-form">' . sm_form_fields( 'admin_team' ) . '<input type="hidden" name="team" value="' . (int) $t->id . '">'
			. sm_select( 'supervisor', $sups, (int) $t->supervisor_id, false, 'aria-label="' . esc_attr__( 'Supervisor', 'skillmatch' ) . '"' ) . sm_select( 'status', $statuses, $t->status, false, 'aria-label="' . esc_attr__( 'Team status', 'skillmatch' ) . '"' )
			. '<button class="sm-btn sm-btn-sm" type="submit">' . esc_html__( 'Save', 'skillmatch' ) . '</button></form>'
			. '<a class="sm-link" href="' . esc_url( sm_page_url( 'sup_teams', array( 'team' => $t->id ) ) ) . '">' . esc_html__( 'Open team →', 'skillmatch' ) . '</a></td></tr>';
	}
	return sm_wrap( sm_card( __( 'All teams', 'skillmatch' ), $rows ? '<div class="sm-table-wrap"><table class="sm-table stack"><thead><tr><th>' . esc_html__( 'Team', 'skillmatch' ) . '</th><th>' . esc_html__( 'Project', 'skillmatch' ) . '</th><th>' . esc_html__( 'Progress', 'skillmatch' ) . '</th><th>' . esc_html__( 'Supervisor & status', 'skillmatch' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>' : sm_empty( __( 'No teams yet.', 'skillmatch' ) ) ) );
} );

function sm_do_admin_team( $uid ) {
	$team = sm_get_team( absint( sm_post( 'team' ) ) );
	if ( ! $team || ! current_user_can( 'sm_manage' ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$sup    = absint( sm_post( 'supervisor' ) );
	$status = sm_post( 'status' );
	sm_update( 'teams', $team->id, array(
		'supervisor_id' => ( $sup && user_can( $sup, 'sm_supervise' ) ) ? $sup : 0,
		'status'        => in_array( $status, array( 'forming', 'active', 'completed', 'archived' ), true ) ? $status : $team->status,
	) );
	if ( $sup && (int) $team->supervisor_id !== $sup ) {
		sm_log( $team->id, sprintf( '%1$s assigned %2$s as supervisor', sm_user_name( $uid ), sm_user_name( $sup ) ), 'team' );
	}
	sm_back( __( 'Team saved.', 'skillmatch' ) );
}

add_shortcode( 'sm_admin_users', function () {
	if ( ! current_user_can( 'sm_manage' ) ) {
		return '';
	}
	$form = '<form method="post" class="sm-form">' . sm_form_fields( 'add_supervisor' ) . '<div class="sm-grid-2">'
		. '<label>' . esc_html__( 'Full name', 'skillmatch' ) . ' *<input name="full_name" required></label>'
		. '<label>' . esc_html__( 'Email', 'skillmatch' ) . ' *<input type="email" name="email" required></label>'
		. '<label>' . esc_html__( 'Username', 'skillmatch' ) . ' *<input name="username" required></label>'
		. '<label>' . esc_html__( 'Department', 'skillmatch' ) . sm_select( 'department', sm_option_list( 'sm_departments' ) ) . '</label></div>'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Create supervisor account', 'skillmatch' ) . '</button><p class="sm-muted">' . esc_html__( 'The supervisor receives an email link to set their password.', 'skillmatch' ) . '</p></form>';

	$table = function ( $role ) {
		$rows = '';
		foreach ( get_users( array( 'role' => $role, 'orderby' => 'display_name', 'number' => 300 ) ) as $u ) {
			$team  = 'sm_student' === $role ? sm_get_team( sm_user_team_id( $u->ID ) ) : null;
			$extra = 'sm_student' === $role ? ( $team ? $team->name : '—' ) : (string) count( sm_supervisor_teams( $u->ID ) );
			$rows .= '<tr><td data-l="' . esc_attr__( 'Name', 'skillmatch' ) . '"><div class="sm-who">' . sm_avatar( $u->ID, 28 ) . esc_html( $u->display_name ) . '</div></td>'
				. '<td data-l="' . esc_attr__( 'Email', 'skillmatch' ) . '">' . esc_html( $u->user_email ) . '</td>'
				. '<td data-l="' . esc_attr__( 'Reg. no / Dept.', 'skillmatch' ) . '">' . esc_html( trim( get_user_meta( $u->ID, 'sm_reg_no', true ) . ' ' . get_user_meta( $u->ID, 'sm_department', true ) . ' ' . get_user_meta( $u->ID, 'sm_semester', true ) ) ) . '</td>'
				. '<td data-l="' . esc_attr( 'sm_student' === $role ? __( 'Team', 'skillmatch' ) : __( 'Teams', 'skillmatch' ) ) . '">' . esc_html( $extra ) . '</td>'
				. '<td><a class="sm-link" href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html__( 'Edit', 'skillmatch' ) . '</a></td></tr>';
		}
		return $rows ? '<div class="sm-table-wrap"><table class="sm-table stack"><thead><tr><th>' . esc_html__( 'Name', 'skillmatch' ) . '</th><th>' . esc_html__( 'Email', 'skillmatch' ) . '</th><th>' . esc_html__( 'Reg. no / Dept.', 'skillmatch' ) . '</th><th>' . esc_html( 'sm_student' === $role ? __( 'Team', 'skillmatch' ) : __( 'Teams', 'skillmatch' ) ) . '</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table></div>' : sm_empty( __( 'None yet.', 'skillmatch' ) );
	};
	return sm_wrap( sm_card( __( 'Add a supervisor', 'skillmatch' ), $form ) . sm_card( __( 'Supervisors', 'skillmatch' ), $table( 'sm_supervisor' ) ) . sm_card( __( 'Students', 'skillmatch' ), $table( 'sm_student' ) ) );
} );

function sm_do_add_supervisor() {
	if ( ! current_user_can( 'sm_manage' ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$email = sanitize_email( sm_post( 'email' ) );
	$login = sanitize_user( sm_post( 'username' ), true );
	if ( ! is_email( $email ) || ! $login || ! sm_post( 'full_name' ) || username_exists( $login ) || email_exists( $email ) ) {
		sm_back( __( 'Check the fields: name, a new username and a new valid email are required.', 'skillmatch' ), 'err' );
	}
	$id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password( 20 ), 'display_name' => sm_post( 'full_name' ), 'role' => 'sm_supervisor' ) );
	if ( is_wp_error( $id ) ) {
		sm_back( $id->get_error_message(), 'err' );
	}
	update_user_meta( $id, 'sm_department', sm_post( 'department' ) );
	wp_new_user_notification( $id, null, 'user' ); // email with "set your password" link
	sm_back( __( 'Supervisor created and invited by email.', 'skillmatch' ) );
}

add_shortcode( 'sm_admin_reports', function () {
	if ( ! current_user_can( 'sm_manage' ) ) {
		return '';
	}
	global $wpdb;
	$rows = '';
	foreach ( $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'teams' ) . " WHERE status <> 'archived' ORDER BY name" ) as $t ) {
		$s     = sm_progress_stats( $t->id );
		$r     = sm_team_risk( $t->id );
		$rows .= '<tr><td data-l="' . esc_attr__( 'Team', 'skillmatch' ) . '">' . esc_html( $t->name ) . '</td><td data-l="' . esc_attr__( 'Supervisor', 'skillmatch' ) . '">' . esc_html( $t->supervisor_id ? sm_user_name( $t->supervisor_id ) : '—' ) . '</td>'
			. '<td data-l="' . esc_attr__( 'Project', 'skillmatch' ) . '">' . esc_html( $t->project_id ? get_the_title( $t->project_id ) : '—' ) . '</td><td data-l="' . esc_attr__( 'Progress', 'skillmatch' ) . '" class="num">' . (int) $s['percent'] . '%</td>'
			. '<td data-l="' . esc_attr__( 'Tasks', 'skillmatch' ) . '" class="num">' . (int) $s['completed'] . '/' . (int) $s['total'] . '</td><td data-l="' . esc_attr__( 'Overdue', 'skillmatch' ) . '" class="num">' . (int) $s['overdue'] . '</td><td data-l="' . esc_attr__( 'Risk', 'skillmatch' ) . '">' . sm_risk_badge( $r ) . '</td></tr>';
	}
	// Skill distribution: how many students have each skill.
	$dist = array();
	foreach ( get_users( array( 'role' => 'sm_student', 'fields' => 'ID', 'number' => 2000 ) ) as $id ) {
		foreach ( sm_user_skills( $id ) as $skill => $lvl ) {
			$dist[ $skill ] = isset( $dist[ $skill ] ) ? $dist[ $skill ] + 1 : 1;
		}
	}
	arsort( $dist );
	$max  = $dist ? max( $dist ) : 1;
	$bars = '';
	foreach ( $dist as $skill => $n ) {
		$bars .= '<div class="sm-bar-row"><span class="sm-bar-label">' . esc_html( sm_skill_name( $skill ) ) . '</span>' . sm_progress( $n / $max * 100 ) . '<span class="sm-bar-val">' . (int) $n . '</span></div>';
	}
	$head = '<div class="sm-report-head"><p class="sm-muted">' . esc_html( sprintf( __( 'Generated %s', 'skillmatch' ), sm_date( current_time( 'mysql' ), true ) ) ) . '</p><button type="button" class="sm-btn sm-btn-ghost sm-print" onclick="window.print()">' . esc_html__( 'Print / Save PDF', 'skillmatch' ) . '</button></div>';
	$cols = array( __( 'Team', 'skillmatch' ), __( 'Supervisor', 'skillmatch' ), __( 'Project', 'skillmatch' ), __( 'Progress', 'skillmatch' ), __( 'Tasks', 'skillmatch' ), __( 'Overdue', 'skillmatch' ), __( 'Risk', 'skillmatch' ) );
	return sm_wrap( $head . sm_card( __( 'System-wide project report', 'skillmatch' ), $rows ? '<div class="sm-table-wrap"><table class="sm-table stack"><thead><tr><th>' . implode( '</th><th>', array_map( 'esc_html', $cols ) ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>' : sm_empty( __( 'No teams yet.', 'skillmatch' ) ) )
		. sm_card( __( 'Student skill distribution', 'skillmatch' ), $bars ? $bars : sm_empty( __( 'No skills recorded yet.', 'skillmatch' ) ) ) );
} );
