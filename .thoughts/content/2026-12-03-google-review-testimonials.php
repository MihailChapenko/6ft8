<?php
/**
 * Creates DRAFT testimonial records for the 4 customer reviews on 6ft8's
 * Google Business Profile (all 5 stars). Review text is NOT copied: staff
 * paste each review in (with the reviewer's permission, §11.5), tick
 * "permission granted" and publish. Idempotent by title.
 */
$reviewers = array( 'Kitty van Dijk', 'Luc van Dijk', 'Dovile Bern', 'Christian Calvelo' );
foreach ( $reviewers as $name ) {
	$existing = get_posts( array( 'post_type' => 'testimonial', 'title' => $name, 'post_status' => 'any', 'numberposts' => 1 ) );
	if ( $existing ) {
		WP_CLI::log( "Skip {$name} (exists)" );
		continue;
	}
	$id = wp_insert_post( array( 'post_type' => 'testimonial', 'post_status' => 'draft', 'post_title' => $name, 'post_content' => '' ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, 'cc_rating', 5 );
	update_post_meta( $id, 'cc_client_role_project', 'Google review' );
	update_post_meta( $id, 'cc_permission_granted', false );
	WP_CLI::success( "Draft testimonial #{$id}: {$name}" );
}
