<?php
defined( 'ABSPATH' ) || exit;

/** Builds the portal page in Elementor from the plugin's own widgets. */
class AFEIC_MP_Page {

	const WIDGETS = array( 'afeic-portal-header', 'afeic-registration', 'afeic-verify' );

	/** Creates a new page only. An existing page is never changed. */
	public static function create() {
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return new WP_Error( 'afeic_elementor', 'Activate Elementor first.' );
		}
		$id = (int) AFEIC_MP_Settings::get( 'page_id' );
		if ( ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) || get_page_by_path( 'member-portal' ) ) {
			return new WP_Error( 'afeic_page', 'A portal page already exists. Choose it under Portal page.' );
		}
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => 'Member Portal',
				'post_name'      => 'member-portal',
				'comment_status' => 'closed',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		$saved    = $document && $document->save(
			array(
				'elements' => array_map( array( __CLASS__, 'row' ), self::WIDGETS ),
				'settings' => array( 'template' => 'elementor_header_footer' ),
			)
		);
		if ( ! $saved ) {
			wp_delete_post( $id, true );
			return new WP_Error( 'afeic_page', 'Elementor could not save the page. Nothing was created.' );
		}
		update_option( AFEIC_MP_Settings::OPTION, array_merge( AFEIC_MP_Settings::all(), array( 'page_id' => $id ) ) );
		return $id;
	}

	/** One full-width row holding one widget, in whichever layout element this Elementor offers. */
	private static function row( $widget ) {
		$none = array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true );
		$item = array(
			'id'         => self::id(),
			'elType'     => 'widget',
			'widgetType' => $widget,
			'settings'   => array(),
			'elements'   => array(),
		);
		if ( \Elementor\Plugin::$instance->elements_manager->get_element_types( 'container' ) ) {
			return array(
				'id'       => self::id(),
				'elType'   => 'container',
				'isInner'  => false,
				'settings' => array( 'content_width' => 'full', 'padding' => $none ),
				'elements' => array( $item ),
			);
		}
		return array(
			'id'       => self::id(),
			'elType'   => 'section',
			'isInner'  => false,
			'settings' => array( 'layout' => 'full_width', 'gap' => 'no', 'padding' => $none ),
			'elements' => array(
				array(
					'id'       => self::id(),
					'elType'   => 'column',
					'isInner'  => false,
					'settings' => array( '_column_size' => 100, 'padding' => $none ),
					'elements' => array( $item ),
				),
			),
		);
	}

	private static function id() {
		return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
	}
}
