<?php
/**
 * Roles, authentication and page protection.
 *
 * Roles:  sm_student (capability "sm_student"), sm_supervisor ("sm_supervise"),
 *         administrator (gets "sm_manage" + the others).
 * Each portal page stores which portal it belongs to in post meta "_sm_portal".
 * sm_guard_portal_pages() blocks anyone without the right capability, so a student
 * typing the supervisor URL is redirected — buttons are not just hidden.
 */
defined( 'ABSPATH' ) || exit;

function sm_add_roles() {
	add_role( 'sm_student', __( 'Student', 'skillmatch' ), array( 'read' => true, 'sm_student' => true ) );
	add_role( 'sm_supervisor', __( 'Supervisor', 'skillmatch' ), array( 'read' => true, 'sm_supervise' => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array( 'sm_manage', 'sm_supervise' ) as $cap ) {
			$admin->add_cap( $cap );
		}
	}
}

/** Which portal a user belongs to: admin, supervisor, student or ''. */
function sm_user_portal( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( user_can( $user_id, 'sm_manage' ) ) {
		return 'admin';
	}
	if ( user_can( $user_id, 'sm_supervise' ) ) {
		return 'supervisor';
	}
	return user_can( $user_id, 'sm_student' ) ? 'student' : '';
}

function sm_portal_home( $user_id = 0 ) {
	$map = array( 'admin' => 'admin_home', 'supervisor' => 'sup_home', 'student' => 'student_home' );
	if ( function_exists( 'sm_ai_enabled' ) && sm_ai_enabled() ) { // AI switched on: users land on the assistant
		$map = array( 'admin' => 'admin_ai', 'supervisor' => 'sup_ai', 'student' => 'student_ai' );
	}
	$p   = sm_user_portal( $user_id );
	return isset( $map[ $p ] ) ? sm_page_url( $map[ $p ] ) : home_url( '/' );
}

/** After login, send each role to its own dashboard. */
add_filter( 'login_redirect', function ( $redirect, $requested, $user ) {
	if ( $user instanceof WP_User && sm_user_portal( $user->ID ) ) {
		// Admins who asked for wp-admin explicitly may still go there.
		if ( 'admin' === sm_user_portal( $user->ID ) && $requested && false !== strpos( $requested, 'wp-admin' ) ) {
			return $redirect;
		}
		return sm_portal_home( $user->ID );
	}
	return $redirect;
}, 10, 3 );

/** Students and supervisors use the front-end portals only: no wp-admin, no admin bar. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || current_user_can( 'sm_manage' ) || current_user_can( 'edit_posts' ) ) {
		return;
	}
	if ( in_array( sm_user_portal(), array( 'student', 'supervisor' ), true ) ) {
		wp_safe_redirect( sm_portal_home() );
		exit;
	}
} );
add_filter( 'show_admin_bar', function ( $show ) {
	return current_user_can( 'sm_manage' ) ? $show : false;
} );

/** Protect portal pages by capability (server-side). */
add_action( 'template_redirect', 'sm_guard_portal_pages' );
function sm_guard_portal_pages() {
	if ( ! is_page() ) {
		return;
	}
	$portal = get_post_meta( get_queried_object_id(), '_sm_portal', true );
	if ( ! $portal ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( get_permalink() ), sm_page_url( 'login' ) ) );
		exit;
	}
	$caps = array( 'student' => 'sm_student', 'supervisor' => 'sm_supervise', 'admin' => 'sm_manage' );
	if ( isset( $caps[ $portal ] ) && ! current_user_can( $caps[ $portal ] ) ) {
		wp_safe_redirect( sm_portal_home() );
		exit;
	}
}

/* ------------------------------------------------------------------ */
/* Shortcodes: login, register, account bar, logout, redirect          */
/* ------------------------------------------------------------------ */

