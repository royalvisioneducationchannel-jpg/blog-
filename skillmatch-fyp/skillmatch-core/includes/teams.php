<?php
/**
 * Team formation and team skill analysis.
 *
 * Tables: sm_teams (one row per team) and sm_team_members (one row per student per team).
 * Member status: invited -> active | rejected ; active -> left
 * Team status:   forming (fewer than the minimum members) -> active -> completed / archived
 * Rules: a student can be in ONE active team; team size between sm_team_min and sm_team_max (default 3-4).
 */
defined( 'ABSPATH' ) || exit;

function sm_team_limits() {
	return array( max( 1, (int) get_option( 'sm_team_min', 3 ) ), max( 1, (int) get_option( 'sm_team_max', 4 ) ) );
}

/** Update the team status from its member count. */
function sm_refresh_team_status( $team_id ) {
	$team = sm_get_team( $team_id );
	if ( ! $team || in_array( $team->status, array( 'completed', 'archived' ), true ) ) {
		return;
	}
	list( $min ) = sm_team_limits();
	sm_update( 'teams', $team_id, array( 'status' => count( sm_team_member_ids( $team_id ) ) >= $min ? 'active' : 'forming' ) );
}

function sm_team_status_badge( $team ) {
	$map = array( 'forming' => array( 'Forming', 'warn' ), 'active' => array( 'Active', 'ok' ), 'completed' => array( 'Completed', 'primary' ), 'archived' => array( 'Archived', 'neutral' ) );
	$s   = isset( $map[ $team->status ] ) ? $map[ $team->status ] : array( $team->status, 'neutral' );
	return sm_badge( $s[0], $s[1] );
}

function sm_project_status_badge( $team ) {
	$map = array( 'none' => array( 'No project yet', 'neutral' ), 'requested' => array( 'Awaiting supervisor', 'warn' ), 'approved' => array( 'Project approved', 'ok' ), 'rejected' => array( 'Proposal rejected', 'danger' ) );
	$s   = isset( $map[ $team->project_status ] ) ? $map[ $team->project_status ] : $map['none'];
	return sm_badge( $s[0], $s[1] );
}

/** Find a student by registration number, username or email. */
function sm_find_student( $needle ) {
	$needle = trim( $needle );
	$user   = get_user_by( 'login', $needle );
	if ( ! $user && is_email( $needle ) ) {
		$user = get_user_by( 'email', $needle );
	}
	if ( ! $user ) {
		$ids  = get_users( array( 'meta_key' => 'sm_reg_no', 'meta_value' => strtoupper( $needle ), 'number' => 1, 'fields' => 'ID' ) );
		$user = $ids ? get_userdata( $ids[0] ) : false;
	}
	return ( $user && user_can( $user, 'sm_student' ) ) ? $user : false;
}

/* ------------------------------------------------------------------ */
/* [sm_student_team]                                                   */
/* ------------------------------------------------------------------ */

add_shortcode( 'sm_student_team', function () {
	if ( ! current_user_can( 'sm_student' ) ) {
		return '';
	}
	$uid     = get_current_user_id();
	$team_id = sm_user_team_id( $uid );
	return sm_wrap( $team_id ? sm_render_team( $team_id, $uid ) : sm_render_no_team( $uid ) );
} );

function sm_render_no_team( $uid ) {
	$html    = '';
	$invites = sm_user_invitations( $uid );
	if ( $invites ) {
		$rows = '';
		foreach ( $invites as $inv ) {
			$rows .= '<li class="sm-list-row"><div><strong>' . esc_html( $inv->name ) . '</strong><small>' . esc_html( sprintf( __( 'Invited by %s', 'skillmatch' ), sm_user_name( $inv->leader_id ) ) ) . '</small></div><div class="sm-actions">'
				. sm_button_form( 'respond_invite', array( 'member_row' => $inv->id, 'answer' => 'accept' ), __( 'Accept', 'skillmatch' ) )
				. sm_button_form( 'respond_invite', array( 'member_row' => $inv->id, 'answer' => 'reject' ), __( 'Reject', 'skillmatch' ), 'sm-btn sm-btn-sm sm-btn-ghost' ) . '</div></li>';
		}
		$html .= sm_card( __( 'Team invitations', 'skillmatch' ), '<ul class="sm-list">' . $rows . '</ul>' );
	}
	list( $min, $max ) = sm_team_limits();
	$form  = '<form method="post" class="sm-form">' . sm_form_fields( 'create_team' );
	$form .= '<p class="sm-muted">' . esc_html( sprintf( __( 'You will be the team leader. Invite %1$d–%2$d students in total (including you).', 'skillmatch' ), $min, $max ) ) . '</p>';
	$form .= '<div class="sm-grid-2"><label>' . esc_html__( 'Team name', 'skillmatch' ) . ' *<input name="team_name" required maxlength="80"></label>';
	$form .= '<label>' . esc_html__( 'GitHub repository URL (optional)', 'skillmatch' ) . '<input type="url" name="repo_url" placeholder="https://github.com/team/project"></label></div>';
	$form .= '<button class="sm-btn" type="submit">' . esc_html__( 'Create team', 'skillmatch' ) . '</button></form>';
	return $html . sm_card( __( 'Create a project team', 'skillmatch' ), $form );
}

