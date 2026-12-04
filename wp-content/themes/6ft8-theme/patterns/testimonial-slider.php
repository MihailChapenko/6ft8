<?php
/**
 * Testimonial (§9.2 section 8 / §9.6). Renders one live testimonial via
 * cc/testimonial (inc/dynamic-blocks.php). "Slider" in the reference design
 * is a single rotating quote for the MVP, not JS carousel — same note as
 * project-grid.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Testimonial', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1330px;margin:0 auto;text-align:center;">
	<span class="cc-eyebrow" data-cc-reveal>What Clients Say</span>
	<h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0;" data-cc-reveal data-cc-reveal-delay="150">Trusted By Homeowners &amp; Businesses</h2>
</div>
<!-- /wp:html -->
<!-- wp:cc/testimonial /-->',
);
