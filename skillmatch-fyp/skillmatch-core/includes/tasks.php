<?php
/**
 * TASKS, TASK ALLOCATION ALGORITHM AND SUBMISSIONS
 * ================================================
 * After the supervisor approves a project, the system suggests who should do each task.
 * For every task and every team member we calculate a suitability score (0-100):
 *
 *   Skill match   60%  = average over the task's skills of (member level / 3)
 *   Workload      25%  = 1 - (member's open task weight / (highest open weight in team + 1))
 *   Interest      15%  = task skills the member ticked as "want to work on" / task skills
 *
 * Tasks are handled from the heaviest to the lightest. After each assignment the chosen member's
 * workload goes up, so work is spread fairly. The supervisor can change any suggestion before saving.
 *
 * Task status flow: todo -> in_progress -> submitted -> completed
 *                                            \-> revision -> submitted ...
 */
defined( 'ABSPATH' ) || exit;

function sm_team_tasks( $team_id, $user_id = 0 ) {
	global $wpdb;
	$sql = 'SELECT * FROM ' . sm_table( 'tasks' ) . ' WHERE team_id = %d';
	$arg = array( $team_id );
	if ( $user_id ) {
		$sql  .= ' AND assigned_to = %d';
		$arg[] = $user_id;
	}
	return $wpdb->get_results( $wpdb->prepare( $sql . " ORDER BY status = 'completed', due_date = '0000-00-00', due_date ASC, id ASC", $arg ) );
}

/** Score every member for a task. $open_weight = array( user_id => open task weight ). */
function sm_rank_members_for_task( array $skills, array $members, array $open_weight ) {
	$max_load = $open_weight ? max( $open_weight ) : 0;
	$ranked   = array();
	foreach ( $members as $m ) {
		$levels = sm_user_skills( $m );
		$want   = array_map( 'intval', sm_user_list_meta( $m, 'sm_skill_interest' ) );
		$skill  = 0;
		$likes  = 0;
		foreach ( $skills as $s ) {
			$skill += ( isset( $levels[ $s ] ) ? $levels[ $s ] : 0 ) / 3;
			$likes += in_array( $s, $want, true ) ? 1 : 0;
		}
		$n        = max( 1, count( $skills ) );
		$f_skill  = $skills ? $skill / $n : 0.5;
		$f_load   = 1 - ( ( isset( $open_weight[ $m ] ) ? $open_weight[ $m ] : 0 ) / ( $max_load + 1 ) );
		$f_like   = $skills ? $likes / $n : 0;
		$score    = (int) round( 60 * $f_skill + 25 * $f_load + 15 * $f_like );
		$why      = array();
		foreach ( $skills as $s ) {
			if ( ! empty( $levels[ $s ] ) ) {
				$why[] = sm_skill_name( $s ) . ' ' . sm_level_label( $levels[ $s ] );
			}
		}
		$why[]        = sprintf( _n( '%d open task point', '%d open task points', (int) ( isset( $open_weight[ $m ] ) ? $open_weight[ $m ] : 0 ), 'skillmatch' ), (int) ( isset( $open_weight[ $m ] ) ? $open_weight[ $m ] : 0 ) );
		if ( $likes ) {
			$why[] = __( 'interested', 'skillmatch' );
		}
		$ranked[ $m ] = array( 'score' => $score, 'why' => implode( ', ', $why ) );
	}
	uasort( $ranked, function ( $a, $b ) {
		return $b['score'] - $a['score'];
	} );
	return $ranked;
}

/** Current open (not completed) task weight per member. */
function sm_open_weights( $team_id, array $members ) {
	$load = array_fill_keys( $members, 0 );
	foreach ( sm_team_tasks( $team_id ) as $t ) {
		if ( 'completed' !== $t->status && isset( $load[ (int) $t->assigned_to ] ) ) {
			$load[ (int) $t->assigned_to ] += (int) $t->weight;
		}
	}
	return $load;
}

