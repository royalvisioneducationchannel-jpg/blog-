<?php
defined( 'ABSPATH' ) || exit;

/** Output wrapper: enqueues CSS and requires login. */
function sm_wrap( $html ) {
	wp_enqueue_style( 'skillmatch' );
	return '<div class="sm">' . sm_notice() . $html . '</div>';
}

function sm_login_box() {
	wp_enqueue_style( 'skillmatch' );
	$html  = '<div class="sm"><div class="sm-card sm-center">';
	$html .= '<h3>' . esc_html__( 'Please log in to continue', 'skillmatch-fyp' ) . '</h3>';
	$html .= '<a class="sm-btn" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'skillmatch-fyp' ) . '</a> ';
	if ( get_option( 'users_can_register' ) ) {
		$html .= '<a class="sm-btn sm-btn-ghost" href="' . esc_url( wp_registration_url() ) . '">' . esc_html__( 'Register', 'skillmatch-fyp' ) . '</a>';
	}
	return $html . '</div></div>';
}

/** One-time flash message shown after a form redirect (?sm_msg=key). */
function sm_notice() {
	if ( empty( $_GET['sm_msg'] ) ) {
		return '';
	}
	$messages = array(
		'saved'        => array( 'ok', __( 'Saved successfully.', 'skillmatch-fyp' ) ),
		'group_made'   => array( 'ok', __( 'Group created.', 'skillmatch-fyp' ) ),
		'project_set'  => array( 'ok', __( 'Project selected for your group.', 'skillmatch-fyp' ) ),
		'task_added'   => array( 'ok', __( 'Task added.', 'skillmatch-fyp' ) ),
		'task_moved'   => array( 'ok', __( 'Task updated.', 'skillmatch-fyp' ) ),
		'taken'        => array( 'err', __( 'This project is already taken by another group.', 'skillmatch-fyp' ) ),
		'in_group'     => array( 'err', __( 'You are already in a group.', 'skillmatch-fyp' ) ),
		'denied'       => array( 'err', __( 'You are not allowed to do that.', 'skillmatch-fyp' ) ),
		'invalid'      => array( 'err', __( 'Please fill in the required fields.', 'skillmatch-fyp' ) ),
	);
	$key = sanitize_key( wp_unslash( $_GET['sm_msg'] ) );
	if ( ! isset( $messages[ $key ] ) ) {
		return '';
	}
	return '<div class="sm-alert sm-alert-' . $messages[ $key ][0] . '">' . esc_html( $messages[ $key ][1] ) . '</div>';
}

/** Skills of a user: [ term_id => level 1-5 ]. */
function sm_user_skills( $user_id ) {
	$skills = get_user_meta( $user_id, 'sm_skills', true );
	return is_array( $skills ) ? array_map( 'intval', $skills ) : array();
}

function sm_user_group( $user_id ) {
	$group_id = (int) get_user_meta( $user_id, 'sm_group_id', true );
	return ( $group_id && 'sm_group' === get_post_type( $group_id ) ) ? $group_id : 0;
}

function sm_group_members( $group_id ) {
	$members = get_post_meta( $group_id, '_sm_members', true );
	return is_array( $members ) ? array_map( 'intval', $members ) : array();
}

/** Set a group's members and keep each member's sm_group_id in sync. */
function sm_set_group_members( $group_id, array $user_ids ) {
	$user_ids = array_values( array_unique( array_filter( array_map( 'intval', $user_ids ) ) ) );
	foreach ( array_diff( sm_group_members( $group_id ), $user_ids ) as $removed ) {
		delete_user_meta( $removed, 'sm_group_id' );
	}
	foreach ( $user_ids as $uid ) {
		update_user_meta( $uid, 'sm_group_id', $group_id );
	}
	update_post_meta( $group_id, '_sm_members', $user_ids );
}

/** Number of groups that have chosen each project: [ project_id => count ]. */
function sm_project_usage() {
	$usage  = array();
	$groups = get_posts( array( 'post_type' => 'sm_group', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $groups as $gid ) {
		$pid = (int) get_post_meta( $gid, '_sm_project', true );
		if ( $pid ) {
			$usage[ $pid ] = isset( $usage[ $pid ] ) ? $usage[ $pid ] + 1 : 1;
		}
	}
	return $usage;
}

/** Accepts "owner/repo" or a github.com URL, returns "owner/repo" or ''. */
function sm_parse_repo( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '~(?:github\.com/)?([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?/?$~', $value, $m ) ) {
		return $m[1] . '/' . $m[2];
	}
	return '';
}

function sm_redirect( $msg ) {
	$url = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	wp_safe_redirect( add_query_arg( 'sm_msg', $msg, remove_query_arg( 'sm_msg', $url ) ) );
	exit;
}

function sm_level_label( $level ) {
	$labels = array( 1 => 'Beginner', 2 => 'Basic', 3 => 'Intermediate', 4 => 'Advanced', 5 => 'Expert' );
	return isset( $labels[ $level ] ) ? $labels[ $level ] : '';
}
