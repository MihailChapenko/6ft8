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
<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1330px;margin:0 auto;">
	<div style="text-align:center;max-width:620px;margin:0 auto 3rem;">
		<span class="cc-eyebrow">What We Do</span>
		<h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0;">Services Built Around Your Project</h2>
	</div>
</div>
<!-- /wp:html -->
<!-- wp:cc/service-cards /-->',
);
