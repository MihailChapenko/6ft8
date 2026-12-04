<?php
/**
 * General homepage FAQ. The per-service FAQ repeater (§9.3, §14.3) feeds the
 * single-service template separately once ACF fields are registered — this
 * is a smaller, company-level FAQ for the homepage only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'FAQ Accordion', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:720px;margin:0 auto;">
	<span class="cc-eyebrow">Questions</span>
	<h2 style="font-size:clamp(1.75rem,4vw,2.5rem);margin:0 0 1.5rem;">Frequently Asked Questions</h2>

	<div class="cc-faq">
		<details name="faq-accordion" open>
			<summary>How much does a project cost?</summary>
			<div class="cc-faq__body">
				<p class="cc-faq__answer">Every project is different, so we do not quote a price before seeing the site or plans. After a short consultation we provide a written estimate with a clear scope and timeline.</p>
			</div>
		</details>
		<details name="faq-accordion">
			<summary>How long does a typical renovation take?</summary>
			<div class="cc-faq__body">
				<p class="cc-faq__answer">Most residential renovations run 6-12 weeks depending on scope. We give you a schedule up front and flag any changes as soon as they come up.</p>
			</div>
		</details>
		<details name="faq-accordion">
			<summary>Are you licensed and insured?</summary>
			<div class="cc-faq__body">
				<p class="cc-faq__answer">Yes &mdash; we are provincially licensed and bonded as a Prepaid Contractor in Alberta, registered with the City of Calgary, current with WCB Alberta, and carry $2 million in liability insurance. A copy of any licence or insurance certificate is available on request.</p>
			</div>
		</details>
		<details name="faq-accordion">
			<summary>Do you handle permits?</summary>
			<div class="cc-faq__body">
				<p class="cc-faq__answer">Yes, we manage the permitting process for projects that require it as part of the proposal.</p>
			</div>
		</details>
	</div>
</div>
<!-- /wp:html -->',
);
