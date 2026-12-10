<?php
/**
 * PROGRESS, CONTRIBUTION AND RISK
 * ===============================
 * Progress is never typed in by users. It is calculated from task weights:
 *     progress % = sum(weight of completed tasks) / sum(weight of all tasks) * 100
 * Example: 10 tasks of weight 1, 6 completed  ->  6 / 10 = 60%.
 * Supervisors give important tasks a higher weight (1-5), so they count more.
 *
 * Project Risk Indicator (per team), points:
 *     +2 per overdue task, +1 per member without a weekly update in the last 8 days,
 *     +1 per "needs revision" decision in the last 30 days.
 *     0-1 = Low, 2-4 = Medium, 5+ = High.
 */
defined( 'ABSPATH' ) || exit;

/** Progress numbers for a team (or for one member when $user_id is given). */
function sm_progress_stats( $team_id, $user_id = 0 ) {
	$tasks = sm_team_tasks( $team_id, $user_id );
	$s     = array( 'total' => count( $tasks ), 'completed' => 0, 'pending' => 0, 'overdue' => 0, 'submitted' => 0, 'w_done' => 0, 'w_all' => 0, 'upcoming' => array(), 'overdue_list' => array() );
	$today = current_time( 'Y-m-d' );
	$soon  = gmdate( 'Y-m-d', current_time( 'timestamp' ) + 7 * DAY_IN_SECONDS );
	foreach ( $tasks as $t ) {
		$s['w_all'] += (int) $t->weight;
		if ( 'completed' === $t->status ) {
			$s['completed']++;
			$s['w_done'] += (int) $t->weight;
			continue;
		}
		$s['pending']++;
		if ( 'submitted' === $t->status ) {
			$s['submitted']++;
		}
		if ( sm_task_overdue( $t ) ) {
			$s['overdue']++;
			$s['overdue_list'][] = $t;
		} elseif ( $t->due_date && $t->due_date >= $today && $t->due_date <= $soon ) {
			$s['upcoming'][] = $t;
		}
	}
	$s['percent'] = $s['w_all'] ? (int) round( $s['w_done'] / $s['w_all'] * 100 ) : 0;
	return $s;
}

function sm_team_milestones( $team_id ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'milestones' ) . " WHERE team_id = %d ORDER BY due_date = '0000-00-00', due_date ASC", $team_id ) );
}

/** Individual Contribution Report rows for every member. */
function sm_contribution_report( $team_id ) {
	global $wpdb;
	$team_stats = sm_progress_stats( $team_id );
	$rows       = array();
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		$p    = sm_progress_stats( $team_id, $m );
		$done = $p['completed'] ? $p['w_done'] / $p['completed'] : 0;
		$rows[ $m ] = array(
			'tasks'      => $p['total'],
			'completed'  => $p['completed'],
			'overdue'    => $p['overdue'],
			'percent'    => $p['percent'],
			'difficulty' => round( $done, 1 ), // average weight of completed tasks
			'share'      => $team_stats['w_done'] ? (int) round( $p['w_done'] / $team_stats['w_done'] * 100 ) : 0,
			'evidence'   => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'submissions' ) . ' s JOIN ' . sm_table( 'tasks' ) . ' t ON t.id = s.task_id WHERE t.team_id = %d AND s.user_id = %d', $team_id, $m ) ),
			'files'      => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'files' ) . ' WHERE team_id = %d AND user_id = %d', $team_id, $m ) ),
			'messages'   => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'messages' ) . ' WHERE team_id = %d AND user_id = %d', $team_id, $m ) ),
			'updates'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d AND user_id = %d', $team_id, $m ) ),
		);
	}
	return $rows;
}

