<?php
/**
 * Full-width map band for the Contact page (§9.10), built from the company
 * address via cc_get_maps_embed_url() (inc/dynamic-blocks.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Contact Map', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-contact-map">
	<iframe src="' . esc_url( cc_get_maps_embed_url() ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr__( 'Map showing 6ft8 Construction\'s location', '6ft8-theme' ) . '"></iframe>
</div>
<!-- /wp:html -->',
);
