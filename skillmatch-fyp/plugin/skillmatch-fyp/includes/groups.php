<?php
defined( 'ABSPATH' ) || exit;

/** [skillmatch_group] – shows the user's group, or a form to create one. */
add_shortcode( 'skillmatch_group', function () {
	if ( ! is_user_logged_in() ) {
		return sm_login_box();
	}
	$user_id  = get_current_user_id();
	$group_id = sm_user_group( $user_id );
	ob_start();

	if ( ! $group_id ) :
		?>
		<form class="sm-card" method="post">
			<h3 class="sm-title"><?php esc_html_e( 'Create your FYP group', 'skillmatch-fyp' ); ?></h3>
			<p class="sm-muted"><?php esc_html_e( 'You become the group leader. Up to 4 members.', 'skillmatch-fyp' ); ?></p>
			<div class="sm-form-row">
				<label><?php esc_html_e( 'Group name', 'skillmatch-fyp' ); ?> *<input type="text" name="sm_group_name" required></label>
				<label><?php esc_html_e( 'GitHub repository', 'skillmatch-fyp' ); ?><input type="text" name="sm_repo" placeholder="https://github.com/owner/repo"></label>
			</div>
			<label class="sm-block"><?php esc_html_e( 'Member usernames (comma separated)', 'skillmatch-fyp' ); ?><input type="text" name="sm_members" placeholder="ali, sara, ahmed"></label>
			<input type="hidden" name="sm_action" value="create_group">
			<?php wp_nonce_field( 'sm_create_group', 'sm_nonce' ); ?>
			<button class="sm-btn" type="submit"><?php esc_html_e( 'Create group', 'skillmatch-fyp' ); ?></button>
		</form>
		<?php
		return sm_wrap( ob_get_clean() );
	endif;

	$leader     = (int) get_post_field( 'post_author', $group_id );
	$project_id = (int) get_post_meta( $group_id, '_sm_project', true );
	$repo       = get_post_meta( $group_id, '_sm_repo', true );
	$tasks      = sm_group_tasks( $group_id );
	$done       = count( array_filter( $tasks, function ( $t ) {
		return 'done' === get_post_meta( $t->ID, '_sm_status', true );
	} ) );
	$progress   = $tasks ? (int) round( $done / count( $tasks ) * 100 ) : 0;
	?>
	<div class="sm-card">
		<div class="sm-group-head">
			<div>
				<h3 class="sm-title"><?php echo esc_html( get_the_title( $group_id ) ); ?></h3>
				<p class="sm-muted">
					<?php esc_html_e( 'Project:', 'skillmatch-fyp' ); ?>
					<strong><?php echo $project_id ? esc_html( get_the_title( $project_id ) ) : esc_html__( 'Not selected yet', 'skillmatch-fyp' ); ?></strong>
					<?php if ( $repo ) : ?> · <a href="<?php echo esc_url( 'https://github.com/' . $repo ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $repo ); ?></a><?php endif; ?>
				</p>
			</div>
			<div class="sm-ring sm-ring-sm" style="--p:<?php echo (int) $progress; ?>"><span><?php echo (int) $progress; ?>%</span></div>
		</div>
		<ul class="sm-members">
			<?php foreach ( sm_group_members( $group_id ) as $uid ) : $u = get_userdata( $uid ); if ( ! $u ) { continue; }
				$open = count( array_filter( $tasks, function ( $t ) use ( $uid ) {
					return (int) get_post_meta( $t->ID, '_sm_assignee', true ) === $uid && 'done' !== get_post_meta( $t->ID, '_sm_status', true );
				} ) );
				?>
				<li>
					<?php echo get_avatar( $uid, 40 ); ?>
					<span><strong><?php echo esc_html( $u->display_name ); ?></strong>
						<small><?php echo $uid === $leader ? esc_html__( 'Leader', 'skillmatch-fyp' ) : esc_html__( 'Member', 'skillmatch-fyp' ); ?> · <?php echo esc_html( sprintf( _n( '%d open task', '%d open tasks', $open, 'skillmatch-fyp' ), $open ) ); ?></small>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return sm_wrap( ob_get_clean() );
} );