function sm_render_team( $team_id, $uid ) {
	$team    = sm_get_team( $team_id );
	$members = sm_team_member_ids( $team_id );
	$leader  = sm_is_team_leader( $team_id, $uid );
	list( $min, $max ) = sm_team_limits();

	$meta  = '<div class="sm-team-meta">' . sm_team_status_badge( $team ) . sm_project_status_badge( $team );
	$meta .= '<span>' . esc_html__( 'Supervisor:', 'skillmatch' ) . ' <strong>' . esc_html( $team->supervisor_id ? sm_user_name( $team->supervisor_id ) : __( 'Not assigned yet', 'skillmatch' ) ) . '</strong></span>';
	$meta .= '<span>' . esc_html( sprintf( __( '%1$d of %2$d members', 'skillmatch' ), count( $members ), $max ) ) . '</span></div>';
	if ( count( $members ) < $min ) {
		$meta .= '<div class="sm-alert sm-alert-warn">' . esc_html( sprintf( __( 'Your team needs at least %d members before it can request a project.', 'skillmatch' ), $min ) ) . '</div>';
	}

	$cards = '';
	foreach ( $members as $m ) {
		$tools = '';
		if ( $leader && $m !== $uid && 'approved' !== $team->project_status ) {
			$tools = sm_button_form( 'remove_member', array( 'team' => $team_id, 'user' => $m ), __( 'Remove', 'skillmatch' ), 'sm-link sm-link-danger', __( 'Remove this member from the team?', 'skillmatch' ) );
		}
		$cards .= '<div class="sm-member">' . sm_avatar( $m, 48 ) . '<div class="sm-grow"><strong>' . esc_html( sm_user_name( $m ) ) . '</strong><small>'
			. esc_html( ( (int) $team->leader_id === $m ? __( 'Team leader', 'skillmatch' ) : __( 'Member', 'skillmatch' ) ) . ' · ' . get_user_meta( $m, 'sm_reg_no', true ) ) . '</small>'
			. sm_skill_chips( $m ) . '</div>' . $tools . '</div>';
	}
	$body = $meta . '<div class="sm-members">' . $cards . '</div>';

	// Leader tools: invite + pending invitations.
	if ( $leader && 'approved' !== $team->project_status ) {
		global $wpdb;
		$pending = $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id FROM ' . sm_table( 'team_members' ) . " WHERE team_id = %d AND status = 'invited'", $team_id ) );
		if ( count( $members ) + count( $pending ) < $max ) {
			$body .= '<form method="post" class="sm-form sm-inline-fields">' . sm_form_fields( 'invite_member' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '">'
				. '<input name="who" required placeholder="' . esc_attr__( 'Registration no., username or email', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Student to invite', 'skillmatch' ) . '">'
				. '<button class="sm-btn" type="submit">' . esc_html__( 'Send invitation', 'skillmatch' ) . '</button></form>';
		}
		foreach ( $pending as $p ) {
			$body .= '<div class="sm-list-row sm-pending"><span>' . esc_html( sprintf( __( 'Invitation pending: %s', 'skillmatch' ), sm_user_name( $p->user_id ) ) ) . '</span>'
				. sm_button_form( 'cancel_invite', array( 'member_row' => $p->id ), __( 'Cancel', 'skillmatch' ), 'sm-link' ) . '</div>';
		}
	}
	if ( ! $leader && 'approved' !== $team->project_status ) {
		$body .= sm_button_form( 'leave_team', array( 'team' => $team_id ), __( 'Leave team', 'skillmatch' ), 'sm-link sm-link-danger', __( 'Leave this team?', 'skillmatch' ) );
	}

	$html = sm_card( $team->name, $body );
	return $html . sm_render_team_analysis( $team_id );
}

/* ------------------------------------------------------------------ */
/* Actions                                                             */
/* ------------------------------------------------------------------ */

function sm_do_create_team( $uid ) {
	if ( ! current_user_can( 'sm_student' ) || sm_user_team_id( $uid ) ) {
		sm_back( __( 'You are already in a team.', 'skillmatch' ), 'err' );
	}
	$name = sm_post( 'team_name' );
	if ( '' === $name ) {
		sm_back( __( 'Please enter a team name.', 'skillmatch' ), 'err' );
	}
	$team_id = sm_insert( 'teams', array(
		'name'           => mb_substr( $name, 0, 80 ),
		'leader_id'      => $uid,
		'status'         => 'forming',
		'project_status' => 'none',
		'repo_url'       => esc_url_raw( sm_post( 'repo_url' ) ),
	) );
	sm_insert( 'team_members', array( 'team_id' => $team_id, 'user_id' => $uid, 'role' => 'leader', 'status' => 'active' ) );
	sm_refresh_team_status( $team_id );
	sm_log( $team_id, sprintf( '%s created the team', sm_user_name( $uid ) ), 'team' );
	sm_back( __( 'Team created. Now invite your teammates.', 'skillmatch' ) );
}

function sm_do_invite_member( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	$team    = sm_get_team( $team_id );
	if ( ! $team || ! sm_is_team_leader( $team_id, $uid ) || 'approved' === $team->project_status ) {
		sm_back( __( 'Only the team leader can invite members.', 'skillmatch' ), 'err' );
	}
	$student = sm_find_student( sm_post( 'who' ) );
	if ( ! $student ) {
		sm_back( __( 'No student found with that registration number, username or email.', 'skillmatch' ), 'err' );
	}
	if ( sm_user_team_id( $student->ID ) ) {
		sm_back( __( 'That student is already in a team.', 'skillmatch' ), 'err' );
	}
	global $wpdb;
	$t        = sm_table( 'team_members' );
	list( , $max ) = sm_team_limits();
	$occupied = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE team_id = %d AND status IN ('active','invited')", $team_id ) );
	if ( $occupied >= $max ) {
		sm_back( __( 'Your team is full.', 'skillmatch' ), 'err' );
	}
	$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, status FROM $t WHERE team_id = %d AND user_id = %d", $team_id, $student->ID ) );
	if ( $existing && 'invited' === $existing->status ) {
		sm_back( __( 'That student is already invited.', 'skillmatch' ), 'warn' );
	}
	if ( $existing ) {
		sm_update( 'team_members', $existing->id, array( 'status' => 'invited', 'invited_by' => $uid ) );
	} else {
		sm_insert( 'team_members', array( 'team_id' => $team_id, 'user_id' => $student->ID, 'role' => 'member', 'status' => 'invited', 'invited_by' => $uid ) );
	}
	sm_log( $team_id, sprintf( '%1$s invited %2$s', sm_user_name( $uid ), $student->display_name ), 'team' );
	wp_mail( $student->user_email, __( 'SkillMatch: team invitation', 'skillmatch' ), sprintf( __( "%1\$s invited you to join the team \"%2\$s\".\nLog in to accept or reject: %3\$s", 'skillmatch' ), sm_user_name( $uid ), $team->name, sm_page_url( 'student_team' ) ) );
	sm_back( __( 'Invitation sent.', 'skillmatch' ) );
}

function sm_do_respond_invite( $uid ) {
	$row = sm_get( 'team_members', absint( sm_post( 'member_row' ) ) );
	if ( ! $row || (int) $row->user_id !== $uid || 'invited' !== $row->status ) {
		sm_back( __( 'Invitation not found.', 'skillmatch' ), 'err' );
	}
	if ( 'accept' !== sm_post( 'answer' ) ) {
		sm_update( 'team_members', $row->id, array( 'status' => 'rejected' ) );
		sm_log( $row->team_id, sprintf( '%s rejected the invitation', sm_user_name( $uid ) ), 'team' );
		sm_back( __( 'Invitation rejected.', 'skillmatch' ) );
	}
	if ( sm_user_team_id( $uid ) ) {
		sm_back( __( 'You are already in a team.', 'skillmatch' ), 'err' );
	}
	list( , $max ) = sm_team_limits();
	if ( count( sm_team_member_ids( $row->team_id ) ) >= $max ) {
		sm_back( __( 'Sorry, this team is already full.', 'skillmatch' ), 'err' );
	}
	sm_update( 'team_members', $row->id, array( 'status' => 'active' ) );
	// Joining one team cancels the student's other pending invitations.
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . sm_table( 'team_members' ) . " SET status = 'rejected' WHERE user_id = %d AND status = 'invited'", $uid ) );
	sm_refresh_team_status( $row->team_id );
	sm_log( $row->team_id, sprintf( '%s joined the team', sm_user_name( $uid ) ), 'team' );
	sm_back( __( 'You joined the team.', 'skillmatch' ) );
}

