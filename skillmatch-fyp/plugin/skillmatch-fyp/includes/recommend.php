<?php
defined( 'ABSPATH' ) || exit;

/**
 * Score = 75% skill match + 25% uniqueness (how few groups already chose it).
 * Skill match counts each required skill as covered up to level 4.
 */
function sm_recommend( $user_id, $limit = 6 ) {
	$mine     = sm_user_skills( $user_id );
	$usage    = sm_project_usage();
	$projects = get_posts( array( 'post_type' => 'sm_project', 'numberposts' => -1, 'post_status' => 'publish' ) );
	$out      = array();

	foreach ( $projects as $p ) {
		$req = wp_get_object_terms( $p->ID, 'sm_skill' );
		if ( ! $req || is_wp_error( $req ) ) {
			continue;
		}
		$sum = 0;
		foreach ( $req as $t ) {
			$sum += min( 4, $mine[ $t->term_id ] ?? 0 ) / 4;
		}
		$match  = $sum / count( $req ) * 100;
		$taken  = $usage[ $p->ID ] ?? 0;
		$unique = max( 0, 100 - $taken * 50 );
		$out[]  = array(
			'post'   => $p,
			'skills' => $req,
			'match'  => (int) round( $match ),
			'taken'  => $taken,
			'score'  => (int) round( 0.75 * $match + 0.25 * $unique ),
		);
	}
	usort( $out, function ( $a, $b ) {
		return $b['score'] - $a['score'];
	} );
	return array_slice( $out, 0, $limit );
}

/** [skillmatch_recommendations limit="6"] */
add_shortcode( 'skillmatch_recommendations', function ( $atts ) {
	if ( ! is_user_logged_in() ) {
		return sm_login_box();
	}
	$atts     = shortcode_atts( array( 'limit' => 6 ), $atts );
	$user_id  = get_current_user_id();
	$mine     = sm_user_skills( $user_id );
	$group_id = sm_user_group( $user_id );
	$is_lead  = $group_id && (int) get_post_field( 'post_author', $group_id ) === $user_id;
	$current  = $group_id ? (int) get_post_meta( $group_id, '_sm_project', true ) : 0;
	$unique   = (int) get_option( 'sm_unique_projects', 1 );
	$items    = sm_recommend( $user_id, max( 1, (int) $atts['limit'] ) );

	if ( ! $items ) {
		return sm_wrap( '<div class="sm-card sm-center"><p class="sm-muted">' . esc_html__( 'No project ideas yet. Admin can add them under SkillMatch → FYP Projects.', 'skillmatch-fyp' ) . '</p></div>' );
	}

	ob_start();
	echo '<div class="sm-grid">';
	foreach ( $items as $it ) :
		$p    = $it['post'];
		$mine_project = $current === $p->ID;
		?>
		<article class="sm-card sm-project<?php echo $mine_project ? ' is-selected' : ''; ?>">
			<div class="sm-project-top">
				<span class="sm-chip"><?php echo esc_html( get_post_meta( $p->ID, '_sm_domain', true ) ); ?></span>
				<span class="sm-chip sm-chip-<?php echo esc_attr( strtolower( get_post_meta( $p->ID, '_sm_difficulty', true ) ) ); ?>"><?php echo esc_html( get_post_meta( $p->ID, '_sm_difficulty', true ) ); ?></span>
			</div>
			<h4><?php echo esc_html( get_the_title( $p ) ); ?></h4>
			<p class="sm-muted"><?php echo esc_html( has_excerpt( $p ) ? $p->post_excerpt : wp_trim_words( $p->post_content, 22 ) ); ?></p>
			<div class="sm-match">
				<span class="sm-bar-track"><span class="sm-bar-fill" style="width:<?php echo (int) $it['match']; ?>%"></span></span>
				<strong><?php echo (int) $it['match']; ?>% <?php esc_html_e( 'match', 'skillmatch-fyp' ); ?></strong>
			</div>
			<div class="sm-tags">
				<?php foreach ( $it['skills'] as $t ) : $have = ( $mine[ $t->term_id ] ?? 0 ) >= 3; ?>
					<span class="sm-tag <?php echo $have ? 'is-have' : 'is-gap'; ?>"><?php echo esc_html( $t->name ); ?></span>
				<?php endforeach; ?>
			</div>
			<div class="sm-project-foot">
				<?php if ( $mine_project ) : ?>
					<span class="sm-badge sm-badge-ok"><?php esc_html_e( 'Your group’s project', 'skillmatch-fyp' ); ?></span>
				<?php elseif ( $it['taken'] ) : ?>
					<span class="sm-badge sm-badge-warn"><?php echo esc_html( sprintf( _n( 'Taken by %d group', 'Taken by %d groups', $it['taken'], 'skillmatch-fyp' ), $it['taken'] ) ); ?></span>
				<?php else : ?>
					<span class="sm-badge sm-badge-ok"><?php esc_html_e( 'Unique · Available', 'skillmatch-fyp' ); ?></span>
				<?php endif; ?>
				<?php if ( $is_lead && ! $mine_project && ! ( $unique && $it['taken'] ) ) : ?>
					<form method="post">
						<input type="hidden" name="sm_action" value="choose_project">
						<input type="hidden" name="sm_project" value="<?php echo (int) $p->ID; ?>">
						<?php wp_nonce_field( 'sm_choose_project', 'sm_nonce' ); ?>
						<button class="sm-btn sm-btn-sm" type="submit"><?php esc_html_e( 'Choose', 'skillmatch-fyp' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		</article>
		<?php
	endforeach;
	echo '</div>';
	return sm_wrap( ob_get_clean() );
} );
