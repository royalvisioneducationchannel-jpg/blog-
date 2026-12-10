<?php
/**
 * ELEMENTOR PAGES
 * ===============
 * On activation SkillMatch creates every page of the site as a normal Elementor page.
 * The layouts use ONLY Elementor Containers and built-in widgets (Heading, Text Editor, Button,
 * Icon Box, Icon List, Counter, Image and Shortcode). No HTML widget is used.
 * Dynamic parts (forms, tables, cards) come from the plugin through the Shortcode widget, so the
 * design stays fully editable in Elementor: open any page → "Edit with Elementor".
 *
 * Page keys (stored in the option "sm_pages"):
 *   home, login, register, dashboard,
 *   student_home + student_profile/team/projects/tasks/workspace/progress,
 *   sup_home + sup_teams/approvals/reviews/meetings,
 *   admin_home + admin_teams/users/reports
 *   student_ai, sup_ai, admin_ai (AI Assistant chat, first item in every sidebar)
 */
defined( 'ABSPATH' ) || exit;

/* Brand colours used in the layouts (same as assets/skillmatch.css). */
const SM_C_PRIMARY = '#4F46E5';
const SM_C_ACCENT  = '#06B6D4';
const SM_C_INK     = '#0F172A';
const SM_C_MUTED   = '#64748B';
const SM_C_BG      = '#F1F5F9';

/* ------------------------------------------------------------------ */
/* Tiny builders for Elementor JSON                                    */
/* ------------------------------------------------------------------ */

function sm_el_id() {
	return substr( md5( wp_generate_password( 12, false ) ), 0, 7 );
}

function sm_el_px( $size, $unit = 'px' ) {
	return array( 'unit' => $unit, 'size' => $size, 'sizes' => array() );
}

function sm_el_box( $t, $r = null, $b = null, $l = null ) {
	$r = null === $r ? $t : $r;
	$b = null === $b ? $t : $b;
	$l = null === $l ? $r : $l;
	return array( 'unit' => 'px', 'top' => (string) $t, 'right' => (string) $r, 'bottom' => (string) $b, 'left' => (string) $l, 'isLinked' => ( $t === $r && $r === $b && $b === $l ) );
}

function sm_el_container( array $settings, array $children, $inner = true ) {
	$defaults = array( 'content_width' => 'full', 'flex_direction' => 'column', 'flex_gap' => array( 'unit' => 'px', 'size' => 16, 'column' => '16', 'row' => '16', 'isLinked' => true ), 'padding' => sm_el_box( 0 ) );
	return array( 'id' => sm_el_id(), 'elType' => 'container', 'isInner' => $inner, 'settings' => array_merge( $defaults, $settings ), 'elements' => $children );
}

function sm_el_widget( $type, array $settings ) {
	return array( 'id' => sm_el_id(), 'elType' => 'widget', 'widgetType' => $type, 'isInner' => false, 'settings' => $settings, 'elements' => array() );
}

function sm_el_typo( $size, $weight = '400', $prefix = 'typography', $mobile = null ) {
	$s = array(
		$prefix . '_typography'  => 'custom',
		$prefix . '_font_family' => 'Inter',
		$prefix . '_font_size'   => sm_el_px( $size ),
		$prefix . '_font_weight' => (string) $weight,
	);
	if ( $mobile ) {
		$s[ $prefix . '_font_size_mobile' ] = sm_el_px( $mobile );
	}
	return $s;
}

function sm_el_heading( $text, $size = 32, $color = SM_C_INK, $tag = 'h2', $align = 'left', $mobile = null ) {
	return sm_el_widget( 'heading', array_merge( array( 'title' => $text, 'header_size' => $tag, 'align' => $align, 'title_color' => $color ), sm_el_typo( $size, '800', 'typography', $mobile ? $mobile : max( 22, (int) round( $size * 0.72 ) ) ) ) );
}

function sm_el_text( $html, $color = SM_C_MUTED, $size = 17, $align = 'left' ) {
	return sm_el_widget( 'text-editor', array_merge( array( 'editor' => $html, 'align' => $align, 'text_color' => $color ), sm_el_typo( $size ) ) );
}

