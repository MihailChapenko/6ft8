<?php
/**
 * Removes the About page team section, trashes the Commercial Construction
 * and Roofing services (recoverable from Trash), and rebuilds the HTML
 * sitemap's services list from the services that remain published.
 */

// 1. About page: drop the "Our Team" heading block and the team grid block.
$about = get_post( 71 );
$c     = $about->post_content;
$team  = '<!-- wp:html --><div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1280px;margin:0 auto;text-align:center;"><span class="cc-eyebrow">Our Team</span><h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0 0 0.5rem;">The People Behind the Work</h2></div><!-- /wp:html -->' . "\n\n" . '<!-- wp:cc/team-grid /-->' . "\n\n";
if ( false !== strpos( $c, $team ) ) {
	$c = str_replace( $team, '', $c );
	wp_update_post( array( 'ID' => 71, 'post_content' => $c ) );
	WP_CLI::success( 'About: team section removed.' );
} elseif ( false === strpos( $c, 'cc/team-grid' ) ) {
	WP_CLI::log( 'About: team section already gone.' );
} else {
	WP_CLI::error( 'About: team block markup not found exactly as expected.' );
}

// 2. Trash the two services (wp_trash_post keeps them restorable).
foreach ( array( 'commercial-construction', 'roofing-service' ) as $slug ) {
	$p = get_page_by_path( $slug, OBJECT, 'service' );
	if ( $p && 'trash' !== $p->post_status ) {
		wp_trash_post( $p->ID );
		WP_CLI::success( "Trashed service {$slug} (#{$p->ID})." );
	}
}

// 3. Sitemap page: rebuild the services <ul> from published services.
$sitemap = get_post( 73 );
$s       = $sitemap->post_content;
if ( preg_match( '#<!-- wp:list --><ul>(?:(?!</ul>).)*?/services/[^"]+/">.*?</ul><!-- /wp:list -->#s', $s, $m ) ) {
	$items = '';
	foreach ( get_posts( array( 'post_type' => 'service', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $svc ) {
		$items .= '<li><a href="' . esc_url( get_permalink( $svc ) ) . '">' . esc_html( get_the_title( $svc ) ) . '</a></li>';
	}
	$s = str_replace( $m[0], '<!-- wp:list --><ul>' . $items . '</ul><!-- /wp:list -->', $s );
	wp_update_post( array( 'ID' => 73, 'post_content' => $s ) );
	WP_CLI::success( 'Sitemap: services list rebuilt.' );
} else {
	WP_CLI::warning( 'Sitemap: services list not found.' );
}
