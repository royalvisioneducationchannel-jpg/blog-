<?php
/**
 * TEAM WORKSPACE: chat, file sharing, repository and weekly updates.
 *
 * Chat: messages are saved in sm_messages. The page asks the server for new messages every
 *       15 seconds (simple "polling", see assets/skillmatch.js). No WebSocket server is needed.
 * Files: stored OUTSIDE the public media library in wp-content/uploads/skillmatch-private/,
 *        protected by .htaccess. They are only sent through sm_serve_file(), which checks that
 *        the user is a member of the team, its supervisor or an administrator.
 */
defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ */
/* Files                                                               */
/* ------------------------------------------------------------------ */

function sm_allowed_file_types() {
	return array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'ppt'  => 'application/vnd.ms-powerpoint',
		'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'zip'  => 'application/zip',
	);
}

function sm_max_upload_mb() {
	return max( 1, (int) get_option( 'sm_max_upload_mb', 10 ) );
}

function sm_private_dir() {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'skillmatch-private';
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

/**
 * Validate and store an uploaded file. Returns the sm_files row id or WP_Error.
 * Checks: upload error, size limit, extension AND real file type (not just the name).
 */
function sm_store_upload( $file, $team_id, $task_id = 0 ) {
	if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'sm_upload', __( 'Upload failed. Please try again.', 'skillmatch' ) );
	}
	if ( $file['size'] > sm_max_upload_mb() * MB_IN_BYTES ) {
		return new WP_Error( 'sm_upload', sprintf( __( 'File is too large. Maximum %d MB.', 'skillmatch' ), sm_max_upload_mb() ) );
	}
	$name  = sanitize_file_name( $file['name'] );
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $name, sm_allowed_file_types() );
	if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
		return new WP_Error( 'sm_upload', __( 'This file type is not allowed. Use PDF, Word, PowerPoint, JPG/PNG or ZIP.', 'skillmatch' ) );
	}
	$folder = sm_private_dir() . '/team-' . (int) $team_id;
	wp_mkdir_p( $folder );
	$stored = wp_generate_password( 20, false ) . '.' . $check['ext'];
	if ( ! move_uploaded_file( $file['tmp_name'], $folder . '/' . $stored ) ) {
		return new WP_Error( 'sm_upload', __( 'Could not save the file on the server.', 'skillmatch' ) );
	}
	return sm_insert( 'files', array(
		'team_id'     => (int) $team_id,
		'user_id'     => get_current_user_id(),
		'task_id'     => (int) $task_id,
		'file_name'   => mb_substr( $name, 0, 190 ),
		'stored_name' => $stored,
		'mime'        => $check['type'],
		'size'        => (int) $file['size'],
	) );
}

/** Private download link (the nonce is tied to the logged-in user). */
function sm_file_url( $file_id ) {
	return wp_nonce_url( add_query_arg( 'sm_file', (int) $file_id, home_url( '/' ) ), 'sm_file_' . (int) $file_id );
}

function sm_file_link( $file_id ) {
	$f = sm_get( 'files', $file_id );
	return $f ? '<a class="sm-file" href="' . esc_url( sm_file_url( $f->id ) ) . '">📎 ' . esc_html( $f->file_name ) . ' <small>' . esc_html( size_format( $f->size ) ) . '</small></a>' : '';
}

add_action( 'init', 'sm_serve_file' );
function sm_serve_file() {
	if ( empty( $_GET['sm_file'] ) ) {
		return;
	}
	$id = absint( $_GET['sm_file'] );
	$f  = sm_get( 'files', $id );
	if ( ! $f || ! is_user_logged_in() || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sm_file_' . $id ) || ! sm_can_view_team( $f->team_id ) ) {
		wp_die( esc_html__( 'You do not have access to this file.', 'skillmatch' ), 403 );
	}
	$path = sm_private_dir() . '/team-' . (int) $f->team_id . '/' . basename( $f->stored_name );
	if ( ! is_readable( $path ) ) {
		wp_die( esc_html__( 'File not found.', 'skillmatch' ), 404 );
	}
	nocache_headers();
	header( 'Content-Type: ' . $f->mime );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $f->file_name ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}

