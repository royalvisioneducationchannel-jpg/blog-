<?php
/**
 * SUPERVISOR PORTAL
 * [sm_supervisor_teams]     list of assigned teams, or one team in detail when ?team=ID is in the URL
 * [sm_supervisor_approvals] project selection requests waiting for a decision
 * [sm_supervisor_reviews]   task submissions waiting for review
 * [sm_supervisor_meetings]  schedule review meetings and write meeting notes
 * Every function checks sm_can_supervise_team() so a supervisor can only open their own teams.
 */
defined( 'ABSPATH' ) || exit;

function sm_supervisor_team_ids( $uid ) {
	return array_map( function ( $t ) {
		return (int) $t->id;
	}, sm_supervisor_teams( $uid ) );
}

/* ------------------------------------------------------------------ */
/* Teams list + team detail                                            */
/* ------------------------------------------------------------------ */

add_shortcode( 'sm_supervisor_teams', function () {
	if ( ! current_user_can( 'sm_supervise' ) ) {
		return '';
	}
	$uid     = get_current_user_id();
	$team_id = sm_get_param( 'team' );
	if ( $team_id ) {
		if ( ! sm_can_supervise_team( $team_id, $uid ) ) {
			return sm_wrap( '<div class="sm-alert sm-alert-err">' . esc_html__( 'You are not the supervisor of this team.', 'skillmatch' ) . '</div>' );
		}
		return sm_wrap( isset( $_GET['report'] ) ? sm_render_weekly_report( $team_id ) : sm_render_supervisor_team( $team_id ) );
	}
	$teams = sm_supervisor_teams( $uid );
	if ( ! $teams ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'No teams are assigned to you yet. The administrator assigns teams to supervisors.', 'skillmatch' ) ) ) );
	}
	$cards = '';
	foreach ( $teams as $t ) {
		$s      = sm_progress_stats( $t->id );
		$risk   = sm_team_risk( $t->id );
		$cards .= '<a class="sm-card sm-team-card" href="' . esc_url( add_query_arg( 'team', $t->id ) ) . '"><div class="sm-card-head"><h3>' . esc_html( $t->name ) . '</h3>' . sm_risk_badge( $risk ) . '</div>'
			. '<p class="sm-muted">' . esc_html( $t->project_id ? get_the_title( $t->project_id ) : __( 'No project selected', 'skillmatch' ) ) . '</p>'
			. '<div class="sm-tags-top">' . sm_project_status_badge( $t ) . sm_badge( sprintf( _n( '%d member', '%d members', count( sm_team_member_ids( $t->id ) ), 'skillmatch' ), count( sm_team_member_ids( $t->id ) ) ) ) . '</div>'
			. sm_progress( $s['percent'] ) . '<small>' . esc_html( sprintf( __( '%1$d%% complete · %2$d overdue · %3$d to review', 'skillmatch' ), $s['percent'], $s['overdue'], $s['submitted'] ) ) . '</small></a>';
	}
	return sm_wrap( '<div class="sm-card-grid">' . $cards . '</div>' );
} );

