<?php
/**
 * Services grid (§9.2 section 4). Cards are rendered live from the `service`
 * CPT via cc/service-cards (inc/dynamic-blocks.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Services Grid', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1330px;margin:0 auto;overflow:hidden;">
	<div class="cc-about-heading cc-about-heading--center" data-watermark="Project" style="text-align:center;max-width:620px;margin:0 auto 3rem;">
		<span class="cc-eyebrow" data-cc-reveal>What We Do</span>
		<h2 style="font-size:clamp(1.75rem,4vw,3rem);line-height:1.2;font-weight:600;text-transform:capitalize;margin:0;" data-cc-reveal data-cc-reveal-delay="150">Services Built Around Your Project</h2>
	</div>
</div>
<!-- /wp:html -->
<!-- wp:cc/service-cards /-->',
);