function sm_render_files( $team_id ) {
	global $wpdb;
	$files = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'files' ) . ' WHERE team_id = %d ORDER BY id DESC LIMIT 100', $team_id ) );
	$uid   = get_current_user_id();
	$rows  = '';
	foreach ( $files as $f ) {
		$del   = ( (int) $f->user_id === $uid || sm_can_supervise_team( $team_id ) ) ? sm_button_form( 'delete_file', array( 'file' => $f->id ), __( 'Delete', 'skillmatch' ), 'sm-link sm-link-danger', __( 'Delete this file?', 'skillmatch' ) ) : '';
		$rows .= '<li class="sm-list-row">' . sm_file_link( $f->id ) . '<span class="sm-muted">' . esc_html( sm_user_name( $f->user_id ) . ' · ' . sm_date( $f->created_at ) . ( $f->task_id ? ' · ' . __( 'task evidence', 'skillmatch' ) : '' ) ) . '</span>' . $del . '</li>';
	}
	$form = '<form method="post" enctype="multipart/form-data" class="sm-form sm-inline-fields">' . sm_form_fields( 'upload_file' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '">'
		. '<input type="file" name="file" required aria-label="' . esc_attr__( 'File', 'skillmatch' ) . '"><button class="sm-btn" type="submit">' . esc_html__( 'Upload', 'skillmatch' ) . '</button></form>'
		. '<p class="sm-muted">' . esc_html( sprintf( __( 'Allowed: PDF, Word, PowerPoint, JPG/PNG, ZIP · max %d MB · visible only to your team and supervisor.', 'skillmatch' ), sm_max_upload_mb() ) ) . '</p>';
	return sm_card( __( 'Shared files', 'skillmatch' ), $form . ( $rows ? '<ul class="sm-list sm-files">' . $rows . '</ul>' : sm_empty( __( 'No files shared yet.', 'skillmatch' ) ) ) );
}

