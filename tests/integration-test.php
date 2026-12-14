<?php
/**
 * Integration tests for Smart Enquiries, run inside a real WordPress install
 * (no PHPUnit scaffolding needed):
 *
 *   php tests/integration-test.php /path/to/wordpress
 *
 * Uses a throwaway rate-limit IP per test and cleans up the enquiries it creates.
 */

$wp_path = $argv[1] ?? getenv( 'WP_PATH' );
if ( ! $wp_path || ! file_exists( "$wp_path/wp-load.php" ) ) {
	fwrite( STDERR, "Usage: php tests/integration-test.php /path/to/wordpress\n" );
	exit( 2 );
}
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require "$wp_path/wp-load.php";
require_once ABSPATH . 'wp-admin/includes/plugin.php';

if ( ! is_plugin_active( 'smart-enquiries/smart-enquiries.php' ) ) {
	$activated = activate_plugin( 'smart-enquiries/smart-enquiries.php' );
	if ( is_wp_error( $activated ) ) {
		fwrite( STDERR, $activated->get_error_message() . "\n" );
		exit( 1 );
	}
	// 'init' has already fired for this request, so run the plugin's init callbacks directly.
	SME_Enquiry_Repository::register_post_type();
	SME_Form_Renderer::register();
}

// Capture outgoing mail instead of sending it.
$sent_mail = array();
add_filter( 'pre_wp_mail', function ( $null, $atts ) use ( &$sent_mail ) {
	$sent_mail[] = $atts;
	return true;
}, 10, 2 );

$created = array();
$passed  = 0;
$failed  = 0;

function check( string $name, callable $fn ): void {
	global $passed, $failed;
	try {
		$fn();
		echo "  PASS  $name\n";
		$passed++;
	} catch ( Throwable $e ) {
		echo "  FAIL  $name\n        " . $e->getMessage() . "\n";
		$failed++;
	}
}
function expect( $cond, string $msg ): void {
	if ( ! $cond ) {
		throw new RuntimeException( $msg );
	}
}
function valid_input( array $overrides = array() ): array {
	return array_merge(
		array(
			'name'           => 'Priya Sharma',
			'email'          => 'priya@example.com',
			'phone'          => '+91 98765 43210',
			'service'        => 'Sports injury',
			'preferred_date' => wp_date( 'Y-m-d', strtotime( '+3 days' ) ),
			'message'        => 'Knee pain after running.',
			'sme_ts'         => SME_Submission_Handler::timestamp_token( time() - 10 ),
			'website'        => '',
		),
		$overrides
	);
}
function fresh_ip(): string {
	return '10.0.' . wp_rand( 0, 255 ) . '.' . wp_rand( 1, 254 );
}

echo "SmartEnquiriesIntegrationTest\n";

check( 'a valid enquiry is stored with status "new" and the team is emailed', function () use ( &$created, &$sent_mail ) {
	$sent_mail = array();
	$id        = SME_Submission_Handler::process( valid_input(), fresh_ip() );
	expect( is_int( $id ) && $id > 0, 'expected an enquiry id' );
	$created[] = $id;
	$e         = SME_Enquiry_Repository::get( $id );
	expect( 'new' === $e['status'], 'status should be new' );
	expect( 'Sports injury' === $e['service'], 'service saved' );
	expect( 1 === count( $sent_mail ), 'one notification email' );
	expect( str_contains( implode( "\n", (array) $sent_mail[0]['headers'] ), 'Reply-To: Priya Sharma <priya@example.com>' ), 'reply-to set to the customer' );
} );

check( 'invalid fields are rejected with a message per field', function () {
	$r = SME_Submission_Handler::process( valid_input( array( 'email' => 'nope', 'phone' => '123', 'service' => 'Hacking' ) ), fresh_ip() );
	expect( is_wp_error( $r ), 'expected WP_Error' );
	$fields = $r->get_error_data()['fields'];
	expect( isset( $fields['email'], $fields['phone'], $fields['service'] ), 'email, phone and service errors' );
	expect( 400 === $r->get_error_data()['status'], 'HTTP 400' );
} );

check( 'dates in the past are rejected', function () {
	$r = SME_Submission_Handler::process( valid_input( array( 'preferred_date' => '2020-01-01' ) ), fresh_ip() );
	expect( is_wp_error( $r ) && isset( $r->get_error_data()['fields']['preferred_date'] ), 'past date rejected' );
} );

check( 'HTML and scripts are stripped from input', function () use ( &$created ) {
	$id        = SME_Submission_Handler::process( valid_input( array( 'name' => '<b>Rohan</b><script>alert(1)</script>', 'message' => '<img src=x onerror=alert(1)>Hi' ) ), fresh_ip() );
	$created[] = $id;
	$e         = SME_Enquiry_Repository::get( $id );
	expect( 'Rohan' === $e['name'], 'name was: ' . $e['name'] );
	expect( ! str_contains( $e['message'], '<' ), 'message has no tags' );
} );

