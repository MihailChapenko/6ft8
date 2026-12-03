<?php
/**
 * Cookie consent banner (§19, §23.12). Sets/reads the same
 * `cc_analytics_consent` cookie `inc/analytics.php` already checks before
 * loading GA4 — this is what actually turns that integration on, rather
 * than a separate consent-tracking mechanism. Not in the original §8 file
 * list — added as the home for this.
 *
 * Rendered via `wp_footer` (not folded into parts/footer.html) so it
 * appears on every template regardless of which ones include the footer
 * part, and skips rendering server-side once a choice already exists —
 * no flash-of-banner before JS has a chance to hide it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cc_cookie_consent_decided(): bool {
	return isset( $_COOKIE['cc_analytics_consent'] );
}

add_action(
	'wp_footer',
	function () {
		if ( cc_cookie_consent_decided() ) {
			return;
		}
		?>
		<div class="cc-cookie-banner" id="cc-cookie-banner" role="region" aria-label="<?php esc_attr_e( 'Cookie consent', '6ft8-theme' ); ?>">
			<p>
				<?php esc_html_e( 'We use cookies for basic site analytics to understand how visitors use this site. See our', '6ft8-theme' ); ?>
				<a href="/privacy-policy/"><?php esc_html_e( 'Privacy Policy', '6ft8-theme' ); ?></a>.
			</p>
			<div class="cc-cookie-banner__actions">
				<button type="button" class="cc-cookie-banner__decline" id="cc-cookie-decline"><?php esc_html_e( 'Decline', '6ft8-theme' ); ?></button>
				<button type="button" class="cc-cookie-banner__accept" id="cc-cookie-accept"><?php esc_html_e( 'Accept', '6ft8-theme' ); ?></button>
			</div>
		</div>
		<?php
	}
);
