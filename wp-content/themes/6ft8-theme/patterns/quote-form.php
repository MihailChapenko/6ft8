<?php
/**
 * Request a Quote form (§9.9). Submits to POST /wp-json/cc/v1/leads via
 * assets/js/forms.js. The service <select> is built here directly — this
 * pattern file is a full PHP file re-executed by register_block_pattern()
 * on every request (not baked into the page's saved content, since
 * <!-- wp:pattern --> resolves the current registered content at render
 * time), so querying `service` posts here is safe and always fresh.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$services = get_posts(
	array(
		'post_type'      => 'service',
		'posts_per_page' => -1,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)
);

$service_options = '';
foreach ( $services as $service ) {
	$service_options .= sprintf( '<option value="%d">%s</option>', (int) $service->ID, esc_html( get_the_title( $service ) ) );
}

return array(
	'title'      => __( 'Quote Form', '6ft8-theme' ),
	'categories' => array( '6ft8' ),
	'content'    => '<!-- wp:html -->
<div class="cc-form-section">
	<div class="cc-form-wrap" data-cc-form-type="quote" data-cc-endpoint="' . esc_url( rest_url( 'cc/v1/leads' ) ) . '">
		<form class="cc-form" novalidate>
			<input type="hidden" name="leadType" value="quote" />
			<input type="hidden" name="pageUrl" class="cc-form__page-url" value="" />
			<input type="hidden" name="utm_source" class="cc-form__utm-source" value="" />
			<input type="hidden" name="utm_medium" class="cc-form__utm-medium" value="" />
			<input type="hidden" name="utm_campaign" class="cc-form__utm-campaign" value="" />

			<div class="cc-field cc-honeypot" aria-hidden="true">
				<label for="cc_quote_company">Company</label>
				<input type="text" id="cc_quote_company" name="honeypot" tabindex="-1" autocomplete="off" />
			</div>

			<div class="cc-field">
				<label for="cc_quote_name">Full name <span class="cc-required">*</span></label>
				<input type="text" id="cc_quote_name" name="fullName" required maxlength="120" />
				<p class="cc-field__error" data-field="fullName"></p>
			</div>

			<div class="cc-field-row">
				<div class="cc-field">
					<label for="cc_quote_email">Email <span class="cc-required">*</span></label>
					<input type="email" id="cc_quote_email" name="email" required maxlength="255" />
					<p class="cc-field__error" data-field="email"></p>
				</div>
				<div class="cc-field">
					<label for="cc_quote_phone">Phone <span class="cc-required">*</span></label>
					<input type="tel" id="cc_quote_phone" name="phone" required maxlength="20" />
					<p class="cc-field__error" data-field="phone"></p>
				</div>
			</div>

			<div class="cc-field">
				<span class="cc-field__legend">Preferred contact method</span>
				<div class="cc-radio-row">
					<label><input type="radio" name="contactMethod" value="phone" /> Phone</label>
					<label><input type="radio" name="contactMethod" value="email" checked /> Email</label>
					<label><input type="radio" name="contactMethod" value="text" /> Text</label>
				</div>
			</div>

			<div class="cc-field-row">
				<div class="cc-field">
					<label for="cc_quote_service">Service needed <span class="cc-required">*</span></label>
					<select id="cc_quote_service" name="serviceId" required>
						<option value="">Select a service&hellip;</option>
						' . $service_options . '
					</select>
					<p class="cc-field__error" data-field="serviceId"></p>
				</div>
				<div class="cc-field">
					<span class="cc-field__legend">Project type <span class="cc-required">*</span></span>
					<div class="cc-radio-row">
						<label><input type="radio" name="projectType" value="residential" required checked /> Residential</label>
						<label><input type="radio" name="projectType" value="commercial" /> Commercial</label>
					</div>
					<p class="cc-field__error" data-field="projectType"></p>
				</div>
			</div>

			<div class="cc-field">
				<label for="cc_quote_location">Project location (city or postal code) <span class="cc-required">*</span></label>
				<input type="text" id="cc_quote_location" name="location" required maxlength="255" />
				<p class="cc-field__error" data-field="location"></p>
			</div>

			<div class="cc-field-row">
				<div class="cc-field">
					<label for="cc_quote_budget">Estimated budget range</label>
					<select id="cc_quote_budget" name="budgetRange">
						<option value="">Prefer not to say</option>
						<option value="under_25k">Under $25k</option>
						<option value="25k_100k">$25k&ndash;$100k</option>
						<option value="100k_500k">$100k&ndash;$500k</option>
						<option value="over_500k">Over $500k</option>
						<option value="not_sure">Not sure</option>
					</select>
				</div>
				<div class="cc-field">
					<label for="cc_quote_timeframe">Desired start timeframe</label>
					<select id="cc_quote_timeframe" name="startTimeframe">
						<option value="">Select&hellip;</option>
						<option value="asap">As soon as possible</option>
						<option value="within_1_month">Within 1 month</option>
						<option value="1_3_months">1&ndash;3 months</option>
						<option value="3_6_months">3&ndash;6 months</option>
						<option value="planning_only">Just planning</option>
					</select>
				</div>
			</div>

			<div class="cc-field">
				<label for="cc_quote_message">Project description <span class="cc-required">*</span></label>
				<textarea id="cc_quote_message" name="message" required minlength="10" maxlength="2000" rows="5"></textarea>
				<p class="cc-field__error" data-field="message"></p>
			</div>

			<div class="cc-field">
				<label for="cc_quote_files">Upload plans or photos (optional &mdash; up to 5 files, 10&nbsp;MB each, JPG/PNG/PDF)</label>
				<input type="file" id="cc_quote_files" name="files[]" multiple accept=".jpg,.jpeg,.png,.pdf" />
			</div>

			<div class="cc-field">
				<label for="cc_quote_source">How did you hear about us?</label>
				<select id="cc_quote_source" name="referralSource">
					<option value="">Select&hellip;</option>
					<option value="google_search">Google search</option>
					<option value="referral">Referral</option>
					<option value="social_media">Social media</option>
					<option value="previous_client">Previous client</option>
					<option value="other">Other</option>
				</select>
			</div>

			<div class="cc-field cc-field--checkbox">
				<label>
					<input type="checkbox" name="consent" value="1" required />
					I consent to be contacted about this request. See our <a href="/privacy-policy/">Privacy Policy</a>. <span class="cc-required">*</span>
				</label>
				<p class="cc-field__error" data-field="consent"></p>
			</div>

			<p class="cc-form__banner" role="alert" hidden></p>

			<button type="submit" class="cc-header__cta" style="background:var(--wp--preset--color--accent);color:#fff !important;border:none;cursor:pointer;">
				Request a Quote
			</button>
		</form>

		<div class="cc-form__success" hidden></div>
	</div>
</div>
<!-- /wp:html -->',
);
