( function () {
	'use strict';

	// Only enqueued when a GA4 Measurement ID is configured AND analytics
	// consent has been given (see inc/analytics.php) — gtag.js itself is
	// therefore always present by the time this file runs. The typeof
	// guards below are just defensive, not load-order handling.
	function track( eventName, params ) {
		if ( 'function' === typeof window.gtag ) {
			window.gtag( 'event', eventName, params || {} );
		}
	}

	// §23.9: quote/contact/application submit events, with the quote event
	// named so it can be marked a "key event" (conversion) in GA4 — see
	// forms.js, which dispatches this without knowing analytics exists.
	document.addEventListener( 'cc:lead-submitted', function ( event ) {
		var formType = ( event.detail && event.detail.formType ) || '';

		if ( 'quote' === formType ) {
			track( 'generate_lead', { form_type: 'quote' } );
		} else if ( 'contact' === formType ) {
			track( 'contact_form_submit', { form_type: 'contact' } );
		} else if ( 'application' === formType ) {
			track( 'job_application_submit', { form_type: 'application' } );
		}
	} );

	// §23.9: phone/email click events. Delegated on document so this covers
	// every tel:/mailto: link site-wide (header, footer, contact page) with
	// one listener, regardless of how many exist or where they're added.
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( 'a[href^="tel:"], a[href^="mailto:"]' );
		if ( ! link ) {
			return;
		}

		if ( link.href.indexOf( 'tel:' ) === 0 ) {
			track( 'phone_click', { link_url: link.href } );
		} else {
			track( 'email_click', { link_url: link.href } );
		}
	} );
}() );
