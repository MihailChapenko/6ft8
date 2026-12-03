( function () {
	'use strict';

	function getUtmParam( name ) {
		return new URLSearchParams( window.location.search ).get( name ) || '';
	}

	function clearErrors( form ) {
		form.querySelectorAll( '.cc-field__error' ).forEach( function ( el ) {
			el.textContent = '';
		} );
		form.querySelectorAll( '.has-error' ).forEach( function ( el ) {
			el.classList.remove( 'has-error' );
		} );
	}

	function showBanner( form, message, isError ) {
		var banner = form.querySelector( '.cc-form__banner' );
		if ( ! banner ) {
			return;
		}
		banner.textContent = message;
		banner.hidden = ! message;
		banner.classList.toggle( 'cc-form__banner--error', !! isError );
	}

	function showFieldErrors( form, errors ) {
		Object.keys( errors ).forEach( function ( field ) {
			var errorEl = form.querySelector( '.cc-field__error[data-field="' + field + '"]' );
			var input = form.querySelector( '[name="' + field + '"]' );
			if ( errorEl ) {
				errorEl.textContent = errors[ field ];
			}
			if ( input ) {
				input.closest( '.cc-field' ).classList.add( 'has-error' );
			}
		} );
	}

	function initForm( wrap ) {
		var form = wrap.querySelector( 'form' );
		var endpoint = wrap.dataset.ccEndpoint;

		var pageUrlField = form.querySelector( '.cc-form__page-url' );
		if ( pageUrlField ) {
			pageUrlField.value = window.location.href;
		}

		[ 'source', 'medium', 'campaign' ].forEach( function ( key ) {
			var field = form.querySelector( '.cc-form__utm-' + key );
			if ( field ) {
				field.value = getUtmParam( 'utm_' + key );
			}
		} );

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			clearErrors( form );
			showBanner( form, '', false );

			var submitButton = form.querySelector( 'button[type="submit"]' );
			submitButton.disabled = true;

			fetch( endpoint, {
				method: 'POST',
				body: new FormData( form ),
			} )
				.then( function ( response ) {
					return response.json().then( function ( data ) {
						return { ok: response.ok, status: response.status, data: data };
					} );
				} )
				.then( function ( result ) {
					submitButton.disabled = false;

					if ( result.ok ) {
						form.hidden = true;
						var success = wrap.querySelector( '.cc-form__success' );
						success.textContent = result.data.message;
						success.hidden = false;
						// analytics.js listens for this — kept as a generic DOM
						// event rather than calling gtag() directly here, so
						// forms.js doesn't need to know analytics exists at all.
						document.dispatchEvent( new CustomEvent( 'cc:lead-submitted', {
							detail: { formType: wrap.dataset.ccFormType || '' },
						} ) );
						return;
					}

					if ( 400 === result.status && result.data.data && result.data.data.errors ) {
						showFieldErrors( form, result.data.data.errors );
						showBanner( form, result.data.message || 'Please check the highlighted fields.', true );
						return;
					}

					showBanner( form, ( result.data && result.data.message ) || 'Something went wrong. Please try again.', true );
				} )
				.catch( function () {
					submitButton.disabled = false;
					showBanner( form, 'Something went wrong. Please check your connection and try again.', true );
				} );
		} );
	}

	document.querySelectorAll( '.cc-form-wrap' ).forEach( initForm );
}() );
