( function () {
	'use strict';

	function getIds() {
		var field = document.getElementById( 'cc_gallery_ids' );
		return field.value ? field.value.split( ',' ).map( Number ).filter( Boolean ) : [];
	}

	function setIds( ids ) {
		document.getElementById( 'cc_gallery_ids' ).value = ids.join( ',' );
	}

	function renderThumb( id, url ) {
		var span = document.createElement( 'span' );
		span.className = 'cc-gallery-thumb';
		span.dataset.id = id;

		var img = document.createElement( 'img' );
		img.src = url;
		img.width = 150;
		span.appendChild( img );

		var remove = document.createElement( 'button' );
		remove.type = 'button';
		remove.className = 'cc-gallery-remove';
		remove.setAttribute( 'aria-label', 'Remove' );
		remove.textContent = '×';
		remove.addEventListener( 'click', function () {
			span.remove();
			setIds( getIds().filter( function ( existing ) {
				return existing !== id;
			} ) );
		} );
		span.appendChild( remove );

		return span;
	}

	function initGalleryPicker() {
		var addButton = document.getElementById( 'cc-gallery-add' );
		var preview = document.getElementById( 'cc-gallery-preview' );

		if ( ! addButton || ! preview ) {
			return;
		}

		preview.querySelectorAll( '.cc-gallery-remove' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var thumb = button.closest( '.cc-gallery-thumb' );
				var id = Number( thumb.dataset.id );
				thumb.remove();
				setIds( getIds().filter( function ( existing ) {
					return existing !== id;
				} ) );
			} );
		} );

		addButton.addEventListener( 'click', function () {
			var frame = wp.media( { title: 'Select Gallery Images', multiple: true, library: { type: 'image' } } );

			frame.on( 'select', function () {
				var selection = frame.state().get( 'selection' );
				var existing = getIds();

				selection.each( function ( attachment ) {
					var data = attachment.toJSON();
					if ( existing.indexOf( data.id ) !== -1 ) {
						return;
					}
					existing.push( data.id );
					var url = ( data.sizes && data.sizes.thumbnail ) ? data.sizes.thumbnail.url : data.url;
					preview.appendChild( renderThumb( data.id, url ) );
				} );

				setIds( existing );
			} );

			frame.open();
		} );
	}

	function initBeforeAfterRow( row ) {
		function wirePicker( buttonSelector, previewSelector, hiddenSelector, title ) {
			var button = row.querySelector( buttonSelector );
			button.addEventListener( 'click', function () {
				var frame = wp.media( { title: title, multiple: false, library: { type: 'image' } } );
				frame.on( 'select', function () {
					var data = frame.state().get( 'selection' ).first().toJSON();
					row.querySelector( hiddenSelector ).value = data.id;
					var url = ( data.sizes && data.sizes.thumbnail ) ? data.sizes.thumbnail.url : data.url;
					row.querySelector( previewSelector ).innerHTML = '<img src="' + url + '" width="100" />';
				} );
				frame.open();
			} );
		}

		wirePicker( '.cc-ba-pick-before', '.cc-ba-before-preview', '.cc-ba-before-id', 'Select Before Image' );
		wirePicker( '.cc-ba-pick-after', '.cc-ba-after-preview', '.cc-ba-after-id', 'Select After Image' );

		row.querySelector( '.cc-ba-remove-row' ).addEventListener( 'click', function () {
			row.remove();
		} );
	}

	function initBeforeAfterPicker() {
		var container = document.getElementById( 'cc-before-after-rows' );
		var addButton = document.getElementById( 'cc-ba-add-row' );
		var template = document.getElementById( 'cc-ba-row-template' );

		if ( ! container || ! addButton || ! template ) {
			return;
		}

		container.querySelectorAll( '.cc-ba-row' ).forEach( initBeforeAfterRow );

		var nextIndex = container.querySelectorAll( '.cc-ba-row' ).length;

		addButton.addEventListener( 'click', function () {
			var html = template.innerHTML.split( '__INDEX__' ).join( String( nextIndex ) );
			var wrapper = document.createElement( 'div' );
			wrapper.innerHTML = html.trim();
			var row = wrapper.firstElementChild;
			container.appendChild( row );
			initBeforeAfterRow( row );
			nextIndex++;
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initGalleryPicker();
		initBeforeAfterPicker();
	} );
}() );
