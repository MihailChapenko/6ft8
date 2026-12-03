( function () {
	'use strict';

	var overlay = null;
	var currentGroup = [];
	var currentIndex = 0;

	function buildOverlay() {
		var el = document.createElement( 'div' );
		el.className = 'cc-lightbox';
		el.setAttribute( 'role', 'dialog' );
		el.setAttribute( 'aria-modal', 'true' );
		el.hidden = true;
		el.innerHTML =
			'<button type="button" class="cc-lightbox__close" aria-label="Close">&times;</button>' +
			'<button type="button" class="cc-lightbox__prev" aria-label="Previous image">&larr;</button>' +
			'<figure class="cc-lightbox__figure">' +
				'<img class="cc-lightbox__image" alt="" />' +
				'<figcaption class="cc-lightbox__caption"></figcaption>' +
			'</figure>' +
			'<button type="button" class="cc-lightbox__next" aria-label="Next image">&rarr;</button>';

		document.body.appendChild( el );

		el.querySelector( '.cc-lightbox__close' ).addEventListener( 'click', close );
		el.querySelector( '.cc-lightbox__prev' ).addEventListener( 'click', function () {
			show( currentIndex - 1 );
		} );
		el.querySelector( '.cc-lightbox__next' ).addEventListener( 'click', function () {
			show( currentIndex + 1 );
		} );
		el.addEventListener( 'click', function ( event ) {
			if ( event.target === el ) {
				close();
			}
		} );

		return el;
	}

	function show( index ) {
		if ( ! currentGroup.length ) {
			return;
		}
		currentIndex = ( index + currentGroup.length ) % currentGroup.length;
		var item = currentGroup[ currentIndex ];
		var img = overlay.querySelector( '.cc-lightbox__image' );
		img.src = item.full;
		img.alt = item.caption || '';
		overlay.querySelector( '.cc-lightbox__caption' ).textContent = item.caption || '';

		var multiple = currentGroup.length > 1;
		overlay.querySelector( '.cc-lightbox__prev' ).hidden = ! multiple;
		overlay.querySelector( '.cc-lightbox__next' ).hidden = ! multiple;
	}

	function open( group, index ) {
		if ( ! overlay ) {
			overlay = buildOverlay();
		}
		currentGroup = group;
		overlay.hidden = false;
		document.body.classList.add( 'cc-lightbox-open' );
		show( index );
	}

	function close() {
		if ( overlay ) {
			overlay.hidden = true;
		}
		document.body.classList.remove( 'cc-lightbox-open' );
	}

	document.addEventListener( 'click', function ( event ) {
		var trigger = event.target.closest( '.cc-lightbox-trigger' );
		if ( ! trigger ) {
			return;
		}
		event.preventDefault();

		var container = trigger.closest( '[data-lightbox-gallery]' ) || document;
		var triggers = Array.prototype.slice.call( container.querySelectorAll( '.cc-lightbox-trigger' ) );
		var group = triggers.map( function ( el ) {
			return { full: el.dataset.full, caption: el.dataset.caption || '' };
		} );

		open( group, triggers.indexOf( trigger ) );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( ! overlay || overlay.hidden ) {
			return;
		}
		if ( 'Escape' === event.key ) {
			close();
		} else if ( 'ArrowLeft' === event.key ) {
			show( currentIndex - 1 );
		} else if ( 'ArrowRight' === event.key ) {
			show( currentIndex + 1 );
		}
	} );
}() );
