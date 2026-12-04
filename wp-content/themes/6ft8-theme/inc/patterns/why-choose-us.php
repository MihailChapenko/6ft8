<?php
/**
 * "Why choose us" (§9.2 section 6). Not in the §8 pattern file list but
 * required by the Home page spec. Built as an FAQ accordion rather than a
 * differentiators checklist to match a reference layout's design/style —
 * reuses the same .cc-faq component faq-accordion.php defines for service
 * pages, with its own cost/timeline/estimate-focused question set so the
 * two don't duplicate content (faq-accordion.php isn't placed on the
 * homepage at all).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Why Choose Us', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-split-2col" style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:1330px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:center;overflow:hidden;">
	<div>
		<div class="cc-about-heading" data-watermark="Quality">
			<span class="cc-eyebrow" data-cc-reveal>Why 6ft8</span>
			<h2 style="font-size:clamp(1.75rem,4vw,3rem);line-height:1.2;font-weight:600;text-transform:capitalize;margin:0 0 1.5rem;" data-cc-reveal data-cc-reveal-delay="150">Why Clients Choose Us?</h2>
		</div>

		<div class="cc-faq">
			<details name="why-choose-us-faq" open>
				<summary>How much does a renovation cost?</summary>
				<div class="cc-faq__body">
					<p class="cc-faq__answer">Costs vary depending on scope, materials and site conditions. We walk the site or review your plans in person, then provide a written estimate with a clear breakdown &mdash; no vague ballpark numbers up front.</p>
				</div>
			</details>
			<details name="why-choose-us-faq">
				<summary>How long does a typical project take?</summary>
				<div class="cc-faq__body">
					<p class="cc-faq__answer">Most residential renovations run 6&ndash;12 weeks depending on scope; commercial projects vary more. You will get a realistic schedule before work starts, and we flag any changes as soon as they come up.</p>
				</div>
			</details>
			<details name="why-choose-us-faq">
				<summary>What is included in a free estimate?</summary>
				<div class="cc-faq__body">
					<p class="cc-faq__answer">A site walkthrough, a written scope of work, material allowances, and a project timeline &mdash; no surprise line items once the work begins.</p>
				</div>
			</details>
			<details name="why-choose-us-faq">
				<summary>Why do estimates vary between contractors?</summary>
				<div class="cc-faq__body">
					<p class="cc-faq__answer">Differences usually come down to material quality, crew experience, and what is actually included in the scope. We are happy to walk you through exactly what is in ours.</p>
				</div>
			</details>
		</div>
	</div>
	<div style="min-height:320px;background:linear-gradient(145deg,#2c2c2c,#101010);"></div>
</div>
<!-- /wp:html -->',
);