function sm_do_cancel_invite( $uid ) {
	$row = sm_get( 'team_members', absint( sm_post( 'member_row' ) ) );
	if ( ! $row || 'invited' !== $row->status || ! sm_is_team_leader( $row->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_delete( 'team_members', $row->id );
	sm_back( __( 'Invitation cancelled.', 'skillmatch' ) );
}

function sm_remove_from_team( $team_id, $user_id, $message ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . sm_table( 'team_members' ) . " SET status = 'left' WHERE team_id = %d AND user_id = %d", $team_id, $user_id ) );
	sm_refresh_team_status( $team_id );
	sm_log( $team_id, $message, 'team' );
}

function sm_do_leave_team( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	$team    = sm_get_team( $team_id );
	if ( ! $team || sm_is_team_leader( $team_id, $uid ) || 'approved' === $team->project_status || ! in_array( $uid, sm_team_member_ids( $team_id ), true ) ) {
		sm_back( __( 'You cannot leave this team now. Ask your supervisor.', 'skillmatch' ), 'err' );
	}
	sm_remove_from_team( $team_id, $uid, sprintf( '%s left the team', sm_user_name( $uid ) ) );
	sm_back( __( 'You left the team.', 'skillmatch' ) );
}

function sm_do_remove_member( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	$target  = absint( sm_post( 'user' ) );
	$team    = sm_get_team( $team_id );
	$allowed = $team && ( sm_can_supervise_team( $team_id, $uid ) || ( sm_is_team_leader( $team_id, $uid ) && 'approved' !== $team->project_status ) );
	if ( ! $allowed || (int) $team->leader_id === $target ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_remove_from_team( $team_id, $target, sprintf( '%1$s removed %2$s', sm_user_name( $uid ), sm_user_name( $target ) ) );
	sm_back( __( 'Member removed.', 'skillmatch' ) );
}

/* ------------------------------------------------------------------ */
/* Team Skill Analysis + Skill Gap Analyzer                            */
/* ------------------------------------------------------------------ */

/**
 * Combine the skills of all members.
 * Returns array( skill_id => array( 'level' => best level in team, 'members' => array( user_id => level ) ) ).
 */
function sm_team_skill_map( $team_id ) {
	$map = array();
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		foreach ( sm_user_skills( $m ) as $skill => $level ) {
			if ( ! isset( $map[ $skill ] ) ) {
				$map[ $skill ] = array( 'level' => 0, 'members' => array() );
			}
			$map[ $skill ]['members'][ $m ] = $level;
			$map[ $skill ]['level']         = max( $map[ $skill ]['level'], $level );
		}
	}
	return $map;
}

