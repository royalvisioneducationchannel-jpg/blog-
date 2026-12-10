<?php
/**
 * AI ASSISTANT
 * ============
 * Every portal (Student, Supervisor, Administrator) has an "AI Assistant" page. The user types
 * normal sentences, e.g. "I am good at Python, I know a little SQL" or "schedule a meeting with
 * Team Nova next Monday at 11", and the assistant does the work in the portal.
 *
 * HOW IT WORKS (one chat message)
 *   1. The browser posts the text to admin-ajax.php?action=sm_ai (nonce checked).
 *   2. sm_ai_reply() sends Claude (Anthropic's AI model) the conversation, a system prompt and a
 *      list of TOOLS for the user's role (sm_ai_tools() below).
 *   3. When Claude wants to do something it asks for a tool, e.g. update_my_profile. We run the
 *      PHP function of that tool and send the result back. This repeats until Claude writes its
 *      final answer (at most 8 rounds).
 *   4. The answer is saved in the table wp_sm_ai_messages and shown in the chat.
 *
 * SECURITY: Claude never touches the database. It can only ask for the tools listed here, and
 * every tool runs as the logged-in user through the SAME code as the normal portal buttons
 * (sm_do_* functions), so the same permission checks apply. A student cannot do through the chat
 * anything the student portal would not allow.
 *
 * The talking-to-Claude part is in includes/ai-client.php (needs PHP 8.1+ and the Anthropic SDK
 * in vendor/). The API key is saved on the SkillMatch settings page, never in the code.
 */
defined( 'ABSPATH' ) || exit;

/** Thrown by sm_back() while the assistant runs a portal action, instead of redirecting. */
class SM_AI_Result extends Exception {
	public $type;
	public function __construct( $message, $type ) {
		parent::__construct( (string) $message );
		$this->type = $type;
	}
}

/* ------------------------------------------------------------------ */
/* Settings                                                            */
/* ------------------------------------------------------------------ */

function sm_ai_models() {
	return array(
		'claude-opus-5-5'  => 'Claude Opus 5.5 (best quality, about Rs 3–8 per message)',
		'claude-haiku-5-5' => 'Claude Haiku 5.5 (cheapest, simpler answers)',
	);
}

function sm_ai_model() {
	$m = get_option( 'sm_ai_model', 'claude-opus-5-5' );
	return isset( sm_ai_models()[ $m ] ) ? $m : 'claude-opus-5-5';
}

/** Is the assistant ready to use? (API key saved and PHP new enough for the SDK.) */
function sm_ai_enabled() {
	return '' !== (string) get_option( 'sm_ai_key', '' ) && version_compare( PHP_VERSION, '8.1', '>=' ) && file_exists( SM_PATH . 'vendor/autoload.php' );
}

add_action( 'admin_init', function () {
	// Leaving the key field empty keeps the saved key; the key is never printed back.
	register_setting( 'sm_settings', 'sm_ai_key', array( 'sanitize_callback' => function ( $v ) {
		if ( ! empty( $_POST['sm_ai_key_remove'] ) ) {
			return '';
		}
		$v = trim( sanitize_text_field( (string) $v ) );
		return '' === $v ? (string) get_option( 'sm_ai_key', '' ) : $v;
	} ) );
	register_setting( 'sm_settings', 'sm_ai_model', array( 'sanitize_callback' => function ( $v ) {
		return isset( sm_ai_models()[ $v ] ) ? $v : 'claude-opus-5-5';
	} ) );
	register_setting( 'sm_settings', 'sm_ai_daily_limit', array( 'sanitize_callback' => function ( $v ) {
		return max( 1, min( 500, absint( $v ) ) );
	} ) );
} );

/** Rows added to the SkillMatch settings form (called from sm_settings_page()). */
function sm_ai_settings_rows() {
	$key = (string) get_option( 'sm_ai_key', '' );
	?>
	<tr><th colspan="2"><h2 style="margin:0"><?php esc_html_e( 'AI Assistant (Claude)', 'skillmatch' ); ?></h2></th></tr>
	<tr><th><?php esc_html_e( 'Anthropic API key', 'skillmatch' ); ?></th><td>
		<input type="password" name="sm_ai_key" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $key ? __( 'Saved — leave empty to keep it', 'skillmatch' ) : 'sk-ant-...' ); ?>">
		<?php if ( $key ) : ?>
			<label style="margin-left:10px"><input type="checkbox" name="sm_ai_key_remove" value="1"> <?php esc_html_e( 'Remove saved key', 'skillmatch' ); ?></label>
		<?php endif; ?>
		<p class="description"><?php esc_html_e( 'Create a key at console.anthropic.com → API keys. It is stored in the WordPress database and never shown again.', 'skillmatch' ); ?></p>
		<?php if ( version_compare( PHP_VERSION, '8.1', '<' ) ) : ?>
			<p style="color:#b32d2e"><?php echo esc_html( sprintf( __( 'The assistant needs PHP 8.1 or newer. This server runs PHP %s — change it in Hostinger → Advanced → PHP Configuration.', 'skillmatch' ), PHP_VERSION ) ); ?></p>
		<?php endif; ?>
	</td></tr>
	<tr><th><?php esc_html_e( 'AI model', 'skillmatch' ); ?></th><td><?php echo sm_select( 'sm_ai_model', sm_ai_models(), sm_ai_model(), false ); // phpcs:ignore WordPress.Security.EscapeOutput -- sm_select escapes ?></td></tr>
	<tr><th><?php esc_html_e( 'Messages per user per day', 'skillmatch' ); ?></th><td><input type="number" min="1" max="500" name="sm_ai_daily_limit" value="<?php echo esc_attr( get_option( 'sm_ai_daily_limit', 40 ) ); ?>"> <span class="description"><?php esc_html_e( 'Keeps the AI cost under control.', 'skillmatch' ); ?></span></td></tr>
	<?php
}

/* ------------------------------------------------------------------ */
/* Small helpers used by the tools                                     */
/* ------------------------------------------------------------------ */

/**
 * Run a normal portal action (sm_do_<action>) with the given form fields and return its result
 * message. sm_back() throws SM_AI_Result instead of redirecting while this runs.
 */
function sm_ai_act( $action, array $fields ) {
	$fn = 'sm_do_' . $action;
	if ( ! function_exists( $fn ) ) {
		return array( 'ok' => false, 'message' => 'Unknown action.' );
	}
	$saved                    = $_POST;
	$_POST                    = wp_slash( $fields ); // WordPress adds slashes to $_POST; sm_post() removes them
	$GLOBALS['sm_ai_running'] = true;
	$result                   = array( 'ok' => false, 'message' => 'The action did not finish.' );
	try {
		call_user_func( $fn, get_current_user_id() );
	} catch ( SM_AI_Result $r ) {
		$result = array( 'ok' => 'err' !== $r->type, 'message' => $r->getMessage() );
	} finally {
		$_POST                    = $saved;
		$GLOBALS['sm_ai_running'] = false;
	}
	return $result;
}

/** Skill names → term ids. Returns array( ids, unknown names ). Matching ignores upper/lower case. */
function sm_ai_skill_ids( $names ) {
	$lookup = array();
	foreach ( sm_all_skills() as $id => $name ) {
		$lookup[ strtolower( $name ) ] = $id;
	}
	$ids = $unknown = array();
	foreach ( (array) $names as $n ) {
		$k = strtolower( trim( (string) $n ) );
		if ( isset( $lookup[ $k ] ) ) {
			$ids[] = $lookup[ $k ];
		} elseif ( '' !== $k ) {
			$unknown[] = (string) $n;
		}
	}
	return array( array_values( array_unique( $ids ) ), $unknown );
}

function sm_ai_skill_names( $ids ) {
	return array_values( array_filter( array_map( 'sm_skill_name', array_map( 'intval', (array) $ids ) ) ) );
}

function sm_ai_user_skills( $user_id ) {
	$out = array();
	foreach ( sm_user_skills( $user_id ) as $id => $lvl ) {
		if ( sm_skill_name( $id ) ) {
			$out[] = sm_skill_name( $id ) . ' (' . sm_level_label( $lvl ) . ')';
		}
	}
	return $out;
}

