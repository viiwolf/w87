/* W87 Viza front: Logo wall filters and search, Post list "Load more", Menu burger. */
( function () {
	'use strict';
	function logos( box ) {
		var items = [].slice.call( box.querySelectorAll( '.w87v-logos__grid li' ) );
		var none = box.querySelector( '.w87v-logos__none' );
		var input = box.querySelector( '.w87v-logos__search input' );
		var group = '';
		function apply() {
			var q = input ? input.value.trim().toLowerCase() : '';
			var shown = 0;
			items.forEach( function ( li ) {
				var g = ' ' + ( li.getAttribute( 'data-w87v-groups' ) || '' ) + ' ';
				var ok = ( ! group || g.indexOf( ' ' + group + ' ' ) > -1 ) && ( ! q || ( li.getAttribute( 'data-w87v-name' ) || '' ).indexOf( q ) > -1 );
				li.hidden = ! ok;
				shown += ok ? 1 : 0;
			} );
			if ( none ) {
				none.hidden = shown > 0;
			}
		}
		[].forEach.call( box.querySelectorAll( '[data-w87v-filter]' ), function ( btn ) {
			btn.addEventListener( 'click', function () {
				group = btn.getAttribute( 'data-w87v-filter' );
				[].forEach.call( box.querySelectorAll( '[data-w87v-filter]' ), function ( b ) {
					b.classList.toggle( 'is-active', b === btn );
					b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
				} );
				apply();
			} );
		} );
		if ( input ) {
			input.addEventListener( 'input', apply );
		}
	}
	function posts( box ) {
		var btn = box.querySelector( '[data-w87v-more]' );
		if ( ! btn ) {
			return;
		}
		var step = parseInt( btn.getAttribute( 'data-w87v-more' ), 10 ) || 6;
		btn.addEventListener( 'click', function () {
			var hidden = [].slice.call( box.querySelectorAll( '.w87v-posts__list li[hidden]' ) );
			hidden.slice( 0, step ).forEach( function ( li ) {
				li.hidden = false;
			} );
			if ( hidden.length <= step ) {
				btn.parentNode.removeChild( btn );
			}
			var first = hidden[ 0 ] && hidden[ 0 ].querySelector( 'a[href]:not([tabindex])' );
			if ( first ) {
				first.focus();
			}
		} );
	}
	function menu( box ) {
		var btn = box.querySelector( '.w87v-menu__toggle' );
		var nav = box.querySelector( '.w87v-menu__nav' );
		if ( ! btn || ! nav ) {
			return;
		}
		function set( open ) {
			box.classList.toggle( 'is-open', open );
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			document.documentElement.classList.toggle( 'w87v-menu-open', open && box.classList.contains( 'is-fullscreen' ) );
		}
		btn.addEventListener( 'click', function () {
			set( ! box.classList.contains( 'is-open' ) );
		} );
		nav.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) ) {
				set( false );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && box.classList.contains( 'is-open' ) ) {
				set( false );
				btn.focus();
			}
		} );
		window.addEventListener( 'resize', function () {
			if ( window.innerWidth > 900 && box.classList.contains( 'is-open' ) ) {
				set( false );
			}
		} );
	}
	function init() {
		[].forEach.call( document.querySelectorAll( '[data-w87v-menu]' ), menu );
		[].forEach.call( document.querySelectorAll( '[data-w87v-logos]' ), logos );
		[].forEach.call( document.querySelectorAll( '[data-w87v-posts]' ), posts );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
