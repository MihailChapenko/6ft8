<?php
/**
 * Service area map + city list (§9.2 section 9). A real Google Maps embed
 * needs an API key that doesn't exist yet (§6.4/§23.9) — placeholder visual
 * until that's configured.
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
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">[City 1]</span>
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">[City 2]</span>
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">[City 3]</span>
			<span style="border:1px solid var(--wp--preset--color--border);padding:0.4rem 0.9rem;font-size:0.9rem;">[City 4]</span>
		</div>
	</div>
	<div style="min-height:320px;background:repeating-linear-gradient(45deg,#e3e3e0,#e3e3e0 10px,#ededeb 10px,#ededeb 20px);display:flex;align-items:center;justify-content:center;color:var(--wp--preset--color--body-gray);font-size:0.85rem;">
		[Google Maps embed &mdash; pending API key, §6.4]
	</div>
</div>
<!-- /wp:html -->',
);
