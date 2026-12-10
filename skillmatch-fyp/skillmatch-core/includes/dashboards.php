<?php
/**
 * Overview widgets for the Student and Supervisor dashboards + Deadline Alerts.
 * Deadline alerts appear on the dashboards (always) and are emailed once a day by WP-Cron
 * (SkillMatch → Settings → "Deadline alert emails").
 */
defined( 'ABSPATH' ) || exit;

/** Alerts for one student, newest problems first. */
function sm_student_alerts( $uid ) {
	global $wpdb;
	$alerts  = array();
	$team_id = sm_user_team_id( $uid );
	foreach ( sm_user_invitations( $uid ) as $inv ) {
		$alerts[] = array( 'info', sprintf( __( 'You are invited to join "%s".', 'skillmatch' ), $inv->name ), sm_page_url( 'student_team' ) );
	}
	if ( ! $team_id ) {
		return $alerts;
	}
	$tomorrow = gmdate( 'Y-m-d', current_time( 'timestamp' ) + 2 * DAY_IN_SECONDS );
	foreach ( sm_team_tasks( $team_id, $uid ) as $t ) {
		if ( sm_task_overdue( $t ) ) {
			$alerts[] = array( 'err', sprintf( __( 'Overdue: "%1$s" was due %2$s.', 'skillmatch' ), $t->title, sm_date( $t->due_date ) ), sm_page_url( 'student_tasks' ) );
		} elseif ( 'completed' !== $t->status && $t->due_date && $t->due_date <= $tomorrow ) {
			$alerts[] = array( 'warn', sprintf( __( 'Due soon: "%1$s" on %2$s.', 'skillmatch' ), $t->title, sm_date( $t->due_date ) ), sm_page_url( 'student_tasks' ) );
		}
		if ( 'revision' === $t->status ) {
			$alerts[] = array( 'warn', sprintf( __( 'Your supervisor asked for changes on "%s".', 'skillmatch' ), $t->title ), sm_page_url( 'student_tasks' ) );
		}
	}
	$team = sm_get_team( $team_id );
	if ( 'approved' === $team->project_status && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d AND user_id = %d AND week_start = %s', $team_id, $uid, sm_week_start() ) ) ) {
		$alerts[] = array( 'info', __( 'Submit your weekly progress update.', 'skillmatch' ), sm_page_url( 'student_workspace' ) );
	}
	foreach ( sm_student_meetings( $team_id ) as $m ) {
		$alerts[] = array( 'info', sprintf( __( 'Review meeting: %s', 'skillmatch' ), sm_date( $m->meeting_at, true ) . ( $m->agenda ? ' — ' . $m->agenda : '' ) ), '' );
	}
	return $alerts;
}

function sm_render_alerts( array $alerts ) {
	if ( ! $alerts ) {
		return '<div class="sm-alert sm-alert-ok">' . esc_html__( 'All caught up — no alerts.', 'skillmatch' ) . '</div>';
	}
	$html = '<ul class="sm-alerts">';
	foreach ( $alerts as $a ) {
		$text  = esc_html( $a[1] );
		$html .= '<li class="sm-alert sm-alert-' . esc_attr( $a[0] ) . '">' . ( $a[2] ? '<a href="' . esc_url( $a[2] ) . '">' . $text . ' →</a>' : $text ) . '</li>';
	}
	return $html . '</ul>';
}

