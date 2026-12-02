/**
 * W87 Sona Playlist block (editor). Plain script, no build step.
 *
 * @package W87_Sona
 */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var C = wp.components;
	var BE = wp.blockEditor;
	var cfg = window.w87SonaBlock || {};
	var t = cfg.i18n || {};
	var cache = null;

	function load() {
		if ( ! cache ) {
			cache = wp.apiFetch( { path: '/w87/v1/medi/playlists' } ).then( function ( res ) {
				return res.playlists || [];
			} ).catch( function () {
				cache = null;
				return [];
			} );
		}
		return cache;
	}

	function Edit( props ) {
		var a = props.attributes;
		var lists = useState( null );
		useEffect( function () {
			load().then( lists[ 1 ] );
		}, [] );
		var all = lists[ 0 ];
		var picked = all && all.filter( function ( p ) { return p.slug === a.folder; } )[ 0 ];
		var options = [ { value: '', label: t.choose } ].concat( ( all || [] ).map( function ( p ) {
			return { value: p.slug, label: p.path };
		} ) );
		var blockProps = BE.useBlockProps ? BE.useBlockProps( { className: 'w87-sona-block' } ) : { className: 'w87-sona-block' };

		var body;
		if ( ! all ) {
			body = el( C.Spinner );
		} else if ( ! all.length ) {
			body = el( 'p', null, t.none, ' ', el( 'a', { href: cfg.manage, target: '_blank', rel: 'noopener' }, t.manage ) );
		} else if ( a.folder && ! picked ) {
			body = el( 'p', null, t.missing );
		} else if ( picked ) {
			body = el( 'div', { className: 'w87-sona-block__summary' },
				el( 'strong', null, a.title || picked.name ),
				el( 'span', null, String( t.tracks ).replace( '%d', picked.count ) + ' · ' + picked.length )
			);
		} else {
			body = el( C.SelectControl, {
				label: t.playlist,
				value: a.folder,
				options: options,
				onChange: function ( v ) { props.setAttributes( { folder: v } ); }
			} );
		}

		return el( 'div', blockProps,
			el( BE.InspectorControls, null,
				el( C.PanelBody, { title: t.playlist },
					el( C.SelectControl, {
						label: t.playlist,
						value: a.folder,
						options: options,
						onChange: function ( v ) { props.setAttributes( { folder: v } ); }
					} ),
					el( C.SelectControl, {
						label: t.layout,
						value: a.layout,
						options: [ { value: 'list', label: t.list }, { value: 'grid', label: t.grid } ],
						onChange: function ( v ) { props.setAttributes( { layout: v } ); }
					} ),
					el( C.TextControl, {
						label: t.heading,
						value: a.title,
						onChange: function ( v ) { props.setAttributes( { title: v } ); }
					} ),
					el( 'p', null, el( 'a', { href: cfg.manage, target: '_blank', rel: 'noopener' }, t.manage ) )
				)
			),
			el( C.Placeholder, { icon: 'playlist-audio', label: t.title, instructions: picked ? null : t.desc }, body )
		);
	}

	wp.blocks.registerBlockType( 'w87-sona/playlist', {
		apiVersion: 2,
		title: t.title,
		description: t.desc,
		category: 'media',
		icon: 'playlist-audio',
		attributes: {
			folder: { type: 'string', default: '' },
			layout: { type: 'string', default: 'list' },
			title: { type: 'string', default: '' }
		},
		supports: { html: false, align: [ 'wide', 'full' ] },
		edit: Edit,
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
