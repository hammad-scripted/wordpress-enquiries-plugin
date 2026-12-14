<?php
defined( 'ABSPATH' ) || exit;

/**
 * Dashboard inbox for enquiries: list columns, status filter and quick actions,
 * a read-only detail view with a status selector, and CSV export.
 */
final class SME_Admin {

	public static function init(): void {
		$pt = SME_Enquiry_Repository::POST_TYPE;
		add_filter( "manage_{$pt}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$pt}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'status_filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_status_filter' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_sme_set_status', array( __CLASS__, 'handle_set_status' ) );
		add_action( 'admin_post_sme_export', array( __CLASS__, 'handle_export' ) );
		add_action( "add_meta_boxes_{$pt}", array( __CLASS__, 'meta_boxes' ) );
		add_action( "save_post_{$pt}", array( __CLASS__, 'save_status' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu_badge' ), 99 );
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'export_button' ) );
		add_action( 'admin_head', array( __CLASS__, 'styles' ) );
	}

	public static function columns( array $cols ): array {
		return array(
			'cb'             => $cols['cb'],
			'title'          => __( 'Enquiry', 'smart-enquiries' ),
			'sme_contact'    => __( 'Contact', 'smart-enquiries' ),
			'sme_preferred'  => __( 'Preferred date', 'smart-enquiries' ),
			'sme_status'     => __( 'Status', 'smart-enquiries' ),
			'date'           => __( 'Received', 'smart-enquiries' ),
		);
	}

	public static function column( string $col, int $id ): void {
		$e = SME_Enquiry_Repository::get( $id );
		if ( ! $e ) {
			return;
		}
		switch ( $col ) {
			case 'sme_contact':
				printf(
					'<a href="mailto:%1$s">%2$s</a><br><a href="tel:%3$s">%4$s</a>',
					esc_attr( $e['email'] ),
					esc_html( $e['email'] ),
					esc_attr( preg_replace( '/[^0-9+]/', '', $e['phone'] ) ),
					esc_html( $e['phone'] )
				);
				break;
			case 'sme_preferred':
				echo $e['preferred_date'] ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $e['preferred_date'] ) ) ) : '&mdash;';
				break;
			case 'sme_status':
				printf( '<span class="sme-pill sme-pill--%1$s">%2$s</span>', esc_attr( $e['status'] ), esc_html( self::status_label( $e['status'] ) ) );
				break;
		}
	}

	public static function status_label( string $status ): string {
		$labels = array(
			'new'       => __( 'New', 'smart-enquiries' ),
			'contacted' => __( 'Contacted', 'smart-enquiries' ),
			'booked'    => __( 'Booked', 'smart-enquiries' ),
			'closed'    => __( 'Closed', 'smart-enquiries' ),
		);
		return $labels[ $status ] ?? $status;
	}

	private static function is_list_screen(): bool {
		global $typenow;
		return SME_Enquiry_Repository::POST_TYPE === $typenow;
	}

	public static function status_filter(): void {
		if ( ! self::is_list_screen() ) {
			return;
		}
		$current = isset( $_GET['sme_status'] ) ? sanitize_key( $_GET['sme_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="sme_status"><option value="">' . esc_html__( 'All statuses', 'smart-enquiries' ) . '</option>';
		foreach ( SME_Enquiry_Repository::STATUSES as $s ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $s ), selected( $current, $s, false ), esc_html( self::status_label( $s ) ) );
		}
		echo '</select>';
	}

	public static function apply_status_filter( WP_Query $q ): void {
		if ( ! is_admin() || ! $q->is_main_query() || SME_Enquiry_Repository::POST_TYPE !== $q->get( 'post_type' ) ) {
			return;
		}
		$status = isset( $_GET['sme_status'] ) ? sanitize_key( $_GET['sme_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $status, SME_Enquiry_Repository::STATUSES, true ) ) {
			$q->set( 'meta_key', '_sme_status' );
			$q->set( 'meta_value', $status );
		}
	}

	public static function row_actions( array $actions, WP_Post $post ): array {
		if ( SME_Enquiry_Repository::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		$current = get_post_meta( $post->ID, '_sme_status', true );
		foreach ( array( 'contacted', 'booked', 'closed' ) as $s ) {
			if ( $s === $current ) {
				continue;
			}
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sme_set_status&id=' . $post->ID . '&status=' . $s ), 'sme_status_' . $post->ID );
			/* translators: %s: status name */
			$actions[ 'sme_' . $s ] = '<a href="' . esc_url( $url ) . '">' . esc_html( sprintf( __( 'Mark %s', 'smart-enquiries' ), strtolower( self::status_label( $s ) ) ) ) . '</a>';
		}
		return $actions;
	}

	public static function handle_set_status(): void {
		$id = absint( $_GET['id'] ?? 0 );
		check_admin_referer( 'sme_status_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'smart-enquiries' ), 403 );
		}
		SME_Enquiry_Repository::set_status( $id, sanitize_key( $_GET['status'] ?? '' ) );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=' . SME_Enquiry_Repository::POST_TYPE ) );
		exit;
	}

	public static function export_button( string $which ): void {
		if ( 'top' !== $which || ! self::is_list_screen() ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=sme_export' ), 'sme_export' );
		echo '<div class="alignleft actions"><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'smart-enquiries' ) . '</a></div>';
	}

	/** Builds the CSV (separate from output so it can be tested). */
	public static function csv( array $rows ): string {
		$out = fopen( 'php://temp', 'r+' );
		fputcsv( $out, array( 'id', 'received', 'status', 'name', 'email', 'phone', 'service', 'preferred_date', 'message' ), ',', '"', '' );
		foreach ( $rows as $r ) {
			$line = array( $r['id'], $r['created_at'], $r['status'], $r['name'], $r['email'], $r['phone'], $r['service'], $r['preferred_date'], $r['message'] );
			// Stop spreadsheet formula injection (=, +, -, @ at the start of a cell).
			$line = array_map( static fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v, $line );
			fputcsv( $out, $line, ',', '"', '' );
		}
		rewind( $out );
		return (string) stream_get_contents( $out );
	}

	public static function handle_export(): void {
		check_admin_referer( 'sme_export' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'smart-enquiries' ), 403 );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=enquiries-' . wp_date( 'Y-m-d' ) . '.csv' );
		echo self::csv( SME_Enquiry_Repository::all() ); // phpcs:ignore WordPress.Security.EscapeOutput -- CSV download
		exit;
	}

	public static function meta_boxes(): void {
		remove_meta_box( 'submitdiv', SME_Enquiry_Repository::POST_TYPE, 'side' );
		add_meta_box( 'sme_details', __( 'Details', 'smart-enquiries' ), array( __CLASS__, 'details_box' ), null, 'normal', 'high' );
		add_meta_box( 'sme_status', __( 'Status', 'smart-enquiries' ), array( __CLASS__, 'status_box' ), null, 'side', 'high' );
	}

	public static function details_box( WP_Post $post ): void {
		$e = SME_Enquiry_Repository::get( $post->ID );
		echo '<table class="widefat striped sme-details"><tbody>';
		foreach ( array( 'name', 'email', 'phone', 'service', 'preferred_date', 'message' ) as $k ) {
			printf( '<tr><th>%1$s</th><td>%2$s</td></tr>', esc_html( ucfirst( str_replace( '_', ' ', $k ) ) ), nl2br( esc_html( $e[ $k ] ?: '—' ) ) );
		}
		echo '</tbody></table>';
	}

	public static function status_box( WP_Post $post ): void {
		$current = get_post_meta( $post->ID, '_sme_status', true ) ?: 'new';
		wp_nonce_field( 'sme_save_status', 'sme_status_nonce' );
		echo '<select name="sme_status_value" style="width:100%">';
		foreach ( SME_Enquiry_Repository::STATUSES as $s ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $s ), selected( $current, $s, false ), esc_html( self::status_label( $s ) ) );
		}
		echo '</select><p><button class="button button-primary" type="submit">' . esc_html__( 'Update', 'smart-enquiries' ) . '</button></p>';
	}

	public static function save_status( int $id ): void {
		if ( ! isset( $_POST['sme_status_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sme_status_nonce'] ), 'sme_save_status' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		SME_Enquiry_Repository::set_status( $id, sanitize_key( $_POST['sme_status_value'] ?? '' ) );
	}

	/** Shows the number of new enquiries next to the menu item. */
	public static function menu_badge(): void {
		global $menu;
		$new = count( SME_Enquiry_Repository::all( 'new' ) );
		if ( ! $new || ! is_array( $menu ) ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( 'edit.php?post_type=' . SME_Enquiry_Repository::POST_TYPE === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . absint( $new ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}

	public static function styles(): void {
		if ( ! self::is_list_screen() ) {
			return;
		}
		echo '<style>
			.sme-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600}
			.sme-pill--new{background:#fff4e5;color:#8a4b00}.sme-pill--contacted{background:#e8f0fe;color:#1a4fa0}
			.sme-pill--booked{background:#e6f4ea;color:#1e5631}.sme-pill--closed{background:#eee;color:#555}
			.column-sme_status{width:110px}.column-sme_preferred{width:140px}
			.sme-details th{width:150px;font-weight:600}
		</style>';
	}
}
