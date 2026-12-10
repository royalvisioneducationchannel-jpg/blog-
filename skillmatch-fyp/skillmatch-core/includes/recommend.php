<?php
/**
 * RULE-BASED WEIGHTED RECOMMENDATION ALGORITHM (not AI / machine learning)
 * =====================================================================
 * For every project idea we calculate five scores between 0 and 1, multiply each by its weight
 * and add them up to get a compatibility percentage (0-100):
 *
 *   1. Required Skill Coverage  (50%)  = required skills that at least one member has  /  number of required skills
 *   2. Skill Proficiency        (20%)  = average over required skills of  min(1, team best level / required level)
 *   3. Student Interest         (15%)  = members interested in the project's area  /  team size
 *   4. Team Size Suitability    (10%)  = 1 if team size = ideal size, 0.75 if 1 away, 0.5 otherwise
 *   5. Previous Experience       (5%)  = required skills used by any member in previous projects  /  required skills
 *
 * Projects already approved for another team are skipped ("one project, one team").
 * The weights can be changed by the administrator in SkillMatch → Settings.
 */
defined( 'ABSPATH' ) || exit;

function sm_weights() {
	$w = get_option( 'sm_weights' );
	$d = array( 'coverage' => 50, 'proficiency' => 20, 'interest' => 15, 'size' => 10, 'experience' => 5 );
	return is_array( $w ) ? array_merge( $d, array_map( 'intval', $w ) ) : $d;
}

/** Score one project for one team. Returns the score, each factor and human-readable reasons. */
function sm_score_project( $project_id, $team_id ) {
	$req     = sm_project_requirements( $project_id );
	$members = sm_team_member_ids( $team_id );
	$map     = sm_team_skill_map( $team_id );
	$w       = sm_weights();
	if ( ! $req || ! $members ) {
		return null;
	}

	// 1 + 2: coverage and proficiency.
	$covered = $weak = $missing = array();
	$prof    = 0;
	foreach ( $req as $skill => $min ) {
		$best = isset( $map[ $skill ] ) ? $map[ $skill ]['level'] : 0;
		if ( $best ) {
			$covered[] = $skill;
			if ( $best < $min ) {
				$weak[] = $skill;
			}
		} else {
			$missing[] = $skill;
		}
		$prof += min( 1, $best / max( 1, $min ) );
	}
	$f_coverage    = count( $covered ) / count( $req );
	$f_proficiency = $prof / count( $req );

	// 3: interest in the project's area.
	$area       = (string) get_post_meta( $project_id, '_sm_domain', true );
	$interested = array();
	foreach ( $members as $m ) {
		if ( $area && in_array( $area, sm_user_list_meta( $m, 'sm_interests' ), true ) ) {
			$interested[] = $m;
		}
	}
	$f_interest = count( $interested ) / count( $members );

	// 4: team size suitability.
	$ideal  = max( 1, (int) get_post_meta( $project_id, '_sm_team_size', true ) );
	$diff   = abs( count( $members ) - $ideal );
	$f_size = 0 === $diff ? 1 : ( 1 === $diff ? 0.75 : 0.5 );

	// 5: previous experience with the required skills.
	$exp = array();
	foreach ( $members as $m ) {
		$exp = array_merge( $exp, array_map( 'intval', sm_user_list_meta( $m, 'sm_experience_skills' ) ) );
	}
	$exp_hits = array_values( array_intersect( array_keys( $req ), array_unique( $exp ) ) );
	$f_exp    = count( $exp_hits ) / count( $req );

	$score = $w['coverage'] * $f_coverage + $w['proficiency'] * $f_proficiency + $w['interest'] * $f_interest + $w['size'] * $f_size + $w['experience'] * $f_exp;
	$score = (int) round( $score / max( 1, array_sum( $w ) ) * 100 );

	// Reasons in plain language.
	$reasons   = array();
	$reasons[] = sprintf( __( 'Your team covers %1$d of %2$d required skills.', 'skillmatch' ), count( $covered ), count( $req ) );
	foreach ( $covered as $skill ) {
		if ( 3 === $map[ $skill ]['level'] ) {
			$who       = array_keys( $map[ $skill ]['members'], 3, true );
			$reasons[] = sprintf( __( '%1$s is strong in %2$s (Advanced).', 'skillmatch' ), sm_user_name( $who[0] ), sm_skill_name( $skill ) );
		}
	}
	if ( $interested ) {
		$reasons[] = sprintf( __( '%1$d of %2$d members are interested in %3$s.', 'skillmatch' ), count( $interested ), count( $members ), $area );
	}
	if ( 0 === $diff ) {
		$reasons[] = sprintf( __( 'Ideal for a team of %d.', 'skillmatch' ), $ideal );
	}
	if ( $exp_hits ) {
		$reasons[] = sprintf( __( 'Previous experience with %s.', 'skillmatch' ), implode( ', ', array_map( 'sm_skill_name', $exp_hits ) ) );
	}

	return array(
		'project' => $project_id,
		'score'   => $score,
		'factors' => array(
			'coverage'    => $f_coverage,
			'proficiency' => $f_proficiency,
			'interest'    => $f_interest,
			'size'        => $f_size,
			'experience'  => $f_exp,
		),
		'reasons' => array_slice( $reasons, 0, 5 ),
		'missing' => $missing,
		'weak'    => $weak,
	);
}