add_shortcode( 'sm_student_overview', function () {
	if ( ! current_user_can( 'sm_student' ) ) {
		return '';
	}
	global $wpdb;
	$uid     = get_current_user_id();
	$team_id = sm_user_team_id( $uid );
	$team    = sm_get_team( $team_id );
	$mine    = $team_id ? sm_progress_stats( $team_id, $uid ) : null;
	$all     = $team_id ? sm_progress_stats( $team_id ) : null;

	$stats = '<div class="sm-stats">'
		. sm_stat( __( 'Team progress', 'skillmatch' ), $all ? $all['percent'] . '%' : '—', '◔' )
		. sm_stat( __( 'My open tasks', 'skillmatch' ), $mine ? $mine['pending'] : 0, '☐', 'info' )
		. sm_stat( __( 'Completed by me', 'skillmatch' ), $mine ? $mine['completed'] : 0, '✓', 'ok' )
		. sm_stat( __( 'Overdue', 'skillmatch' ), $mine ? $mine['overdue'] : 0, '!', 'danger' ) . '</div>';

	// Getting-started checklist.
	$steps = array(
		array( (bool) sm_user_skills( $uid ), __( 'Add your skills', 'skillmatch' ), sm_page_url( 'student_profile' ) ),
		array( (bool) $team_id, __( 'Create or join a team', 'skillmatch' ), sm_page_url( 'student_team' ) ),
		array( $team && in_array( $team->project_status, array( 'requested', 'approved' ), true ), __( 'Request a recommended project', 'skillmatch' ), sm_page_url( 'student_projects' ) ),
		array( $team && 'approved' === $team->project_status, __( 'Get supervisor approval', 'skillmatch' ), sm_page_url( 'student_projects' ) ),
		array( $mine && $mine['completed'] > 0, __( 'Complete your first task', 'skillmatch' ), sm_page_url( 'student_tasks' ) ),
	);
	$check = '<ol class="sm-steps">';
	foreach ( $steps as $s ) {
		$check .= '<li class="' . ( $s[0] ? 'is-done' : '' ) . '"><a href="' . esc_url( $s[2] ) . '">' . esc_html( $s[1] ) . '</a></li>';
	}
	$check .= '</ol>';

	$team_box = $team ? '<p><strong>' . esc_html( $team->name ) . '</strong></p><div class="sm-tags-top">' . sm_team_status_badge( $team ) . sm_project_status_badge( $team ) . '</div>'
		. '<p class="sm-muted">' . esc_html( $team->project_id ? get_the_title( $team->project_id ) : __( 'No project yet', 'skillmatch' ) ) . '</p>' . ( $all ? sm_progress( $all['percent'] ) : '' )
		. '<p class="sm-muted">' . esc_html__( 'Supervisor:', 'skillmatch' ) . ' ' . esc_html( $team->supervisor_id ? sm_user_name( $team->supervisor_id ) : '—' ) . '</p>'
		: sm_empty( __( 'You are not in a team yet.', 'skillmatch' ), '<a class="sm-btn sm-btn-sm" href="' . esc_url( sm_page_url( 'student_team' ) ) . '">' . esc_html__( 'Create a team', 'skillmatch' ) . '</a>' );

	$log = '';
	if ( $team_id ) {
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'activity' ) . ' WHERE team_id = %d ORDER BY id DESC LIMIT 8', $team_id ) ) as $a ) {
			$log .= '<li><small>' . esc_html( sm_date( $a->created_at, true ) ) . '</small> ' . esc_html( $a->message ) . '</li>';
		}
	}
	return sm_wrap( $stats . '<div class="sm-split">' . sm_card( __( 'Alerts & deadlines', 'skillmatch' ), sm_render_alerts( sm_student_alerts( $uid ) ) ) . sm_card( __( 'My team', 'skillmatch' ), $team_box ) . '</div>'
		. '<div class="sm-split">' . sm_card( __( 'Getting started', 'skillmatch' ), $check ) . sm_card( __( 'Recent team activity', 'skillmatch' ), $log ? '<ul class="sm-activity">' . $log . '</ul>' : sm_empty( __( 'No activity yet.', 'skillmatch' ) ) ) . '</div>' );
} );