/** Button styles: solid (indigo), outline (indigo border), light (white), ghost (white border, for dark backgrounds). */
function sm_el_button( $text, $url, $style = 'solid', $align = 'left' ) {
	$solid = 'solid' === $style;
	$light = 'light' === $style;
	if ( 'ghost' === $style ) {
		return sm_el_widget( 'button', array_merge( array(
			'text'                          => $text,
			'link'                          => array( 'url' => $url, 'is_external' => '', 'nofollow' => '' ),
			'align'                         => $align,
			'size'                          => 'md',
			'background_color'              => 'rgba(255,255,255,0)',
			'button_text_color'             => '#FFFFFF',
			'button_background_hover_color' => 'rgba(255,255,255,0.12)',
			'hover_color'                   => '#FFFFFF',
			'border_border'                 => 'solid',
			'border_width'                  => sm_el_box( 2 ),
			'border_color'                  => 'rgba(255,255,255,0.7)',
			'border_radius'                 => sm_el_box( 12 ),
			'text_padding'                  => sm_el_box( 15, 26 ),
		), sm_el_typo( 15, '700' ) ) );
	}
	return sm_el_widget( 'button', array_merge( array(
		'text'                          => $text,
		'link'                          => array( 'url' => $url, 'is_external' => '', 'nofollow' => '' ),
		'align'                         => $align,
		'size'                          => 'md',
		'background_color'              => $solid ? SM_C_PRIMARY : ( $light ? '#FFFFFF' : 'rgba(255,255,255,0)' ),
		'button_text_color'             => $solid ? '#FFFFFF' : ( $light ? SM_C_PRIMARY : SM_C_PRIMARY ),
		'button_background_hover_color' => $solid ? '#4338CA' : '#EEF2FF',
		'hover_color'                   => $solid ? '#FFFFFF' : SM_C_PRIMARY,
		'border_border'                 => 'solid',
		'border_width'                  => sm_el_box( $solid || $light ? 0 : 2 ),
		'border_color'                  => SM_C_PRIMARY,
		'border_radius'                 => sm_el_box( 12 ),
		'text_padding'                  => sm_el_box( 15, 26 ),
	), sm_el_typo( 15, '700' ) ) );
}

function sm_el_shortcode( $code ) {
	return sm_el_widget( 'shortcode', array( 'shortcode' => $code ) );
}

function sm_el_icon_box( $icon, $title, $text ) {
	return sm_el_widget( 'icon-box', array_merge( array(
		'selected_icon'    => array( 'value' => $icon, 'library' => 'fa-solid' ),
		'title_text'       => $title,
		'description_text' => $text,
		'position'         => 'top',
		'text_align'       => 'left',
		'title_size'       => 'h3',
		'view'             => 'stacked',
		'shape'            => 'square',
		'primary_color'    => '#EEF2FF',
		'secondary_color'  => SM_C_PRIMARY,
		'icon_size'        => sm_el_px( 22 ),
		'icon_padding'     => sm_el_px( 0.7, 'em' ),
		'border_radius'    => sm_el_box( 14 ),
		'icon_space'       => sm_el_px( 16 ),
		'title_color'      => SM_C_INK,
		'description_color' => SM_C_MUTED,
	), sm_el_typo( 19, '700', 'title_typography' ), sm_el_typo( 15, '400', 'description_typography' ) ) );
}

function sm_el_icon_list( array $items, $color = SM_C_INK, $icon_color = '#10B981', $class = '' ) {
	$list = array();
	foreach ( $items as $item ) {
		$list[] = array(
			'_id'           => sm_el_id(),
			'text'          => $item[0],
			'selected_icon' => array( 'value' => isset( $item[1] ) ? $item[1] : 'fas fa-check-circle', 'library' => 'fa-solid' ),
			'link'          => array( 'url' => isset( $item[2] ) ? $item[2] : '', 'is_external' => '', 'nofollow' => '' ),
		);
	}
	return sm_el_widget( 'icon-list', array_merge( array(
		'icon_list'     => $list,
		'icon_color'    => $icon_color,
		'text_color'    => $color,
		'space_between' => sm_el_px( 10 ),
		'icon_size'     => sm_el_px( 16 ),
		'_css_classes'  => $class,
	), sm_el_typo( 15, '500', 'icon_typography' ) ) );
}

function sm_el_card( array $children, $extra = array() ) {
	return sm_el_container( array_merge( array(
		'background_background' => 'classic',
		'background_color'      => '#FFFFFF',
		'border_border'         => 'solid',
		'border_width'          => sm_el_box( 1 ),
		'border_color'          => '#E2E8F0',
		'border_radius'         => sm_el_box( 18 ),
		'padding'               => sm_el_box( 28 ),
		'css_classes'           => 'sm-el-card',
	), $extra ), $children );
}

