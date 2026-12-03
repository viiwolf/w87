/**
 * W87 Noto screen behaviour: brand switcher, delete confirm, logo picker
 * (WordPress media frame) and colour/hex sync. Everything also works
 * without JavaScript except the picker, which needs the media frame.
 */
( function () {
	'use strict';

	var cfg = window.w87Noto || {};
	var HEX = /^#[0-9a-f]{6}$/i;

	document.querySelectorAll( '[data-noto-autosubmit] select' ).forEach( function ( sel ) {
		sel.addEventListener( 'change', function () {
			sel.form.submit();
		} );
	} );

	document.querySelectorAll( 'form[data-noto-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( cfg.delete || 'Delete this brand?' ) ) {
				e.preventDefault();
			}
		} );
	} );

	// Colour picker and hex text stay in step; the swatch follows both.
	document.querySelectorAll( '[data-noto-color]' ).forEach( function ( picker ) {
		var role = picker.getAttribute( 'data-noto-color' );
		var text = document.querySelector( '[data-noto-hex="' + role + '"]' );
		var swatch = picker.parentNode;
		if ( ! text ) {
			return;
		}
		picker.addEventListener( 'input', function () {
			text.value = picker.value.toUpperCase();
			swatch.style.background = picker.value;
		} );
		text.addEventListener( 'input', function () {
			var v = text.value.trim();
			if ( v && '#' !== v.charAt( 0 ) ) {
				v = '#' + v;
			}
			if ( HEX.test( v ) ) {
				picker.value = v.toLowerCase();
				swatch.style.background = v;
			}
		} );
	} );

	// Logo slots: choose from the Media Library, images only. Logos are used as uploaded.
	document.querySelectorAll( '[data-noto-slot]' ).forEach( function ( slot ) {
		var input = slot.querySelector( '[data-noto-input]' );
		var preview = slot.querySelector( '[data-noto-preview]' );
		var file = slot.querySelector( '[data-noto-file]' );
		var pick = slot.querySelector( '[data-noto-pick]' );
		var clear = slot.querySelector( '[data-noto-clear]' );
		var frame = null;

		function show( id, url, name ) {
			input.value = id ? String( id ) : '0';
			preview.textContent = '';
			if ( url ) {
				var img = document.createElement( 'img' );
				img.src = url;
				img.alt = '';
				preview.appendChild( img );
			}
			file.textContent = name || cfg.none || 'No file chosen';
			clear.hidden = ! id;
		}

		if ( pick ) {
			pick.addEventListener( 'click', function () {
				if ( ! window.wp || ! window.wp.media ) {
					return;
				}
				if ( ! frame ) {
					frame = window.wp.media( {
						title: cfg.pick || 'Choose a logo',
						button: { text: cfg.use || 'Use this logo' },
						library: { type: 'image' },
						multiple: false
					} );
					frame.on( 'select', function () {
						var a = frame.state().get( 'selection' ).first().toJSON();
						var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
						show( a.id, url, a.filename );
					} );
				}
				frame.open();
			} );
		}

		if ( clear ) {
			clear.addEventListener( 'click', function () {
				show( 0, '', '' );
			} );
		}
	} );
}() );
