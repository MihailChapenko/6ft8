<?php
/**
 * Service area map + city list (§9.2 section 9). cc_get_maps_embed_url()
 * (inc/dynamic-blocks.php) uses the official Maps Embed API now that a key
 * is configured (§6.4). The city list matches the project_city taxonomy
 * terms actually used by seeded project content.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Service Area', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-split-2col" style="background:var(--wp--preset--color--off-white);padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:center;">
	<div>
		<span class="cc-eyebrow">Service Area</span>
		<h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0 0 1rem;">Where We Work</h2>
		<p style="color:var(--wp--preset--color--body-gray);margin:0 0 1.5rem;">We take on residential and commercial projects throughout the following areas:</p>
		<div style="display:flex;flex-wrap:wrap;gap:0.6rem;">
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">Calgary</span>
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">Airdrie</span>
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">Cochrane</span>
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">Okotoks</span>
		</div>
	</div>
	<div style="min-height:320px;">
		<iframe src="' . esc_url( cc_get_maps_embed_url() ) . '" style="border:0;width:100%;height:320px;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr__( 'Map of our service area', '6ft8-theme' ) . '"></iframe>
	</div>
</div>
<!-- /wp:html -->',
);
