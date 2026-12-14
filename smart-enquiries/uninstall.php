<?php
/**
 * Removes the plugin's settings and all stored enquiries when the plugin is deleted.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'sme_settings' );

$sme_ids = get_posts(
	array(
		'post_type'   => 'sme_enquiry',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $sme_ids as $sme_id ) {
	wp_delete_post( $sme_id, true );
}