function sm_ai_task( $t ) {
	return array(
		'task_id'     => (int) $t->id,
		'title'       => $t->title,
		'assigned_to' => $t->assigned_to ? array( 'user_id' => (int) $t->assigned_to, 'name' => sm_user_name( $t->assigned_to ) ) : null,
		'status'      => $t->status,
		'priority'    => $t->priority,
		'weight'      => (int) $t->weight,
		'deadline'    => $t->due_date ? $t->due_date : null,
		'overdue'     => sm_task_overdue( $t ),
		'skills'      => sm_ai_skill_names( array_filter( explode( ',', (string) $t->required_skills ) ) ),
	);
}

function sm_ai_project( $pid ) {
	return $pid ? array(
		'project_id'   => (int) $pid,
		'title'        => get_the_title( $pid ),
		'difficulty'   => get_post_meta( $pid, '_sm_difficulty', true ),
		'complexity'   => get_post_meta( $pid, '_sm_complexity', true ),
		'technologies' => get_post_meta( $pid, '_sm_technologies', true ),
	) : null;
}

/** Team summary. $detail adds members' skills, tasks and analysis (for the supervisor). */
function sm_ai_team( $team_id, $detail = false ) {
	$team = sm_get_team( $team_id );
	if ( ! $team ) {
		return null;
	}
	$stats = sm_progress_stats( $team_id );
	$out   = array(
		'team_id'        => (int) $team->id,
		'name'           => $team->name,
		'status'         => $team->status,
		'leader'         => sm_user_name( $team->leader_id ),
		'supervisor'     => $team->supervisor_id ? sm_user_name( $team->supervisor_id ) : null,
		'project'        => sm_ai_project( $team->project_id ),
		'project_status' => $team->project_status,
		'progress'       => $stats['percent'] . '%',
		'tasks'          => array( 'total' => $stats['total'], 'completed' => $stats['completed'], 'overdue' => $stats['overdue'], 'waiting_review' => $stats['submitted'] ),
		'risk'           => sm_team_risk( $team_id ),
		'members'        => array(),
	);
	foreach ( sm_team_member_ids( $team_id ) as $m ) {
		$row = array( 'user_id' => $m, 'name' => sm_user_name( $m ), 'skills' => sm_ai_user_skills( $m ) );
		if ( $detail ) {
			$ms                = sm_progress_stats( $team_id, $m );
			$row['tasks_done'] = $ms['completed'] . ' of ' . $ms['total'];
			$row['progress']   = $ms['percent'] . '%';
		}
		$out['members'][] = $row;
	}
	if ( $detail ) {
		$out['task_list'] = array_map( 'sm_ai_task', sm_team_tasks( $team_id ) );
		$out['analysis']  = sm_ai_analysis( $team_id );
		$out['milestones'] = array_map( function ( $m ) {
			return array( 'title' => $m->title, 'due' => $m->due_date, 'status' => $m->status );
		}, sm_team_milestones( $team_id ) );
		$req = sm_pending_request( $team_id );
		$out['pending_project_request'] = $req ? array( 'request_id' => (int) $req->id, 'project' => get_the_title( $req->project_id ), 'score' => (int) $req->score ) : null;
	}
	return $out;
}

function sm_ai_analysis( $team_id ) {
	$a      = sm_team_analysis( $team_id );
	$skills = array();
	foreach ( $a['map'] as $id => $info ) {
		$skills[] = sm_skill_name( $id ) . ' — best level ' . sm_level_label( $info['level'] ) . ', ' . count( $info['members'] ) . ' member(s)';
	}
	return array(
		'available_skills'  => $skills,
		'strongest_skills'  => sm_ai_skill_names( array_keys( $a['strong'] ) ),
		'missing_skills'    => sm_ai_skill_names( $a['missing'] ),
		'needs_improvement' => sm_ai_skill_names( $a['improve'] ),
	);
}

/** Supervisor check shared by many tools. Returns an error array or null. */
function sm_ai_need_team( $team_id ) {
	return sm_can_supervise_team( absint( $team_id ) ) ? null : array( 'ok' => false, 'message' => 'You do not supervise this team, or the team id is wrong. Use list_teams.' );
}

function sm_ai_find_task( $task_id ) {
	$t = sm_get( 'tasks', absint( $task_id ) );
	return ( $t && sm_can_supervise_team( $t->team_id ) ) ? $t : null;
}

/* ------------------------------------------------------------------ */
/* TOOLS — what the assistant can do                                    */
/* ------------------------------------------------------------------ */

/**
 * Each tool: 'for' (portals that get it), 'desc' (what Claude reads), 'props' (input fields as
 * JSON schema), 'required' and 'run' (PHP function that receives the input array).
 * Administrators also receive every supervisor tool.
 */