function sm_group_tasks( $group_id ) {
	return get_posts( array(
		'post_type'   => 'sm_task',
		'numberposts' => -1,
		'meta_key'    => '_sm_group',
		'meta_value'  => $group_id,
		'orderby'     => 'date',
		'order'       => 'ASC',
	) );
}

/** [skillmatch_tasks] – simple kanban board for the user's group. */
add_shortcode( 'skillmatch_tasks', function () {
	if ( ! is_user_logged_in() ) {
		return sm_login_box();
	}
	$group_id = sm_user_group( get_current_user_id() );
	if ( ! $group_id ) {
		return sm_wrap( '<div class="sm-card sm-center"><p class="sm-muted">' . esc_html__( 'Join or create a group to manage tasks.', 'skillmatch-fyp' ) . '</p></div>' );
	}
	$members = sm_group_members( $group_id );
	$columns = array(
		'todo'  => __( 'To do', 'skillmatch-fyp' ),
		'doing' => __( 'In progress', 'skillmatch-fyp' ),
		'done'  => __( 'Done', 'skillmatch-fyp' ),
	);
	$by_status = array_fill_keys( array_keys( $columns ), array() );
	foreach ( sm_group_tasks( $group_id ) as $t ) {
		$s = get_post_meta( $t->ID, '_sm_status', true );
		$by_status[ isset( $columns[ $s ] ) ? $s : 'todo' ][] = $t;
	}

	ob_start();
	?>
	<form class="sm-card sm-task-form" method="post">
		<input type="text" name="sm_title" placeholder="<?php esc_attr_e( 'New task, e.g. Design login screen', 'skillmatch-fyp' ); ?>" required>
		<select name="sm_assignee">
			<?php foreach ( $members as $uid ) : $u = get_userdata( $uid ); if ( $u ) : ?>
				<option value="<?php echo (int) $uid; ?>"><?php echo esc_html( $u->display_name ); ?></option>
			<?php endif; endforeach; ?>
		</select>
		<input type="date" name="sm_due">
		<input type="hidden" name="sm_action" value="add_task">
		<?php wp_nonce_field( 'sm_add_task', 'sm_nonce' ); ?>
		<button class="sm-btn" type="submit"><?php esc_html_e( 'Add task', 'skillmatch-fyp' ); ?></button>
	</form>
	<div class="sm-kanban">
		<?php foreach ( $columns as $key => $label ) : ?>
			<div class="sm-col sm-col-<?php echo esc_attr( $key ); ?>">
				<h4><?php echo esc_html( $label ); ?> <span><?php echo count( $by_status[ $key ] ); ?></span></h4>
				<?php foreach ( $by_status[ $key ] as $t ) :
					$assignee = get_userdata( (int) get_post_meta( $t->ID, '_sm_assignee', true ) );
					$due      = get_post_meta( $t->ID, '_sm_due', true );
					?>
					<div class="sm-task">
						<strong><?php echo esc_html( get_the_title( $t ) ); ?></strong>
						<small><?php echo $assignee ? esc_html( $assignee->display_name ) : '—'; ?><?php echo $due ? ' · ' . esc_html( date_i18n( 'M j', strtotime( $due ) ) ) : ''; ?></small>
						<div class="sm-task-actions">
							<?php foreach ( $columns as $to => $to_label ) : if ( $to === $key ) { continue; } ?>
								<form method="post">
									<input type="hidden" name="sm_action" value="move_task">
									<input type="hidden" name="sm_task" value="<?php echo (int) $t->ID; ?>">
									<input type="hidden" name="sm_status" value="<?php echo esc_attr( $to ); ?>">
									<?php wp_nonce_field( 'sm_move_task', 'sm_nonce' ); ?>
									<button type="submit" class="sm-link">→ <?php echo esc_html( $to_label ); ?></button>
								</form>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return sm_wrap( ob_get_clean() );
} );
