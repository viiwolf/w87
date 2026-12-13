/**
 * W87 Viza: the visual builder.
 *
 * Plain JavaScript and jQuery, no build step. The page is the real site page
 * in a frame; Viza keeps the layout as a tree (Section > Column > elements),
 * asks the server to draw changed parts, saves drafts by itself and only
 * changes the live page on Publish. The format on disk is [w87_*] shortcodes;
 * the server reads and writes it.
 */
( function ( $ ) {
	'use strict';

	var D = window.w87Viza;
	if ( ! D || ! document.getElementById( 'w87vz' ) ) {
		return;
	}
	var EL = D.elements;
	var CONTAINERS = [ 'section', 'column' ];
	var AUTOSAVE_MS = 2500;
	var COMPACT = 1280; // Window width below which Viza uses Canvas First.

	/* ------------------------------------------------------------------ */
	/* State                                                              */
	/* ------------------------------------------------------------------ */

	var S = {
		pageId: parseInt( D.post, 10 ) || 0,
		page: null,
		tree: [],
		sel: null,
		target: null, // Column to add the next element to.
		past: [],
		future: [],
		dirty: false,
		saving: false,
		saveAgain: false,
		failed: '',
		device: 'desktop',
		library: true,
		inspector: true,
		panel: 'node', // node | page | brand
		tab: 'content',
		libTab: 'elements',
		zoom: 100,
		typing: false,
		renderSeq: {}
	};
	var $app;
	var $frame;
	var fdoc = null;
	var $root = null;
	var timers = {};

	/* ------------------------------------------------------------------ */
	/* Helpers                                                            */
	/* ------------------------------------------------------------------ */

	function esc( s ) {
		return String( null === s || undefined === s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function uid() {
		return 'v' + Math.random().toString( 36 ).slice( 2, 10 );
	}

	function clone( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}

	function freshIds( node ) {
		node.id = uid();
		( node.children || [] ).forEach( freshIds );
		return node;
	}

	function normal( node ) {
		node.atts = node.atts || {};
		node.children = node.children || [];
		node.content = node.content || '';
		node.id = node.id || uid();
		node.children.forEach( normal );
		return node;
	}

	function isContainer( type ) {
		return CONTAINERS.indexOf( type ) > -1;
	}

	function field( type, key ) {
		var f = ( EL[ type ] && EL[ type ].fields ) || [];
		for ( var i = 0; i < f.length; i++ ) {
			if ( f[ i ].key === key ) {
				return f[ i ];
			}
		}
		return null;
	}

	function defaults( type ) {
		var out = {};
		( ( EL[ type ] && EL[ type ].fields ) || [] ).forEach( function ( f ) {
			if ( 'content' !== f.key && 'columns' !== f.type ) {
				out[ f.key ] = f.default;
			}
		} );
		return out;
	}

	function att( node, key ) {
		if ( node.atts && undefined !== node.atts[ key ] && '' !== node.atts[ key ] ) {
			return String( node.atts[ key ] );
		}
		var f = field( node.type, key );
		return f ? f.default : '';
	}

	function make( type ) {
		var f = field( type, 'content' );
		var node = { id: uid(), type: type, atts: {}, content: f ? f.default : '', children: [] };
		if ( 'section' === type ) {
			node.children.push( make( 'column' ) );
		}
		if ( 'column' === type ) {
			node.atts.width = '1/1';
		}
		return node;
	}

	/** Walk the tree: fn( node, list, index, parent ). Return false to stop. */
	function walk( list, fn, parent ) {
		for ( var i = 0; i < list.length; i++ ) {
			if ( false === fn( list[ i ], list, i, parent || null ) ) {
				return false;
			}
			if ( list[ i ].children && list[ i ].children.length && false === walk( list[ i ].children, fn, list[ i ] ) ) {
				return false;
			}
		}
		return true;
	}

	function find( id ) {
		var hit = null;
		walk( S.tree, function ( node, list, index, parent ) {
			if ( node.id === id ) {
				hit = { node: node, list: list, index: index, parent: parent };
				return false;
			}
		} );
		return hit;
	}

	function sectionOf( id ) {
		var f = find( id );
		while ( f && f.parent ) {
			f = find( f.parent.id );
		}
		return f ? f.node : null;
	}

	function label( node ) {
		if ( ! node ) {
			return '';
		}
		var base = EL[ node.type ] ? EL[ node.type ].label : node.type;
		if ( 'section' === node.type && node.atts.name ) {
			return node.atts.name;
		}
		if ( 'column' === node.type ) {
			return base + ' ' + att( node, 'width' );
		}
		return base;
	}

	function textOf( node ) {
		var t = node.atts.title || node.atts.label || node.atts.name || node.content || '';
		return $( '<div>' ).html( t ).text().trim().slice( 0, 40 );
	}

	// Interface icons (24 x 24 line drawings).
	var UI = {
		pen: 'M4 20h4L19 9l-4-4L4 16z M14 6l4 4',
		undo: 'M9 14L4 9l5-5 M4 9h11a5 5 0 0 1 0 10h-3',
		redo: 'M15 14l5-5-5-5 M20 9H9a5 5 0 0 0 0 10h3',
		eye: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
		layout: 'M4 4h16v16H4z M4 9h16 M10 9v11',
		plus: 'M12 5v14 M5 12h14',
		image: 'M4 4h16v16H4z M4 16l5-5 4 4 3-3 4 4 M15 9h.01',
		brush: 'M18 3.5a2.1 2.1 0 0 1 3 3L13.5 14 10.5 11z M10.5 11c-2.2-.3-4 1.3-4.3 3.3-.2 1.6-1 2.7-2.7 3.2 3 1.8 7.3 1.4 8.8-1.2.6-1 .7-2 .7-2.6',
		move: 'M12 3v18 M3 12h18 M9 6l3-3 3 3 M9 18l3 3 3-3 M6 9l-3 3 3 3 M18 9l3 3-3 3',
		editsq: 'M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5 M18.4 2.6a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z',
		copy: 'M9 9h10a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V10a1 1 0 0 1 1-1z M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1',
		more: 'M5 12h.01 M12 12h.01 M19 12h.01',
		help: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M9.5 9a2.5 2.5 0 0 1 5 .5c0 1.5-2.5 2-2.5 3.5 M12 17h.01',
		desktop: 'M3 4h18v12H3z M8 20h8 M12 16v4',
		tablet: 'M6 3h12v18H6z M11 18h2',
		mobile: 'M8 3h8v18H8z M11 18h2',
		section: 'M4 5h16v6H4z M4 14h7v5H4z M14 14h6v5h-6z',
		columns: 'M4 4h16v16H4z M9.3 4v16 M14.7 4v16',
		heading: 'M6 5h12 M12 5v14 M9 19h6',
		text: 'M4 6h16 M4 11h16 M4 16h10',
		button: 'M5 4l14 7-6 2-2 6z',
		card: 'M4 6h9v9H4z M11 9h9v9h-9z',
		star: 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9z',
		video: 'M3 6h13v12H3z M16 10l5-3v10l-5-3',
		quote: 'M5 11h4v6H4v-4c0-3 1-5 4-6 M14 11h4v6h-5v-4c0-3 1-5 4-6',
		chat: 'M4 5h16v11H8l-4 4z',
		spacer: 'M12 4v16 M8 8l4-4 4 4 M8 16l4 4 4-4',
		divider: 'M3 12h18',
		menu: 'M4 7h16 M4 12h16 M4 17h16',
		mail: 'M3 5h18v14H3z M3 6l9 7 9-7',
		pin: 'M12 22s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12z M12 10h.01',
		wordpress: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M6 8l4 11 2-6 2 6 4-11'
	};

	function icon( name ) {
		var d = UI[ name ] || UI.section;
		return '<svg class="w87vz-i" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' + ( 'more' === name ? '3' : '1.7' ) + '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
			d.split( ' M' ).map( function ( p, i ) {
				return '<path d="' + ( i ? 'M' : '' ) + p + '"/>';
			} ).join( '' ) + '</svg>';
	}

	function api( method, path, data ) {
		return $.ajax( {
			url: D.rest + path,
			method: method,
			data: data ? JSON.stringify( data ) : undefined,
			contentType: 'application/json',
			dataType: 'json',
			headers: { 'X-WP-Nonce': D.nonce }
		} );
	}

	function errText( xhr ) {
		return ( xhr && xhr.responseJSON && xhr.responseJSON.message ) || 'Something went wrong. Check your connection and try again.';
	}

	/* ------------------------------------------------------------------ */
	/* History, saving                                                    */
	/* ------------------------------------------------------------------ */

	function snapshot() {
		S.past.push( JSON.stringify( S.tree ) );
		if ( S.past.length > 100 ) {
			S.past.shift();
		}
		S.future = [];
	}

	function changed() {
		S.dirty = true;
		S.failed = '';
		status();
		clearTimeout( timers.autosave );
		timers.autosave = setTimeout( save, AUTOSAVE_MS );
		updateHistoryButtons();
	}

	function undo() {
		if ( ! S.past.length ) {
			return;
		}
		S.future.push( JSON.stringify( S.tree ) );
		S.tree = JSON.parse( S.past.pop() );
		afterHistory();
	}

	function redo() {
		if ( ! S.future.length ) {
			return;
		}
		S.past.push( JSON.stringify( S.tree ) );
		S.tree = JSON.parse( S.future.pop() );
		afterHistory();
	}

	function afterHistory() {
		if ( S.sel && ! find( S.sel ) ) {
			S.sel = null;
		}
		changed();
		renderAll();
		inspector();
		navigator();
	}

	function updateHistoryButtons() {
		$app.find( '[data-vz-act="undo"]' ).prop( 'disabled', ! S.past.length );
		$app.find( '[data-vz-act="redo"]' ).prop( 'disabled', ! S.future.length );
	}

	/** Save a draft (automatic). On a live page it waits beside it. */
	function save() {
		clearTimeout( timers.autosave );
		if ( ! S.page || ! S.dirty ) {
			return $.Deferred().resolve().promise();
		}
		if ( S.saving ) {
			S.saveAgain = true;
			return S.saving;
		}
		S.dirty = false;
		status( 'saving' );
		S.saving = api( 'POST', '/page/' + S.page.id, { tree: S.tree, title: S.page.title, mode: 'draft' } ).done( function ( p ) {
			S.page.hasDraft = p.hasDraft;
			S.page.preview = p.preview;
			S.page.status = p.status;
		} ).fail( function ( xhr ) {
			S.dirty = true;
			S.failed = errText( xhr );
		} ).always( function () {
			S.saving = false;
			status();
			if ( S.saveAgain ) {
				S.saveAgain = false;
				changed();
			}
		} );
		return S.saving;
	}

	function publish() {
		if ( ! S.page ) {
			return;
		}
		if ( S.page.live && ! S.page.hasDraft && ! S.dirty && ! S.saving ) {
			toast( 'Everything is published. Visitors see this version.' );
			return;
		}
		var msg = S.page.live
			? 'Publish your changes? Visitors see them straight away. WordPress keeps the previous version under Revisions.'
			: 'Publish this page? It becomes public straight away.';
		if ( ! window.confirm( msg ) ) { // eslint-disable-line no-alert
			return;
		}
		clearTimeout( timers.autosave );
		status( 'publishing' );
		$.when( S.saving ).always( function () {
			api( 'POST', '/page/' + S.page.id, { tree: S.tree, title: S.page.title, mode: 'publish' } ).done( function ( p ) {
				S.dirty = false;
				S.page = $.extend( S.page, p, { tree: null } );
				toast( 'Published. Visitors see this version now.' );
				refreshPageList( p );
			} ).fail( function ( xhr ) {
				S.failed = errText( xhr );
			} ).always( function () {
				status();
			} );
		} );
	}

	function discardDraft() {
		if ( ! window.confirm( 'Throw away your saved draft and go back to the published page? This cannot be undone.' ) ) { // eslint-disable-line no-alert
			return;
		}
		clearTimeout( timers.autosave );
		S.dirty = false;
		api( 'DELETE', '/page/' + S.page.id + '/draft' ).done( function () {
			open( S.page.id );
			toast( 'Draft discarded.' );
		} );
	}

	function preview() {
		var win = window.open( '', '_blank' );
		save().always( function () {
			if ( win ) {
				win.location = S.page.preview;
			}
		} );
	}

	function status( mode ) {
		var $s = $app.find( '.w87vz-state' );
		var text;
		var cls = 'is-ok';
		if ( 'saving' === mode ) {
			text = 'Saving…';
			cls = 'is-busy';
		} else if ( 'publishing' === mode ) {
			text = 'Publishing…';
			cls = 'is-busy';
		} else if ( S.failed ) {
			text = 'Not saved';
			cls = 'is-bad';
		} else if ( S.dirty ) {
			text = 'Unsaved changes';
			cls = 'is-busy';
		} else if ( S.page && S.page.live && S.page.hasDraft ) {
			text = 'Saved as draft';
			cls = 'is-draft';
		} else {
			text = 'Saved';
		}
		$s.attr( 'class', 'w87vz-state ' + cls ).attr( 'title', S.failed || ( S.page && S.page.live && S.page.hasDraft ? 'Your changes are saved. Visitors still see the published page until you Publish.' : '' ) ).find( 'span' ).text( text );
		$app.find( '[data-vz-act="publish"]' ).prop( 'disabled', 'publishing' === mode || ! S.page );
	}

	function toast( msg, bad ) {
		var $t = $( '<div class="w87vz-toast' + ( bad ? ' is-bad' : '' ) + '" role="status"></div>' ).text( msg ).appendTo( $app );
		setTimeout( function () {
			$t.addClass( 'is-out' );
			setTimeout( function () {
				$t.remove();
			}, 400 );
		}, 3200 );
	}

	/* ------------------------------------------------------------------ */
	/* Opening a page                                                     */
	/* ------------------------------------------------------------------ */

	function open( id, convert ) {
		S.pageId = id;
		S.sel = null;
		S.target = null;
		S.past = [];
		S.future = [];
		S.dirty = false;
		S.failed = '';
		$app.addClass( 'is-loading' );
		api( 'GET', '/page/' + id + ( convert ? '?convert=1' : '' ) ).done( function ( p ) {
			S.page = p;
			S.tree = ( p.tree || [] ).map( normal );
			$app.find( '.w87vz-title' ).text( p.title || '(no title)' );
			$app.find( '.w87vz-pick select' ).val( String( id ) );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', D.url + '&post=' + id );
			}
			status();
			updateHistoryButtons();
			loadFrame( p.frame );
			inspector();
			navigator();
		} ).fail( function ( xhr ) {
			toast( errText( xhr ), true );
			$app.removeClass( 'is-loading' );
		} );
	}

	function loadFrame( src ) {
		fdoc = null;
		$root = null;
		$frame.off( 'load' ).one( 'load', function () {
			try {
				fdoc = $frame[ 0 ].contentDocument;
			} catch ( e ) {
				fdoc = null;
			}
			$app.removeClass( 'is-loading' );
			$root = fdoc ? $( fdoc ).find( '[data-vz-root]' ).first() : null;
			if ( ! $root || ! $root.length ) {
				$app.find( '.w87vz-stage-note' ).html( 'This page\'s template does not show the page body, so Viza cannot edit it here. Choose a page template with content, or <a href="' + esc( S.page.edit ) + '">open it in WordPress</a>.' ).show();
				return;
			}
			$app.find( '.w87vz-stage-note' ).hide();
			bindFrame();
			renderAll();
		} );
		$frame.attr( 'src', src );
	}

	/* ------------------------------------------------------------------ */
	/* Canvas                                                             */
	/* ------------------------------------------------------------------ */

	function renderAll() {
		if ( ! $root ) {
			return;
		}
		if ( null === S.page.tree && ! S.page.viza && ! S.tree.length ) {
			$root.html( startScreen( true ) );
			return;
		}
		if ( ! S.tree.length ) {
			$root.html( startScreen( false ) );
			return;
		}
		var seq = ( S.renderSeq.all = ( S.renderSeq.all || 0 ) + 1 );
		api( 'POST', '/render', { nodes: S.tree } ).done( function ( r ) {
			if ( seq !== S.renderSeq.all ) {
				return;
			}
			$root.html( r.html );
			afterRender();
		} );
	}

	/** Draw one node again (debounced), with its children. */
	function renderNode( id ) {
		clearTimeout( timers[ 'r' + id ] );
		timers[ 'r' + id ] = setTimeout( function () {
			var f = find( id );
			if ( ! f || ! $root ) {
				return;
			}
			var seq = ( S.renderSeq[ id ] = ( S.renderSeq[ id ] || 0 ) + 1 );
			api( 'POST', '/render', { nodes: [ f.node ] } ).done( function ( r ) {
				if ( seq !== S.renderSeq[ id ] ) {
					return;
				}
				var $old = $root.find( '[data-vz-id="' + id + '"]' ).first();
				if ( $old.length ) {
					$old.replaceWith( r.html );
					afterRender();
				} else {
					renderAll();
				}
			} );
		}, 60 );
	}

	/** After a structural change: draw the section again, or the page. */
	function renderAround( id ) {
		var sec = id ? sectionOf( id ) : null;
		if ( sec && $root && $root.find( '[data-vz-id="' + sec.id + '"]' ).length ) {
			renderNode( sec.id );
		} else {
			renderAll();
		}
	}

	function startScreen( legacy ) {
		if ( legacy ) {
			return '<div class="w87vz-start"><h2>This page was made with the WordPress editor</h2>' +
				'<p>Bring it into Viza to edit it here. The current content comes along as one block you can build around. Nothing changes for visitors until you publish.</p>' +
				'<p><button type="button" class="w87vz-start__btn is-primary" data-vz-start="convert">Bring it into Viza</button> <button type="button" class="w87vz-start__btn" data-vz-start="blank">Start blank</button></p></div>';
		}
		var html = '<div class="w87vz-start"><h2>Start your page</h2><p>Pick a layout to begin, or add a section from the library.</p><div class="w87vz-start__grid">';
		D.layouts.forEach( function ( l ) {
			html += '<button type="button" class="w87vz-start__card" data-vz-layout="' + esc( l.slug ) + '"><strong>' + esc( l.label ) + '</strong><span>' + esc( l.desc ) + '</span></button>';
		} );
		return html + '</div></div>';
	}

	function afterRender() {
		if ( ! $root ) {
			return;
		}
		// Every text on the page is editable straight away: one click puts the
		// cursor there and selects the element.
		$root.find( '[data-vz-edit]' ).attr( { contenteditable: 'true', spellcheck: 'true' } );
		showSelection();
	}

	function nodeEl( id ) {
		return $root ? $root.find( '[data-vz-id="' + id + '"]' ).first() : $();
	}

	/* Frame events ------------------------------------------------------- */

	function bindFrame() {
		var $doc = $( fdoc );
		$doc.find( 'head' ).append( '<style id="w87vz-live">' + frameCss() + '</style>' );
		var $ui = $( '<div class="w87vz-ui"><div class="w87vz-box"></div><div class="w87vz-badge"></div><div class="w87vz-cols"></div><div class="w87vz-tools"></div></div>' ).appendTo( fdoc.body );

		$doc.on( 'mouseover', '[data-vz-id]', function ( e ) {
			e.stopPropagation();
			$root.find( '.vz-hover' ).removeClass( 'vz-hover' );
			$( this ).addClass( 'vz-hover' );
		} ).on( 'mouseleave', '[data-vz-root]', function () {
			$root.find( '.vz-hover' ).removeClass( 'vz-hover' );
		} );

		$doc.on( 'click', function ( e ) {
			var $t = $( e.target );
			if ( $t.closest( '.w87vz-ui' ).length ) {
				return;
			}
			if ( $t.closest( 'a, button, input, select, form' ).length && ! $t.closest( '[contenteditable="true"]' ).length ) {
				e.preventDefault();
			}
			var $add = $t.closest( '[data-vz-add]' );
			if ( $add.length ) {
				var $col = $add.closest( '[data-vz-type="column"]' );
				var $sec = $add.closest( '[data-vz-type="section"]' );
				S.target = $col.length ? $col.attr( 'data-vz-id' ) : null;
				if ( ! S.target && $sec.length ) {
					var sec = find( $sec.attr( 'data-vz-id' ) );
					if ( sec ) {
						snapshot();
						sec.node.children.push( make( 'column' ) );
						S.target = sec.node.children[ sec.node.children.length - 1 ].id;
						changed();
						renderNode( sec.node.id );
					}
				}
				showLibrary( 'elements' );
				toast( 'Choose an element to add to this column.' );
				return;
			}
			var $start = $t.closest( '[data-vz-start]' );
			if ( $start.length ) {
				if ( 'convert' === $start.attr( 'data-vz-start' ) ) {
					open( S.page.id, true );
				} else {
					S.page.tree = [];
					S.page.viza = true;
					renderAll();
				}
				return;
			}
			var $layout = $t.closest( '[data-vz-layout]' );
			if ( $layout.length ) {
				insertLayout( $layout.attr( 'data-vz-layout' ) );
				return;
			}
			var $node = $t.closest( '[data-vz-id]' );
			if ( $node.length ) {
				select( $node.attr( 'data-vz-id' ), true );
			} else {
				select( null );
			}
		} );

		// Typing on the page.
		$doc.on( 'focus', '[data-vz-edit]', function () {
			S.typing = false;
		} ).on( 'input', '[data-vz-edit]', function () {
			var $e = $( this );
			var id = $e.closest( '[data-vz-id]' ).attr( 'data-vz-id' );
			var f = find( id );
			if ( ! f ) {
				return;
			}
			if ( ! S.typing ) {
				snapshot();
				S.typing = true;
			}
			var key = $e.attr( 'data-vz-edit' );
			var value = $e.attr( 'data-vz-rich' ) ? $e.html() : ( 'content' === key ? $e.html() : $e.text() );
			if ( 'content' === key ) {
				f.node.content = value;
			} else {
				f.node.atts[ key ] = value;
			}
			$app.find( '.w87vz-field [data-vz-key="' + key + '"]' ).filter( function () {
				return $( this ).closest( '[data-vz-for]' ).attr( 'data-vz-for' ) === id;
			} ).val( 'content' === key ? f.node.content : value );
			changed();
			navigatorText( id );
		} ).on( 'blur', '[data-vz-edit]', function () {
			S.typing = false;
		} ).on( 'paste', '[data-vz-edit]', function ( e ) {
			e.preventDefault();
			var text = ( e.originalEvent.clipboardData || window.clipboardData ).getData( 'text/plain' );
			fdoc.execCommand( 'insertText', false, text );
		} ).on( 'keydown', '[data-vz-edit]', function ( e ) {
			if ( 'Enter' === e.key && ! $( this ).attr( 'data-vz-rich' ) && ! e.shiftKey ) {
				e.preventDefault();
				this.blur();
			}
		} );

		$doc.on( 'keydown', keys );
		$( fdoc.defaultView ).on( 'scroll resize', function () {
			placeUi();
		} );

		$ui.on( 'click', '[data-vz-tool]', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			tool( $( this ).attr( 'data-vz-tool' ), $( this ).attr( 'data-vz-n' ) );
		} );
	}

	function frameCss() {
		return '.vz-hover:not(.vz-sel){outline:1px dashed rgba(0,143,224,.85);outline-offset:-1px}';
	}

	/* Selection ---------------------------------------------------------- */

	function select( id, fromCanvas ) {
		if ( S.sel !== id ) {
			S.target = null;
		}
		S.sel = id;
		if ( 'node' !== S.panel && id ) {
			S.panel = 'node';
		}
		showSelection();
		inspector();
		navigatorSelect();
	}

	function showSelection() {
		if ( ! $root ) {
			return;
		}
		$root.find( '.vz-sel' ).removeClass( 'vz-sel' );
		var $ui = $( fdoc.body ).find( '.w87vz-ui' );
		var f = S.sel ? find( S.sel ) : null;
		if ( ! f ) {
			$ui.removeClass( 'is-on' );
			return;
		}
		nodeEl( S.sel ).addClass( 'vz-sel' );
		var isSec = 'section' === f.node.type;
		var tag = ( EL[ f.node.type ] ? EL[ f.node.type ].label : f.node.type ) + ( isSec && f.node.atts.name ? ' · ' + f.node.atts.name : '' );
		$ui.find( '.w87vz-badge' ).text( tag );
		var cols = '';
		if ( isSec ) {
			var n = rowColumns( f.node ).length;
			cols = '<span>Columns</span>';
			[ 2, 3, 4 ].forEach( function ( k ) {
				cols += '<button type="button" data-vz-tool="cols" data-vz-n="' + k + '" class="' + ( k === n ? 'is-on' : '' ) + '" aria-pressed="' + ( k === n ) + '">' + k + '</button>';
			} );
		}
		$ui.find( '.w87vz-cols' ).html( cols );
		var tools = '<span class="w87vz-tbar">' +
			'<button type="button" data-vz-tool="menu" data-vz-n="move" title="Move" aria-label="Move">' + icon( 'move' ) + '</button>' +
			'<button type="button" data-vz-tool="edit" title="Settings" aria-label="Settings">' + icon( 'editsq' ) + '</button>' +
			'<button type="button" data-vz-tool="dup" title="Duplicate" aria-label="Duplicate">' + icon( 'copy' ) + '</button>' +
			'<button type="button" data-vz-tool="menu" data-vz-n="more" title="More" aria-label="More">' + icon( 'more' ) + '</button></span>' +
			( isSec ? '<button type="button" class="w87vz-addcol" data-vz-tool="addcol">' + icon( 'plus' ) + 'Add column</button>' : '' ) +
			'<div class="w87vz-menu" data-vz-menu="move" hidden><button type="button" data-vz-tool="up">Move up</button><button type="button" data-vz-tool="down">Move down</button></div>' +
			'<div class="w87vz-menu" data-vz-menu="more" hidden>' +
			( f.parent ? '<button type="button" data-vz-tool="parent">Select the ' + esc( ( 'section' === f.parent.type ? 'section' : 'column' ) ) + '</button>' : '' ) +
			'<button type="button" data-vz-tool="dup">Duplicate</button><button type="button" class="is-bad" data-vz-tool="del">Delete</button></div>';
		$ui.find( '.w87vz-tools' ).html( tools );
		$ui.addClass( 'is-on' ).toggleClass( 'is-section', isSec ).toggleClass( 'is-column', 'column' === f.node.type );
		placeUi();
	}

	function placeUi() {
		if ( ! fdoc || ! S.sel ) {
			return;
		}
		var $el = nodeEl( S.sel );
		var $ui = $( fdoc.body ).find( '.w87vz-ui' );
		if ( ! $el.length ) {
			$ui.removeClass( 'is-on' );
			return;
		}
		var r = $el[ 0 ].getBoundingClientRect();
		var win = fdoc.defaultView;
		$ui.css( {
			top: ( r.top + win.scrollY ) + 'px',
			left: ( r.left + win.scrollX ) + 'px',
			width: r.width + 'px',
			height: r.height + 'px'
		} );
	}

	function scrollTo( id ) {
		var $el = nodeEl( id );
		if ( $el.length && $el[ 0 ].scrollIntoView ) {
			$el[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
		}
	}

	/* Editing the tree --------------------------------------------------- */

	function tool( name, n ) {
		var f = find( S.sel );
		if ( ! f ) {
			return;
		}
		if ( 'menu' === name ) {
			var $m = $( fdoc.body ).find( '.w87vz-menu[data-vz-menu="' + n + '"]' );
			var open = $m.prop( 'hidden' );
			$( fdoc.body ).find( '.w87vz-menu' ).prop( 'hidden', true );
			$m.prop( 'hidden', ! open );
			return;
		}
		if ( 'edit' === name ) {
			S.panel = 'node';
			setInspector( true );
			inspector();
			return;
		}
		if ( 'parent' === name && f.parent ) {
			select( f.parent.id );
			return;
		}
		if ( 'cols' === name ) {
			setColumns( f.node, parseInt( n, 10 ) );
			return;
		}
		if ( 'addcol' === name ) {
			addColumn( f.node );
			return;
		}
		snapshot();
		var structural = f.parent ? f.parent.id : null;
		if ( 'up' === name || 'down' === name ) {
			var to = f.index + ( 'up' === name ? -1 : 1 );
			if ( to < 0 || to >= f.list.length ) {
				S.past.pop();
				return;
			}
			f.list.splice( to, 0, f.list.splice( f.index, 1 )[ 0 ] );
		} else if ( 'dup' === name ) {
			var copy = freshIds( clone( f.node ) );
			f.list.splice( f.index + 1, 0, copy );
			S.sel = copy.id;
		} else if ( 'del' === name ) {
			f.list.splice( f.index, 1 );
			S.sel = f.parent ? f.parent.id : null;
		}
		changed();
		if ( structural ) {
			renderAround( structural );
		} else {
			renderAll();
		}
		inspector();
		navigator();
	}

	/** The section's side-by-side columns: all but full-width ones (when there are others). */
	function rowColumns( section ) {
		var row = section.children.filter( function ( c ) {
			return '1/1' !== att( c, 'width' );
		} );
		return row.length ? row : section.children.slice();
	}

	function setColumns( section, n ) {
		snapshot();
		var widths = { 1: '1/1', 2: '1/2', 3: '1/3', 4: '1/4' };
		var row = rowColumns( section );
		var last = row.length ? row[ row.length - 1 ] : null;
		var at = last ? section.children.indexOf( last ) + 1 : section.children.length;
		while ( row.length < n ) {
			var col = make( 'column' );
			section.children.splice( at++, 0, col );
			row.push( col );
		}
		if ( row.length > n ) {
			row.splice( n ).forEach( function ( c ) {
				row[ n - 1 ].children = row[ n - 1 ].children.concat( c.children );
				section.children.splice( section.children.indexOf( c ), 1 );
			} );
		}
		row.forEach( function ( c ) {
			c.atts.width = widths[ n ];
		} );
		changed();
		renderNode( section.id );
		inspector();
		navigator();
	}

	function addColumn( section ) {
		var n = rowColumns( section ).length + 1;
		if ( n > 6 ) {
			toast( 'A section holds up to six columns.', true );
			return;
		}
		if ( n <= 4 ) {
			setColumns( section, n );
			return;
		}
		snapshot();
		rowColumns( section ).forEach( function ( c ) {
			c.atts.width = '1/6';
		} );
		section.children.push( $.extend( make( 'column' ), { atts: { width: '1/6' } } ) );
		changed();
		renderNode( section.id );
		navigator();
	}

	/** Add an element: into the chosen column, after the selection, or as a new section. */
	function insertElement( type ) {
		var node = 'columns' === type || 'section' === type ? normal( freshIds( clone( D.starters[ type ] ) ) ) : make( type );
		if ( 'section' === node.type ) {
			insertSection( node );
			return;
		}
		snapshot();
		var col = null;
		var at = -1;
		var f = S.target ? find( S.target ) : ( S.sel ? find( S.sel ) : null );
		if ( f && 'column' === f.node.type ) {
			col = f.node;
		} else if ( f && 'section' === f.node.type ) {
			col = f.node.children[ f.node.children.length - 1 ];
		} else if ( f && f.parent && 'column' === f.parent.type ) {
			col = f.parent;
			at = f.index + 1;
		}
		if ( ! col ) {
			var sec = make( 'section' );
			sec.children[ 0 ].children.push( node );
			S.tree.push( sec );
			finishInsert( node, null );
			return;
		}
		if ( at < 0 ) {
			col.children.push( node );
		} else {
			col.children.splice( at, 0, node );
		}
		finishInsert( node, col.id );
	}

	function insertSection( sec ) {
		snapshot();
		var top = S.sel ? sectionOf( S.sel ) : null;
		var i = top ? S.tree.indexOf( top ) + 1 : S.tree.length;
		S.tree.splice( i, 0, sec );
		if ( S.page ) {
			S.page.viza = true;
		}
		finishInsert( sec, null );
	}

	function insertLayout( slug ) {
		var l = D.layouts.filter( function ( x ) {
			return x.slug === slug;
		} )[ 0 ];
		if ( l ) {
			insertSection( normal( freshIds( clone( l.tree ) ) ) );
		}
	}

	function finishInsert( node, around ) {
		S.target = null;
		S.sel = node.id;
		changed();
		if ( around ) {
			renderAround( around );
		} else {
			renderAll();
		}
		inspector();
		navigator();
		setTimeout( function () {
			scrollTo( node.id );
		}, 600 );
	}

	function setAtt( id, key, value, discrete ) {
		var f = find( id );
		if ( ! f ) {
			return;
		}
		if ( discrete ) {
			snapshot();
		}
		if ( 'content' === key ) {
			f.node.content = value;
		} else {
			f.node.atts[ key ] = value;
		}
		changed();
		renderNode( id );
		if ( 'name' === key ) {
			navigatorText( id );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Inspector                                                          */
	/* ------------------------------------------------------------------ */

	var TABS = [ [ 'content', 'Content' ], [ 'style', 'Style' ], [ 'layout', 'Advanced' ] ];

	function inspector() {
		var $p = $app.find( '.w87vz-inspector' );
		if ( 'page' === S.panel ) {
			$p.html( pagePanel() );
			return;
		}
		if ( 'brand' === S.panel ) {
			$p.html( brandPanel() );
			return;
		}
		var f = S.sel ? find( S.sel ) : null;
		if ( ! f ) {
			$p.html( panelHead( 'Settings', '' ) +
				'<div class="w87vz-scroll"><div class="w87vz-insp__body"><p class="w87vz-hint">Select an element on the page to edit it. Click text on the canvas to edit it in place.</p>' + storage( null ) + '</div></div>' );
			return;
		}
		var node = f.node;
		var el = EL[ node.type ];
		var rc = 'section' === node.type ? rowColumns( node ).length : 0;
		var detail = 'section' === node.type ? rc + ' column' + ( 1 === rc ? '' : 's' ) : ( 'column' === node.type ? node.children.length + ' element' + ( 1 === node.children.length ? '' : 's' ) : ( textOf( node ) ? '“' + textOf( node ) + '”' : el.label ) );
		var html = panelHead( label( node ), el.label ) + '<nav class="w87vz-tabs" role="tablist">';
		TABS.forEach( function ( t ) {
			html += '<button type="button" role="tab" aria-selected="' + ( S.tab === t[ 0 ] ) + '" class="' + ( S.tab === t[ 0 ] ? 'is-on' : '' ) + '" data-vz-tab="' + t[ 0 ] + '">' + t[ 1 ] + '</button>';
		} );
		html += '</nav><div class="w87vz-scroll"><div class="w87vz-insp__body" data-vz-for="' + esc( node.id ) + '">';
		html += '<div class="w87vz-picked">' + icon( 'editsq' ) + '<div><strong>Selected on page</strong><span>' + esc( 'section' === node.type || 'column' === node.type ? label( node ) + ' · ' + detail : detail ) + '</span></div></div>';
		if ( 'content' === S.tab && 'section' === node.type ) {
			html += sectionQuick( node );
		}
		html += fieldsHtml( node, S.tab );
		if ( 'content' === S.tab && 'section' === node.type ) {
			html += columnContent( node );
		}
		html += '<p class="w87vz-hint">' + ( 'content' === S.tab ? 'Click text on the canvas to edit it in place.' : 'Settings stay grouped by purpose, with sensible defaults.' ) + '</p>';
		html += ( 'layout' === S.tab ? storage( node ) : '' ) + '</div></div>';
		$p.html( html );
		$p.find( 'details[data-vz-group]' ).each( function () {
			if ( S.openGroups && S.openGroups[ $( this ).attr( 'data-vz-group' ) ] ) {
				this.open = true;
			}
		} );
	}

	/** A panel's header: title, kind (cyan) and, in Canvas First, Collapse. */
	function panelHead( title, kind ) {
		return '<header class="w87vz-insp__head"><h2>' + esc( title ) + '</h2>' + ( kind ? '<span class="w87vz-kind">' + esc( kind ) + '</span>' : '' ) +
			'<button type="button" class="w87vz-collapse" data-vz-act="inspector">Collapse</button></header>';
	}

	function storage( node ) {
		var code = '[w87_section][w87_column]…';
		if ( node ) {
			code = '[w87_' + node.type + ']' + ( node.children[ 0 ] ? '[w87_' + node.children[ 0 ].type + ']…' : '…' );
		}
		return '<div class="w87vz-storage"><span>Storage: W87 shortcodes in page content</span><code>' + esc( code ) + '</code></div>';
	}

	/** A section's main texts, editable from the Content tab. */
	function sectionQuick( section ) {
		var heading = null;
		var text = null;
		walk( section.children, function ( n ) {
			if ( ! heading && 'heading' === n.type && 'eyebrow' !== n.atts.look ) {
				heading = n;
			}
			if ( ! text && 'text' === n.type ) {
				text = n;
			}
		} );
		var html = '';
		if ( heading ) {
			html += quickField( heading, 'content', 'Section heading', $( '<div>' ).html( heading.content ).text() );
		}
		if ( text ) {
			html += quickField( text, 'content', 'Supporting text', $( '<div>' ).html( text.content ).text(), true );
		}
		return html;
	}

	function quickField( node, key, title, value, area ) {
		return '<label class="w87vz-field" data-vz-for="' + esc( node.id ) + '"><span>' + esc( title ) + '</span>' +
			( area ? '<textarea rows="3" data-vz-quick="' + esc( key ) + '" data-vz-key="' + esc( key ) + '">' + esc( value ) + '</textarea>'
				: '<input type="text" data-vz-quick="' + esc( key ) + '" data-vz-key="' + esc( key ) + '" value="' + esc( value ) + '">' ) + '</label>';
	}

	/** Every short text in a section's columns, in one group. */
	function columnContent( section ) {
		var rows = '';
		section.children.forEach( function ( col, i ) {
			col.children.forEach( function ( n ) {
				var key = { button: 'label', card: 'title', heading: 'content' }[ n.type ];
				if ( ! key ) {
					return;
				}
				var value = 'content' === key ? $( '<div>' ).html( n.content ).text() : att( n, key );
				rows += quickField( n, key, 'Column ' + ( i + 1 ) + ' · ' + EL[ n.type ].label, value );
			} );
		} );
		return rows ? '<details class="w87vz-group" data-vz-group="colcontent"><summary>Column content</summary>' + rows + '</details>' : '';
	}

	function fieldsHtml( node, tab ) {
		var groups = {};
		var order = [];
		( EL[ node.type ].fields || [] ).forEach( function ( f ) {
			if ( f.tab !== tab || 'hidden' === f.type ) {
				return;
			}
			if ( 'section' === node.type && 'content' === tab && 'name' === f.key ) {
				f = $.extend( {}, f, { label: 'Section label', opts: $.extend( {}, f.opts, { help: '' } ) } );
			}
			var g = f.group || '';
			if ( ! groups[ g ] ) {
				groups[ g ] = [];
				order.push( g );
			}
			groups[ g ].push( f );
		} );
		var html = '';
		order.forEach( function ( g ) {
			var inner = groups[ g ].map( function ( f ) {
				return fieldHtml( node, f );
			} ).join( '' );
			html += '' === g ? inner : '<details class="w87vz-group" data-vz-group="' + esc( g ) + '"><summary>' + esc( g ) + '</summary>' + inner + '</details>';
		} );
		if ( 'wp' === node.type && 'content' === tab ) {
			html += '<p class="w87vz-hint">This is the page\'s earlier content from the WordPress editor. Build new sections around it, or delete it when you no longer need it.</p>';
		}
		return html;
	}

	function shown( node, f ) {
		var show = f.opts && f.opts.show;
		if ( ! show ) {
			return true;
		}
		return Object.keys( show ).every( function ( k ) {
			return att( node, k ) === show[ k ];
		} );
	}

	function fieldHtml( node, f ) {
		var v = 'content' === f.key ? node.content : att( node, f.key );
		var k = esc( f.key );
		var o = f.opts || {};
		var help = o.help ? '<small>' + esc( o.help ) + '</small>' : '';
		var hide = shown( node, f ) ? '' : ' hidden';
		var lab = '<span>' + esc( f.label ) + '</span>';
		var ctl = '';
		switch ( f.type ) {
			case 'textarea':
				ctl = '<textarea rows="3" data-vz-key="' + k + '">' + esc( $( '<div>' ).html( String( v ).replace( /<br\s*\/?>/gi, '\n' ) ).text() ) + '</textarea>';
				break;
			case 'rich':
				ctl = '<textarea rows="5" class="is-code" data-vz-key="' + k + '" data-vz-rich="1">' + esc( v ) + '</textarea><small>Or click the text on the page to edit it there.</small>';
				break;
			case 'select':
				ctl = '<select data-vz-key="' + k + '">' + Object.keys( o.options || {} ).map( function ( val ) {
					return '<option value="' + esc( val ) + '"' + ( val === v ? ' selected' : '' ) + '>' + esc( o.options[ val ] ) + '</option>';
				} ).join( '' ) + '</select>';
				break;
			case 'range':
				ctl = '<div class="w87vz-range"><input type="range" min="' + o.min + '" max="' + o.max + '" step="' + ( o.step || 1 ) + '" value="' + esc( v ) + '" data-vz-key="' + k + '">' +
					'<input type="number" min="' + o.min + '" max="' + o.max + '" step="' + ( o.step || 1 ) + '" value="' + esc( v ) + '" data-vz-key="' + k + '"><em>' + esc( '0' === String( v ) && o.zero ? o.zero : ( o.unit || '' ) ) + '</em></div>';
				break;
			case 'toggle':
				ctl = '<span class="w87vz-switch"><input type="checkbox" data-vz-key="' + k + '"' + ( '1' === v ? ' checked' : '' ) + '><i></i></span>';
				return '<label class="w87vz-field is-toggle"' + hide + '>' + lab + ctl + help + '</label>';
			case 'color':
				ctl = '<div class="w87vz-swatches" data-vz-key="' + k + '">' +
					'<button type="button" class="w87vz-sw is-none' + ( 'none' === v || '' === v ? ' is-on' : '' ) + '" data-vz-val="none" title="None"></button>' +
					D.palette.map( function ( p ) {
						return '<button type="button" class="w87vz-sw' + ( v === p.slug ? ' is-on' : '' ) + '" data-vz-val="' + esc( p.slug ) + '" title="' + esc( p.slug ) + '" style="background:' + esc( p.hex ) + '"></button>';
					} ).join( '' ) +
					'<label class="w87vz-sw is-custom' + ( /^#/.test( v ) ? ' is-on' : '' ) + '" title="Custom colour" style="' + ( /^#/.test( v ) ? 'background:' + esc( v ) : '' ) + '"><input type="color" value="' + esc( /^#/.test( v ) ? v : '#c90078' ) + '" data-vz-key="' + k + '"></label></div>';
				return '<div class="w87vz-field"' + hide + '>' + lab + ctl + help + '</div>';
			case 'gradient':
				ctl = '<div class="w87vz-grads" data-vz-key="' + k + '">' + Object.keys( D.gradients ).map( function ( g ) {
					return '<button type="button" class="w87vz-grad' + ( v === g ? ' is-on' : '' ) + '" data-vz-val="' + esc( g ) + '" title="' + esc( g ) + '" style="background:' + esc( D.gradients[ g ] ) + '"></button>';
				} ).join( '' ) + '</div>';
				return '<div class="w87vz-field"' + hide + '>' + lab + ctl + '</div>';
			case 'image':
				var url = String( v ).split( '|' )[ 1 ] || '';
				ctl = '<div class="w87vz-img" data-vz-key="' + k + '">' + ( url ? '<img src="' + esc( url ) + '" alt="">' : '' ) +
					'<div><button type="button" class="w87vz-btn" data-vz-media="' + k + '">' + ( url ? 'Replace' : 'Choose image' ) + '</button>' +
					( url ? ' <button type="button" class="w87vz-btn is-quiet" data-vz-clear="' + k + '">Remove</button>' : '' ) + '</div></div>';
				return '<div class="w87vz-field"' + hide + '>' + lab + ctl + help + '</div>';
			case 'icon':
				ctl = '<div class="w87vz-icons" data-vz-key="' + k + '">' + Object.keys( D.icons ).map( function ( n ) {
					return '<button type="button" class="' + ( v === n ? 'is-on' : '' ) + '" data-vz-val="' + esc( n ) + '" title="' + esc( n ) + '">' + D.icons[ n ] + '</button>';
				} ).join( '' ) + '</div>';
				return '<div class="w87vz-field"' + hide + '>' + lab + ctl + '</div>';
			case 'columns':
				var n = rowColumns( node ).length;
				ctl = '<div class="w87vz-colpick">' + [ 1, 2, 3, 4 ].map( function ( c ) {
					return '<button type="button" data-vz-cols="' + c + '" class="' + ( c === n ? 'is-on' : '' ) + '">' + c + '</button>';
				} ).join( '' ) + '<button type="button" data-vz-addcol="1">+ Add column</button></div><small>Each column\'s width is in its own settings (select the column).</small>';
				return '<div class="w87vz-field">' + lab + ctl + '</div>';
			default:
				ctl = '<input type="' + ( 'url' === f.type ? 'url' : 'text' ) + '" data-vz-key="' + k + '" value="' + esc( v ) + '"' + ( 'url' === f.type ? ' placeholder="https://"' : '' ) + '>';
		}
		return '<label class="w87vz-field"' + hide + '>' + lab + ctl + help + '</label>';
	}

	function bindInspector() {
		var $p = $app.find( '.w87vz-inspector' );
		$p.on( 'click', '[data-vz-tab]', function () {
			S.tab = $( this ).attr( 'data-vz-tab' );
			inspector();
		} );
		$p[ 0 ].addEventListener( 'toggle', function ( e ) {
			if ( e.target.matches && e.target.matches( 'details[data-vz-group]' ) ) {
				S.openGroups = S.openGroups || {};
				S.openGroups[ e.target.getAttribute( 'data-vz-group' ) ] = e.target.open;
			}
		}, true );

		// Text inputs: one undo step per field visit.
		$p.on( 'focus', 'input[type=text], input[type=url], textarea', function () {
			S.typing = false;
		} );
		$p.on( 'input', 'input[type=text], input[type=url], textarea', function () {
			var $i = $( this );
			var id = $i.closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			var key = $i.attr( 'data-vz-key' );
			if ( ! S.typing ) {
				snapshot();
				S.typing = true;
			}
			var val = $i.val();
			if ( $i.attr( 'data-vz-quick' ) && 'content' === key ) {
				var f = find( id );
				val = 'text' === f.node.type ? '<p>' + esc( val ).replace( /\n\n+/g, '</p><p>' ).replace( /\n/g, '<br>' ) + '</p>' : esc( val ).replace( /\n/g, '<br>' );
			} else if ( 'content' === key && ! $i.attr( 'data-vz-rich' ) ) {
				val = esc( val ).replace( /\n/g, '<br>' );
			}
			setAtt( id, key, val, false );
		} );
		$p.on( 'change', 'select, input[type=checkbox]', function () {
			var $i = $( this );
			var id = $i.closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			var val = 'checkbox' === this.type ? ( this.checked ? '1' : '0' ) : $i.val();
			setAtt( id, $i.attr( 'data-vz-key' ), val, true );
			refreshShown( id );
		} );
		$p.on( 'input', 'input[type=range], input[type=number]', function () {
			var $i = $( this );
			var id = $i.closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			$i.siblings( 'input' ).val( $i.val() );
			if ( ! S.typing ) {
				snapshot();
				S.typing = true;
			}
			setAtt( id, $i.attr( 'data-vz-key' ), $i.val(), false );
		} ).on( 'change', 'input[type=range], input[type=number]', function () {
			S.typing = false;
		} );
		$p.on( 'click', '[data-vz-val]', function () {
			var $b = $( this );
			var $w = $b.closest( '[data-vz-key]' );
			var id = $b.closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			$w.find( '.is-on' ).removeClass( 'is-on' );
			$b.addClass( 'is-on' );
			setAtt( id, $w.attr( 'data-vz-key' ), $b.attr( 'data-vz-val' ), true );
		} );
		$p.on( 'input', 'input[type=color]', function () {
			var id = $( this ).closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			var $w = $( this ).closest( '.w87vz-swatches' );
			$w.find( '.is-on' ).removeClass( 'is-on' );
			$( this ).parent().addClass( 'is-on' ).css( 'background', this.value );
			if ( ! S.typing ) {
				snapshot();
				S.typing = true;
			}
			setAtt( id, $w.attr( 'data-vz-key' ), this.value, false );
		} );
		$p.on( 'click', '[data-vz-media]', function () {
			var key = $( this ).attr( 'data-vz-media' );
			var id = $( this ).closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			media( function ( a ) {
				setAtt( id, key, a.id + '|' + a.url, true );
				if ( 'image' === key && ! find( id ).node.atts.alt && a.alt ) {
					find( id ).node.atts.alt = a.alt;
				}
				inspector();
			} );
		} );
		$p.on( 'click', '[data-vz-clear]', function () {
			var id = $( this ).closest( '[data-vz-for]' ).attr( 'data-vz-for' );
			setAtt( id, $( this ).attr( 'data-vz-clear' ), '', true );
			inspector();
		} );
		$p.on( 'click', '[data-vz-cols]', function () {
			var f = find( $( this ).closest( '[data-vz-for]' ).attr( 'data-vz-for' ) );
			setColumns( f.node, parseInt( $( this ).attr( 'data-vz-cols' ), 10 ) );
			showSelection();
		} );
		$p.on( 'click', '[data-vz-addcol]', function () {
			addColumn( find( $( this ).closest( '[data-vz-for]' ).attr( 'data-vz-for' ) ).node );
			inspector();
			showSelection();
		} );
		// Page panel.
		$p.on( 'input', '[data-vz-page="title"]', function () {
			S.page.title = $( this ).val();
			$app.find( '.w87vz-title' ).text( S.page.title );
			changed();
		} );
		$p.on( 'click', '[data-vz-act]', function () {
			act( $( this ).attr( 'data-vz-act' ) );
		} );
	}

	function refreshShown( id ) {
		var f = find( id );
		if ( ! f ) {
			return;
		}
		inspector();
	}

	function pagePanel() {
		var p = S.page || {};
		var statusText = { publish: 'Published', draft: 'Draft (not public)', pending: 'Pending review', 'private': 'Private', future: 'Scheduled' }[ p.status ] || p.status;
		return panelHead( 'Page settings', 'Page' ) +
			'<div class="w87vz-scroll"><div class="w87vz-insp__body">' +
			'<label class="w87vz-field"><span>Title</span><input type="text" data-vz-page="title" value="' + esc( p.title ) + '"></label>' +
			'<div class="w87vz-field"><span>Status</span><p class="w87vz-plain">' + esc( statusText ) + ( p.live && p.hasDraft ? ' · a saved draft is waiting to be published' : '' ) + '</p></div>' +
			'<div class="w87vz-links">' + ( p.link ? '<a href="' + esc( p.link ) + '" target="_blank" rel="noopener">View page ↗</a>' : '' ) +
			'<a href="' + esc( p.edit ) + '">Open in the WordPress editor</a><a href="' + esc( p.edit ) + '#revisions">Revisions</a></div>' +
			( p.live && p.hasDraft ? '<button type="button" class="w87vz-btn is-danger" data-vz-act="discard">Discard draft</button><small class="w87vz-hint">Goes back to the published page.</small>' : '' ) +
			storage( null ) + '</div></div>';
	}

	function brandPanel() {
		return panelHead( 'Brand', 'Noto' ) +
			'<div class="w87vz-scroll"><div class="w87vz-insp__body"><p class="w87vz-hint">Viza uses your W87 Noto brand through W87 Tema. Change the brand there and every page follows.</p>' +
			'<div class="w87vz-brand">' + D.palette.map( function ( p ) {
				return '<span><i style="background:' + esc( p.hex ) + '"></i>' + esc( p.slug ) + '</span>';
			} ).join( '' ) + '</div><a class="w87vz-btn is-small" href="' + esc( D.brandUrl ) + '">Open Noto</a></div></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Library and navigator                                              */
	/* ------------------------------------------------------------------ */

	// Library: the mockup's Essentials, in its order and words.
	var ESSENTIALS = [
		[ 'section', 'Section', 'Content area' ],
		[ 'columns', 'Columns', 'Flexible layout' ],
		[ 'heading', 'Heading', 'Text element' ],
		[ 'image', 'Image', 'Photo or artwork' ],
		[ 'button', 'Button', 'Call to action' ],
		[ 'card', 'Card', 'Reusable content' ]
	];
	// "Existing blocks still supported": each adds the matching Viza part.
	var EXISTING = [ [ 'Hero', 'layout', 'hero' ], [ 'Grid', 'layout', 'features' ], [ 'Card', 'el', 'card' ], [ 'Text', 'el', 'text' ], [ 'Video', 'el', 'video' ], [ 'Quote', 'el', 'quote' ], [ 'Forms', 'el', 'form' ] ];

	function library() {
		var q = ( $app.find( '.w87vz-search' ).val() || '' ).toLowerCase();
		var $l = $app.find( '.w87vz-libbody' );
		var $search = $app.find( '.w87vz-search' );
		$search.prop( 'hidden', 'navigator' === S.libTab ).attr( 'placeholder', 'sections' === S.libTab ? 'Find a section...' : 'Find an element...' ).attr( 'aria-label', 'sections' === S.libTab ? 'Find a section' : 'Find an element' );
		if ( 'navigator' === S.libTab ) {
			$l.html( '<h3 class="w87vz-cap">Page structure</h3><div class="w87vz-nav"></div>' );
			navigator();
			return;
		}
		if ( 'sections' === S.libTab ) {
			var ls = D.layouts.filter( function ( l ) {
				return ! q || ( l.label + ' ' + l.desc ).toLowerCase().indexOf( q ) > -1;
			} );
			$l.html( '<h3 class="w87vz-cap">Ready-made sections</h3>' + ( ls.length ? '<div class="w87vz-tiles is-wide">' + ls.map( function ( l ) {
				return '<button type="button" class="w87vz-tile" data-vz-layout="' + esc( l.slug ) + '"><strong>' + esc( l.label ) + '</strong><span>' + esc( l.desc ) + '</span></button>';
			} ).join( '' ) + '</div><p class="w87vz-hint">Sections are added after the one you selected.</p>' : '<p class="w87vz-hint">Nothing matches "' + esc( q ) + '".</p>' ) );
			return;
		}
		var listed = ESSENTIALS.map( function ( e ) {
			return e[ 0 ];
		} );
		var more = [];
		Object.keys( EL ).forEach( function ( t ) {
			if ( listed.indexOf( t ) < 0 && ( 'start' === EL[ t ].group || 'more' === EL[ t ].group ) ) {
				more.push( [ t, EL[ t ].label, EL[ t ].desc ] );
			}
		} );
		var tile = function ( it ) {
			return '<button type="button" class="w87vz-tile" data-vz-el="' + esc( it[ 0 ] ) + '">' + icon( EL[ it[ 0 ] ] ? EL[ it[ 0 ] ].icon : it[ 0 ] ) + '<strong>' + esc( it[ 1 ] ) + '</strong><span>' + esc( it[ 2 ] ) + '</span></button>';
		};
		var match = function ( it ) {
			return ! q || ( it[ 1 ] + ' ' + it[ 2 ] ).toLowerCase().indexOf( q ) > -1;
		};
		var html = '';
		var a = ESSENTIALS.filter( match );
		var b = more.filter( match );
		if ( a.length ) {
			html += '<h3 class="w87vz-cap">Essentials</h3><div class="w87vz-tiles">' + a.map( tile ).join( '' ) + '</div>';
		}
		if ( ! q ) {
			html += '<h3 class="w87vz-cap">Existing blocks still supported</h3><p class="w87vz-dots">' + EXISTING.map( function ( x ) {
				return '<button type="button" ' + ( 'layout' === x[ 1 ] ? 'data-vz-layout' : 'data-vz-el' ) + '="' + esc( x[ 2 ] ) + '">' + esc( x[ 0 ] ) + '</button>';
			} ).join( '<i>·</i>' ) + '</p>';
		}
		if ( b.length ) {
			html += '<h3 class="w87vz-cap">More elements</h3><div class="w87vz-tiles">' + b.map( tile ).join( '' ) + '</div>';
		}
		if ( ! a.length && ! b.length ) {
			html += '<p class="w87vz-hint">Nothing matches "' + esc( q ) + '".</p>';
		}
		$l.html( html );
	}

	/** One line of a section's parts: its columns, or the elements of its only column. */
	function navKids( sec ) {
		var els = function ( col ) {
			return col.children.map( function ( n ) {
				return [ n.id, EL[ n.type ] ? EL[ n.type ].label : n.type ];
			} );
		};
		var parts = [];
		if ( 1 === sec.children.length ) {
			parts = els( sec.children[ 0 ] );
		} else {
			// Side-by-side columns are numbered; a full-width one (a heading above cards) shows what it holds.
			var row = rowColumns( sec );
			sec.children.forEach( function ( c ) {
				var k = row.indexOf( c );
				parts = parts.concat( k < 0 ? els( c ) : [ [ c.id, 'Column ' + ( k + 1 ) ] ] );
			} );
		}
		if ( ! parts.length ) {
			return '<div class="w87vz-nav__kids">Empty</div>';
		}
		return '<div class="w87vz-nav__kids">' + parts.map( function ( p ) {
			return '<button type="button" data-vz-navkid="' + esc( p[ 0 ] ) + '" class="' + ( p[ 0 ] === S.sel ? 'is-on' : '' ) + '">' + esc( p[ 1 ] ) + '</button>';
		} ).join( '<i>·</i>' ) + '</div>';
	}

	/** The theme's header or footer on the canvas, if the page shows one. */
	function themePart( which ) {
		if ( ! fdoc ) {
			return null;
		}
		var $p = $( fdoc ).find( 'header.wp-block-template-part, .wp-site-blocks > header, body > header, #masthead' ).first();
		if ( 'footer' === which ) {
			$p = $( fdoc ).find( 'footer.wp-block-template-part, .wp-site-blocks > footer, body > footer, #colophon' ).last();
		}
		return $p.length && ! $p.closest( '[data-vz-root]' ).length ? $p[ 0 ] : null;
	}

	function navigator() {
		var $n = $app.find( '.w87vz-nav' );
		if ( ! $n.length ) {
			return;
		}
		S.navClosed = S.navClosed || { header: true, footer: true };
		var selSec = S.sel ? sectionOf( S.sel ) : null;
		var theme = function ( key, name ) {
			if ( ! themePart( key ) ) {
				return '';
			}
			return '<li class="w87vz-nav__item is-theme' + ( S.navClosed[ key ] ? ' is-closed' : '' ) + '" data-vz-theme="' + key + '"><button type="button" class="w87vz-nav__row"><span class="w87vz-nav__caret">▼</span><strong>' + name + '</strong></button>' +
				'<div class="w87vz-nav__kids">From the theme · change it in W87 Tema</div></li>';
		};
		var html = '<ul class="w87vz-nav__list">' + theme( 'header', 'Header' );
		html += S.tree.map( function ( sec ) {
			var on = selSec && selSec.id === sec.id;
			return '<li class="w87vz-nav__item is-section' + ( S.navClosed[ sec.id ] ? ' is-closed' : '' ) + '" data-vz-nav="' + esc( sec.id ) + '">' +
				'<button type="button" class="w87vz-nav__row' + ( on ? ' is-on' : '' ) + '"><span class="w87vz-nav__caret" data-vz-caret>▼</span><strong>' + esc( label( sec ) ) + '</strong>' + ( on ? '<em>Selected</em>' : '' ) + '</button>' +
				navKids( sec ) + '</li>';
		} ).join( '' );
		html += theme( 'footer', 'Footer' ) + '</ul>';
		if ( ! S.tree.length ) {
			html += '<p class="w87vz-hint">The page is empty. Add a section to begin.</p>';
		} else {
			html += '<p class="w87vz-hint">Drag sections to reorder them.</p>';
		}
		$n.html( html );
		if ( $.fn.sortable ) {
			$n.find( '.w87vz-nav__list' ).sortable( {
				axis: 'y',
				items: '> li.is-section',
				handle: '> .w87vz-nav__row',
				tolerance: 'pointer',
				update: function () {
					var ids = $( this ).children( 'li.is-section' ).map( function () {
						return $( this ).attr( 'data-vz-nav' );
					} ).get();
					snapshot();
					var byId = {};
					S.tree.forEach( function ( x ) {
						byId[ x.id ] = x;
					} );
					S.tree = ids.map( function ( id ) {
						return byId[ id ];
					} ).filter( Boolean );
					changed();
					renderAll();
				}
			} );
		}
	}

	function navigatorSelect() {
		if ( 'navigator' === S.libTab ) {
			navigator();
		}
	}

	function navigatorText() {
		if ( 'navigator' === S.libTab ) {
			clearTimeout( timers.nav );
			timers.nav = setTimeout( navigator, 150 );
		}
	}

	function showLibrary( tab ) {
		if ( tab ) {
			S.libTab = tab;
			$app.find( '[data-vz-libtab]' ).removeClass( 'is-on' ).filter( '[data-vz-libtab="' + tab + '"]' ).addClass( 'is-on' );
		}
		setLibrary( true );
		library();
	}

	function remember( key, on ) {
		try {
			window.localStorage.setItem( 'w87vz.' + key, on ? '1' : '0' );
		} catch ( e ) {}
	}

	function remembered( key, fallback ) {
		try {
			var v = window.localStorage.getItem( 'w87vz.' + key );
			return null === v ? fallback : '1' === v;
		} catch ( e ) {
			return fallback;
		}
	}

	function setLibrary( on, keep ) {
		S.library = on;
		if ( false !== keep && ! S.compact ) {
			remember( 'library', on );
		}
		$app.toggleClass( 'no-library', ! on );
		$app.find( '.w87vz-toggle[data-vz-act="library"]' ).text( on ? 'Hide library' : 'Show library' ).toggleClass( 'is-show', ! on ).attr( 'aria-pressed', on );
		$app.find( '.w87vz-rail [data-vz-rail="build"]' ).toggleClass( 'is-on', on );
		if ( on && S.compact && S.inspector ) {
			setInspector( false, false );
		}
		caption();
		setTimeout( placeUi, 250 );
	}

	function setInspector( on, keep ) {
		S.inspector = on;
		if ( false !== keep && ! S.compact ) {
			remember( 'inspector', on );
		}
		$app.toggleClass( 'no-inspector', ! on );
		$app.find( '.w87vz-toggle[data-vz-act="inspector"]' ).text( on ? 'Hide settings' : 'Show settings' ).toggleClass( 'is-show', ! on ).attr( 'aria-pressed', on );
		if ( on && S.compact && S.library ) {
			setLibrary( false, false );
		}
		caption();
		setTimeout( placeUi, 250 );
	}

	function caption() {
		$app.find( '.w87vz-stage-cap em' ).text( S.library && ! S.compact ? 'select an element to edit' : 'tools collapse to give you room' );
	}

	/** Canvas First on smaller windows: panels float over the canvas and start closed. */
	function setCompact( on ) {
		if ( on === S.compact ) {
			return;
		}
		S.compact = on;
		$app.toggleClass( 'is-compact', on );
		if ( on ) {
			setLibrary( false, false );
			setInspector( false, false );
		} else {
			setLibrary( remembered( 'library', true ), false );
			setInspector( remembered( 'inspector', false ), false );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Media                                                              */
	/* ------------------------------------------------------------------ */

	function media( done ) {
		if ( ! window.wp || ! window.wp.media ) {
			toast( 'The media library is not available here.', true );
			return;
		}
		var frame = window.wp.media( { title: 'Choose an image', library: { type: 'image' }, multiple: false, button: { text: 'Use this image' } } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			done( { id: a.id, url: ( a.sizes && a.sizes.large ? a.sizes.large.url : a.url ), alt: a.alt || '' } );
		} );
		frame.open();
	}

	/* ------------------------------------------------------------------ */
	/* Actions and keys                                                   */
	/* ------------------------------------------------------------------ */

	function act( name ) {
		switch ( name ) {
			case 'undo':
				undo();
				break;
			case 'redo':
				redo();
				break;
			case 'preview':
				preview();
				break;
			case 'publish':
				publish();
				break;
			case 'discard':
				discardDraft();
				break;
			case 'library':
				setLibrary( ! S.library );
				if ( S.library ) {
					library();
				}
				break;
			case 'inspector':
				if ( S.inspector ) {
					setInspector( false );
					if ( 'node' !== S.panel ) {
						S.panel = 'node';
						inspector();
					}
				} else {
					S.panel = 'node';
					setInspector( true );
					inspector();
				}
				break;
			case 'page':
				S.panel = 'page';
				setInspector( true );
				inspector();
				break;
			case 'help':
				$app.find( '.w87vz-help' ).toggleClass( 'is-on' );
				break;
		}
	}

	function keys( e ) {
		var mod = e.metaKey || e.ctrlKey;
		var editing = $( e.target ).is( 'input, textarea, select, [contenteditable="true"]' );
		if ( mod && '\\' === e.key ) {
			e.preventDefault();
			setLibrary( ! S.library );
			if ( S.library ) {
				library();
			}
		} else if ( mod && 'i' === e.key.toLowerCase() && ! editing ) {
			e.preventDefault();
			act( 'inspector' );
		} else if ( mod && 'k' === e.key.toLowerCase() ) {
			e.preventDefault();
			showLibrary( 'elements' );
			$app.find( '.w87vz-search' ).trigger( 'focus' );
		} else if ( mod && 's' === e.key.toLowerCase() ) {
			e.preventDefault();
			S.dirty = true;
			save();
		} else if ( mod && 'z' === e.key.toLowerCase() && ! editing ) {
			e.preventDefault();
			if ( e.shiftKey ) {
				redo();
			} else {
				undo();
			}
		} else if ( mod && 'y' === e.key.toLowerCase() && ! editing ) {
			e.preventDefault();
			redo();
		} else if ( mod && 'd' === e.key.toLowerCase() && S.sel && ! editing ) {
			e.preventDefault();
			tool( 'dup' );
		} else if ( ( 'Delete' === e.key || 'Backspace' === e.key ) && S.sel && ! editing ) {
			e.preventDefault();
			tool( 'del' );
		} else if ( 'Escape' === e.key ) {
			var f = S.sel ? find( S.sel ) : null;
			if ( editing && e.target.blur ) {
				e.target.blur();
			} else {
				select( f && f.parent ? f.parent.id : null );
			}
		}
	}

	function refreshPageList( p ) {
		D.pages.forEach( function ( x ) {
			if ( x.id === p.id ) {
				x.status = p.status;
				x.title = p.title;
				x.viza = p.viza;
			}
		} );
		$app.find( '.w87vz-pick select' ).html( pageOptions() ).val( String( p.id ) );
	}

	function pageOptions() {
		return D.pages.map( function ( p ) {
			return '<option value="' + p.id + '">' + esc( p.title ) + ( 'publish' === p.status ? '' : ' (' + esc( p.status ) + ')' ) + '</option>';
		} ).join( '' );
	}

	/* ------------------------------------------------------------------ */
	/* Shell                                                              */
	/* ------------------------------------------------------------------ */

	function shell() {
		return '<div class="w87vz-app">' +
			'<header class="w87vz-top">' +
			'<a class="w87vz-brandmark" href="' + esc( D.exit ) + '" title="Back to W87 Tema"><span class="w87vz-logo">W87</span><span class="w87vz-name"><strong>VIZA</strong><small>VISUAL BUILDER</small></span></a>' +
			'<div class="w87vz-crumb"><a href="' + esc( D.pagesUrl ) + '">Pages</a> / <button type="button" class="w87vz-title" data-vz-act="page" title="Page settings"></button></div>' +
			'<div class="w87vz-state is-ok" role="status"><span>Saved</span></div>' +
			'<div class="w87vz-top__acts">' +
			'<button type="button" class="w87vz-ico" data-vz-act="undo" title="Undo (Ctrl+Z)" disabled>' + icon( 'undo' ) + '</button>' +
			'<button type="button" class="w87vz-ico" data-vz-act="redo" title="Redo (Ctrl+Shift+Z)" disabled>' + icon( 'redo' ) + '</button>' +
			'<button type="button" class="w87vz-btn is-ghost" data-vz-act="preview">' + icon( 'eye' ) + 'Preview</button>' +
			'<button type="button" class="w87vz-btn is-pink" data-vz-act="publish">Publish</button>' +
			'</div></header>' +
			'<nav class="w87vz-rail" aria-label="Viza tools">' +
			'<button type="button" class="is-on" data-vz-rail="build" title="Page tools">' + icon( 'layout' ) + '</button>' +
			'<button type="button" data-vz-rail="add" title="Ready-made sections">' + icon( 'plus' ) + '</button>' +
			'<button type="button" data-vz-rail="media" title="Add an image from the media library">' + icon( 'image' ) + '</button>' +
			'<button type="button" data-vz-rail="brand" title="Brand (W87 Noto)">' + icon( 'brush' ) + '</button>' +
			'<button type="button" class="is-end" data-vz-act="help" title="Help and shortcuts">' + icon( 'help' ) + '</button>' +
			'</nav>' +
			'<div class="w87vz-bar">' +
			'<label class="w87vz-pick"><span>Editing</span><select>' + pageOptions() + '</select></label>' +
			'<button type="button" class="w87vz-link" data-vz-act="page" data-vz-only="wide">Page settings</button>' +
			'<div class="w87vz-devices" role="group" aria-label="Device">' +
			'<button type="button" class="is-on" data-vz-device="desktop" title="Desktop">' + icon( 'desktop' ) + '</button>' +
			'<button type="button" data-vz-device="tablet" title="Tablet">' + icon( 'tablet' ) + '</button>' +
			'<button type="button" data-vz-device="mobile" title="Mobile">' + icon( 'mobile' ) + '</button></div>' +
			'<button type="button" class="w87vz-toggle" data-vz-act="library" data-vz-only="wide" title="⌘/Ctrl \\">Hide library</button>' +
			'<button type="button" class="w87vz-toggle is-show" data-vz-act="inspector" title="⌘/Ctrl I">Show settings</button>' +
			'</div>' +
			'<aside class="w87vz-library" aria-label="Page tools"><header class="w87vz-lib__head"><h2>Page tools</h2><kbd title="Find an element">⌘ K</kbd><button type="button" class="w87vz-collapse" data-vz-act="library">Collapse</button></header>' +
			'<div class="w87vz-scroll"><nav class="w87vz-libtabs" role="tablist"><button type="button" class="is-on" data-vz-libtab="elements">Elements</button><button type="button" data-vz-libtab="sections">Sections</button><button type="button" data-vz-libtab="navigator">Navigator</button></nav>' +
			'<input type="search" class="w87vz-search" placeholder="Find an element..." aria-label="Find an element">' +
			'<div class="w87vz-libbody"></div></div></aside>' +
			'<main class="w87vz-stage"><div class="w87vz-stage-cap"><span>Page canvas</span> · <em>select an element to edit</em><button type="button" class="w87vz-zoom" title="Zoom">100%</button></div>' +
			'<p class="w87vz-stage-note" hidden></p>' +
			'<div class="w87vz-viewport"><div class="w87vz-device is-desktop"><iframe class="w87vz-frame" title="Page canvas"></iframe></div></div>' +
			'<div class="w87vz-loading"><span></span>Opening the page…</div></main>' +
			'<aside class="w87vz-inspector" aria-label="Settings"></aside>' +
			'<div class="w87vz-help" role="dialog" aria-label="Shortcuts"><h3>Shortcuts</h3><dl>' +
			'<dt>⌘/Ctrl K</dt><dd>Find an element</dd><dt>⌘/Ctrl Z</dt><dd>Undo</dd><dt>⌘/Ctrl ⇧ Z</dt><dd>Redo</dd><dt>⌘/Ctrl S</dt><dd>Save now</dd>' +
			'<dt>⌘/Ctrl \\</dt><dd>Show or hide the library</dd><dt>⌘/Ctrl I</dt><dd>Show or hide settings</dd><dt>⌘/Ctrl D</dt><dd>Duplicate</dd><dt>Delete</dt><dd>Delete the selection</dd><dt>Esc</dt><dd>Select the parent</dd></dl>' +
			'<p>Viza saves a draft as you work. Visitors see changes only after Publish.</p><button type="button" class="w87vz-btn" data-vz-act="help">Close</button></div>' +
			'</div>';
	}

	function boot() {
		$app = $( '#w87vz' ).html( shell() ).find( '.w87vz-app' );
		$frame = $app.find( '.w87vz-frame' );

		$app.on( 'click', '[data-vz-act]', function () {
			act( $( this ).attr( 'data-vz-act' ) );
		} );
		$app.find( '.w87vz-library' ).on( 'click', '[data-vz-libtab]', function () {
			showLibrary( $( this ).attr( 'data-vz-libtab' ) );
		} ).on( 'click', '[data-vz-el]', function () {
			insertElement( $( this ).attr( 'data-vz-el' ) );
		} ).on( 'click', '[data-vz-layout]', function () {
			insertLayout( $( this ).attr( 'data-vz-layout' ) );
		} ).on( 'click', '[data-vz-nav] > .w87vz-nav__row', function ( e ) {
			var id = $( this ).parent().attr( 'data-vz-nav' );
			if ( $( e.target ).closest( '[data-vz-caret]' ).length ) {
				S.navClosed[ id ] = ! S.navClosed[ id ];
				$( this ).parent().toggleClass( 'is-closed', S.navClosed[ id ] );
				return;
			}
			select( id );
			scrollTo( id );
		} ).on( 'click', '[data-vz-navkid]', function () {
			select( $( this ).attr( 'data-vz-navkid' ) );
			scrollTo( S.sel );
		} ).on( 'click', '[data-vz-theme] > .w87vz-nav__row', function () {
			var key = $( this ).parent().attr( 'data-vz-theme' );
			S.navClosed[ key ] = ! S.navClosed[ key ];
			$( this ).parent().toggleClass( 'is-closed', S.navClosed[ key ] );
			var el = themePart( key );
			if ( el && el.scrollIntoView ) {
				el.scrollIntoView( { behavior: 'smooth', block: 'header' === key ? 'start' : 'end' } );
			}
		} );
		$app.find( '.w87vz-search' ).on( 'input', library );
		$app.find( '.w87vz-rail' ).on( 'click', '[data-vz-rail]', function () {
			var r = $( this ).attr( 'data-vz-rail' );
			if ( 'build' === r ) {
				if ( S.library ) {
					setLibrary( false );
				} else {
					showLibrary( S.libTab );
				}
			} else if ( 'add' === r ) {
				showLibrary( 'sections' );
			} else if ( 'media' === r ) {
				media( function ( a ) {
					insertElement( 'image' );
					setAtt( S.sel, 'image', a.id + '|' + a.url, false );
					if ( a.alt ) {
						find( S.sel ).node.atts.alt = a.alt;
					}
					inspector();
				} );
			} else if ( 'brand' === r ) {
				S.panel = 'brand';
				setInspector( true );
				inspector();
			}
		} );
		$app.find( '.w87vz-pick select' ).on( 'change', function () {
			var id = parseInt( this.value, 10 );
			save().always( function () {
				open( id );
			} );
		} );
		$app.on( 'click', '[data-vz-device]', function () {
			S.device = $( this ).attr( 'data-vz-device' );
			$app.find( '[data-vz-device]' ).removeClass( 'is-on' ).filter( this ).addClass( 'is-on' );
			$app.find( '.w87vz-device' ).attr( 'class', 'w87vz-device is-' + S.device );
			setTimeout( placeUi, 300 );
		} );
		$app.on( 'click', '.w87vz-zoom', function () {
			S.zoom = 100 === S.zoom ? 75 : ( 75 === S.zoom ? 50 : 100 );
			$( this ).text( S.zoom + '%' );
			$app.find( '.w87vz-viewport' ).attr( 'data-zoom', S.zoom );
		} );
		bindInspector();
		$( document ).on( 'keydown', keys );
		$( window ).on( 'beforeunload', function ( e ) {
			if ( S.dirty || S.saving ) {
				save();
				e.preventDefault();
				return '';
			}
		} );

		// Roomy Studio on wide windows (panels as you left them), Canvas First
		// below 1280px (panels tucked away until opened).
		S.compact = null;
		setCompact( window.innerWidth < COMPACT );
		$( window ).on( 'resize', function () {
			clearTimeout( timers.resize );
			timers.resize = setTimeout( function () {
				setCompact( window.innerWidth < COMPACT );
			}, 200 );
		} );

		library();
		if ( S.pageId ) {
			open( S.pageId );
		} else {
			$app.removeClass( 'is-loading' );
			$app.find( '.w87vz-stage-note' ).html( 'There are no pages yet. <a href="' + esc( D.newUrl ) + '">Add a page</a>, then build it here.' ).show();
		}
	}

	$( boot );
}( window.jQuery ) );
