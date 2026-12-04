<?php
/**
 * Home hero (§9.2 section 2).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Hero', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-hero is-split">
	<div class="cc-hero__panel">
		<span class="cc-eyebrow">General Contractor</span>
		<h1 class="cc-hero__title">Built Right.<br />On Time. <span class="is-outline">On Budget.</span></h1>
		<p>Renovations, carpentry and heritage restoration for clients who want a contractor that shows up, communicates clearly, and stands behind the work.</p>
		<div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:1.5rem;">
			<a class="cc-header__cta cc-header__cta--accent" href="/request-a-quote/">Request a Quote</a>
			<a class="cc-header__cta" style="background:transparent;border:1px solid rgba(255,255,255,0.4);color:#fff !important;" href="/projects/">View Projects</a>
		</div>
		<div class="cc-hero__meta">
			Carpentry, Renovations &amp; Restoration<br />
			Serving Calgary and Area &middot; Licensed &amp; Insured
		</div>
		<a class="cc-scroll-indicator" href="#about" aria-label="Scroll to main content">
			<span class="cc-scroll-indicator__icon" aria-hidden="true"><span class="cc-scroll-indicator__dot"></span></span>
			<span class="cc-scroll-indicator__label" aria-hidden="true">Scroll</span>
		</a>
	</div>
	<div class="cc-hero__visual" role="img" aria-label="6ft8 Construction project site"></div>
</div>
<!-- /wp:html -->',
);