/** Rank all available projects for a team and return the top N. */
function sm_recommend_projects( $team_id, $limit = 0 ) {
	$limit = $limit ? $limit : max( 3, min( 5, (int) get_option( 'sm_top_n', 5 ) ) );
	$ids   = get_posts( array( 'post_type' => 'sm_project', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
	$out   = array();
	foreach ( $ids as $pid ) {
		if ( sm_project_taken_by( $pid, $team_id ) ) {
			continue;
		}
		$r = sm_score_project( $pid, $team_id );
		if ( $r ) {
			$out[] = $r;
		}
	}
	usort( $out, function ( $a, $b ) {
		return $b['score'] - $a['score'];
	} );
	return array_slice( $out, 0, $limit );
}

/** One recommendation card. $actions = extra HTML (e.g. "Request" button). */
function sm_render_project_card( $r, $actions = '' ) {
	$pid   = $r['project'];
	$tone  = $r['score'] >= 75 ? 'ok' : ( $r['score'] >= 50 ? 'warn' : 'danger' );
	$skill = '';
	foreach ( sm_project_requirements( $pid ) as $s => $min ) {
		$cls    = in_array( $s, $r['missing'], true ) ? 'is-missing' : ( in_array( $s, $r['weak'], true ) ? 'is-weak' : 'is-have' );
		$skill .= '<span class="sm-tag ' . $cls . '">' . esc_html( sm_skill_name( $s ) . ' · ' . sm_level_label( $min ) ) . '</span>';
	}
	$f       = $r['factors'];
	$w       = sm_weights();
	$labels  = array( 'coverage' => __( 'Skill coverage', 'skillmatch' ), 'proficiency' => __( 'Proficiency', 'skillmatch' ), 'interest' => __( 'Interest', 'skillmatch' ), 'size' => __( 'Team size', 'skillmatch' ), 'experience' => __( 'Experience', 'skillmatch' ) );
	$factors = '';
	foreach ( $labels as $k => $label ) {
		$factors .= '<div class="sm-factor"><span>' . esc_html( $label ) . ' <small>(' . (int) $w[ $k ] . '%)</small></span>' . sm_progress( $f[ $k ] * 100 ) . '<b>' . (int) round( $f[ $k ] * 100 ) . '%</b></div>';
	}
	$reasons = '<ul class="sm-reasons">';
	foreach ( $r['reasons'] as $reason ) {
		$reasons .= '<li>' . esc_html( $reason ) . '</li>';
	}
	$reasons .= '</ul>';
	$missing  = $r['missing'] ? '<p class="sm-missing"><strong>' . esc_html__( 'Missing skills:', 'skillmatch' ) . '</strong> ' . esc_html( implode( ', ', array_map( 'sm_skill_name', $r['missing'] ) ) ) . '</p>' : '';
	$post     = get_post( $pid );

	return '<article class="sm-card sm-reco">'
		. '<div class="sm-reco-head"><div><div class="sm-tags-top">' . sm_badge( get_post_meta( $pid, '_sm_domain', true ), 'primary' ) . sm_badge( sprintf( __( 'Difficulty: %s', 'skillmatch' ), get_post_meta( $pid, '_sm_difficulty', true ) ) ) . sm_badge( sprintf( __( 'Complexity: %s', 'skillmatch' ), get_post_meta( $pid, '_sm_complexity', true ) ) ) . '</div>'
		. '<h3>' . esc_html( get_the_title( $pid ) ) . '</h3></div>'
		. '<div class="sm-score sm-tone-' . $tone . '" style="--p:' . (int) $r['score'] . '"><span>' . (int) $r['score'] . '%</span><small>' . esc_html__( 'match', 'skillmatch' ) . '</small></div></div>'
		. '<p class="sm-muted">' . esc_html( has_excerpt( $pid ) ? $post->post_excerpt : wp_trim_words( $post->post_content, 30 ) ) . '</p>'
		. '<p class="sm-tech"><strong>' . esc_html__( 'Technologies:', 'skillmatch' ) . '</strong> ' . esc_html( get_post_meta( $pid, '_sm_technologies', true ) ) . '</p>'
		. '<div class="sm-tags">' . $skill . '</div>'
		. '<h4 class="sm-h4">' . esc_html__( 'Why this project?', 'skillmatch' ) . '</h4>' . $reasons . $missing
		. '<details class="sm-details"><summary>' . esc_html__( 'Score breakdown and full description', 'skillmatch' ) . '</summary>' . $factors . '<div class="sm-desc">' . wp_kses_post( wpautop( $post->post_content ) ) . '</div></details>'
		. ( $actions ? '<div class="sm-card-foot">' . $actions . '</div>' : '' )
		. '</article>';
}

/** [sm_recommendations] — student page. */
add_shortcode( 'sm_recommendations', function () {
	if ( ! current_user_can( 'sm_student' ) ) {
		return '';
	}
	$uid     = get_current_user_id();
	$team_id = sm_user_team_id( $uid );
	if ( ! $team_id ) {
		return sm_wrap( sm_card( '', sm_empty( __( 'Create or join a team first. Recommendations are based on your whole team\'s skills.', 'skillmatch' ), '<a class="sm-btn" href="' . esc_url( sm_page_url( 'student_team' ) ) . '">' . esc_html__( 'Go to My Team', 'skillmatch' ) . '</a>' ) ) );
	}
	$team = sm_get_team( $team_id );
	$head = '';
	if ( 'approved' === $team->project_status ) {
		$r = sm_score_project( $team->project_id, $team_id );
		return sm_wrap( '<div class="sm-alert sm-alert-ok">' . esc_html( sprintf( __( 'Your supervisor approved "%s". Tasks are on the My Tasks page.', 'skillmatch' ), get_the_title( $team->project_id ) ) ) . '</div>' . ( $r ? sm_render_project_card( $r ) : '' ) );
	}
	$pending = sm_pending_request( $team_id );
	if ( $pending ) {
		$head = '<div class="sm-alert sm-alert-info">' . esc_html( sprintf( __( 'Selection request for "%s" is waiting for supervisor approval.', 'skillmatch' ), get_the_title( $pending->project_id ) ) ) . '</div>';
	} elseif ( 'rejected' === $team->project_status ) {
		$last = sm_last_request( $team_id );
		$head = '<div class="sm-alert sm-alert-err">' . esc_html__( 'Your last proposal was rejected.', 'skillmatch' ) . ( $last && $last->feedback ? ' ' . esc_html__( 'Supervisor feedback:', 'skillmatch' ) . ' “' . esc_html( $last->feedback ) . '”' : '' ) . '</div>';
	}
	list( $min ) = sm_team_limits();
	$can_request = sm_is_team_leader( $team_id, $uid ) && ! $pending && count( sm_team_member_ids( $team_id ) ) >= $min && $team->supervisor_id;
	if ( sm_is_team_leader( $team_id, $uid ) && ! $team->supervisor_id ) {
		$head .= '<div class="sm-alert sm-alert-warn">' . esc_html__( 'A supervisor must be assigned to your team (by the administrator) before you can submit a project request.', 'skillmatch' ) . '</div>';
	}

	$cards = '';
	foreach ( sm_recommend_projects( $team_id ) as $r ) {
		$action = '';
		if ( $can_request ) {
			$action = '<form method="post" class="sm-request-form">' . sm_form_fields( 'request_project' ) . '<input type="hidden" name="project" value="' . (int) $r['project'] . '">'
				. '<input name="note" maxlength="300" placeholder="' . esc_attr__( 'Message to supervisor (optional)', 'skillmatch' ) . '" aria-label="' . esc_attr__( 'Message to supervisor', 'skillmatch' ) . '">'
				. '<button class="sm-btn sm-btn-sm" type="submit">' . esc_html__( 'Submit selection request', 'skillmatch' ) . '</button></form>';
		}
		$cards .= sm_render_project_card( $r, $action );
	}
	return sm_wrap( $head . ( $cards ? '<div class="sm-reco-list">' . $cards . '</div>' : sm_card( '', sm_empty( __( 'No project ideas available yet. Ask the administrator to add some.', 'skillmatch' ) ) ) ) );
} );

function sm_pending_request( $team_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'project_requests' ) . " WHERE team_id = %d AND status = 'pending' ORDER BY id DESC LIMIT 1", $team_id ) );
}

