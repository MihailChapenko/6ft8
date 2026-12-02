( function () {
	'use strict';

	var toggle = document.querySelector( '.cc-nav-toggle' );
	var nav = document.querySelector( '.cc-nav' );

	if ( ! toggle || ! nav ) {
		return;
	}

	toggle.addEventListener( 'click', function () {
		var isOpen = nav.classList.toggle( 'is-open' );
		toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
	} );
}() );