check( 'bots filling the honeypot are silently dropped', function () {
	$before = count( SME_Enquiry_Repository::all() );
	$r      = SME_Submission_Handler::process( valid_input( array( 'website' => 'http://spam.example' ) ), fresh_ip() );
	expect( 0 === $r, 'returns 0 (fake success)' );
	expect( count( SME_Enquiry_Repository::all() ) === $before, 'nothing stored' );
} );

check( 'forms submitted faster than a human, or with a forged timestamp, are dropped', function () {
	expect( 0 === SME_Submission_Handler::process( valid_input( array( 'sme_ts' => SME_Submission_Handler::timestamp_token() ) ), fresh_ip() ), 'instant submit dropped' );
	expect( 0 === SME_Submission_Handler::process( valid_input( array( 'sme_ts' => ( time() - 60 ) . '.forgedsignature' ) ), fresh_ip() ), 'forged token dropped' );
} );

check( 'each visitor is rate limited per hour', function () use ( &$created ) {
	$ip    = fresh_ip();
	$limit = (int) SME_Settings::get( 'rate_limit' );
	for ( $i = 0; $i < $limit; $i++ ) {
		$created[] = SME_Submission_Handler::process( valid_input(), $ip );
	}
	$r = SME_Submission_Handler::process( valid_input(), $ip );
	expect( is_wp_error( $r ) && 429 === $r->get_error_data()['status'], 'request over the limit gets 429' );
} );

check( 'status changes only accept known statuses', function () use ( &$created ) {
	$id = $created[0];
	expect( SME_Enquiry_Repository::set_status( $id, 'contacted' ), 'contacted accepted' );
	expect( ! SME_Enquiry_Repository::set_status( $id, 'deleted-by-hacker' ), 'unknown status refused' );
	expect( 'contacted' === SME_Enquiry_Repository::get( $id )['status'], 'still contacted' );
	expect( count( SME_Enquiry_Repository::all( 'contacted' ) ) >= 1, 'filter by status works' );
} );

check( 'CSV export neutralises spreadsheet formulas', function () {
	$csv = SME_Admin::csv( array( array( 'id' => 1, 'created_at' => 'x', 'status' => 'new', 'name' => '=HYPERLINK("http://evil")', 'email' => 'a@b.co', 'phone' => '+91 1', 'service' => 's', 'preferred_date' => '', 'message' => '@SUM(A1)' ) ) );
	expect( str_contains( $csv, "'=HYPERLINK" ) && str_contains( $csv, "'@SUM" ) && str_contains( $csv, "'+91 1" ), 'formula cells prefixed' );
	expect( str_starts_with( $csv, 'id,received,status' ), 'has header row' );
} );

check( 'REST: public can create, only editors can list', function () use ( &$created ) {
	wp_set_current_user( 0 );
	$req = new WP_REST_Request( 'POST', '/smart-enquiries/v1/enquiries' );
	$req->set_header( 'content-type', 'application/json' );
	$_SERVER['REMOTE_ADDR'] = fresh_ip();
	$req->set_body( wp_json_encode( valid_input() ) );
	$res = rest_do_request( $req );
	expect( 201 === $res->get_status(), 'create returns 201, got ' . $res->get_status() );
	$created[] = max( wp_list_pluck( SME_Enquiry_Repository::all(), 'id' ) );

	$list = rest_do_request( new WP_REST_Request( 'GET', '/smart-enquiries/v1/enquiries' ) );
	expect( 401 === $list->get_status(), 'anonymous list is 401, got ' . $list->get_status() );

	$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
	wp_set_current_user( $admin->ID );
	$list = rest_do_request( new WP_REST_Request( 'GET', '/smart-enquiries/v1/enquiries' ) );
	expect( 200 === $list->get_status() && count( $list->get_data() ) >= 1, 'admin can list' );
	wp_set_current_user( 0 );
} );

check( 'the form renders with nonce, honeypot and configured services', function () {
	$html = do_shortcode( '[smart_enquiry_form heading="Book now"]' );
	expect( str_contains( $html, 'name="sme_nonce"' ), 'nonce field' );
	expect( str_contains( $html, 'name="website"' ), 'honeypot field' );
	expect( str_contains( $html, '<option >Back and neck pain</option>' ) || str_contains( $html, 'Back and neck pain' ), 'services listed' );
	expect( str_contains( $html, 'Book now' ), 'custom heading' );
	expect( WP_Block_Type_Registry::get_instance()->is_registered( 'smart-enquiries/form' ), 'block registered' );
} );

foreach ( array_filter( $created ) as $id ) {
	wp_delete_post( $id, true );
}

echo "\nTests run: " . ( $passed + $failed ) . ", Failures: $failed\n";
exit( $failed ? 1 : 0 );
