/* Wolf1987 Command Center: small layout helpers. Everything works without it. */
( function () {
	'use strict';

	function ready( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	ready( function () {
		var menu = document.getElementById( 'adminmenu' );

		// Brand block to the top of the sidebar, promo card above the collapse button.
		if ( menu ) {
			var brand = menu.querySelector( 'li.w87cc-brand' );
			if ( brand ) {
				menu.insertBefore( brand, menu.firstChild );
			}
			var promo = menu.querySelector( 'li.w87cc-promo' );
			var collapse = document.getElementById( 'collapse-menu' );
			if ( promo && collapse ) {
				menu.insertBefore( promo, collapse );
			}
			document.body.classList.add( 'w87cc-menu-ready' );
		}

		// List screens: status tabs and the Add New button share one bar,
		// the search box joins the filter row.
		var wrap = document.querySelector( '.w87cc-skin .wrap' );
		if ( wrap ) {
			var tabs = wrap.querySelector( 'ul.subsubsub' );
			var add = wrap.querySelector( '.fusion-split-page-title-action, .page-title-action' );
			var bars = document.body.classList.contains( 'w87cc-layout-welcome' ) || document.body.classList.contains( 'plugins-php' );
			if ( tabs && add && bars ) {
				var bar = document.createElement( 'div' );
				bar.className = 'w87cc-listbar';
				tabs.parentNode.insertBefore( bar, tabs );
				bar.appendChild( tabs );
				add.classList.add( 'w87cc-add-new' );
				bar.appendChild( add );
			}
			var search = wrap.querySelector( 'form#posts-filter p.search-box, form p.search-box' );
			var topnav = wrap.querySelector( '.tablenav.top' );
			if ( search && topnav && document.body.classList.contains( 'w87cc-layout-welcome' ) ) {
				topnav.appendChild( search );
				search.classList.add( 'w87cc-search-inline' );
			}
		}

		// Plugins: long names show in full on hover, long descriptions get Show more.
		var ptable = document.querySelector( '.w87cc-skin table.plugins' );
		if ( ptable ) {
			ptable.querySelectorAll( '.plugin-title strong' ).forEach( function ( s ) {
				s.title = s.textContent.trim();
			} );
			var addMore = function () {
				ptable.querySelectorAll( '.plugin-description' ).forEach( function ( d ) {
					var p = d.querySelector( 'p' );
					if ( ! p || d.querySelector( '.w87cc-more' ) || p.scrollHeight <= p.clientHeight + 2 ) {
						return;
					}
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'w87cc-more';
					b.textContent = 'Show more';
					b.setAttribute( 'aria-expanded', 'false' );
					b.addEventListener( 'click', function () {
						var open = d.classList.toggle( 'w87cc-open' );
						b.textContent = open ? 'Show less' : 'Show more';
						b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
					} );
					d.appendChild( b );
				} );
			};
			addMore();
			window.addEventListener( 'resize', addMore );
		}

		// Cmd/Ctrl + K focuses the header search.
		var q = document.getElementById( 'w87cc-q' );
		if ( q ) {
			document.addEventListener( 'keydown', function ( e ) {
				if ( ( e.metaKey || e.ctrlKey ) && ( e.key === 'k' || e.key === 'K' ) ) {
					e.preventDefault();
					q.focus();
					q.select();
				}
			} );
			if ( navigator.platform && ! /Mac/i.test( navigator.platform ) ) {
				var kbd = q.parentNode.querySelector( 'kbd' );
				if ( kbd ) {
					kbd.textContent = 'Ctrl K';
				}
			}
		}

		// Esc closes an open header menu (focus returns to its button) and leaves the search.
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Escape' ) {
				return;
			}
			var open = document.querySelector( 'details.w87cc-user[open], details.w87cc-pop[open]' );
			if ( open ) {
				open.removeAttribute( 'open' );
				var summary = open.querySelector( 'summary' );
				if ( summary ) {
					summary.focus();
				}
			} else if ( q && document.activeElement === q ) {
				q.blur();
			}
		} );

		// Header menus: one open at a time; a click elsewhere closes them.
		var pops = document.querySelectorAll( 'details.w87cc-user, details.w87cc-pop' );
		Array.prototype.forEach.call( pops, function ( pop ) {
			pop.addEventListener( 'toggle', function () {
				if ( pop.open ) {
					Array.prototype.forEach.call( pops, function ( other ) {
						if ( other !== pop ) {
							other.open = false;
						}
					} );
				}
			} );
		} );
		document.addEventListener( 'click', function ( e ) {
			Array.prototype.forEach.call( pops, function ( pop ) {
				if ( pop.open && ! pop.contains( e.target ) ) {
					pop.open = false;
				}
			} );
		} );

		// Notices inbox: move non-error notices behind the bell. WordPress places
		// notices after the page heading on ready, so this runs once the page has loaded.
		var inbox = document.querySelector( '.w87cc-inbox' );
		if ( inbox ) {
			var gather = function () {
				var list  = inbox.querySelector( '.w87cc-inbox__list' );
				var count = inbox.querySelector( '.w87cc-inbox__count' );
				var found = document.querySelectorAll( '#wpbody-content .notice, #wpbody-content div.updated, #wpbody-content .update-nag' );
				var moved = 0;
				Array.prototype.forEach.call( found, function ( n ) {
					var isError = n.classList.contains( 'notice-error' ) || n.classList.contains( 'error' );
					if ( isError || n.classList.contains( 'inline' ) || n.classList.contains( 'hidden' ) || n.closest( 'form, .w87cc-inbox, .w87-core-app' ) || n.offsetParent === null ) {
						return;
					}
					list.appendChild( n );
					moved++;
				} );
				var total = list.children.length;
				if ( total ) {
					count.textContent = total;
					count.hidden = false;
				} else {
					count.hidden = true;
				}
				return moved;
			};
			window.addEventListener( 'load', gather );
			// Dismissed notices leave the list: keep the count honest.
			inbox.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( '.notice-dismiss' ) ) {
					window.setTimeout( gather, 300 );
				}
			} );
		}
	} );
}() );
