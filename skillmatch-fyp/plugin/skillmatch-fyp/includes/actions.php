<?php
defined( 'ABSPATH' ) || exit;

/**
 * Front-end form handler. Every form posts `sm_action` + a nonce named `sm_nonce`
 * created with wp_nonce_field( 'sm_' . $action, 'sm_nonce' ).
 */
add_action( 'template_redirect', function () {
	if ( empty( $_POST['sm_action'] ) || ! is_user_logged_in() ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['sm_action'] ) );
	$nonce  = isset( $_POST['sm_nonce'] ) ? sanitize_key( wp_unslash( $_POST['sm_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'sm_' . $action ) ) {
		sm_redirect( 'denied' );
	}
	$handler = 'sm_handle_' . $action;
	if ( function_exists( $handler ) ) {
		$handler( get_current_user_id() );
	}
} );

function sm_handle_save_profile( $user_id ) {
	$skills = array();
	$posted = isset( $_POST['sm_skill'] ) ? (array) wp_unslash( $_POST['sm_skill'] ) : array();
	foreach ( $posted as $term_id => $level ) {
		$term_id = absint( $term_id );
		$level   = min( 5, absint( $level ) );
		if ( $term_id && $level && term_exists( $term_id, 'sm_skill' ) ) {
			$skills[ $term_id ] = $level;
		}
	}
	update_user_meta( $user_id, 'sm_skills', $skills );
	update_user_meta( $user_id, 'sm_github_user', sanitize_user( wp_unslash( $_POST['sm_github_user'] ?? '' ), true ) );
	update_user_meta( $user_id, 'sm_interests', sanitize_text_field( wp_unslash( $_POST['sm_interests'] ?? '' ) ) );
	sm_redirect( 'saved' );
}

function sm_handle_create_group( $user_id ) {
	if ( sm_user_group( $user_id ) ) {
		sm_redirect( 'in_group' );
	}
	$name = sanitize_text_field( wp_unslash( $_POST['sm_group_name'] ?? '' ) );
	if ( '' === $name ) {
		sm_redirect( 'invalid' );
	}
	$members = array( $user_id );
	foreach ( explode( ',', sanitize_text_field( wp_unslash( $_POST['sm_members'] ?? '' ) ) ) as $login ) {
		$u = get_user_by( 'login', trim( $login ) );
		if ( $u && ! sm_user_group( $u->ID ) ) {
			$members[] = $u->ID;
		}
	}
	$group_id = wp_insert_post( array(
		'post_type'   => 'sm_group',
		'post_status' => 'publish',
		'post_title'  => $name,
		'post_author' => $user_id,
	) );
	if ( ! $group_id || is_wp_error( $group_id ) ) {
		sm_redirect( 'invalid' );
	}
	update_post_meta( $group_id, '_sm_repo', sm_parse_repo( wp_unslash( $_POST['sm_repo'] ?? '' ) ) );
	sm_set_group_members( $group_id, array_slice( $members, 0, 4 ) );
	sm_redirect( 'group_made' );
}

function sm_handle_choose_project( $user_id ) {
	$group_id   = sm_user_group( $user_id );
	$project_id = absint( $_POST['sm_project'] ?? 0 );
	if ( ! $group_id || (int) get_post_field( 'post_author', $group_id ) !== $user_id || 'sm_project' !== get_post_type( $project_id ) ) {
		sm_redirect( 'denied' );
	}
	$usage = sm_project_usage();
	if ( get_option( 'sm_unique_projects', 1 ) && ! empty( $usage[ $project_id ] ) ) {
		sm_redirect( 'taken' );
	}
	update_post_meta( $group_id, '_sm_project', $project_id );
	sm_redirect( 'project_set' );
}

function sm_handle_add_task( $user_id ) {
	$group_id = sm_user_group( $user_id );
	$title    = sanitize_text_field( wp_unslash( $_POST['sm_title'] ?? '' ) );
	$assignee = absint( $_POST['sm_assignee'] ?? 0 );
	if ( ! $group_id || '' === $title ) {
		sm_redirect( 'invalid' );
	}
	if ( ! in_array( $assignee, sm_group_members( $group_id ), true ) ) {
		$assignee = $user_id;
	}
	$task_id = wp_insert_post( array(
		'post_type'   => 'sm_task',
		'post_status' => 'publish',
		'post_title'  => $title,
		'post_author' => $user_id,
	) );
	if ( $task_id && ! is_wp_error( $task_id ) ) {
		update_post_meta( $task_id, '_sm_group', $group_id );
		update_post_meta( $task_id, '_sm_assignee', $assignee );
		update_post_meta( $task_id, '_sm_status', 'todo' );
		update_post_meta( $task_id, '_sm_due', sanitize_text_field( wp_unslash( $_POST['sm_due'] ?? '' ) ) );
	}
	sm_redirect( 'task_added' );
}

function sm_handle_move_task( $user_id ) {
	$task_id = absint( $_POST['sm_task'] ?? 0 );
	$status  = sanitize_key( wp_unslash( $_POST['sm_status'] ?? '' ) );
	if ( 'sm_task' !== get_post_type( $task_id )
		|| (int) get_post_meta( $task_id, '_sm_group', true ) !== sm_user_group( $user_id )
		|| ! in_array( $status, array( 'todo', 'doing', 'done' ), true ) ) {
		sm_redirect( 'denied' );
	}
	update_post_meta( $task_id, '_sm_status', $status );
	sm_redirect( 'task_moved' );
}