function sm_el_section( array $children, $bg = '#FFFFFF', $extra = array() ) {
	return sm_el_container( array_merge( array(
		'content_width'         => 'boxed',
		'boxed_width'           => sm_el_px( 1200 ),
		'background_background' => 'classic',
		'background_color'      => $bg,
		'padding'               => sm_el_box( 88, 24 ),
		'padding_mobile'        => sm_el_box( 56, 16 ),
		'flex_gap'              => array( 'unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '24', 'isLinked' => true ),
	), $extra ), $children, false );
}

function sm_el_row( array $children, $extra = array() ) {
	return sm_el_container( array_merge( array(
		'flex_direction'        => 'row',
		'flex_direction_mobile' => 'column',
		'flex_wrap'             => 'wrap',
		'flex_gap'              => array( 'unit' => 'px', 'size' => 20, 'column' => '20', 'row' => '20', 'isLinked' => true ),
		'css_classes'           => 'sm-el-row',
	), $extra ), $children );
}

/* ------------------------------------------------------------------ */
/* Portal layout: sidebar + top bar + content                          */
/* ------------------------------------------------------------------ */

function sm_portal_nav( $portal ) {
	$p = function ( $key ) {
		return sm_page_url( $key );
	};
	$navs = array(
		'student'    => array(
			array( __( 'AI Assistant', 'skillmatch' ), 'fas fa-robot', $p( 'student_ai' ) ),
			array( __( 'Dashboard', 'skillmatch' ), 'fas fa-th-large', $p( 'student_home' ) ),
			array( __( 'My Profile', 'skillmatch' ), 'fas fa-user-circle', $p( 'student_profile' ) ),
			array( __( 'My Team', 'skillmatch' ), 'fas fa-users', $p( 'student_team' ) ),
			array( __( 'Project Ideas', 'skillmatch' ), 'fas fa-lightbulb', $p( 'student_projects' ) ),
			array( __( 'My Tasks', 'skillmatch' ), 'fas fa-tasks', $p( 'student_tasks' ) ),
			array( __( 'Workspace', 'skillmatch' ), 'fas fa-comments', $p( 'student_workspace' ) ),
			array( __( 'Progress', 'skillmatch' ), 'fas fa-chart-line', $p( 'student_progress' ) ),
		),
		'supervisor' => array(
			array( __( 'AI Assistant', 'skillmatch' ), 'fas fa-robot', $p( 'sup_ai' ) ),
			array( __( 'Dashboard', 'skillmatch' ), 'fas fa-th-large', $p( 'sup_home' ) ),
			array( __( 'My Teams', 'skillmatch' ), 'fas fa-users', $p( 'sup_teams' ) ),
			array( __( 'Project Approvals', 'skillmatch' ), 'fas fa-check-circle', $p( 'sup_approvals' ) ),
			array( __( 'Submissions', 'skillmatch' ), 'fas fa-inbox', $p( 'sup_reviews' ) ),
			array( __( 'Meetings', 'skillmatch' ), 'fas fa-calendar-alt', $p( 'sup_meetings' ) ),
		),
		'admin'      => array(
			array( __( 'AI Assistant', 'skillmatch' ), 'fas fa-robot', $p( 'admin_ai' ) ),
			array( __( 'Dashboard', 'skillmatch' ), 'fas fa-th-large', $p( 'admin_home' ) ),
			array( __( 'Teams', 'skillmatch' ), 'fas fa-users-cog', $p( 'admin_teams' ) ),
			array( __( 'Users', 'skillmatch' ), 'fas fa-user-shield', $p( 'admin_users' ) ),
			array( __( 'Reports', 'skillmatch' ), 'fas fa-file-alt', $p( 'admin_reports' ) ),
			array( __( 'Supervisor view', 'skillmatch' ), 'fas fa-chalkboard-teacher', $p( 'sup_teams' ) ),
			array( __( 'Projects & Skills', 'skillmatch' ), 'fas fa-database', admin_url( 'edit.php?post_type=sm_project' ) ),
			array( __( 'Settings', 'skillmatch' ), 'fas fa-cog', admin_url( 'admin.php?page=skillmatch' ) ),
		),
	);
	return $navs[ $portal ];
}

function sm_portal_layout( $portal, $title, $subtitle, array $content ) {
	$labels  = array( 'student' => __( 'Student Portal', 'skillmatch' ), 'supervisor' => __( 'Supervisor Portal', 'skillmatch' ), 'admin' => __( 'Administrator Portal', 'skillmatch' ) );
	$sidebar = sm_el_container( array(
		'width'                 => sm_el_px( 260 ),
		'width_mobile'          => sm_el_px( 100, '%' ),
		'background_background' => 'classic',
		'background_color'      => SM_C_INK,
		'padding'               => sm_el_box( 28, 20 ),
		'padding_mobile'        => sm_el_box( 16 ),
		'css_classes'           => 'sm-el-sidebar',
	), array(
		sm_el_heading( 'SkillMatch', 24, '#FFFFFF', 'div', 'left', 20 ),
		sm_el_text( '<p>' . $labels[ $portal ] . '</p>', '#94A3B8', 13 ),
		sm_el_icon_list( array_map( function ( $n ) {
			return array( $n[0], $n[1], $n[2] );
		}, sm_portal_nav( $portal ) ), '#CBD5E1', '#818CF8', 'sm-el-nav' ),
	) );
	$topbar = sm_el_container( array(
		'flex_direction'        => 'row',
		'flex_direction_mobile' => 'column',
		'flex_justify_content'  => 'space-between',
		'flex_align_items'      => 'center',
		'flex_align_items_mobile' => 'flex-start',
		'css_classes'           => 'sm-el-topbar',
	), array(
		sm_el_container( array( 'flex_gap' => array( 'unit' => 'px', 'size' => 4, 'column' => '4', 'row' => '4', 'isLinked' => true ) ), array(
			sm_el_heading( $title, 30, SM_C_INK, 'h1', 'left', 24 ),
			sm_el_text( '<p>' . $subtitle . '</p>', SM_C_MUTED, 15 ),
		) ),
		sm_el_shortcode( '[sm_account_bar]' ),
	) );
	$main = sm_el_container( array(
		'background_background' => 'classic',
		'background_color'      => SM_C_BG,
		'padding'               => sm_el_box( 32 ),
		'padding_mobile'        => sm_el_box( 16 ),
		'flex_gap'              => array( 'unit' => 'px', 'size' => 20, 'column' => '20', 'row' => '20', 'isLinked' => true ),
		'css_classes'           => 'sm-el-main',
	), array_merge( array( $topbar ), $content ) );
	return array( sm_el_container( array(
		'flex_direction'        => 'row',
		'flex_direction_mobile' => 'column',
		'flex_gap'              => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ),
		'min_height'            => sm_el_px( 100, 'vh' ),
		'css_classes'           => 'sm-el-app',
	), array( $sidebar, $main ), false ) );
}

