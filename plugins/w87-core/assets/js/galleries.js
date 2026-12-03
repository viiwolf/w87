/**
 * W87 Lumi Galleries screen. A gallery is a Medi folder; this screen orders
 * its photos and videos and sets how pages show them. Everything is saved on
 * the folder through w87/v1/medi/galleries.
 *
 * @package W87Core
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-w87-galleries]' );
	if ( ! root || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}
	var api = window.wp.apiFetch;
	var cfg = window.w87Galleries || {};
	var t = cfg.i18n || {};
	var $ = {
		lists: root.querySelector( '[data-gl-lists]' ),
		add: root.querySelector( '[data-gl-new]' ),
		main: root.querySelector( '[data-gl-main]' ),
		side: root.querySelector( '[data-gl-side]' )
	};
	var KEY = 'w87-gl-open';
	var state = { lists: [], id: 0, cur: null, order: [], set: null, dirty: false };

	var ICON = {
		eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		play: '<path d="m8 5 11 7-11 7z" fill="currentColor"/>',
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
		return 1 === n ? t.oneItem : String( t.items || '%d' ).replace( '%d', n );
	}

	function ext( item ) {
		var m = /\.([a-z0-9]+)$/i.exec( item.filename || '' );
		return m ? m[ 1 ].toUpperCase() : String( item.kind || '' ).toUpperCase();
	}

	function libUrl( id ) {
		return cfg.library + ( cfg.library.indexOf( '?' ) > -1 ? '&' : '?' ) + 'folder=' + id;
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

	/* Galleries column ------------------------------------------------- */

	function loadLists( select ) {
		return api( { path: '/w87/v1/medi/galleries' } ).then( function ( res ) {
			state.lists = res.galleries || [];
			var ids = state.lists.map( function ( g ) { return g.id; } );
			var want = select || parseInt( store(), 10 ) || 0;
			if ( ids.indexOf( want ) < 0 ) {
				want = ids[ 0 ] || 0;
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

	function loadListsQuiet() {
		return api( { path: '/w87/v1/medi/galleries' } ).then( function ( res ) {
			state.lists = res.galleries || [];
			renderLists( state.id );
		} );
	}

	function renderLists( active ) {
		if ( ! state.lists.length ) {
			$.lists.innerHTML = '<li class="w87-pl__wait">' + esc( t.empty ) + '</li>';
			return;
		}
		$.lists.innerHTML = state.lists.map( function ( g ) {
			var on = g.id === active;
			return '<li><button type="button" class="w87-pl__item' + ( on ? ' is-active' : '' ) + '" data-gl-open="' + g.id + '"' + ( on ? ' aria-current="true"' : '' ) + '>' +
				'<span class="w87-pl__fi">' + icon( 'folder' ) + '</span><span class="w87-pl__nm">' + esc( g.name ) +
				'<small>' + esc( g.label ) + '</small></span></button></li>';
		} ).join( '' );
	}

	$.lists.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-gl-open]' );
		if ( ! b ) {
			return;
		}
		var id = parseInt( b.getAttribute( 'data-gl-open' ), 10 );
		if ( id !== state.id && ( ! state.dirty || window.confirm( t.unsaved ) ) ) {
			renderLists( id );
			open( id );
		}
	} );

	function renderNew( form ) {
		if ( ! form ) {
			$.add.innerHTML = '<button type="button" class="w87-btn w87-btn--ghost w87-pl__new" data-gl-new-open>' + icon( 'plus' ) + '<span>' + esc( t.newFolder ) + '</span></button>';
			return;
		}
		$.add.innerHTML = '<form class="w87-pl__newform"><label class="screen-reader-text" for="w87-gl-name">' + esc( t.folderName ) + '</label>' +
			'<input id="w87-gl-name" class="w87-input" type="text" maxlength="80" placeholder="' + esc( t.folderName ) + '" required>' +
			'<span><button type="submit" class="w87-btn w87-btn--primary">' + esc( t.create ) + '</button><button type="button" class="w87-btn w87-btn--ghost" data-gl-new-cancel>' + esc( t.cancel ) + '</button></span></form>';
		$.add.querySelector( 'input' ).focus();
	}

	$.add.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '[data-gl-new-open]' ) ) {
			renderNew( true );
		} else if ( e.target.closest( '[data-gl-new-cancel]' ) ) {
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

	/* Open gallery ----------------------------------------------------- */

	function open( id ) {
		state.id = id;
		store( id );
		return api( { path: '/w87/v1/medi/galleries/' + id } ).then( show ).catch( failed );
	}

	function show( g ) {
		state.cur = g;
		state.order = g.items.map( function ( x ) { return x.id; } );
		var s = g.settings;
		state.set = { sort: s.sort, layout: s.layout, columns: s.columns, mode: s.mode, captions: s.captions, subfolders: s.subfolders };
		state.dirty = false;
		renderMain();
		renderSide();
	}

	function item( id ) {
		return state.cur.items.filter( function ( x ) { return x.id === id; } )[ 0 ];
	}

	function renderMain() {
		var g = state.cur;
		var manual = 'manual' === state.set.sort;
		var meta = [ count( g.count ) ];
		if ( g.label ) {
			meta.push( g.label );
		}
		if ( g.updated ) {
			meta.push( String( t.updated ).replace( '%s', g.updated ) );
		}
		var lumi = !! window.W87Lumi && ! root.hasAttribute( 'data-no-lumi' );
		$.main.innerHTML =
			'<div class="w87-pl__hero w87-gl__hero"><div class="w87-pl__hm">' +
				'<span class="w87-pl__kick">' + esc( t.folder ) + ' · ' + esc( g.path ) + '</span>' +
				'<h2>' + esc( g.name ) + '</h2><p>' + esc( meta.join( ' · ' ) ) + '</p>' +
				'<div class="w87-pl__acts">' +
					'<button type="button" class="w87-btn w87-pl__play" data-gl-preview' + ( g.items.length && lumi ? '' : ' disabled' ) + '>' + icon( 'eye' ) + '<span>' + esc( t.preview ) + '</span></button>' +
					'<a class="w87-btn w87-btn--ghost" href="' + esc( libUrl( g.id ) ) + '">' + icon( 'plus' ) + '<span>' + esc( t.addMedia ) + '</span></a>' +
				'</div>' + ( lumi ? '' : '<p class="w87-note">' + esc( t.noLumi ) + '</p>' ) + '</div></div>' +
			( g.items.length ?
				'<ol class="w87-gl__grid is-' + esc( state.set.layout ) + ( manual ? ' is-manual' : '' ) + '" style="--cols:' + state.set.columns + '" data-gl-grid>' + state.order.map( tile ).join( '' ) + '</ol>' +
				'<p class="w87-pl__more">' + esc( manual ? t.orderNote : t.sortedNote ) + '</p>'
				: '<p class="w87-pl__empty">' + esc( t.noItems ) + '</p>' );
	}

	function tile( id, i ) {
		var x = item( id );
		var manual = 'manual' === state.set.sort;
		var video = 'video' === x.kind;
		var src = video ? x.poster_url : ( x.thumb || x.url );
		var ratio = x.width && x.height ? ( x.width / x.height ) : 4 / 3;
		var media = src ? '<img src="' + esc( src ) + '" alt="" loading="lazy">' :
			( video && x.url ? '<video src="' + esc( x.url ) + '#t=0.5" muted preload="metadata"></video>' : '<span class="w87-gl__ph"></span>' );
		return '<li class="w87-gl__tile' + ( 'contain' === x.fit ? ' is-contain' : '' ) + '" data-id="' + id + '" style="--r:' + ratio.toFixed( 4 ) + '"' + ( manual ? ' draggable="true" tabindex="0" aria-label="' + esc( ( x.title || x.filename ) + '. ' + t.drag ) + '"' : '' ) + '>' +
			'<button type="button" class="w87-gl__open" data-gl-view="' + i + '">' + media + '<span class="screen-reader-text">' + esc( t.preview + ': ' + ( x.title || x.filename ) ) + '</span></button>' +
			'<span class="w87-gl__no">' + ( i + 1 ) + '</span>' +
			( manual ? '<span class="w87-gl__grip">' + icon( 'grip' ) + '</span>' : '' ) +
			( video ? '<span class="w87-gl__pv">' + icon( 'play' ) + '</span>' : '' ) +
			'<span class="w87-gl__bd">' + esc( ext( x ) ) + '</span>' +
			( video && x.duration ? '<span class="w87-gl__du">' + esc( x.duration ) + '</span>' : '' ) +
			'<span class="w87-pl__mo w87-gl__mo"><button type="button" class="w87-pl__mob" data-gl-menu="' + id + '" aria-haspopup="true" aria-expanded="false" title="' + esc( t.more ) + '">' + icon( 'dots' ) + '<span class="screen-reader-text">' + esc( t.more ) + '</span></button></span>' +
			'</li>';
	}

	function renumber() {
		state.order = [];
		$.main.querySelectorAll( '.w87-gl__tile' ).forEach( function ( r, i ) {
			state.order.push( parseInt( r.getAttribute( 'data-id' ), 10 ) );
			r.querySelector( '.w87-gl__no' ).textContent = i + 1;
			r.querySelector( '[data-gl-view]' ).setAttribute( 'data-gl-view', i );
		} );
	}

	function dirty() {
		state.dirty = true;
		var b = $.side.querySelector( '[data-gl-save]' );
		if ( b ) {
			b.classList.add( 'is-dirty' );
		}
	}

	function move( id, to ) {
		var grid = $.main.querySelector( '[data-gl-grid]' );
		var r = grid && grid.querySelector( '[data-id="' + id + '"]' );
		if ( ! r ) {
			return;
		}
		var rows = Array.prototype.slice.call( grid.children );
		var from = rows.indexOf( r );
		to = Math.max( 0, Math.min( rows.length - 1, to ) );
		if ( from === to ) {
			return;
		}
		grid.removeChild( r );
		grid.insertBefore( r, grid.children[ to ] || null );
		r.focus();
		renumber();
		dirty();
	}

	/* Drag and keyboard reordering ------------------------------------- */

	var dragging = null;
	$.main.addEventListener( 'dragstart', function ( e ) {
		var r = e.target.closest && e.target.closest( '.w87-gl__tile[draggable]' );
		if ( ! r ) {
			return;
		}
		dragging = r;
		r.classList.add( 'is-drag' );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', r.getAttribute( 'data-id' ) );
	} );
	$.main.addEventListener( 'dragover', function ( e ) {
		var r = dragging && e.target.closest( '.w87-gl__tile' );
		if ( ! r || r === dragging ) {
			return;
		}
		e.preventDefault();
		var box = r.getBoundingClientRect();
		var after = e.clientX > box.left + box.width / 2;
		r.parentNode.insertBefore( dragging, after ? r.nextSibling : r );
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
		var r = e.target.classList && e.target.classList.contains( 'w87-gl__tile' ) ? e.target : null;
		if ( ! r || ! e.altKey || [ 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight' ].indexOf( e.key ) < 0 ) {
			return;
		}
		e.preventDefault();
		var id = parseInt( r.getAttribute( 'data-id' ), 10 );
		var step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -state.set.columns, ArrowDown: state.set.columns }[ e.key ];
		move( id, state.order.indexOf( id ) + step );
	} );

	/* Item menu -------------------------------------------------------- */

	function closeMenu() {
		var m = root.querySelector( '.w87-pl__menu' );
		if ( m ) {
			var b = root.querySelector( '[data-gl-menu][aria-expanded="true"]' );
			if ( b ) {
				b.setAttribute( 'aria-expanded', 'false' );
			}
			m.remove();
		}
	}

	function openMenu( btn ) {
		closeMenu();
		var id = parseInt( btn.getAttribute( 'data-gl-menu' ), 10 );
		var x = item( id );
		var items = 'manual' === state.set.sort ? [ [ 'top', t.toTop ], [ 'up', t.moveUp ], [ 'down', t.moveDown ], [ 'bottom', t.toBottom ] ] : [];
		var m = document.createElement( 'div' );
		m.className = 'w87-pl__menu';
		m.setAttribute( 'role', 'menu' );
		m.innerHTML = items.map( function ( it ) {
			return '<button type="button" role="menuitem" data-gl-do="' + it[ 0 ] + '" data-id="' + id + '">' + esc( it[ 1 ] ) + '</button>';
		} ).join( '' ) +
			( x.edit_url ? '<a role="menuitem" href="' + esc( x.edit_url ) + '">' + esc( t.edit ) + '</a>' : '' ) +
			( x.can_edit ? '<button type="button" role="menuitem" class="is-danger" data-gl-do="remove" data-id="' + id + '">' + esc( t.remove ) + '</button>' : '' );
		btn.parentNode.appendChild( m );
		btn.setAttribute( 'aria-expanded', 'true' );
		var first = m.querySelector( 'button, a' );
		if ( first ) {
			first.focus();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '.w87-pl__menu, [data-gl-menu]' ) ) {
			closeMenu();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && root.querySelector( '.w87-pl__menu' ) ) {
			var b = root.querySelector( '[data-gl-menu][aria-expanded="true"]' );
			closeMenu();
			if ( b ) {
				b.focus();
			}
		}
	} );

	function viewerItems() {
		return state.order.map( function ( id ) {
			var x = item( id );
			return {
				src: 'video' === x.kind ? x.url : ( x.large || x.url ),
				type: 'video' === x.kind ? 'video' : 'image',
				title: x.title,
				caption: state.set.captions ? x.caption : '',
				alt: x.alt,
				thumb: x.thumb || x.poster_url,
				poster: x.poster_url
			};
		} );
	}

	function preview( at ) {
		if ( ! window.W87Lumi || ! state.order.length ) {
			return;
		}
		window.W87Lumi.open( viewerItems(), at || 0, state.set.mode ? { mode: state.set.mode } : {} );
	}

	$.main.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		if ( b.hasAttribute( 'data-gl-menu' ) ) {
			if ( 'true' === b.getAttribute( 'aria-expanded' ) ) {
				closeMenu();
			} else {
				openMenu( b );
			}
		} else if ( b.hasAttribute( 'data-gl-do' ) ) {
			var id = parseInt( b.getAttribute( 'data-id' ), 10 );
			var at = state.order.indexOf( id );
			var what = b.getAttribute( 'data-gl-do' );
			closeMenu();
			if ( 'remove' === what ) {
				remove( id );
			} else {
				move( id, { top: 0, up: at - 1, down: at + 1, bottom: state.order.length - 1 }[ what ] );
			}
		} else if ( b.hasAttribute( 'data-gl-preview' ) ) {
			preview( 0 );
		} else if ( b.hasAttribute( 'data-gl-view' ) ) {
			preview( parseInt( b.getAttribute( 'data-gl-view' ), 10 ) || 0 );
		}
	} );

	function remove( id ) {
		api( { path: '/w87/v1/medi/galleries/' + state.id, method: 'POST', data: { remove: [ id ] } } ).then( function ( g ) {
			show( g );
			notice( t.removed );
			return loadListsQuiet();
		} ).catch( failed );
	}

	/* Settings column -------------------------------------------------- */

	function toggle( key, label, on ) {
		return '<div class="w87-pl__f"><span id="w87-gl-' + key + '">' + esc( label ) + '</span>' +
			'<button type="button" class="w87-pl__tg' + ( on ? ' is-on' : '' ) + '" role="switch" aria-checked="' + ( on ? 'true' : 'false' ) + '" aria-labelledby="w87-gl-' + key + '" data-gl-tg="' + key + '"><i></i></button></div>';
	}

	function segs( key, label, options, value ) {
		return '<div class="w87-pl__f w87-gl__col"><span id="w87-gl-' + key + '">' + esc( label ) + '</span><div class="w87-gl__segs" role="radiogroup" aria-labelledby="w87-gl-' + key + '">' +
			options.map( function ( o ) {
				var on = String( o[ 0 ] ) === String( value );
				return '<button type="button" role="radio" aria-checked="' + ( on ? 'true' : 'false' ) + '" class="w87-gl__seg' + ( on ? ' is-on' : '' ) + '" data-gl-seg="' + key + '" data-value="' + esc( o[ 0 ] ) + '">' + esc( o[ 1 ] ) + '</button>';
			} ).join( '' ) + '</div></div>';
	}

	function select( key, label, options, value ) {
		return '<div class="w87-pl__f"><label for="w87-gl-' + key + '-sel">' + esc( label ) + '</label><select id="w87-gl-' + key + '-sel" class="w87-input" data-gl-sel="' + key + '">' +
			options.map( function ( o ) { return '<option value="' + esc( o[ 0 ] ) + '"' + ( o[ 0 ] === value ? ' selected' : '' ) + '>' + esc( o[ 1 ] ) + '</option>'; } ).join( '' ) +
			'</select></div>';
	}

	function renderSide() {
		var g = state.cur;
		var s = state.set;
		$.side.innerHTML =
			'<h3 class="w87-pl__h">' + esc( t.settings ) + '</h3>' +
			segs( 'layout', t.layout, [ [ 'grid', t.grid ], [ 'masonry', t.masonry ] ], s.layout ) +
			segs( 'columns', t.columns, [ [ 2, '2' ], [ 3, '3' ], [ 4, '4' ], [ 5, '5' ], [ 6, '6' ] ], s.columns ) +
			select( 'sort', t.order, [ [ 'manual', t.manual ], [ 'newest', t.newest ], [ 'oldest', t.oldest ], [ 'title', t.byTitle ] ], s.sort ) +
			select( 'mode', t.viewer, [ [ '', t.siteDefault ], [ 'studio', t.studio ], [ 'minimal', t.minimal ] ], s.mode ) +
			toggle( 'captions', t.captions, s.captions ) +
			toggle( 'subfolders', t.subfolders, s.subfolders ) +
			'<div class="w87-pl__emb"><h4>' + esc( t.place ) + '</h4><p>' + esc( t.blockHint ) + '</p>' +
				'<div class="w87-pl__code"><code>' + esc( g.shortcode ) + '</code><button type="button" class="w87-pl__copy" data-gl-copy title="' + esc( t.copy ) + '">' + icon( 'copy' ) + '<span class="screen-reader-text">' + esc( t.copy ) + '</span></button></div></div>' +
			'<p class="w87-pl__src"><b>' + esc( t.sourceTitle ) + '</b> ' + esc( t.source ) + '</p>' +
			'<div class="w87-pl__btns"><button type="button" class="w87-btn w87-btn--primary" data-gl-save>' + esc( t.save ) + '</button>' +
			'<a class="w87-btn w87-btn--ghost" href="' + esc( libUrl( g.id ) ) + '">' + esc( t.openLibrary ) + '</a></div>';
	}

	function sortLocal( sort ) {
		var list = state.cur.items.slice();
		list.sort( function ( a, b ) {
			if ( 'title' === sort ) {
				return String( a.title ).localeCompare( String( b.title ) );
			}
			var c = String( a.date ).localeCompare( String( b.date ) );
			return 'newest' === sort ? -c : c;
		} );
		return list.map( function ( x ) { return x.id; } );
	}

	$.side.addEventListener( 'change', function ( e ) {
		var key = e.target.getAttribute( 'data-gl-sel' );
		if ( ! key ) {
			return;
		}
		state.set[ key ] = e.target.value;
		if ( 'sort' === key && 'manual' !== e.target.value ) {
			state.order = sortLocal( e.target.value );
		}
		if ( 'sort' === key ) {
			renderMain();
		}
		dirty();
	} );

	$.side.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		if ( b.hasAttribute( 'data-gl-tg' ) ) {
			var key = b.getAttribute( 'data-gl-tg' );
			var on = 'true' !== b.getAttribute( 'aria-checked' );
			b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			b.classList.toggle( 'is-on', on );
			state.set[ key ] = on;
			dirty();
		} else if ( b.hasAttribute( 'data-gl-seg' ) ) {
			var seg = b.getAttribute( 'data-gl-seg' );
			var value = b.getAttribute( 'data-value' );
			state.set[ seg ] = 'columns' === seg ? parseInt( value, 10 ) : value;
			b.parentNode.querySelectorAll( '[data-gl-seg]' ).forEach( function ( x ) {
				var is = x === b;
				x.classList.toggle( 'is-on', is );
				x.setAttribute( 'aria-checked', is ? 'true' : 'false' );
			} );
			var grid = $.main.querySelector( '[data-gl-grid]' );
			if ( grid ) {
				grid.style.setProperty( '--cols', state.set.columns );
				grid.classList.toggle( 'is-grid', 'grid' === state.set.layout );
				grid.classList.toggle( 'is-masonry', 'masonry' === state.set.layout );
			}
			dirty();
		} else if ( b.hasAttribute( 'data-gl-copy' ) ) {
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( state.cur.shortcode ).then( function () {
					notice( t.copied );
				}, function () {} );
			}
		} else if ( b.hasAttribute( 'data-gl-save' ) ) {
			save( b );
		}
	} );

	function save( btn ) {
		var s = state.set;
		var data = { sort: s.sort, layout: s.layout, columns: s.columns, mode: s.mode, captions: s.captions, subfolders: s.subfolders };
		if ( 'manual' === s.sort ) {
			data.order = state.order;
		}
		btn.disabled = true;
		api( { path: '/w87/v1/medi/galleries/' + state.id, method: 'POST', data: data } ).then( function ( g ) {
			show( g );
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
