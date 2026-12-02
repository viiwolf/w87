/**
 * W87 Sona Playlists screen. A playlist is a Medi folder; this screen orders
 * its audio files and sets how players use it. Everything is saved on the
 * folder through w87/v1/medi/playlists.
 *
 * @package W87Core
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-w87-playlists]' );
	if ( ! root || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}
	var api = window.wp.apiFetch;
	var cfg = window.w87Playlists || {};
	var t = cfg.i18n || {};
	var $ = {
		lists: root.querySelector( '[data-pl-lists]' ),
		add: root.querySelector( '[data-pl-new]' ),
		main: root.querySelector( '[data-pl-main]' ),
		side: root.querySelector( '[data-pl-side]' )
	};
	var KEY = 'w87-pl-open';
	var state = { lists: [], canSite: false, id: 0, cur: null, order: [], set: null, site: false, dirty: false };
	var audio = new Audio();
	var playing = { queue: [], at: -1 };

	var ICON = {
		play: '<path d="m8 5 11 7-11 7z" fill="currentColor"/>',
		pause: '<path d="M8 5v14M16 5v14"/>',
		shuffle: '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		grip: '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
		dots: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
		folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" fill="currentColor" stroke="none"/>',
		copy: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>'
	};

	function icon( name ) {
		return '<svg class="w87-i" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + ICON[ name ] + '</svg>';
	}

	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function store( value ) {
		try {
			if ( undefined === value ) {
				return window.localStorage.getItem( KEY );
			}
			window.localStorage.setItem( KEY, String( value ) );
		} catch ( e ) {}
		return null;
	}

	function count( n ) {
		return 1 === n ? t.oneTrack : String( t.tracks || '%d' ).replace( '%d', n );
	}

	function notice( text, kind ) {
		var old = root.parentNode.querySelector( '.w87-pl__notice' );
		if ( old ) {
			old.remove();
		}
		if ( ! text ) {
			return;
		}
		var n = document.createElement( 'p' );
		n.className = 'w87-pl__notice w87-note' + ( 'error' === kind ? ' is-error' : '' );
		n.setAttribute( 'role', 'error' === kind ? 'alert' : 'status' );
		n.textContent = text;
		root.parentNode.insertBefore( n, root );
	}

	function failed( err ) {
		notice( ( err && err.message ) || t.error, 'error' );
	}

	/* Playlists column ------------------------------------------------- */

	function loadLists( select ) {
		return api( { path: '/w87/v1/medi/playlists' } ).then( function ( res ) {
			state.lists = res.playlists || [];
			state.canSite = !! res.canSite;
			var ids = state.lists.map( function ( p ) { return p.id; } );
			var want = select || parseInt( store(), 10 ) || 0;
			if ( ids.indexOf( want ) < 0 ) {
				var site = state.lists.filter( function ( p ) { return p.site; } )[ 0 ];
				want = site ? site.id : ( ids[ 0 ] || 0 );
			}
			renderLists( want );
			if ( want ) {
				open( want );
			} else {
				$.main.innerHTML = '<p class="w87-pl__empty">' + esc( t.empty ) + '</p>';
				$.side.innerHTML = '';
			}
		} ).catch( failed );
	}

	function renderLists( active ) {
		if ( ! state.lists.length ) {
			$.lists.innerHTML = '<li class="w87-pl__wait">' + esc( t.empty ) + '</li>';
			return;
		}
		$.lists.innerHTML = state.lists.map( function ( p ) {
			var on = p.id === active;
			return '<li><button type="button" class="w87-pl__item' + ( on ? ' is-active' : '' ) + '" data-pl-open="' + p.id + '"' + ( on ? ' aria-current="true"' : '' ) + '>' +
				'<span class="w87-pl__fi">' + icon( 'folder' ) + '</span><span class="w87-pl__nm">' + esc( p.name ) +
				'<small>' + esc( count( p.count ) ) + ' · ' + esc( p.length ) + '</small></span></button></li>';
		} ).join( '' );
	}

	$.lists.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-pl-open]' );
		if ( ! b ) {
			return;
		}
		var id = parseInt( b.getAttribute( 'data-pl-open' ), 10 );
		if ( id !== state.id && ( ! state.dirty || window.confirm( t.unsaved ) ) ) {
			renderLists( id );
			open( id );
		}
	} );

	function renderNew( form ) {
		if ( ! form ) {
			$.add.innerHTML = '<button type="button" class="w87-btn w87-btn--ghost w87-pl__new" data-pl-new-open>' + icon( 'plus' ) + '<span>' + esc( t.newFolder ) + '</span></button>';
			return;
		}
		$.add.innerHTML = '<form class="w87-pl__newform" data-pl-new-form><label class="screen-reader-text" for="w87-pl-name">' + esc( t.folderName ) + '</label>' +
			'<input id="w87-pl-name" class="w87-input" type="text" maxlength="80" placeholder="' + esc( t.folderName ) + '" required>' +
			'<span><button type="submit" class="w87-btn w87-btn--primary">' + esc( t.create ) + '</button><button type="button" class="w87-btn w87-btn--ghost" data-pl-new-cancel>' + esc( t.cancel ) + '</button></span></form>';
		$.add.querySelector( 'input' ).focus();
	}

	$.add.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-pl-new-open]' ) ) {
			renderNew( true );
		} else if ( e.target.closest( '[data-pl-new-cancel]' ) ) {
			renderNew( false );
		}
	} );
	$.add.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var name = $.add.querySelector( 'input' ).value.trim();
		if ( ! name ) {
			return;
		}
		api( { path: '/w87/v1/medi/folders', method: 'POST', data: { name: name } } ).then( function () {
			renderNew( false );
			notice( t.created );
		} ).catch( failed );
	} );

	/* Open playlist ---------------------------------------------------- */

	function open( id ) {
		stop();
		state.id = id;
		store( id );
		return api( { path: '/w87/v1/medi/playlists/' + id } ).then( show ).catch( failed );
	}

	function show( p ) {
		state.cur = p;
		state.order = p.tracks.map( function ( x ) { return x.id; } );
		state.set = { sort: p.settings.sort, autoplay: p.settings.autoplay, subfolders: p.settings.subfolders };
		state.site = !! p.site;
		state.dirty = false;
		renderMain();
		renderSide();
	}

	function track( id ) {
		return state.cur.tracks.filter( function ( x ) { return x.id === id; } )[ 0 ];
	}

	function cover( p ) {
		var art = p.tracks.filter( function ( x ) { return x.poster_url; } )[ 0 ];
		if ( art ) {
			return '<img src="' + esc( art.poster_url ) + '" alt="">';
		}
		var h = [ 30, 55, 80, 45, 95, 60, 35, 70, 90, 50, 25, 65, 85, 40, 75, 55, 30, 60, 95, 45, 70, 35, 80, 50 ];
		return '<span class="w87-pl__wave" aria-hidden="true">' + h.map( function ( v ) { return '<i style="height:' + v + '%"></i>'; } ).join( '' ) + '</span>';
	}

	function renderMain() {
		var p = state.cur;
		var manual = 'manual' === state.set.sort;
		var meta = [ count( p.count ), p.length ];
		if ( p.updated ) {
			meta.push( String( t.updated ).replace( '%s', p.updated ) );
		}
		var lib = cfg.library + ( cfg.library.indexOf( '?' ) > -1 ? '&' : '?' ) + 'folder=' + p.id;
		$.main.innerHTML =
			'<div class="w87-pl__hero"><div class="w87-pl__cover">' + cover( p ) + '</div><div class="w87-pl__hm">' +
				'<span class="w87-pl__kick">' + esc( t.folder ) + ' · ' + esc( p.path ) + '</span>' +
				'<h2>' + esc( p.name ) + '</h2><p>' + esc( meta.join( ' · ' ) ) + '</p>' +
				'<div class="w87-pl__acts">' +
					'<button type="button" class="w87-btn w87-pl__play" data-pl-play' + ( p.tracks.length ? '' : ' disabled' ) + '>' + icon( 'play' ) + '<span>' + esc( t.play ) + '</span></button>' +
					'<button type="button" class="w87-btn w87-btn--ghost" data-pl-shuffle' + ( p.tracks.length ? '' : ' disabled' ) + '>' + icon( 'shuffle' ) + '<span>' + esc( t.shuffle ) + '</span></button>' +
					'<a class="w87-btn w87-btn--ghost" href="' + esc( lib ) + '">' + icon( 'plus' ) + '<span>' + esc( t.addTracks ) + '</span></a>' +
				'</div></div></div>' +
			( p.tracks.length ?
				'<div class="w87-pl__th" aria-hidden="true"><span></span><span>#</span><span></span><span>' + esc( t.title ) + '</span><span>' + esc( t.length ) + '</span><span></span></div>' +
				'<ol class="w87-pl__tracks' + ( manual ? ' is-manual' : '' ) + '" data-pl-tracks>' + state.order.map( row ).join( '' ) + '</ol>' +
				'<p class="w87-pl__more">' + esc( manual ? t.orderNote : t.sortedNote ) + '</p>'
				: '<p class="w87-pl__empty">' + esc( t.noTracks ) + '</p>' ) +
			'<p class="w87-pl__more w87-pl__preview">' + esc( t.preview ) + '</p>';
		markPlaying();
	}

	function row( id, i ) {
		var x = track( id );
		var manual = 'manual' === state.set.sort;
		var art = x.poster_url ? '<img src="' + esc( x.poster_url ) + '" alt="">' : '';
		return '<li class="w87-pl__tr" data-id="' + id + '"' + ( manual ? ' draggable="true" tabindex="0" aria-label="' + esc( x.title + '. ' + t.drag ) + '"' : '' ) + '>' +
			'<span class="w87-pl__grip">' + ( manual ? icon( 'grip' ) : '' ) + '</span>' +
			'<span class="w87-pl__no" data-no="' + ( i + 1 ) + '">' + ( i + 1 ) + '</span>' +
			'<button type="button" class="w87-pl__art" data-pl-track="' + id + '" style="--h:' + ( ( id * 47 ) % 360 ) + '">' + art + '<span class="screen-reader-text">' + esc( t.play + ': ' + x.title ) + '</span></button>' +
			'<span class="w87-pl__tt">' + esc( x.title ) + ( x.artist ? '<small>' + esc( x.artist ) + '</small>' : '' ) + '</span>' +
			'<span class="w87-pl__du">' + esc( x.duration || '' ) + '</span>' +
			'<span class="w87-pl__mo"><button type="button" class="w87-pl__mob" data-pl-menu="' + id + '" aria-haspopup="true" aria-expanded="false" title="' + esc( t.more ) + '">' + icon( 'dots' ) + '<span class="screen-reader-text">' + esc( t.more ) + '</span></button></span>' +
			'</li>';
	}

	function renumber() {
		var rows = $.main.querySelectorAll( '.w87-pl__tr' );
		state.order = [];
		rows.forEach( function ( r, i ) {
			state.order.push( parseInt( r.getAttribute( 'data-id' ), 10 ) );
			var no = r.querySelector( '.w87-pl__no' );
			no.setAttribute( 'data-no', i + 1 );
		} );
		markPlaying();
	}

	function dirty() {
		state.dirty = true;
		var b = $.side.querySelector( '[data-pl-save]' );
		if ( b ) {
			b.classList.add( 'is-dirty' );
		}
	}

	function move( id, to ) {
		var list = $.main.querySelector( '[data-pl-tracks]' );
		var r = list && list.querySelector( '[data-id="' + id + '"]' );
		if ( ! r ) {
			return;
		}
		var rows = Array.prototype.slice.call( list.children );
		var from = rows.indexOf( r );
		to = Math.max( 0, Math.min( rows.length - 1, to ) );
		if ( from === to ) {
			return;
		}
		list.removeChild( r );
		list.insertBefore( r, list.children[ to ] || null );
		r.focus();
		renumber();
		dirty();
	}

	/* Drag and keyboard reordering ------------------------------------- */

	var dragging = null;
	$.main.addEventListener( 'dragstart', function ( e ) {
		var r = e.target.closest && e.target.closest( '.w87-pl__tr[draggable]' );
		if ( ! r ) {
			return;
		}
		dragging = r;
		r.classList.add( 'is-drag' );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', r.getAttribute( 'data-id' ) );
	} );
	$.main.addEventListener( 'dragover', function ( e ) {
		var r = dragging && e.target.closest( '.w87-pl__tr' );
		if ( ! r || r === dragging ) {
			return;
		}
		e.preventDefault();
		var box = r.getBoundingClientRect();
		r.parentNode.insertBefore( dragging, e.clientY > box.top + box.height / 2 ? r.nextSibling : r );
	} );
	$.main.addEventListener( 'drop', function ( e ) {
		if ( dragging ) {
			e.preventDefault();
		}
	} );
	$.main.addEventListener( 'dragend', function () {
		if ( ! dragging ) {
			return;
		}
		dragging.classList.remove( 'is-drag' );
		dragging = null;
		var before = state.order.join( ',' );
		renumber();
		if ( state.order.join( ',' ) !== before ) {
			dirty();
		}
	} );
	$.main.addEventListener( 'keydown', function ( e ) {
		var r = e.target.classList && e.target.classList.contains( 'w87-pl__tr' ) ? e.target : null;
		if ( ! r || ! e.altKey || ( 'ArrowUp' !== e.key && 'ArrowDown' !== e.key ) ) {
			return;
		}
		e.preventDefault();
		var id = parseInt( r.getAttribute( 'data-id' ), 10 );
		move( id, state.order.indexOf( id ) + ( 'ArrowUp' === e.key ? -1 : 1 ) );
	} );

	/* Track menu ------------------------------------------------------- */

	function closeMenu() {
		var m = root.querySelector( '.w87-pl__menu' );
		if ( m ) {
			var b = root.querySelector( '[data-pl-menu][aria-expanded="true"]' );
			if ( b ) {
				b.setAttribute( 'aria-expanded', 'false' );
			}
			m.remove();
		}
	}

	function openMenu( btn ) {
		closeMenu();
		var id = parseInt( btn.getAttribute( 'data-pl-menu' ), 10 );
		var x = track( id );
		var manual = 'manual' === state.set.sort;
		var items = [];
		if ( manual ) {
			items.push( [ 'top', t.toTop ], [ 'up', t.moveUp ], [ 'down', t.moveDown ], [ 'bottom', t.toBottom ] );
		}
		var m = document.createElement( 'div' );
		m.className = 'w87-pl__menu';
		m.setAttribute( 'role', 'menu' );
		m.innerHTML = items.map( function ( it ) {
			return '<button type="button" role="menuitem" data-pl-do="' + it[ 0 ] + '" data-id="' + id + '">' + esc( it[ 1 ] ) + '</button>';
		} ).join( '' ) +
			( x.edit_url ? '<a role="menuitem" href="' + esc( x.edit_url ) + '">' + esc( t.edit ) + '</a>' : '' ) +
			( x.can_edit ? '<button type="button" role="menuitem" class="is-danger" data-pl-do="remove" data-id="' + id + '">' + esc( t.remove ) + '</button>' : '' );
		btn.parentNode.appendChild( m );
		btn.setAttribute( 'aria-expanded', 'true' );
		var first = m.querySelector( 'button, a' );
		if ( first ) {
			first.focus();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '.w87-pl__menu, [data-pl-menu]' ) ) {
			closeMenu();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && root.querySelector( '.w87-pl__menu' ) ) {
			var b = root.querySelector( '[data-pl-menu][aria-expanded="true"]' );
			closeMenu();
			if ( b ) {
				b.focus();
			}
		}
	} );

	$.main.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		if ( b.hasAttribute( 'data-pl-menu' ) ) {
			if ( 'true' === b.getAttribute( 'aria-expanded' ) ) {
				closeMenu();
			} else {
				openMenu( b );
			}
		} else if ( b.hasAttribute( 'data-pl-do' ) ) {
			var id = parseInt( b.getAttribute( 'data-id' ), 10 );
			var at = state.order.indexOf( id );
			var what = b.getAttribute( 'data-pl-do' );
			closeMenu();
			if ( 'remove' === what ) {
				remove( id );
			} else {
				move( id, { top: 0, up: at - 1, down: at + 1, bottom: state.order.length - 1 }[ what ] );
			}
		} else if ( b.hasAttribute( 'data-pl-play' ) ) {
			if ( playing.at > -1 && ! audio.paused ) {
				audio.pause();
			} else if ( playing.at > -1 ) {
				audio.play().catch( function () {} );
			} else {
				start( state.order.slice(), 0 );
			}
		} else if ( b.hasAttribute( 'data-pl-shuffle' ) ) {
			var q = state.order.slice();
			for ( var i = q.length - 1; i > 0; i-- ) {
				var j = Math.floor( Math.random() * ( i + 1 ) );
				var tmp = q[ i ];
				q[ i ] = q[ j ];
				q[ j ] = tmp;
			}
			start( q, 0 );
		} else if ( b.hasAttribute( 'data-pl-track' ) ) {
			var tid = parseInt( b.getAttribute( 'data-pl-track' ), 10 );
			if ( playing.queue[ playing.at ] === tid ) {
				if ( audio.paused ) {
					audio.play().catch( function () {} );
				} else {
					audio.pause();
				}
			} else {
				start( state.order.slice(), state.order.indexOf( tid ) );
			}
		}
	} );

	function remove( id ) {
		api( { path: '/w87/v1/medi/playlists/' + state.id, method: 'POST', data: { remove: [ id ] } } ).then( function ( p ) {
			show( p );
			notice( t.removed );
			return loadListsQuiet();
		} ).catch( failed );
	}

	function loadListsQuiet() {
		return api( { path: '/w87/v1/medi/playlists' } ).then( function ( res ) {
			state.lists = res.playlists || [];
			renderLists( state.id );
		} );
	}

	/* Preview playback (this page only) -------------------------------- */

	function start( queue, at ) {
		playing.queue = queue;
		playing.at = at;
		load();
	}

	function load() {
		var x = track( playing.queue[ playing.at ] );
		if ( ! x ) {
			stop();
			return;
		}
		audio.src = x.url;
		audio.play().catch( function () {} );
		markPlaying();
	}

	function stop() {
		audio.pause();
		audio.removeAttribute( 'src' );
		playing.queue = [];
		playing.at = -1;
		markPlaying();
	}

	audio.addEventListener( 'ended', function () {
		if ( state.set && state.set.autoplay && playing.at < playing.queue.length - 1 ) {
			playing.at++;
			load();
		} else {
			stop();
		}
	} );
	audio.addEventListener( 'play', markPlaying );
	audio.addEventListener( 'pause', markPlaying );

	function markPlaying() {
		var now = playing.at > -1 ? playing.queue[ playing.at ] : 0;
		var on = now && ! audio.paused;
		$.main.querySelectorAll( '.w87-pl__tr' ).forEach( function ( r ) {
			var is = parseInt( r.getAttribute( 'data-id' ), 10 ) === now;
			r.classList.toggle( 'is-now', !! is );
			var no = r.querySelector( '.w87-pl__no' );
			no.innerHTML = is && on ? '<span class="w87-pl__eq" aria-hidden="true"><i></i><i></i><i></i></span>' : esc( no.getAttribute( 'data-no' ) );
		} );
		var b = $.main.querySelector( '[data-pl-play]' );
		if ( b ) {
			b.innerHTML = icon( on ? 'pause' : 'play' ) + '<span>' + esc( on ? t.pause : t.play ) + '</span>';
		}
	}

	/* Settings column -------------------------------------------------- */

	function toggle( key, label, on, disabled, note ) {
		return '<div class="w87-pl__f"><span id="w87-pl-' + key + '">' + esc( label ) + ( note ? '<small>' + esc( note ) + '</small>' : '' ) + '</span>' +
			'<button type="button" class="w87-pl__tg' + ( on ? ' is-on' : '' ) + '" role="switch" aria-checked="' + ( on ? 'true' : 'false' ) + '" aria-labelledby="w87-pl-' + key + '" data-pl-tg="' + key + '"' + ( disabled ? ' disabled' : '' ) + '><i></i></button></div>';
	}

	function renderSide() {
		var p = state.cur;
		var s = state.set;
		var sorts = [ [ 'manual', t.manual ], [ 'newest', t.newest ], [ 'oldest', t.oldest ], [ 'title', t.byTitle ] ];
		var lib = cfg.library + ( cfg.library.indexOf( '?' ) > -1 ? '&' : '?' ) + 'folder=' + p.id;
		$.side.innerHTML =
			'<h3 class="w87-pl__h">' + esc( t.settings ) + '</h3>' +
			'<div class="w87-pl__f"><label for="w87-pl-sort">' + esc( t.order ) + '</label><select id="w87-pl-sort" class="w87-input" data-pl-sort>' +
				sorts.map( function ( o ) { return '<option value="' + o[ 0 ] + '"' + ( o[ 0 ] === s.sort ? ' selected' : '' ) + '>' + esc( o[ 1 ] ) + '</option>'; } ).join( '' ) +
			'</select></div>' +
			toggle( 'site', t.site, state.site, ! state.canSite, state.canSite ? '' : t.siteAdmin ) +
			toggle( 'autoplay', t.autoplay, s.autoplay ) +
			toggle( 'subfolders', t.subfolders, s.subfolders ) +
			'<div class="w87-pl__emb"><h4>' + esc( t.place ) + '</h4><p>' + esc( t.blockHint ) + '</p>' +
				'<div class="w87-pl__code"><code>' + esc( p.shortcode ) + '</code><button type="button" class="w87-pl__copy" data-pl-copy title="' + esc( t.copy ) + '">' + icon( 'copy' ) + '<span class="screen-reader-text">' + esc( t.copy ) + '</span></button></div></div>' +
			( root.hasAttribute( 'data-no-sona' ) ? '<p class="w87-note">' + esc( t.noSona ) + '</p>' : '' ) +
			'<p class="w87-pl__src"><b>' + esc( t.sourceTitle ) + '</b> ' + esc( t.source ) + '</p>' +
			'<div class="w87-pl__btns"><button type="button" class="w87-btn w87-btn--primary" data-pl-save>' + esc( t.save ) + '</button>' +
			'<a class="w87-btn w87-btn--ghost" href="' + esc( lib ) + '">' + esc( t.openLibrary ) + '</a></div>';
	}

	$.side.addEventListener( 'change', function ( e ) {
		if ( e.target.hasAttribute( 'data-pl-sort' ) ) {
			state.set.sort = e.target.value;
			if ( 'manual' !== state.set.sort ) {
				state.order = sortLocal( state.set.sort );
			}
			renderMain();
			dirty();
		}
	} );

	function sortLocal( sort ) {
		var list = state.cur.tracks.slice();
		list.sort( function ( a, b ) {
			if ( 'title' === sort ) {
				return String( a.title ).localeCompare( String( b.title ) );
			}
			var c = String( a.date ).localeCompare( String( b.date ) );
			return 'newest' === sort ? -c : c;
		} );
		return list.map( function ( x ) { return x.id; } );
	}

	$.side.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		if ( b.hasAttribute( 'data-pl-tg' ) ) {
			var key = b.getAttribute( 'data-pl-tg' );
			var on = 'true' !== b.getAttribute( 'aria-checked' );
			b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			b.classList.toggle( 'is-on', on );
			if ( 'site' === key ) {
				state.site = on;
			} else {
				state.set[ key ] = on;
			}
			dirty();
		} else if ( b.hasAttribute( 'data-pl-copy' ) ) {
			var code = state.cur.shortcode;
			var done = function () {
				notice( t.copied );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( code ).then( done, function () {} );
			}
		} else if ( b.hasAttribute( 'data-pl-save' ) ) {
			save( b );
		}
	} );

	function save( btn ) {
		var data = {
			sort: state.set.sort,
			autoplay: state.set.autoplay,
			subfolders: state.set.subfolders
		};
		if ( 'manual' === state.set.sort ) {
			data.order = state.order;
		}
		if ( state.canSite ) {
			data.site = state.site;
		}
		btn.disabled = true;
		api( { path: '/w87/v1/medi/playlists/' + state.id, method: 'POST', data: data } ).then( function ( p ) {
			var keep = playing.at > -1 ? playing.queue[ playing.at ] : 0;
			show( p );
			if ( keep && ! audio.paused ) {
				playing.queue = state.order.slice();
				playing.at = state.order.indexOf( keep );
				markPlaying();
			}
			notice( t.saved );
			return loadListsQuiet();
		} ).catch( function ( err ) {
			btn.disabled = false;
			failed( err );
		} );
	}

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( state.dirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	renderNew( false );
	loadLists();
}() );
