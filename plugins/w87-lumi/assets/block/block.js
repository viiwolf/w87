/**
 * W87 Lumi Gallery block (editor). Plain script, no build step.
 *
 * @package W87_Lumi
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
	var cfg = window.w87LumiBlock || {};
	var t = cfg.i18n || {};
	var cache = null;

	function load() {
		if ( ! cache ) {
			cache = wp.apiFetch( { path: '/w87/v1/medi/galleries' } ).then( function ( res ) {
				return res.galleries || [];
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
		var picked = all && all.filter( function ( g ) { return g.slug === a.folder; } )[ 0 ];
		var options = [ { value: '', label: t.choose } ].concat( ( all || [] ).map( function ( g ) {
			return { value: g.slug, label: g.path };
		} ) );
		var pick = el( C.SelectControl, {
			label: t.gallery,
			value: a.folder,
			options: options,
			onChange: function ( v ) { props.setAttributes( { folder: v } ); }
		} );
		var blockProps = BE.useBlockProps ? BE.useBlockProps( { className: 'w87-lumi-block' } ) : { className: 'w87-lumi-block' };
		var manage = el( 'a', { href: cfg.manage, target: '_blank', rel: 'noopener' }, t.manage );

		var body;
		if ( ! all ) {
			body = el( C.Spinner );
		} else if ( ! all.length ) {
			body = el( 'p', null, t.none, ' ', manage );
		} else if ( a.folder && ! picked ) {
			body = el( 'div', null, el( 'p', null, t.missing ), pick );
		} else if ( picked ) {
			body = el( 'div', { className: 'w87-lumi-block__summary' },
				el( 'strong', null, picked.name ), ' ', el( 'span', null, picked.label )
			);
		} else {
			body = pick;
		}

		return el( 'div', blockProps,
			el( BE.InspectorControls, null,
				el( C.PanelBody, { title: t.gallery }, pick, el( 'p', null, t.note ), el( 'p', null, manage ) )
			),
			el( C.Placeholder, { icon: 'format-gallery', label: t.title, instructions: picked ? null : t.desc }, body )
		);
	}

	wp.blocks.registerBlockType( 'w87-lumi/gallery', {
		apiVersion: 2,
		title: t.title,
		description: t.desc,
		category: 'media',
		icon: 'format-gallery',
		attributes: { folder: { type: 'string', default: '' } },
		supports: { html: false, align: [ 'wide', 'full' ] },
		edit: Edit,
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
