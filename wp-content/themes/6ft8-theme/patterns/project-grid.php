<?php
/**
 * Featured projects (§9.2 section 5). Cards render live from the `project`
 * CPT via cc/project-cards (inc/dynamic-blocks.php). The reference screenshots
 * used a sliding carousel here; this ships as a static responsive grid for
 * the MVP and can be upgraded to a slider later without changing the markup
 * contract (it's a standalone block either way).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Project Grid', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-dark-section" style="background:var(--wp--preset--color--charcoal-darker);padding-top:clamp(3rem,6vw,5rem);overflow:hidden;">
	<div style="padding:0 clamp(1.25rem,4vw,3rem);max-width:1330px;margin:0 auto 2.5rem;display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem;">
		<div>
			<span class="cc-eyebrow" data-cc-reveal>Our Work</span>
			<h2 style="color:#fff;font-size:clamp(1.75rem,4vw,2.5rem);margin:0;" data-cc-reveal data-cc-reveal-delay="150">Recent Projects</h2>
		</div>
		<a class="cc-learn-more" style="color:#fff;" href="/projects/">View All Projects &rarr;</a>
	</div>
</div>
<!-- /wp:html -->
<!-- wp:cc/project-cards /-->
<!-- wp:html -->
<div style="background:var(--wp--preset--color--charcoal-darker);height:clamp(3rem,6vw,5rem);"></div>
<!-- /wp:html -->',
);