function sm_do_upload_file( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	if ( ! sm_can_view_team( $team_id, $uid ) || empty( $_FILES['file']['name'] ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$id = sm_store_upload( $_FILES['file'], $team_id );
	if ( is_wp_error( $id ) ) {
		sm_back( $id->get_error_message(), 'err' );
	}
	sm_log( $team_id, sprintf( '%s shared a file', sm_user_name( $uid ) ), 'file' );
	sm_back( __( 'File uploaded.', 'skillmatch' ) );
}

function sm_do_delete_file( $uid ) {
	$f = sm_get( 'files', absint( sm_post( 'file' ) ) );
	if ( ! $f || ! ( (int) $f->user_id === $uid || sm_can_supervise_team( $f->team_id, $uid ) ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$path = sm_private_dir() . '/team-' . (int) $f->team_id . '/' . basename( $f->stored_name );
	if ( file_exists( $path ) ) {
		wp_delete_file( $path );
	}
	sm_delete( 'files', $f->id );
	sm_back( __( 'File deleted.', 'skillmatch' ) );
}

/* ------------------------------------------------------------------ */
/* Chat (polling)                                                      */
/* ------------------------------------------------------------------ */

function sm_render_message( $msg ) {
	$mine = (int) $msg->user_id === get_current_user_id();
	$role = sm_user_portal( $msg->user_id );
	$text = 'commit' === $msg->type ? '🔗 ' . esc_html__( 'Commit:', 'skillmatch' ) . ' ' . make_clickable( esc_html( $msg->message ) ) : nl2br( make_clickable( esc_html( $msg->message ) ) );
	return '<div class="sm-msg' . ( $mine ? ' is-mine' : '' ) . '" data-id="' . (int) $msg->id . '"><div class="sm-msg-meta"><strong>' . esc_html( sm_user_name( $msg->user_id ) ) . '</strong>'
		. ( 'student' !== $role ? ' ' . sm_badge( ucfirst( $role ), 'primary' ) : '' ) . '<time>' . esc_html( sm_date( $msg->created_at, true ) ) . '</time></div><div class="sm-msg-text">' . $text . '</div></div>';
}

function sm_get_messages( $team_id, $after = 0, $limit = 50 ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'messages' ) . ' WHERE team_id = %d AND id > %d ORDER BY id DESC LIMIT %d', $team_id, $after, $limit ) );
	return array_reverse( $rows );
}

function sm_render_chat( $team_id ) {
	$html = '';
	foreach ( sm_get_messages( $team_id ) as $m ) {
		$html .= sm_render_message( $m );
	}
	$body = '<div class="sm-chat" data-team="' . (int) $team_id . '"><div class="sm-chat-log" aria-live="polite">' . ( $html ? $html : '<p class="sm-muted sm-chat-empty">' . esc_html__( 'No messages yet. Say hello to your team!', 'skillmatch' ) . '</p>' ) . '</div>'
		. '<form method="post" class="sm-chat-form">' . sm_form_fields( 'send_message' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '">'
		. '<textarea name="message" rows="2" required maxlength="2000" placeholder="' . esc_attr__( 'Write a message…', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Message', 'skillmatch' ) . '"></textarea>'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Send', 'skillmatch' ) . '</button></form></div>';
	return sm_card( __( 'Team chat', 'skillmatch' ), $body, '', '<span class="sm-muted">' . esc_html__( 'Updates every 15 seconds', 'skillmatch' ) . '</span>' );
}

function sm_save_message( $team_id, $uid, $text, $type = 'text' ) {
	$text = trim( $text );
	if ( '' === $text || ! sm_can_view_team( $team_id, $uid ) ) {
		return 0;
	}
	return sm_insert( 'messages', array( 'team_id' => $team_id, 'user_id' => $uid, 'type' => $type, 'message' => mb_substr( $text, 0, 2000 ) ) );
}

/** Normal form post (works without JavaScript). */
function sm_do_send_message( $uid ) {
	if ( ! sm_save_message( absint( sm_post( 'team' ) ), $uid, sm_post_textarea( 'message' ) ) ) {
		sm_back( 'Message not sent.', 'err' );
	}
	sm_back();
}

/** AJAX: send + poll. Both check the nonce and team access. */
add_action( 'wp_ajax_sm_chat', function () {
	check_ajax_referer( 'sm_ajax', 'nonce' );
	$team_id = isset( $_POST['team'] ) ? absint( $_POST['team'] ) : 0;
	if ( ! sm_can_view_team( $team_id ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	if ( ! empty( $_POST['message'] ) ) {
		sm_save_message( $team_id, get_current_user_id(), sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) );
	}
	$html = '';
	foreach ( sm_get_messages( $team_id, isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0 ) as $m ) {
		$html .= sm_render_message( $m );
	}
	wp_send_json_success( array( 'html' => $html ) );
} );

/* ------------------------------------------------------------------ */
/* Repository + commit references                                      */
/* ------------------------------------------------------------------ */

function sm_render_repository( $team_id ) {
	global $wpdb;
	$team    = sm_get_team( $team_id );
	$commits = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'messages' ) . " WHERE team_id = %d AND type = 'commit' ORDER BY id DESC LIMIT 10", $team_id ) );
	$body    = $team->repo_url ? '<p><a class="sm-repo" href="' . esc_url( $team->repo_url ) . '" target="_blank" rel="noopener">' . esc_html( $team->repo_url ) . ' ↗</a></p>' : '<p class="sm-muted">' . esc_html__( 'No repository linked yet.', 'skillmatch' ) . '</p>';
	if ( sm_is_team_leader( $team_id ) || sm_can_supervise_team( $team_id ) ) {
		$body .= '<form method="post" class="sm-form sm-inline-fields">' . sm_form_fields( 'save_repo' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '"><input type="url" name="repo_url" value="' . esc_attr( $team->repo_url ) . '" placeholder="https://github.com/team/project" aria-label="' . esc_attr__( 'Repository URL', 'skillmatch' ) . '"><button class="sm-btn sm-btn-ghost" type="submit">' . esc_html__( 'Save URL', 'skillmatch' ) . '</button></form>';
	}
	$body .= '<form method="post" class="sm-form sm-inline-fields">' . sm_form_fields( 'add_commit' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '"><input name="commit" required placeholder="' . esc_attr__( 'Commit URL or hash + short note', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Commit reference', 'skillmatch' ) . '"><button class="sm-btn sm-btn-ghost" type="submit">' . esc_html__( 'Share commit', 'skillmatch' ) . '</button></form>';
	if ( $commits ) {
		$body .= '<ul class="sm-list">';
		foreach ( $commits as $c ) {
			$body .= '<li class="sm-list-row"><span>' . make_clickable( esc_html( $c->message ) ) . '</span><small>' . esc_html( sm_user_name( $c->user_id ) . ' · ' . sm_date( $c->created_at ) ) . '</small></li>';
		}
		$body .= '</ul>';
	}
	return sm_card( __( 'Project repository', 'skillmatch' ), $body );
}

function sm_do_save_repo( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	if ( ! ( sm_is_team_leader( $team_id, $uid ) || sm_can_supervise_team( $team_id, $uid ) ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_update( 'teams', $team_id, array( 'repo_url' => esc_url_raw( sm_post( 'repo_url' ) ) ) );
	sm_back( __( 'Repository saved.', 'skillmatch' ) );
}

function sm_do_add_commit( $uid ) {
	if ( ! sm_save_message( absint( sm_post( 'team' ) ), $uid, sm_post( 'commit' ), 'commit' ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_back( __( 'Commit reference shared.', 'skillmatch' ) );
}

/* ------------------------------------------------------------------ */
/* Weekly progress updates                                             */
/* ------------------------------------------------------------------ */

function sm_week_start() {
	return gmdate( 'Y-m-d', strtotime( 'monday this week', current_time( 'timestamp' ) ) );
}

function sm_render_weekly_updates( $team_id, $show_form = true ) {
	global $wpdb;
	$uid     = get_current_user_id();
	$updates = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d ORDER BY week_start DESC, id DESC LIMIT 30', $team_id ) );
	$mine    = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d AND user_id = %d AND week_start = %s', $team_id, $uid, sm_week_start() ) );
	$body    = '';
	if ( $show_form && current_user_can( 'sm_student' ) ) {
		$body .= $mine ? '<div class="sm-alert sm-alert-ok">' . esc_html__( 'You submitted this week\'s update. You can edit it until Sunday.', 'skillmatch' ) . '</div>' : '<div class="sm-alert sm-alert-warn">' . esc_html__( 'Weekly update due — tell your supervisor what you did this week.', 'skillmatch' ) . '</div>';
		$body .= '<form method="post" class="sm-form">' . sm_form_fields( 'weekly_update' ) . '<div class="sm-grid-3">'
			. '<label>' . esc_html__( 'Done this week', 'skillmatch' ) . ' *<textarea name="done" rows="3" required>' . esc_textarea( $mine ? $mine->done : '' ) . '</textarea></label>'
			. '<label>' . esc_html__( 'Plan for next week', 'skillmatch' ) . '<textarea name="next" rows="3">' . esc_textarea( $mine ? $mine->next_steps : '' ) . '</textarea></label>'
			. '<label>' . esc_html__( 'Blockers', 'skillmatch' ) . '<textarea name="blockers" rows="3">' . esc_textarea( $mine ? $mine->blockers : '' ) . '</textarea></label></div>'
			. '<button class="sm-btn" type="submit">' . esc_html( $mine ? __( 'Update', 'skillmatch' ) : __( 'Submit weekly update', 'skillmatch' ) ) . '</button></form>';
	}
	$items = '';
	foreach ( $updates as $u ) {
		$comment = '';
		if ( sm_can_supervise_team( $team_id ) ) {
			$comment = '<form method="post" class="sm-inline-fields">' . sm_form_fields( 'comment_update' ) . '<input type="hidden" name="update" value="' . (int) $u->id . '"><input name="comment" value="' . esc_attr( $u->supervisor_comment ) . '" placeholder="' . esc_attr__( 'Supervisor comment', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Supervisor comment', 'skillmatch' ) . '"><button class="sm-btn sm-btn-sm" type="submit">' . esc_html__( 'Save', 'skillmatch' ) . '</button></form>';
		} elseif ( $u->supervisor_comment ) {
			$comment = '<div class="sm-feedback"><strong>' . esc_html__( 'Supervisor:', 'skillmatch' ) . '</strong> ' . esc_html( $u->supervisor_comment ) . '</div>';
		}
		$items .= '<li><div class="sm-tl-head"><strong>' . esc_html( sm_user_name( $u->user_id ) ) . '</strong><small>' . esc_html( sprintf( __( 'Week of %s', 'skillmatch' ), sm_date( $u->week_start ) ) ) . '</small></div>'
			. '<p><b>' . esc_html__( 'Done:', 'skillmatch' ) . '</b> ' . nl2br( esc_html( $u->done ) ) . '</p>'
			. ( $u->next_steps ? '<p><b>' . esc_html__( 'Next:', 'skillmatch' ) . '</b> ' . nl2br( esc_html( $u->next_steps ) ) . '</p>' : '' )
			. ( $u->blockers ? '<p><b>' . esc_html__( 'Blockers:', 'skillmatch' ) . '</b> ' . nl2br( esc_html( $u->blockers ) ) . '</p>' : '' ) . $comment . '</li>';
	}
	return sm_card( __( 'Weekly progress updates', 'skillmatch' ), $body . ( $items ? '<ul class="sm-timeline">' . $items . '</ul>' : sm_empty( __( 'No weekly updates yet.', 'skillmatch' ) ) ) );
}

function sm_do_weekly_update( $uid ) {
	global $wpdb;
	$team_id = sm_user_team_id( $uid );
	if ( ! $team_id || '' === sm_post_textarea( 'done' ) ) {
		sm_back( __( 'Please describe what you did this week.', 'skillmatch' ), 'err' );
	}
	$data = array( 'done' => sm_post_textarea( 'done' ), 'next_steps' => sm_post_textarea( 'next' ), 'blockers' => sm_post_textarea( 'blockers' ) );
	$id   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d AND user_id = %d AND week_start = %s', $team_id, $uid, sm_week_start() ) );
	if ( $id ) {
		sm_update( 'weekly_updates', $id, $data );
	} else {
		sm_insert( 'weekly_updates', $data + array( 'team_id' => $team_id, 'user_id' => $uid, 'week_start' => sm_week_start() ) );
		sm_log( $team_id, sprintf( '%s submitted a weekly update', sm_user_name( $uid ) ), 'weekly' );
	}
	sm_back( __( 'Weekly update saved.', 'skillmatch' ) );
}

function sm_do_comment_update( $uid ) {
	$u = sm_get( 'weekly_updates', absint( sm_post( 'update' ) ) );
	if ( ! $u || ! sm_can_supervise_team( $u->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_update( 'weekly_updates', $u->id, array( 'supervisor_comment' => sm_post( 'comment' ) ) );
	sm_back( __( 'Comment saved.', 'skillmatch' ) );
}

/** [sm_workspace] — student workspace page. */
add_shortcode( 'sm_workspace', function () {
	$team_id = sm_user_team_id( get_current_user_id() );
	if ( ! current_user_can( 'sm_student' ) || ! $team_id ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'Join a team to use the team workspace.', 'skillmatch' ) ) ) );
	}
	return sm_wrap( '<div class="sm-split sm-split-wide"><div>' . sm_render_chat( $team_id ) . '</div><div>' . sm_render_files( $team_id ) . sm_render_repository( $team_id ) . '</div></div>' . sm_render_weekly_updates( $team_id ) );
} );