/* ------------------------------------------------------------------ */
/* Public pages                                                        */
/* ------------------------------------------------------------------ */

function sm_layout_home() {
	$header = sm_el_container( array(
		'content_width'         => 'boxed',
		'boxed_width'           => sm_el_px( 1200 ),
		'flex_direction'        => 'row',
		'flex_justify_content'  => 'space-between',
		'flex_align_items'      => 'center',
		'padding'               => sm_el_box( 18, 24 ),
		'background_background' => 'classic',
		'background_color'      => '#FFFFFF',
		'css_classes'           => 'sm-el-header',
	), array(
		sm_el_heading( 'SkillMatch', 24, SM_C_PRIMARY, 'div', 'left', 20 ),
		sm_el_container( array( 'flex_direction' => 'row', 'flex_gap' => array( 'unit' => 'px', 'size' => 10, 'column' => '10', 'row' => '10', 'isLinked' => true ), 'width' => sm_el_px( 300 ), 'width_mobile' => sm_el_px( 100, '%' ), 'flex_justify_content' => 'flex-end' ), array(
			sm_el_button( __( 'Log in', 'skillmatch' ), sm_page_url( 'login' ), 'outline' ),
			sm_el_button( __( 'Register', 'skillmatch' ), sm_page_url( 'register' ) ),
		) ),
	), false );

	$hero = sm_el_section( array(
		sm_el_row( array(
			sm_el_container( array( 'css_classes' => 'sm-el-col', 'flex_justify_content' => 'center' ), array(
				sm_el_text( '<p>🎓 Final Year Project management, made simple</p>', '#C7D2FE', 15 ),
				sm_el_heading( 'Find the right FYP. Build it as a team. Track every contribution.', 50, '#FFFFFF', 'h1', 'left', 32 ),
				sm_el_text( '<p>SkillMatch combines your team\'s skills, recommends suitable project ideas with a transparent compatibility score, distributes tasks by expertise and lets supervisors follow every student\'s progress online.</p>', '#E0E7FF', 18 ),
				sm_el_container( array( 'flex_direction' => 'row', 'flex_wrap' => 'wrap', 'flex_gap' => array( 'unit' => 'px', 'size' => 12, 'column' => '12', 'row' => '12', 'isLinked' => true ) ), array(
					sm_el_button( __( 'Create student account', 'skillmatch' ), sm_page_url( 'register' ), 'light' ),
					sm_el_button( __( 'Log in', 'skillmatch' ), sm_page_url( 'login' ), 'ghost' ),
				) ),
			) ),
			sm_el_container( array( 'css_classes' => 'sm-el-col', 'flex_justify_content' => 'center' ), array(
				sm_el_widget( 'image', array( 'image' => array( 'url' => SM_URL . 'assets/hero.png', 'id' => '' ), 'image_size' => 'full', 'image_border_radius' => sm_el_box( 20 ) ) ),
			) ),
		) ),
	), '#312E81', array(
		'background_background'     => 'gradient',
		'background_color'          => '#312E81',
		'background_color_b'        => '#0E7490',
		'background_gradient_angle' => sm_el_px( 135, 'deg' ),
		'padding'                   => sm_el_box( 96, 24 ),
	) );

	$stats = sm_el_section( array(
		sm_el_row( array_map( function ( $s ) {
			return sm_el_container( array( 'css_classes' => 'sm-el-col' ), array(
				sm_el_widget( 'counter', array_merge( array( 'starting_number' => 0, 'ending_number' => $s[0], 'suffix' => $s[1], 'title' => $s[2], 'number_color' => '#FFFFFF', 'title_color' => '#C7D2FE' ), sm_el_typo( 40, '800', 'typography_number' ), sm_el_typo( 15, '500', 'typography_title' ) ) ),
			) );
		}, array( array( 3, '', 'Separate portals' ), array( 5, '', 'Weighted scoring factors' ), array( 5, '', 'Task statuses' ), array( 100, '%', 'Progress from real work' ) ) ) ),
	), SM_C_INK, array( 'padding' => sm_el_box( 44, 24 ) ) );

	$features = array(
		array( 'fas fa-chart-pie', 'Team skill analysis', 'Combines every member\'s skills to show strengths, missing skills and what to improve — with learning resources.' ),
		array( 'fas fa-lightbulb', 'Project recommendations', 'Top 3–5 project ideas ranked by a transparent weighted score, with reasons and missing skills.' ),
		array( 'fas fa-user-friends', 'Team formation', 'Create a team, invite classmates, accept or reject invitations. One active team per student.' ),
		array( 'fas fa-random', 'Smart task distribution', 'Tasks are suggested to the best student by skill, workload and interest. Supervisors approve or reassign.' ),
		array( 'fas fa-chart-line', 'Progress tracking', 'Weighted task completion, overdue alerts, milestones, contribution reports and risk indicators.' ),
		array( 'fas fa-comments', 'Team workspace', 'Private chat, secure file sharing, repository links and weekly progress updates.' ),
	);
	$feature_grid = sm_el_row( array_map( function ( $f ) {
		return sm_el_card( array( sm_el_icon_box( $f[0], $f[1], $f[2] ) ), array( 'css_classes' => 'sm-el-card sm-el-col3' ) );
	}, $features ) );

	$portals = sm_el_row( array(
		sm_el_card( array( sm_el_heading( 'Student Portal', 22, SM_C_INK, 'h3' ), sm_el_icon_list( array( array( 'Skill profile & team formation' ), array( 'Project recommendations' ), array( 'Tasks, submissions & feedback' ), array( 'Chat, files & weekly updates' ) ) ) ), array( 'css_classes' => 'sm-el-card sm-el-col' ) ),
		sm_el_card( array( sm_el_heading( 'Supervisor Portal', 22, SM_C_INK, 'h3' ), sm_el_icon_list( array( array( 'Approve project proposals' ), array( 'Assign & reassign tasks' ), array( 'Review submissions with feedback' ), array( 'Meetings, milestones & weekly reports' ) ) ) ), array( 'css_classes' => 'sm-el-card sm-el-col' ) ),
		sm_el_card( array( sm_el_heading( 'Administrator Portal', 22, SM_C_INK, 'h3' ), sm_el_icon_list( array( array( 'Users, supervisors & departments' ), array( 'Skills & project catalogue' ), array( 'Assign supervisors to teams' ), array( 'System-wide reports' ) ) ) ), array( 'css_classes' => 'sm-el-card sm-el-col' ) ),
	) );

	$algo = sm_el_row( array(
		sm_el_container( array( 'css_classes' => 'sm-el-col', 'flex_justify_content' => 'center' ), array(
			sm_el_text( '<p><strong>TRANSPARENT ALGORITHM</strong></p>', SM_C_PRIMARY, 14 ),
			sm_el_heading( 'Every recommendation explains itself', 36 ),
			sm_el_text( '<p>SkillMatch uses a rule-based weighted scoring model — not a black-box AI. Students and supervisors can see exactly why a project fits a team.</p>', SM_C_MUTED, 17 ),
		) ),
		sm_el_card( array( sm_el_icon_list( array(
			array( 'Required skill coverage — 50%', 'fas fa-check-double' ),
			array( 'Skill proficiency — 20%', 'fas fa-signal' ),
			array( 'Student interest — 15%', 'fas fa-heart' ),
			array( 'Team size suitability — 10%', 'fas fa-users' ),
			array( 'Previous experience — 5%', 'fas fa-history' ),
		), SM_C_INK, SM_C_PRIMARY ) ), array( 'css_classes' => 'sm-el-card sm-el-col' ) ),
	) );

	$cta = sm_el_section( array(
		sm_el_heading( 'Ready to start your FYP the smart way?', 38, '#FFFFFF', 'h2', 'center', 26 ),
		sm_el_text( '<p>Create your account, add your skills and form your team in minutes.</p>', '#E0E7FF', 18, 'center' ),
		sm_el_button( __( 'Get started', 'skillmatch' ), sm_page_url( 'register' ), 'light', 'center' ),
	), SM_C_PRIMARY, array( 'background_background' => 'gradient', 'background_color' => SM_C_PRIMARY, 'background_color_b' => SM_C_ACCENT, 'background_gradient_angle' => sm_el_px( 120, 'deg' ) ) );

	$footer = sm_el_section( array( sm_el_text( '<p>© SkillMatch — Smart FYP Recommendation, Team Management &amp; Progress Tracking System</p>', SM_C_MUTED, 14, 'center' ) ), '#FFFFFF', array( 'padding' => sm_el_box( 28, 24 ) ) );

	return array(
		$header,
		$hero,
		$stats,
		sm_el_section( array( sm_el_heading( 'Everything an FYP team needs', 40, SM_C_INK, 'h2', 'center' ), sm_el_text( '<p>Six modules connected in one workflow — from skills to final evaluation.</p>', SM_C_MUTED, 18, 'center' ), $feature_grid ), '#F8FAFC' ),
		sm_el_section( array( sm_el_heading( 'Three portals, one system', 40, SM_C_INK, 'h2', 'center' ), $portals ) ),
		sm_el_section( array( $algo ), '#F8FAFC' ),
		$cta,
		$footer,
	);
}

