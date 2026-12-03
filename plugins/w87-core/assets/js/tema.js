/**
 * W87 Tema screens: the Universal Preview (dialog, inline panes and card
 * thumbnails all use the same signed preview link from one AJAX call),
 * pattern filters and the Activate dialog. Previews are read-only.
 */
( function () {
	'use strict';

	var cfg = window.w87Tema || {};
	var DEVICES = { desktop: 1440, tablet: 834, mobile: 390 };

	function settingsData() {
		var form = document.getElementById( 'w87-tema-settings-form' );
		var out = [];
		if ( ! form ) {
			return out;
		}
		var groups = { components: false, brand: false };
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( ! el.name || el.name.indexOf( 'tema[' ) !== 0 ) {
				return;
			}
			if ( ( el.type === 'checkbox' || el.type === 'radio' ) && ! el.checked ) {
				return;
			}
			var name = 'settings' + el.name.slice( 4 );
			out.push( [ name, el.value ] );
			Object.keys( groups ).forEach( function ( g ) {
				if ( el.name.indexOf( 'tema[' + g + ']' ) === 0 ) {
					groups[ g ] = true;
				}
			} );
		} );
		// An empty group means everything in it is switched off.
		Object.keys( groups ).forEach( function ( g ) {
			if ( ! groups[ g ] ) {
				out.push( [ 'settings[' + g + '][none]', '1' ] );
			}
		} );
		return out;
	}

	// One request for every kind of preview.
	function previewUrl( req, withSettings ) {
		var body = new URLSearchParams();
		body.append( 'action', 'w87_tema_preview' );
		body.append( '_ajax_nonce', cfg.nonce );
		[ 'type', 'id', 'page', 'look' ].forEach( function ( k ) {
			if ( req[ k ] ) {
				body.append( k, req[ k ] );
			}
		} );
		if ( withSettings ) {
			settingsData().forEach( function ( pair ) {
				body.append( pair[ 0 ], pair[ 1 ] );
			} );
		}
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( json && json.data && json.data.message ? json.data.message : cfg.failed );
				}
				return json.data.url;
			} );
	}

	// A frame that renders the page at a real device width and scales it to fit.
	function Frame( host, opts ) {
		this.host = host;
		this.opts = opts || {};
		this.device = this.opts.device || 'desktop';
		this.wrap = document.createElement( 'div' );
		this.wrap.className = 'w87-tema-frame';
		this.iframe = document.createElement( 'iframe' );
		this.iframe.setAttribute( 'title', this.opts.title || 'Preview' );
		this.iframe.setAttribute( 'tabindex', this.opts.interactive ? '0' : '-1' );
		this.iframe.setAttribute( 'loading', 'lazy' );
		this.msg = document.createElement( 'p' );
		this.msg.className = 'w87-tema-frame__msg';
		this.msg.textContent = cfg.loading;
		this.wrap.appendChild( this.iframe );
		this.wrap.appendChild( this.msg );
		host.appendChild( this.wrap );
		var self = this;
		this.iframe.addEventListener( 'load', function () {
			if ( self.iframe.src ) {
				self.wrap.classList.add( 'is-ready' );
			}
		} );
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( function () {
				self.fit();
			} ).observe( host );
		}
	}
	Frame.prototype.fit = function () {
		var w = DEVICES[ this.device ] || 1440;
		var avail = this.host.clientWidth;
		var scale = Math.min( 1, avail / w );
		var h = this.opts.fixedHeight ? this.host.clientHeight / scale : ( this.host.clientHeight || avail * 0.62 ) / scale;
		this.iframe.style.width = w + 'px';
		this.iframe.style.height = Math.max( 200, h ) + 'px';
		this.iframe.style.transform = 'scale(' + scale + ')';
		this.wrap.style.width = w * scale + 'px';
		this.wrap.dataset.device = this.device;
	};
	Frame.prototype.load = function ( url ) {
		this.wrap.classList.remove( 'is-ready', 'is-error' );
		this.msg.textContent = cfg.loading;
		this.url = url;
		this.iframe.src = url;
		this.fit();
	};
	Frame.prototype.error = function ( text ) {
		this.wrap.classList.add( 'is-error' );
		this.msg.textContent = text;
	};
	Frame.prototype.setDevice = function ( d ) {
		this.device = d;
		this.fit();
	};

	function segButtons( root, attr, onPick ) {
		root.querySelectorAll( '[' + attr + ']' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				root.querySelectorAll( '[' + attr + ']' ).forEach( function ( x ) {
					x.classList.toggle( 'is-on', x === b );
					x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
				} );
				onPick( b.getAttribute( attr ) );
			} );
		} );
	}

	/* ---------- The dialog ---------- */
	var dlg = document.getElementById( 'w87-tema-pv' );
	var dlgFrame = null;
	var dlgReq = null;
	var dlgSettings = false;
	var lastFocus = null;

	function loadDialog() {
		var openLink = dlg.querySelector( '[data-tema-open]' );
		previewUrl( dlgReq, dlgSettings ).then( function ( url ) {
			dlgFrame.load( url );
			openLink.href = url;
		} ).catch( function ( e ) {
			dlgFrame.error( e.message );
		} );
	}

	function openDialog( req, title, withSettings ) {
		if ( ! dlg ) {
			return;
		}
		lastFocus = document.activeElement;
		dlgReq = Object.assign( { look: 'noto' }, req );
		dlgSettings = !! withSettings;
		dlg.querySelector( '#w87-tema-pv-title' ).textContent = title || '';
		dlg.querySelectorAll( '[data-tema-look]' ).forEach( function ( b ) {
			b.classList.toggle( 'is-on', b.getAttribute( 'data-tema-look' ) === 'noto' );
		} );
		dlg.hidden = false;
		document.documentElement.classList.add( 'w87-tema-noscroll' );
		var stage = dlg.querySelector( '[data-tema-stage]' );
		stage.innerHTML = '';
		dlgFrame = new Frame( stage, { device: 'desktop', interactive: true, fixedHeight: true, title: title } );
		dlg.querySelectorAll( '[data-tema-device]' ).forEach( function ( b ) {
			b.classList.toggle( 'is-on', b.getAttribute( 'data-tema-device' ) === 'desktop' );
		} );
		loadDialog();
		dlg.querySelector( '[data-tema-close]' ).focus();
	}

	function closeDialog() {
		dlg.hidden = true;
		dlg.querySelector( '[data-tema-stage]' ).innerHTML = '';
		document.documentElement.classList.remove( 'w87-tema-noscroll' );
		if ( lastFocus ) {
			lastFocus.focus();
		}
	}

	if ( dlg ) {
		segButtons( dlg, 'data-tema-device', function ( d ) {
			if ( dlgFrame ) {
				dlgFrame.setDevice( d );
			}
		} );
		segButtons( dlg, 'data-tema-look', function ( look ) {
			dlgReq.look = look;
			loadDialog();
		} );
		dlg.querySelector( '[data-tema-close]' ).addEventListener( 'click', closeDialog );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! dlg.hidden ) {
				closeDialog();
			}
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest && e.target.closest( '[data-tema-preview]' );
		if ( t ) {
			e.preventDefault();
			try {
				openDialog( JSON.parse( t.getAttribute( 'data-tema-preview' ) ), t.getAttribute( 'data-tema-title' ) );
			} catch ( x ) {}
			return;
		}
		var s = e.target.closest && e.target.closest( '[data-tema-preview-settings]' );
		if ( s ) {
			e.preventDefault();
			openDialog( { type: 'site' }, s.getAttribute( 'data-tema-title' ), true );
		}
	} );

	/* ---------- Inline panes ---------- */
	document.querySelectorAll( '[data-tema-pane]' ).forEach( function ( pane ) {
		var req;
		try {
			req = JSON.parse( pane.getAttribute( 'data-tema-pane' ) );
		} catch ( x ) {
			return;
		}
		var withSettings = pane.hasAttribute( 'data-tema-with-settings' );
		var holder = document.createElement( 'div' );
		holder.className = 'w87-tema-pane__view';
		pane.appendChild( holder );
		var frame = new Frame( holder, { device: pane.getAttribute( 'data-tema-device' ) || 'desktop', title: 'Preview' } );
		var load = function () {
			previewUrl( req, withSettings ).then( function ( url ) {
				frame.load( url );
			} ).catch( function ( e ) {
				frame.error( e.message );
			} );
		};
		if ( pane.hasAttribute( 'data-tema-controls' ) ) {
			var bar = document.createElement( 'div' );
			bar.className = 'w87-tema-seg is-pane';
			bar.setAttribute( 'role', 'group' );
			[ 'desktop', 'tablet', 'mobile' ].forEach( function ( d, i ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.textContent = d.charAt( 0 ).toUpperCase() + d.slice( 1 );
				b.setAttribute( 'data-pane-device', d );
				if ( i === 0 ) {
					b.className = 'is-on';
				}
				bar.appendChild( b );
			} );
			pane.appendChild( bar );
			segButtons( bar, 'data-pane-device', function ( d ) {
				frame.setDevice( d );
			} );
		}
		load();
		if ( withSettings ) {
			var form = document.getElementById( 'w87-tema-settings-form' );
			var timer = null;
			if ( form ) {
				form.addEventListener( 'change', function () {
					clearTimeout( timer );
					timer = setTimeout( load, 500 );
				} );
			}
		}
	} );

	/* ---------- Card thumbnails: real renders, loaded as they scroll in ---------- */
	var queue = [];
	var running = 0;
	function next() {
		if ( running >= 3 || ! queue.length ) {
			return;
		}
		var el = queue.shift();
		running++;
		var frame = new Frame( el, { device: 'desktop', title: 'Thumbnail' } );
		var done = function () {
			running--;
			next();
		};
		previewUrl( JSON.parse( el.getAttribute( 'data-tema-thumb' ) ), false ).then( function ( url ) {
			frame.iframe.addEventListener( 'load', done, { once: true } );
			frame.load( url );
		} ).catch( function ( e ) {
			frame.error( e.message );
			done();
		} );
		next();
	}
	var thumbs = document.querySelectorAll( '[data-tema-thumb]' );
	if ( thumbs.length ) {
		var io = 'IntersectionObserver' in window ? new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( en ) {
				if ( en.isIntersecting ) {
					io.unobserve( en.target );
					queue.push( en.target );
					next();
				}
			} );
		}, { rootMargin: '200px' } ) : null;
		thumbs.forEach( function ( el ) {
			if ( io ) {
				io.observe( el );
			} else {
				queue.push( el );
			}
		} );
		next();
	}

	/* ---------- Pattern filters ---------- */
	document.querySelectorAll( '[data-tema-filter]' ).forEach( function ( box ) {
		var q = box.querySelector( '[data-tema-q]' );
		var cat = '';
		var empty = box.querySelector( '[data-tema-empty]' );
		var apply = function () {
			var term = q ? q.value.trim().toLowerCase() : '';
			var shown = 0;
			box.querySelectorAll( '[data-tema-item]' ).forEach( function ( it ) {
				var ok = ( ! cat || it.getAttribute( 'data-cat' ) === cat ) && ( ! term || it.getAttribute( 'data-q' ).indexOf( term ) > -1 );
				it.hidden = ! ok;
				shown += ok ? 1 : 0;
			} );
			if ( empty ) {
				empty.hidden = shown > 0;
			}
		};
		segButtons( box, 'data-tema-cat', function ( c ) {
			cat = c;
			apply();
		} );
		if ( q ) {
			q.addEventListener( 'input', apply );
		}
	} );

	/* ---------- Activate dialog ---------- */
	var act = document.getElementById( 'w87-tema-activate-dialog' );
	if ( act ) {
		document.querySelectorAll( '[data-tema-activate]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				act.hidden = false;
				act.querySelector( 'button[type="submit"]' ).focus();
			} );
		} );
		act.querySelectorAll( '[data-tema-dialog-close]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				act.hidden = true;
			} );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! act.hidden ) {
				act.hidden = true;
			}
		} );
		if ( location.hash === '#w87-tema-activate' ) {
			act.hidden = false;
		}
	}
}() );