function sm_team_risk( $team_id ) {
	global $wpdb;
	$reasons = array();
	$points  = 0;
	$stats   = sm_progress_stats( $team_id );
	if ( $stats['overdue'] ) {
		$points   += 2 * $stats['overdue'];
		$reasons[] = sprintf( _n( '%d overdue task', '%d overdue tasks', $stats['overdue'], 'skillmatch' ), $stats['overdue'] );
	}
	$team = sm_get_team( $team_id );
	if ( $team && 'approved' === $team->project_status ) { // weekly updates are only expected once work has started
		$since   = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 8 * DAY_IN_SECONDS );
		$missing = 0;
		foreach ( sm_team_member_ids( $team_id ) as $m ) {
			$has = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d AND user_id = %d AND created_at >= %s LIMIT 1', $team_id, $m, $since ) );
			$missing += $has ? 0 : 1;
		}
		if ( $missing ) {
			$points   += $missing;
			$reasons[] = sprintf( _n( '%d member missed the weekly update', '%d members missed the weekly update', $missing, 'skillmatch' ), $missing );
		}
	}
	$revisions = (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT COUNT(*) FROM ' . sm_table( 'submissions' ) . ' s JOIN ' . sm_table( 'tasks' ) . " t ON t.id = s.task_id WHERE t.team_id = %d AND s.status = 'revision' AND s.reviewed_at >= %s",
		$team_id, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS )
	) );
	if ( $revisions ) {
		$points   += $revisions;
		$reasons[] = sprintf( _n( '%d submission sent back for revision', '%d submissions sent back for revision', $revisions, 'skillmatch' ), $revisions );
	}
	$level = $points >= 5 ? 'High' : ( $points >= 2 ? 'Medium' : 'Low' );
	return array( 'level' => $level, 'points' => $points, 'reasons' => $reasons );
}

function sm_risk_badge( $risk ) {
	$tone = array( 'Low' => 'ok', 'Medium' => 'warn', 'High' => 'danger' );
	return sm_badge( sprintf( __( '%s risk', 'skillmatch' ), $risk['level'] ), $tone[ $risk['level'] ] );
}

/** Progress ring + numbers + member bars + deadlines + milestones (used by students and supervisors). */
function sm_render_progress( $team_id ) {
	$s    = sm_progress_stats( $team_id );
	$ring = '<div class="sm-ring" style="--p:' . (int) $s['percent'] . '"><span>' . (int) $s['percent'] . '%</span></div>';
	$nums = '<div class="sm-mini-stats">' . sm_stat( __( 'Completed', 'skillmatch' ), $s['completed'], '✓', 'ok' ) . sm_stat( __( 'Pending', 'skillmatch' ), $s['pending'], '…', 'info' ) . sm_stat( __( 'Overdue', 'skillmatch' ), $s['overdue'], '!', 'danger' ) . '</div>';
	$bars = '';
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		$p     = sm_progress_stats( $team_id, $m );
		$bars .= '<div class="sm-bar-row"><span class="sm-bar-label">' . esc_html( sm_user_name( $m ) ) . '</span>' . sm_progress( $p['percent'] ) . '<span class="sm-bar-val">' . esc_html( sprintf( '%d%% · %d/%d', $p['percent'], $p['completed'], $p['total'] ) ) . '</span></div>';
	}
	$list = function ( $tasks, $empty ) {
		if ( ! $tasks ) {
			return '<p class="sm-muted">' . esc_html( $empty ) . '</p>';
		}
		$h = '<ul class="sm-list">';
		foreach ( $tasks as $t ) {
			$h .= '<li class="sm-list-row"><span>' . esc_html( $t->title ) . ' <small>' . esc_html( sm_user_name( $t->assigned_to ) ) . '</small></span><span>' . esc_html( sm_date( $t->due_date ) ) . '</span></li>';
		}
		return $h . '</ul>';
	};
	$ms = '';
	foreach ( sm_team_milestones( $team_id ) as $m ) {
		$ms .= '<li class="sm-list-row"><span>' . ( 'done' === $m->status ? '✅ ' : '⬜ ' ) . esc_html( $m->title ) . '</span><span>' . esc_html( sm_date( $m->due_date ) ) . '</span></li>';
	}
	$body = '<div class="sm-progress-head">' . $ring . '<div><p class="sm-muted">' . esc_html( sprintf( __( 'Weighted progress: %1$d of %2$d task points completed.', 'skillmatch' ), $s['w_done'], $s['w_all'] ) ) . '</p>' . $nums . '</div></div>'
		. '<h4 class="sm-h4">' . esc_html__( 'Individual task completion', 'skillmatch' ) . '</h4>' . $bars
		. '<div class="sm-split"><div><h4 class="sm-h4">' . esc_html__( 'Overdue tasks', 'skillmatch' ) . '</h4>' . $list( $s['overdue_list'], __( 'Nothing overdue.', 'skillmatch' ) ) . '</div>'
		. '<div><h4 class="sm-h4">' . esc_html__( 'Upcoming deadlines (7 days)', 'skillmatch' ) . '</h4>' . $list( $s['upcoming'], __( 'No deadlines this week.', 'skillmatch' ) ) . '</div></div>'
		. '<h4 class="sm-h4">' . esc_html__( 'Milestones', 'skillmatch' ) . '</h4>' . ( $ms ? '<ul class="sm-list">' . $ms . '</ul>' : '<p class="sm-muted">' . esc_html__( 'Your supervisor has not set milestones yet.', 'skillmatch' ) . '</p>' );
	return sm_card( __( 'Project progress', 'skillmatch' ), $body );
}