function sm_ai_tools() {
	$str   = array( 'type' => 'string' );
	$int   = array( 'type' => 'integer' );
	$names = array( 'type' => 'array', 'items' => array( 'type' => 'string' ) );
	$level = array( 'type' => 'string', 'enum' => array( 'beginner', 'intermediate', 'advanced', 'remove' ) );

	return array(
		/* ---------- Student ---------- */
		'get_my_profile'      => array(
			'for'  => array( 'student' ),
			'desc' => 'Read the signed-in student\'s profile: skills with levels, skills they want to learn, interest areas, experience, department and semester.',
			'run'  => function () {
				$uid = get_current_user_id();
				return array(
					'name'              => sm_user_name( $uid ),
					'registration_no'   => get_user_meta( $uid, 'sm_reg_no', true ),
					'department'        => get_user_meta( $uid, 'sm_department', true ),
					'semester'          => get_user_meta( $uid, 'sm_semester', true ),
					'skills'            => sm_ai_user_skills( $uid ),
					'want_to_learn'     => sm_ai_skill_names( sm_user_list_meta( $uid, 'sm_skill_interest' ) ),
					'interest_areas'    => sm_user_list_meta( $uid, 'sm_interests' ),
					'experience'        => get_user_meta( $uid, 'sm_experience', true ),
					'experience_skills' => sm_ai_skill_names( sm_user_list_meta( $uid, 'sm_experience_skills' ) ),
				);
			},
		),
		'update_my_profile'   => array(
			'for'      => array( 'student' ),
			'desc'     => 'Save the student\'s skills and profile. "skills" is MERGED: each listed skill gets the given level ("remove" deletes it); other skills stay. The list fields (want_to_learn, interest_areas, experience_skills) REPLACE the saved list, so send the complete list. Only names from the skill catalogue / interest areas are accepted.',
			'props'    => array(
				'skills'            => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => array( 'skill' => $str, 'level' => $level ), 'required' => array( 'skill', 'level' ) ) ),
				'want_to_learn'     => $names,
				'interest_areas'    => $names,
				'experience'        => array( 'type' => 'string', 'description' => 'Previous projects and experience, a few sentences.' ),
				'experience_skills' => $names + array( 'description' => 'Skills used in previous projects.' ),
				'department'        => $str,
				'semester'          => $str,
			),
			'run'      => 'sm_ai_update_profile',
		),
		'get_my_team'         => array(
			'for'  => array( 'student' ),
			'desc' => 'The student\'s team (members and their skills, supervisor, project, progress) and invitations they have received.',
			'run'  => function () {
				$uid     = get_current_user_id();
				$team_id = sm_user_team_id( $uid );
				list( $min, $max ) = sm_team_limits();
				$out = array(
					'team'                 => $team_id ? sm_ai_team( $team_id ) : null,
					'i_am_leader'          => $team_id ? sm_is_team_leader( $team_id, $uid ) : false,
					'team_size_rule'       => "$min to $max students",
					'invitations_received' => array_map( function ( $i ) {
						return array( 'invitation_id' => (int) $i->id, 'team' => $i->name, 'from' => sm_user_name( $i->leader_id ) );
					}, sm_user_invitations( $uid ) ),
				);
				if ( $team_id ) {
					global $wpdb;
					$out['invitations_sent'] = array_map( 'sm_user_name', $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . sm_table( 'team_members' ) . " WHERE team_id = %d AND status = 'invited'", $team_id ) ) );
				}
				return $out;
			},
		),
		'create_team'         => array(
			'for'      => array( 'student' ),
			'desc'     => 'Create a new team with the student as leader.',
			'props'    => array( 'team_name' => $str ),
			'required' => array( 'team_name' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'create_team', array( 'team_name' => $in['team_name'] ) );
			},
		),
		'invite_member'       => array(
			'for'      => array( 'student' ),
			'desc'     => 'Team leader invites a student by registration number, username or email.',
			'props'    => array( 'who' => $str ),
			'required' => array( 'who' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'invite_member', array( 'team' => sm_user_team_id( get_current_user_id() ), 'who' => $in['who'] ) );
			},
		),
		'answer_invitation'   => array(
			'for'      => array( 'student' ),
			'desc'     => 'Accept or reject a team invitation (invitation_id from get_my_team).',
			'props'    => array( 'invitation_id' => $int, 'accept' => array( 'type' => 'boolean' ) ),
			'required' => array( 'invitation_id', 'accept' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'respond_invite', array( 'member_row' => $in['invitation_id'], 'answer' => $in['accept'] ? 'accept' : 'reject' ) );
			},
		),
		'team_skill_analysis' => array(
			'for'  => array( 'student' ),
			'desc' => 'Combined skill analysis of the student\'s team: available skills, strongest, missing and needing improvement.',
			'run'  => function () {
				$team_id = sm_user_team_id( get_current_user_id() );
				return $team_id ? sm_ai_analysis( $team_id ) : array( 'ok' => false, 'message' => 'The student is not in a team yet.' );
			},
		),
		'recommend_projects'  => array(
			'for'  => array( 'student' ),
			'desc' => 'Top FYP project recommendations for the student\'s team from the weighted algorithm (score, reasons, missing skills).',
			'run'  => function () {
				$team_id = sm_user_team_id( get_current_user_id() );
				if ( ! $team_id ) {
					return array( 'ok' => false, 'message' => 'Join or create a team first.' );
				}
				return array_map( function ( $r ) {
					return sm_ai_project( $r['project'] ) + array(
						'compatibility' => $r['score'] . '%',
						'reasons'       => $r['reasons'],
						'missing'       => sm_ai_skill_names( $r['missing'] ),
						'weak'          => sm_ai_skill_names( $r['weak'] ),
					);
				}, sm_recommend_projects( $team_id ) );
			},
		),
		'request_project'     => array(
			'for'      => array( 'student' ),
			'desc'     => 'Team leader sends a project selection request to the supervisor (project_id from recommend_projects).',
			'props'    => array( 'project_id' => $int, 'note' => $str ),
			'required' => array( 'project_id' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'request_project', array( 'project' => $in['project_id'], 'note' => isset( $in['note'] ) ? $in['note'] : '' ) );
			},
		),
		'my_tasks'            => array(
			'for'  => array( 'student' ),
			'desc' => 'Tasks assigned to the student, with status, deadline and latest supervisor feedback.',
			'run'  => function () {
				global $wpdb;
				$uid     = get_current_user_id();
				$team_id = sm_user_team_id( $uid );
				if ( ! $team_id ) {
					return array();
				}
				return array_map( function ( $t ) use ( $wpdb ) {
					$fb = $wpdb->get_var( $wpdb->prepare( 'SELECT feedback FROM ' . sm_table( 'submissions' ) . " WHERE task_id = %d AND feedback <> '' ORDER BY id DESC LIMIT 1", $t->id ) );
					return sm_ai_task( $t ) + array( 'description' => $t->description, 'latest_feedback' => $fb );
				}, sm_team_tasks( $team_id, $uid ) );
			},
		),
		'start_task'          => array(
			'for'      => array( 'student' ),
			'desc'     => 'Mark one of the student\'s "todo" tasks as In Progress.',
			'props'    => array( 'task_id' => $int ),
			'required' => array( 'task_id' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'start_task', array( 'task' => $in['task_id'] ) );
			},
		),
		'submit_task'         => array(
			'for'      => array( 'student' ),
			'desc'     => 'Submit a task for supervisor review with a note describing the completed work. Evidence files must be uploaded on the My Tasks page instead.',
			'props'    => array( 'task_id' => $int, 'note' => $str ),
			'required' => array( 'task_id', 'note' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'submit_task', array( 'task' => $in['task_id'], 'note' => $in['note'] ) );
			},
		),
		'team_progress'       => array(
			'for'  => array( 'student' ),
			'desc' => 'Team and personal progress (weighted task completion), overdue and upcoming tasks, milestones and upcoming meetings.',
			'run'  => function () {
				$uid     = get_current_user_id();
				$team_id = sm_user_team_id( $uid );
				if ( ! $team_id ) {
					return array( 'ok' => false, 'message' => 'Not in a team yet.' );
				}
				$me = sm_progress_stats( $team_id, $uid );
				$t  = sm_progress_stats( $team_id );
				return array(
					'team_progress'     => $t['percent'] . '%',
					'my_progress'       => $me['percent'] . '%',
					'team_tasks'        => array( 'total' => $t['total'], 'completed' => $t['completed'], 'pending' => $t['pending'], 'overdue' => $t['overdue'] ),
					'overdue'           => array_map( 'sm_ai_task', $t['overdue_list'] ),
					'due_in_7_days'     => array_map( 'sm_ai_task', $t['upcoming'] ),
					'milestones'        => array_map( function ( $m ) {
						return array( 'title' => $m->title, 'due' => $m->due_date, 'status' => $m->status );
					}, sm_team_milestones( $team_id ) ),
					'upcoming_meetings' => array_map( function ( $m ) {
						return array( 'when' => $m->meeting_at, 'agenda' => $m->agenda );
					}, sm_student_meetings( $team_id ) ),
				);
			},
		),
		'weekly_update'       => array(
			'for'      => array( 'student' ),
			'desc'     => 'Save the student\'s weekly progress update for the supervisor.',
			'props'    => array( 'done' => $str, 'next' => $str, 'blockers' => $str ),
			'required' => array( 'done' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'weekly_update', array( 'done' => $in['done'], 'next' => isset( $in['next'] ) ? $in['next'] : '', 'blockers' => isset( $in['blockers'] ) ? $in['blockers'] : '' ) );
			},
		),
		'request_meeting'     => array(
			'for'      => array( 'student' ),
			'desc'     => 'Ask the supervisor for a meeting (students cannot book directly). Posts the request in team chat and emails the supervisor.',
			'props'    => array( 'preferred_time' => array( 'type' => 'string', 'description' => 'e.g. 2026-12-14 11:00' ), 'reason' => $str ),
			'required' => array( 'preferred_time', 'reason' ),
			'run'      => function ( $in ) {
				$uid  = get_current_user_id();
				$team = sm_get_team( sm_user_team_id( $uid ) );
				if ( ! $team || ! $team->supervisor_id ) {
					return array( 'ok' => false, 'message' => 'You need a team with an assigned supervisor first.' );
				}
				$text = sprintf( '📅 Meeting request from %1$s — preferred time: %2$s. Reason: %3$s', sm_user_name( $uid ), sanitize_text_field( $in['preferred_time'] ), sanitize_text_field( $in['reason'] ) );
				sm_save_message( $team->id, $uid, $text );
				$sup = get_userdata( $team->supervisor_id );
				if ( $sup ) {
					wp_mail( $sup->user_email, __( 'SkillMatch: meeting request', 'skillmatch' ), $text . "\n" . sm_page_url( 'sup_meetings' ) );
				}
				return array( 'ok' => true, 'message' => 'Request sent to the supervisor.' );
			},
		),

		/* ---------- Student + supervisor: team chat ---------- */
		'read_team_chat'      => array(
			'for'   => array( 'student', 'supervisor' ),
			'desc'  => 'Read the latest team chat messages. Students read their own team (team_id not needed).',
			'props' => array( 'team_id' => $int ),
			'run'   => function ( $in ) {
				$team_id = ! empty( $in['team_id'] ) ? absint( $in['team_id'] ) : sm_user_team_id( get_current_user_id() );
				if ( ! sm_can_view_team( $team_id ) ) {
					return array( 'ok' => false, 'message' => 'No access to this team.' );
				}
				global $wpdb;
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'messages' ) . ' WHERE team_id = %d ORDER BY id DESC LIMIT 15', $team_id ) );
				return array_reverse( array_map( function ( $m ) {
					return array( 'from' => sm_user_name( $m->user_id ), 'at' => $m->created_at, 'text' => $m->message );
				}, $rows ) );
			},
		),
		'send_team_message'   => array(
			'for'      => array( 'student', 'supervisor' ),
			'desc'     => 'Post a message in the team chat as the signed-in user. Students post to their own team.',
			'props'    => array( 'team_id' => $int, 'text' => $str ),
			'required' => array( 'text' ),
			'run'      => function ( $in ) {
				$uid     = get_current_user_id();
				$team_id = ! empty( $in['team_id'] ) ? absint( $in['team_id'] ) : sm_user_team_id( $uid );
				$text    = mb_substr( sanitize_textarea_field( $in['text'] ), 0, 2000 );
				if ( ! sm_can_view_team( $team_id ) || '' === $text ) {
					return array( 'ok' => false, 'message' => 'No access to this team, or empty message.' );
				}
				sm_save_message( $team_id, $uid, $text );
				return array( 'ok' => true, 'message' => 'Message posted.' );
			},
		),

		/* ---------- Supervisor (administrators get these too) ---------- */
		'list_teams'                => array(
			'for'  => array( 'supervisor' ),
			'desc' => 'Teams the user supervises (administrators: all teams) with project, progress and risk level.',
			'run'  => function () {
				return array_map( function ( $t ) {
					return sm_ai_team( $t->id );
				}, sm_supervisor_teams( get_current_user_id() ) );
			},
		),
		'team_details'              => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Full view of one team: each member\'s skills and individual progress, all tasks, skill analysis, milestones and pending project request.',
			'props'    => array( 'team_id' => $int ),
			'required' => array( 'team_id' ),
			'run'      => function ( $in ) {
				$err = sm_ai_need_team( $in['team_id'] );
				return $err ? $err : sm_ai_team( absint( $in['team_id'] ), true );
			},
		),
		'pending_project_requests'  => array(
			'for'  => array( 'supervisor' ),
			'desc' => 'Project selection requests waiting for a decision.',
			'run'  => function () {
				global $wpdb;
				$ids = wp_list_pluck( sm_supervisor_teams( get_current_user_id() ), 'id' );
				if ( ! $ids ) {
					return array();
				}
				$rows = $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'project_requests' ) . " WHERE status = 'pending' AND team_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' );
				return array_map( function ( $r ) {
					return array( 'request_id' => (int) $r->id, 'team_id' => (int) $r->team_id, 'team' => sm_get_team( $r->team_id )->name, 'project' => get_the_title( $r->project_id ), 'score' => (int) $r->score . '%', 'note' => $r->note );
				}, $rows );
			},
		),
		'decide_project_request'    => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Approve or reject a project request.',
			'props'    => array( 'request_id' => $int, 'decision' => array( 'type' => 'string', 'enum' => array( 'approved', 'rejected' ) ), 'feedback' => $str ),
			'required' => array( 'request_id', 'decision' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'decide_request', array( 'request' => $in['request_id'], 'decision' => $in['decision'], 'feedback' => isset( $in['feedback'] ) ? $in['feedback'] : '' ) );
			},
		),
		'suggest_task_distribution' => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Run the skill-based task allocation algorithm for a team with an approved project. Shows who should get each task and why. Does not save anything.',
			'props'    => array( 'team_id' => $int ),
			'required' => array( 'team_id' ),
			'run'      => function ( $in ) {
				$err = sm_ai_need_team( $in['team_id'] );
				if ( $err ) {
					return $err;
				}
				$team = sm_get_team( absint( $in['team_id'] ) );
				if ( 'approved' !== $team->project_status ) {
					return array( 'ok' => false, 'message' => 'The team has no approved project yet.' );
				}
				return array_map( function ( $t ) {
					return array( 'task' => $t['title'], 'skills' => sm_ai_skill_names( $t['skills'] ), 'best_student' => sm_user_name( $t['user'] ), 'why' => $t['why'], 'fit' => $t['fit'], 'weight' => $t['weight'], 'days' => $t['days'], 'priority' => $t['priority'] );
				}, sm_suggest_distribution( $team->id ) );
			},
		),
		'create_suggested_tasks'    => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Create all tasks from suggest_task_distribution exactly as suggested (assignee, weight, deadline = today + days).',
			'props'    => array( 'team_id' => $int ),
			'required' => array( 'team_id' ),
			'run'      => function ( $in ) {
				$err = sm_ai_need_team( $in['team_id'] );
				if ( $err ) {
					return $err;
				}
				$team_id = absint( $in['team_id'] );
				$team    = sm_get_team( $team_id );
				if ( 'approved' !== $team->project_status ) {
					return array( 'ok' => false, 'message' => 'The team has no approved project yet.' );
				}
				if ( get_option( 'sm_distributed_' . $team_id ) ) {
					return array( 'ok' => false, 'message' => 'Suggested tasks were already created for this team. Use create_task for extra tasks.' );
				}
				$rows = array();
				foreach ( sm_suggest_distribution( $team_id ) as $t ) {
					$rows[] = array( 'on' => 1, 'title' => $t['title'], 'user' => $t['user'], 'skills' => implode( ',', $t['skills'] ), 'due' => gmdate( 'Y-m-d', current_time( 'timestamp' ) + $t['days'] * DAY_IN_SECONDS ), 'priority' => $t['priority'], 'weight' => $t['weight'] );
				}
				return sm_ai_act( 'create_tasks_bulk', array( 'team' => $team_id, 't' => $rows ) );
			},
		),
		'create_task'               => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Create one task. Leave assign_to_user_id empty (or 0) to let the algorithm pick the best student by skills, proficiency and workload.',
			'props'    => array(
				'team_id'           => $int,
				'title'             => $str,
				'description'       => $str,
				'assign_to_user_id' => $int,
				'skills'            => $names,
				'start_date'        => array( 'type' => 'string', 'description' => 'YYYY-MM-DD' ),
				'deadline'          => array( 'type' => 'string', 'description' => 'YYYY-MM-DD' ),
				'priority'          => array( 'type' => 'string', 'enum' => array( 'low', 'medium', 'high' ) ),
				'weight'            => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 5 ),
			),
			'required' => array( 'team_id', 'title' ),
			'run'      => function ( $in ) {
				list( $skills, $unknown ) = sm_ai_skill_ids( isset( $in['skills'] ) ? $in['skills'] : array() );
				$r = sm_ai_act( 'save_task', array(
					'team'        => $in['team_id'],
					'title'       => $in['title'],
					'description' => isset( $in['description'] ) ? $in['description'] : '',
					'assigned_to' => isset( $in['assign_to_user_id'] ) ? $in['assign_to_user_id'] : 0,
					'skills'      => $skills,
					'start_date'  => isset( $in['start_date'] ) ? $in['start_date'] : current_time( 'Y-m-d' ),
					'due_date'    => isset( $in['deadline'] ) ? $in['deadline'] : '',
					'priority'    => isset( $in['priority'] ) ? $in['priority'] : 'medium',
					'weight'      => isset( $in['weight'] ) ? $in['weight'] : 1,
				) );
				return $unknown ? $r + array( 'skills_not_in_catalogue' => $unknown ) : $r;
			},
		),
		'update_task'               => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Change a task: reassign it, change status, deadline, priority or weight. Fields you leave out stay the same.',
			'props'    => array(
				'task_id'           => $int,
				'assign_to_user_id' => $int,
				'status'            => array( 'type' => 'string', 'enum' => array_keys( sm_task_statuses() ) ),
				'deadline'          => array( 'type' => 'string', 'description' => 'YYYY-MM-DD' ),
				'priority'          => array( 'type' => 'string', 'enum' => array( 'low', 'medium', 'high' ) ),
				'weight'            => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 5 ),
			),
			'required' => array( 'task_id' ),
			'run'      => function ( $in ) {
				$t = sm_ai_find_task( $in['task_id'] );
				if ( ! $t ) {
					return array( 'ok' => false, 'message' => 'Task not found in your teams.' );
				}
				return sm_ai_act( 'update_task', array(
					'task'        => $t->id,
					'assigned_to' => isset( $in['assign_to_user_id'] ) ? $in['assign_to_user_id'] : $t->assigned_to,
					'status'      => isset( $in['status'] ) ? $in['status'] : $t->status,
					'due_date'    => isset( $in['deadline'] ) ? $in['deadline'] : (string) $t->due_date,
					'priority'    => isset( $in['priority'] ) ? $in['priority'] : $t->priority,
					'weight'      => isset( $in['weight'] ) ? $in['weight'] : $t->weight,
				) );
			},
		),
		'pending_submissions'       => array(
			'for'  => array( 'supervisor' ),
			'desc' => 'Task submissions waiting for review.',
			'run'  => function () {
				global $wpdb;
				$ids = wp_list_pluck( sm_supervisor_teams( get_current_user_id() ), 'id' );
				if ( ! $ids ) {
					return array();
				}
				$rows = $wpdb->get_results( 'SELECT s.*, t.title, t.team_id FROM ' . sm_table( 'submissions' ) . ' s JOIN ' . sm_table( 'tasks' ) . " t ON t.id = s.task_id WHERE s.status = 'submitted' AND t.team_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') ORDER BY s.id' );
				return array_map( function ( $s ) {
					return array( 'submission_id' => (int) $s->id, 'task' => $s->title, 'team' => sm_get_team( $s->team_id )->name, 'student' => sm_user_name( $s->user_id ), 'note' => $s->note, 'has_file' => (bool) $s->file_id, 'submitted_at' => $s->created_at );
				}, $rows );
			},
		),
		'review_submission'         => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Approve a submission (task becomes Completed) or send it back for revision, with feedback for the student.',
			'props'    => array( 'submission_id' => $int, 'decision' => array( 'type' => 'string', 'enum' => array( 'approved', 'revision' ) ), 'feedback' => $str ),
			'required' => array( 'submission_id', 'decision' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'review_submission', array( 'submission' => $in['submission_id'], 'decision' => $in['decision'], 'feedback' => isset( $in['feedback'] ) ? $in['feedback'] : '' ) );
			},
		),
		'list_meetings'             => array(
			'for'   => array( 'supervisor' ),
			'desc'  => 'Review meetings (all supervised teams, or one team).',
			'props' => array( 'team_id' => $int ),
			'run'   => function ( $in ) {
				global $wpdb;
				$ids = ! empty( $in['team_id'] ) ? array( absint( $in['team_id'] ) ) : wp_list_pluck( sm_supervisor_teams( get_current_user_id() ), 'id' );
				$ids = array_filter( $ids, 'sm_can_supervise_team' );
				if ( ! $ids ) {
					return array();
				}
				$rows = $wpdb->get_results( 'SELECT * FROM ' . sm_table( 'meetings' ) . ' WHERE team_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ') ORDER BY meeting_at DESC LIMIT 20' );
				return array_map( function ( $m ) {
					return array( 'meeting_id' => (int) $m->id, 'team' => sm_get_team( $m->team_id )->name, 'when' => $m->meeting_at, 'agenda' => $m->agenda, 'notes' => $m->notes );
				}, $rows );
			},
		),
		'schedule_meeting'          => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Schedule a review meeting with a team; all members get an email.',
			'props'    => array( 'team_id' => $int, 'date_time' => array( 'type' => 'string', 'description' => 'YYYY-MM-DD HH:MM, 24-hour, site time' ), 'agenda' => $str ),
			'required' => array( 'team_id', 'date_time' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'schedule_meeting', array( 'team' => $in['team_id'], 'meeting_at' => $in['date_time'], 'agenda' => isset( $in['agenda'] ) ? $in['agenda'] : '' ) );
			},
		),
		'add_meeting_notes'         => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Save notes for a meeting (replaces earlier notes).',
			'props'    => array( 'meeting_id' => $int, 'notes' => $str ),
			'required' => array( 'meeting_id', 'notes' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'meeting_notes', array( 'meeting' => $in['meeting_id'], 'notes' => $in['notes'] ) );
			},
		),
		'add_milestone'             => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Add a project milestone for a team.',
			'props'    => array( 'team_id' => $int, 'title' => $str, 'due_date' => array( 'type' => 'string', 'description' => 'YYYY-MM-DD' ) ),
			'required' => array( 'team_id', 'title' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'add_milestone', array( 'team' => $in['team_id'], 'title' => $in['title'], 'due_date' => isset( $in['due_date'] ) ? $in['due_date'] : '' ) );
			},
		),
		'weekly_updates'            => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Weekly updates written by a team\'s students in the last 3 weeks.',
			'props'    => array( 'team_id' => $int ),
			'required' => array( 'team_id' ),
			'run'      => function ( $in ) {
				$err = sm_ai_need_team( $in['team_id'] );
				if ( $err ) {
					return $err;
				}
				global $wpdb;
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'weekly_updates' ) . ' WHERE team_id = %d AND week_start >= %s ORDER BY week_start DESC', absint( $in['team_id'] ), gmdate( 'Y-m-d', current_time( 'timestamp' ) - 21 * DAY_IN_SECONDS ) ) );
				return array_map( function ( $u ) {
					return array( 'update_id' => (int) $u->id, 'student' => sm_user_name( $u->user_id ), 'week_of' => $u->week_start, 'done' => $u->done, 'next' => $u->next_steps, 'blockers' => $u->blockers, 'supervisor_comment' => $u->supervisor_comment );
				}, $rows );
			},
		),
		'comment_weekly_update'     => array(
			'for'      => array( 'supervisor' ),
			'desc'     => 'Write the supervisor comment on a student\'s weekly update.',
			'props'    => array( 'update_id' => $int, 'comment' => $str ),
			'required' => array( 'update_id', 'comment' ),
			'run'      => function ( $in ) {
				return sm_ai_act( 'comment_update', array( 'update' => $in['update_id'], 'comment' => $in['comment'] ) );
			},
		),

		/* ---------- Administrator ---------- */
		'system_overview'           => array(
			'for'  => array( 'admin' ),
			'desc' => 'System-wide numbers: students, supervisors, teams by status, teams without a supervisor, projects in the catalogue.',
			'run'  => function () {
				global $wpdb;
				$t = sm_table( 'teams' );
				return array(
					'students'                 => sm_count_role( 'sm_student' ),
					'supervisors'              => sm_count_role( 'sm_supervisor' ),
					'teams_by_status'          => $wpdb->get_results( "SELECT status, COUNT(*) AS teams FROM $t GROUP BY status" ),
					'approved_projects'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE project_status = 'approved' AND status <> 'archived'" ),
					'teams_without_supervisor' => $wpdb->get_results( "SELECT id AS team_id, name FROM $t WHERE supervisor_id = 0 AND status <> 'archived'" ),
					'project_ideas'            => (int) wp_count_posts( 'sm_project' )->publish,
					'skills_in_catalogue'      => count( sm_all_skills() ),
				);
			},
		),
		'list_users'                => array(
			'for'      => array( 'admin' ),
			'desc'     => 'List students or supervisors with id, email, registration number, department and team.',
			'props'    => array( 'role' => array( 'type' => 'string', 'enum' => array( 'student', 'supervisor' ) ) ),
			'required' => array( 'role' ),
			'run'      => function ( $in ) {
				$role = 'supervisor' === $in['role'] ? 'sm_supervisor' : 'sm_student';
				return array_map( function ( $u ) use ( $role ) {
					$team = 'sm_student' === $role ? sm_get_team( sm_user_team_id( $u->ID ) ) : null;
					return array( 'user_id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'registration_no' => get_user_meta( $u->ID, 'sm_reg_no', true ), 'department' => get_user_meta( $u->ID, 'sm_department', true ), 'team' => $team ? $team->name : null, 'teams_supervised' => 'sm_supervisor' === $role ? count( sm_supervisor_teams( $u->ID ) ) : null );
				}, get_users( array( 'role' => $role, 'number' => 200, 'orderby' => 'display_name' ) ) );
			},
		),
		'update_team_admin'         => array(
			'for'      => array( 'admin' ),
			'desc'     => 'Assign a supervisor to a team and/or change the team status. Omitted fields stay the same; supervisor_user_id 0 removes the supervisor.',
			'props'    => array( 'team_id' => $int, 'supervisor_user_id' => $int, 'status' => array( 'type' => 'string', 'enum' => array( 'forming', 'active', 'completed', 'archived' ) ) ),
			'required' => array( 'team_id' ),
			'run'      => function ( $in ) {
				$team = sm_get_team( absint( $in['team_id'] ) );
				if ( ! $team ) {
					return array( 'ok' => false, 'message' => 'Team not found.' );
				}
				return sm_ai_act( 'admin_team', array(
					'team'       => $team->id,
					'supervisor' => isset( $in['supervisor_user_id'] ) ? $in['supervisor_user_id'] : $team->supervisor_id,
					'status'     => isset( $in['status'] ) ? $in['status'] : $team->status,
				) );
			},
		),
		'add_skill'                 => array(
			'for'      => array( 'admin' ),
			'desc'     => 'Add a new skill to the skills catalogue.',
			'props'    => array( 'name' => $str ),
			'required' => array( 'name' ),
			'run'      => function ( $in ) {
				if ( ! current_user_can( 'sm_manage' ) ) {
					return array( 'ok' => false, 'message' => 'Not allowed.' );
				}
				$r = wp_insert_term( sanitize_text_field( $in['name'] ), 'sm_skill' );
				return is_wp_error( $r ) ? array( 'ok' => false, 'message' => $r->get_error_message() ) : array( 'ok' => true, 'message' => 'Skill added.' );
			},
		),
		'list_projects'             => array(
			'for'  => array( 'admin' ),
			'desc' => 'All FYP project ideas in the catalogue with required skills and which team (if any) has it.',
			'run'  => function () {
				return array_map( function ( $pid ) {
					$req   = array();
					foreach ( sm_project_requirements( $pid ) as $sid => $min ) {
						$req[] = sm_skill_name( $sid ) . ' (min ' . sm_level_label( $min ) . ')';
					}
					$taken = sm_project_taken_by( $pid );
					return sm_ai_project( $pid ) + array( 'required_skills' => $req, 'taken_by_team' => $taken ? sm_get_team( $taken )->name : null );
				}, get_posts( array( 'post_type' => 'sm_project', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) );
			},
		),
	);
}