function sm_layout_auth( $mode ) {
	$is_login = 'login' === $mode;
	$brand    = sm_el_container( array(
		'css_classes'               => 'sm-el-auth-brand',
		'background_background'     => 'gradient',
		'background_color'          => '#312E81',
		'background_color_b'        => '#0E7490',
		'background_gradient_angle' => sm_el_px( 150, 'deg' ),
		'padding'                   => sm_el_box( 56, 48 ),
		'padding_mobile'            => sm_el_box( 32, 20 ),
		'flex_justify_content'      => 'center',
	), array(
		sm_el_button( '← SkillMatch', home_url( '/' ), 'ghost' ),
		sm_el_heading( $is_login ? 'Welcome back' : 'Join SkillMatch', 44, '#FFFFFF', 'h1', 'left', 30 ),
		sm_el_text( $is_login ? '<p>Log in to continue to your Student, Supervisor or Administrator dashboard.</p>' : '<p>Create your student account. Supervisors receive their accounts from the administrator.</p>', '#E0E7FF', 17 ),
		sm_el_icon_list( array( array( 'Skill-based project recommendations' ), array( 'Fair task distribution' ), array( 'Transparent progress for supervisors' ) ), '#FFFFFF', '#67E8F9' ),
	) );
	$form = sm_el_container( array( 'css_classes' => 'sm-el-auth-form', 'padding' => sm_el_box( 56, 40 ), 'padding_mobile' => sm_el_box( 28, 16 ), 'flex_justify_content' => 'center' ), array(
		sm_el_heading( $is_login ? 'Log in' : 'Create student account', 30, SM_C_INK, 'h2' ),
		sm_el_shortcode( $is_login ? '[sm_login_form]' : '[sm_register_form]' ),
	) );
	return array( sm_el_container( array( 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'min_height' => sm_el_px( 100, 'vh' ), 'flex_gap' => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ), 'background_background' => 'classic', 'background_color' => '#FFFFFF', 'css_classes' => 'sm-el-auth' ), array( $brand, $form ), false ) );
}

