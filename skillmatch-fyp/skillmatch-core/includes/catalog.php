<?php
/**
 * Project catalogue and skills catalogue.
 *
 * - FYP project ideas are a custom post type "sm_project" (title, description, meta fields).
 * - Skills are a taxonomy "sm_skill". Each skill can have a learning-resource URL (term meta "sm_resource")
 *   which the Skill Gap Analyzer shows for missing skills.
 * - Project meta:
 *     _sm_technologies  "Python, Django, React"
 *     _sm_difficulty    Easy | Medium | Hard
 *     _sm_complexity    Low | Medium | High (estimated development complexity)
 *     _sm_domain        interest area, e.g. "Artificial Intelligence"
 *     _sm_team_size     ideal number of students (3 or 4)
 *     _sm_requirements  array( skill_term_id => minimum level 1-3 )
 *     _sm_task_plan     one task per line: "Title | Skill, Skill | weight | days | priority"
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'sm_register_catalog' );
function sm_register_catalog() {
	register_post_type( 'sm_project', array(
		'labels'       => array(
			'name'          => __( 'FYP Projects', 'skillmatch' ),
			'singular_name' => __( 'FYP Project', 'skillmatch' ),
			'add_new_item'  => __( 'Add project idea', 'skillmatch' ),
			'edit_item'     => __( 'Edit project idea', 'skillmatch' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'skillmatch',
		'supports'     => array( 'title', 'editor', 'excerpt' ),
		'capabilities' => array( 'create_posts' => 'sm_manage' ),
		'map_meta_cap' => true,
	) );
	register_taxonomy( 'sm_skill', 'sm_project', array(
		'labels'            => array( 'name' => __( 'Skills', 'skillmatch' ), 'singular_name' => __( 'Skill', 'skillmatch' ) ),
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'meta_box_cb'       => false, // required skills are chosen in our own meta box (with levels)
		'capabilities'      => array( 'manage_terms' => 'sm_manage', 'edit_terms' => 'sm_manage', 'delete_terms' => 'sm_manage', 'assign_terms' => 'sm_manage' ),
	) );
}

/** All skills as term_id => name. */
function sm_all_skills() {
	static $cache = null;
	if ( null === $cache ) {
		$cache = array();
		$terms = get_terms( array( 'taxonomy' => 'sm_skill', 'hide_empty' => false, 'orderby' => 'name' ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
			// WordPress stores "&" as "&amp;" in term names; decode so names match plain text (task plans, CSV).
			$cache[ (int) $t->term_id ] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		}
	}
	return $cache;
}

function sm_skill_name( $term_id ) {
	$all = sm_all_skills();
	return isset( $all[ $term_id ] ) ? $all[ $term_id ] : '';
}

/** Required skills of a project: array( term_id => min level ). */
function sm_project_requirements( $project_id ) {
	$req = get_post_meta( $project_id, '_sm_requirements', true );
	return is_array( $req ) ? array_map( 'intval', $req ) : array();
}

/** Parse the task plan into arrays the distribution algorithm can use. */
function sm_project_task_plan( $project_id ) {
	$lines = preg_split( '/\r\n|\n/', (string) get_post_meta( $project_id, '_sm_task_plan', true ) );
	$names = array_change_key_case( array_flip( array_map( 'strtolower', sm_all_skills() ) ) );
	$plan  = array();
	foreach ( $lines as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( '' === $parts[0] ) {
			continue;
		}
		$skills = array();
		foreach ( explode( ',', isset( $parts[1] ) ? $parts[1] : '' ) as $s ) {
			$s = strtolower( trim( $s ) );
			if ( isset( $names[ $s ] ) ) {
				$skills[] = (int) $names[ $s ];
			}
		}
		$plan[] = array(
			'title'    => $parts[0],
			'skills'   => $skills,
			'weight'   => max( 1, isset( $parts[2] ) ? (int) $parts[2] : 1 ),
			'days'     => max( 1, isset( $parts[3] ) ? (int) $parts[3] : 14 ),
			'priority' => isset( $parts[4] ) && in_array( strtolower( $parts[4] ), array( 'low', 'medium', 'high' ), true ) ? strtolower( $parts[4] ) : 'medium',
		);
	}
	return $plan;
}

/** Is this project already approved for another team? (One project = one team.) */
function sm_project_taken_by( $project_id, $except_team = 0 ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare(
		'SELECT id FROM ' . sm_table( 'teams' ) . " WHERE project_id = %d AND project_status = 'approved' AND id <> %d LIMIT 1",
		$project_id, $except_team
	) );
}

/* ------------------------------------------------------------------ */
/* Admin: project meta box                                             */
/* ------------------------------------------------------------------ */

add_action( 'add_meta_boxes_sm_project', function () {
	add_meta_box( 'sm_project_details', __( 'SkillMatch project details', 'skillmatch' ), 'sm_project_meta_box', 'sm_project', 'normal', 'high' );
} );

