<?php
defined( 'ABSPATH' ) || exit;

/**
 * Renders the enquiry form for the block and the [smart_enquiry_form] shortcode.
 * The form posts to admin-post.php, so it works without JavaScript and with page caching.
 */
final class SME_Form_Renderer {

	public static function register(): void {
		wp_register_style( 'sme-form', SME_URL . 'assets/form.css', array(), SME_VERSION );
		register_block_type( SME_DIR . 'blocks/enquiry-form', array( 'render_callback' => array( __CLASS__, 'render_block' ) ) );
		add_shortcode( 'smart_enquiry_form', array( __CLASS__, 'render_shortcode' ) );
	}

	public static function render_block( array $attributes ): string {
		return self::render( $attributes, get_block_wrapper_attributes( array( 'class' => 'sme' ) ) );
	}

	public static function render_shortcode( $atts ): string {
		wp_enqueue_style( 'sme-form' );
		$atts = shortcode_atts(
			array(
				'heading'      => __( 'Book a call back', 'smart-enquiries' ),
				'intro'        => '',
				'button_label' => __( 'Request a call back', 'smart-enquiries' ),
			),
			$atts,
			'smart_enquiry_form'
		);
		return self::render(
			array(
				'heading'     => $atts['heading'],
				'intro'       => $atts['intro'],
				'buttonLabel' => $atts['button_label'],
			),
			'class="sme"'
		);
	}

	private static function render( array $a, string $wrapper_attributes ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only query args
		$state = isset( $_GET['sme'] ) ? sanitize_key( $_GET['sme'] ) : '';
		$saved = array();
		if ( isset( $_GET['sme_err'] ) ) {
			$saved = get_transient( 'sme_err_' . sanitize_key( $_GET['sme_err'] ) ) ?: array();
		}
		// phpcs:enable
		$old    = $saved['data'] ?? array();
		$errors = $saved['fields'] ?? array();
		$value  = static fn( string $k ): string => esc_attr( $old[ $k ] ?? '' );
		$error  = static function ( string $k ) use ( $errors ): string {
			return isset( $errors[ $k ] )
				? '<span class="sme__error" id="sme-' . esc_attr( $k ) . '-error">' . esc_html( $errors[ $k ] ) . '</span>'
				: '';
		};
		$invalid = static fn( string $k ): string => isset( $errors[ $k ] ) ? ' aria-invalid="true" aria-describedby="sme-' . esc_attr( $k ) . '-error"' : '';

		ob_start();
		?>
		<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WordPress ?> id="sme-form">
			<?php if ( ! empty( $a['heading'] ) ) : ?>
				<h2 class="sme__heading"><?php echo esc_html( $a['heading'] ); ?></h2>
			<?php endif; ?>
			<?php if ( ! empty( $a['intro'] ) ) : ?>
				<p class="sme__intro"><?php echo esc_html( $a['intro'] ); ?></p>
			<?php endif; ?>

			<?php if ( 'thanks' === $state ) : ?>
				<div class="sme__notice sme__notice--ok" role="status"><?php echo esc_html( SME_Settings::get( 'success_message' ) ); ?></div>
			<?php else : ?>
				<?php if ( 'expired' === $state ) : ?>
					<div class="sme__notice sme__notice--err" role="alert"><?php esc_html_e( 'The form expired. Please submit it again.', 'smart-enquiries' ); ?></div>
				<?php elseif ( ! empty( $saved['message'] ) ) : ?>
					<div class="sme__notice sme__notice--err" role="alert"><?php echo esc_html( $saved['message'] ); ?></div>
				<?php endif; ?>

				<form class="sme__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
					<input type="hidden" name="action" value="sme_submit">
					<?php wp_nonce_field( 'sme_submit', 'sme_nonce', true ); ?>
					<input type="hidden" name="sme_ts" value="<?php echo esc_attr( SME_Submission_Handler::timestamp_token() ); ?>">
					<p class="sme__hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>

					<div class="sme__grid">
						<p class="sme__field">
							<label for="sme-name"><?php esc_html_e( 'Full name', 'smart-enquiries' ); ?> *</label>
							<input id="sme-name" name="name" type="text" required autocomplete="name" value="<?php echo $value( 'name' ); ?>"<?php echo $invalid( 'name' ); ?>>
							<?php echo $error( 'name' ); ?>
						</p>
						<p class="sme__field">
							<label for="sme-phone"><?php esc_html_e( 'Phone', 'smart-enquiries' ); ?> *</label>
							<input id="sme-phone" name="phone" type="tel" required autocomplete="tel" value="<?php echo $value( 'phone' ); ?>"<?php echo $invalid( 'phone' ); ?>>
							<?php echo $error( 'phone' ); ?>
						</p>
						<p class="sme__field">
							<label for="sme-email"><?php esc_html_e( 'Email', 'smart-enquiries' ); ?> *</label>
							<input id="sme-email" name="email" type="email" required autocomplete="email" value="<?php echo $value( 'email' ); ?>"<?php echo $invalid( 'email' ); ?>>
							<?php echo $error( 'email' ); ?>
						</p>
						<p class="sme__field">
							<label for="sme-service"><?php esc_html_e( 'Service', 'smart-enquiries' ); ?> *</label>
							<select id="sme-service" name="service" required<?php echo $invalid( 'service' ); ?>>
								<option value=""><?php esc_html_e( 'Choose…', 'smart-enquiries' ); ?></option>
								<?php foreach ( SME_Settings::services() as $service ) : ?>
									<option <?php selected( $old['service'] ?? '', $service ); ?>><?php echo esc_html( $service ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php echo $error( 'service' ); ?>
						</p>
						<p class="sme__field">
							<label for="sme-date"><?php esc_html_e( 'Preferred date', 'smart-enquiries' ); ?></label>
							<input id="sme-date" name="preferred_date" type="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo $value( 'preferred_date' ); ?>"<?php echo $invalid( 'preferred_date' ); ?>>
							<?php echo $error( 'preferred_date' ); ?>
						</p>
						<p class="sme__field sme__field--full">
							<label for="sme-message"><?php esc_html_e( 'How can we help?', 'smart-enquiries' ); ?></label>
							<textarea id="sme-message" name="message" rows="4" maxlength="2000"<?php echo $invalid( 'message' ); ?>><?php echo esc_textarea( $old['message'] ?? '' ); ?></textarea>
							<?php echo $error( 'message' ); ?>
						</p>
					</div>
					<button type="submit" class="sme__submit wp-element-button"><?php echo esc_html( $a['buttonLabel'] ?? __( 'Send', 'smart-enquiries' ) ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
