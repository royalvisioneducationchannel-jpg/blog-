<?php
defined( 'ABSPATH' ) || exit;

/** [skillmatch_profile] – student rates own skills (1–5) and adds GitHub username. */
add_shortcode( 'skillmatch_profile', function () {
	if ( ! is_user_logged_in() ) {
		return sm_login_box();
	}
	$user_id = get_current_user_id();
	$mine    = sm_user_skills( $user_id );
	$terms   = get_terms( array( 'taxonomy' => 'sm_skill', 'hide_empty' => false ) );

	ob_start();
	?>
	<form class="sm-card" method="post">
		<h3 class="sm-title"><?php esc_html_e( 'My Skill Profile', 'skillmatch-fyp' ); ?></h3>
		<p class="sm-muted"><?php esc_html_e( 'Rate yourself honestly — recommendations depend on it.', 'skillmatch-fyp' ); ?></p>
		<div class="sm-skill-grid">
			<?php foreach ( $terms as $term ) : $lvl = $mine[ $term->term_id ] ?? 0; ?>
				<label class="sm-skill-row">
					<span><?php echo esc_html( $term->name ); ?></span>
					<select name="sm_skill[<?php echo (int) $term->term_id; ?>]">
						<option value="0"><?php esc_html_e( 'None', 'skillmatch-fyp' ); ?></option>
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<option value="<?php echo (int) $i; ?>" <?php selected( $lvl, $i ); ?>><?php echo esc_html( $i . ' – ' . sm_level_label( $i ) ); ?></option>
						<?php endfor; ?>
					</select>
				</label>
			<?php endforeach; ?>
		</div>
		<div class="sm-form-row">
			<label><?php esc_html_e( 'GitHub username', 'skillmatch-fyp' ); ?>
				<input type="text" name="sm_github_user" value="<?php echo esc_attr( get_user_meta( $user_id, 'sm_github_user', true ) ); ?>" placeholder="e.g. ali-dev">
			</label>
			<label><?php esc_html_e( 'Interests', 'skillmatch-fyp' ); ?>
				<input type="text" name="sm_interests" value="<?php echo esc_attr( get_user_meta( $user_id, 'sm_interests', true ) ); ?>" placeholder="AI, Healthcare, Mobile apps">
			</label>
		</div>
		<input type="hidden" name="sm_action" value="save_profile">
		<?php wp_nonce_field( 'sm_save_profile', 'sm_nonce' ); ?>
		<button class="sm-btn" type="submit"><?php esc_html_e( 'Save profile', 'skillmatch-fyp' ); ?></button>
	</form>
	<?php
	return sm_wrap( ob_get_clean() );
} );

/** [skillmatch_analysis] – score, strengths and in-demand skills to learn next. */
add_shortcode( 'skillmatch_analysis', function () {
	if ( ! is_user_logged_in() ) {
		return sm_login_box();
	}
	$mine = sm_user_skills( get_current_user_id() );
	if ( ! $mine ) {
		return sm_wrap( '<div class="sm-card sm-center"><h3>' . esc_html__( 'No skills yet', 'skillmatch-fyp' ) . '</h3><p class="sm-muted">' . esc_html__( 'Fill your skill profile to see the analysis.', 'skillmatch-fyp' ) . '</p></div>' );
	}

	$terms  = get_terms( array( 'taxonomy' => 'sm_skill', 'hide_empty' => false ) );
	$score  = (int) round( array_sum( $mine ) / ( max( 1, count( $terms ) ) * 5 ) * 100 );
	$strong = array();
	$learn  = array();
	usort( $terms, function ( $a, $b ) {
		return $b->count - $a->count; // most demanded by projects first
	} );
	foreach ( $terms as $t ) {
		$lvl = $mine[ $t->term_id ] ?? 0;
		if ( $lvl >= 4 ) {
			$strong[] = $t->name;
		} elseif ( $lvl <= 2 && $t->count > 0 && count( $learn ) < 4 ) {
			$learn[] = $t->name . ' (' . sprintf( _n( '%d project', '%d projects', $t->count, 'skillmatch-fyp' ), $t->count ) . ')';
		}
	}

	ob_start();
	?>
	<div class="sm-card">
		<div class="sm-analysis-head">
			<div class="sm-ring" style="--p:<?php echo (int) $score; ?>"><span><?php echo (int) $score; ?>%</span></div>
			<div>
				<h3 class="sm-title"><?php esc_html_e( 'Skill Analysis', 'skillmatch-fyp' ); ?></h3>
				<p class="sm-muted"><?php esc_html_e( 'Overall profile strength across all tracked skills.', 'skillmatch-fyp' ); ?></p>
			</div>
		</div>
		<div class="sm-bars">
			<?php foreach ( $terms as $t ) : $lvl = $mine[ $t->term_id ] ?? 0; if ( ! $lvl ) { continue; } ?>
				<div class="sm-bar">
					<span class="sm-bar-label"><?php echo esc_html( $t->name ); ?></span>
					<span class="sm-bar-track"><span class="sm-bar-fill" style="width:<?php echo (int) ( $lvl * 20 ); ?>%"></span></span>
					<span class="sm-bar-val"><?php echo esc_html( sm_level_label( $lvl ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="sm-two">
			<div class="sm-box sm-box-ok"><strong><?php esc_html_e( 'Strengths', 'skillmatch-fyp' ); ?></strong>
				<p><?php echo $strong ? esc_html( implode( ', ', $strong ) ) : esc_html__( 'Reach level 4 in a skill to list it here.', 'skillmatch-fyp' ); ?></p></div>
			<div class="sm-box sm-box-warn"><strong><?php esc_html_e( 'Learn next (in demand)', 'skillmatch-fyp' ); ?></strong>
				<p><?php echo $learn ? esc_html( implode( ', ', $learn ) ) : esc_html__( 'You cover the most demanded skills.', 'skillmatch-fyp' ); ?></p></div>
		</div>
	</div>
	<?php
	return sm_wrap( ob_get_clean() );
} );
