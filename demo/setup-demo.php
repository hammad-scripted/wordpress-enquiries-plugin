<?php
/**
 * Builds the demo site "Bloom Physio Clinic" on a fresh WordPress install:
 * pages made of core blocks (Twenty Twenty-Four theme), a static front page,
 * plugin settings and a few sample enquiries for the dashboard.
 *
 *   php demo/setup-demo.php /path/to/wordpress
 * (or with WP-CLI: wp eval-file demo/setup-demo.php)
 */
if ( ! defined( 'ABSPATH' ) ) {
	$wp_path = $argv[1] ?? '';
	$_SERVER['HTTP_HOST'] = 'localhost';
	require rtrim( $wp_path, '/' ) . '/wp-load.php';
}
require_once ABSPATH . 'wp-admin/includes/plugin.php';
activate_plugin( 'smart-enquiries/smart-enquiries.php' );
switch_theme( 'twentytwentyfour' );

update_option( 'blogname', 'Bloom Physio Clinic' );
update_option( 'blogdescription', 'Physiotherapy and sports rehab in Bengaluru' );
update_option( 'timezone_string', 'Asia/Kolkata' );
update_option( 'sme_settings', array(
	'notify_email'    => get_option( 'admin_email' ),
	'services'        => "General consultation\nSports injury\nBack and neck pain\nPost-surgery rehab\nHome visit",
	'success_message' => 'Thank you! Our front desk will call you within one working day to confirm a time.',
	'rate_limit'      => 5,
) );

$home = <<<'HTML'
<!-- wp:cover {"customGradient":"linear-gradient(135deg,rgb(31,58,51) 0%,rgb(47,125,91) 100%)","minHeight":520,"contentPosition":"center left","align":"full","style":{"spacing":{"padding":{"left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}}} -->
<div class="wp-block-cover alignfull has-custom-content-position is-position-center-left" style="padding-right:var(--wp--preset--spacing--50);padding-left:var(--wp--preset--spacing--50);min-height:520px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim has-background-gradient" style="background:linear-gradient(135deg,rgb(31,58,51) 0%,rgb(47,125,91) 100%)"></span><div class="wp-block-cover__inner-container"><!-- wp:group {"layout":{"type":"constrained","contentSize":"640px","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"typography":{"textTransform":"uppercase","letterSpacing":"2px"}},"fontSize":"small"} -->
<p class="has-small-font-size" style="letter-spacing:2px;text-transform:uppercase">Indiranagar · Bengaluru</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"fontSize":"xx-large"} -->
<h1 class="wp-block-heading has-xx-large-font-size">Move without pain again.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Evidence-based physiotherapy for sports injuries, back pain and post-surgery rehab. Same-week appointments, home visits available.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"base","textColor":"contrast"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-contrast-color has-base-background-color has-text-color has-background wp-element-button" href="#sme-form">Book a call back</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="tel:+918000000000">Call +91 80000 00000</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|40"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">How we help</h2>
<!-- /wp:heading -->

<!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30","left":"var:preset|spacing|30","right":"var:preset|spacing|30"}},"border":{"radius":"16px"}},"backgroundColor":"base-2"} -->
<div class="wp-block-column has-base-2-background-color has-background" style="border-radius:16px;padding-top:var(--wp--preset--spacing--30);padding-right:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30);padding-left:var(--wp--preset--spacing--30)"><!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Sports injuries</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>ACL, ankle sprains, runner's knee and shoulder injuries, with a clear return-to-sport plan.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30","left":"var:preset|spacing|30","right":"var:preset|spacing|30"}},"border":{"radius":"16px"}},"backgroundColor":"base-2"} -->
<div class="wp-block-column has-base-2-background-color has-background" style="border-radius:16px;padding-top:var(--wp--preset--spacing--30);padding-right:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30);padding-left:var(--wp--preset--spacing--30)"><!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Back and neck pain</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Desk-job posture problems, slipped discs and sciatica treated with manual therapy and exercise.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30","left":"var:preset|spacing|30","right":"var:preset|spacing|30"}},"border":{"radius":"16px"}},"backgroundColor":"base-2"} -->
<div class="wp-block-column has-base-2-background-color has-background" style="border-radius:16px;padding-top:var(--wp--preset--spacing--30);padding-right:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30);padding-left:var(--wp--preset--spacing--30)"><!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Post-surgery rehab</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Knee and hip replacements, ligament repairs and fractures. Home visits for the first weeks.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignwide" style="padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:smart-enquiries/form {"heading":"Book a call back","intro":"Tell us what's bothering you. A physiotherapist will call you within one working day.","align":"wide"} /--></div>
<!-- /wp:group -->
HTML;

$pages = array(
	'home'     => array( 'Home', $home ),
	'services' => array( 'Services', '<!-- wp:paragraph --><p>Sports injuries, back and neck pain, post-surgery rehab and home visits.</p><!-- /wp:paragraph -->' ),
	'about'    => array( 'About', '<!-- wp:paragraph --><p>Bloom is a team of four physiotherapists with 30+ years of combined experience.</p><!-- /wp:paragraph -->' ),
	'contact'  => array( 'Contact', '<!-- wp:paragraph --><p>100 Feet Road, Indiranagar, Bengaluru. Open Mon to Sat, 8 am to 8 pm.</p><!-- /wp:paragraph --><!-- wp:shortcode -->[smart_enquiry_form heading="Send us a message"]<!-- /wp:shortcode -->' ),
);
$ids = array();
foreach ( $pages as $slug => [ $title, $content ] ) {
	$existing     = get_page_by_path( $slug );
	$ids[ $slug ] = wp_insert_post( array(
		'ID'           => $existing ? $existing->ID : 0,
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
		'menu_order'   => count( $ids ),
	) );
}
update_post_meta( $ids['home'], '_wp_page_template', 'page-no-title' ); // the hero replaces the title
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
wp_delete_post( 1, true ); // "Hello world!"
wp_delete_post( 2, true ); // "Sample Page"

// Sample enquiries so the dashboard isn't empty.
if ( ! SME_Enquiry_Repository::all() ) {
	$samples = array(
		array( 'Ananya Rao', 'ananya@example.com', '+91 98450 11223', 'Sports injury', '+2 days', 'Twisted ankle playing badminton, still swollen.', 'new' ),
		array( 'Vikram Shetty', 'vikram@example.com', '+91 99000 44556', 'Back and neck pain', '+1 day', 'Lower back pain for 3 weeks, desk job.', 'new' ),
		array( 'Meera Iyer', 'meera@example.com', '+91 97411 77889', 'Post-surgery rehab', '+5 days', 'Knee replacement last month, need home visits.', 'contacted' ),
		array( 'Arjun Nair', 'arjun@example.com', '+91 90080 99001', 'General consultation', '', 'Shoulder stiffness in the mornings.', 'booked' ),
	);
	foreach ( $samples as [ $name, $email, $phone, $service, $when, $message, $status ] ) {
		$id = SME_Enquiry_Repository::create( array(
			'name' => $name, 'email' => $email, 'phone' => $phone, 'service' => $service,
			'preferred_date' => $when ? wp_date( 'Y-m-d', strtotime( $when ) ) : '', 'message' => $message,
		) );
		SME_Enquiry_Repository::set_status( $id, $status );
	}
}
echo "Demo site ready: " . home_url( '/' ) . "\n";
