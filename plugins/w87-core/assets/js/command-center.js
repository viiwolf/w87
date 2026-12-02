/**
 * W87 Command Center: progressive enhancement only. The screen works without it.
 * Refreshes the overview numbers when the tab becomes visible again.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-w87-core]' );
	var cfg = window.w87Core;
	if ( ! root || ! cfg || ! cfg.restUrl || ! window.fetch ) {
		return;
	}
	root.setAttribute( 'data-w87-ready', 'true' );

	var last = Date.now();

	function refresh() {
		window.fetch( cfg.restUrl, {
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce }
		} )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				if ( ! data || ! data.content ) {
					return;
				}
				var values = {
					pages: data.content.pages,
					posts: data.content.posts,
					media: data.content.media,
					comments_pending: data.content.comments_pending,
					users: data.users
				};
				root.querySelectorAll( '[data-w87-stat]' ).forEach( function ( el ) {
					var value = values[ el.getAttribute( 'data-w87-stat' ) ];
					if ( 'number' === typeof value ) {
						el.textContent = value.toLocaleString();
					}
				} );
			} )
			.catch( function () {} );
	}

	document.addEventListener( 'visibilitychange', function () {
		if ( 'visible' === document.visibilityState && Date.now() - last > 60000 ) {
			last = Date.now();
			refresh();
		}
	} );
}() );
