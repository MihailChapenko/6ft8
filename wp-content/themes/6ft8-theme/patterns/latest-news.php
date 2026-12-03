<?php
/**
 * Latest news (§9.2 section 10). Posts render live via cc/latest-posts
 * (inc/dynamic-blocks.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Latest News', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1330px;margin:0 auto;text-align:center;">
	<span class="cc-eyebrow">News</span>
	<h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0;">Latest From The Blog</h2>
</div>
<!-- /wp:html -->
<!-- wp:cc/latest-posts /-->',
);