/* ------------------------------------------------------------------ */
/* Page definitions                                                    */
/* ------------------------------------------------------------------ */

/** key => array( title, slug, parent key, portal, layout callback ) */
function sm_page_definitions() {
	$portal = function ( $portal, $title, $sub, $codes ) {
		return function () use ( $portal, $title, $sub, $codes ) {
			return sm_portal_layout( $portal, $title, $sub, array_map( 'sm_el_shortcode', $codes ) );
		};
	};
	return array(
		'home'              => array( 'SkillMatch', 'home', '', '', 'sm_layout_home' ),
		'login'             => array( 'Log in', 'login', '', '', function () { return sm_layout_auth( 'login' ); } ),
		'register'          => array( 'Register', 'register', '', '', function () { return sm_layout_auth( 'register' ); } ),
		'dashboard'         => array( 'Dashboard', 'dashboard', '', '', function () { return array(); } ),
		'student_home'      => array( 'Student Dashboard', 'student', '', 'student', $portal( 'student', 'Dashboard', 'Your alerts, deadlines and team status at a glance.', array( '[sm_student_overview]' ) ) ),
		'student_profile'   => array( 'My Profile', 'profile', 'student_home', 'student', $portal( 'student', 'My Profile', 'Keep your skills up to date — recommendations and task allocation use them.', array( '[sm_student_profile]' ) ) ),
		'student_team'      => array( 'My Team', 'team', 'student_home', 'student', $portal( 'student', 'My Team', 'Form a team of 3–4 students and see your combined skill analysis.', array( '[sm_student_team]' ) ) ),
		'student_projects'  => array( 'Project Ideas', 'projects', 'student_home', 'student', $portal( 'student', 'Recommended Projects', 'Ranked by your team\'s compatibility score. The team leader submits the selection.', array( '[sm_recommendations]' ) ) ),
		'student_tasks'     => array( 'My Tasks', 'tasks', 'student_home', 'student', $portal( 'student', 'My Tasks', 'Start tasks, submit evidence and read supervisor feedback.', array( '[sm_my_tasks]' ) ) ),
		'student_workspace' => array( 'Workspace', 'workspace', 'student_home', 'student', $portal( 'student', 'Team Workspace', 'Chat, files, repository and weekly updates — private to your team and supervisor.', array( '[sm_workspace]' ) ) ),
		'student_progress'  => array( 'Progress', 'progress', 'student_home', 'student', $portal( 'student', 'Progress', 'Calculated from weighted task completion.', array( '[sm_team_progress]' ) ) ),
		'sup_home'          => array( 'Supervisor Dashboard', 'supervisor', '', 'supervisor', $portal( 'supervisor', 'Supervisor Dashboard', 'Overview of all teams assigned to you.', array( '[sm_supervisor_overview]' ) ) ),
		'sup_teams'         => array( 'My Teams', 'teams', 'sup_home', 'supervisor', $portal( 'supervisor', 'Teams', 'Open a team to monitor each student, manage tasks and review work.', array( '[sm_supervisor_teams]' ) ) ),
		'sup_approvals'     => array( 'Project Approvals', 'approvals', 'sup_home', 'supervisor', $portal( 'supervisor', 'Project Approvals', 'Approve or reject project selection requests.', array( '[sm_supervisor_approvals]' ) ) ),
		'sup_reviews'       => array( 'Submissions', 'submissions', 'sup_home', 'supervisor', $portal( 'supervisor', 'Submissions to Review', 'Approve work or ask for revisions with feedback.', array( '[sm_supervisor_reviews]' ) ) ),
		'sup_meetings'      => array( 'Meetings', 'meetings', 'sup_home', 'supervisor', $portal( 'supervisor', 'Review Meetings', 'Schedule meetings and keep meeting notes.', array( '[sm_supervisor_meetings]' ) ) ),
		'admin_home'        => array( 'Admin Dashboard', 'admin-portal', '', 'admin', $portal( 'admin', 'Administrator Dashboard', 'System-wide statistics and management.', array( '[sm_admin_overview]' ) ) ),
		'admin_teams'       => array( 'Manage Teams', 'teams', 'admin_home', 'admin', $portal( 'admin', 'Teams', 'Assign supervisors and manage team status.', array( '[sm_admin_teams]' ) ) ),
		'admin_users'       => array( 'Manage Users', 'users', 'admin_home', 'admin', $portal( 'admin', 'Users', 'Students and supervisors.', array( '[sm_admin_users]' ) ) ),
		'admin_reports'     => array( 'Reports', 'reports', 'admin_home', 'admin', $portal( 'admin', 'Reports', 'System-wide project and skill reports.', array( '[sm_admin_reports]' ) ) ),
		'student_ai'        => array( 'AI Assistant', 'assistant', 'student_home', 'student', $portal( 'student', 'AI Assistant', 'Tell me your skills, ask about your team, projects and tasks — I update the portal for you.', array( '[sm_ai_chat]' ) ) ),
		'sup_ai'            => array( 'AI Assistant', 'assistant', 'sup_home', 'supervisor', $portal( 'supervisor', 'AI Assistant', 'Monitor teams, approve projects, assign tasks and schedule meetings by chatting.', array( '[sm_ai_chat]' ) ) ),
		'admin_ai'          => array( 'AI Assistant', 'assistant', 'admin_home', 'admin', $portal( 'admin', 'AI Assistant', 'Manage teams, supervisors and the catalogue by chatting.', array( '[sm_ai_chat]' ) ) ),
	);
}

