<?php
/**
 * Homepage "About" teaser — image collage + tabbed Approach/Experience/
 * Guarantee content. Not in the original §8 pattern file list; added to
 * match a reference layout's design/style/interaction, with 6ft8's own
 * copy and imagery treatment (see Non-Obvious Design Rules for why the
 * visual panels are CSS gradients rather than stock photography).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'About Intro', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div id="about" class="cc-split-2col" style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem);max-width:1330px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:center;overflow:hidden;">
	<div style="position:relative;min-height:420px;">
		<div style="position:absolute;top:0;left:0;width:72%;height:78%;background:linear-gradient(145deg,#f3f3f1,#e3e3e0);"></div>
		<div style="position:absolute;bottom:0;right:0;width:72%;height:82%;background:linear-gradient(145deg,#2c2c2c,#101010);"></div>
	</div>
	<div class="cc-about-heading" data-watermark="Trust">
		<span class="cc-eyebrow" data-cc-reveal>Who We Are</span>
		<h2 style="font-size:clamp(1.75rem,4vw,3rem);line-height:1.2;font-weight:600;text-transform:capitalize;margin:0 0 1.5rem;" data-cc-reveal data-cc-reveal-delay="150">Quality You Can See, Service You Can Trust.</h2>

		<div class="cc-tabs" data-cc-tabs>
			<div class="cc-tabs__nav">
				<button type="button" class="cc-tabs__btn is-active" data-tab="approach">Approach</button>
				<button type="button" class="cc-tabs__btn" data-tab="experience">Experience</button>
				<button type="button" class="cc-tabs__btn" data-tab="guarantee">Guarantee</button>
			</div>
			<div class="cc-tabs__panel is-active" data-tab-panel="approach">
				<p style="color:var(--wp--preset--color--body-gray);margin:0 0 1.5rem;">We treat every job like it&rsquo;s our own home &mdash; clear communication, honest pricing, and a crew that shows up when we say we will.</p>
			</div>
			<div class="cc-tabs__panel" data-tab-panel="experience">
				<p style="color:var(--wp--preset--color--body-gray);margin:0 0 1.5rem;">From door replacements and custom carpentry to full renovations and heritage restoration, we take on small to medium projects across Calgary and area.</p>
			</div>
			<div class="cc-tabs__panel" data-tab-panel="guarantee">
				<p style="color:var(--wp--preset--color--body-gray);margin:0 0 1.5rem;">Every project comes with a written workmanship warranty, and we stand behind the work long after the final walkthrough.</p>
			</div>
		</div>

		<div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem 2rem;margin:0 0 2rem;">
			<p style="margin:0;color:var(--wp--preset--color--charcoal);font-weight:600;">&#9642;&nbsp; Licensed &amp; Insured</p>
			<p style="margin:0;color:var(--wp--preset--color--charcoal);font-weight:600;">&#9642;&nbsp; Transparent Pricing</p>
			<p style="margin:0;color:var(--wp--preset--color--charcoal);font-weight:600;">&#9642;&nbsp; On-Time Scheduling</p>
			<p style="margin:0;color:var(--wp--preset--color--charcoal);font-weight:600;">&#9642;&nbsp; Clean, Respectful Job Sites</p>
		</div>

		<a class="cc-header__cta" style="background:var(--wp--preset--color--charcoal);color:#fff !important;" href="/about/">Learn More</a>
	</div>
</div>
<!-- /wp:html -->',
);
