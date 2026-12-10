<?php
/**
 * Student profile.
 *
 * Stored as user meta:
 *   sm_reg_no, sm_department, sm_semester, sm_avatar_id (attachment id)
 *   sm_skills           array( skill_term_id => level 1-3 )   1 Beginner, 2 Intermediate, 3 Advanced
 *   sm_skill_interest   array( skill_term_id, ... )           skills the student WANTS to work on (task allocation)
 *   sm_interests        array( "Artificial Intelligence", ... ) interest areas (project recommendation)
 *   sm_experience       free text: previous projects
 *   sm_experience_skills array( skill_term_id, ... )          skills used in previous projects
 */
defined( 'ABSPATH' ) || exit;

function sm_user_skills( $user_id ) {
	$s = get_user_meta( $user_id, 'sm_skills', true );
	return is_array( $s ) ? array_map( 'intval', $s ) : array();
}

function sm_user_list_meta( $user_id, $key ) {
	$v = get_user_meta( $user_id, $key, true );
	return is_array( $v ) ? $v : array();
}

/** [sm_student_profile] — edit form for the logged-in student. */
add_shortcode( 'sm_student_profile', function () {
	if ( ! current_user_can( 'sm_student' ) ) {
		return '';
	}
	$uid       = get_current_user_id();
	$user      = wp_get_current_user();
	$skills    = sm_user_skills( $uid );
	$want      = array_map( 'intval', sm_user_list_meta( $uid, 'sm_skill_interest' ) );
	$interests = sm_user_list_meta( $uid, 'sm_interests' );
	$exp_sk    = array_map( 'intval', sm_user_list_meta( $uid, 'sm_experience_skills' ) );
	ob_start();
	?>
	<form method="post" enctype="multipart/form-data" class="sm-form">
		<?php echo sm_form_fields( 'save_profile' ); // phpcs:ignore ?>
		<section class="sm-card">
			<div class="sm-card-head"><h3><?php esc_html_e( 'Personal information', 'skillmatch' ); ?></h3></div>
			<div class="sm-profile-top">
				<div class="sm-avatar-edit"><?php echo sm_avatar( $uid, 88 ); // phpcs:ignore ?>
					<label class="sm-btn sm-btn-ghost sm-btn-sm"><?php esc_html_e( 'Change photo', 'skillmatch' ); ?><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" hidden></label></div>
				<div class="sm-grid-2 sm-grow">
					<label><?php esc_html_e( 'Full name', 'skillmatch' ); ?><input name="full_name" value="<?php echo esc_attr( $user->display_name ); ?>" required></label>
					<label><?php esc_html_e( 'Registration number', 'skillmatch' ); ?><input value="<?php echo esc_attr( get_user_meta( $uid, 'sm_reg_no', true ) ); ?>" disabled></label>
					<label><?php esc_html_e( 'Department', 'skillmatch' ); ?><?php echo sm_select( 'department', sm_option_list( 'sm_departments' ), get_user_meta( $uid, 'sm_department', true ) ); // phpcs:ignore ?></label>
					<label><?php esc_html_e( 'Semester', 'skillmatch' ); ?><?php echo sm_select( 'semester', sm_option_list( 'sm_semesters' ), get_user_meta( $uid, 'sm_semester', true ) ); // phpcs:ignore ?></label>
					<label><?php esc_html_e( 'Email', 'skillmatch' ); ?><input type="email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>" required></label>
				</div>
			</div>
		</section>

		<section class="sm-card">
			<div class="sm-card-head"><h3><?php esc_html_e( 'Technical skills', 'skillmatch' ); ?></h3><span class="sm-muted"><?php esc_html_e( 'Tick ★ for skills you want to work on', 'skillmatch' ); ?></span></div>
			<div class="sm-skill-grid">
				<?php foreach ( sm_all_skills() as $id => $name ) : ?>
					<div class="sm-skill-row">
						<span><?php echo esc_html( $name ); ?></span>
						<?php echo sm_select( 'skill[' . $id . ']', array( 0 => __( 'None', 'skillmatch' ) ) + sm_skill_levels(), isset( $skills[ $id ] ) ? $skills[ $id ] : 0, false, 'aria-label="' . esc_attr( $name ) . '"' ); // phpcs:ignore ?>
						<label class="sm-star" title="<?php esc_attr_e( 'I want to work on this', 'skillmatch' ); ?>"><input type="checkbox" name="want[]" value="<?php echo (int) $id; ?>" <?php checked( in_array( $id, $want, true ) ); ?>><span aria-hidden="true">★</span><span class="screen-reader-text"><?php esc_html_e( 'Interested', 'skillmatch' ); ?></span></label>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="sm-card">
			<div class="sm-card-head"><h3><?php esc_html_e( 'Interests and experience', 'skillmatch' ); ?></h3></div>
			<p class="sm-label"><?php esc_html_e( 'Interest areas', 'skillmatch' ); ?></p>
			<div class="sm-chips-input">
				<?php foreach ( sm_option_list( 'sm_interests' ) as $area ) : ?>
					<label class="sm-chip-check"><input type="checkbox" name="interests[]" value="<?php echo esc_attr( $area ); ?>" <?php checked( in_array( $area, $interests, true ) ); ?>><span><?php echo esc_html( $area ); ?></span></label>
				<?php endforeach; ?>
			</div>
			<label class="sm-block"><?php esc_html_e( 'Previous projects and experience', 'skillmatch' ); ?>
				<textarea name="experience" rows="4" placeholder="<?php esc_attr_e( 'e.g. Semester project: Library app in Flutter with Firebase', 'skillmatch' ); ?>"><?php echo esc_textarea( get_user_meta( $uid, 'sm_experience', true ) ); ?></textarea></label>
			<p class="sm-label"><?php esc_html_e( 'Skills used in previous projects', 'skillmatch' ); ?></p>
			<div class="sm-chips-input">
				<?php foreach ( sm_all_skills() as $id => $name ) : ?>
					<label class="sm-chip-check"><input type="checkbox" name="exp_skills[]" value="<?php echo (int) $id; ?>" <?php checked( in_array( $id, $exp_sk, true ) ); ?>><span><?php echo esc_html( $name ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</section>
		<button class="sm-btn" type="submit"><?php esc_html_e( 'Save profile', 'skillmatch' ); ?></button>
	</form>
	<?php
	return sm_wrap( ob_get_clean() );
} );

function sm_do_save_profile( $uid ) {
	if ( ! current_user_can( 'sm_student' ) ) {
		sm_back( 'Not allowed.', 'err' );
	}
	$name  = sm_post( 'full_name' );
	$email = sanitize_email( sm_post( 'email' ) );
	if ( ! $name || ! is_email( $email ) ) {
		sm_back( __( 'Name and a valid email are required.', 'skillmatch' ), 'err' );
	}
	$owner = email_exists( $email );
	if ( $owner && (int) $owner !== $uid ) {
		sm_back( __( 'That email is used by another account.', 'skillmatch' ), 'err' );
	}
	wp_update_user( array( 'ID' => $uid, 'display_name' => $name, 'first_name' => $name, 'user_email' => $email ) );

	if ( in_array( sm_post( 'department' ), sm_option_list( 'sm_departments' ), true ) ) {
		update_user_meta( $uid, 'sm_department', sm_post( 'department' ) );
	}
	if ( in_array( sm_post( 'semester' ), sm_option_list( 'sm_semesters' ), true ) ) {
		update_user_meta( $uid, 'sm_semester', sm_post( 'semester' ) );
	}

	$valid  = sm_all_skills();
	$skills = array();
	foreach ( isset( $_POST['skill'] ) ? (array) wp_unslash( $_POST['skill'] ) : array() as $id => $level ) {
		$level = min( 3, absint( $level ) );
		if ( $level && isset( $valid[ absint( $id ) ] ) ) {
			$skills[ absint( $id ) ] = $level;
		}
	}
	update_user_meta( $uid, 'sm_skills', $skills );

	$ids = function ( $key ) use ( $valid ) {
		$raw = isset( $_POST[ $key ] ) ? array_map( 'absint', (array) wp_unslash( $_POST[ $key ] ) ) : array();
		return array_values( array_filter( $raw, function ( $id ) use ( $valid ) {
			return isset( $valid[ $id ] );
		} ) );
	};
	update_user_meta( $uid, 'sm_skill_interest', $ids( 'want' ) );
	update_user_meta( $uid, 'sm_experience_skills', $ids( 'exp_skills' ) );

	$areas = isset( $_POST['interests'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['interests'] ) ) : array();
	update_user_meta( $uid, 'sm_interests', array_values( array_intersect( $areas, sm_option_list( 'sm_interests' ) ) ) );
	update_user_meta( $uid, 'sm_experience', sm_post_textarea( 'experience' ) );

	// Profile picture: images only, max 2 MB, stored in the media library.
	if ( ! empty( $_FILES['avatar']['name'] ) ) {
		$type = wp_check_filetype_and_ext( $_FILES['avatar']['tmp_name'], sanitize_file_name( $_FILES['avatar']['name'] ) );
		if ( ! in_array( $type['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) || $_FILES['avatar']['size'] > 2 * MB_IN_BYTES ) {
			sm_back( __( 'Profile saved, but the photo must be a JPG, PNG or WebP under 2 MB.', 'skillmatch' ), 'warn' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$att = media_handle_upload( 'avatar', 0 );
		if ( ! is_wp_error( $att ) ) {
			$old = (int) get_user_meta( $uid, 'sm_avatar_id', true );
			if ( $old ) {
				wp_delete_attachment( $old, true );
			}
			update_user_meta( $uid, 'sm_avatar_id', $att );
		}
	}
	sm_back( __( 'Profile saved.', 'skillmatch' ) );
}

/** Students can upload a profile photo through media_handle_upload() without the global upload_files capability. */
add_filter( 'user_has_cap', function ( $caps ) {
	if ( ! empty( $caps['sm_student'] ) && isset( $_POST['sm_action'] ) && 'save_profile' === $_POST['sm_action'] ) {
		$caps['upload_files'] = true;
	}
	return $caps;
} );

/** Compact skill list used in team views: "Python (Advanced), SQL (Beginner)". */
function sm_skill_chips( $user_id ) {
	$out = '';
	foreach ( sm_user_skills( $user_id ) as $id => $lvl ) {
		$name = sm_skill_name( $id );
		if ( $name ) {
			$out .= '<span class="sm-skill-chip sm-lvl-' . (int) $lvl . '">' . esc_html( $name ) . ' <small>' . esc_html( sm_level_label( $lvl ) ) . '</small></span>';
		}
	}
	return $out ? '<div class="sm-skill-chips">' . $out . '</div>' : '<p class="sm-muted">' . esc_html__( 'No skills added yet.', 'skillmatch' ) . '</p>';
}
