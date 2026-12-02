<?php
/**
 * Final CTA banner (§9.2 section 11), distinct from the global footer
 * (parts/footer.html) so the same banner can be reused on other templates.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Quote CTA', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-cta-banner" style="text-align:center;">
	<h2 style="color:#fff;font-size:clamp(1.75rem,4vw,2.75rem);margin:0 0 1.5rem;">Let\'s Build Something Great Together</h2>
	<div style="display:flex;gap:1rem;flex-wrap:wrap;justify-content:center;">
		<a class="cc-header__cta" style="background:var(--wp--preset--color--accent);color:#fff !important;" href="/request-a-quote/">Request a Quote</a>
		<a class="cc-header__cta" style="background:transparent;border:1px solid rgba(255,255,255,0.3);color:#fff !important;" href="/contact/">Contact Us</a>
	</div>
</div>
<!-- /wp:html -->',
);