/** Suggested distribution for the team's approved project. */
function sm_suggest_distribution( $team_id ) {
	$team    = sm_get_team( $team_id );
	$members = sm_team_member_ids( $team_id );
	$plan    = sm_project_task_plan( $team->project_id );
	if ( ! $plan ) { // no plan entered by admin: one task per required skill
		foreach ( sm_project_requirements( $team->project_id ) as $skill => $min ) {
			$plan[] = array( 'title' => sprintf( __( '%s module', 'skillmatch' ), sm_skill_name( $skill ) ), 'skills' => array( $skill ), 'weight' => $min + 1, 'days' => 21, 'priority' => 'medium' );
		}
	}
	usort( $plan, function ( $a, $b ) {
		return $b['weight'] - $a['weight'];
	} );
	$load = sm_open_weights( $team_id, $members );
	foreach ( $plan as &$task ) {
		$ranked          = sm_rank_members_for_task( $task['skills'], $members, $load );
		$best            = array_key_first( $ranked );
		$task['user']    = $best;
		$task['why']     = $ranked[ $best ]['why'];
		$task['fit']     = $ranked[ $best ]['score'];
		$load[ $best ]  += $task['weight'];
	}
	unset( $task );

	// Fairness pass: every member should get at least one task. A member with none
	// takes the task they fit best from a member who holds more than one.
	$count = array_fill_keys( $members, 0 );
	foreach ( $plan as $task ) {
		$count[ $task['user'] ]++;
	}
	foreach ( $members as $m ) {
		if ( $count[ $m ] > 0 ) {
			continue;
		}
		$pick = null;
		$fit  = -1;
		foreach ( $plan as $i => $task ) {
			if ( $count[ $task['user'] ] < 2 ) {
				continue;
			}
			$r = sm_rank_members_for_task( $task['skills'], array( $m ), $load );
			if ( $r[ $m ]['score'] > $fit ) {
				$pick = $i;
				$fit  = $r[ $m ]['score'];
				$why  = $r[ $m ]['why'];
			}
		}
		if ( null === $pick ) {
			break; // fewer tasks than members
		}
		$old             = $plan[ $pick ]['user'];
		$load[ $old ]   -= $plan[ $pick ]['weight'];
		$load[ $m ]     += $plan[ $pick ]['weight'];
		$count[ $old ]--;
		$count[ $m ]++;
		$plan[ $pick ]['user'] = $m;
		$plan[ $pick ]['fit']  = $fit;
		$plan[ $pick ]['why']  = trim( $why . ', ' . __( 'fair share (every member gets a task)', 'skillmatch' ), ', ' );
	}
	return $plan;
}

/* ------------------------------------------------------------------ */
/* Supervisor: distribution form + task management                     */
/* ------------------------------------------------------------------ */

function sm_member_options( $team_id ) {
	$opts = array();
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		$opts[ $m ] = sm_user_name( $m );
	}
	return $opts;
}

