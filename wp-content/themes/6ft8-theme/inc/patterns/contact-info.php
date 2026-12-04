<?php
/**
 * Contact page details panel (§9.10): phone, email, address, hours and the
 * Google Business Profile link, shown beside the contact form. Company
 * details come from cc_core_company_info (inc/dynamic-blocks.php helpers).
 * The map is its own pattern (contact-map.php) so it can run full width.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$phone   = cc_get_company_phone();
$email   = cc_get_company_email();
$address = cc_get_company_address();

$cc_icon = static function ( string $paths ): string {
	return '<span class="cc-contact-panel__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg></span>';
};

return array(
	'title'      => __( 'Contact Info', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<aside class="cc-contact-panel cc-dark-section" aria-labelledby="cc-contact-panel-title">
	<span class="cc-eyebrow">Contact Details</span>
	<h2 id="cc-contact-panel-title">Talk to Us Directly</h2>
	<ul class="cc-contact-panel__list">
		<li>' . $cc_icon( '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>' ) . '
			<div><span class="cc-contact-panel__label">Phone</span><a href="' . esc_attr( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></div></li>
		<li>' . $cc_icon( '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>' ) . '
			<div><span class="cc-contact-panel__label">Email</span><a href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></div></li>
		<li>' . $cc_icon( '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>' ) . '
			<div><span class="cc-contact-panel__label">Address</span><span>' . nl2br( esc_html( $address ) ) . '</span></div></li>
		<li>' . $cc_icon( '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>' ) . '
			<div><span class="cc-contact-panel__label">Hours</span><span>Monday&ndash;Friday: 7:00am&ndash;7:00pm<br />Saturday: 9:00am&ndash;5:00pm<br />Sunday: Closed</span></div></li>
	</ul>
	<a class="cc-learn-more" href="' . esc_url( 'https://maps.app.goo.gl/NAwMSs7Vw2RndriQ7' ) . '">Google Business Profile &rarr;</a>
</aside>
<!-- /wp:html -->',
);