add_shortcode( 'sm_login_form', function () {
	if ( is_user_logged_in() ) {
		return sm_wrap( sm_card( '', '<p>' . esc_html__( 'You are already logged in.', 'skillmatch' ) . '</p><a class="sm-btn" href="' . esc_url( sm_portal_home() ) . '">' . esc_html__( 'Go to my dashboard', 'skillmatch' ) . '</a>', 'sm-auth' ) );
	}
	$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
	$form     = wp_login_form( array(
		'echo'           => false,
		'redirect'       => $redirect ? $redirect : sm_page_url( 'dashboard' ),
		'label_username' => __( 'Username or email', 'skillmatch' ),
		'remember'       => true,
	) );
	$error = isset( $_GET['login'] ) && 'failed' === $_GET['login'] ? '<div class="sm-alert sm-alert-err">' . esc_html__( 'Wrong username or password.', 'skillmatch' ) . '</div>' : '';
	$links = '<p class="sm-muted sm-auth-links"><a href="' . esc_url( wp_lostpassword_url() ) . '">' . esc_html__( 'Forgot password?', 'skillmatch' ) . '</a> · ' . esc_html__( 'New student?', 'skillmatch' ) . ' <a href="' . esc_url( sm_page_url( 'register' ) ) . '">' . esc_html__( 'Create an account', 'skillmatch' ) . '</a></p>';
	return sm_wrap( sm_card( '', $error . $form . $links, 'sm-auth' ) );
} );

/** Failed logins from our page come back to our page instead of wp-login.php. */
add_action( 'wp_login_failed', function () {
	$ref = wp_get_referer();
	if ( $ref && false === strpos( $ref, 'wp-login' ) && false === strpos( $ref, 'wp-admin' ) ) {
		wp_safe_redirect( add_query_arg( 'login', 'failed', remove_query_arg( 'login', $ref ) ) );
		exit;
	}
} );

add_shortcode( 'sm_register_form', function () {
	if ( is_user_logged_in() ) {
		return sm_wrap( sm_card( '', '<a class="sm-btn" href="' . esc_url( sm_portal_home() ) . '">' . esc_html__( 'Go to my dashboard', 'skillmatch' ) . '</a>', 'sm-auth' ) );
	}
	ob_start();
	?>
	<form method="post" class="sm-form" novalidate>
		<?php echo sm_form_fields( 'register' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="sm-grid-2">
			<label><?php esc_html_e( 'Full name', 'skillmatch' ); ?> *<input name="full_name" required autocomplete="name"></label>
			<label><?php esc_html_e( 'Registration number', 'skillmatch' ); ?> *<input name="reg_no" required placeholder="FA21-BCS-001"></label>
			<label><?php esc_html_e( 'University email', 'skillmatch' ); ?> *<input type="email" name="email" required autocomplete="email"></label>
			<label><?php esc_html_e( 'Username', 'skillmatch' ); ?> *<input name="username" required autocomplete="username"></label>
			<label><?php esc_html_e( 'Department', 'skillmatch' ); ?> *<?php echo sm_select( 'department', sm_option_list( 'sm_departments' ) ); // phpcs:ignore ?></label>
			<label><?php esc_html_e( 'Semester', 'skillmatch' ); ?> *<?php echo sm_select( 'semester', sm_option_list( 'sm_semesters' ) ); // phpcs:ignore ?></label>
			<label><?php esc_html_e( 'Password (min 8 characters)', 'skillmatch' ); ?> *<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
			<label><?php esc_html_e( 'Confirm password', 'skillmatch' ); ?> *<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
		</div>
		<input type="text" name="sm_website" value="" class="sm-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
		<button class="sm-btn sm-btn-block" type="submit"><?php esc_html_e( 'Create student account', 'skillmatch' ); ?></button>
		<p class="sm-muted sm-auth-links"><?php esc_html_e( 'Already registered?', 'skillmatch' ); ?> <a href="<?php echo esc_url( sm_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Log in', 'skillmatch' ); ?></a></p>
	</form>
	<?php
	return sm_wrap( sm_card( '', ob_get_clean(), 'sm-auth' ) );
} );

/** Handle student registration (only students can self-register; supervisors are created by the admin). */
function sm_do_register() {
	if ( ! empty( $_POST['sm_website'] ) ) { // honeypot filled = bot
		sm_back( 'Registration failed.', 'err' );
	}
	$name  = sm_post( 'full_name' );
	$reg   = strtoupper( sm_post( 'reg_no' ) );
	$email = sanitize_email( sm_post( 'email' ) );
	$login = sanitize_user( sm_post( 'username' ), true );
	$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // passwords are not sanitized (would alter them)
	$dept  = sm_post( 'department' );
	$sem   = sm_post( 'semester' );

	$error = '';
	if ( ! $name || ! $reg || ! $email || ! $login || ! $dept || ! $sem ) {
		$error = __( 'Please fill in all required fields.', 'skillmatch' );
	} elseif ( ! is_email( $email ) ) {
		$error = __( 'Please enter a valid email address.', 'skillmatch' );
	} elseif ( strlen( $pass ) < 8 || ( isset( $_POST['password2'] ) && wp_unslash( $_POST['password2'] ) !== $pass ) ) {
		$error = __( 'Passwords must match and be at least 8 characters.', 'skillmatch' );
	} elseif ( username_exists( $login ) || email_exists( $email ) ) {
		$error = __( 'That username or email is already registered.', 'skillmatch' );
	} elseif ( get_users( array( 'meta_key' => 'sm_reg_no', 'meta_value' => $reg, 'number' => 1, 'fields' => 'ID' ) ) ) {
		$error = __( 'That registration number is already registered.', 'skillmatch' );
	} elseif ( ! in_array( $dept, sm_option_list( 'sm_departments' ), true ) || ! in_array( $sem, sm_option_list( 'sm_semesters' ), true ) ) {
		$error = __( 'Please choose a department and semester from the list.', 'skillmatch' );
	}
	if ( $error ) {
		sm_back( $error, 'err' );
	}

	$user_id = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => $pass,
		'display_name' => $name,
		'first_name'   => $name,
		'role'         => 'sm_student',
	) );
	if ( is_wp_error( $user_id ) ) {
		sm_back( $user_id->get_error_message(), 'err' );
	}
	update_user_meta( $user_id, 'sm_reg_no', $reg );
	update_user_meta( $user_id, 'sm_department', $dept );
	update_user_meta( $user_id, 'sm_semester', $sem );

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id );
	sm_back( __( 'Welcome! Start by completing your skill profile.', 'skillmatch' ), 'ok', sm_page_url( 'student_profile' ) );
}

