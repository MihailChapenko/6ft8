<?php
$post = get_post( 71 );
$c    = $post->post_content;

$old_cert = '<p>6ft8 Construction maintains the business licence, liability insurance, and WCB/WSIB (or provincial equivalent) clearance required to operate as a general contractor in Alberta. Specific licence and certification numbers are available on request — <a href="/contact/">contact us</a> and we\'re glad to provide them.</p>';
$new_cert = '<ul>
<li>Provincially licensed and bonded as a Prepaid Contractor (Alberta)</li>
<li>Registered business with the City of Calgary</li>
<li>Current and in good standing with WCB Alberta</li>
<li>$2 million liability insurance</li>
<li>Schluter Products &mdash; Level 2 certified</li>
</ul>
<p>A copy of any licence or insurance certificate is available on request &mdash; <a href="/contact/">contact us</a> and we\'re glad to provide it.</p>';

$old_story = '<p>6ft8 Construction is a Calgary-based general contractor handling';
$new_story = '<p>Established in 2018 and based in Scenic Acres, NW Calgary, 6ft8 Construction is a general contractor handling';

foreach ( array( array( $old_cert, $new_cert ), array( $old_story, $new_story ) ) as $pair ) {
	if ( 1 !== substr_count( $c, $pair[0] ) ) {
		WP_CLI::error( 'Anchor not found exactly once: ' . substr( $pair[0], 0, 60 ) );
	}
	$c = str_replace( $pair[0], $pair[1], $c );
}
$r = wp_update_post( array( 'ID' => 71, 'post_content' => $c ), true );
if ( is_wp_error( $r ) ) {
	WP_CLI::error( $r->get_error_message() );
}
WP_CLI::success( 'About page updated (revision saved).' );
