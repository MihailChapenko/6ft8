<?php
/**
 * Rebuilds the About page (ID 71) for templates/page-about.html: full-width
 * sections with the site's 1330px container. Same facts as before (old
 * website + earlier About copy), restructured: hero, story + at-a-glance
 * panel, values cards, credentials checklist. Drops the reference to the
 * unregistered 6ft8-theme/quote-cta pattern (rendered nothing; the footer
 * already carries the quote CTA).
 */
$content = <<<'HTML'
<!-- wp:html -->
<div class="cc-cta-banner">
	<div class="cc-container">
		<span class="cc-eyebrow">About Us</span>
		<h1 style="color:#fff;font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;">Our Story</h1>
		<p class="cc-lead">Carpentry, renovations and heritage restoration across Calgary since 2018.</p>
	</div>
</div>
<!-- /wp:html -->

<!-- wp:html -->
<section class="cc-section">
	<div class="cc-container cc-about-split">
		<div>
			<div class="cc-about-heading" data-watermark="Since 2018">
				<span class="cc-eyebrow" data-cc-reveal>Who We Are</span>
				<h2 data-cc-reveal data-cc-reveal-delay="150">A Contractor Who Tells You the Truth</h2>
			</div>
			<p>Established in 2018 and based in Scenic Acres, NW Calgary, 6ft8 Construction is a general contractor handling renovations, carpentry and heritage restoration across the city and surrounding communities.</p>
			<p>We started this business on a simple idea: clients deserve a contractor who communicates clearly, shows up when they say they will, and tells them the truth about cost and schedule &mdash; even when the truth is &ldquo;this is going to take longer than you hoped.&rdquo;</p>
			<p>Every project runs through one accountable project lead, from the first site visit through the final walkthrough. We don&rsquo;t hand you off between a sales estimator, a different site supervisor, and a different closer. The person who scoped your project is reachable throughout it.</p>
		</div>
		<aside class="cc-facts" aria-labelledby="cc-facts-title">
			<h3 id="cc-facts-title">At a Glance</h3>
			<dl>
				<div><dt>Established</dt><dd>2018</dd></div>
				<div><dt>Based in</dt><dd>Scenic Acres, NW Calgary</dd></div>
				<div><dt>Focus</dt><dd>Carpentry, renovations &amp; heritage restoration</dd></div>
				<div><dt>Project size</dt><dd>Small to medium</dd></div>
				<div><dt>Your contact</dt><dd>One project lead, start to finish</dd></div>
			</dl>
			<a class="cc-header__cta cc-header__cta--accent" href="/request-a-quote/">Request a Quote</a>
		</aside>
	</div>
</section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="cc-section cc-section--tint">
	<div class="cc-container">
		<div class="cc-section__intro cc-about-heading cc-about-heading--center" data-watermark="Values">
			<span class="cc-eyebrow" data-cc-reveal>What We Value</span>
			<h2 data-cc-reveal data-cc-reveal-delay="150">How We Work With You</h2>
		</div>
		<div class="cc-values-grid">
			<div class="cc-card">
				<div class="cc-card__icon" aria-hidden="true">01</div>
				<h3>Honest Scheduling</h3>
				<p>We&rsquo;d rather tell you a realistic ten weeks upfront than an optimistic six weeks that becomes twelve.</p>
			</div>
			<div class="cc-card">
				<div class="cc-card__icon" aria-hidden="true">02</div>
				<h3>No Surprises at Invoicing</h3>
				<p>If something changes the cost mid-project, you hear about it when it happens, not when the final bill arrives.</p>
			</div>
			<div class="cc-card">
				<div class="cc-card__icon" aria-hidden="true">03</div>
				<h3>We Stop and Ask</h3>
				<p>When we find something unexpected behind a wall, we show you before covering it back up.</p>
			</div>
		</div>
	</div>
</section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="cc-section">
	<div class="cc-container cc-about-split">
		<div>
			<div class="cc-about-heading" data-watermark="Trust">
				<span class="cc-eyebrow" data-cc-reveal>Credentials</span>
				<h2 data-cc-reveal data-cc-reveal-delay="150">Licensed, Insured &amp; Certified</h2>
			</div>
			<p>Hiring a contractor means trusting them with your home. These are the credentials behind our work.</p>
			<p>A copy of any licence or insurance certificate is available on request &mdash; just ask and we&rsquo;re glad to provide it.</p>
			<a class="cc-learn-more" href="/contact/">Contact Us &rarr;</a>
		</div>
		<ul class="cc-checklist">
			<li>Provincially licensed and bonded as a Prepaid Contractor (Alberta)</li>
			<li>Registered business with the City of Calgary</li>
			<li>Current and in good standing with WCB Alberta</li>
			<li>$2 million liability insurance</li>
			<li>Schluter Products &mdash; Level 2 certified</li>
		</ul>
	</div>
</section>
<!-- /wp:html -->
HTML;

wp_update_post( array( 'ID' => 71, 'post_content' => $content ) );
WP_CLI::success( 'About page rebuilt (previous version kept as a revision).' );
