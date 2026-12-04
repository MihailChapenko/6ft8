<?php
/**
 * Rebuilds Testimonials (ID 72) and Request a Quote (ID 20) for their
 * full-width templates (templates/page-testimonials.html,
 * page-request-a-quote.html): hero banner with the page's H1, then content
 * on the 1330px container. Drops Testimonials' reference to the unregistered
 * quote-cta pattern (rendered nothing). Previous versions stay as revisions.
 */
$pages = array(
	72 => <<<'HTML'
<!-- wp:html -->
<div class="cc-cta-banner">
	<div class="cc-container">
		<span class="cc-eyebrow">Testimonials</span>
		<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;">What Our Clients Say</h1>
		<p class="cc-lead">Reviews from Calgary homeowners, straight from our Google Business Profile.</p>
	</div>
</div>
<!-- /wp:html -->

<!-- wp:group {"tagName":"section","className":"cc-section cc-section--tint","layout":{"type":"default"}} -->
<section class="wp-block-group cc-section cc-section--tint"><!-- wp:cc/testimonial-grid /--></section>
<!-- /wp:group -->
HTML,
	20 => <<<'HTML'
<!-- wp:html -->
<div class="cc-cta-banner">
	<div class="cc-container">
		<span class="cc-eyebrow">Request a Quote</span>
		<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;">Start Your Project</h1>
		<p class="cc-lead">Tell us what you have in mind &mdash; a renovation, a carpentry job or work on a heritage home &mdash; and we will get back to you to talk it through.</p>
	</div>
</div>
<!-- /wp:html -->

<!-- wp:group {"tagName":"section","className":"cc-section","layout":{"type":"default"}} -->
<section class="wp-block-group cc-section"><!-- wp:group {"className":"cc-container cc-contact-grid","layout":{"type":"default"}} -->
<div class="wp-block-group cc-container cc-contact-grid"><!-- wp:pattern {"slug":"6ft8-theme/quote-form"} /-->

<!-- wp:pattern {"slug":"6ft8-theme/contact-info"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
HTML,
);

foreach ( $pages as $id => $content ) {
	wp_update_post( array( 'ID' => $id, 'post_content' => $content ) );
	WP_CLI::success( "Page {$id} rebuilt." );
}
