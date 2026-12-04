<?php
/**
 * Contact page info block (§9.10): phone, email, address, hours, map, and
 * links to Google Business Profile and social media. §9.10's own page spec
 * is just the form + this info — the /contact/ page previously only had
 * the form pattern, missing this block entirely.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$phone   = cc_get_company_phone();
$email   = cc_get_company_email();
$address = cc_get_company_address();

return array(
	'title'      => __( 'Contact Info', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-split-2col" style="padding:clamp(3rem,6vw,5rem) clamp(1.25rem,4vw,3rem) 0;max-width:1330px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:start;">
	<div>
		<span class="cc-eyebrow">Get In Touch</span>
		<h2 style="font-size:clamp(2rem,4vw,3rem);margin:0 0 1rem;">Contact Us</h2>
		<p style="margin:0 0 1.75rem;">We are happy to hear from you by message, phone or email. Photos of the area you want worked on &mdash; or inspiration photos of the finished look you are after &mdash; really help us give you a useful first answer.</p>

		<h3 style="margin:0 0 0.4rem;">Phone</h3>
		<p style="margin:0 0 1.25rem;"><a href="' . esc_attr( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></p>

		<h3 style="margin:0 0 0.4rem;">Email</h3>
		<p style="margin:0 0 1.25rem;"><a href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></p>

		<h3 style="margin:0 0 0.4rem;">Address</h3>
		<p style="margin:0 0 1.25rem;">' . nl2br( esc_html( $address ) ) . '</p>

		<h3 style="margin:0 0 0.4rem;">Hours</h3>
		<p style="margin:0 0 1.25rem;">Monday&ndash;Friday: 8:00am&ndash;5:00pm<br />Saturday&ndash;Sunday: Closed</p>

		<div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:1.5rem;">
			<a class="cc-learn-more" href="' . esc_url( 'https://maps.app.goo.gl/NAwMSs7Vw2RndriQ7' ) . '">Google Business Profile &rarr;</a>
		</div>
		<div style="display:flex;gap:0.75rem;margin-top:1rem;">
			<a href="[facebook-url]" style="width:2.25rem;height:2.25rem;border-radius:50%;background:var(--wp--preset--color--charcoal);color:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;"><span aria-hidden="true">f</span><span class="screen-reader-text">Facebook</span></a>
			<a href="[instagram-url]" style="width:2.25rem;height:2.25rem;border-radius:50%;background:var(--wp--preset--color--charcoal);color:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;"><span aria-hidden="true">ig</span><span class="screen-reader-text">Instagram</span></a>
			<a href="[linkedin-url]" style="width:2.25rem;height:2.25rem;border-radius:50%;background:var(--wp--preset--color--charcoal);color:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;"><span aria-hidden="true">in</span><span class="screen-reader-text">LinkedIn</span></a>
		</div>
	</div>
	<div style="min-height:320px;">
		<iframe src="' . esc_url( cc_get_maps_embed_url() ) . '" style="border:0;width:100%;height:320px;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr__( 'Map to our office', '6ft8-theme' ) . '"></iframe>
	</div>
</div>
<!-- /wp:html -->',
);
