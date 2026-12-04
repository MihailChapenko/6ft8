<?php
/**
 * Contact form (§9.10). §9.10's own bullet list doesn't mention a consent
 * checkbox, but §19 requires one on every form, so it's included here too.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'      => __( 'Contact Form', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-form-section">
	<div class="cc-form-wrap" data-cc-form-type="contact" data-cc-endpoint="' . esc_url( rest_url( 'cc/v1/leads' ) ) . '">
		<div class="cc-form-intro">
			<span class="cc-eyebrow">Send a Message</span>
			<h2>How Can We Help?</h2>
			<p>Tell us a little about your project or question. Photos of the area, or inspiration photos of the look you are after, really help &mdash; you can mention them here and we will follow up.</p>
		</div>
		<form class="cc-form" novalidate>
			<input type="hidden" name="leadType" value="contact" />
			<input type="hidden" name="pageUrl" class="cc-form__page-url" value="" />

			<div class="cc-field cc-honeypot" aria-hidden="true">
				<label for="cc_contact_company">Company</label>
				<input type="text" id="cc_contact_company" name="honeypot" tabindex="-1" autocomplete="off" />
			</div>

			<div class="cc-field">
				<label for="cc_contact_name">Full name <span class="cc-required">*</span></label>
				<input type="text" id="cc_contact_name" name="fullName" required maxlength="120" />
				<p class="cc-field__error" data-field="fullName"></p>
			</div>

			<div class="cc-field-row">
				<div class="cc-field">
					<label for="cc_contact_email">Email <span class="cc-required">*</span></label>
					<input type="email" id="cc_contact_email" name="email" required maxlength="255" />
					<p class="cc-field__error" data-field="email"></p>
				</div>
				<div class="cc-field">
					<label for="cc_contact_phone">Phone <span class="cc-required">*</span></label>
					<input type="tel" id="cc_contact_phone" name="phone" required maxlength="20" />
					<p class="cc-field__error" data-field="phone"></p>
				</div>
			</div>

			<div class="cc-field">
				<label for="cc_contact_subject">Subject</label>
				<input type="text" id="cc_contact_subject" name="subject" maxlength="200" />
			</div>

			<div class="cc-field">
				<label for="cc_contact_message">Message <span class="cc-required">*</span></label>
				<textarea id="cc_contact_message" name="message" required minlength="10" maxlength="2000" rows="5"></textarea>
				<p class="cc-field__error" data-field="message"></p>
			</div>

			<div class="cc-field cc-field--checkbox">
				<label>
					<input type="checkbox" name="consent" value="1" required />
					I consent to be contacted about this message. See our <a href="/privacy-policy/">Privacy Policy</a>. <span class="cc-required">*</span>
				</label>
				<p class="cc-field__error" data-field="consent"></p>
			</div>

			<p class="cc-form__banner" role="alert" hidden></p>

			<button type="submit" class="cc-header__cta cc-header__cta--accent" style="border:none;cursor:pointer;">
				Send Message
			</button>
		</form>

		<div class="cc-form__success" hidden></div>
	</div>
</div>
<!-- /wp:html -->',
);