/** Tools for one portal. Administrators get supervisor tools too. */
function sm_ai_tools_for( $portal ) {
	$want = 'admin' === $portal ? array( 'admin', 'supervisor' ) : array( $portal );
	return array_filter( sm_ai_tools(), function ( $t ) use ( $want ) {
		return (bool) array_intersect( $t['for'], $want );
	} );
}

/** update_my_profile: merge skills, replace lists. Same validation as the profile form. */
function sm_ai_update_profile( $in ) {
	$uid = get_current_user_id();
	if ( ! current_user_can( 'sm_student' ) ) {
		return array( 'ok' => false, 'message' => 'Not allowed.' );
	}
	$levels  = array( 'beginner' => 1, 'intermediate' => 2, 'advanced' => 3 );
	$skills  = sm_user_skills( $uid );
	$unknown = array();
	foreach ( isset( $in['skills'] ) ? (array) $in['skills'] : array() as $row ) {
		list( $ids, $bad ) = sm_ai_skill_ids( array( isset( $row['skill'] ) ? $row['skill'] : '' ) );
		$unknown = array_merge( $unknown, $bad );
		if ( ! $ids ) {
			continue;
		}
		$lvl = isset( $row['level'] ) ? $row['level'] : '';
		if ( 'remove' === $lvl ) {
			unset( $skills[ $ids[0] ] );
		} elseif ( isset( $levels[ $lvl ] ) ) {
			$skills[ $ids[0] ] = $levels[ $lvl ];
		}
	}
	update_user_meta( $uid, 'sm_skills', $skills );
	foreach ( array( 'want_to_learn' => 'sm_skill_interest', 'experience_skills' => 'sm_experience_skills' ) as $field => $meta ) {
		if ( isset( $in[ $field ] ) ) {
			list( $ids, $bad ) = sm_ai_skill_ids( $in[ $field ] );
			$unknown = array_merge( $unknown, $bad );
			update_user_meta( $uid, $meta, $ids );
		}
	}
	if ( isset( $in['interest_areas'] ) ) {
		$allowed = array_change_key_case( array_combine( sm_option_list( 'sm_interests' ), sm_option_list( 'sm_interests' ) ) );
		$areas   = array();
		foreach ( (array) $in['interest_areas'] as $a ) {
			if ( isset( $allowed[ strtolower( trim( $a ) ) ] ) ) {
				$areas[] = $allowed[ strtolower( trim( $a ) ) ];
			} else {
				$unknown[] = $a;
			}
		}
		update_user_meta( $uid, 'sm_interests', array_values( array_unique( $areas ) ) );
	}
	if ( isset( $in['experience'] ) ) {
		update_user_meta( $uid, 'sm_experience', sanitize_textarea_field( $in['experience'] ) );
	}
	foreach ( array( 'department' => 'sm_departments', 'semester' => 'sm_semesters' ) as $field => $list ) {
		if ( isset( $in[ $field ] ) ) {
			if ( in_array( $in[ $field ], sm_option_list( $list ), true ) ) {
				update_user_meta( $uid, 'sm_' . $field, $in[ $field ] );
			} else {
				$unknown[] = $in[ $field ];
			}
		}
	}
	$out = array( 'ok' => true, 'message' => 'Profile saved.', 'skills_now' => sm_ai_user_skills( $uid ) );
	if ( $unknown ) {
		$out['not_saved_not_in_catalogue'] = array_values( array_unique( $unknown ) );
	}
	return $out;
}