/** Create missing pages (first pass) and write their Elementor layouts (second pass, when all URLs exist). */
function sm_build_pages( $force_layout = false ) {
	$defs  = sm_page_definitions();
	$pages = get_option( 'sm_pages', array() );
	$new   = array();
	foreach ( $defs as $key => $d ) {
		if ( empty( $pages[ $key ] ) || ! get_post( $pages[ $key ] ) ) {
			$pages[ $key ] = wp_insert_post( array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $d[0],
				'post_name'   => $d[1],
				'post_parent' => $d[2] && ! empty( $pages[ $d[2] ] ) ? $pages[ $d[2] ] : 0,
			) );
			$new[] = $key;
		}
		if ( $d[3] ) {
			update_post_meta( $pages[ $key ], '_sm_portal', $d[3] );
		}
	}
	update_option( 'sm_pages', $pages );

	foreach ( $defs as $key => $d ) {
		if ( ! $force_layout && empty( $new ) ) {
			break;
		}
		if ( ! $force_layout && ! in_array( $key, $new, true ) ) {
			continue;
		}
		$data = call_user_func( $d[4] );
		// Fallback content (shown if Elementor is ever disabled): the page's shortcodes.
		preg_match_all( '/\[sm_[a-z_]+[^\]]*\]/', wp_json_encode( $data ), $m );
		wp_update_post( array( 'ID' => $pages[ $key ], 'post_content' => implode( "\n\n", array_unique( array_map( 'stripslashes', $m[0] ) ) ) ) );
		update_post_meta( $pages[ $key ], '_elementor_edit_mode', 'builder' );
		update_post_meta( $pages[ $key ], '_elementor_template_type', 'wp-page' );
		update_post_meta( $pages[ $key ], '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.25.0' );
		update_post_meta( $pages[ $key ], '_wp_page_template', 'elementor_canvas' );
		update_post_meta( $pages[ $key ], '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
		delete_post_meta( $pages[ $key ], '_elementor_css' ); // let Elementor regenerate the CSS
	}

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $pages['home'] );
	update_option( 'elementor_experiment-container', 'active' );
	update_option( 'elementor_disable_color_schemes', 'yes' );
	update_option( 'elementor_disable_typography_schemes', 'yes' );
	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}

/** Settings → "Rebuild Elementor pages" button (restores the original designs). */
add_action( 'admin_post_sm_rebuild_pages', function () {
	if ( ! current_user_can( 'sm_manage' ) || ! check_admin_referer( 'sm_rebuild_pages' ) ) {
		wp_die( 'Not allowed' );
	}
	sm_build_pages( true );
	wp_safe_redirect( admin_url( 'admin.php?page=skillmatch&sm_rebuilt=1' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'toplevel_page_skillmatch' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="padding:8px 0"><input type="hidden" name="action" value="sm_rebuild_pages">' . wp_nonce_field( 'sm_rebuild_pages', '_wpnonce', true, false )
		. esc_html__( 'Pages were edited badly? Restore the original Elementor designs of all SkillMatch pages:', 'skillmatch' ) . ' <button class="button">' . esc_html__( 'Rebuild Elementor pages', 'skillmatch' ) . '</button>'
		. ( isset( $_GET['sm_rebuilt'] ) ? ' <strong>' . esc_html__( 'Done.', 'skillmatch' ) . '</strong>' : '' ) . '</form></div>';
} );
