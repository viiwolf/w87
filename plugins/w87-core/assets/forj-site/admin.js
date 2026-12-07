/* W87 Forj admin: job progress, checks, restore, confirm, copy. Plain JS. */
( function () {
	'use strict';
	var C = window.w87Forj || {};

	function api( path, body ) {
		return fetch( C.rest + path, {
			method: body ? 'POST' : 'GET',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
			body: body ? JSON.stringify( body ) : undefined,
			credentials: 'same-origin'
		} ).then( function ( r ) {
			return r.json().then( function ( j ) {
				if ( ! r.ok ) {
					throw new Error( j && j.message ? j.message : 'Something went wrong.' );
				}
				return j;
			} );
		} );
	}

	var box = document.querySelector( '[data-forj-job]' ),
		bar = box && box.querySelector( 'i' ),
		msg = box && box.querySelector( '[data-forj-msg]' );

	function show( text, pct, bad ) {
		if ( ! box ) {
			return;
		}
		box.hidden = false;
		box.classList.toggle( 'is-bad', !! bad );
		msg.textContent = text;
		bar.style.width = Math.max( 3, Math.min( 100, pct ) ) + '%';
	}

	function pct( j ) {
		var phases = { db: [ 0, 35 ], list: [ 35, 38 ], zip: [ 38, 95 ], finish: [ 95, 99 ], files: [ 0, 60 ], swap: [ 98, 99 ], done: [ 100, 100 ] };
		if ( 'restore' === j.type && 'db' === j.state ) {
			phases.db = [ 60, 97 ];
		}
		var p = phases[ j.state ] || [ 0, 0 ],
			f = j.total ? j.done / j.total : 0;
		return p[ 0 ] + ( p[ 1 ] - p[ 0 ] ) * f;
	}

	function reload( text, bad ) {
		var u = new URL( window.location.href );
		u.searchParams.set( 'forj_msg', text );
		if ( bad ) {
			u.searchParams.set( 'forj_err', '1' );
		} else {
			u.searchParams.delete( 'forj_err' );
		}
		window.location.href = u.toString();
	}

	// Run steps until the job is done. then() runs next (e.g. restore after backup).
	function run( then ) {
		var fails = 0;
		window.onbeforeunload = function () {
			return 'Forj is still working.';
		};
		( function loop() {
			api( '/job/step', {} ).then( function ( r ) {
				var j = r.job;
				fails = 0;
				show( j.message, pct( j ), 'failed' === j.state );
				if ( 'done' === j.state ) {
					window.onbeforeunload = null;
					api( '/job/clear', {} ).then( function () {
						if ( then ) {
							then();
						} else {
							reload( j.message );
						}
					} );
				} else if ( 'failed' === j.state ) {
					window.onbeforeunload = null;
					api( '/job/clear', {} ).then( function () {
						reload( 'Stopped: ' + j.message, true );
					} );
				} else {
					setTimeout( loop, 150 );
				}
			} ).catch( function ( e ) {
				if ( ++fails < 5 ) {
					show( 'Still working… (' + e.message + ')', 50 );
					setTimeout( loop, 2000 );
				} else {
					window.onbeforeunload = null;
					show( 'Stopped: ' + e.message, 100, true );
				}
			} );
		}() );
	}

	function start( path, body, then ) {
		show( 'Starting…', 2 );
		return api( path, body ).then( function () {
			run( then );
		} ).catch( function ( e ) {
			show( e.message, 100, true );
		} );
	}

	// A job left running (page reloaded mid-way): carry on.
	if ( C.job ) {
		run();
	}

	// Make a package or a backup.
	document.querySelectorAll( '[data-forj-package]' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var inc = {};
			f.querySelectorAll( 'input[name^="include["]' ).forEach( function ( c ) {
				inc[ c.name.slice( 8, -1 ) ] = c.checked ? 1 : 0;
			} );
			var label = f.querySelector( '[name=label]' );
			f.querySelectorAll( 'button' ).forEach( function ( b ) {
				b.disabled = true;
			} );
			start( '/job/package', { kind: f.getAttribute( 'data-forj-package' ), label: label ? label.value : '', include: inc, reason: 'backup' === f.getAttribute( 'data-forj-package' ) ? 'Made by hand' : '' } );
		} );
	} );

	// Ask before doing: the first click asks, the second does it.
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-forj-confirm]' );
		if ( ! b || b.dataset.armed ) {
			return;
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		b.dataset.armed = '1';
		b.dataset.was = b.textContent;
		b.textContent = b.getAttribute( 'data-forj-confirm' );
		b.classList.add( 'is-armed' );
		setTimeout( function () {
			delete b.dataset.armed;
			b.textContent = b.dataset.was;
			b.classList.remove( 'is-armed' );
		}, 5000 );
	}, true );

	document.addEventListener( 'click', function ( e ) {
		// Restore: a fresh backup first, then the restore.
		var r = e.target.closest( '[data-forj-restore]' );
		if ( r && r.dataset.armed ) {
			r.disabled = true;
			var id = r.getAttribute( 'data-forj-restore' );
			start( '/job/package', { kind: 'backup', label: 'Before restore', reason: 'Before restore' }, function () {
				start( '/job/restore', { id: id } );
			} );
			return;
		}
		// Preflight checks.
		var c = e.target.closest( '[data-forj-checks]' );
		if ( c ) {
			c.disabled = true;
			c.textContent = 'Checking…';
			api( '/checks', { plan: c.getAttribute( 'data-forj-checks' ) } ).then( function () {
				reload( 'Checks finished.' );
			} ).catch( function ( err ) {
				reload( err.message, true );
			} );
			return;
		}
		// Test a site.
		var t = e.target.closest( '[data-forj-test]' );
		if ( t ) {
			var id2 = t.getAttribute( 'data-forj-test' ),
				out = document.querySelector( '[data-forj-test-out="' + id2 + '"]' );
			out.textContent = 'Testing…';
			api( '/site/test', { site: id2 } ).then( function ( res ) {
				out.textContent = 'Reached ' + res.info.name + ' · WordPress ' + res.info.wp + ' · Forj ' + res.info.forj;
			} ).catch( function ( err ) {
				out.textContent = err.message;
			} );
			return;
		}
		// Copy the key.
		if ( e.target.closest( '[data-forj-copy]' ) ) {
			var k = document.querySelector( '[data-forj-key]' ),
				btn = e.target.closest( '[data-forj-copy]' );
			navigator.clipboard.writeText( k.textContent ).then( function () {
				btn.textContent = 'Copied';
			} );
		}
	} );
}() );