/** Run one tool for the current user. Unknown tools and tools of other portals are refused. */
function sm_ai_run_tool( $name, $input, $portal ) {
	$tools = sm_ai_tools_for( $portal );
	if ( ! isset( $tools[ $name ] ) ) {
		return array( 'ok' => false, 'message' => 'This tool is not available for your role.' );
	}
	return call_user_func( $tools[ $name ]['run'], is_array( $input ) ? $input : array() );
}

/* ------------------------------------------------------------------ */
/* Prompt + conversation                                               */
/* ------------------------------------------------------------------ */

/** Tool definitions in the format the Claude API expects. */
function sm_ai_tool_definitions( $portal ) {
	$defs = array();
	foreach ( sm_ai_tools_for( $portal ) as $name => $t ) {
		$schema = array( 'type' => 'object', 'properties' => isset( $t['props'] ) ? $t['props'] : new stdClass() );
		if ( ! empty( $t['required'] ) ) {
			$schema['required'] = $t['required'];
		}
		$defs[] = array( 'name' => $name, 'description' => $t['desc'], 'inputSchema' => $schema );
	}
	return $defs;
}

/** System prompt: fixed part (cached by Claude, cheaper) + a small part that changes (user, date). */
function sm_ai_system( $uid, $portal ) {
	$role_help = array(
		'student'    => "You help a STUDENT: build their skill profile, form a team, see the team skill analysis and project recommendations, request a project, work on tasks, write weekly updates and ask for meetings.\nWhen the student describes skills in their own words, map each one to the catalogue and save it with update_my_profile straight away. Level guide: beginner = learning / basics only; intermediate = made small projects, comfortable; advanced = strong, made real projects, can teach others. If a level is really unclear, save your best guess and say which level you chose so they can correct it.",
		'supervisor' => "You help a SUPERVISOR: monitor teams and each student's contribution, approve or reject project requests, create and assign tasks (the allocation algorithm recommends the best student), review submissions with feedback, schedule meetings, add notes and milestones, read team chat and weekly updates.\nWhen asked for a weekly report, combine team_details and weekly_updates into a short report.",
		'admin'      => "You help the ADMINISTRATOR: system overview, users, assigning supervisors to teams, team status, the skills catalogue and project ideas, plus everything a supervisor can do for any team.\nCreating user accounts and editing project ideas is done in wp-admin; tell the admin where if asked.",
	);
	$fixed = "You are the SkillMatch AI Assistant, inside a university Final Year Project (FYP) portal.\n"
		. $role_help[ $portal ] . "\n\n"
		. "Rules:\n"
		. "- Reply in the language and script the user writes in (English, Urdu or Roman Urdu). Be brief and friendly; use short bullet lists for lists.\n"
		. "- You can only read or change portal data with the tools. Never say something was done unless the tool result says ok.\n"
		. "- Find ids (team, task, request, submission, meeting) with the list tools; never guess an id. If several items could match, ask which one.\n"
		. "- Approving/rejecting, reviewing, reassigning and scheduling affect other people: do them when the user clearly asked; ask one short question if anything is unclear (e.g. missing date or time).\n"
		. "- Skills, interest areas, departments and semesters must come from the lists below. If something is not in the list, say so and suggest asking the administrator.\n"
		. "- Scores, recommendations and task allocation come from SkillMatch's weighted algorithms (not AI guesses). Explain them using the reasons the tools return.\n"
		. "- Files (task evidence, profile photo) cannot be uploaded in chat: point to the My Tasks or My Profile page.\n"
		. "- After an action, say in one or two lines what changed and suggest the next useful step.\n\n"
		. 'Skill catalogue: ' . implode( ', ', sm_all_skills() ) . "\n"
		. 'Interest areas: ' . implode( ', ', sm_option_list( 'sm_interests' ) ) . "\n"
		. 'Departments: ' . implode( ', ', sm_option_list( 'sm_departments' ) ) . "\n"
		. 'Semesters: ' . implode( ', ', sm_option_list( 'sm_semesters' ) );
	$now   = current_time( 'timestamp' );
	$live  = sprintf( 'Signed-in user: %1$s (portal: %2$s, user id %3$d). Today is %4$s, time %5$s (site time zone %6$s).', sm_user_name( $uid ), $portal, $uid, gmdate( 'l, Y-m-d', $now ), gmdate( 'H:i', $now ), wp_timezone_string() );
	return array(
		array( 'type' => 'text', 'text' => $fixed, 'cacheControl' => array( 'type' => 'ephemeral' ) ),
		array( 'type' => 'text', 'text' => $live ),
	);
}

