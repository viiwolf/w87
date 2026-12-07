/* W87 Taso admin: Quick Booking, opening-hour rows, service image picker. */
( function ( $ ) {
	'use strict';
	var cfg = window.w87TasoAdmin || {};

	function api( method, path, data ) {
		return $.ajax( {
			url: cfg.rest + path,
			method: method,
			data: method === 'GET' ? data : JSON.stringify( data ),
			contentType: 'application/json',
			headers: { 'X-WP-Nonce': cfg.nonce }
		} );
	}

	function error( xhr ) {
		return ( xhr && xhr.responseJSON && xhr.responseJSON.message ) || 'Something went wrong. Please try again.';
	}

	/* Quick Booking ------------------------------------------------------ */
	$( '[data-taso-quick]' ).each( function () {
		var $f = $( this ),
			$time = $f.find( '[name=time]' ),
			$session = $f.find( '[name=session]' ),
			$staff = $f.find( '[name=staff]' ),
			$err = $f.find( '.t-err' ),
			$new = $f.find( '[data-taso-new]' );

		function opt( $s, v, t ) {
			$s.append( $( '<option>' ).val( v ).text( t ) );
		}

		function showNew() {
			$new.toggle( ! $f.find( '[name=client]' ).val() );
		}

		function picked() {
			return $f.find( '[name=service] option:selected' );
		}

		function setup() {
			var $o = picked(),
				isClass = 'class' === $o.data( 'kind' ),
				ids = String( $o.data( 'staff' ) || '' ).split( ',' ).filter( Boolean );
			$f.find( '[data-taso-appt]' ).prop( 'hidden', isClass );
			$f.find( '[data-taso-class]' ).prop( 'hidden', ! isClass );
			$f.find( '[data-taso-staffpick]' ).prop( 'hidden', isClass || ids.length < 2 );
			$staff.find( 'option' ).each( function () {
				var v = this.value;
				$( this ).prop( 'hidden', '0' !== v && ids.indexOf( v ) < 0 );
			} );
			if ( ids.indexOf( $staff.val() ) < 0 ) {
				$staff.val( '0' );
			}
		}

		function load() {
			var service = $f.find( '[name=service]' ).val(),
				date = $f.find( '[name=date]' ).val(),
				isClass = 'class' === picked().data( 'kind' ),
				$s = isClass ? $session : $time;
			$s.empty();
			if ( ! service || ( ! isClass && ! date ) ) {
				opt( $s, '', 'Select service and date' );
				return;
			}
			opt( $s, '', 'Loading…' );
			api( 'GET', '/admin/free', { service: service, date: date, staff: $staff.val() } ).done( function ( r ) {
				$s.empty();
				if ( isClass ) {
					if ( ! r.sessions || ! r.sessions.length ) {
						opt( $s, '', 'No upcoming sessions. Schedule one under Classes.' );
						return;
					}
					r.sessions.forEach( function ( x ) {
						opt( $s, x.id, x.day + ' · ' + x.time + ' · ' + ( x.left ? x.left + ' left' : 'full, adds to waitlist' ) );
					} );
					return;
				}
				if ( ! r.times || ! r.times.length ) {
					opt( $s, '', 'No free times that day' );
					return;
				}
				opt( $s, '', r.times.length + ' free times' );
				r.times.forEach( function ( t ) {
					opt( $s, t, r.labels && r.labels[ t ] ? r.labels[ t ] : t );
				} );
			} ).fail( function ( x ) {
				$s.empty();
				opt( $s, '', error( x ) );
			} );
		}

		$f.on( 'change', '[name=service]', function () {
			setup();
			load();
		} );
		$f.on( 'change', '[name=date],[name=staff]', load );
		$f.on( 'change', '[name=client]', showNew );
		showNew();
		setup();
		load();

		$f.on( 'submit', function ( e ) {
			e.preventDefault();
			var $b = $f.find( 'button' ).prop( 'disabled', true ),
				isClass = 'class' === picked().data( 'kind' );
			$err.prop( 'hidden', true );
			var d = {};
			$f.serializeArray().forEach( function ( p ) {
				d[ p.name ] = p.value;
			} );
			if ( ! isClass ) {
				d.session = 0;
			}
			var miss = ! d.service ? 'Choose a service.' : ( isClass ? ( ! d.session ? 'Choose a session.' : '' ) : ( ! d.time ? 'Choose a time.' : '' ) );
			if ( ! miss && ! d.client && ( ! d.name || ! d.email ) ) {
				miss = 'Choose a client, or enter a name and email.';
			}
			if ( miss ) {
				$err.text( miss ).prop( 'hidden', false );
				$b.prop( 'disabled', false );
				return;
			}
			api( 'POST', '/admin/book', d ).done( function () {
				window.location.href = window.location.pathname + '?page=w87-taso&taso_msg=' + encodeURIComponent( 'Booked. The client has a confirmation email.' );
			} ).fail( function ( x ) {
				$err.text( error( x ) ).prop( 'hidden', false );
				$b.prop( 'disabled', false );
				load();
			} );
		} );
	} );

	/* Ask before cancelling: the first click asks, the second does it. ---- */
	$( document ).on( 'click', '[data-taso-confirm]', function ( e ) {
		var $b = $( this );
		if ( $b.data( 'armed' ) ) {
			return;
		}
		e.preventDefault();
		$b.data( 'armed', true ).data( 'was', $b.text() ).text( $b.attr( 'data-taso-confirm' ) ).addClass( 'is-armed' );
		setTimeout( function () {
			$b.data( 'armed', false ).text( $b.data( 'was' ) ).removeClass( 'is-armed' );
		}, 5000 );
	} );

	/* Service type: seats only for classes. ------------------------------ */
	$( document ).on( 'change', '[data-taso-kind]', function () {
		$( '[data-taso-cap]' ).prop( 'hidden', 'class' !== this.value );
	} );

	/* Time off rows. ----------------------------------------------------- */
	$( document ).on( 'click', '[data-taso-addoff]', function () {
		var tpl = $( '[data-taso-offrow]' ).html().replace( /__i__/g, String( Date.now() % 100000 ) );
		$( '[data-taso-offs]' ).append( tpl );
	} );

	/* Opening hours ------------------------------------------------------ */
	$( document ).on( 'click', '[data-taso-add]', function () {
		var d = $( this ).data( 'tasoAdd' ),
			$box = $( '[data-taso-ranges="' + d + '"]' ),
			i = Date.now() % 100000;
		$box.append(
			'<span class="t-range"><input type="time" name="hours[' + d + '][' + i + '][0]" value="09:00"> – ' +
			'<input type="time" name="hours[' + d + '][' + i + '][1]" value="17:00">' +
			'<button type="button" data-taso-del aria-label="Remove">×</button></span>'
		);
		$( this ).siblings( 'em' ).remove();
	} );
	$( document ).on( 'click', '[data-taso-del]', function () {
		$( this ).closest( '.t-range' ).remove();
	} );

	/* Service image ------------------------------------------------------ */
	$( document ).on( 'click', '[data-taso-pick]', function () {
		var $wrap = $( this ).closest( '.t-image' ),
			frame = window.wp && wp.media ? wp.media( { title: 'Service image', multiple: false, library: { type: 'image' } } ) : null;
		if ( ! frame ) {
			return;
		}
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON(),
				url = ( a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url );
			$wrap.find( '[data-taso-image]' ).val( a.id );
			$wrap.find( 'img' ).remove();
			$( '<img alt="">' ).attr( 'src', url ).insertAfter( $wrap.find( '[data-taso-image]' ) );
		} );
		frame.open();
	} );
	/* Dashboard: New booking panel, ⌘K search, clear a picture. ---------- */
	$( document ).on( 'click', '[data-t3-quick]', function () {
		var $p = $( '#t3-quick' ),
			open = $p.prop( 'hidden' );
		$p.prop( 'hidden', ! open );
		$( this ).attr( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			$p.find( 'select' ).first().trigger( 'focus' );
		}
	} );
	$( document ).on( 'keydown', function ( e ) {
		if ( ( e.metaKey || e.ctrlKey ) && 'k' === String( e.key ).toLowerCase() && $( '#t3-q' ).length ) {
			e.preventDefault();
			$( '#t3-q' ).trigger( 'focus' );
		}
	} );
	$( document ).on( 'click', '[data-taso-clear]', function () {
		var $w = $( this ).closest( '.t-image' );
		$w.find( '[data-taso-image]' ).val( '0' );
		$w.find( 'img' ).remove();
	} );
}( jQuery ) );
