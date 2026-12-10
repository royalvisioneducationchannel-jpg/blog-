<?php
/**
 * Database helpers.
 *
 * Every custom table starts with "{$wpdb->prefix}sm_". sm_table('teams') returns e.g. "wp_sm_teams".
 * All queries that contain user input use $wpdb->prepare() to prevent SQL injection.
 */
defined( 'ABSPATH' ) || exit;

function sm_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'sm_' . $name;
}

/** Fetch one row by id from a custom table. */
function sm_get( $table, $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( $table ) . ' WHERE id = %d', $id ) );
}

/** Insert a row and return its new id (0 on failure). created_at is filled automatically. */
function sm_insert( $table, array $data ) {
	global $wpdb;
	if ( ! isset( $data['created_at'] ) ) {
		$data['created_at'] = current_time( 'mysql' );
	}
	return $wpdb->insert( sm_table( $table ), $data ) ? (int) $wpdb->insert_id : 0;
}

function sm_update( $table, $id, array $data ) {
	global $wpdb;
	return false !== $wpdb->update( sm_table( $table ), $data, array( 'id' => (int) $id ) );
}

function sm_delete( $table, $id ) {
	global $wpdb;
	return (bool) $wpdb->delete( sm_table( $table ), array( 'id' => (int) $id ) );
}

/* ------------------------------------------------------------------ */
/* Teams                                                               */
/* ------------------------------------------------------------------ */

/** The team a user is an ACTIVE member of (0 if none). A student may only be in one active team. */
function sm_user_team_id( $user_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT m.team_id FROM ' . sm_table( 'team_members' ) . ' m JOIN ' . sm_table( 'teams' ) . " t ON t.id = m.team_id
		 WHERE m.user_id = %d AND m.status = 'active' AND t.status <> 'archived' LIMIT 1",
		$user_id
	) );
}

function sm_get_team( $team_id ) {
	return $team_id ? sm_get( 'teams', $team_id ) : null;
}

/** User ids of active members, leader first. */
function sm_team_member_ids( $team_id ) {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
		'SELECT user_id FROM ' . sm_table( 'team_members' ) . " WHERE team_id = %d AND status = 'active' ORDER BY role = 'leader' DESC, id ASC",
		$team_id
	) ) );
}

/** Pending invitations sent TO a user. */
function sm_user_invitations( $user_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare(
		'SELECT m.id, m.team_id, t.name, t.leader_id FROM ' . sm_table( 'team_members' ) . ' m JOIN ' . sm_table( 'teams' ) . " t ON t.id = m.team_id
		 WHERE m.user_id = %d AND m.status = 'invited' ORDER BY m.id DESC",
		$user_id
	) );
}

/** Teams supervised by a user (all teams for administrators). */
function sm_supervisor_teams( $user_id ) {
	global $wpdb;
	if ( user_can( $user_id, 'sm_manage' ) ) {
		return $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'teams' ) . " WHERE status <> 'archived' ORDER BY id DESC" );
	}
	return $wpdb->get_results( $wpdb->prepare(
		'SELECT * FROM ' . sm_table( 'teams' ) . " WHERE supervisor_id = %d AND status <> 'archived' ORDER BY id DESC",
		$user_id
	) );
}

/** Log an event. Shown in "Recent activity" and used for weekly reports. */
function sm_log( $team_id, $message, $action = 'info' ) {
	sm_insert( 'activity', array(
		'team_id' => (int) $team_id,
		'user_id' => get_current_user_id(),
		'action'  => sanitize_key( $action ),
		'message' => wp_strip_all_tags( $message ),
	) );
}

/* ------------------------------------------------------------------ */
/* Permission checks (always done on the server, never only in HTML)   */
/* ------------------------------------------------------------------ */

/** Can this user see a team's workspace? Members, its supervisor and admins can. */
function sm_can_view_team( $team_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$team    = sm_get_team( $team_id );
	if ( ! $team || ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'sm_manage' ) || (int) $team->supervisor_id === (int) $user_id ) {
		return true;
	}
	return in_array( (int) $user_id, sm_team_member_ids( $team_id ), true );
}

/** Can this user manage (approve, assign, review) a team? Its supervisor and admins can. */
function sm_can_supervise_team( $team_id, $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$team    = sm_get_team( $team_id );
	return $team && ( user_can( $user_id, 'sm_manage' ) || ( user_can( $user_id, 'sm_supervise' ) && (int) $team->supervisor_id === (int) $user_id ) );
}

function sm_is_team_leader( $team_id, $user_id = 0 ) {
	$team = sm_get_team( $team_id );
	return $team && (int) $team->leader_id === (int) ( $user_id ? $user_id : get_current_user_id() );
}
