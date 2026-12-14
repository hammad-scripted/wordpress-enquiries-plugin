<?php
defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings stored in a single option, edited under Enquiries > Settings.
 */
final class SME_Settings {

	const OPTION = 'sme_settings';

	public static function defaults(): array {
		return array(
			'notify_email'    => get_option( 'admin_email' ),
			'services'        => "General consultation\nSports injury\nBack and neck pain\nPost-surgery rehab",
			'success_message' => __( 'Thank you! We have received your enquiry and will call you back within one working day.', 'smart-enquiries' ),
			'rate_limit'      => 5,
		);
	}

	public static function get( string $key ) {
		$settings = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
		return $settings[ $key ] ?? null;
	}

	/** @return string[] */
	public static function services(): array {
		return array_values( array_filter( array_map( 'trim', explode( "\n", (string) self::get( 'services' ) ) ) ) );
	}

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . SME_Enquiry_Repository::POST_TYPE,
			__( 'Enquiry settings', 'smart-enquiries' ),
			__( 'Settings', 'smart-enquiries' ),
			'manage_options',
			'sme-settings',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register(): void {
		register_setting(
			'sme_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$email = sanitize_email( $input['notify_email'] ?? '' );
		if ( ! is_email( $email ) ) {
			add_settings_error( self::OPTION, 'sme_bad_email', __( 'Please enter a valid notification email.', 'smart-enquiries' ) );
			$email = self::get( 'notify_email' );
		}
		return array(
			'notify_email'    => $email,
			'services'        => sanitize_textarea_field( $input['services'] ?? '' ),
			'success_message' => sanitize_text_field( $input['success_message'] ?? '' ),
			'rate_limit'      => max( 1, min( 50, absint( $input['rate_limit'] ?? 5 ) ) ),
		);
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opt = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Enquiry settings', 'smart-enquiries' ); ?></h1>
			<?php settings_errors( self::OPTION ); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'sme_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sme-notify"><?php esc_html_e( 'Send new enquiries to', 'smart-enquiries' ); ?></label></th>
						<td><input id="sme-notify" type="email" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[notify_email]" value="<?php echo esc_attr( $opt['notify_email'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="sme-services"><?php esc_html_e( 'Services (one per line)', 'smart-enquiries' ); ?></label></th>
						<td><textarea id="sme-services" class="large-text" rows="6" name="<?php echo esc_attr( self::OPTION ); ?>[services]"><?php echo esc_textarea( $opt['services'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Shown in the form\'s "Service" dropdown.', 'smart-enquiries' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="sme-success"><?php esc_html_e( 'Thank-you message', 'smart-enquiries' ); ?></label></th>
						<td><input id="sme-success" type="text" class="large-text" name="<?php echo esc_attr( self::OPTION ); ?>[success_message]" value="<?php echo esc_attr( $opt['success_message'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="sme-rate"><?php esc_html_e( 'Max enquiries per visitor per hour', 'smart-enquiries' ); ?></label></th>
						<td><input id="sme-rate" type="number" min="1" max="50" name="<?php echo esc_attr( self::OPTION ); ?>[rate_limit]" value="<?php echo esc_attr( (string) $opt['rate_limit'] ); ?>"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