function sm_render_distribution( $team_id ) {
	$rows  = '';
	$start = current_time( 'timestamp' );
	foreach ( sm_suggest_distribution( $team_id ) as $i => $t ) {
		$skills = implode( ', ', array_map( 'sm_skill_name', $t['skills'] ) );
		$rows  .= '<tr><td data-l="' . esc_attr__( 'Include', 'skillmatch' ) . '"><input type="checkbox" name="t[' . $i . '][on]" value="1" checked aria-label="' . esc_attr__( 'Include task', 'skillmatch' ) . '"></td>'
			. '<td data-l="' . esc_attr__( 'Task', 'skillmatch' ) . '"><input name="t[' . $i . '][title]" value="' . esc_attr( $t['title'] ) . '"><small>' . esc_html( $skills ) . '</small><input type="hidden" name="t[' . $i . '][skills]" value="' . esc_attr( implode( ',', $t['skills'] ) ) . '"></td>'
			. '<td data-l="' . esc_attr__( 'Assign to', 'skillmatch' ) . '">' . sm_select( 't[' . $i . '][user]', sm_member_options( $team_id ), $t['user'], false ) . '<small>' . esc_html( sprintf( __( 'Suggested (%1$d%%): %2$s', 'skillmatch' ), $t['fit'], $t['why'] ) ) . '</small></td>'
			. '<td data-l="' . esc_attr__( 'Weight', 'skillmatch' ) . '"><input type="number" min="1" max="5" name="t[' . $i . '][weight]" value="' . (int) $t['weight'] . '"></td>'
			. '<td data-l="' . esc_attr__( 'Deadline', 'skillmatch' ) . '"><input type="date" name="t[' . $i . '][due]" value="' . esc_attr( gmdate( 'Y-m-d', $start + $t['days'] * DAY_IN_SECONDS ) ) . '"></td>'
			. '<td data-l="' . esc_attr__( 'Priority', 'skillmatch' ) . '">' . sm_select( 't[' . $i . '][priority]', array( 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High' ), $t['priority'], false ) . '</td></tr>';
	}
	if ( ! $rows ) {
		return '';
	}
	$form = '<p class="sm-muted">' . esc_html__( 'Suggested by the task allocation algorithm (skill 60%, workload 25%, interest 15%). Change anything, then create the tasks.', 'skillmatch' ) . '</p>'
		. '<form method="post">' . sm_form_fields( 'create_tasks_bulk' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '">'
		. '<div class="sm-table-wrap"><table class="sm-table stack"><thead><tr><th>' . esc_html__( 'Include', 'skillmatch' ) . '</th><th>' . esc_html__( 'Task', 'skillmatch' ) . '</th><th>' . esc_html__( 'Assign to', 'skillmatch' ) . '</th><th>' . esc_html__( 'Weight', 'skillmatch' ) . '</th><th>' . esc_html__( 'Deadline', 'skillmatch' ) . '</th><th>' . esc_html__( 'Priority', 'skillmatch' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Approve distribution & create tasks', 'skillmatch' ) . '</button></form>';
	return sm_card( __( 'Suggested task distribution', 'skillmatch' ), $form, 'sm-highlight' );
}

function sm_do_create_tasks_bulk( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	if ( ! sm_can_supervise_team( $team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$members = sm_team_member_ids( $team_id );
	$count   = 0;
	foreach ( isset( $_POST['t'] ) ? (array) wp_unslash( $_POST['t'] ) : array() as $row ) {
		if ( empty( $row['on'] ) || '' === trim( (string) $row['title'] ) ) {
			continue;
		}
		$user = absint( $row['user'] );
		sm_insert( 'tasks', array(
			'team_id'         => $team_id,
			'title'           => sanitize_text_field( $row['title'] ),
			'assigned_to'     => in_array( $user, $members, true ) ? $user : 0,
			'required_skills' => implode( ',', array_map( 'absint', explode( ',', (string) $row['skills'] ) ) ),
			'start_date'      => current_time( 'Y-m-d' ),
			'due_date'        => sm_clean_date( $row['due'] ),
			'priority'        => in_array( $row['priority'], array( 'low', 'medium', 'high' ), true ) ? $row['priority'] : 'medium',
			'weight'          => max( 1, min( 5, absint( $row['weight'] ) ) ),
			'status'          => 'todo',
			'created_by'      => $uid,
			'suggested'       => 1,
		) );
		$count++;
	}
	update_option( 'sm_distributed_' . $team_id, 1, false );
	sm_log( $team_id, sprintf( '%1$s created %2$d tasks from the suggested distribution', sm_user_name( $uid ), $count ), 'task' );
	sm_back( sprintf( __( '%d tasks created.', 'skillmatch' ), $count ) );
}

function sm_clean_date( $value ) {
	$value = sanitize_text_field( (string) $value );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : null;
}

/** Manual task form (supervisor). Leave "Assign to" empty to let the algorithm choose. */
function sm_render_task_form( $team_id ) {
	$skills = '';
	foreach ( sm_all_skills() as $id => $name ) {
		$skills .= '<label class="sm-chip-check"><input type="checkbox" name="skills[]" value="' . (int) $id . '"><span>' . esc_html( $name ) . '</span></label>';
	}
	$form = '<form method="post" class="sm-form">' . sm_form_fields( 'save_task' ) . '<input type="hidden" name="team" value="' . (int) $team_id . '">'
		. '<div class="sm-grid-2"><label>' . esc_html__( 'Task title', 'skillmatch' ) . ' *<input name="title" required></label>'
		. '<label>' . esc_html__( 'Assign to', 'skillmatch' ) . sm_select( 'assigned_to', array( 0 => __( 'Recommend best student automatically', 'skillmatch' ) ) + sm_member_options( $team_id ), 0, false ) . '</label>'
		. '<label>' . esc_html__( 'Start date', 'skillmatch' ) . '<input type="date" name="start_date" value="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label>'
		. '<label>' . esc_html__( 'Deadline', 'skillmatch' ) . '<input type="date" name="due_date"></label>'
		. '<label>' . esc_html__( 'Priority', 'skillmatch' ) . sm_select( 'priority', array( 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High' ), 'medium', false ) . '</label>'
		. '<label>' . esc_html__( 'Weight (importance 1-5)', 'skillmatch' ) . '<input type="number" name="weight" min="1" max="5" value="1"></label></div>'
		. '<label class="sm-block">' . esc_html__( 'Description', 'skillmatch' ) . '<textarea name="description" rows="3"></textarea></label>'
		. '<p class="sm-label">' . esc_html__( 'Required skills', 'skillmatch' ) . '</p><div class="sm-chips-input">' . $skills . '</div>'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Create task', 'skillmatch' ) . '</button></form>';
	return '<details class="sm-details sm-card"><summary>' . esc_html__( '+ Create a task manually', 'skillmatch' ) . '</summary>' . $form . '</details>';
}

function sm_do_save_task( $uid ) {
	$team_id = absint( sm_post( 'team' ) );
	if ( ! sm_can_supervise_team( $team_id, $uid ) || '' === sm_post( 'title' ) ) {
		sm_back( __( 'Not allowed or title missing.', 'skillmatch' ), 'err' );
	}
	$members = sm_team_member_ids( $team_id );
	$skills  = isset( $_POST['skills'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['skills'] ) ) : array();
	$user    = absint( sm_post( 'assigned_to' ) );
	if ( ! in_array( $user, $members, true ) ) {
		$ranked = sm_rank_members_for_task( $skills, $members, sm_open_weights( $team_id, $members ) );
		$user   = (int) array_key_first( $ranked );
	}
	sm_insert( 'tasks', array(
		'team_id'         => $team_id,
		'title'           => sm_post( 'title' ),
		'description'     => sm_post_textarea( 'description' ),
		'assigned_to'     => $user,
		'required_skills' => implode( ',', $skills ),
		'start_date'      => sm_clean_date( sm_post( 'start_date' ) ),
		'due_date'        => sm_clean_date( sm_post( 'due_date' ) ),
		'priority'        => in_array( sm_post( 'priority' ), array( 'low', 'medium', 'high' ), true ) ? sm_post( 'priority' ) : 'medium',
		'weight'          => max( 1, min( 5, absint( sm_post( 'weight', 1 ) ) ) ),
		'status'          => 'todo',
		'created_by'      => $uid,
	) );
	sm_log( $team_id, sprintf( '%1$s created task "%2$s" for %3$s', sm_user_name( $uid ), sm_post( 'title' ), sm_user_name( $user ) ), 'task' );
	sm_back( sprintf( __( 'Task created and assigned to %s.', 'skillmatch' ), sm_user_name( $user ) ) );
}

/** Supervisor task table with inline reassign / edit. */
function sm_render_task_manager( $team_id ) {
	$tasks = sm_team_tasks( $team_id );
	if ( ! $tasks ) {
		return sm_card( __( 'Tasks', 'skillmatch' ), sm_empty( __( 'No tasks yet.', 'skillmatch' ) ) );
	}
	$status_opts = array();
	foreach ( sm_task_statuses() as $k => $v ) {
		$status_opts[ $k ] = $v[0];
	}
	$rows = '';
	foreach ( $tasks as $t ) {
		$overdue = sm_task_overdue( $t ) ? ' ' . sm_badge( __( 'Overdue', 'skillmatch' ), 'danger' ) : '';
		$rows   .= '<tr><td data-l="' . esc_attr__( 'Task', 'skillmatch' ) . '"><strong>' . esc_html( $t->title ) . '</strong>' . $overdue . '<small>' . esc_html( implode( ', ', array_filter( array_map( 'sm_skill_name', array_map( 'intval', explode( ',', (string) $t->required_skills ) ) ) ) ) ) . '</small></td>'
			. '<td colspan="5"><form method="post" class="sm-row-form">' . sm_form_fields( 'update_task' ) . '<input type="hidden" name="task" value="' . (int) $t->id . '">'
			. sm_select( 'assigned_to', sm_member_options( $team_id ), $t->assigned_to, false, 'aria-label="' . esc_attr__( 'Assigned student', 'skillmatch' ) . '"' )
			. sm_select( 'status', $status_opts, $t->status, false, 'aria-label="' . esc_attr__( 'Status', 'skillmatch' ) . '"' )
			. '<input type="date" name="due_date" value="' . esc_attr( $t->due_date ) . '" aria-label="' . esc_attr__( 'Deadline', 'skillmatch' ) . '">'
			. '<input type="number" min="1" max="5" name="weight" value="' . (int) $t->weight . '" aria-label="' . esc_attr__( 'Weight', 'skillmatch' ) . '" title="' . esc_attr__( 'Weight', 'skillmatch' ) . '">'
			. sm_select( 'priority', array( 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High' ), $t->priority, false, 'aria-label="' . esc_attr__( 'Priority', 'skillmatch' ) . '"' )
			. '<button class="sm-btn sm-btn-sm" type="submit">' . esc_html__( 'Save', 'skillmatch' ) . '</button></form>'
			. sm_button_form( 'delete_task', array( 'task' => $t->id ), __( 'Delete', 'skillmatch' ), 'sm-link sm-link-danger', __( 'Delete this task and its submissions?', 'skillmatch' ) ) . '</td></tr>';
	}
	return sm_card( __( 'Tasks — assign, reassign and edit', 'skillmatch' ), '<div class="sm-table-wrap"><table class="sm-table sm-task-table stack"><thead><tr><th>' . esc_html__( 'Task', 'skillmatch' ) . '</th><th colspan="5">' . esc_html__( 'Student · Status · Deadline · Weight · Priority', 'skillmatch' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>' );
}

function sm_do_update_task( $uid ) {
	$task = sm_get( 'tasks', absint( sm_post( 'task' ) ) );
	if ( ! $task || ! sm_can_supervise_team( $task->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$user   = absint( sm_post( 'assigned_to' ) );
	$status = sm_post( 'status' );
	$data   = array(
		'assigned_to' => in_array( $user, sm_team_member_ids( $task->team_id ), true ) ? $user : $task->assigned_to,
		'status'      => isset( sm_task_statuses()[ $status ] ) ? $status : $task->status,
		'due_date'    => sm_clean_date( sm_post( 'due_date' ) ),
		'weight'      => max( 1, min( 5, absint( sm_post( 'weight', 1 ) ) ) ),
		'priority'    => in_array( sm_post( 'priority' ), array( 'low', 'medium', 'high' ), true ) ? sm_post( 'priority' ) : $task->priority,
		'updated_at'  => current_time( 'mysql' ),
	);
	$data['completed_at'] = 'completed' === $data['status'] ? ( $task->completed_at ? $task->completed_at : current_time( 'mysql' ) ) : null;
	sm_update( 'tasks', $task->id, $data );
	if ( (int) $data['assigned_to'] !== (int) $task->assigned_to ) {
		sm_log( $task->team_id, sprintf( '%1$s reassigned "%2$s" to %3$s', sm_user_name( $uid ), $task->title, sm_user_name( $data['assigned_to'] ) ), 'task' );
	}
	sm_back( __( 'Task updated.', 'skillmatch' ) );
}

function sm_do_delete_task( $uid ) {
	global $wpdb;
	$task = sm_get( 'tasks', absint( sm_post( 'task' ) ) );
	if ( ! $task || ! sm_can_supervise_team( $task->team_id, $uid ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$wpdb->delete( sm_table( 'submissions' ), array( 'task_id' => $task->id ) );
	sm_delete( 'tasks', $task->id );
	sm_log( $task->team_id, sprintf( '%1$s deleted task "%2$s"', sm_user_name( $uid ), $task->title ), 'task' );
	sm_back( __( 'Task deleted.', 'skillmatch' ) );
}

function sm_task_overdue( $t ) {
	return $t->due_date && '0000-00-00' !== $t->due_date && 'completed' !== $t->status && $t->due_date < current_time( 'Y-m-d' );
}

/* ------------------------------------------------------------------ */
/* Student: my tasks + submissions                                     */
/* ------------------------------------------------------------------ */

add_shortcode( 'sm_my_tasks', function () {
	if ( ! current_user_can( 'sm_student' ) ) {
		return '';
	}
	$uid     = get_current_user_id();
	$team_id = sm_user_team_id( $uid );
	if ( ! $team_id ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'Join a team to receive tasks.', 'skillmatch' ) ) ) );
	}
	$mine = sm_team_tasks( $team_id, $uid );
	$html = '';
	foreach ( $mine as $t ) {
		$html .= sm_render_student_task( $t );
	}
	if ( ! $html ) {
		$html = sm_card( '', sm_empty( __( 'No tasks assigned to you yet. Tasks appear after your supervisor approves the project.', 'skillmatch' ) ) );
	}
	// Whole-team board (read only) so everyone sees who does what.
	$board = '';
	foreach ( sm_task_statuses() as $key => $info ) {
		$items = '';
		foreach ( sm_team_tasks( $team_id ) as $t ) {
			if ( $t->status === $key ) {
				$items .= '<div class="sm-kcard"><strong>' . esc_html( $t->title ) . '</strong><small>' . esc_html( sm_user_name( $t->assigned_to ) . ' · ' . sm_date( $t->due_date ) ) . '</small></div>';
			}
		}
		$board .= '<div class="sm-kcol sm-kcol-' . esc_attr( $key ) . '"><h4>' . esc_html( $info[0] ) . '</h4>' . ( $items ? $items : '<p class="sm-muted">—</p>' ) . '</div>';
	}
	return sm_wrap( '<div class="sm-task-list">' . $html . '</div>' . sm_card( __( 'Team task board', 'skillmatch' ), '<div class="sm-kanban">' . $board . '</div>' ) );
} );

function sm_render_student_task( $t ) {
	$skills = implode( ', ', array_filter( array_map( 'sm_skill_name', array_map( 'intval', explode( ',', (string) $t->required_skills ) ) ) ) );
	$head   = '<div class="sm-task-head"><div><h3>' . esc_html( $t->title ) . '</h3><div class="sm-tags-top">' . sm_status_badge( $t->status ) . sm_priority_badge( $t->priority ) . ( sm_task_overdue( $t ) ? sm_badge( __( 'Overdue', 'skillmatch' ), 'danger' ) : '' ) . '</div></div>'
		. '<dl class="sm-dl"><dt>' . esc_html__( 'Start', 'skillmatch' ) . '</dt><dd>' . esc_html( sm_date( $t->start_date ) ) . '</dd><dt>' . esc_html__( 'Deadline', 'skillmatch' ) . '</dt><dd>' . esc_html( sm_date( $t->due_date ) ) . '</dd><dt>' . esc_html__( 'Weight', 'skillmatch' ) . '</dt><dd>' . (int) $t->weight . '</dd></dl></div>';
	$body   = ( $t->description ? '<p>' . nl2br( esc_html( $t->description ) ) . '</p>' : '' ) . ( $skills ? '<p class="sm-muted">' . esc_html__( 'Skills:', 'skillmatch' ) . ' ' . esc_html( $skills ) . '</p>' : '' );

	if ( 'todo' === $t->status ) {
		$body .= sm_button_form( 'start_task', array( 'task' => $t->id ), __( 'Start task', 'skillmatch' ) );
	}
	if ( in_array( $t->status, array( 'in_progress', 'revision', 'todo' ), true ) ) {
		$body .= '<details class="sm-details"' . ( 'todo' !== $t->status ? ' open' : '' ) . '><summary>' . esc_html__( 'Submit work / evidence', 'skillmatch' ) . '</summary><form method="post" enctype="multipart/form-data" class="sm-form">' . sm_form_fields( 'submit_task' )
			. '<input type="hidden" name="task" value="' . (int) $t->id . '"><label class="sm-block">' . esc_html__( 'What did you complete?', 'skillmatch' ) . ' *<textarea name="note" rows="3" required></textarea></label>'
			. '<label class="sm-block">' . esc_html( sprintf( __( 'Evidence file (%1$s, max %2$d MB)', 'skillmatch' ), implode( ', ', array_keys( sm_allowed_file_types() ) ), sm_max_upload_mb() ) ) . '<input type="file" name="evidence"></label>'
			. '<button class="sm-btn" type="submit">' . esc_html__( 'Submit for review', 'skillmatch' ) . '</button></form></details>';
	}
	$body .= sm_render_feedback_history( $t->id );
	return '<article class="sm-card sm-task">' . $head . $body . '</article>';
}

/** Supervisor Feedback History: every submission of a task with its feedback. */
function sm_render_feedback_history( $task_id ) {
	global $wpdb;
	$subs = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'submissions' ) . ' WHERE task_id = %d ORDER BY id DESC', $task_id ) );
	if ( ! $subs ) {
		return '';
	}
	$items = '';
	foreach ( $subs as $s ) {
		$tone   = array( 'submitted' => 'primary', 'approved' => 'ok', 'revision' => 'warn' );
		$items .= '<li><div class="sm-tl-head">' . sm_badge( ucfirst( $s->status ), isset( $tone[ $s->status ] ) ? $tone[ $s->status ] : 'neutral' ) . '<small>' . esc_html( sm_user_name( $s->user_id ) . ' · ' . sm_date( $s->created_at, true ) ) . '</small></div>'
			. '<p>' . nl2br( esc_html( $s->note ) ) . '</p>' . ( $s->file_id ? sm_file_link( $s->file_id ) : '' )
			. ( $s->feedback ? '<div class="sm-feedback"><strong>' . esc_html( sprintf( __( 'Feedback from %s:', 'skillmatch' ), sm_user_name( $s->reviewed_by ) ) ) . '</strong> ' . nl2br( esc_html( $s->feedback ) ) . '</div>' : '' ) . '</li>';
	}
	return '<h4 class="sm-h4">' . esc_html__( 'Submissions & feedback history', 'skillmatch' ) . '</h4><ul class="sm-timeline">' . $items . '</ul>';
}

function sm_student_owns_task( $task, $uid ) {
	return $task && (int) $task->assigned_to === (int) $uid && (int) $task->team_id === sm_user_team_id( $uid );
}

function sm_do_start_task( $uid ) {
	$task = sm_get( 'tasks', absint( sm_post( 'task' ) ) );
	if ( ! sm_student_owns_task( $task, $uid ) || 'todo' !== $task->status ) {
		sm_back( 'Not allowed.', 'err' );
	}
	sm_update( 'tasks', $task->id, array( 'status' => 'in_progress', 'updated_at' => current_time( 'mysql' ) ) );
	sm_log( $task->team_id, sprintf( '%1$s started "%2$s"', sm_user_name( $uid ), $task->title ), 'task' );
	sm_back( __( 'Task started.', 'skillmatch' ) );
}

function sm_do_submit_task( $uid ) {
	$task = sm_get( 'tasks', absint( sm_post( 'task' ) ) );
	if ( ! sm_student_owns_task( $task, $uid ) || ! in_array( $task->status, array( 'todo', 'in_progress', 'revision' ), true ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$note = sm_post_textarea( 'note' );
	if ( '' === $note ) {
		sm_back( __( 'Please describe what you completed.', 'skillmatch' ), 'err' );
	}
	$file_id = 0;
	if ( ! empty( $_FILES['evidence']['name'] ) ) {
		$file_id = sm_store_upload( $_FILES['evidence'], $task->team_id, $task->id ); // returns WP_Error on bad file
		if ( is_wp_error( $file_id ) ) {
			sm_back( $file_id->get_error_message(), 'err' );
		}
	}
	sm_insert( 'submissions', array( 'task_id' => $task->id, 'user_id' => $uid, 'note' => $note, 'file_id' => $file_id, 'status' => 'submitted' ) );
	sm_update( 'tasks', $task->id, array( 'status' => 'submitted', 'updated_at' => current_time( 'mysql' ) ) );
	sm_log( $task->team_id, sprintf( '%1$s submitted "%2$s"', sm_user_name( $uid ), $task->title ), 'submission' );
	sm_back( __( 'Submitted for supervisor review.', 'skillmatch' ) );
}

/** Supervisor review form for one submission. */
function sm_render_review_item( $s ) {
	$task = sm_get( 'tasks', $s->task_id );
	$team = sm_get_team( $task->team_id );
	return '<article class="sm-card sm-review"><div class="sm-task-head"><div><h3>' . esc_html( $task->title ) . '</h3><small class="sm-muted">' . esc_html( sprintf( '%1$s · %2$s · %3$s', $team->name, sm_user_name( $s->user_id ), sm_date( $s->created_at, true ) ) ) . '</small></div>' . sm_status_badge( $task->status ) . '</div>'
		. '<p>' . nl2br( esc_html( $s->note ) ) . '</p>' . ( $s->file_id ? sm_file_link( $s->file_id ) : '' )
		. '<form method="post" class="sm-form">' . sm_form_fields( 'review_submission' ) . '<input type="hidden" name="submission" value="' . (int) $s->id . '">'
		. '<label class="sm-block">' . esc_html__( 'Feedback', 'skillmatch' ) . '<textarea name="feedback" rows="2"></textarea></label>'
		. '<div class="sm-actions"><button class="sm-btn sm-btn-sm" name="decision" value="approved">' . esc_html__( 'Approve (Completed)', 'skillmatch' ) . '</button>'
		. '<button class="sm-btn sm-btn-sm sm-btn-warn" name="decision" value="revision">' . esc_html__( 'Needs revision', 'skillmatch' ) . '</button></div></form></article>';
}

function sm_do_review_submission( $uid ) {
	$sub  = sm_get( 'submissions', absint( sm_post( 'submission' ) ) );
	$task = $sub ? sm_get( 'tasks', $sub->task_id ) : null;
	if ( ! $task || ! sm_can_supervise_team( $task->team_id, $uid ) || 'submitted' !== $sub->status ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$decision = 'approved' === sm_post( 'decision' ) ? 'approved' : 'revision';
	sm_update( 'submissions', $sub->id, array( 'status' => $decision, 'feedback' => sm_post_textarea( 'feedback' ), 'reviewed_by' => $uid, 'reviewed_at' => current_time( 'mysql' ) ) );
	sm_update( 'tasks', $task->id, array(
		'status'       => 'approved' === $decision ? 'completed' : 'revision',
		'completed_at' => 'approved' === $decision ? current_time( 'mysql' ) : null,
		'updated_at'   => current_time( 'mysql' ),
	) );
	sm_log( $task->team_id, sprintf( '%1$s marked "%2$s" as %3$s', sm_user_name( $uid ), $task->title, 'approved' === $decision ? 'completed' : 'needs revision' ), 'review' );
	$student = get_userdata( $sub->user_id );
	if ( $student ) {
		wp_mail( $student->user_email, __( 'SkillMatch: submission reviewed', 'skillmatch' ), sprintf( __( "Your submission for \"%1\$s\" was reviewed: %2\$s.\n%3\$s", 'skillmatch' ), $task->title, 'approved' === $decision ? 'Completed' : 'Needs revision', sm_page_url( 'student_tasks' ) ) );
	}
	sm_back( __( 'Review saved.', 'skillmatch' ) );
}