add_shortcode( 'sm_supervisor_overview', function () {
	if ( ! current_user_can( 'sm_supervise' ) ) {
		return '';
	}
	global $wpdb;
	$uid      = get_current_user_id();
	$teams    = sm_supervisor_teams( $uid );
	$students = $active = $completed = $pending_sub = $overdue = 0;
	$rows     = '';
	foreach ( $teams as $t ) {
		$s            = sm_progress_stats( $t->id );
		$r            = sm_team_risk( $t->id );
		$students    += count( sm_team_member_ids( $t->id ) );
		$active      += ( 'approved' === $t->project_status && 'completed' !== $t->status ) ? 1 : 0;
		$completed   += 'completed' === $t->status ? 1 : 0;
		$pending_sub += $s['submitted'];
		$overdue     += $s['overdue'];
		$rows        .= '<tr><td data-l="' . esc_attr__( 'Team', 'skillmatch' ) . '"><a href="' . esc_url( sm_page_url( 'sup_teams', array( 'team' => $t->id ) ) ) . '"><strong>' . esc_html( $t->name ) . '</strong></a><small>' . esc_html( $t->project_id ? get_the_title( $t->project_id ) : __( 'No project', 'skillmatch' ) ) . '</small></td>'
			. '<td data-l="' . esc_attr__( 'Progress', 'skillmatch' ) . '">' . sm_progress( $s['percent'] ) . '<small>' . (int) $s['percent'] . '%</small></td>'
			. '<td data-l="' . esc_attr__( 'To review', 'skillmatch' ) . '" class="num">' . (int) $s['submitted'] . '</td><td data-l="' . esc_attr__( 'Overdue', 'skillmatch' ) . '" class="num">' . (int) $s['overdue'] . '</td>'
			. '<td data-l="' . esc_attr__( 'Risk', 'skillmatch' ) . '">' . sm_risk_badge( $r ) . '</td></tr>';
	}
	$ids      = array_map( 'intval', wp_list_pluck( $teams, 'id' ) );
	$requests = $ids ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sm_table( 'project_requests' ) . " WHERE status = 'pending' AND team_id IN (" . implode( ',', $ids ) . ')' ) : 0;
	$stats    = '<div class="sm-stats">' . sm_stat( __( 'Assigned teams', 'skillmatch' ), count( $teams ), '👥' ) . sm_stat( __( 'Students', 'skillmatch' ), $students, '🎓', 'info' )
		. sm_stat( __( 'Active projects', 'skillmatch' ), $active, '🚀', 'ok' ) . sm_stat( __( 'Completed projects', 'skillmatch' ), $completed, '🏁', 'ok' )
		. sm_stat( __( 'Pending submissions', 'skillmatch' ), $pending_sub, '📥', 'primary' ) . sm_stat( __( 'Project requests', 'skillmatch' ), $requests, '⏳', 'warn' ) . sm_stat( __( 'Overdue tasks', 'skillmatch' ), $overdue, '!', 'danger' ) . '</div>';
	$table    = $rows ? '<div class="sm-table-wrap"><table class="sm-table stack"><thead><tr><th>' . esc_html__( 'Team', 'skillmatch' ) . '</th><th>' . esc_html__( 'Progress', 'skillmatch' ) . '</th><th>' . esc_html__( 'To review', 'skillmatch' ) . '</th><th>' . esc_html__( 'Overdue', 'skillmatch' ) . '</th><th>' . esc_html__( 'Risk', 'skillmatch' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>' : sm_empty( __( 'No teams assigned yet.', 'skillmatch' ) );
	return sm_wrap( $stats . sm_card( __( 'Team progress overview', 'skillmatch' ), $table ) );
} );

/* ------------------------------------------------------------------ */
/* Daily deadline alert emails (WP-Cron)                               */
/* ------------------------------------------------------------------ */

add_action( 'sm_daily_alerts', function () {
	global $wpdb;
	if ( ! get_option( 'sm_alert_emails', 1 ) ) {
		return;
	}
	$today    = current_time( 'Y-m-d' );
	$tomorrow = gmdate( 'Y-m-d', current_time( 'timestamp' ) + DAY_IN_SECONDS );
	$tasks    = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'tasks' ) . " WHERE status <> 'completed' AND due_date IS NOT NULL AND due_date <= %s", $tomorrow ) );
	$per_user = array();
	$per_sup  = array();
	foreach ( $tasks as $t ) {
		$line                             = ( $t->due_date < $today ? '[OVERDUE] ' : '[DUE TOMORROW] ' ) . $t->title . ' (' . $t->due_date . ')';
		$per_user[ (int) $t->assigned_to ][] = $line;
		$team                             = sm_get_team( $t->team_id );
		if ( $team && $team->supervisor_id && $t->due_date < $today ) {
			$per_sup[ (int) $team->supervisor_id ][] = $team->name . ': ' . $line . ' — ' . sm_user_name( $t->assigned_to );
		}
	}
	foreach ( array( $per_user, $per_sup ) as $group ) {
		foreach ( $group as $user_id => $lines ) {
			$u = get_userdata( $user_id );
			if ( $u ) {
				wp_mail( $u->user_email, __( 'SkillMatch: deadline alerts', 'skillmatch' ), implode( "\n", $lines ) . "\n\n" . sm_portal_home( $user_id ) );
			}
		}
	}
} );