function sm_render_supervisor_team( $team_id ) {
	global $wpdb;
	$team = sm_get_team( $team_id );
	$risk = sm_team_risk( $team_id );
	$nav  = array( 'overview' => __( 'Overview', 'skillmatch' ), 'project' => __( 'Project', 'skillmatch' ), 'tasks' => __( 'Tasks', 'skillmatch' ), 'progress' => __( 'Progress', 'skillmatch' ), 'workspace' => __( 'Workspace', 'skillmatch' ), 'meetings' => __( 'Milestones & meetings', 'skillmatch' ) );
	$tabs = '<nav class="sm-subnav" aria-label="' . esc_attr__( 'Team sections', 'skillmatch' ) . '">';
	foreach ( $nav as $k => $label ) {
		$tabs .= '<a href="#sm-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</a>';
	}
	$tabs .= '<a href="' . esc_url( add_query_arg( array( 'team' => $team_id, 'report' => 'weekly' ) ) ) . '">' . esc_html__( 'Weekly report', 'skillmatch' ) . '</a></nav>';

	$head = '<div class="sm-page-head"><div><a class="sm-back" href="' . esc_url( remove_query_arg( array( 'team', 'report' ) ) ) . '">← ' . esc_html__( 'All teams', 'skillmatch' ) . '</a><h2>' . esc_html( $team->name ) . '</h2>'
		. '<div class="sm-tags-top">' . sm_team_status_badge( $team ) . sm_project_status_badge( $team ) . sm_risk_badge( $risk ) . '</div>'
		. ( $risk['reasons'] ? '<p class="sm-muted">' . esc_html( implode( ' · ', $risk['reasons'] ) ) . '</p>' : '' ) . '</div></div>' . $tabs;

	// Overview: members + skills.
	$members = '';
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		$u        = get_userdata( $m );
		$members .= '<div class="sm-member">' . sm_avatar( $m, 48 ) . '<div class="sm-grow"><strong>' . esc_html( sm_user_name( $m ) ) . '</strong><small>'
			. esc_html( implode( ' · ', array_filter( array( (int) $team->leader_id === $m ? __( 'Leader', 'skillmatch' ) : '', get_user_meta( $m, 'sm_reg_no', true ), get_user_meta( $m, 'sm_department', true ), get_user_meta( $m, 'sm_semester', true ), $u ? $u->user_email : '' ) ) ) ) . '</small>'
			. sm_skill_chips( $m ) . ( get_user_meta( $m, 'sm_experience', true ) ? '<p class="sm-muted">' . esc_html( get_user_meta( $m, 'sm_experience', true ) ) . '</p>' : '' ) . '</div>'
			. sm_button_form( 'remove_member', array( 'team' => $team_id, 'user' => $m ), __( 'Remove', 'skillmatch' ), 'sm-link sm-link-danger', __( 'Remove this student from the team?', 'skillmatch' ) ) . '</div>';
	}
	$html = $head . '<div id="sm-overview">' . sm_card( __( 'Team members and skills', 'skillmatch' ), '<div class="sm-members">' . $members . '</div>' ) . sm_render_team_analysis( $team_id ) . '</div>';

	// Project: pending request or recommendations.
	$html   .= '<div id="sm-project">';
	$pending = sm_pending_request( $team_id );
	if ( $pending ) {
		$html .= sm_render_request( $pending );
	} elseif ( 'approved' === $team->project_status ) {
		$r     = sm_score_project( $team->project_id, $team_id );
		$html .= $r ? sm_render_project_card( $r ) : '';
	} else {
		$recos = '';
		foreach ( sm_recommend_projects( $team_id ) as $r ) {
			$recos .= sm_render_project_card( $r );
		}
		$html .= sm_card( __( 'Recommended projects for this team', 'skillmatch' ), $recos ? '<div class="sm-reco-list">' . $recos . '</div>' : sm_empty( __( 'No recommendations yet (team skills missing).', 'skillmatch' ) ) );
	}
	$html .= '</div>';

	// Tasks.
	$html .= '<div id="sm-tasks">';
	if ( 'approved' === $team->project_status ) {
		if ( ! sm_team_tasks( $team_id ) ) {
			$html .= sm_render_distribution( $team_id );
		}
		$html .= sm_render_task_manager( $team_id ) . sm_render_task_form( $team_id );
		$subs  = $wpdb->get_results( $wpdb->prepare( 'SELECT s.* FROM ' . sm_table( 'submissions' ) . ' s JOIN ' . sm_table( 'tasks' ) . " t ON t.id = s.task_id WHERE t.team_id = %d AND s.status = 'submitted' ORDER BY s.id ASC", $team_id ) );
		foreach ( $subs as $s ) {
			$html .= sm_render_review_item( $s );
		}
	} else {
		$html .= sm_card( __( 'Tasks', 'skillmatch' ), sm_empty( __( 'Tasks can be distributed after you approve a project for this team.', 'skillmatch' ) ) );
	}
	$html .= '</div>';

	$html .= '<div id="sm-progress">' . sm_render_progress( $team_id ) . sm_render_contribution_table( $team_id ) . '</div>';
	$html .= '<div id="sm-workspace"><div class="sm-split sm-split-wide"><div>' . sm_render_chat( $team_id ) . '</div><div>' . sm_render_files( $team_id ) . sm_render_repository( $team_id ) . '</div></div>' . sm_render_weekly_updates( $team_id, false ) . '</div>';
	$html .= '<div id="sm-meetings"><div class="sm-split">' . sm_render_milestone_manager( $team_id ) . sm_render_meetings( $team_id ) . '</div></div>';
	return $html;
}

/* ------------------------------------------------------------------ */
/* Project approvals                                                   */
/* ------------------------------------------------------------------ */

