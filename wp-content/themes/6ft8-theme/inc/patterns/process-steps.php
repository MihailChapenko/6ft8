<?php
/**
 * 4-step process (§9.2 section 7). Not in the §8 pattern file list but
 * required by the Home page spec, so added here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Process Steps', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-process-section cc-dark-section">
<div style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:1330px;margin:0 auto;overflow:hidden;">
	<div class="cc-process-intro">
		<span class="cc-eyebrow" data-cc-reveal>How It Works</span>
		<h2 style="font-size:clamp(1.75rem,4vw,3rem);line-height:1.2;font-weight:600;text-transform:capitalize;margin:0;" data-cc-reveal data-cc-reveal-delay="150">A Straightforward Process</h2>
	</div>

	<div class="cc-process">
		<div class="cc-process__step">
			<span class="cc-process__icon">' . cc_theme_icon( 'headset' ) . '</span>
			<div class="cc-process__title-row">
				<span class="cc-process__index" data-index="01" aria-hidden="true"></span>
				<h3>Consultation</h3>
			</div>
			<p>We walk the site or review your plans and talk through scope, budget range and timeline.</p>
		</div>
		<div class="cc-process__step">
			<span class="cc-process__icon">' . cc_theme_icon( 'document' ) . '</span>
			<div class="cc-process__title-row">
				<span class="cc-process__index" data-index="02" aria-hidden="true"></span>
				<h3>Detailed Proposal</h3>
			</div>
			<p>You get a written quote with scope, materials and schedule &mdash; no surprise line items.</p>
		</div>
		<div class="cc-process__step">
			<span class="cc-process__icon">' . cc_theme_icon( 'gear' ) . '</span>
			<div class="cc-process__title-row">
				<span class="cc-process__index" data-index="03" aria-hidden="true"></span>
				<h3>Build</h3>
			</div>
			<p>Our crew manages the work with regular updates so you always know what stage you are at.</p>
		</div>
		<div class="cc-process__step">
			<span class="cc-process__icon">' . cc_theme_icon( 'search' ) . '</span>
			<div class="cc-process__title-row">
				<span class="cc-process__index" data-index="04" aria-hidden="true"></span>
				<h3>Final Inspection</h3>
			</div>
			<p>A walkthrough before handover confirms everything meets code and your expectations.</p>
		</div>
	</div>
</div>
</div>
<!-- /wp:html -->',
);
