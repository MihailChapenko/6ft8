( function () {
	'use strict';

	function update( slider, value ) {
		slider.querySelector( '.cc-ba-slider__before' ).style.clipPath = 'inset(0 ' + ( 100 - value ) + '% 0 0)';
		slider.querySelector( '.cc-ba-slider__handle' ).style.left = value + '%';
	}

	document.querySelectorAll( '.cc-ba-slider' ).forEach( function ( slider ) {
		var input = slider.querySelector( '.cc-ba-slider__input' );
		if ( ! input ) {
			return;
		}
		update( slider, input.value );
		input.addEventListener( 'input', function () {
			update( slider, input.value );
		} );
	} );
}() );
