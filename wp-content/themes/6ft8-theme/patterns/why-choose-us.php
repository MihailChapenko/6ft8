<?php
/**
 * "Why choose us" differentiators (§9.2 section 6). Not in the §8 pattern
 * file list but required by the Home page spec.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Why Choose Us', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-split-2col" style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:1330px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:center;">
	<div style="min-height:320px;background:linear-gradient(145deg,#2c2c2c,#101010);"></div>
	<div>
		<span class="cc-eyebrow">Why 6ft8</span>
		<h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0 0 1rem;">Why Clients Choose Us</h2>
		<p style="color:var(--wp--preset--color--body-gray);margin:0 0 1.5rem;">A licensed, insured crew that communicates clearly and shows up when we say we will.</p>
		<ul style="list-style:none;margin:0;padding:0;display:grid;gap:0.9rem;">
			<li>&#10003;&nbsp; Licensed, insured and WCB/WSIB covered</li>
			<li>&#10003;&nbsp; Written quotes with no surprise line items</li>
			<li>&#10003;&nbsp; Direct communication with your crew lead, not a call centre</li>
			<li>&#10003;&nbsp; Workmanship warranty on every completed project</li>
		</ul>
	</div>
</div>
<!-- /wp:html -->',
);
