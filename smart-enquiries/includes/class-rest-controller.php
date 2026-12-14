<?php
defined( 'ABSPATH' ) || exit;

/**
 * REST API:
 *   POST /wp-json/smart-enquiries/v1/enquiries          public, for headless or JS front ends
 *   GET  /wp-json/smart-enquiries/v1/enquiries?status=  editors only
 */
final class SME_Rest_Controller {

	const NS = 'smart-enquiries/v1';

	public static function register_routes(): void {
		register_rest_route(
			self::NS,
			'/enquiries',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'index' ),
					'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
					'args'                => array(
						'status' => array(
							'type' => 'string',
							'enum' => array_merge( array( '' ), SME_Enquiry_Repository::STATUSES ),
						),
					),
				),
			)
		);
	}

	public static function create( WP_REST_Request $request ) {
		$ip     = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$result = SME_Submission_Handler::process( (array) $request->get_json_params() + (array) $request->get_body_params(), $ip );
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			unset( $data['data'] );
			$result->add_data( $data );
			return $result;
		}
		return new WP_REST_Response( array( 'ok' => true, 'message' => SME_Settings::get( 'success_message' ) ), 201 );
	}

	public static function index( WP_REST_Request $request ) {
		return rest_ensure_response( SME_Enquiry_Repository::all( (string) $request->get_param( 'status' ) ) );
	}
}
