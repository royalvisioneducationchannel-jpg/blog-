<?php
defined( 'ABSPATH' ) || exit;

/** GET a GitHub API path, cached for 30 minutes. Returns array or WP_Error. */
function sm_github_get( $path ) {
	$cache_key = 'sm_gh_' . md5( $path );
	$cached    = get_transient( $cache_key );
	if ( false !== $cached ) {
		return $cached;
	}
	$headers = array(
		'Accept'     => 'application/vnd.github+json',
		'User-Agent' => 'SkillMatch-FYP',
	);
	$token = get_option( 'sm_github_token' );
	if ( $token ) {
		$headers['Authorization'] = 'Bearer ' . $token;
	}
	$res = wp_remote_get( 'https://api.github.com/' . ltrim( $path, '/' ), array( 'headers' => $headers, 'timeout' => 15 ) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = wp_remote_retrieve_response_code( $res );
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== $code || ! is_array( $data ) ) {
		return new WP_Error( 'sm_github', sprintf( 'GitHub returned HTTP %d. Check the repo name or add a token in SkillMatch → Settings.', $code ) );
	}
	set_transient( $cache_key, $data, 30 * MINUTE_IN_SECONDS );
	return $data;
}

/** [skillmatch_github] – contribution share per member + recent commits. */
add_shortcode( 'skillmatch_github', function () {
	if ( ! is_user_logged_in() ) {
		return sm_login_box();
	}
	$group_id = sm_user_group( get_current_user_id() );
	$repo     = $group_id ? get_post_meta( $group_id, '_sm_repo', true ) : '';
	if ( ! $repo ) {
		return sm_wrap( '<div class="sm-card sm-center"><p class="sm-muted">' . esc_html__( 'Link a GitHub repository to your group to track contributions.', 'skillmatch-fyp' ) . '</p></div>' );
	}

	$contributors = sm_github_get( "repos/{$repo}/contributors?per_page=30" );
	$commits      = sm_github_get( "repos/{$repo}/commits?per_page=8" );
	if ( is_wp_error( $contributors ) ) {
		return sm_wrap( '<div class="sm-alert sm-alert-err">' . esc_html( $contributors->get_error_message() ) . '</div>' );
	}

	// Map GitHub logins to group members so inactive members are visible too.
	$counts = array();
	foreach ( $contributors as $c ) {
		$counts[ strtolower( $c['login'] ) ] = (int) $c['contributions'];
	}
	$total = max( 1, array_sum( $counts ) );
	$rows  = array();
	foreach ( sm_group_members( $group_id ) as $uid ) {
		$u     = get_userdata( $uid );
		$login = strtolower( (string) get_user_meta( $uid, 'sm_github_user', true ) );
		if ( $u ) {
			$rows[] = array( $u->display_name, $login, $login && isset( $counts[ $login ] ) ? $counts[ $login ] : 0 );
		}
	}
	usort( $rows, function ( $a, $b ) {
		return $b[2] - $a[2];
	} );

	ob_start();
	?>
	<div class="sm-card">
		<h3 class="sm-title"><?php esc_html_e( 'GitHub Contributions', 'skillmatch-fyp' ); ?></h3>
		<p class="sm-muted"><a href="<?php echo esc_url( 'https://github.com/' . $repo ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $repo ); ?></a> · <?php echo esc_html( sprintf( __( '%d commits total', 'skillmatch-fyp' ), array_sum( $counts ) ) ); ?></p>
		<div class="sm-bars">
			<?php foreach ( $rows as $r ) : $pct = (int) round( $r[2] / $total * 100 ); ?>
				<div class="sm-bar">
					<span class="sm-bar-label"><?php echo esc_html( $r[0] ); ?><small><?php echo $r[1] ? '@' . esc_html( $r[1] ) : esc_html__( 'no GitHub username', 'skillmatch-fyp' ); ?></small></span>
					<span class="sm-bar-track"><span class="sm-bar-fill<?php echo $r[2] ? '' : ' is-zero'; ?>" style="width:<?php echo (int) $pct; ?>%"></span></span>
					<span class="sm-bar-val"><?php echo (int) $r[2]; ?> · <?php echo (int) $pct; ?>%</span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( ! is_wp_error( $commits ) && $commits ) : ?>
			<h4 class="sm-subtitle"><?php esc_html_e( 'Recent commits', 'skillmatch-fyp' ); ?></h4>
			<ul class="sm-commits">
				<?php foreach ( $commits as $c ) : ?>
					<li>
						<a href="<?php echo esc_url( $c['html_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_trim_words( strtok( $c['commit']['message'], "\n" ), 12 ) ); ?></a>
						<small><?php echo esc_html( $c['author']['login'] ?? $c['commit']['author']['name'] ); ?> · <?php echo esc_html( human_time_diff( strtotime( $c['commit']['author']['date'] ) ) ); ?> <?php esc_html_e( 'ago', 'skillmatch-fyp' ); ?></small>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
	return sm_wrap( ob_get_clean() );
} );
