( function () {
	'use strict';

	var banner = document.getElementById( 'cc-cookie-banner' );
	if ( ! banner ) {
		return;
	}

	function setConsentCookie( value ) {
		var oneYear = 60 * 60 * 24 * 365;
		document.cookie = 'cc_analytics_consent=' + value + '; path=/; max-age=' + oneYear + '; SameSite=Lax';
	}

	var acceptButton = document.getElementById( 'cc-cookie-accept' );
	var declineButton = document.getElementById( 'cc-cookie-decline' );

	acceptButton.addEventListener( 'click', function () {
		setConsentCookie( '1' );
		// Reload so inc/analytics.php's server-side check picks up consent
		// immediately and enqueues GA4 on the next page load, rather than
		// duplicating its enqueue logic here in JS.
		window.location.reload();
	} );

	declineButton.addEventListener( 'click', function () {
		setConsentCookie( '0' );
		banner.remove();
	} );
}() );
