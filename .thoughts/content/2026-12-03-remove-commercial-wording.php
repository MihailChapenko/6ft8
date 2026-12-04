<?php
/**
 * Removes "commercial" positioning from DB-stored page copy and the homepage
 * SEO description (the contractor focuses on carpentry, renovations and
 * heritage restoration).
 */
$replacements = array(
	71 => array( 'general contractor handling residential renovations, additions, and commercial tenant improvements across the city', 'general contractor handling renovations, carpentry and heritage restoration across the city' ),
	72 => array( 'Feedback from clients across our residential and commercial projects.', 'Feedback from our clients.' ),
);
foreach ( $replacements as $id => $pair ) {
	$c = get_post( $id )->post_content;
	if ( 1 === substr_count( $c, $pair[0] ) ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => str_replace( $pair[0], $pair[1], $c ) ) );
		WP_CLI::success( "Post {$id} updated." );
	} else {
		WP_CLI::warning( "Post {$id}: phrase not found exactly once (already updated?)." );
	}
}

$desc = '6ft8 Construction is a Calgary contractor specializing in renovations, carpentry and heritage restoration. Request a free quote today.';
update_post_meta( 74, 'rank_math_description', $desc );
$titles = get_option( 'rank-math-options-titles' );
if ( is_array( $titles ) ) {
	$titles['homepage_description'] = $desc;
	update_option( 'rank-math-options-titles', $titles );
}
WP_CLI::success( 'Homepage SEO description updated.' );
