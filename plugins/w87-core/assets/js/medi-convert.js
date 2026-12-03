/**
 * W87 Medi > Convert: small extras around the converter's own admin.js.
 * Quality readout, the video auto toggle, and the large video upload, which
 * sends a file in pieces to the converter's own AJAX actions.
 */
( function () {
	'use strict';

	var cfg = window.w87Convert || {};
	var t = cfg.i18n || {};

	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s || '' ).replace( /%(\d)\$s|%[sd]/g, function ( m, n ) {
			return String( n ? args[ n - 1 ] : args[ i++ ] );
		} );
	}

	// Quality readout.
	var range = document.querySelector( '[data-cv-range]' );
	var out = document.querySelector( '[data-cv-out]' );
	if ( range && out ) {
		range.addEventListener( 'input', function () {
			out.textContent = range.value;
		} );
	}

	// The video auto toggle saves as soon as it changes.
	Array.prototype.forEach.call( document.querySelectorAll( '[data-cv-autosubmit]' ), function ( form ) {
		form.addEventListener( 'change', function () {
			form.submit();
		} );
	} );

	// Large video upload.
	var box = document.querySelector( '[data-cv-upload]' );
	if ( ! box || ! cfg.chunk || ! window.fetch ) {
		return;
	}
	var input = box.querySelector( '[data-cv-file]' );
	var go = box.querySelector( '[data-cv-go]' );
	var cancel = box.querySelector( '[data-cv-cancel]' );
	var bar = box.querySelector( '[data-cv-bar]' );
	var fill = box.querySelector( '[data-cv-fill]' );
	var msg = box.querySelector( '[data-cv-msg]' );
	var stop = false;
	var busy = false;

	function mb( b ) {
		return ( b / 1048576 ).toFixed( 1 ) + ' MB';
	}
	function say( text, bad ) {
		msg.textContent = text;
		msg.classList.toggle( 'is-bad', !! bad );
	}
	function post( fields ) {
		var fd = new FormData();
		fd.append( 'nonce', cfg.nonce );
		Object.keys( fields ).forEach( function ( k ) {
			fd.append( k, fields[ k ] );
		} );
		return fetch( cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json().catch( function () {
					throw new Error( t.failed + ' (' + r.status + ')' );
				} );
			} )
			.then( function ( j ) {
				if ( ! j || ! j.success ) {
					throw new Error( ( j && j.data && j.data.message ) || t.failed );
				}
				return j.data;
			} );
	}
	function wait( ms ) {
		return new Promise( function ( r ) {
			setTimeout( r, ms );
		} );
	}
	function sendPiece( base, offset, blob, attempt ) {
		attempt = attempt || 1;
		var d = Object.assign( { action: 'w87c_video_chunk', offset: offset }, base );
		d.chunk = blob;
		return post( d ).catch( function ( e ) {
			if ( stop || attempt >= 4 ) {
				throw e;
			}
			say( fmt( t.retrying, attempt ) );
			return wait( 2000 * attempt ).then( function () {
				return sendPiece( base, offset, blob, attempt + 1 );
			} );
		} );
	}

	input.addEventListener( 'change', function () {
		var f = input.files[ 0 ];
		go.disabled = ! f;
		if ( ! f ) {
			say( '' );
			return;
		}
		if ( ! /\.(mp4|m4v|mov)$/i.test( f.name ) ) {
			go.disabled = true;
			say( t.pick, true );
			return;
		}
		if ( f.size > cfg.max ) {
			go.disabled = true;
			say( t.tooBig, true );
			return;
		}
		say( f.name + ' (' + mb( f.size ) + ')' );
	} );

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( busy ) {
			e.preventDefault();
			e.returnValue = t.leave;
		}
	} );

	cancel.addEventListener( 'click', function () {
		stop = true;
	} );

	go.addEventListener( 'click', function () {
		var f = input.files[ 0 ];
		if ( ! f || busy ) {
			return;
		}
		busy = true;
		stop = false;
		go.disabled = true;
		input.disabled = true;
		cancel.hidden = false;
		bar.hidden = false;
		fill.style.width = '0';
		var id = ( Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2 ) + Math.random().toString( 36 ).slice( 2 ) ).replace( /[^a-z0-9]/g, '' ).slice( 0, 32 );
		var base = { upload_id: id, name: f.name, total: f.size };
		var off = 0;

		function next() {
			if ( stop ) {
				return Promise.reject( new Error( t.cancelled ) );
			}
			if ( off >= f.size ) {
				return Promise.resolve();
			}
			var end = Math.min( off + cfg.chunk, f.size );
			return sendPiece( base, off, f.slice( off, end ) ).then( function () {
				off = end;
				fill.style.width = ( ( end / f.size ) * 100 ).toFixed( 1 ) + '%';
				say( fmt( t.uploading, mb( end ), mb( f.size ) ) );
				return next();
			} );
		}

		next()
			.then( function () {
				say( t.adding );
				var title = f.name.replace( /\.[^.]+$/, '' ).replace( /[_-]+/g, ' ' );
				return post( Object.assign( { action: 'w87c_video_finish', title: title }, base ) );
			} )
			.then( function ( res ) {
				busy = false;
				say( fmt( t.done, res.title ) );
				setTimeout( function () {
					window.location.hash = 'w87c-videos';
					window.location.reload();
				}, 1500 );
			} )
			.catch( function ( e ) {
				busy = false;
				say( e.message, true );
				go.disabled = false;
				input.disabled = false;
				cancel.hidden = true;
			} );
	} );
}() );
