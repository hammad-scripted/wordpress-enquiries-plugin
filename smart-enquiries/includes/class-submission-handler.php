<?php
defined( 'ABSPATH' ) || exit;

/**
 * Validates and stores enquiries coming from the HTML form or the REST API.
 *
 * Spam protection without CAPTCHAs (which cost conversions):
 * - a hidden honeypot field that humans never fill in,
 * - a signed timestamp: forms submitted faster than a human could are dropped,
 * - a per-visitor hourly rate limit (IP is hashed, never stored).
 */
final class SME_Submission_Handler {

	const MIN_SECONDS = 3;

	/**
	 * @param array $raw Unsanitised input (e.g. $_POST).
	 * @return array{0: array, 1: array<string,string>} [clean data, field errors]
	 */
	public static function validate( array $raw ): array {
		$data = array(
			'name'           => sanitize_text_field( wp_unslash( $raw['name'] ?? '' ) ),
			'email'          => sanitize_email( wp_unslash( $raw['email'] ?? '' ) ),
			'phone'          => preg_replace( '/[^0-9+\-\s()]/', '', (string) wp_unslash( $raw['phone'] ?? '' ) ),
			'service'        => sanitize_text_field( wp_unslash( $raw['service'] ?? '' ) ),
			'preferred_date' => sanitize_text_field( wp_unslash( $raw['preferred_date'] ?? '' ) ),
			'message'        => sanitize_textarea_field( wp_unslash( $raw['message'] ?? '' ) ),
		);
		$errors = array();

		if ( mb_strlen( $data['name'] ) < 2 || mb_strlen( $data['name'] ) > 100 ) {
			$errors['name'] = __( 'Please enter your name.', 'smart-enquiries' );
		}
		if ( ! is_email( $data['email'] ) ) {
			$errors['email'] = __( 'Please enter a valid email address.', 'smart-enquiries' );
		}
		$digits = preg_replace( '/\D/', '', $data['phone'] );
		if ( strlen( $digits ) < 10 || strlen( $digits ) > 15 ) {
			$errors['phone'] = __( 'Please enter a valid phone number.', 'smart-enquiries' );
		}
		if ( ! in_array( $data['service'], SME_Settings::services(), true ) ) {
			$errors['service'] = __( 'Please choose a service.', 'smart-enquiries' );
		}
		if ( '' !== $data['preferred_date'] ) {
			$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $data['preferred_date'], wp_timezone() );
			$today = new DateTimeImmutable( 'today', wp_timezone() );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $data['preferred_date'] || $date < $today ) {
				$errors['preferred_date'] = __( 'Please pick today or a future date.', 'smart-enquiries' );
			}
		}
		if ( mb_strlen( $data['message'] ) > 2000 ) {
			$errors['message'] = __( 'Please keep the message under 2000 characters.', 'smart-enquiries' );
		}
		return array( $data, $errors );
	}

	/** A tamper-proof "form rendered at" token. */
	public static function timestamp_token( ?int $time = null ): string {
		$time = $time ?? time();
		return $time . '.' . substr( wp_hash( 'sme-ts-' . $time ), 0, 16 );
	}

	public static function is_human_speed( string $token ): bool {
		[ $time, $sig ] = array_pad( explode( '.', $token, 2 ), 2, '' );
		if ( ! ctype_digit( $time ) || ! hash_equals( substr( wp_hash( 'sme-ts-' . $time ), 0, 16 ), $sig ) ) {
			return false;
		}
		$age = time() - (int) $time;
		return $age >= self::MIN_SECONDS && $age < DAY_IN_SECONDS;
	}

	/**
	 * Full pipeline used by both the form and the REST endpoint.
	 *
	 * @return int|WP_Error Enquiry id. Spam returns 0 (treated as success so bots learn nothing).
	 */
	public static function process( array $raw, string $ip ) {
		if ( ! empty( $raw['website'] ) || ! self::is_human_speed( (string) ( $raw['sme_ts'] ?? '' ) ) ) {
			return 0;
		}

		$bucket = 'sme_rl_' . substr( wp_hash( $ip ), 0, 20 );
		$count  = (int) get_transient( $bucket );
		if ( $count >= (int) SME_Settings::get( 'rate_limit' ) ) {
			return new WP_Error( 'sme_rate_limited', __( 'Too many enquiries. Please try again later or call us.', 'smart-enquiries' ), array( 'status' => 429 ) );
		}

		[ $data, $errors ] = self::validate( $raw );
		if ( $errors ) {
			// Show the visitor what they typed (sanitize_email() would blank an invalid address).
			$data['email'] = sanitize_text_field( wp_unslash( $raw['email'] ?? '' ) );
			return new WP_Error( 'sme_invalid', __( 'Please correct the highlighted fields.', 'smart-enquiries' ), array( 'status' => 400, 'fields' => $errors, 'data' => $data ) );
		}

		$id = SME_Enquiry_Repository::create( $data );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		set_transient( $bucket, $count + 1, HOUR_IN_SECONDS );
		self::notify( $id, $data );

		/** Fires after a new enquiry is saved, e.g. to push it to a CRM. */
		do_action( 'sme_enquiry_created', $id, $data );
		return $id;
	}

	private static function notify( int $id, array $data ): void {
		$to = SME_Settings::get( 'notify_email' );
		/* translators: 1: service, 2: name */
		$subject = sprintf( __( 'New enquiry: %1$s from %2$s', 'smart-enquiries' ), $data['service'], $data['name'] );
		$lines   = array(
			__( 'Name', 'smart-enquiries' ) . ': ' . $data['name'],
			__( 'Email', 'smart-enquiries' ) . ': ' . $data['email'],
			__( 'Phone', 'smart-enquiries' ) . ': ' . $data['phone'],
			__( 'Service', 'smart-enquiries' ) . ': ' . $data['service'],
			__( 'Preferred date', 'smart-enquiries' ) . ': ' . ( $data['preferred_date'] ?: '-' ),
			'',
			$data['message'],
			'',
			admin_url( 'post.php?post=' . $id . '&action=edit' ),
		);
		$headers = array( 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>' );
		wp_mail( $to, $subject, implode( "\n", $lines ), $headers );
	}

	/** admin-post.php handler for the no-JavaScript HTML form. */
	public static function handle_form_post(): void {
		$back = wp_get_referer() ?: home_url( '/' );
		$back = remove_query_arg( array( 'sme', 'sme_err' ), $back );

		if ( ! isset( $_POST['sme_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sme_nonce'] ), 'sme_submit' ) ) {
			wp_safe_redirect( add_query_arg( 'sme', 'expired', $back ) . '#sme-form' );
			exit;
		}

		$ip     = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$result = self::process( $_POST, $ip ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised in validate()

		if ( is_wp_error( $result ) ) {
			// Keep the visitor's input and errors for one redirect, so they don't retype everything.
			$token = wp_generate_password( 12, false );
			$err   = $result->get_error_data();
			set_transient(
				'sme_err_' . $token,
				array(
					'message' => $result->get_error_message(),
					'fields'  => $err['fields'] ?? array(),
					'data'    => $err['data'] ?? array(),
				),
				10 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( add_query_arg( 'sme_err', $token, $back ) . '#sme-form' );
			exit;
		}
		wp_safe_redirect( add_query_arg( 'sme', 'thanks', $back ) . '#sme-form' );
		exit;
	}
}