/** Last messages of the conversation as Claude API messages (text only, starting with the user). */
function sm_ai_history( $uid, $limit = 16 ) {
	global $wpdb;
	$rows = array_reverse( $wpdb->get_results( $wpdb->prepare( 'SELECT role, content FROM ' . sm_table( 'ai_messages' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT %d', $uid, $limit ) ) );
	$out  = array();
	foreach ( $rows as $r ) {
		if ( ! $out && 'user' !== $r->role ) {
			continue;
		}
		$last = count( $out ) - 1;
		if ( $last >= 0 && $out[ $last ]['role'] === $r->role ) {
			$out[ $last ]['content'] .= "\n\n" . $r->content;
		} else {
			$out[] = array( 'role' => $r->role, 'content' => $r->content );
		}
	}
	return $out;
}

/**
 * Answer one user message. Returns array( 'text' => reply, 'actions' => list of tool results )
 * or WP_Error.
 */
function sm_ai_reply( $uid, $portal, $text ) {
	if ( version_compare( PHP_VERSION, '8.1', '<' ) || ! file_exists( SM_PATH . 'vendor/autoload.php' ) ) {
		return new WP_Error( 'sm_ai', __( 'The AI assistant needs PHP 8.1+ and the plugin\'s vendor folder. Ask the administrator.', 'skillmatch' ) );
	}
	$key = (string) get_option( 'sm_ai_key', '' );
	if ( '' === $key ) {
		return new WP_Error( 'sm_ai', __( 'The administrator has not added the AI API key yet (SkillMatch → Settings).', 'skillmatch' ) );
	}
	require_once SM_PATH . 'includes/ai-client.php';
	$messages   = sm_ai_history( $uid );
	$messages[] = array( 'role' => 'user', 'content' => $text );
	return sm_ai_call_claude( $key, sm_ai_model(), sm_ai_system( $uid, $portal ), sm_ai_tool_definitions( $portal ), $messages, function ( $name, $input ) use ( $portal ) {
		return sm_ai_run_tool( $name, $input, $portal );
	} );
}

/* ------------------------------------------------------------------ */
/* AJAX + chat page                                                    */
/* ------------------------------------------------------------------ */

function sm_ai_save( $uid, $role, $content, array $actions = array() ) {
	sm_insert( 'ai_messages', array( 'user_id' => $uid, 'role' => $role, 'content' => $content, 'actions' => $actions ? wp_json_encode( $actions ) : '' ) );
}

function sm_ai_used_today( $uid ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'ai_messages' ) . " WHERE user_id = %d AND role = 'user' AND created_at >= %s", $uid, current_time( 'Y-m-d' ) . ' 00:00:00' ) );
}

add_action( 'wp_ajax_sm_ai', function () {
	check_ajax_referer( 'sm_ajax', 'nonce' );
	$uid    = get_current_user_id();
	$portal = sm_user_portal( $uid );
	$text   = isset( $_POST['message'] ) ? trim( mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ), 0, 2000 ) ) : '';
	if ( ! $portal || '' === $text ) {
		wp_send_json_error( array( 'message' => __( 'Please type a message.', 'skillmatch' ) ), 400 );
	}
	if ( sm_ai_used_today( $uid ) >= (int) get_option( 'sm_ai_daily_limit', 40 ) ) {
		wp_send_json_error( array( 'message' => __( 'You reached today\'s AI message limit. Please continue tomorrow or use the portal pages.', 'skillmatch' ) ), 429 );
	}
	$r = sm_ai_reply( $uid, $portal, $text );
	if ( is_wp_error( $r ) ) {
		wp_send_json_error( array( 'message' => $r->get_error_message() ), 502 );
	}
	sm_ai_save( $uid, 'user', $text );
	sm_ai_save( $uid, 'assistant', $r['text'], $r['actions'] );
	wp_send_json_success( array(
		'html'  => sm_ai_bubble( 'assistant', $r['text'], $r['actions'] ),
		'panel' => sm_ai_panel( $uid, $portal ),
	) );
} );

