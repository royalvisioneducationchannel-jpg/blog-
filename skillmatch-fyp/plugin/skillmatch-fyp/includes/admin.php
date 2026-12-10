<?php
defined( 'ABSPATH' ) || exit;

/* ---------- Menu + settings ---------- */

add_action( 'admin_menu', function () {
	add_menu_page( 'SkillMatch', 'SkillMatch FYP', 'manage_options', 'skillmatch', 'sm_settings_page', 'dashicons-welcome-learn-more', 26 );
	add_submenu_page( 'skillmatch', 'Skills', 'Skills', 'manage_options', 'edit-tags.php?taxonomy=sm_skill&post_type=sm_project' );
	add_submenu_page( 'skillmatch', 'Settings', 'Settings', 'manage_options', 'skillmatch', 'sm_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'sm_settings', 'sm_github_token', array( 'sanitize_callback' => 'sanitize_text_field' ) );
	register_setting( 'sm_settings', 'sm_unique_projects', array( 'sanitize_callback' => 'absint', 'default' => 1 ) );
} );

function sm_settings_page() {
	?>
	<div class="wrap">
		<h1>SkillMatch FYP – Settings</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'sm_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sm_github_token">GitHub token (optional)</label></th>
					<td>
						<input type="password" id="sm_github_token" name="sm_github_token" class="regular-text" value="<?php echo esc_attr( get_option( 'sm_github_token' ) ); ?>" autocomplete="off">
						<p class="description">Fine-grained read-only token. Raises the GitHub API limit from 60 to 5000 requests/hour and allows private repos.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Unique projects</th>
					<td><label><input type="checkbox" name="sm_unique_projects" value="1" <?php checked( (int) get_option( 'sm_unique_projects', 1 ), 1 ); ?>> One project idea can be chosen by only one group</label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>Shortcodes for Elementor</h2>
		<p><code>[skillmatch_profile]</code> <code>[skillmatch_analysis]</code> <code>[skillmatch_recommendations limit="6"]</code> <code>[skillmatch_group]</code> <code>[skillmatch_tasks]</code> <code>[skillmatch_github]</code></p>
	</div>
	<?php
}

/* ---------- Meta boxes ---------- */

function sm_meta_fields() {
	return array(
		'sm_project' => array(
			'_sm_domain'     => array( 'Domain (e.g. AI, Web, IoT)', 'text' ),
			'_sm_difficulty' => array( 'Difficulty', array( 'Easy', 'Medium', 'Hard' ) ),
		),
		'sm_group'   => array(
			'_sm_repo'    => array( 'GitHub repo (owner/repo or URL)', 'text' ),
			'_sm_project' => array( 'Project ID', 'number' ),
			'_sm_members' => array( 'Member usernames (comma separated)', 'members' ),
		),
		'sm_task'    => array(
			'_sm_group'    => array( 'Group ID', 'number' ),
			'_sm_assignee' => array( 'Assignee user ID', 'number' ),
			'_sm_status'   => array( 'Status', array( 'todo', 'doing', 'done' ) ),
			'_sm_due'      => array( 'Due date', 'date' ),
		),
	);
}

add_action( 'add_meta_boxes', function () {
	foreach ( array_keys( sm_meta_fields() ) as $type ) {
		add_meta_box( 'sm_details', 'SkillMatch details', 'sm_render_meta_box', $type, 'normal', 'high' );
	}
} );

function sm_render_meta_box( $post ) {
	$fields = sm_meta_fields()[ $post->post_type ];
	wp_nonce_field( 'sm_meta', 'sm_meta_nonce' );
	echo '<table class="form-table">';
	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label></th><td>';
		if ( is_array( $field[1] ) ) {
			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( $field[1] as $opt ) {
				echo '<option value="' . esc_attr( $opt ) . '"' . selected( $value, $opt, false ) . '>' . esc_html( ucfirst( $opt ) ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'members' === $field[1] ) {
			$names = array();
			foreach ( sm_group_members( $post->ID ) as $uid ) {
				$u = get_userdata( $uid );
				if ( $u ) {
					$names[] = $u->user_login;
				}
			}
			echo '<input class="large-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( implode( ', ', $names ) ) . '">';
		} else {
			echo '<input type="' . esc_attr( $field[1] ) . '" class="regular-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	$all = sm_meta_fields();
	if ( ! isset( $all[ $post->post_type ], $_POST['sm_meta_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sm_meta_nonce'] ) ), 'sm_meta' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( $all[ $post->post_type ] as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
		if ( 'members' === $field[1] ) {
			$ids = array();
			foreach ( array_map( 'trim', explode( ',', $raw ) ) as $login ) {
				$u = $login ? get_user_by( 'login', $login ) : false;
				if ( $u ) {
					$ids[] = $u->ID;
				}
			}
			sm_set_group_members( $post_id, $ids );
		} elseif ( '_sm_repo' === $key ) {
			update_post_meta( $post_id, $key, sm_parse_repo( $raw ) );
		} else {
			update_post_meta( $post_id, $key, $raw );
		}
	}
}, 10, 2 );
