<?php
/**
 * Removes the Blog and Careers links from the HTML sitemap page (ID 73).
 * The pages themselves still exist; they are just no longer linked.
 */
$c = get_post( 73 )->post_content;
$n = 0;
foreach ( array( '<li><a href="/blog/">Blog</a></li>', '<li><a href="/careers/">Careers</a></li>' ) as $link ) {
	if ( false !== strpos( $c, $link ) ) {
		$c = str_replace( $link, '', $c );
		++$n;
	}
}
if ( $n ) {
	wp_update_post( array( 'ID' => 73, 'post_content' => $c ) );
}
WP_CLI::success( "Sitemap: removed {$n} link(s)." );
