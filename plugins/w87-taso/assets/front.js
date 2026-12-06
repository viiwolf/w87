/**
 * W87 Taso booking form. Appointments: service, practitioner, day, time,
 * details. Classes: service, session, details. Plain JavaScript.
 */
( function () {
	'use strict';

	var C = window.w87TasoFront;
	if ( ! C ) {
		return;
	}

	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function api( path, body ) {
		return fetch( C.rest + path, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( body ) } : {} )
			.then( function ( r ) {
				return r.json().then( function ( j ) {
					if ( ! r.ok ) {
						throw new Error( j && j.message ? j.message : 'Something went wrong. Please try again.' );
					}
					return j;
				} );
			} );
	}

	function minutes( n ) {
		return n >= 60 ? Math.floor( n / 60 ) + ' h' + ( n % 60 ? ' ' + ( n % 60 ) + ' min' : '' ) : n + ' min';
	}

	function niceDate( d ) {
		return new Date( d + 'T12:00:00' ).toLocaleDateString( undefined, { weekday: 'long', day: 'numeric', month: 'long' } );
	}

	function Form( el ) {
		var st = { services: [], staff: [], service: null, who: 0, people: [], month: C.today.slice( 0, 7 ), date: '', time: '', label: '', days: [], session: null };
		var only = parseInt( el.getAttribute( 'data-service' ), 10 ) || 0;
		var cat = el.getAttribute( 'data-category' ) || '';

		function flow() {
			if ( st.service && 'class' === st.service.kind ) {
				return [ 'Service', 'Session', 'Details' ];
			}
			return st.people.length > 1 ? [ 'Service', 'Practitioner', 'Day', 'Time', 'Details' ] : [ 'Service', 'Day', 'Time', 'Details' ];
		}

		function step( name, html ) {
			var f = flow(),
				n = 'Done' === name ? f.length : f.indexOf( name );
			el.innerHTML = '<ol class="w87-taso__steps">' + f.map( function ( s, i ) {
				return '<li class="' + ( i < n ? 'is-done' : i === n ? 'is-on' : '' ) + '">' + s + '</li>';
			} ).join( '' ) + '</ol>' + html;
			var h = el.querySelector( 'h2' );
			if ( h && st.service ) {
				h.setAttribute( 'tabindex', '-1' );
				h.focus( { preventScroll: true } );
			}
		}

		function failed() {
			el.classList.remove( 'is-busy' );
			var p = document.createElement( 'p' );
			p.className = 'w87-taso__error';
			p.textContent = 'Booking is not available right now. Please try again in a moment.';
			el.appendChild( p );
		}

		function error( msg ) {
			var p = el.querySelector( '.w87-taso__error' );
			if ( p ) {
				p.textContent = msg;
				p.hidden = ! msg;
			}
		}

		function person( id ) {
			return st.staff.filter( function ( p ) {
				return p.id === id;
			} )[ 0 ];
		}

		function avatar( p ) {
			return p.image ? '<img class="w87-taso__face" src="' + esc( p.image ) + '" alt="">' : '<span class="w87-taso__face" style="--c:' + esc( p.color ) + '">' + esc( p.initials ) + '</span>';
		}

		function back( to, text ) {
			return '<button type="button" class="w87-taso__back" data-back="' + to + '">← ' + esc( text ) + '</button>';
		}

		function services() {
			st.service = null;
			var list = st.services.filter( function ( s ) {
				return ! cat || s.category === cat;
			} );
			if ( ! list.length ) {
				el.innerHTML = '<p>No services can be booked online right now. Please contact us.</p>';
				return;
			}
			var groups = {};
			list.forEach( function ( s ) {
				( groups[ s.category || '' ] = groups[ s.category || '' ] || [] ).push( s );
			} );
			var html = '';
			Object.keys( groups ).forEach( function ( g ) {
				html += ( g ? '<h3 class="w87-taso__cat">' + esc( g ) + '</h3>' : '' ) + '<div class="w87-taso__services">' + groups[ g ].map( function ( s ) {
					var by = s.staff.length === 1 && person( s.staff[ 0 ] ) ? ' · with ' + person( s.staff[ 0 ] ).name : '';
					return '<button type="button" class="w87-taso__service" data-id="' + s.id + '">' +
						( s.image ? '<img src="' + esc( s.image ) + '" alt="" loading="lazy">' : '' ) +
						'<strong>' + esc( s.name ) + '</strong><span>' + esc( minutes( s.duration ) ) + ' · ' + esc( s.priceText ) + ( 'class' === s.kind ? ' · Group class' : '' ) + esc( by ) + '</span>' +
						( s.description ? '<small>' + esc( s.description.slice( 0, 140 ) ) + '</small>' : '' ) + '</button>';
				} ).join( '' ) + '</div>';
			} );
			step( 'Service', '<h2>Choose a service</h2>' + html );
		}

		function choose( s ) {
			st.service = s;
			st.month = C.today.slice( 0, 7 );
			st.date = '';
			st.session = null;
			st.people = s.staff.map( person ).filter( Boolean );
			if ( 'class' === s.kind ) {
				sessions();
			} else if ( st.people.length > 1 ) {
				staffStep();
			} else {
				st.who = st.people.length ? st.people[ 0 ].id : 0;
				loadDays();
			}
		}

		function staffStep() {
			st.who = 0;
			step( 'Practitioner', back( 'services', st.service.name ) + '<h2>Who would you like to see?</h2><div class="w87-taso__staff">' +
				'<button type="button" class="w87-taso__person" data-who="0"><span class="w87-taso__face is-any">✦</span><strong>Anyone available</strong><small>The first free time with any of our team</small></button>' +
				st.people.map( function ( p ) {
					return '<button type="button" class="w87-taso__person" data-who="' + p.id + '">' + avatar( p ) + '<strong>' + esc( p.name ) + '</strong>' +
						( p.title ? '<small>' + esc( p.title ) + '</small>' : '' ) + '</button>';
				} ).join( '' ) + '</div>' );
		}

		function withText() {
			var p = st.who ? person( st.who ) : null;
			return p ? ' · with ' + p.name : '';
		}

		function calendar() {
			var y = parseInt( st.month.slice( 0, 4 ), 10 );
			var m = parseInt( st.month.slice( 5, 7 ), 10 );
			var first = new Date( y, m - 1, 1 ).getDay();
			var n = new Date( y, m, 0 ).getDate();
			var cells = '';
			for ( var i = 0; i < first; i++ ) {
				cells += '<span></span>';
			}
			for ( var d = 1; d <= n; d++ ) {
				var date = st.month + '-' + ( d < 10 ? '0' : '' ) + d;
				var open = st.days.indexOf( date ) > -1;
				cells += '<button type="button" class="w87-taso__day' + ( date === st.date ? ' is-on' : '' ) + '" data-date="' + date + '"' + ( open ? '' : ' disabled' ) + '>' + d + '</button>';
			}
			var canBack = st.month > C.today.slice( 0, 7 );
			step( 'Day', back( st.people.length > 1 ? 'staff' : 'services', st.service.name + withText() ) +
				'<h2>Choose a day</h2><div class="w87-taso__cal"><div class="w87-taso__calhead">' +
				'<button type="button" data-month="-1"' + ( canBack ? '' : ' disabled' ) + ' aria-label="Previous month">‹</button><strong>' + esc( C.months[ m - 1 ] + ' ' + y ) + '</strong>' +
				'<button type="button" data-month="1" aria-label="Next month">›</button></div><div class="w87-taso__grid">' +
				C.weekdays.map( function ( w ) {
					return '<em>' + esc( w ) + '</em>';
				} ).join( '' ) + cells + '</div>' + ( st.days.length ? '' : '<p class="w87-taso__note">No free times this month. Try the next one.</p>' ) + '</div>' );
		}

		function loadDays() {
			el.classList.add( 'is-busy' );
			api( '/days?service=' + st.service.id + '&staff=' + st.who + '&month=' + st.month ).then( function ( r ) {
				st.days = r.days;
				el.classList.remove( 'is-busy' );
				calendar();
			} ).catch( failed );
		}

		function times() {
			el.classList.add( 'is-busy' );
			api( '/free?service=' + st.service.id + '&staff=' + st.who + '&date=' + st.date ).then( function ( r ) {
				el.classList.remove( 'is-busy' );
				step( 'Time', back( 'days', st.service.name + withText() ) + '<h2>' + esc( niceDate( st.date ) ) + '</h2>' +
					( r.times.length ? '<div class="w87-taso__times">' + r.times.map( function ( t ) {
						var l = r.labels && r.labels[ t ] ? r.labels[ t ] : t;
						return '<button type="button" class="w87-taso__time" data-time="' + t + '" data-label="' + esc( l ) + '">' + esc( l ) + '</button>';
					} ).join( '' ) + '</div>' : '<p class="w87-taso__note">This day just filled up. Choose another day.</p>' ) );
			} ).catch( failed );
		}

		function sessions() {
			el.classList.add( 'is-busy' );
			api( '/sessions?service=' + st.service.id ).then( function ( r ) {
				el.classList.remove( 'is-busy' );
				st.list = r.sessions;
				var html = '', last = '';
				r.sessions.forEach( function ( x ) {
					if ( x.day !== last ) {
						html += ( last ? '</div>' : '' ) + '<h3 class="w87-taso__cat">' + esc( x.day ) + '</h3><div class="w87-taso__sessions">';
						last = x.day;
					}
					html += '<button type="button" class="w87-taso__session' + ( x.left ? '' : ' is-full' ) + '" data-session="' + x.id + '">' +
						'<strong>' + esc( x.time ) + '</strong><span>' + ( x.staff ? 'with ' + esc( x.staff ) : '' ) + '</span>' +
						'<em>' + ( x.left ? x.left + ( 1 === x.left ? ' seat left' : ' seats left' ) : 'Full · join the waitlist' ) + '</em></button>';
				} );
				step( 'Session', back( 'services', st.service.name ) + '<h2>Choose a session</h2>' +
					( html ? html + '</div>' : '<p class="w87-taso__note">No sessions are open for booking right now. Please check back soon.</p>' ) );
			} ).catch( failed );
		}

		function details() {
			var x = st.session,
				full = x && ! x.left,
				when = x ? x.day + ' · ' + x.time + ( x.staff ? ' · with ' + x.staff : '' ) : niceDate( st.date ) + ' · ' + st.label + withText(),
				go = full ? 'Join the waitlist' : 'Book ' + ( x ? 'my seat' : st.label );
			step( 'Details', back( x ? 'sessions' : 'times', x ? 'Change session' : 'Change time' ) +
				'<div class="w87-taso__summary"><strong>' + esc( st.service.name ) + '</strong><span>' + esc( when ) + ' · ' + esc( st.service.priceText ) + '</span>' +
				( full ? '<span class="w87-taso__note">This session is full. Join the waitlist and you get the next seat that opens.</span>' : '' ) + '</div>' +
				'<h2 class="screen-reader-text">Your details</h2>' +
				'<form class="w87-taso__form" novalidate>' +
				'<label>Name<input name="name" autocomplete="name" required></label>' +
				'<label>Email<input name="email" type="email" autocomplete="email" required></label>' +
				'<label>Phone <small>(optional)</small><input name="phone" type="tel" autocomplete="tel"></label>' +
				'<label>Anything we should know? <small>(optional)</small><textarea name="notes" rows="3"></textarea></label>' +
				'<label class="w87-taso__hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>' +
				'<p class="w87-taso__error" role="alert" hidden></p>' +
				'<button type="submit" class="w87-taso__btn" data-go="' + esc( go ) + '">' + esc( go ) + '</button>' +
				( C.policy ? '<p class="w87-taso__note">' + esc( C.policy ) + '</p>' : '' ) + '</form>' );
		}

		function done( r ) {
			var head = { confirmed: 'You are booked!', waitlist: 'You are on the waitlist' }[ r.status ] || 'Request received',
				text = { confirmed: 'A confirmation is on its way to your email.', waitlist: 'If a seat opens up, it is yours. We will email you straight away.' }[ r.status ] || 'We will confirm by email shortly.';
			step( 'Done', '<div class="w87-taso__done"><h2>' + head + '</h2>' +
				'<p><strong>' + esc( st.service.name ) + '</strong><br>' + esc( r.when ) + ( r.staff ? '<br>with ' + esc( r.staff ) : '' ) + '</p>' +
				'<p>' + text + '</p>' +
				'<p><a href="' + esc( r.manage ) + '">See or cancel your booking</a></p></div>' );
		}

		el.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( 'button' );
			if ( ! t || t.disabled ) {
				return;
			}
			var d = t.dataset;
			if ( d.id ) {
				choose( st.services.filter( function ( s ) {
					return String( s.id ) === d.id;
				} )[ 0 ] );
			} else if ( undefined !== d.who ) {
				st.who = parseInt( d.who, 10 ) || 0;
				loadDays();
			} else if ( d.month ) {
				var y = parseInt( st.month.slice( 0, 4 ), 10 );
				var m = parseInt( st.month.slice( 5, 7 ), 10 ) + parseInt( d.month, 10 );
				if ( m < 1 ) {
					m = 12;
					y--;
				}
				if ( m > 12 ) {
					m = 1;
					y++;
				}
				st.month = y + '-' + ( m < 10 ? '0' : '' ) + m;
				loadDays();
			} else if ( d.date ) {
				st.date = d.date;
				times();
			} else if ( d.time ) {
				st.time = d.time;
				st.label = d.label || d.time;
				details();
			} else if ( d.session ) {
				st.session = st.list.filter( function ( x ) {
					return String( x.id ) === d.session;
				} )[ 0 ];
				details();
			} else if ( d.back ) {
				( { services: services, staff: staffStep, days: loadDays, times: times, sessions: sessions } )[ d.back ]();
			}
		} );

		el.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var f = e.target;
			var x = st.session;
			var data = {
				service: st.service.id,
				staff: st.who,
				date: st.date,
				time: st.time,
				session: x ? x.id : 0,
				waitlist: !! ( x && ! x.left ),
				name: f.name.value.trim(),
				email: f.email.value.trim(),
				phone: f.phone.value.trim(),
				notes: f.notes.value.trim(),
				website: f.website.value
			};
			if ( ! data.name ) {
				error( 'Enter your name.' );
				return;
			}
			if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( data.email ) ) {
				error( 'Enter a valid email address.' );
				return;
			}
			var b = f.querySelector( '[type=submit]' );
			b.disabled = true;
			b.textContent = 'Booking…';
			api( '/book', data ).then( done ).catch( function ( err ) {
				b.disabled = false;
				b.textContent = b.getAttribute( 'data-go' );
				error( err.message );
			} );
		} );

		Promise.all( [ api( '/services' ), api( '/staff' ) ] ).then( function ( r ) {
			st.services = r[ 0 ];
			st.staff = r[ 1 ];
			var pick = only && st.services.filter( function ( s ) {
				return s.id === only;
			} )[ 0 ];
			if ( pick ) {
				choose( pick );
			} else {
				services();
			}
		} ).catch( function () {
			el.innerHTML = '<p>Booking is not available right now. Please contact us.</p>';
		} );
	}

	document.querySelectorAll( '.w87-taso[data-service]' ).forEach( Form );
}() );
