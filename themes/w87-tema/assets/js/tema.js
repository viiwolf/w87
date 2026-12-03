/**
 * W87 Tema front end: reveal-on-scroll for sections marked .tema-reveal.
 * Content is visible without JavaScript; this only adds the fade-in.
 */
( function () {
	'use strict';
	var bar = document.querySelector( '.tema-header--overlay' );
	if ( bar ) {
		var onScroll = function () { bar.classList.toggle( 'is-scrolled', window.scrollY > 40 ); };
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		onScroll();
	}
	var items = document.querySelectorAll( '.tema-reveal' );
	if ( ! items.length ) {
		return;
	}
	document.documentElement.classList.add( 'tema-js' );
	if ( ! ( 'IntersectionObserver' in window ) ) {
		items.forEach( function ( el ) { el.classList.add( 'is-in' ); } );
		return;
	}
	var io = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( e ) {
			if ( e.isIntersecting ) {
				e.target.classList.add( 'is-in' );
				io.unobserve( e.target );
			}
		} );
	}, { threshold: 0.12 } );
	items.forEach( function ( el ) { io.observe( el ); } );
}() );