function sm_render_contribution_table( $team_id ) {
	$rows = '';
	foreach ( sm_contribution_report( $team_id ) as $m => $r ) {
		$rows .= '<tr><td data-l="' . esc_attr__( 'Student', 'skillmatch' ) . '"><div class="sm-who">' . sm_avatar( $m, 32 ) . esc_html( sm_user_name( $m ) ) . '</div></td>'
			. '<td data-l="' . esc_attr__( 'Tasks done', 'skillmatch' ) . '" class="num">' . (int) $r['completed'] . ' / ' . (int) $r['tasks'] . '</td>'
			. '<td data-l="' . esc_attr__( 'Avg. difficulty', 'skillmatch' ) . '" class="num">' . esc_html( $r['difficulty'] ) . '</td>'
			. '<td data-l="' . esc_attr__( 'Evidence', 'skillmatch' ) . '" class="num">' . (int) $r['evidence'] . '</td>'
			. '<td data-l="' . esc_attr__( 'Files', 'skillmatch' ) . '" class="num">' . (int) $r['files'] . '</td>'
			. '<td data-l="' . esc_attr__( 'Messages', 'skillmatch' ) . '" class="num">' . (int) $r['messages'] . '</td>'
			. '<td data-l="' . esc_attr__( 'Weekly updates', 'skillmatch' ) . '" class="num">' . (int) $r['updates'] . '</td>'
			. '<td data-l="' . esc_attr__( 'Overdue', 'skillmatch' ) . '" class="num">' . ( $r['overdue'] ? sm_badge( (string) $r['overdue'], 'danger' ) : '0' ) . '</td>'
			. '<td data-l="' . esc_attr__( 'Contribution', 'skillmatch' ) . '">' . sm_progress( $r['share'] ) . '<small>' . (int) $r['share'] . '%</small></td></tr>';
	}
	$head = array( __( 'Student', 'skillmatch' ), __( 'Tasks done', 'skillmatch' ), __( 'Avg. difficulty', 'skillmatch' ), __( 'Evidence', 'skillmatch' ), __( 'Files', 'skillmatch' ), __( 'Messages', 'skillmatch' ), __( 'Weekly updates', 'skillmatch' ), __( 'Overdue', 'skillmatch' ), __( 'Contribution', 'skillmatch' ) );
	return sm_card( __( 'Individual contribution report', 'skillmatch' ), '<div class="sm-table-wrap"><table class="sm-table stack"><thead><tr><th>' . implode( '</th><th>', array_map( 'esc_html', $head ) ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div><p class="sm-muted">' . esc_html__( 'Contribution = share of the team\'s completed task weight.', 'skillmatch' ) . '</p>' );
}

/** [sm_team_progress] — student progress page. */
add_shortcode( 'sm_team_progress', function () {
	$team_id = sm_user_team_id( get_current_user_id() );
	if ( ! current_user_can( 'sm_student' ) || ! $team_id ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'Join a team to see progress.', 'skillmatch' ) ) ) );
	}
	return sm_wrap( sm_render_progress( $team_id ) . sm_render_contribution_table( $team_id ) );
} );