function sm_render_request( $req ) {
	$team = sm_get_team( $req->team_id );
	$r    = sm_score_project( $req->project_id, $req->team_id );
	$form = '<form method="post" class="sm-form">' . sm_form_fields( 'decide_request' ) . '<input type="hidden" name="request" value="' . (int) $req->id . '">'
		. '<label class="sm-block">' . esc_html__( 'Feedback to the team', 'skillmatch' ) . '<textarea name="feedback" rows="2"></textarea></label>'
		. '<div class="sm-actions"><button class="sm-btn" name="decision" value="approved">' . esc_html__( 'Approve project', 'skillmatch' ) . '</button>'
		. '<button class="sm-btn sm-btn-danger" name="decision" value="rejected">' . esc_html__( 'Reject', 'skillmatch' ) . '</button></div></form>';
	$intro = '<p>' . wp_kses_post( sprintf( __( '<strong>%1$s</strong> requested this project on %2$s.', 'skillmatch' ), esc_html( $team->name ), esc_html( sm_date( $req->created_at ) ) ) ) . ( $req->note ? ' “' . esc_html( $req->note ) . '”' : '' ) . '</p>';
	return '<div class="sm-request">' . $intro . ( $r ? sm_render_project_card( $r, $form ) : $form ) . '</div>';
}

add_shortcode( 'sm_supervisor_approvals', function () {
	if ( ! current_user_can( 'sm_supervise' ) ) {
		return '';
	}
	global $wpdb;
	$ids = sm_supervisor_team_ids( get_current_user_id() );
	if ( ! $ids ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'No teams assigned.', 'skillmatch' ) ) ) );
	}
	$in   = implode( ',', array_map( 'intval', $ids ) );
	$reqs = $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'project_requests' ) . " WHERE status = 'pending' AND team_id IN ($in) ORDER BY id ASC" ); // ids are cast to int above
	$html = '';
	foreach ( $reqs as $req ) {
		$html .= sm_render_request( $req );
	}
	$done = $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'project_requests' ) . " WHERE status <> 'pending' AND team_id IN ($in) ORDER BY reviewed_at DESC LIMIT 10" );
	$hist = '';
	foreach ( $done as $d ) {
		$team  = sm_get_team( $d->team_id );
		$hist .= '<li class="sm-list-row"><span><strong>' . esc_html( $team ? $team->name : '#' . $d->team_id ) . '</strong> — ' . esc_html( get_the_title( $d->project_id ) ) . '</span>' . sm_badge( ucfirst( $d->status ), 'approved' === $d->status ? 'ok' : 'danger' ) . '</li>';
	}
	return sm_wrap( ( $html ? $html : sm_card( '', sm_empty( __( 'No project requests are waiting for you.', 'skillmatch' ) ) ) ) . ( $hist ? sm_card( __( 'Recent decisions', 'skillmatch' ), '<ul class="sm-list">' . $hist . '</ul>' ) : '' ) );
} );

