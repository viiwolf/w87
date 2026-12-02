/**
 * W87 Medi media gallery. Vanilla JS over the w87/v1/medi routes.
 * Folders are labels: nothing here moves a file or changes a URL.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.w87-medi' );
	if ( ! root || ! window.wp || ! window.wp.apiFetch || ! root.querySelector( '[data-medi-grid]' ) ) {
		return;
	}
	var api = window.wp.apiFetch;
	var cfg = window.w87Medi || {};
	var t = cfg.i18n || {};
	var sona = cfg.product === 'sona';
	var GENRES = [ 'Acoustic', 'Ambient', 'Americana', 'Blues', 'Classical', 'Country', 'Electronic', 'Folk', 'Gospel', 'Hip-Hop', 'Jazz', 'Latin', 'Podcast', 'Pop', 'R&B', 'Rock', 'Soul', 'Soundtrack', 'Spoken Word', 'World' ];

	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str ).replace( /%(\d\$)?[sd]/g, function ( m, pos ) {
			var v = pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
			return v === undefined ? '' : v;
		} );
	}
	function store( key, value ) {
		try {
			if ( value === undefined ) {
				return window.localStorage.getItem( 'w87-medi-' + key );
			}
			window.localStorage.setItem( 'w87-medi-' + key, value );
		} catch ( e ) {}
		return null;
	}
	function el( tag, attrs, kids ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( k === 'text' ) {
				n.textContent = attrs[ k ];
			} else if ( k === 'class' ) {
				n.className = attrs[ k ];
			} else if ( k.indexOf( 'on' ) === 0 && typeof attrs[ k ] === 'function' ) {
				n.addEventListener( k.slice( 2 ), attrs[ k ] );
			} else if ( attrs[ k ] !== null && attrs[ k ] !== false && attrs[ k ] !== undefined ) {
				n.setAttribute( k, attrs[ k ] === true ? '' : attrs[ k ] );
			}
		} );
		( kids || [] ).forEach( function ( k ) {
			if ( k ) {
				n.appendChild( typeof k === 'string' ? document.createTextNode( k ) : k );
			}
		} );
		return n;
	}
	function size( bytes ) {
		if ( ! bytes ) {
			return '';
		}
		var u = [ 'B', 'KB', 'MB', 'GB' ];
		var i = Math.min( u.length - 1, Math.floor( Math.log( bytes ) / Math.log( 1024 ) ) );
		return ( bytes / Math.pow( 1024, i ) ).toFixed( i ? 1 : 0 ) + ' ' + u[ i ];
	}

	var perPage = parseInt( store( 'per-page' ), 10 );
	var state = {
		folder: 0,
		type: cfg.type || 'all',
		search: '',
		sort: 'newest',
		page: 1,
		perPage: ( cfg.perPage || [ 24 ] ).indexOf( perPage ) > -1 ? perPage : 24,
		view: store( 'view' ) === 'list' ? 'list' : 'grid',
		size: [ 's', 'm', 'l' ].indexOf( store( 'size' ) ) > -1 ? store( 'size' ) : 'm',
		foldersOff: store( 'folders-off' ) === '1',
		detailsOff: store( 'details-off' ) === '1',
		tree: [],
		total: 0,
		unfiled: 0,
		items: [],
		found: 0,
		pages: 1,
		selected: {},
		current: null,
		detailTab: 'details',
		open: JSON.parse( store( 'open' ) || '{}' ),
	};

	var $ = {
		tree: root.querySelector( '[data-medi-tree]' ),
		crumbs: root.querySelector( '[data-medi-crumbs]' ),
		bar: root.querySelector( '[data-medi-bar]' ),
		grid: root.querySelector( '[data-medi-grid]' ),
		pager: root.querySelector( '[data-medi-pager]' ),
		status: root.querySelector( '[data-medi-status]' ),
		details: root.querySelector( '[data-medi-details]' ),
		search: root.querySelector( '[data-medi-search]' ),
		upload: root.querySelector( '[data-medi-upload]' ),
		newFolder: root.querySelector( '[data-medi-newfolder]' ),
	};

	function say( msg ) {
		$.status.textContent = msg || '';
	}
	function fail( err ) {
		say( ( err && err.message ) || t.error );
	}

	/* ---------- folders ---------- */

	function findFolder( nodes, id, trail ) {
		for ( var i = 0; i < nodes.length; i++ ) {
			var path = ( trail || [] ).concat( [ nodes[ i ] ] );
			if ( nodes[ i ].id === id ) {
				return path;
			}
			var hit = findFolder( nodes[ i ].children, id, path );
			if ( hit ) {
				return hit;
			}
		}
		return null;
	}

	function loadFolders() {
		return api( { path: '/w87/v1/medi/folders?type=' + encodeURIComponent( state.type ) } ).then( function ( res ) {
			state.tree = res.tree || [];
			state.total = res.total || 0;
			state.unfiled = res.unfiled || 0;
			if ( state.folder > 0 && ! findFolder( state.tree, state.folder ) ) {
				state.folder = 0;
			}
			renderTree();
			renderCrumbs();
		}, fail );
	}

	function folderRow( label, id, count, depth, hasKids, icon ) {
		var active = state.folder === id;
		var row = el( 'div', { class: 'w87-medi__node' + ( active ? ' is-active' : '' ), style: '--depth:' + depth } );
		if ( hasKids ) {
			var open = !! state.open[ id ];
			row.appendChild(
				el( 'button', {
					type: 'button',
					class: 'w87-medi__twisty' + ( open ? ' is-open' : '' ),
					'aria-expanded': open ? 'true' : 'false',
					'aria-label': label,
					onclick: function () {
						state.open[ id ] = ! state.open[ id ];
						store( 'open', JSON.stringify( state.open ) );
						renderTree();
					},
				} )
			);
		} else {
			row.appendChild( el( 'span', { class: 'w87-medi__twisty is-leaf' } ) );
		}
		var btn = el(
			'button',
			{
				type: 'button',
				class: 'w87-medi__folder',
				'aria-current': active ? 'true' : null,
				'data-folder': id,
				onclick: function () {
					state.folder = id;
					state.page = 1;
					renderTree();
					renderCrumbs();
					loadMedia();
				},
			},
			[ el( 'span', { class: 'w87-medi__ficon w87-medi__ficon--' + icon } ), el( 'span', { class: 'w87-medi__fname', text: label } ), el( 'span', { class: 'w87-medi__fcount', text: String( count ) } ) ]
		);
		row.appendChild( btn );
		if ( id > 0 ) {
			row.appendChild(
				el( 'button', {
					type: 'button',
					class: 'w87-medi__more',
					'aria-label': t.rename + ' / ' + t.deleteFolder + ': ' + label,
					onclick: function ( e ) {
						e.stopPropagation();
						folderMenu( row, id, label );
					},
				}, [ '⋯' ] )
			);
		}
		// Drop files onto a folder to move them there.
		if ( id !== 0 ) {
			btn.addEventListener( 'dragover', function ( e ) {
				e.preventDefault();
				btn.classList.add( 'is-drop' );
			} );
			btn.addEventListener( 'dragleave', function () {
				btn.classList.remove( 'is-drop' );
			} );
			btn.addEventListener( 'drop', function ( e ) {
				e.preventDefault();
				btn.classList.remove( 'is-drop' );
				var ids = ( e.dataTransfer.getData( 'text/w87-medi' ) || '' ).split( ',' ).map( Number ).filter( Boolean );
				if ( ids.length ) {
					move( ids, id === -1 ? 0 : id );
				}
			} );
		}
		return row;
	}

	function renderTree() {
		var box = el( 'div', { class: 'w87-medi__tree', role: 'tree' } );
		box.appendChild( folderRow( sona ? t.allAudio : t.allMedia, 0, state.total, 0, false, 'all' ) );
		box.appendChild( folderRow( t.unfiled, -1, state.unfiled, 0, false, 'unfiled' ) );
		if ( state.tree.length ) {
			box.appendChild( el( 'p', { class: 'w87-medi__treeh', text: t.myFolders } ) );
		}
		( function walk( nodes, depth ) {
			nodes.forEach( function ( n ) {
				box.appendChild( folderRow( n.name, n.id, n.total, depth, n.children.length > 0, 'folder' ) );
				if ( n.children.length && state.open[ n.id ] ) {
					walk( n.children, depth + 1 );
				}
			} );
		} )( state.tree, 0 );
		$.tree.replaceChildren( box );
	}

	function folderMenu( row, id, label ) {
		var old = root.querySelector( '.w87-medi__menu' );
		if ( old ) {
			old.remove();
		}
		var menu = el( 'div', { class: 'w87-medi__menu', role: 'menu' }, [
			el( 'button', { type: 'button', role: 'menuitem', text: t.newFolder, onclick: function () {
				menu.remove();
				newFolderForm( id );
			} } ),
			el( 'button', { type: 'button', role: 'menuitem', text: t.rename, onclick: function () {
				menu.remove();
				renameForm( row, id, label );
			} } ),
			el( 'button', { type: 'button', role: 'menuitem', class: 'is-danger', text: t.deleteFolder, onclick: function () {
				menu.remove();
				if ( window.confirm( t.confirmFolder ) ) {
					api( { path: '/w87/v1/medi/folders/' + id, method: 'DELETE' } ).then( function () {
						if ( state.folder === id ) {
							state.folder = 0;
						}
						refresh();
					}, fail );
				}
			} } ),
		] );
		row.appendChild( menu );
		menu.querySelector( 'button' ).focus();
		menu.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				menu.remove();
			}
		} );
	}

	function inlineForm( value, onSave ) {
		var input = el( 'input', { type: 'text', value: value || '', 'aria-label': t.folderName, placeholder: t.folderName, maxlength: '80' } );
		var form = el( 'form', { class: 'w87-medi__inline' }, [ input, el( 'button', { type: 'submit', class: 'w87-btn w87-btn--primary', text: t.save } ) ] );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var name = input.value.trim();
			if ( name ) {
				onSave( name );
			}
			form.remove();
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				form.remove();
			}
		} );
		return { form: form, input: input };
	}

	function newFolderForm( parent ) {
		var f = inlineForm( '', function ( name ) {
			api( { path: '/w87/v1/medi/folders', method: 'POST', data: { name: name, parent: parent || 0 } } ).then( function () {
				if ( parent ) {
					state.open[ parent ] = true;
				}
				loadFolders();
			}, fail );
		} );
		$.newFolder.before( f.form );
		f.input.focus();
	}

	function renameForm( row, id, label ) {
		var f = inlineForm( label, function ( name ) {
			api( { path: '/w87/v1/medi/folders/' + id, method: 'POST', data: { name: name } } ).then( loadFolders, fail );
		} );
		row.after( f.form );
		f.input.focus();
		f.input.select();
	}

	function renderCrumbs() {
		var parts = [ el( 'button', { type: 'button', class: 'w87-medi__crumb', 'aria-label': t.allMedia, onclick: function () {
			state.folder = 0;
			state.page = 1;
			renderTree();
			renderCrumbs();
			loadMedia();
		} }, [ el( 'span', { class: 'w87-medi__home' } ) ] ) ];
		var path = state.folder > 0 ? findFolder( state.tree, state.folder ) || [] : [];
		if ( state.folder === -1 ) {
			path = [ { id: -1, name: t.unfiled } ];
		}
		path.forEach( function ( n, i ) {
			parts.push( el( 'span', { class: 'w87-medi__sep', 'aria-hidden': 'true', text: '›' } ) );
			parts.push( i === path.length - 1 ? el( 'span', { class: 'w87-medi__crumb is-here', text: n.name } ) : el( 'button', { type: 'button', class: 'w87-medi__crumb', text: n.name, onclick: function () {
				state.folder = n.id;
				state.page = 1;
				renderTree();
				renderCrumbs();
				loadMedia();
			} } ) );
		} );
		$.crumbs.replaceChildren.apply( $.crumbs, parts );
	}

	/* ---------- media ---------- */

	function loadMedia() {
		say( t.loading );
		$.grid.setAttribute( 'aria-busy', 'true' );
		var q = [ 'folder=' + state.folder, 'type=' + state.type, 'sort=' + state.sort, 'page=' + state.page, 'per_page=' + state.perPage ];
		if ( state.search ) {
			q.push( 'search=' + encodeURIComponent( state.search ) );
		}
		return api( { path: '/w87/v1/medi/media?' + q.join( '&' ) } ).then( function ( res ) {
			state.items = res.items || [];
			state.found = res.total || 0;
			state.pages = Math.max( 1, res.pages || 1 );
			$.grid.removeAttribute( 'aria-busy' );
			say( '' );
			renderBar();
			renderGrid();
			renderPager();
			if ( state.current ) {
				var again = state.items.filter( function ( i ) {
					return i.id === state.current.id;
				} )[ 0 ];
				if ( again ) {
					state.current = again;
				}
			}
			renderDetails();
		}, fail );
	}

	function selectedIds() {
		return Object.keys( state.selected ).map( Number );
	}

	function renderBar() {
		var ids = selectedIds();
		var all = state.items.length > 0 && state.items.every( function ( i ) {
			return state.selected[ i.id ];
		} );
		var check = el( 'input', { type: 'checkbox', 'aria-label': t.selectAll, onchange: function () {
			state.items.forEach( function ( i ) {
				if ( check.checked ) {
					state.selected[ i.id ] = true;
				} else {
					delete state.selected[ i.id ];
				}
			} );
			renderBar();
			renderGrid();
		} } );
		check.checked = all;
		var sort = el( 'select', { 'aria-label': t.sort, onchange: function () {
			state.sort = sort.value;
			state.page = 1;
			loadMedia();
		} } );
		[ [ 'newest', t.sortNewest ], [ 'oldest', t.sortOldest ], [ 'name', t.sortName ], [ 'name-desc', t.sortNameDesc ] ].forEach( function ( o ) {
			sort.appendChild( el( 'option', { value: o[ 0 ], selected: state.sort === o[ 0 ], text: t.sort + ': ' + o[ 1 ] } ) );
		} );
		var per = el( 'select', { 'aria-label': fmt( t.view, state.perPage ), onchange: function () {
			state.perPage = parseInt( per.value, 10 );
			store( 'per-page', state.perPage );
			state.page = 1;
			loadMedia();
		} } );
		( cfg.perPage || [ 24 ] ).forEach( function ( n ) {
			per.appendChild( el( 'option', { value: n, selected: state.perPage === n, text: fmt( t.view, n ) } ) );
		} );
		var count = el( 'span', { class: 'w87-medi__count', text: ids.length ? fmt( t.selected, ids.length ) : ( state.found === 1 ? ( sona ? t.track : t.item ) : fmt( sona ? t.tracks : t.items, state.found ) ) } );
		var actions = el( 'div', { class: 'w87-medi__actions' } );
		if ( ids.length ) {
			var target = el( 'select', { 'aria-label': t.moveTo } );
			target.appendChild( el( 'option', { value: '', text: t.moveTo + '…' } ) );
			target.appendChild( el( 'option', { value: '0', text: t.removeFolder } ) );
			( function walk( nodes, depth ) {
				nodes.forEach( function ( n ) {
					target.appendChild( el( 'option', { value: n.id, text: new Array( depth + 1 ).join( '— ' ) + n.name } ) );
					walk( n.children, depth + 1 );
				} );
			} )( state.tree, 0 );
			target.addEventListener( 'change', function () {
				if ( target.value !== '' ) {
					move( ids, parseInt( target.value, 10 ) );
				}
			} );
			actions.appendChild( target );
			var deletable = state.items.filter( function ( i ) {
				return state.selected[ i.id ] && i.can_delete;
			} );
			if ( deletable.length ) {
				actions.appendChild( el( 'button', { type: 'button', class: 'w87-btn w87-btn--ghost is-danger', text: t.deleteFiles, onclick: function () {
					removeFiles( deletable.map( function ( i ) {
						return i.id;
					} ) );
				} } ) );
			}
		}
		$.bar.replaceChildren( el( 'label', { class: 'w87-medi__checkall' }, [ check ] ), sort, per, count, actions );
	}

	function card( item ) {
		var sel = !! state.selected[ item.id ];
		var current = state.current && state.current.id === item.id;
		var box = el( 'input', { type: 'checkbox', 'aria-label': item.filename, onchange: function () {
			if ( box.checked ) {
				state.selected[ item.id ] = true;
			} else {
				delete state.selected[ item.id ];
			}
			node.classList.toggle( 'is-selected', box.checked );
			renderBar();
		} } );
		box.checked = sel;
		var ext = ( item.filename.split( '.' ).pop() || item.kind ).toUpperCase();
		var media;
		if ( item.thumb && ( item.kind === 'image' || item.kind === 'audio' || item.kind === 'video' ) ) {
			media = el( 'img', { src: item.thumb, alt: '', loading: 'lazy', draggable: 'false', class: item.fit === 'contain' ? 'is-contain' : null } );
		} else if ( item.kind === 'audio' ) {
			media = el( 'span', { class: 'w87-medi__art', 'aria-hidden': 'true' } );
		} else {
			media = el( 'span', { class: 'w87-medi__type', text: ext } );
		}
		var thumbKids = [ media ];
		if ( item.kind === 'audio' ) {
			thumbKids.push( el( 'span', { class: 'w87-medi__wave', 'aria-hidden': 'true' } ) );
		}
		var cells = item.kind === 'audio'
			? [ item.artist, item.album, item.duration, item.date_label ]
			: [ item.mime, size( item.filesize ), item.width ? item.width + ' × ' + item.height : '', item.date_label ];
		var node = el( 'article', { class: 'w87-medi__item' + ( sel ? ' is-selected' : '' ) + ( current ? ' is-current' : '' ), draggable: 'true' }, [
			el( 'label', { class: 'w87-medi__pick' }, [ box ] ),
			el( 'button', { type: 'button', class: 'w87-medi__thumb', 'aria-label': item.filename, onclick: function () {
				state.current = item;
				state.detailTab = 'details';
				if ( state.detailsOff ) {
					state.detailsOff = false;
					store( 'details-off', '0' );
				}
				renderGrid();
				renderDetails();
			} }, thumbKids ),
			el( 'div', { class: 'w87-medi__meta' }, [
				item.kind === 'audio' ? playButton( item ) : null,
				el( 'span', { class: 'w87-medi__name', title: item.filename, text: item.filename } ),
				state.view === 'grid' && item.duration ? el( 'span', { class: 'w87-medi__dur', text: item.duration } ) : null,
			].concat( state.view === 'list' ? cells.map( function ( c ) {
				return el( 'span', { class: 'w87-medi__cell', text: c || '' } );
			} ) : [] ) ),
		] );
		node.addEventListener( 'dragstart', function ( e ) {
			var ids = state.selected[ item.id ] ? selectedIds() : [ item.id ];
			e.dataTransfer.setData( 'text/w87-medi', ids.join( ',' ) );
			e.dataTransfer.effectAllowed = 'move';
		} );
		return node;
	}

	/* ---------- audio preview ---------- */

	var player = null;
	var playing = 0;
	function playButton( item ) {
		var on = playing === item.id;
		return el( 'button', {
			type: 'button',
			class: 'w87-medi__play' + ( on ? ' is-playing' : '' ),
			'aria-label': ( on ? t.pause : t.play ) + ': ' + item.filename,
			'aria-pressed': on ? 'true' : 'false',
			onclick: function () {
				togglePlay( item );
			},
		} );
	}
	function togglePlay( item ) {
		if ( ! player ) {
			player = new window.Audio();
			player.preload = 'none';
			player.addEventListener( 'ended', function () {
				playing = 0;
				renderGrid();
			} );
		}
		if ( playing === item.id ) {
			player.pause();
			playing = 0;
		} else {
			player.src = item.url;
			player.play().catch( fail );
			playing = item.id;
		}
		renderGrid();
	}

	function renderGrid() {
		$.grid.className = 'w87-medi__grid is-' + state.view;
		if ( ! state.items.length ) {
			$.grid.replaceChildren( el( 'p', { class: 'w87-medi__empty', text: state.search ? t.emptySearch : t.empty } ) );
			return;
		}
		$.grid.replaceChildren.apply( $.grid, state.items.map( card ) );
	}

	function renderPager() {
		if ( state.pages < 2 ) {
			$.pager.replaceChildren();
			return;
		}
		$.pager.replaceChildren(
			el( 'button', { type: 'button', class: 'w87-btn w87-btn--ghost', disabled: state.page <= 1, 'aria-label': t.prev, text: '‹', onclick: function () {
				state.page--;
				loadMedia();
			} } ),
			el( 'span', { text: fmt( t.pageOf, state.page, state.pages ) } ),
			el( 'button', { type: 'button', class: 'w87-btn w87-btn--ghost', disabled: state.page >= state.pages, 'aria-label': t.next, text: '›', onclick: function () {
				state.page++;
				loadMedia();
			} } )
		);
	}

	function move( ids, folder ) {
		api( { path: '/w87/v1/medi/media/assign', method: 'POST', data: { ids: ids, folder: folder } } ).then( function () {
			state.selected = {};
			refresh();
		}, fail );
	}

	function removeFiles( ids ) {
		if ( ! window.confirm( fmt( t.confirmDelete, ids.length ) ) ) {
			return;
		}
		var chain = Promise.resolve();
		ids.forEach( function ( id ) {
			chain = chain.then( function () {
				return api( { path: '/wp/v2/media/' + id + '?force=true', method: 'DELETE' } );
			} );
		} );
		chain.then( function () {
			state.selected = {};
			if ( state.current && ids.indexOf( state.current.id ) > -1 ) {
				state.current = null;
			}
			refresh();
		}, function ( err ) {
			fail( err );
			refresh();
		} );
	}

	/* ---------- details ---------- */

	function renderDetails() {
		var item = state.current;
		root.classList.toggle( 'has-details', !! item );
		layout();
		if ( ! item ) {
			$.details.replaceChildren( el( 'p', { class: 'w87-note', text: t.noSelection } ) );
			return;
		}
		var preview;
		if ( item.kind === 'image' ) {
			preview = el( 'img', { src: item.thumb || item.url, alt: '', class: item.fit === 'contain' ? 'is-contain' : null } );
		} else if ( item.kind === 'video' ) {
			preview = el( 'video', { src: item.url, controls: true, preload: 'metadata', poster: item.poster_url || null } );
		} else if ( item.kind === 'audio' ) {
			preview = el( 'div', { class: 'w87-medi__track' }, [
				item.poster_url ? el( 'img', { src: item.poster_url, alt: '' } ) : el( 'span', { class: 'w87-medi__art', 'aria-hidden': 'true' } ),
				el( 'audio', { src: item.url, controls: true, preload: 'none' } ),
			] );
		} else {
			preview = el( 'span', { class: 'w87-medi__type', text: item.mime } );
		}
		var head = el( 'div', { class: 'w87-medi__dhead' }, [
			el( 'h2', { class: 'w87-card__title', text: item.kind === 'audio' ? t.trackDetails : t.details } ),
			el( 'button', { type: 'button', class: 'w87-medi__close', 'aria-label': t.close, text: '×', onclick: function () {
				state.current = null;
				renderGrid();
				renderDetails();
			} } ),
		] );
		var facts = [ item.mime, size( item.filesize ) ].filter( Boolean ).join( ' · ' );
		var dims = [ item.width ? item.width + ' × ' + item.height : '', item.duration ? t.duration + ': ' + item.duration : '', fmt( t.uploaded, item.date_label ) ].filter( Boolean ).join( ' · ' );
		var copy = el( 'button', { type: 'button', class: 'w87-btn w87-btn--ghost', text: t.copyUrl, onclick: function () {
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( item.url ).then( function () {
					copy.textContent = t.copied;
				} );
			}
		} } );
		var buttons = el( 'div', { class: 'w87-medi__dbtns' }, [
			item.can_edit && item.edit_url ? el( 'a', { class: 'w87-btn w87-btn--primary', href: item.edit_url, text: t.edit } ) : null,
			el( 'a', { class: 'w87-btn w87-btn--ghost', href: item.url, target: '_blank', rel: 'noopener', text: t.open } ),
			copy,
		] );
		var tabs = el( 'div', { class: 'w87-medi__dtabs', role: 'tablist' } );
		[ [ 'details', t.details ], [ 'seo', item.kind === 'audio' ? t.metadata : t.seo ], [ 'usage', t.usage ] ].forEach( function ( d ) {
			tabs.appendChild( el( 'button', { type: 'button', role: 'tab', 'aria-selected': state.detailTab === d[ 0 ] ? 'true' : 'false', class: state.detailTab === d[ 0 ] ? 'is-active' : '', text: d[ 1 ], onclick: function () {
				state.detailTab = d[ 0 ];
				renderDetails();
			} } ) );
		} );
		var body = el( 'div', { class: 'w87-medi__dbody', role: 'tabpanel' } );
		if ( state.detailTab === 'details' ) {
			body.appendChild( detailsForm( item ) );
			if ( item.kind === 'audio' || item.kind === 'video' ) {
				body.appendChild( posterBox( item ) );
			}
		} else if ( state.detailTab === 'seo' ) {
			var passed = item.seo.filter( function ( c ) {
				return c.pass;
			} ).length;
			body.appendChild( el( 'p', { class: 'w87-medi__score', text: fmt( t.passes, passed, item.seo.length ) } ) );
			body.appendChild( el( 'ul', { class: 'w87-medi__checks' }, item.seo.map( function ( c ) {
				return el( 'li', { class: c.pass ? 'is-pass' : 'is-fail', text: c.label } );
			} ) ) );
		} else {
			body.appendChild( el( 'p', { class: 'w87-note', text: t.loading } ) );
			api( { path: '/w87/v1/medi/media/' + item.id + '/usage' } ).then( function ( res ) {
				if ( ! state.current || state.current.id !== item.id || state.detailTab !== 'usage' ) {
					return;
				}
				var list = res.usage || [];
				body.replaceChildren(
					list.length ? el( 'ul', { class: 'w87-medi__usage' }, list.map( function ( u ) {
						return el( 'li', {}, [ u.edit_url ? el( 'a', { href: u.edit_url, text: u.title } ) : el( 'span', { text: u.title } ), el( 'small', { text: u.type + ' · ' + u.how + ' · ' + u.status } ) ] );
					} ) ) : el( 'p', { class: 'w87-note', text: t.notUsed } ),
					list.length ? el( 'p', { class: 'w87-note', text: t.usageNote } ) : null
				);
			}, function ( err ) {
				body.replaceChildren( el( 'p', { class: 'w87-note', text: ( err && err.message ) || t.error } ) );
			} );
		}
		$.details.replaceChildren(
			head,
			el( 'div', { class: 'w87-medi__preview' }, [ preview ] ),
			el( 'p', { class: 'w87-medi__dname', text: item.filename } ),
			el( 'p', { class: 'w87-medi__dfacts', text: facts } ),
			el( 'p', { class: 'w87-medi__dfacts', text: dims } ),
			buttons,
			tabs,
			body
		);
	}

	function detailsForm( item ) {
		var fields = [ [ 'title', t.title, 'input' ], [ 'alt', t.alt, 'input' ], [ 'caption', t.caption, 'textarea' ], [ 'description', t.description, 'textarea' ] ];
		if ( item.kind === 'audio' ) {
			fields = [ [ 'title', t.title, 'input' ], [ 'artist', t.artist, 'input' ], [ 'album', t.album, 'input' ], [ 'genre', t.genre, 'input' ], [ 'description', t.description, 'textarea' ] ];
		} else if ( item.kind !== 'image' ) {
			fields.splice( 1, 1 );
		}
		var form = el( 'form', { class: 'w87-medi__form' } );
		fields.forEach( function ( f ) {
			var id = 'w87-medi-' + f[ 0 ];
			var input = el( f[ 2 ], { id: id, name: f[ 0 ], rows: f[ 2 ] === 'textarea' ? '3' : null, disabled: ! item.can_edit, list: f[ 0 ] === 'genre' ? 'w87-medi-genres' : null } );
			input.value = item[ f[ 0 ] ] || '';
			form.appendChild( el( 'label', { for: id, text: f[ 1 ] } ) );
			form.appendChild( input );
		} );
		if ( item.kind === 'audio' ) {
			form.appendChild( el( 'datalist', { id: 'w87-medi-genres' }, GENRES.map( function ( g ) {
				return el( 'option', { value: g } );
			} ) ) );
		}
		if ( item.can_edit ) {
			var note = el( 'span', { class: 'w87-medi__saved', role: 'status' } );
			form.appendChild( el( 'div', { class: 'w87-medi__formfoot' }, [ el( 'button', { type: 'submit', class: 'w87-btn w87-btn--primary', text: t.save } ), note ] ) );
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				var data = {};
				fields.forEach( function ( f ) {
					data[ f[ 0 ] ] = form.elements[ f[ 0 ] ].value;
				} );
				api( { path: '/w87/v1/medi/media/' + item.id, method: 'POST', data: data } ).then( function ( fresh ) {
					state.items = state.items.map( function ( i ) {
						return i.id === fresh.id ? fresh : i;
					} );
					state.current = fresh;
					renderGrid();
					renderDetails();
					var n = $.details.querySelector( '.w87-medi__saved' );
					if ( n ) {
						n.textContent = t.saved;
					}
				}, function ( err ) {
					note.textContent = ( err && err.message ) || t.error;
				} );
			} );
		}
		return form;
	}

	function saveItem( id, data ) {
		return api( { path: '/w87/v1/medi/media/' + id, method: 'POST', data: data } ).then( function ( fresh ) {
			state.items = state.items.map( function ( i ) {
				return i.id === fresh.id ? fresh : i;
			} );
			state.current = fresh;
			renderGrid();
			renderDetails();
			return fresh;
		} );
	}

	// Track poster: the file's featured image, picked from the library or uploaded.
	function posterBox( item ) {
		var note = el( 'p', { class: 'w87-medi__dfacts', role: 'status' } );
		var setPoster = function ( id ) {
			note.textContent = t.loading;
			saveItem( item.id, { poster: id } ).catch( function ( err ) {
				note.textContent = ( err && err.message ) || t.error;
			} );
		};
		var file = el( 'input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', class: 'screen-reader-text', tabindex: '-1' } );
		file.addEventListener( 'change', function () {
			if ( ! file.files.length ) {
				return;
			}
			note.textContent = t.loading;
			var body = new window.FormData();
			body.append( 'file', file.files[ 0 ], file.files[ 0 ].name );
			api( { path: '/wp/v2/media', method: 'POST', body: body } ).then( function ( m ) {
				setPoster( m.id );
			}, function ( err ) {
				note.textContent = ( err && err.message ) || t.error;
			} );
		} );
		var choose = window.wp && window.wp.media ? el( 'button', { type: 'button', class: 'w87-btn w87-btn--ghost', text: t.chooseImage, onclick: function () {
			var frame = window.wp.media( { title: t.poster, library: { type: 'image' }, multiple: false, button: { text: t.chooseImage } } );
			frame.on( 'select', function () {
				setPoster( frame.state().get( 'selection' ).first().get( 'id' ) );
			} );
			frame.open();
		} } ) : null;
		var art = item.poster_url ? el( 'div', { class: 'w87-medi__posterimg' }, [
			el( 'img', { src: item.poster_url, alt: '' } ),
			item.can_edit ? el( 'button', { type: 'button', class: 'w87-medi__posterdel', 'aria-label': t.removePoster, title: t.removePoster, text: '×', onclick: function () {
				setPoster( 0 );
			} } ) : null,
		] ) : el( 'div', { class: 'w87-medi__posterimg is-empty' }, [ el( 'span', { class: 'w87-medi__art', 'aria-hidden': 'true' } ) ] );
		return el( 'section', { class: 'w87-medi__poster' }, [
			el( 'h3', { text: t.poster } ),
			el( 'div', { class: 'w87-medi__posterrow' }, [
				art,
				item.can_edit ? el( 'div', { class: 'w87-medi__posterbtns' }, [
					choose,
					el( 'button', { type: 'button', class: 'w87-btn w87-btn--ghost', text: t.uploadImage, onclick: function () {
						file.click();
					} } ),
					file,
				] ) : null,
			] ),
			el( 'p', { class: 'w87-medi__dfacts', text: t.posterHint } ),
			note,
		] );
	}

	/* ---------- upload ---------- */

	function upload( files ) {
		var list = Array.prototype.slice.call( files );
		var folder = state.folder > 0 ? state.folder : 0;
		var done = [];
		var chain = Promise.resolve();
		list.forEach( function ( file, i ) {
			chain = chain.then( function () {
				if ( cfg.maxUpload && file.size > cfg.maxUpload ) {
					say( fmt( t.tooBig, file.name ) );
					return null;
				}
				say( fmt( t.uploading, i + 1, list.length ) );
				var body = new window.FormData();
				body.append( 'file', file, file.name );
				return api( { path: '/wp/v2/media', method: 'POST', body: body } ).then( function ( m ) {
					done.push( m.id );
				} );
			} );
		} );
		chain.then( function () {
			if ( folder && done.length ) {
				return api( { path: '/w87/v1/medi/media/assign', method: 'POST', data: { ids: done, folder: folder } } );
			}
			return null;
		} ).then( function () {
			say( '' );
			refresh();
		}, function ( err ) {
			fail( err );
			refresh();
		} );
	}

	/* ---------- wiring ---------- */

	function refresh() {
		return loadFolders().then( loadMedia );
	}

	Array.prototype.forEach.call( root.querySelectorAll( '[data-medi-view]' ), function ( b ) {
		var on = b.getAttribute( 'data-medi-view' ) === state.view;
		b.classList.toggle( 'is-active', on );
		b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		b.addEventListener( 'click', function () {
			state.view = b.getAttribute( 'data-medi-view' );
			store( 'view', state.view );
			Array.prototype.forEach.call( root.querySelectorAll( '[data-medi-view]' ), function ( x ) {
				var active = x === b;
				x.classList.toggle( 'is-active', active );
				x.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
			renderGrid();
		} );
	} );

	var timer;
	if ( $.search ) {
		$.search.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				state.search = $.search.value.trim();
				state.page = 1;
				loadMedia();
			}, 300 );
		} );
	}
	if ( $.upload ) {
		$.upload.addEventListener( 'change', function () {
			if ( $.upload.files.length ) {
				upload( $.upload.files );
				$.upload.value = '';
			}
		} );
	}
	if ( $.newFolder ) {
		$.newFolder.addEventListener( 'click', function () {
			newFolderForm( state.folder > 0 ? state.folder : 0 );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var menu = root.querySelector( '.w87-medi__menu' );
		if ( menu && ! menu.contains( e.target ) && ! e.target.closest( '.w87-medi__more' ) ) {
			menu.remove();
		}
	} );

	/* ---------- layout: panels and thumbnail size ---------- */

	function pressed( btn, on ) {
		btn.classList.toggle( 'is-active', on );
		btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
	}
	function layout() {
		root.classList.toggle( 'is-folders-off', state.foldersOff );
		root.classList.toggle( 'is-details-off', state.detailsOff || ! state.current );
		root.setAttribute( 'data-size', state.size );
		Array.prototype.forEach.call( root.querySelectorAll( '[data-medi-toggle]' ), function ( b ) {
			pressed( b, b.getAttribute( 'data-medi-toggle' ) === 'folders' ? ! state.foldersOff : ! state.detailsOff );
		} );
		Array.prototype.forEach.call( root.querySelectorAll( '[data-medi-size]' ), function ( b ) {
			pressed( b, b.getAttribute( 'data-medi-size' ) === state.size );
		} );
	}
	Array.prototype.forEach.call( root.querySelectorAll( '[data-medi-toggle]' ), function ( b ) {
		b.addEventListener( 'click', function () {
			var key = b.getAttribute( 'data-medi-toggle' ) === 'folders' ? 'foldersOff' : 'detailsOff';
			state[ key ] = ! state[ key ];
			store( key === 'foldersOff' ? 'folders-off' : 'details-off', state[ key ] ? '1' : '0' );
			layout();
		} );
	} );
	Array.prototype.forEach.call( root.querySelectorAll( '[data-medi-size]' ), function ( b ) {
		b.addEventListener( 'click', function () {
			state.size = b.getAttribute( 'data-medi-size' );
			store( 'size', state.size );
			layout();
		} );
	} );
	layout();

	refresh();
}() );
