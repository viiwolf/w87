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

		// Esc closes the account menu (focus returns to its button) and leaves the search.
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Escape' ) {
				return;
			}
			var open = document.querySelector( 'details.w87cc-user[open]' );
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

		// Close the account menu when clicking elsewhere.
		var user = document.querySelector( '.w87cc-user' );
		if ( user ) {
			document.addEventListener( 'click', function ( e ) {
				if ( user.open && ! user.contains( e.target ) ) {
					user.open = false;
				}
			} );
		}
	} );
}() );