function sm_do_decide_request( $uid ) {
	global $wpdb;
	$req = sm_get( 'project_requests', absint( sm_post( 'request' ) ) );
	if ( ! $req || 'pending' !== $req->status || ! sm_can_supervise_team( $req->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$decision = 'approved' === sm_post( 'decision' ) ? 'approved' : 'rejected';
	if ( 'approved' === $decision && sm_project_taken_by( $req->project_id, $req->team_id ) ) {
		sm_back( __( 'This project is already approved for another team.', 'skillmatch' ), 'err' );
	}
	sm_update( 'project_requests', $req->id, array( 'status' => $decision, 'feedback' => sm_post_textarea( 'feedback' ), 'reviewed_by' => $uid, 'reviewed_at' => current_time( 'mysql' ) ) );
	sm_update( 'teams', $req->team_id, array( 'project_status' => $decision, 'project_id' => $req->project_id ) );
	if ( 'approved' === $decision ) {
		// One project, one team: close other teams' pending requests for the same project.
		$others = $wpdb->get_results( $wpdb->prepare( 'SELECT id, team_id FROM ' . sm_table( 'project_requests' ) . " WHERE project_id = %d AND status = 'pending' AND team_id <> %d", $req->project_id, $req->team_id ) );
		foreach ( $others as $o ) {
			sm_update( 'project_requests', $o->id, array( 'status' => 'rejected', 'feedback' => __( 'This project was approved for another team.', 'skillmatch' ), 'reviewed_at' => current_time( 'mysql' ) ) );
			sm_update( 'teams', $o->team_id, array( 'project_status' => 'rejected' ) );
		}
	}
	sm_log( $req->team_id, sprintf( '%1$s %2$s the project "%3$s"', sm_user_name( $uid ), $decision, get_the_title( $req->project_id ) ), 'project' );
	foreach ( sm_team_member_ids( $req->team_id ) as $m ) {
		$u = get_userdata( $m );
		if ( $u ) {
			wp_mail( $u->user_email, __( 'SkillMatch: project decision', 'skillmatch' ), sprintf( __( "Your project request \"%1\$s\" was %2\$s.\n%3\$s", 'skillmatch' ), get_the_title( $req->project_id ), $decision, sm_page_url( 'student_projects' ) ) );
		}
	}
	$url = 'approved' === $decision ? sm_page_url( 'sup_teams', array( 'team' => $req->team_id ) ) . '#sm-tasks' : '';
	sm_back( 'approved' === $decision ? __( 'Project approved. Review the suggested task distribution below.', 'skillmatch' ) : __( 'Project rejected.', 'skillmatch' ), 'ok', $url );
}

/* ------------------------------------------------------------------ */
/* Reviews                                                             */
/* ------------------------------------------------------------------ */

add_shortcode( 'sm_supervisor_reviews', function () {
	if ( ! current_user_can( 'sm_supervise' ) ) {
		return '';
	}
	global $wpdb;
	$ids = sm_supervisor_team_ids( get_current_user_id() );
	if ( ! $ids ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'No teams assigned.', 'skillmatch' ) ) ) );
	}
	$in   = implode( ',', array_map( 'intval', $ids ) );
	$subs = $wpdb->get_results( 'SELECT s.* FROM ' . sm_table( 'submissions' ) . ' s JOIN ' . sm_table( 'tasks' ) . " t ON t.id = s.task_id WHERE s.status = 'submitted' AND t.team_id IN ($in) ORDER BY s.id ASC" );
	$html = '';
	foreach ( $subs as $s ) {
		$html .= sm_render_review_item( $s );
	}
	return sm_wrap( $html ? $html : sm_card( '', sm_empty( __( 'Nothing to review. 🎉', 'skillmatch' ) ) ) );
} );

/* ------------------------------------------------------------------ */
/* Milestones                                                          */
/* ------------------------------------------------------------------ */

