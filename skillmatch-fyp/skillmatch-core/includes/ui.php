<?php
/**
 * Shared UI helpers and the front-end form dispatcher.
 *
 * FORMS: every SkillMatch form posts a hidden field "sm_action" (e.g. "create_team") and a nonce.
 * The dispatcher below verifies the nonce and calls the PHP function "sm_do_create_team".
 * Each sm_do_* function checks permissions itself, saves data and redirects back with a message.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'sm_dispatch_form', 5 );
function sm_dispatch_form() {
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['sm_action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['sm_action'] ) );
	$public = array( 'register' ); // the only action allowed for logged-out visitors
	if ( ! is_user_logged_in() && ! in_array( $action, $public, true ) ) {
		sm_back( 'login', 'err' );
	}
	if ( ! isset( $_POST['sm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sm_nonce'] ) ), 'sm_' . $action ) ) {
		sm_back( 'Security check failed. Please reload the page and try again.', 'err' );
	}
	$fn = 'sm_do_' . $action;
	if ( function_exists( $fn ) ) {
		call_user_func( $fn, get_current_user_id() );
	}
	sm_back( 'Unknown action.', 'err' );
}

/** Hidden fields every form needs. */
function sm_form_fields( $action ) {
	return '<input type="hidden" name="sm_action" value="' . esc_attr( $action ) . '">' . wp_nonce_field( 'sm_' . $action, 'sm_nonce', true, false );
}