function sm_last_request( $team_id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . sm_table( 'project_requests' ) . ' WHERE team_id = %d ORDER BY id DESC LIMIT 1', $team_id ) );
}

/** Team leader submits a project to the supervisor. */
function sm_do_request_project( $uid ) {
	$team_id = sm_user_team_id( $uid );
	$team    = sm_get_team( $team_id );
	$pid     = absint( sm_post( 'project' ) );
	list( $min ) = sm_team_limits();
	if ( ! $team || ! sm_is_team_leader( $team_id, $uid ) || 'sm_project' !== get_post_type( $pid ) ) {
		sm_back( __( 'Only the team leader can submit a project request.', 'skillmatch' ), 'err' );
	}
	if ( sm_pending_request( $team_id ) || 'approved' === $team->project_status ) {
		sm_back( __( 'Your team already has a request in progress.', 'skillmatch' ), 'err' );
	}
	if ( count( sm_team_member_ids( $team_id ) ) < $min || ! $team->supervisor_id ) {
		sm_back( __( 'Your team needs enough members and an assigned supervisor first.', 'skillmatch' ), 'err' );
	}
	if ( sm_project_taken_by( $pid, $team_id ) ) {
		sm_back( __( 'This project was just approved for another team.', 'skillmatch' ), 'err' );
	}
	$r = sm_score_project( $pid, $team_id );
	sm_insert( 'project_requests', array(
		'team_id'    => $team_id,
		'project_id' => $pid,
		'score'      => $r ? $r['score'] : 0,
		'note'       => mb_substr( sm_post( 'note' ), 0, 300 ),
		'status'     => 'pending',
	) );
	sm_update( 'teams', $team_id, array( 'project_id' => $pid, 'project_status' => 'requested' ) );
	sm_log( $team_id, sprintf( '%1$s requested the project "%2$s"', sm_user_name( $uid ), get_the_title( $pid ) ), 'project' );
	$sup = get_userdata( $team->supervisor_id );
	if ( $sup ) {
		wp_mail( $sup->user_email, __( 'SkillMatch: new project request', 'skillmatch' ), sprintf( __( "Team \"%1\$s\" requested \"%2\$s\".\nReview it here: %3\$s", 'skillmatch' ), $team->name, get_the_title( $pid ), sm_page_url( 'sup_approvals' ) ) );
	}
	sm_back( __( 'Request sent to your supervisor.', 'skillmatch' ) );
}