function sm_render_milestone_manager( $team_id ) {
	$rows = '';
	foreach ( sm_team_milestones( $team_id ) as $m ) {
		$rows .= '<li class="sm-list-row"><span>' . ( 'done' === $m->status ? '✅ ' : '⬜ ' ) . esc_html( $m->title ) . ' <small>' . esc_html( sm_date( $m->due_date ) ) . '</small></span><span class="sm-actions">'
			. sm_button_form( 'toggle_milestone', array( 'milestone' => $m->id ), 'done' === $m->status ? __( 'Reopen', 'skillmatch' ) : __( 'Mark done', 'skillmatch' ), 'sm-link' )
			. sm_button_form( 'delete_milestone', array( 'milestone' => $m->id ), __( 'Delete', 'skillmatch' ), 'sm-link sm-link-danger', __( 'Delete milestone?', 'skillmatch' ) ) . '</span></li>';
	}
	$form = '<form method="post" class="sm-form sm-inline-fields">' . sm_form_fields( 'add_milestone' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '">'
		. '<input name="title" required placeholder="' . esc_attr__( 'e.g. Proposal defence', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Milestone title', 'skillmatch' ) . '"><input type="date" name="due_date" aria-label="' . esc_attr__( 'Milestone date', 'skillmatch' ) . '">'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Add', 'skillmatch' ) . '</button></form>';
	return sm_card( __( 'Project milestones', 'skillmatch' ), $form . ( $rows ? '<ul class="sm-list">' . $rows . '</ul>' : '' ) );
}

function sm_do_add_milestone( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	if ( ! sm_can_supervise_team( $team_id, $uid ) || '' === sm_post( 'title' ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_insert( 'milestones', array( 'team_id' => $team_id, 'title' => sm_post( 'title' ), 'due_date' => sm_clean_date( sm_post( 'due_date' ) ), 'status' => 'open' ) );
	sm_log( $team_id, sprintf( 'Milestone added: %s', sm_post( 'title' ) ), 'milestone' );
	sm_back( __( 'Milestone added.', 'skillmatch' ) );
}

function sm_do_toggle_milestone( $uid ) {
	$m = sm_get( 'milestones', absint( sm_post( 'milestone' ) ) );
	if ( ! $m || ! sm_can_supervise_team( $m->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_update( 'milestones', $m->id, array( 'status' => 'done' === $m->status ? 'open' : 'done' ) );
	sm_back( __( 'Milestone updated.', 'skillmatch' ) );
}

function sm_do_delete_milestone( $uid ) {
	$m = sm_get( 'milestones', absint( sm_post( 'milestone' ) ) );
	if ( ! $m || ! sm_can_supervise_team( $m->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_delete( 'milestones', $m->id );
	sm_back( __( 'Milestone deleted.', 'skillmatch' ) );
}

/* ------------------------------------------------------------------ */
/* Meetings                                                            */
/* ------------------------------------------------------------------ */

function sm_render_meetings( $team_id = 0 ) {
	global $wpdb;
	$uid = get_current_user_id();
	$ids = $team_id ? array( $team_id ) : sm_supervisor_team_ids( $uid );
	if ( ! $ids ) {
		return sm_card( __( 'Review meetings', 'skillmatch' ), sm_empty( __( 'No teams assigned.', 'skillmatch' ) ) );
	}
	$in       = implode( ',', array_map( 'intval', $ids ) );
	$meetings = $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'meetings' ) . " WHERE team_id IN ($in) ORDER BY meeting_at DESC LIMIT 30" );
	$teams    = array();
	foreach ( $ids as $id ) {
		$t            = sm_get_team( $id );
		$teams[ $id ] = $t ? $t->name : '#' . $id;
	}
	$form = '<form method="post" class="sm-form">' . sm_form_fields( 'schedule_meeting' ) . '<div class="sm-grid-2">'
		. ( $team_id ? '<input type="hidden" name="team" value="' . (int) $team_id . '">' : '<label>' . esc_html__( 'Team', 'skillmatch' ) . sm_select( 'team', $teams, '', true, 'required' ) . '</label>' )
		. '<label>' . esc_html__( 'Date and time', 'skillmatch' ) . ' *<input type="datetime-local" name="meeting_at" required></label></div>'
		. '<label class="sm-block">' . esc_html__( 'Agenda', 'skillmatch' ) . '<input name="agenda" maxlength="200"></label>'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Schedule meeting', 'skillmatch' ) . '</button></form>';
	$list = '';
	$now  = current_time( 'mysql' );
	foreach ( $meetings as $m ) {
		$past  = $m->meeting_at < $now;
		$list .= '<li><div class="sm-tl-head"><strong>' . esc_html( sm_date( $m->meeting_at, true ) ) . '</strong>' . ( $team_id ? '' : ' · ' . esc_html( $teams[ $m->team_id ] ) ) . ' ' . sm_badge( $past ? __( 'Held', 'skillmatch' ) : __( 'Upcoming', 'skillmatch' ), $past ? 'neutral' : 'info' ) . '</div>'
			. ( $m->agenda ? '<p>' . esc_html( $m->agenda ) . '</p>' : '' )
			. ( current_user_can( 'sm_supervise' ) ? '<form method="post" class="sm-form">' . sm_form_fields( 'meeting_notes' ) . '<input type="hidden" name="meeting" value="' . (int) $m->id . '"><textarea name="notes" rows="2" placeholder="' . esc_attr__( 'Meeting notes', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Meeting notes', 'skillmatch' ) . '">' . esc_textarea( $m->notes ) . '</textarea><button class="sm-btn sm-btn-sm" type="submit">' . esc_html__( 'Save notes', 'skillmatch' ) . '</button></form>' : ( $m->notes ? '<p class="sm-feedback">' . nl2br( esc_html( $m->notes ) ) . '</p>' : '' ) )
			. '</li>';
	}
	return sm_card( __( 'Review meetings', 'skillmatch' ), $form . ( $list ? '<ul class="sm-timeline">' . $list . '</ul>' : '' ) );
}

add_shortcode( 'sm_supervisor_meetings', function () {
	return current_user_can( 'sm_supervise' ) ? sm_wrap( sm_render_meetings() ) : '';
} );

function sm_do_schedule_meeting( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	$when    = sm_post( 'meeting_at' );
	if ( ! sm_can_supervise_team( $team_id, $uid ) || ! strtotime( $when ) ) {
		sm_back( __( 'Choose a team and a valid date.', 'skillmatch' ), 'err' );
	}
	sm_insert( 'meetings', array( 'team_id' => $team_id, 'supervisor_id' => $uid, 'meeting_at' => gmdate( 'Y-m-d H:i:s', strtotime( $when ) ), 'agenda' => sm_post( 'agenda' ) ) );
	sm_log( $team_id, sprintf( 'Review meeting scheduled for %s', sm_date( $when, true ) ), 'meeting' );
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		$u = get_userdata( $m );
		if ( $u ) {
			wp_mail( $u->user_email, __( 'SkillMatch: review meeting scheduled', 'skillmatch' ), sprintf( __( "Your supervisor scheduled a review meeting on %1\$s.\nAgenda: %2\$s", 'skillmatch' ), sm_date( $when, true ), sm_post( 'agenda' ) ) );
		}
	}
	sm_back( __( 'Meeting scheduled and team notified.', 'skillmatch' ) );
}

function sm_do_meeting_notes( $uid ) {
	$m = sm_get( 'meetings', absint( sm_post( 'meeting' ) ) );
	if ( ! $m || ! sm_can_supervise_team( $m->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_update( 'meetings', $m->id, array( 'notes' => sm_post_textarea( 'notes' ) ) );
	sm_back( __( 'Notes saved.', 'skillmatch' ) );
}

/** Student read-only list of their meetings. */
function sm_student_meetings( $team_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'meetings' ) . ' WHERE team_id = %d AND meeting_at >= %s ORDER BY meeting_at ASC LIMIT 3', $team_id, current_time( 'mysql' ) ) );
}

/* ------------------------------------------------------------------ */
/* Weekly progress report (printable)                                  */
/* ------------------------------------------------------------------ */

function sm_render_weekly_report( $team_id ) {
	global $wpdb;
	$team  = sm_get_team( $team_id );
	$since = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 7 * DAY_IN_SECONDS );
	$s     = sm_progress_stats( $team_id );
	$risk  = sm_team_risk( $team_id );
	$done  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'tasks' ) . " WHERE team_id = %d AND status = 'completed' AND completed_at >= %s", $team_id, $since ) );
	$log   = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'activity' ) . ' WHERE team_id = %d AND created_at >= %s ORDER BY id DESC LIMIT 40', $team_id, $since ) );

	$completed = '';
	foreach ( $done as $t ) {
		$completed .= '<li>' . esc_html( $t->title . ' — ' . sm_user_name( $t->assigned_to ) ) . '</li>';
	}
	$activity = '';
	foreach ( $log as $a ) {
		$activity .= '<li><small>' . esc_html( sm_date( $a->created_at, true ) ) . '</small> ' . esc_html( $a->message ) . '</li>';
	}
	$body = '<div class="sm-report-head"><div><h2>' . esc_html( sprintf( __( 'Weekly progress report — %s', 'skillmatch' ), $team->name ) ) . '</h2><p class="sm-muted">'
		. esc_html( sprintf( __( 'Project: %1$s · Period: %2$s – %3$s · Supervisor: %4$s', 'skillmatch' ), $team->project_id ? get_the_title( $team->project_id ) : '—', sm_date( $since ), sm_date( current_time( 'mysql' ) ), sm_user_name( $team->supervisor_id ) ) ) . '</p></div>'
		. '<button type="button" class="sm-btn sm-btn-ghost sm-print" onclick="window.print()">' . esc_html__( 'Print / Save PDF', 'skillmatch' ) . '</button></div>'
		. '<div class="sm-stats">' . sm_stat( __( 'Overall progress', 'skillmatch' ), $s['percent'] . '%', '◔' ) . sm_stat( __( 'Completed this week', 'skillmatch' ), count( $done ), '✓', 'ok' ) . sm_stat( __( 'Overdue', 'skillmatch' ), $s['overdue'], '!', 'danger' ) . sm_stat( __( 'Risk', 'skillmatch' ), $risk['level'], '⚑', 'warn' ) . '</div>'
		. '<h3>' . esc_html__( 'Tasks completed this week', 'skillmatch' ) . '</h3>' . ( $completed ? '<ul>' . $completed . '</ul>' : '<p class="sm-muted">' . esc_html__( 'None.', 'skillmatch' ) . '</p>' )
		. '<h3>' . esc_html__( 'Activity', 'skillmatch' ) . '</h3>' . ( $activity ? '<ul class="sm-activity">' . $activity . '</ul>' : '<p class="sm-muted">' . esc_html__( 'No activity.', 'skillmatch' ) . '</p>' );
	return '<a class="sm-back" href="' . esc_url( remove_query_arg( 'report' ) ) . '">← ' . esc_html__( 'Back to team', 'skillmatch' ) . '</a>' . sm_card( '', $body, 'sm-report' ) . sm_render_contribution_table( $team_id ) . sm_render_weekly_updates( $team_id, false );
}
