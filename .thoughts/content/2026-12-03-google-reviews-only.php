<?php
/**
 * Switches testimonials to live Google reviews (CC_Google_Reviews):
 * - stores the Google Business Profile Place ID (found via Places Text Search
 *   for "6FT8 Construction, Calgary" — 36 Scenic Rd NW)
 * - hides the review posted by the site's developer (not a client)
 * - trashes every testimonial post (2 published samples + 4 empty Google
 *   drafts), so DB testimonials no longer render on service/project pages
 *   either. Restorable from Trash.
 */
update_option( 'cc_core_google_place_id', 'ChIJGygjicJpcVMRWlaeAfbu4AQ', false );
update_option( 'cc_core_google_reviews_exclude', array( 'Michael Chapenko' ), false );
delete_transient( 'cc_google_reviews' );
WP_CLI::success( 'Place ID and exclude list set.' );

foreach ( get_posts( array( 'post_type' => 'testimonial', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1 ) ) as $t ) {
	wp_trash_post( $t->ID );
	WP_CLI::success( "Trashed testimonial #{$t->ID} ({$t->post_title}, {$t->post_status})." );
}