/** How many project ideas need each skill (used to find the most important missing skills). */
function sm_skill_demand() {
	$out   = array();
	$terms = get_terms( array( 'taxonomy' => 'sm_skill', 'hide_empty' => false ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		$out[ (int) $t->term_id ] = (int) $t->count;
	}
	arsort( $out );
	return $out;
}

/**
 * Analysis used on the student team page and supervisor team page.
 * If the team has a selected/approved project, "missing" is measured against that project;
 * otherwise against the skills most demanded by the project catalogue.
 */
function sm_team_analysis( $team_id ) {
	$team  = sm_get_team( $team_id );
	$map   = sm_team_skill_map( $team_id );
	$basis = ( $team && $team->project_id ) ? sm_project_requirements( $team->project_id ) : array();
	if ( ! $basis ) {
		foreach ( array_slice( sm_skill_demand(), 0, 8, true ) as $skill => $count ) {
			if ( $count ) {
				$basis[ $skill ] = 2; // expect at least Intermediate in commonly needed skills
			}
		}
	}
	$strong = $missing = $improve = array();
	foreach ( $map as $skill => $info ) {
		if ( 3 === $info['level'] || count( $info['members'] ) >= 2 ) {
			$strong[ $skill ] = $info;
		}
	}
	foreach ( $basis as $skill => $min ) {
		if ( ! isset( $map[ $skill ] ) ) {
			$missing[] = $skill;
		} elseif ( $map[ $skill ]['level'] < $min ) {
			$improve[] = $skill;
		}
	}
	return compact( 'map', 'strong', 'missing', 'improve', 'basis' );
}

function sm_render_team_analysis( $team_id ) {
	$a = sm_team_analysis( $team_id );
	if ( ! $a['map'] ) {
		return sm_card( __( 'Team Skill Analysis', 'skillmatch' ), sm_empty( __( 'Team members have not added skills yet.', 'skillmatch' ) ) );
	}
	$team  = sm_get_team( $team_id );
	$rows  = '';
	uasort( $a['map'], function ( $x, $y ) {
		return $y['level'] - $x['level'];
	} );
	foreach ( $a['map'] as $skill => $info ) {
		$who = array();
		foreach ( $info['members'] as $m => $lvl ) {
			$who[] = sm_user_name( $m ) . ' (' . sm_level_label( $lvl ) . ')';
		}
		$rows .= '<div class="sm-bar-row"><span class="sm-bar-label">' . esc_html( sm_skill_name( $skill ) ) . '</span>' . sm_progress( $info['level'] / 3 * 100 )
			. '<span class="sm-bar-val">' . esc_html( sm_level_label( $info['level'] ) ) . '</span><small class="sm-bar-who">' . esc_html( implode( ', ', $who ) ) . '</small></div>';
	}
	$names = function ( $ids ) {
		return array_map( 'sm_skill_name', $ids );
	};
	$strong = $a['strong'] ? implode( ', ', $names( array_keys( $a['strong'] ) ) ) : __( 'No skill at Advanced level yet.', 'skillmatch' );

	$gap = '';
	foreach ( array_merge( $a['missing'], $a['improve'] ) as $skill ) {
		$url  = get_term_meta( $skill, 'sm_resource', true );
		$gap .= '<li><span>' . esc_html( sm_skill_name( $skill ) ) . ' ' . ( in_array( $skill, $a['missing'], true ) ? sm_badge( __( 'Missing', 'skillmatch' ), 'danger' ) : sm_badge( __( 'Improve', 'skillmatch' ), 'warn' ) ) . '</span>'
			. ( $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learning resource ↗', 'skillmatch' ) . '</a>' : '' ) . '</li>';
	}
	$basis_note = $team->project_id ? sprintf( __( 'Compared with the requirements of "%s".', 'skillmatch' ), get_the_title( $team->project_id ) ) : __( 'Compared with the skills most needed by the project catalogue.', 'skillmatch' );

	$body  = '<div class="sm-split"><div>' . $rows . '</div><div>';
	$body .= '<div class="sm-box sm-box-ok"><strong>' . esc_html__( 'Strongest team skills', 'skillmatch' ) . '</strong><p>' . esc_html( $strong ) . '</p></div>';
	$body .= '<div class="sm-box sm-box-warn"><strong>' . esc_html__( 'Skill Gap Analyzer', 'skillmatch' ) . '</strong><p class="sm-muted">' . esc_html( $basis_note ) . '</p>'
		. ( $gap ? '<ul class="sm-gap">' . $gap . '</ul>' : '<p>' . esc_html__( 'No gaps found — great coverage!', 'skillmatch' ) . '</p>' ) . '</div></div></div>';
	return sm_card( __( 'Team Skill Analysis', 'skillmatch' ), $body );
}
