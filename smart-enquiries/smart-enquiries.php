<?php
/**
 * Plugin Name:       Smart Enquiries
 * Description:       Lead capture for service businesses: an enquiry form (block + shortcode), a spam-resistant handler, email alerts, and an admin inbox with statuses and CSV export.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Mohammad Hammad
 * License:           GPL-2.0-or-later
 * Text Domain:       smart-enquiries
 */

defined( 'ABSPATH' ) || exit;

define( 'SME_VERSION', '1.0.0' );
define( 'SME_FILE', __FILE__ );
define( 'SME_DIR', plugin_dir_path( __FILE__ ) );
define( 'SME_URL', plugin_dir_url( __FILE__ ) );

require_once SME_DIR . 'includes/class-settings.php';
require_once SME_DIR . 'includes/class-enquiry-repository.php';
require_once SME_DIR . 'includes/class-submission-handler.php';
require_once SME_DIR . 'includes/class-form-renderer.php';
require_once SME_DIR . 'includes/class-admin.php';
require_once SME_DIR . 'includes/class-rest-controller.php';

add_action( 'init', array( 'SME_Enquiry_Repository', 'register_post_type' ) );
add_action( 'init', array( 'SME_Form_Renderer', 'register' ) );
add_action( 'admin_post_nopriv_sme_submit', array( 'SME_Submission_Handler', 'handle_form_post' ) );
add_action( 'admin_post_sme_submit', array( 'SME_Submission_Handler', 'handle_form_post' ) );
add_action( 'rest_api_init', array( 'SME_Rest_Controller', 'register_routes' ) );

if ( is_admin() ) {
	SME_Settings::init();
	SME_Admin::init();
}

register_activation_hook(
	__FILE__,
	static function () {
		SME_Enquiry_Repository::register_post_type();
		add_option( SME_Settings::OPTION, SME_Settings::defaults() );
	}
);