add_action( 'wp_ajax_sm_ai_clear', function () {
	check_ajax_referer( 'sm_ajax', 'nonce' );
	global $wpdb;
	$wpdb->delete( sm_table( 'ai_messages' ), array( 'user_id' => get_current_user_id() ) );
	wp_send_json_success();
} );

/** Safe mini-markdown for replies: **bold**, `code`, "- " bullets, "1. " lists, paragraphs. */
function sm_ai_format( $text ) {
	$html  = '';
	$list  = '';
	$close = function () use ( &$html, &$list ) {
		if ( $list ) {
			$html .= '</' . $list . '>';
			$list  = '';
		}
	};
	foreach ( preg_split( '/\r\n|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		$safe = preg_replace( array( '/\*\*(.+?)\*\*/', '/`([^`]+)`/' ), array( '<strong>$1</strong>', '<code>$1</code>' ), esc_html( preg_replace( '/^#{1,6}\s*/', '', $line ) ) );
		if ( preg_match( '/^([-*•]|\d+[.)])\s+/', $line, $m ) ) {
			$tag = ctype_digit( $m[1][0] ) ? 'ol' : 'ul';
			if ( $list !== $tag ) {
				$close();
				$html .= '<' . $tag . '>';
				$list  = $tag;
			}
			$html .= '<li>' . preg_replace( '/^([-*•]|\d+[.)])\s+/', '', $safe ) . '</li>';
		} elseif ( '' === $line ) {
			$close();
		} else {
			$close();
			$html .= '<p>' . $safe . '</p>';
		}
	}
	$close();
	return $html;
}

/** One chat bubble. Assistant bubbles list the actions it performed. */
function sm_ai_bubble( $role, $text, array $actions = array() ) {
	$chips = '';
	foreach ( $actions as $a ) {
		$chips .= '<span class="sm-ai-action ' . ( $a['ok'] ? 'is-ok' : 'is-err' ) . '">' . ( $a['ok'] ? '✓ ' : '✕ ' ) . esc_html( $a['label'] ) . '</span>';
	}
	$body = 'user' === $role ? '<p>' . nl2br( esc_html( $text ) ) . '</p>' : sm_ai_format( $text );
	return '<div class="sm-ai-msg is-' . esc_attr( $role ) . '"><div class="sm-ai-body">' . $body . '</div>' . ( $chips ? '<div class="sm-ai-actions">' . $chips . '</div>' : '' ) . '</div>';
}

/** Side panel that refreshes after every reply, so the user sees the portal change. */
function sm_ai_panel( $uid, $portal ) {
	if ( 'student' === $portal ) {
		$team_id = sm_user_team_id( $uid );
		$team    = sm_get_team( $team_id );
		$s       = $team_id ? sm_progress_stats( $team_id, $uid ) : null;
		return sm_card( __( 'My skills', 'skillmatch' ), sm_skill_chips( $uid ) )
			. sm_card( __( 'My team', 'skillmatch' ), $team
				? '<p><strong>' . esc_html( $team->name ) . '</strong> ' . sm_team_status_badge( $team ) . '</p><p class="sm-muted">' . esc_html( implode( ', ', array_map( 'sm_user_name', sm_team_member_ids( $team_id ) ) ) ) . '</p>' . sm_progress( sm_progress_stats( $team_id )['percent'], __( 'Team progress', 'skillmatch' ) )
				: sm_empty( __( 'No team yet — ask me to create one.', 'skillmatch' ) ) )
			. ( $s ? sm_card( __( 'My tasks', 'skillmatch' ), '<p>' . esc_html( sprintf( __( '%1$d of %2$d completed · %3$d overdue', 'skillmatch' ), $s['completed'], $s['total'], $s['overdue'] ) ) . '</p>' ) : '' );
	}
	global $wpdb;
	$ids  = wp_list_pluck( sm_supervisor_teams( $uid ), 'id' );
	$in   = $ids ? implode( ',', array_map( 'intval', $ids ) ) : '0';
	$reqs = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sm_table( 'project_requests' ) . " WHERE status = 'pending' AND team_id IN ($in)" );
	$subs = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . sm_table( 'submissions' ) . ' s JOIN ' . sm_table( 'tasks' ) . " t ON t.id = s.task_id WHERE s.status = 'submitted' AND t.team_id IN ($in)" );
	$meet = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . sm_table( 'meetings' ) . " WHERE team_id IN ($in) AND meeting_at >= %s", current_time( 'mysql' ) ) );
	$rows = '';
	foreach ( array_slice( sm_supervisor_teams( $uid ), 0, 6 ) as $t ) {
		$rows .= '<li><strong>' . esc_html( $t->name ) . '</strong> ' . sm_progress( sm_progress_stats( $t->id )['percent'] ) . '</li>';
	}
	return '<div class="sm-ai-stats">' . sm_stat( __( 'Teams', 'skillmatch' ), count( $ids ) ) . sm_stat( __( 'Requests', 'skillmatch' ), $reqs, '', 'warn' ) . sm_stat( __( 'To review', 'skillmatch' ), $subs, '', 'info' ) . sm_stat( __( 'Meetings', 'skillmatch' ), $meet, '', 'ok' ) . '</div>'
		. sm_card( __( 'Team progress', 'skillmatch' ), $rows ? '<ul class="sm-ai-teams">' . $rows . '</ul>' : sm_empty( __( 'No teams yet.', 'skillmatch' ) ) );
}

/** Suggested first messages per portal (clicking one sends it). */
function sm_ai_suggestions( $portal ) {
	$s = array(
		'student'    => array( 'Mujhe Python achi aati hai, SQL thori si, aur UI design seekh raha hoon', 'Meri team ka skill analysis dikhao', 'Hamare liye best FYP projects kaun se hain?', 'Mere tasks aur deadlines batao' ),
		'supervisor' => array( 'Meri teams ka progress batao', 'Koi project request pending hai?', 'Kaun si submissions review karni hain?', 'Team Nova ke sath agle Monday 11 baje meeting rakh do' ),
		'admin'      => array( 'System overview dikhao', 'Kin teams ka supervisor nahi hai?', 'Skills catalogue mein "Flutter" add karo', 'Sab teams ka progress batao' ),
	);
	return $s[ $portal ];
}

/** [sm_ai_chat] — the chat page of every portal. */
add_shortcode( 'sm_ai_chat', function () {
	$uid    = get_current_user_id();
	$portal = sm_user_portal( $uid );
	if ( ! $portal ) {
		return '';
	}
	global $wpdb;
	$rows = array_reverse( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'ai_messages' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT 40', $uid ) ) );
	$log  = '';
	foreach ( $rows as $r ) {
		$log .= sm_ai_bubble( $r->role, $r->content, $r->actions ? (array) json_decode( $r->actions, true ) : array() );
	}
	$hello = '<div class="sm-ai-msg is-assistant sm-ai-hello"><div class="sm-ai-body"><p>' . esc_html( sprintf( __( 'Assalam o Alaikum %s! 👋 I am your SkillMatch assistant. Tell me in your own words what you need — I will do it in the portal for you.', 'skillmatch' ), sm_user_name( $uid ) ) ) . '</p></div></div>';
	$chips = '';
	foreach ( sm_ai_suggestions( $portal ) as $s ) {
		$chips .= '<button type="button" class="sm-ai-chip">' . esc_html( $s ) . '</button>';
	}
	$notice = sm_ai_enabled() ? '' : '<div class="sm-alert sm-alert-warn" role="status">' . esc_html( current_user_can( 'sm_manage' ) ? __( 'Add the Anthropic API key in wp-admin → SkillMatch → Settings to switch the assistant on.', 'skillmatch' ) : __( 'The AI assistant is not switched on yet. Your administrator needs to add the API key.', 'skillmatch' ) ) . '</div>';
	$chat = '<section class="sm-card sm-ai" aria-label="' . esc_attr__( 'AI assistant chat', 'skillmatch' ) . '">'
		. '<div class="sm-card-head"><h3>' . esc_html__( 'AI Assistant', 'skillmatch' ) . '</h3><button type="button" class="sm-link sm-ai-clear">' . esc_html__( 'Clear chat', 'skillmatch' ) . '</button></div>'
		. $notice
		. '<div class="sm-ai-log" aria-live="polite">' . $hello . $log . '</div>'
		. '<div class="sm-ai-chips">' . $chips . '</div>'
		. '<form class="sm-ai-form"><label class="screen-reader-text" for="sm-ai-input">' . esc_html__( 'Message', 'skillmatch' ) . '</label>'
		. '<textarea id="sm-ai-input" rows="2" maxlength="2000" placeholder="' . esc_attr__( 'Type in English, Urdu or Roman Urdu…', 'skillmatch' ) . '"></textarea>'
		. '<button class="sm-btn" type="submit">' . esc_html__( 'Send', 'skillmatch' ) . '</button></form>'
		. '<p class="sm-muted sm-ai-note">' . esc_html__( 'The assistant uses the same permissions as your portal. AI can make mistakes — check important changes on the portal pages.', 'skillmatch' ) . '</p>'
		. '</section>';
	return sm_wrap( '<div class="sm-ai-layout"><div>' . $chat . '</div><aside class="sm-ai-panel">' . sm_ai_panel( $uid, $portal ) . '</aside></div>' );
} );
