<?php
defined( 'ABSPATH' ) || exit;

/**
 * Stores enquiries as a private custom post type with post meta,
 * so they get WordPress revisions, trash, search and capabilities for free.
 */
final class SME_Enquiry_Repository {

	const POST_TYPE = 'sme_enquiry';
	const STATUSES  = array( 'new', 'contacted', 'booked', 'closed' );
	const FIELDS    = array( 'name', 'email', 'phone', 'service', 'preferred_date', 'message' );

	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Enquiries', 'smart-enquiries' ),
					'singular_name' => __( 'Enquiry', 'smart-enquiries' ),
					'all_items'     => __( 'All enquiries', 'smart-enquiries' ),
					'edit_item'     => __( 'Enquiry', 'smart-enquiries' ),
					'search_items'  => __( 'Search enquiries', 'smart-enquiries' ),
					'not_found'     => __( 'No enquiries yet.', 'smart-enquiries' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 26,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ), // only created by the form
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * @param array $data Clean, validated fields (see SME_Submission_Handler::validate()).
	 * @return int|WP_Error New enquiry id.
	 */
	public static function create( array $data ) {
		$id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				/* translators: 1: person's name, 2: service */
				'post_title'  => sprintf( __( '%1$s – %2$s', 'smart-enquiries' ), $data['name'], $data['service'] ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		foreach ( self::FIELDS as $field ) {
			update_post_meta( $id, '_sme_' . $field, $data[ $field ] ?? '' );
		}
		update_post_meta( $id, '_sme_status', 'new' );
		return $id;
	}

	public static function get( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}
		$row = array(
			'id'         => $id,
			'created_at' => get_post_time( 'c', true, $post ),
			'status'     => get_post_meta( $id, '_sme_status', true ) ?: 'new',
		);
		foreach ( self::FIELDS as $field ) {
			$row[ $field ] = (string) get_post_meta( $id, '_sme_' . $field, true );
		}
		return $row;
	}

	public static function set_status( int $id, string $status ): bool {
		if ( ! in_array( $status, self::STATUSES, true ) || ! self::get( $id ) ) {
			return false;
		}
		update_post_meta( $id, '_sme_status', $status );
		return true;
	}

	/** @return array[] All enquiries, newest first, optionally filtered by status. */
	public static function all( string $status = '' ): array {
		$args = array(
			'post_type'   => self::POST_TYPE,
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'fields'      => 'ids',
		);
		if ( $status ) {
			$args['meta_key']   = '_sme_status'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_value'] = $status;       // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return array_values( array_filter( array_map( array( __CLASS__, 'get' ), get_posts( $args ) ) ) );
	}
}
