/**
 * Scroll-driven interactions: compact-header-on-scroll, back-to-top button,
 * and the hero scroll indicator's smooth scroll. Written ES5-safe to match
 * the rest of this theme's JS (no build step, loads as authored). Each
 * initialiser guards on its target element so loading the file on a page
 * without, say, a .cc-scroll-indicator is a silent no-op.
 *
 * prefers-reduced-motion is read via matchMedia at the moment the behaviour
 * fires (not cached at load) so toggling the DevTools emulation picks up
 * without a reload.
 */
( function () {
	'use strict';

	var REDUCED_MOTION = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;

	function prefersReducedMotion() {
		return REDUCED_MOTION && REDUCED_MOTION.matches;
	}

	function initHeaderScroll() {
		var header = document.querySelector( '.cc-header' );
		if ( ! header ) {
			return;
		}

		var ticking = false;

		function update() {
			ticking = false;
			if ( window.scrollY > 50 ) {
				header.classList.add( 'cc-header--scrolled' );
			} else {
				header.classList.remove( 'cc-header--scrolled' );
			}
		}

		function onScroll() {
			if ( ! ticking ) {
				window.requestAnimationFrame( update );
				ticking = true;
			}
		}

		window.addEventListener( 'scroll', onScroll, { passive: true } );
		update();
	}

	function initBackToTop() {
		if ( ! document.body ) {
			return;
		}

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'cc-back-to-top';
		button.setAttribute( 'aria-label', 'Back to top' );
		button.setAttribute( 'hidden', '' );
		button.innerHTML = '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18"><path fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M6 15l6-6 6 6"></path></svg>';
		document.body.appendChild( button );

		var isVisible = false;
		var hideTimer = null;

		function show() {
			if ( isVisible ) {
				return;
			}
			isVisible = true;
			if ( hideTimer ) {
				clearTimeout( hideTimer );
				hideTimer = null;
			}
			button.removeAttribute( 'hidden' );
			// Two rAF ticks: the first paints the removed-hidden state at
			// opacity 0 so the subsequent class swap actually transitions.
			// One rAF alone is unreliable across Firefox/Safari.
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					button.classList.add( 'is-visible' );
				} );
			} );
		}

		function hide() {
			if ( ! isVisible ) {
				return;
			}
			isVisible = false;
			button.classList.remove( 'is-visible' );
			if ( prefersReducedMotion() ) {
				button.setAttribute( 'hidden', '' );
				return;
			}
			if ( hideTimer ) {
				clearTimeout( hideTimer );
			}
			// Use a timeout matched to the CSS transition rather than
			// transitionend — a rapid show/hide sequence can skip the
			// expected event and leave the button in an inconsistent state.
			hideTimer = setTimeout( function () {
				hideTimer = null;
				if ( ! isVisible ) {
					button.setAttribute( 'hidden', '' );
				}
			}, 320 );
		}

		var ticking = false;

		function updateVisibility() {
			ticking = false;
			if ( window.scrollY > 400 ) {
				show();
			} else {
				hide();
			}
		}

		function onScroll() {
			if ( ! ticking ) {
				window.requestAnimationFrame( updateVisibility );
				ticking = true;
			}
		}

		window.addEventListener( 'scroll', onScroll, { passive: true } );

		button.addEventListener( 'click', function () {
			window.scrollTo( {
				top: 0,
				behavior: prefersReducedMotion() ? 'auto' : 'smooth'
			} );
		} );

		// Cookie banner avoidance: while inc/cookie-consent.php's banner is
		// in the DOM it anchors to bottom: 0 full-width, so the default
		// bottom: 2rem on the button would sit on top of it. Reserve the
		// banner's actual rendered height as a custom property on <html>
		// and reset the moment the banner leaves the DOM. Both of the
		// banner's dismiss paths are covered: Accept reloads the page
		// (clean slate) and Decline calls banner.remove() — the
		// MutationObserver on <body>'s childList catches the latter.
		var root = document.documentElement;
		var banner = document.getElementById( 'cc-cookie-banner' );

		function resetOffset() {
			root.style.removeProperty( '--cc-back-to-top-offset' );
		}

		function measureOffset() {
			if ( ! banner || ! document.body.contains( banner ) ) {
				resetOffset();
				return;
			}
			root.style.setProperty( '--cc-back-to-top-offset', banner.offsetHeight + 'px' );
		}

		if ( banner ) {
			measureOffset();
			window.addEventListener( 'resize', measureOffset, { passive: true } );
			if ( 'ResizeObserver' in window ) {
				try {
					var resizeObserver = new ResizeObserver( measureOffset );
					resizeObserver.observe( banner );
				} catch ( e ) {
					// ResizeObserver unsupported — resize listener above still fires on viewport changes.
				}
			}
			if ( 'MutationObserver' in window ) {
				var removalObserver = new MutationObserver( function () {
					if ( ! document.body.contains( banner ) ) {
						resetOffset();
						window.removeEventListener( 'resize', measureOffset );
						removalObserver.disconnect();
					}
				} );
				removalObserver.observe( document.body, { childList: true } );
			}
		}

		updateVisibility();
	}

	function initScrollIndicator() {
		var indicator = document.querySelector( '.cc-scroll-indicator' );
		if ( ! indicator ) {
			return;
		}

		indicator.addEventListener( 'click', function ( ev ) {
			var href = indicator.getAttribute( 'href' );
			if ( ! href || href.charAt( 0 ) !== '#' || href.length < 2 ) {
				return;
			}
			var target = document.querySelector( href );
			if ( ! target ) {
				return;
			}
			ev.preventDefault();
			target.scrollIntoView( {
				behavior: prefersReducedMotion() ? 'auto' : 'smooth',
				block: 'start'
			} );
		} );
	}

	function initScrollReveal() {
		var elements = document.querySelectorAll( '[data-cc-reveal]' );
		if ( ! elements.length ) {
			return;
		}

		var i;

		// Mirror data-cc-reveal-delay into a CSS custom property the
		// stylesheet reads as transition-delay. Done unconditionally so
		// the stagger survives even when IntersectionObserver isn't used.
		for ( i = 0; i < elements.length; i++ ) {
			var delay = elements[ i ].getAttribute( 'data-cc-reveal-delay' );
			if ( delay ) {
				elements[ i ].style.setProperty( '--cc-reveal-delay', delay + 'ms' );
			}
		}

		// No IntersectionObserver: mark everything visible immediately so
		// the CSS hide rule never applies. Progressive-enhancement
		// contract — nothing stays hidden when the observer is unavailable.
		if ( ! ( 'IntersectionObserver' in window ) ) {
			for ( i = 0; i < elements.length; i++ ) {
				elements[ i ].classList.add( 'is-visible' );
			}
			document.documentElement.classList.add( 'cc-reveal-ready' );
			return;
		}

		// Elements already in the initial viewport must reveal without a
		// fade — adding cc-reveal-ready would otherwise pop them to
		// opacity:0 until the observer microtask catches up. Both class
		// changes happen in the same JS task, so the browser never paints
		// the intermediate hidden state for above-fold elements.
		document.documentElement.classList.add( 'cc-reveal-ready' );
		var viewportCutoff = window.innerHeight - 60;
		for ( i = 0; i < elements.length; i++ ) {
			var rect = elements[ i ].getBoundingClientRect();
			if ( rect.top < viewportCutoff ) {
				elements[ i ].classList.add( 'is-visible' );
			}
		}

		var observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						entry.target.classList.add( 'is-visible' );
						observer.unobserve( entry.target );
					}
				} );
			},
			{ rootMargin: '0px 0px -60px 0px', threshold: 0 }
		);

		for ( i = 0; i < elements.length; i++ ) {
			if ( ! elements[ i ].classList.contains( 'is-visible' ) ) {
				observer.observe( elements[ i ] );
			}
		}

		// A jump past an element (End key, in-page anchor, restored scroll
		// position) never makes it intersect, so the observer never fires
		// and it would stay hidden above the viewport. Reveal anything the
		// user has already scrolled beyond.
		var ticking = false;
		function revealPassed() {
			ticking = false;
			var pending = document.querySelectorAll( '[data-cc-reveal]:not(.is-visible)' );
			if ( ! pending.length ) {
				window.removeEventListener( 'scroll', onScroll );
				return;
			}
			for ( var j = 0; j < pending.length; j++ ) {
				if ( pending[ j ].getBoundingClientRect().bottom < 0 ) {
					pending[ j ].classList.add( 'is-visible' );
					observer.unobserve( pending[ j ] );
				}
			}
		}
		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( revealPassed );
			}
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'load', revealPassed );
	}

	function initCounters() {
		var counters = document.querySelectorAll( '.cc-count[data-cc-count]' );
		if ( ! counters.length ) {
			return;
		}

		function finalValue( el ) {
			var target = parseInt( el.getAttribute( 'data-cc-count' ), 10 );
			var display = el.querySelector( '.cc-count__display' );
			if ( display && ! isNaN( target ) ) {
				display.textContent = String( target );
			}
		}

		function animate( el ) {
			if ( prefersReducedMotion() ) {
				finalValue( el );
				return;
			}
			var target = parseInt( el.getAttribute( 'data-cc-count' ), 10 );
			var display = el.querySelector( '.cc-count__display' );
			if ( ! display || isNaN( target ) ) {
				return;
			}
			var duration = 1500;
			var start = null;
			function tick( ts ) {
				if ( start === null ) {
					start = ts;
				}
				var elapsed = ts - start;
				var t = Math.min( 1, elapsed / duration );
				// Ease-out cubic: quick start, slow finish.
				var eased = 1 - Math.pow( 1 - t, 3 );
				display.textContent = String( Math.round( target * eased ) );
				if ( t < 1 ) {
					window.requestAnimationFrame( tick );
				}
			}
			window.requestAnimationFrame( tick );
		}

		// DOM rewrite: keep the original text ("8+", "100%") in a
		// screen-reader-only span so AT reads the real value throughout
		// the animation, and add two aria-hidden spans the animation
		// drives. (aria-label is not allowed on a role-less <div>.) If JS
		// never ran, the original text stays in the DOM for everyone.
		var i;
		for ( i = 0; i < counters.length; i++ ) {
			var el = counters[ i ];
			if ( isNaN( parseInt( el.getAttribute( 'data-cc-count' ), 10 ) ) ) {
				continue;
			}
			var suffix = el.getAttribute( 'data-cc-suffix' ) || '';
			var original = el.textContent.trim();
			var srText = document.createElement( 'span' );
			srText.className = 'screen-reader-text';
			srText.textContent = original;
			var display = document.createElement( 'span' );
			display.className = 'cc-count__display';
			display.setAttribute( 'aria-hidden', 'true' );
			display.textContent = '0';
			var suffixEl = document.createElement( 'span' );
			suffixEl.className = 'cc-count__suffix';
			suffixEl.setAttribute( 'aria-hidden', 'true' );
			suffixEl.textContent = suffix;
			el.textContent = '';
			el.appendChild( srText );
			el.appendChild( display );
			el.appendChild( suffixEl );
		}

		if ( ! ( 'IntersectionObserver' in window ) ) {
			for ( i = 0; i < counters.length; i++ ) {
				finalValue( counters[ i ] );
			}
			return;
		}

		var observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						animate( entry.target );
						observer.unobserve( entry.target );
					}
				} );
			},
			{ threshold: 0.5 }
		);

		for ( i = 0; i < counters.length; i++ ) {
			observer.observe( counters[ i ] );
		}
	}

	/**
	 * Testimonial carousel controls. The track already scrolls/snaps natively;
	 * this adds prev/next buttons and dots, and keeps them in sync with the
	 * current slide however it was reached (button, swipe, keyboard scroll).
	 */
	function initCarousels() {
		document.querySelectorAll( '.cc-carousel' ).forEach( function ( carousel ) {
			var track = carousel.querySelector( '.cc-carousel__track' );
			var slides = track ? track.querySelectorAll( '.cc-carousel__slide' ) : [];
			if ( slides.length < 2 ) {
				return;
			}

			var controls = document.createElement( 'div' );
			controls.className = 'cc-carousel__controls';

			function makeArrow( dir, label, glyph ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'cc-carousel__arrow cc-carousel__arrow--' + dir;
				b.setAttribute( 'aria-label', label );
				var g = document.createElement( 'span' );
				g.setAttribute( 'aria-hidden', 'true' );
				g.textContent = glyph;
				b.appendChild( g );
				return b;
			}

			var prev = makeArrow( 'prev', 'Previous testimonial', '\u2190' );
			var next = makeArrow( 'next', 'Next testimonial', '\u2192' );
			var dotsWrap = document.createElement( 'div' );
			dotsWrap.className = 'cc-carousel__dots';
			var dots = [];

			function goTo( i ) {
				track.scrollTo( { left: slides[ i ].offsetLeft - track.offsetLeft, top: 0 } );
			}

			slides.forEach( function ( slide, i ) {
				var d = document.createElement( 'button' );
				d.type = 'button';
				d.className = 'cc-carousel__dot';
				d.setAttribute( 'aria-label', 'Show testimonial ' + ( i + 1 ) );
				d.addEventListener( 'click', function () {
					goTo( i );
				} );
				dots.push( d );
				dotsWrap.appendChild( d );
			} );

			controls.appendChild( prev );
			controls.appendChild( dotsWrap );
			controls.appendChild( next );
			carousel.appendChild( controls );

			function current() {
				return Math.round( track.scrollLeft / track.clientWidth );
			}

			function sync() {
				var c = Math.max( 0, Math.min( slides.length - 1, current() ) );
				dots.forEach( function ( d, i ) {
					d.setAttribute( 'aria-current', i === c ? 'true' : 'false' );
				} );
				prev.disabled = c === 0;
				next.disabled = c === slides.length - 1;
			}

			prev.addEventListener( 'click', function () {
				goTo( Math.max( 0, current() - 1 ) );
			} );
			next.addEventListener( 'click', function () {
				goTo( Math.min( slides.length - 1, current() + 1 ) );
			} );

			var raf = 0;
			track.addEventListener( 'scroll', function () {
				cancelAnimationFrame( raf );
				raf = requestAnimationFrame( sync );
			}, { passive: true } );
			window.addEventListener( 'resize', sync );
			sync();
		} );
	}

	function init() {
		initHeaderScroll();
		initBackToTop();
		initScrollIndicator();
		initScrollReveal();
		initCounters();
		initCarousels();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
