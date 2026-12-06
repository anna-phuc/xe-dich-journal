/* Xê Dịch Journal motion (CR-01.3): scroll reveal, back to top, parallax. No library. */
( function ( d, w ) {
	'use strict';
	var html = d.documentElement;
	var calm = w.matchMedia && w.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// Scroll reveal: only with IntersectionObserver and without reduced motion; items already
	// on screen are shown at once so nothing above the fold flickers.
	var items = d.querySelectorAll( '.xdj-reveal' );
	if ( ! calm && 'IntersectionObserver' in w && items.length ) {
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) {
					e.target.classList.add( 'is-in' );
					io.unobserve( e.target );
				}
			} );
		}, { rootMargin: '0px 0px -8% 0px' } );
		var vh = w.innerHeight;
		items.forEach( function ( el ) {
			var r = el.getBoundingClientRect();
			if ( r.top < vh && r.bottom > 0 ) {
				el.classList.add( 'is-in' );
				return;
			}
			var sib = el.parentNode.children;
			var i = Array.prototype.indexOf.call( sib, el );
			if ( el.classList.contains( 'xdj-card' ) && i % 3 ) {
				el.style.setProperty( '--xdj-delay', ( ( i % 3 ) * 60 ) + 'ms' );
			}
			io.observe( el );
		} );
		html.classList.add( 'xdj-js' );
	}

	// Back to top.
	var top = d.querySelector( '.xdj-top' );
	var shown = false;
	if ( top ) {
		top.hidden = false;
		top.addEventListener( 'click', function () {
			w.scrollTo( { top: 0, behavior: calm ? 'auto' : 'smooth' } );
			var main = d.getElementById( 'main' );
			if ( main ) {
				main.setAttribute( 'tabindex', '-1' );
				main.focus( { preventScroll: true } );
			}
		} );
	}

	// Parallax: background layers move up to ~12% of their band height.
	var layers = calm ? [] : Array.prototype.slice.call( d.querySelectorAll( '[data-xdj-parallax] > .xdj-parallax-bg' ) );

	var ticking = false;
	function frame() {
		ticking = false;
		var y = w.scrollY || w.pageYOffset;
		if ( top && ( y > 600 ) !== shown ) {
			shown = y > 600;
			top.classList.toggle( 'is-visible', shown );
		}
		var h = w.innerHeight;
		layers.forEach( function ( bg ) {
			var r = bg.parentNode.getBoundingClientRect();
			if ( r.bottom < 0 || r.top > h ) {
				return;
			}
			var p = ( r.top + r.height / 2 - h / 2 ) / ( h / 2 + r.height / 2 );
			bg.style.transform = 'translate3d(0,' + ( -p * r.height * 0.12 ).toFixed( 1 ) + 'px,0)';
		} );
	}
	function onScroll() {
		if ( ! ticking ) {
			ticking = true;
			w.requestAnimationFrame( frame );
		}
	}
	w.addEventListener( 'scroll', onScroll, { passive: true } );
	w.addEventListener( 'resize', onScroll, { passive: true } );
	frame();
}( document, window ) );
