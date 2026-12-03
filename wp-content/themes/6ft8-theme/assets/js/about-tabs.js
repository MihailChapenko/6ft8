( function () {
	'use strict';

	var wrapper = document.querySelector( '[data-cc-tabs]' );

	if ( ! wrapper ) {
		return;
	}

	var buttons = wrapper.querySelectorAll( '.cc-tabs__btn' );
	var panels = wrapper.querySelectorAll( '.cc-tabs__panel' );

	buttons.forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var target = button.getAttribute( 'data-tab' );

			buttons.forEach( function ( b ) {
				b.classList.remove( 'is-active' );
			} );
			panels.forEach( function ( p ) {
				p.classList.remove( 'is-active' );
			} );

			button.classList.add( 'is-active' );
			wrapper.querySelector( '[data-tab-panel="' + target + '"]' ).classList.add( 'is-active' );
		} );
	} );
}() );