/** Top bar: avatar, name, role and logout. */
add_shortcode( 'sm_account_bar', function () {
	if ( ! is_user_logged_in() ) {
		return '<div class="sm"><a class="sm-btn sm-btn-sm" href="' . esc_url( sm_page_url( 'login' ) ) . '">' . esc_html__( 'Log in', 'skillmatch' ) . '</a></div>';
	}
	$uid    = get_current_user_id();
	$labels = array( 'admin' => __( 'Administrator', 'skillmatch' ), 'supervisor' => __( 'Supervisor', 'skillmatch' ), 'student' => __( 'Student', 'skillmatch' ) );
	$portal = sm_user_portal();
	return '<div class="sm"><div class="sm-account">' . sm_avatar( $uid, 36 ) . '<span><strong>' . esc_html( sm_user_name( $uid ) ) . '</strong><small>' . esc_html( isset( $labels[ $portal ] ) ? $labels[ $portal ] : '' ) . '</small></span><a class="sm-btn sm-btn-ghost sm-btn-sm" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Log out', 'skillmatch' ) . '</a></div></div>';
} );

/** "/dashboard/" page: sends each user to their own portal. */
add_action( 'template_redirect', function () {
	$pages = get_option( 'sm_pages', array() );
	if ( ! empty( $pages['dashboard'] ) && is_page( $pages['dashboard'] ) ) {
		wp_safe_redirect( is_user_logged_in() ? sm_portal_home() : sm_page_url( 'login' ) );
		exit;
	}
} );

/* ------------------------------------------------------------------ */
/* Option lists managed by the admin (departments, semesters, interests) */
/* ------------------------------------------------------------------ */

function sm_option_list( $option ) {
	$raw = (string) get_option( $option, '' );
	return array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
}

/** <select> builder. $options can be a list or value => label array. */
function sm_select( $name, array $options, $selected = '', $placeholder = true, $attrs = '' ) {
	$html = '<select name="' . esc_attr( $name ) . '" ' . $attrs . '>';
	if ( $placeholder ) {
		$html .= '<option value="">' . esc_html__( '— Select —', 'skillmatch' ) . '</option>';
	}
	$is_list = array_values( $options ) === $options;
	foreach ( $options as $value => $label ) {
		$value = $is_list ? $label : $value;
		$html .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $selected, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return $html . '</select>';
}