function sm_project_meta_box( $post ) {
	wp_nonce_field( 'sm_project_meta', 'sm_project_nonce' );
	$m   = function ( $key, $default = '' ) use ( $post ) {
		$v = get_post_meta( $post->ID, $key, true );
		return '' === $v ? $default : $v;
	};
	$req = sm_project_requirements( $post->ID );
	?>
	<table class="form-table">
		<tr><th><label for="sm_technologies"><?php esc_html_e( 'Required technologies', 'skillmatch' ); ?></label></th>
			<td><input class="large-text" id="sm_technologies" name="sm_technologies" value="<?php echo esc_attr( $m( '_sm_technologies' ) ); ?>" placeholder="Python, Django, React, MySQL"></td></tr>
		<tr><th><?php esc_html_e( 'Difficulty / complexity', 'skillmatch' ); ?></th>
			<td><?php echo sm_select( 'sm_difficulty', array( 'Easy', 'Medium', 'Hard' ), $m( '_sm_difficulty', 'Medium' ), false ); // phpcs:ignore ?>
				<?php echo sm_select( 'sm_complexity', array( 'Low', 'Medium', 'High' ), $m( '_sm_complexity', 'Medium' ), false ); // phpcs:ignore ?></td></tr>
		<tr><th><?php esc_html_e( 'Interest area', 'skillmatch' ); ?></th>
			<td><?php echo sm_select( 'sm_domain', sm_option_list( 'sm_interests' ), $m( '_sm_domain' ) ); // phpcs:ignore ?></td></tr>
		<tr><th><label for="sm_team_size"><?php esc_html_e( 'Ideal team size', 'skillmatch' ); ?></label></th>
			<td><input type="number" min="1" max="6" id="sm_team_size" name="sm_team_size" value="<?php echo esc_attr( $m( '_sm_team_size', 4 ) ); ?>"></td></tr>
		<tr><th><?php esc_html_e( 'Required skills (minimum level)', 'skillmatch' ); ?></th>
			<td><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:6px 18px">
			<?php foreach ( sm_all_skills() as $id => $name ) : ?>
				<label style="display:flex;justify-content:space-between;gap:8px;align-items:center">
					<span><?php echo esc_html( $name ); ?></span>
					<?php echo sm_select( 'sm_req[' . $id . ']', array( 0 => '—' ) + sm_skill_levels(), isset( $req[ $id ] ) ? $req[ $id ] : 0, false ); // phpcs:ignore ?>
				</label>
			<?php endforeach; ?>
			</div></td></tr>
		<tr><th><label for="sm_task_plan"><?php esc_html_e( 'Task plan', 'skillmatch' ); ?></label></th>
			<td><textarea class="large-text code" rows="8" id="sm_task_plan" name="sm_task_plan"><?php echo esc_textarea( $m( '_sm_task_plan' ) ); ?></textarea>
				<p class="description"><?php esc_html_e( 'One task per line: Title | Skill, Skill | weight (1-5) | days | priority (low/medium/high). Used to suggest the task distribution after approval.', 'skillmatch' ); ?></p></td></tr>
	</table>
	<?php
}

add_action( 'save_post_sm_project', function ( $post_id ) {
	if ( ! isset( $_POST['sm_project_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sm_project_nonce'] ) ), 'sm_project_meta' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_sm_technologies', sm_post( 'sm_technologies' ) );
	update_post_meta( $post_id, '_sm_difficulty', in_array( sm_post( 'sm_difficulty' ), array( 'Easy', 'Medium', 'Hard' ), true ) ? sm_post( 'sm_difficulty' ) : 'Medium' );
	update_post_meta( $post_id, '_sm_complexity', in_array( sm_post( 'sm_complexity' ), array( 'Low', 'Medium', 'High' ), true ) ? sm_post( 'sm_complexity' ) : 'Medium' );
	update_post_meta( $post_id, '_sm_domain', sm_post( 'sm_domain' ) );
	update_post_meta( $post_id, '_sm_team_size', max( 1, min( 6, absint( sm_post( 'sm_team_size', 4 ) ) ) ) );
	update_post_meta( $post_id, '_sm_task_plan', sm_post_textarea( 'sm_task_plan' ) );

	$req = array();
	foreach ( isset( $_POST['sm_req'] ) ? (array) wp_unslash( $_POST['sm_req'] ) : array() as $term_id => $level ) {
		$level = min( 3, absint( $level ) );
		if ( $level && isset( sm_all_skills()[ absint( $term_id ) ] ) ) {
			$req[ absint( $term_id ) ] = $level;
		}
	}
	update_post_meta( $post_id, '_sm_requirements', $req );
	wp_set_object_terms( $post_id, array_keys( $req ), 'sm_skill' ); // keeps the "Skills" admin column and counts correct
} );

/* Skill term meta: learning resource URL (Skill Gap Analyzer). */
add_action( 'sm_skill_edit_form_fields', function ( $term ) {
	?>
	<tr class="form-field"><th><label for="sm_resource"><?php esc_html_e( 'Learning resource URL', 'skillmatch' ); ?></label></th>
		<td><input type="url" id="sm_resource" name="sm_resource" value="<?php echo esc_attr( get_term_meta( $term->term_id, 'sm_resource', true ) ); ?>">
		<p class="description"><?php esc_html_e( 'Shown to teams that are missing this skill.', 'skillmatch' ); ?></p></td></tr>
	<?php
} );
add_action( 'sm_skill_add_form_fields', function () {
	echo '<div class="form-field"><label for="sm_resource">' . esc_html__( 'Learning resource URL', 'skillmatch' ) . '</label><input type="url" id="sm_resource" name="sm_resource"></div>';
} );
foreach ( array( 'created_sm_skill', 'edited_sm_skill' ) as $sm_hook ) {
	add_action( $sm_hook, function ( $term_id ) {
		if ( isset( $_POST['sm_resource'] ) && current_user_can( 'sm_manage' ) ) { // nonce is checked by WordPress' term screen
			update_term_meta( $term_id, 'sm_resource', esc_url_raw( wp_unslash( $_POST['sm_resource'] ) ) );
		}
	} );
}
