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

/**
 * Sites, Projects and Tasks screens: the search box narrows the cards as you
 * type, the Site and Project filters apply on change, and on Tasks a card
 * opens in the details panel, which saves through the W87 Core REST API.
 * Without JavaScript the filters still work as links and a form, and each
 * task opens through its own address.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.w87-ws' );
	if ( ! root ) {
		return;
	}
	root.classList.add( 'has-js' );

	// Search.
	var find = root.querySelector( '[data-w87-find]' );
	if ( find ) {
		find.closest( 'label' ).hidden = false;
		find.addEventListener( 'input', function () {
			var term = find.value.trim().toLowerCase();
			root.querySelectorAll( '[data-w87-text]' ).forEach( function ( el ) {
				el.hidden = '' !== term && -1 === el.getAttribute( 'data-w87-text' ).indexOf( term );
			} );
		} );
	}

	// Filters apply as soon as they change.
	root.querySelectorAll( '[data-w87-autosubmit]' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			select.form.submit();
		} );
	} );

	// Task details panel.
	var form = root.querySelector( '[data-w87-form]' );
	var base = root.getAttribute( 'data-w87-rest' );
	if ( ! form || ! base || ! window.fetch ) {
		return;
	}
	var nonce = root.getAttribute( 'data-w87-nonce' );
	var empty = root.querySelector( '[data-w87-empty]' );
	var close = root.querySelector( '[data-w87-close]' );
	var msg = form.querySelector( '[data-w87-msg]' );
	var current = null;
	var initial = form.getAttribute( 'data-w87-initial' );
	if ( initial ) {
		try {
			current = JSON.parse( initial );
		} catch ( e ) {
			current = null;
		}
	}

	function select( id ) {
		root.querySelectorAll( '[data-task]' ).forEach( function ( el ) {
			el.classList.toggle( 'is-selected', String( id ) === el.getAttribute( 'data-task' ) );
		} );
	}

	function fill( task ) {
		current = task;
		form.elements.title.value = task.title;
		form.elements.status.value = task.status;
		form.elements.due.value = task.due || '';
		form.elements.due.classList.toggle( 'is-late', !! task.late );
		form.elements.site.value = String( task.site || 0 );
		form.elements.project.value = String( task.project || 0 );
		form.elements.assignee.value = task.assignee || '';
		form.elements.notes.value = task.notes || '';
		var checks = form.querySelector( '[data-w87-checks]' );
		var total = task.checks && task.checks[ 1 ] ? task.checks[ 1 ] : 0;
		checks.hidden = ! total;
		if ( total ) {
			checks.querySelector( '[data-w87-checks-label]' ).textContent = checks.querySelector( '[data-w87-checks-label]' ).textContent.replace( /\d+(\D+)\d+\s*$/, task.checks[ 0 ] + '$1' + total );
			checks.querySelector( 'span[style]' ).style.width = Math.round( task.checks[ 0 ] * 100 / total ) + '%';
		}
		var edit = form.querySelector( '[data-w87-edit]' );
		edit.hidden = ! task.edit;
		edit.href = task.edit || '#';
		msg.textContent = '';
		form.hidden = false;
		empty.hidden = true;
		close.hidden = false;
		select( task.id );
	}

	root.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '[data-w87-open]' );
		if ( link ) {
			var holder = link.closest( '[data-w87-task]' );
			if ( ! holder ) {
				return;
			}
			event.preventDefault();
			fill( JSON.parse( holder.getAttribute( 'data-w87-task' ) ) );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', link.href );
			}
			form.elements.title.focus();
			return;
		}
		if ( event.target.closest( '[data-w87-close]' ) ) {
			event.preventDefault();
			current = null;
			form.hidden = true;
			empty.hidden = false;
			close.hidden = true;
			select( 0 );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', close.href );
			}
		}
	} );

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		if ( ! current ) {
			return;
		}
		var body = {
			title: form.elements.title.value,
			status: form.elements.status.value,
			due: form.elements.due.value,
			site: parseInt( form.elements.site.value, 10 ) || 0,
			project: parseInt( form.elements.project.value, 10 ) || 0,
			assignee: form.elements.assignee.value,
			notes: form.elements.notes.value
		};
		form.classList.add( 'is-busy' );
		msg.textContent = '';
		window.fetch( base + encodeURIComponent( current.id ), {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
			body: JSON.stringify( body )
		} )
			.then( function ( response ) {
				return response.json().then( function ( data ) {
					if ( ! response.ok ) {
						throw new Error( data && data.message ? data.message : '' );
					}
					return data;
				} );
			} )
			.then( function () {
				// Reload so the board, counts and filters all agree.
				window.location.reload();
			} )
			.catch( function ( error ) {
				form.classList.remove( 'is-busy' );
				msg.textContent = error.message || form.getAttribute( 'data-w87-error' ) || 'Could not save.';
			} );
	} );
}() );

/**
 * Site Reporting connect dialog: copy the key, and watch for the first
 * report so the card updates by itself.
 */
( function () {
	'use strict';

	var overlay = document.querySelector( '[data-w87-connect]' );
	if ( ! overlay ) {
		return;
	}

	var copy = overlay.querySelector( '[data-w87-copy]' );
	var field = copy ? overlay.querySelector( copy.getAttribute( 'data-w87-copy' ) ) : null;
	if ( copy && field ) {
		copy.addEventListener( 'click', function () {
			var label = copy.querySelector( 'span' );
			var done = function () {
				if ( label ) {
					label.textContent = copy.getAttribute( 'data-w87-copied' ) || 'Copied';
				}
			};
			field.focus();
			field.select();
			var copied = false;
			try {
				copied = document.execCommand( 'copy' );
			} catch ( e ) {
				copied = false;
			}
			if ( copied ) {
				done();
			} else if ( window.navigator.clipboard ) {
				window.navigator.clipboard.writeText( field.value ).then( done, function () {} );
			}
		} );
	}

	var url = overlay.getAttribute( 'data-w87-status' );
	var nonce = overlay.getAttribute( 'data-w87-nonce' );
	var wait = overlay.querySelector( '[data-w87-wait]' );
	if ( ! url || ! window.fetch ) {
		return;
	}
	var tries = 0;
	var timer = window.setInterval( function () {
		tries++;
		// Stop after about 30 minutes; the Sites list shows the state anyway.
		if ( tries > 180 ) {
			window.clearInterval( timer );
			return;
		}
		window.fetch( url, { credentials: 'same-origin', headers: { 'X-WP-Nonce': nonce } } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				if ( data && data.state && 'waiting' !== data.state && 'off' !== data.state ) {
					window.clearInterval( timer );
					if ( wait ) {
						wait.classList.add( 'is-done' );
						wait.lastChild.textContent = wait.getAttribute( 'data-w87-done' ) || '';
					}
					// The key is gone from the page on reload, which is what we want.
					window.setTimeout( function () {
						window.location.assign( window.location.href.split( '#' )[ 0 ] );
					}, 1200 );
				}
			} )
			.catch( function () {} );
	}, 10000 );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) {
			var doneLink = overlay.querySelector( '.w87-ws-actions a' );
			if ( doneLink ) {
				window.location.assign( doneLink.href );
			}
		}
	} );
}() );
