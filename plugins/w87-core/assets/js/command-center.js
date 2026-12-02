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

/**
 * Task Board: the checkbox on a card moves the task to Done (or back to
 * To Do) through the W87 Core REST API, then reloads so every count on the
 * page stays in step. Without JavaScript the card title still opens the task.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.w87-cc[data-w87-rest]' );
	if ( ! root || ! window.fetch ) {
		return;
	}
	var base = root.getAttribute( 'data-w87-rest' );
	var nonce = root.getAttribute( 'data-w87-nonce' );

	root.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( 'button.w87-cc-check' );
		if ( ! button ) {
			return;
		}
		var card = button.closest( '[data-task]' );
		if ( ! card || card.classList.contains( 'is-busy' ) ) {
			return;
		}
		card.classList.add( 'is-busy' );
		window.fetch( base + encodeURIComponent( card.getAttribute( 'data-task' ) ), {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
			body: JSON.stringify( { status: button.getAttribute( 'data-next' ) } )
		} )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( 'update failed' );
				}
				window.location.reload();
			} )
			.catch( function () {
				card.classList.remove( 'is-busy' );
				button.setAttribute( 'aria-invalid', 'true' );
			} );
	} );
}() );