/** Small one-button form (approve, delete, accept...). */
function sm_button_form( $action, array $fields, $label, $class = 'sm-btn sm-btn-sm', $confirm = '' ) {
	$html = '<form method="post" class="sm-inline-form"' . ( $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : '' ) . '>' . sm_form_fields( $action );
	foreach ( $fields as $k => $v ) {
		$html .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
	return $html . '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
}

/** Redirect back to the previous page with a flash message (stored for 60 seconds). */
function sm_back( $message = '', $type = 'ok', $url = '' ) {
	// While the AI assistant runs an action there is no page to go back to: hand the message to it.
	if ( ! empty( $GLOBALS['sm_ai_running'] ) ) {
		throw new SM_AI_Result( $message, $type );
	}
	if ( $message ) {
		set_transient( 'sm_flash_' . get_current_user_id() . '_' . sm_client_key(), array( $message, $type ), 60 );
	}
	// Forms post to their own page, so go back there. (wp_get_referer() returns false
	// when the referer equals the current URL, which is always the case here.)
	$url = $url ? $url : ( wp_get_raw_referer() ? wp_get_raw_referer() : home_url( '/' ) );
	wp_safe_redirect( $url );
	exit;
}

function sm_client_key() {
	return substr( md5( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' ), 0, 8 );
}

/** Show (and clear) the flash message. Called at the top of each portal component. */
function sm_flash() {
	static $shown = false;
	if ( $shown ) {
		return '';
	}
	$key  = 'sm_flash_' . get_current_user_id() . '_' . sm_client_key();
	$data = get_transient( $key );
	if ( ! $data ) {
		return '';
	}
	delete_transient( $key );
	$shown = true;
	if ( 'login' === $data[0] ) {
		$data[0] = __( 'Please log in first.', 'skillmatch' );
	}
	return '<div class="sm-alert sm-alert-' . esc_attr( $data[1] ) . '" role="status">' . esc_html( $data[0] ) . '</div>';
}

/** Wrap component output in the .sm design scope. */
function sm_wrap( $html ) {
	return '<div class="sm">' . sm_flash() . $html . '</div>';
}

/* ------------------------------------------------------------------ */
/* Small HTML building blocks                                          */
/* ------------------------------------------------------------------ */

function sm_card( $title, $body, $extra_class = '', $actions = '' ) {
	$head = $title ? '<div class="sm-card-head"><h3>' . esc_html( $title ) . '</h3>' . $actions . '</div>' : '';
	return '<section class="sm-card ' . esc_attr( $extra_class ) . '">' . $head . $body . '</section>';
}

function sm_stat( $label, $value, $icon = '', $tone = 'primary' ) {
	return '<div class="sm-stat sm-tone-' . esc_attr( $tone ) . '"><span class="sm-stat-icon" aria-hidden="true">' . esc_html( $icon ) . '</span><div><strong>' . esc_html( $value ) . '</strong><span>' . esc_html( $label ) . '</span></div></div>';
}

function sm_badge( $text, $tone = 'neutral' ) {
	return '<span class="sm-badge sm-badge-' . esc_attr( $tone ) . '">' . esc_html( $text ) . '</span>';
}

function sm_progress( $percent, $label = '' ) {
	$percent = max( 0, min( 100, (int) round( $percent ) ) );
	return '<div class="sm-progress" role="progressbar" aria-valuenow="' . $percent . '" aria-valuemin="0" aria-valuemax="100"' . ( $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '><span style="width:' . $percent . '%"></span></div>';
}

function sm_empty( $text, $button = '' ) {
	return '<div class="sm-empty"><p>' . esc_html( $text ) . '</p>' . $button . '</div>';
}

function sm_user_name( $user_id ) {
	$u = get_userdata( $user_id );
	return $u ? $u->display_name : __( 'Unknown user', 'skillmatch' );
}

/** Profile picture (uploaded by the student) or initials. */
function sm_avatar( $user_id, $size = 40 ) {
	$att = (int) get_user_meta( $user_id, 'sm_avatar_id', true );
	if ( $att ) {
		$src = wp_get_attachment_image_url( $att, 'thumbnail' );
		if ( $src ) {
			return '<img class="sm-avatar" src="' . esc_url( $src ) . '" width="' . (int) $size . '" height="' . (int) $size . '" alt="">';
		}
	}
	$name = sm_user_name( $user_id );
	return '<span class="sm-avatar sm-avatar-txt" style="width:' . (int) $size . 'px;height:' . (int) $size . 'px">' . esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ) . '</span>';
}

function sm_level_label( $level ) {
	$labels = sm_skill_levels();
	return isset( $labels[ $level ] ) ? $labels[ $level ] : __( 'None', 'skillmatch' );
}

function sm_skill_levels() {
	return array( 1 => __( 'Beginner', 'skillmatch' ), 2 => __( 'Intermediate', 'skillmatch' ), 3 => __( 'Advanced', 'skillmatch' ) );
}

function sm_date( $mysql_date, $with_time = false ) {
	if ( ! $mysql_date || '0000-00-00' === substr( $mysql_date, 0, 10 ) ) {
		return '—';
	}
	return date_i18n( $with_time ? 'M j, Y g:i a' : 'M j, Y', strtotime( $mysql_date ) );
}

/** URL of a SkillMatch page created by the installer, e.g. sm_page_url('student_team'). */
function sm_page_url( $key, array $args = array() ) {
	$pages = get_option( 'sm_pages', array() );
	$url   = isset( $pages[ $key ] ) ? get_permalink( $pages[ $key ] ) : home_url( '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/** Status labels and colours used across the portals. */
function sm_task_statuses() {
	return array(
		'todo'        => array( __( 'To Do', 'skillmatch' ), 'neutral' ),
		'in_progress' => array( __( 'In Progress', 'skillmatch' ), 'info' ),
		'submitted'   => array( __( 'Submitted', 'skillmatch' ), 'primary' ),
		'revision'    => array( __( 'Needs Revision', 'skillmatch' ), 'warn' ),
		'completed'   => array( __( 'Completed', 'skillmatch' ), 'ok' ),
	);
}

function sm_status_badge( $status ) {
	$all = sm_task_statuses();
	return isset( $all[ $status ] ) ? sm_badge( $all[ $status ][0], $all[ $status ][1] ) : sm_badge( ucfirst( (string) $status ) );
}

function sm_priority_badge( $p ) {
	$tones = array( 'high' => 'danger', 'medium' => 'warn', 'low' => 'neutral' );
	return sm_badge( ucfirst( $p ), isset( $tones[ $p ] ) ? $tones[ $p ] : 'neutral' );
}

/** Helper for reading a posted value safely. */
function sm_post( $key, $default = '' ) {
	return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : $default;
}

function sm_post_textarea( $key ) {
	return isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
}

function sm_get_param( $key ) {
	return isset( $_GET[ $key ] ) ? absint( $_GET[ $key ] ) : 0;
}
