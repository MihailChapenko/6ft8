<?php
/**
 * Trashes the commercial/roofing sample projects and the testimonials whose
 * byline names them (restorable from Trash). Tags are kept: the archive
 * filters hide terms with no published projects, and keeping them means a
 * restored project keeps its tags.
 */
$projects     = array( 'downtown-retail-fit-out', 'northgate-office-renovation', 'westside-roof-replacement' );
$testimonials = array( 16, 58, 59 ); // M. Okafor, S. Whitfield, R. Bennett.

foreach ( $projects as $slug ) {
	$p = get_page_by_path( $slug, OBJECT, 'project' );
	if ( $p && 'trash' !== $p->post_status ) {
		wp_trash_post( $p->ID );
		WP_CLI::success( "Trashed project {$slug} (#{$p->ID})." );
	}
}
foreach ( $testimonials as $id ) {
	$t = get_post( $id );
	if ( $t && 'testimonial' === $t->post_type && 'trash' !== $t->post_status ) {
		wp_trash_post( $id );
		WP_CLI::success( "Trashed testimonial #{$id} ({$t->post_title})." );
	}
}
