/**
 * W87 Viza blocks: Hero, Grid (Services, Pricing, Team, Testimonials),
 * Card, Testimonial, Pricing, Team member, Call to Action, Icon and Map.
 *
 * Every block saves plain HTML with WordPress blocks inside, so pages stay
 * normal block content: they open in the standard editor and keep working
 * without Viza. Colours come from the theme palette (W87 Noto through Tema).
 *
 * Plain JavaScript on the WordPress globals; no build step.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var be = wp.blockEditor;
	var c = wp.components;
	var useBlockProps = be.useBlockProps;
	var useInnerBlocksProps = be.useInnerBlocksProps;
	var InspectorControls = be.InspectorControls;
	var MediaUpload = be.MediaUpload;
	var MediaUploadCheck = be.MediaUploadCheck;

	// The editor's media button needs the media modal (the post editor sets
	// this itself; the Viza builder relies on it).
	if ( wp.hooks && wp.mediaUtils && ! wp.hooks.hasFilter( 'editor.MediaUpload', 'w87/viza/media-upload' ) ) {
		wp.hooks.addFilter( 'editor.MediaUpload', 'w87/viza/media-upload', function () {
			return wp.mediaUtils.MediaUpload;
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Icons: a small fixed set, saved as inline SVG.                      */
	/* ------------------------------------------------------------------ */

	var ICONS = {
		monitor: [ 'M3 4h18v12H3z', 'M8 20h8', 'M12 16v4' ],
		layers: [ 'M12 3 2 8l10 5 10-5-10-5z', 'M2 13l10 5 10-5', 'M2 18l10 5 10-5' ],
		palette: [ 'M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.9 1.2-1.8-.5-1-.1-2.2 1.1-2.2H17a4 4 0 0 0 4-4c0-5.5-4-10-9-10z', 'M7.5 11.5h.01', 'M10 7.5h.01', 'M14.5 7.5h.01' ],
		rocket: [ 'M5 15c-1.5 1.5-2 5-2 5s3.5-.5 5-2', 'M9 11a12 12 0 0 1 11-8 12 12 0 0 1-8 11l-3 1-1-1z', 'M15 9h.01' ],
		star: [ 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9z' ],
		heart: [ 'M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z' ],
		shield: [ 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z', 'M9 12l2 2 4-4' ],
		chat: [ 'M4 5h16v11H8l-4 4z' ],
		bolt: [ 'M13 2 4 14h7l-1 8 9-12h-7z' ],
		check: [ 'M4 12l5 5L20 6' ],
		pin: [ 'M12 22s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12z', 'M12 10h.01' ],
		phone: [ 'M5 3h4l2 5-3 2a11 11 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z' ],
		mail: [ 'M3 5h18v14H3z', 'M3 6l9 7 9-7' ],
		calendar: [ 'M3 5h18v16H3z', 'M3 10h18', 'M8 3v4', 'M16 3v4' ],
		camera: [ 'M3 7h4l2-3h6l2 3h4v13H3z', 'M12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z' ],
		music: [ 'M9 18V5l12-2v13', 'M6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'M18 19a3 3 0 1 0 0-6 3 3 0 0 0 0 6z' ],
		cart: [ 'M3 4h2l2.5 11h11L21 7H6.5', 'M9 20h.01', 'M18 20h.01' ],
		leaf: [ 'M5 21c0-9 5-15 16-16-1 11-7 16-16 16z', 'M5 21l8-8' ],
		globe: [ 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 'M3 12h18', 'M12 3c3 3.5 3 14.5 0 18', 'M12 3c-3 3.5-3 14.5 0 18' ],
		users: [ 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 'M2 21c0-4 3-6 7-6s7 2 7 6', 'M17 11a3 3 0 1 0 0-6', 'M22 21c0-3-2-5-5-5.5' ]
	};
	var ICON_NAMES = Object.keys( ICONS );

	function svg( name, size ) {
		var paths = ICONS[ name ] || ICONS.star;
		return el(
			'svg',
			{
				className: 'w87-icon__svg',
				width: size || 40,
				height: size || 40,
				viewBox: '0 0 24 24',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.8,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': 'true',
				focusable: 'false'
			},
			paths.map( function ( d, i ) {
				return el( 'path', { key: i, d: d } );
			} )
		);
	}

	function IconPicker( props ) {
		return el(
			'div',
			{ className: 'w87-viza-icons' },
			ICON_NAMES.map( function ( name ) {
				return el(
					c.Button,
					{
						key: name,
						className: 'w87-viza-icons__btn' + ( props.value === name ? ' is-on' : '' ),
						label: name,
						showTooltip: true,
						isPressed: props.value === name,
						onClick: function () {
							props.onChange( name );
						}
					},
					svg( name, 22 )
				);
			} )
		);
	}

	function ImagePicker( props ) {
		return el(
			MediaUploadCheck,
			null,
			el( MediaUpload, {
				onSelect: function ( m ) {
					props.onChange( { url: m.url, id: m.id, alt: m.alt || '' } );
				},
				allowedTypes: [ 'image' ],
				value: props.id,
				render: function ( o ) {
					return el(
						'div',
						{ className: 'w87-viza-media' },
						props.url ? el( 'img', { src: props.url, alt: '' } ) : null,
						el(
							'div',
							{ className: 'w87-viza-media__acts' },
							el( c.Button, { variant: 'secondary', onClick: o.open }, props.url ? __( 'Replace', 'w87-viza' ) : props.label || __( 'Choose image', 'w87-viza' ) ),
							props.url
								? el( c.Button, { variant: 'tertiary', isDestructive: true, onClick: function () {
									props.onChange( { url: '', id: 0, alt: '' } );
								} }, __( 'Remove', 'w87-viza' ) )
								: null
						)
					);
				}
			} )
		);
	}

	var BRAND = [
		{ name: 'Primary', slug: 'primary', color: 'var(--wp--preset--color--primary, #c90078)' },
		{ name: 'Secondary', slug: 'secondary', color: 'var(--wp--preset--color--secondary, #008fe0)' },
		{ name: 'Deep', slug: 'deep', color: 'var(--wp--preset--color--deep, #09132f)' },
		{ name: 'Night', slug: 'night', color: 'var(--wp--preset--color--night, #070d22)' },
		{ name: 'Purple', slug: 'purple', color: 'var(--wp--preset--color--purple, #7751aa)' },
		{ name: 'White', slug: 'white', color: '#ffffff' }
	];
	var GRADIENTS = {
		dawn: 'var(--wp--preset--gradient--dawn, linear-gradient(100deg, #1a1240 0%, #4a2a7e 45%, #a0277f 80%, #e0559b 100%))',
		'night-glow': 'var(--wp--preset--gradient--night-glow, radial-gradient(120% 90% at 78% 38%, #3a1a5e 0%, #170f3a 38%, #070d22 70%))',
		brand: 'linear-gradient(120deg, var(--wp--preset--color--deep, #09132f) 0%, var(--wp--preset--color--primary, #c90078) 100%)',
		'lavender-fade': 'var(--wp--preset--gradient--lavender-fade, linear-gradient(180deg, #f9f8fc 0%, #e9e5f5 100%))'
	};
	var GRADIENT_OPTIONS = [
		{ label: __( 'Dawn', 'w87-viza' ), value: 'dawn' },
		{ label: __( 'Night glow', 'w87-viza' ), value: 'night-glow' },
		{ label: __( 'Brand', 'w87-viza' ), value: 'brand' },
		{ label: __( 'Lavender fade', 'w87-viza' ), value: 'lavender-fade' }
	];

	/**
	 * The background of a Hero or Call to Action: image, gradient or colour,
	 * with an overlay. Pure: the same attributes always give the same styles.
	 */
	function backgroundStyle( a ) {
		var s = {};
		if ( 'image' === a.bgType && a.bgUrl ) {
			s.backgroundImage = 'url(' + a.bgUrl + ')';
			s.backgroundPosition = ( a.focalX || 50 ) + '% ' + ( a.focalY || 50 ) + '%';
		} else if ( 'color' === a.bgType && a.bgColor ) {
			s.backgroundColor = a.bgColor;
		} else if ( 'gradient' === a.bgType ) {
			s.backgroundImage = GRADIENTS[ a.gradient ] || GRADIENTS.dawn;
		}
		if ( a.minHeight ) {
			s.minHeight = a.minHeight + 'vh';
		}
		return s;
	}

	function overlayStyle( a ) {
		return { backgroundColor: a.overlayColor || '#070d22', opacity: ( a.overlay || 0 ) / 100 };
	}

	function BackgroundPanel( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		return el(
			c.PanelBody,
			{ title: __( 'Background', 'w87-viza' ), initialOpen: true },
			el(
				c.__experimentalToggleGroupControl || c.ButtonGroup,
				c.__experimentalToggleGroupControl
					? { label: __( 'Type', 'w87-viza' ), value: a.bgType, isBlock: true, onChange: function ( v ) {
						set( { bgType: v } );
					}, __nextHasNoMarginBottom: true }
					: { className: 'w87-viza-seg' },
				[ [ 'image', __( 'Image', 'w87-viza' ) ], [ 'gradient', __( 'Gradient', 'w87-viza' ) ], [ 'color', __( 'Color', 'w87-viza' ) ] ].map( function ( o ) {
					return c.__experimentalToggleGroupControlOption
						? el( c.__experimentalToggleGroupControlOption, { key: o[ 0 ], value: o[ 0 ], label: o[ 1 ] } )
						: el( c.Button, { key: o[ 0 ], isPressed: a.bgType === o[ 0 ], onClick: function () {
							set( { bgType: o[ 0 ] } );
						} }, o[ 1 ] );
				} )
			),
			'image' === a.bgType
				? el( Fragment, null,
					el( ImagePicker, { url: a.bgUrl, id: a.bgId, onChange: function ( m ) {
						set( { bgUrl: m.url, bgId: m.id } );
					} } ),
					a.bgUrl && c.FocalPointPicker
						? el( c.FocalPointPicker, {
							label: __( 'Focal point', 'w87-viza' ),
							url: a.bgUrl,
							value: { x: ( a.focalX || 50 ) / 100, y: ( a.focalY || 50 ) / 100 },
							onChange: function ( p ) {
								set( { focalX: Math.round( p.x * 100 ), focalY: Math.round( p.y * 100 ) } );
							}
						} )
						: null )
				: null,
			'gradient' === a.bgType
				? el( c.SelectControl, { label: __( 'Gradient', 'w87-viza' ), value: a.gradient, options: GRADIENT_OPTIONS, onChange: function ( v ) {
					set( { gradient: v } );
				}, __nextHasNoMarginBottom: true } )
				: null,
			'color' === a.bgType
				? el( c.ColorPalette, { colors: BRAND, value: a.bgColor, onChange: function ( v ) {
					set( { bgColor: v || '' } );
				} } )
				: null,
			el( c.RangeControl, { label: __( 'Overlay', 'w87-viza' ), value: a.overlay, min: 0, max: 90, step: 5, onChange: function ( v ) {
				set( { overlay: v || 0 } );
			}, __nextHasNoMarginBottom: true } ),
			el( c.RangeControl, { label: __( 'Minimum height (screen %)', 'w87-viza' ), value: a.minHeight, min: 0, max: 100, step: 5, onChange: function ( v ) {
				set( { minHeight: v || 0 } );
			}, __nextHasNoMarginBottom: true } )
		);
	}

	var BG_ATTRS = {
		bgType: { type: 'string', default: 'gradient' },
		bgUrl: { type: 'string', default: '' },
		bgId: { type: 'number', default: 0 },
		focalX: { type: 'number', default: 50 },
		focalY: { type: 'number', default: 50 },
		bgColor: { type: 'string', default: '' },
		gradient: { type: 'string', default: 'dawn' },
		overlay: { type: 'number', default: 30 },
		overlayColor: { type: 'string', default: '#070d22' },
		minHeight: { type: 'number', default: 0 }
	};

	function assign() {
		var out = {};
		for ( var i = 0; i < arguments.length; i++ ) {
			for ( var k in arguments[ i ] ) {
				if ( Object.prototype.hasOwnProperty.call( arguments[ i ], k ) ) {
					out[ k ] = arguments[ i ][ k ];
				}
			}
		}
		return out;
	}

	var SUPPORTS = {
		anchor: true,
		align: [ 'wide', 'full' ],
		spacing: { padding: true, margin: [ 'top', 'bottom' ] },
		__experimentalBorder: { radius: true, width: true, color: true, style: true }
	};

	/* ------------------------------------------------------------------ */
	/* Hero                                                               */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'w87/hero', {
		apiVersion: 3,
		title: __( 'Hero', 'w87-viza' ),
		description: __( 'A full-width opening section with a background image or gradient, an overlay, a heading, text and buttons.', 'w87-viza' ),
		category: 'w87',
		icon: 'cover-image',
		keywords: [ 'banner', 'header', 'cover' ],
		attributes: assign( BG_ATTRS, {
			align: { type: 'string', default: 'full' },
			contentAlign: { type: 'string', default: 'left' },
			minHeight: { type: 'number', default: 70 }
		} ),
		supports: SUPPORTS,
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( {
				className: 'w87-hero is-content-' + a.contentAlign,
				style: backgroundStyle( a )
			} );
			var inner = useInnerBlocksProps( { className: 'w87-hero__inner' }, {
				template: [
					[ 'core/paragraph', { className: 'w87-eyebrow', content: __( 'Welcome', 'w87-viza' ) } ],
					[ 'core/heading', { level: 1, content: __( 'Your headline goes here', 'w87-viza' ) } ],
					[ 'core/paragraph', { className: 'w87-lead', content: __( 'One or two sentences on what you do and who it is for.', 'w87-viza' ) } ],
					[ 'core/buttons', {}, [
						[ 'core/button', { text: __( 'Get started →', 'w87-viza' ) } ],
						[ 'core/button', { text: __( 'Learn more', 'w87-viza' ), className: 'is-style-outline' } ]
					] ]
				]
			} );
			return el( Fragment, null,
				el( InspectorControls, { group: 'styles' }, el( BackgroundPanel, props ) ),
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Content', 'w87-viza' ) },
						el( c.SelectControl, {
							label: __( 'Text alignment', 'w87-viza' ),
							value: a.contentAlign,
							options: [ { label: __( 'Left', 'w87-viza' ), value: 'left' }, { label: __( 'Center', 'w87-viza' ), value: 'center' } ],
							onChange: function ( v ) {
								props.setAttributes( { contentAlign: v } );
							},
							__nextHasNoMarginBottom: true
						} ) ) ),
				el( 'section', blockProps,
					el( 'span', { className: 'w87-overlay', style: overlayStyle( a ), 'aria-hidden': 'true' } ),
					el( 'div', inner ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps.save( { className: 'w87-hero is-content-' + a.contentAlign, style: backgroundStyle( a ) } );
			var inner = useInnerBlocksProps.save( { className: 'w87-hero__inner' } );
			return el( 'section', blockProps,
				el( 'span', { className: 'w87-overlay', style: overlayStyle( a ), 'aria-hidden': 'true' } ),
				el( 'div', inner ) );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Call to Action                                                     */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'w87/cta', {
		apiVersion: 3,
		title: __( 'Call to Action', 'w87-viza' ),
		description: __( 'A bold band with a heading, a line of text and buttons.', 'w87-viza' ),
		category: 'w87',
		icon: 'megaphone',
		attributes: assign( BG_ATTRS, { align: { type: 'string', default: 'wide' }, overlay: { type: 'number', default: 0 } } ),
		supports: SUPPORTS,
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'w87-cta', style: backgroundStyle( a ) } );
			var inner = useInnerBlocksProps( { className: 'w87-cta__inner' }, {
				template: [
					[ 'core/heading', { level: 2, content: __( 'Ready to start?', 'w87-viza' ) } ],
					[ 'core/paragraph', { content: __( 'Tell us about your project and we will get back to you within a day.', 'w87-viza' ) } ],
					[ 'core/buttons', {}, [ [ 'core/button', { text: __( 'Get in touch →', 'w87-viza' ) } ] ] ]
				]
			} );
			return el( Fragment, null,
				el( InspectorControls, { group: 'styles' }, el( BackgroundPanel, props ) ),
				el( 'section', blockProps,
					el( 'span', { className: 'w87-overlay', style: overlayStyle( a ), 'aria-hidden': 'true' } ),
					el( 'div', inner ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'section', useBlockProps.save( { className: 'w87-cta', style: backgroundStyle( a ) } ),
				el( 'span', { className: 'w87-overlay', style: overlayStyle( a ), 'aria-hidden': 'true' } ),
				el( 'div', useInnerBlocksProps.save( { className: 'w87-cta__inner' } ) ) );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Grid, with Services, Pricing, Team and Testimonials variations      */
	/* ------------------------------------------------------------------ */

	function cards( n, block, attrs ) {
		var out = [];
		for ( var i = 0; i < n; i++ ) {
			out.push( [ block, attrs ? attrs[ i ] : {} ] );
		}
		return out;
	}

	registerBlockType( 'w87/grid', {
		apiVersion: 3,
		title: __( 'Grid', 'w87-viza' ),
		description: __( 'Even columns of cards or any blocks, that stack on phones.', 'w87-viza' ),
		category: 'w87',
		icon: 'grid-view',
		attributes: {
			columns: { type: 'number', default: 3 },
			gap: { type: 'number', default: 24 },
			align: { type: 'string', default: 'wide' }
		},
		supports: SUPPORTS,
		variations: [
			{ name: 'grid', title: __( 'Grid', 'w87-viza' ), isDefault: true, scope: [ 'inserter' ], innerBlocks: [] },
			{ name: 'services', title: __( 'Services', 'w87-viza' ), description: __( 'Three service cards with icons.', 'w87-viza' ), icon: 'portfolio', scope: [ 'inserter' ],
				innerBlocks: cards( 3, 'w87/card', [ { icon: 'monitor' }, { icon: 'layers' }, { icon: 'rocket' } ] ) },
			{ name: 'pricing', title: __( 'Pricing', 'w87-viza' ), description: __( 'Three pricing plans; the middle one featured.', 'w87-viza' ), icon: 'tag', scope: [ 'inserter' ],
				innerBlocks: cards( 3, 'w87/pricing', [ {}, { featured: true }, {} ] ) },
			{ name: 'team', title: __( 'Team', 'w87-viza' ), description: __( 'Team members with photo, name and role.', 'w87-viza' ), icon: 'groups', scope: [ 'inserter' ],
				attributes: { columns: 4 }, innerBlocks: cards( 4, 'w87/team' ) },
			{ name: 'testimonials', title: __( 'Testimonials', 'w87-viza' ), description: __( 'Three client quotes.', 'w87-viza' ), icon: 'format-quote', scope: [ 'inserter' ],
				innerBlocks: cards( 3, 'w87/testimonial' ) }
		],
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'w87-grid', style: { '--w87-cols': a.columns, '--w87-gap': a.gap + 'px' } } );
			var inner = useInnerBlocksProps( blockProps, { orientation: 'horizontal', template: cards( 3, 'w87/card' ) } );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Layout', 'w87-viza' ) },
						el( c.RangeControl, { label: __( 'Columns', 'w87-viza' ), value: a.columns, min: 1, max: 6, onChange: function ( v ) {
							props.setAttributes( { columns: v || 3 } );
						}, __nextHasNoMarginBottom: true } ),
						el( c.RangeControl, { label: __( 'Gap (px)', 'w87-viza' ), value: a.gap, min: 0, max: 80, step: 4, onChange: function ( v ) {
							props.setAttributes( { gap: undefined === v ? 24 : v } );
						}, __nextHasNoMarginBottom: true } ) ) ),
				el( 'div', inner ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'div', useInnerBlocksProps.save( useBlockProps.save( { className: 'w87-grid', style: { '--w87-cols': a.columns, '--w87-gap': a.gap + 'px' } } ) ) );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Card                                                               */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'w87/card', {
		apiVersion: 3,
		title: __( 'Card', 'w87-viza' ),
		description: __( 'A card with an icon or image, a heading and text. Lifts on hover.', 'w87-viza' ),
		category: 'w87',
		icon: 'index-card',
		attributes: {
			media: { type: 'string', default: 'icon' },
			icon: { type: 'string', default: 'star' },
			imageUrl: { type: 'string', default: '' },
			imageId: { type: 'number', default: 0 },
			imageAlt: { type: 'string', default: '' },
			textAlign: { type: 'string', default: 'center' }
		},
		supports: { anchor: true, spacing: { padding: true }, color: { background: true, text: true }, __experimentalBorder: { radius: true, width: true, color: true } },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps( { className: 'w87-card is-' + a.textAlign } );
			var inner = useInnerBlocksProps( { className: 'w87-card__body' }, {
				template: [
					[ 'core/heading', { level: 3, content: __( 'Card title', 'w87-viza' ) } ],
					[ 'core/paragraph', { content: __( 'A short line about this service or feature.', 'w87-viza' ) } ]
				]
			} );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Card', 'w87-viza' ) },
						el( c.SelectControl, { label: __( 'Show', 'w87-viza' ), value: a.media, options: [
							{ label: __( 'Icon', 'w87-viza' ), value: 'icon' },
							{ label: __( 'Image', 'w87-viza' ), value: 'image' },
							{ label: __( 'Nothing', 'w87-viza' ), value: 'none' }
						], onChange: function ( v ) {
							set( { media: v } );
						}, __nextHasNoMarginBottom: true } ),
						'icon' === a.media ? el( IconPicker, { value: a.icon, onChange: function ( v ) {
							set( { icon: v } );
						} } ) : null,
						'image' === a.media ? el( ImagePicker, { url: a.imageUrl, id: a.imageId, onChange: function ( m ) {
							set( { imageUrl: m.url, imageId: m.id, imageAlt: m.alt } );
						} } ) : null,
						el( c.SelectControl, { label: __( 'Text alignment', 'w87-viza' ), value: a.textAlign, options: [
							{ label: __( 'Center', 'w87-viza' ), value: 'center' },
							{ label: __( 'Left', 'w87-viza' ), value: 'left' }
						], onChange: function ( v ) {
							set( { textAlign: v } );
						}, __nextHasNoMarginBottom: true } ) ) ),
				el( 'div', blockProps, cardMedia( a ), el( 'div', inner ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'div', useBlockProps.save( { className: 'w87-card is-' + a.textAlign } ),
				cardMedia( a ),
				el( 'div', useInnerBlocksProps.save( { className: 'w87-card__body' } ) ) );
		}
	} );

	function cardMedia( a ) {
		if ( 'image' === a.media && a.imageUrl ) {
			return el( 'figure', { className: 'w87-card__img' }, el( 'img', { src: a.imageUrl, alt: a.imageAlt || '' } ) );
		}
		if ( 'icon' === a.media ) {
			return el( 'span', { className: 'w87-card__icon' }, svg( a.icon, 40 ) );
		}
		return null;
	}

	/* ------------------------------------------------------------------ */
	/* Testimonial                                                        */
	/* ------------------------------------------------------------------ */

	function stars( n ) {
		var out = [];
		for ( var i = 0; i < 5; i++ ) {
			out.push( el( 'span', { key: i, className: i < n ? 'is-on' : '' }, '★' ) );
		}
		return el( 'p', { className: 'w87-stars', 'aria-label': n + '/5' }, out );
	}

	registerBlockType( 'w87/testimonial', {
		apiVersion: 3,
		title: __( 'Testimonial', 'w87-viza' ),
		description: __( 'A client quote with stars, a photo, a name and a role.', 'w87-viza' ),
		category: 'w87',
		icon: 'format-quote',
		attributes: {
			rating: { type: 'number', default: 5 },
			photoUrl: { type: 'string', default: '' },
			photoId: { type: 'number', default: 0 }
		},
		supports: { anchor: true, spacing: { padding: true }, color: { background: true, text: true }, __experimentalBorder: { radius: true } },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var inner = useInnerBlocksProps( { className: 'w87-quote__body' }, {
				template: [
					[ 'core/paragraph', { className: 'w87-quote__text', content: __( '“Working with them was the best decision we made this year. Clear, fast and the result speaks for itself.”', 'w87-viza' ) } ],
					[ 'core/paragraph', { className: 'w87-quote__name', content: __( 'Client name', 'w87-viza' ) } ],
					[ 'core/paragraph', { className: 'w87-quote__role', content: __( 'Role, Company', 'w87-viza' ) } ]
				]
			} );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Testimonial', 'w87-viza' ) },
						el( c.RangeControl, { label: __( 'Stars', 'w87-viza' ), value: a.rating, min: 0, max: 5, onChange: function ( v ) {
							set( { rating: undefined === v ? 5 : v } );
						}, __nextHasNoMarginBottom: true } ),
						el( ImagePicker, { url: a.photoUrl, id: a.photoId, label: __( 'Choose photo', 'w87-viza' ), onChange: function ( m ) {
							set( { photoUrl: m.url, photoId: m.id } );
						} } ) ) ),
				el( 'figure', useBlockProps( { className: 'w87-quote' } ),
					a.rating ? stars( a.rating ) : null,
					a.photoUrl ? el( 'img', { className: 'w87-quote__photo', src: a.photoUrl, alt: '' } ) : null,
					el( 'div', inner ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'figure', useBlockProps.save( { className: 'w87-quote' } ),
				a.rating ? stars( a.rating ) : null,
				a.photoUrl ? el( 'img', { className: 'w87-quote__photo', src: a.photoUrl, alt: '' } ) : null,
				el( 'div', useInnerBlocksProps.save( { className: 'w87-quote__body' } ) ) );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Pricing plan                                                       */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'w87/pricing', {
		apiVersion: 3,
		title: __( 'Pricing plan', 'w87-viza' ),
		description: __( 'A plan with its price, what is included and a button. Can be featured.', 'w87-viza' ),
		category: 'w87',
		icon: 'tag',
		attributes: {
			featured: { type: 'boolean', default: false },
			badge: { type: 'string', default: 'Most popular' }
		},
		supports: { anchor: true, spacing: { padding: true }, color: { background: true, text: true }, __experimentalBorder: { radius: true } },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var inner = useInnerBlocksProps( { className: 'w87-plan__body' }, {
				template: [
					[ 'core/heading', { level: 3, content: __( 'Plan name', 'w87-viza' ) } ],
					[ 'core/paragraph', { className: 'w87-price', content: __( '$99 / month', 'w87-viza' ) } ],
					[ 'core/list', {}, [
						[ 'core/list-item', { content: __( 'What is included', 'w87-viza' ) } ],
						[ 'core/list-item', { content: __( 'Another benefit', 'w87-viza' ) } ],
						[ 'core/list-item', { content: __( 'Support', 'w87-viza' ) } ]
					] ],
					[ 'core/buttons', {}, [ [ 'core/button', { text: __( 'Choose plan', 'w87-viza' ) } ] ] ]
				]
			} );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Plan', 'w87-viza' ) },
						el( c.ToggleControl, { label: __( 'Featured plan', 'w87-viza' ), checked: a.featured, onChange: function ( v ) {
							set( { featured: v } );
						}, __nextHasNoMarginBottom: true } ),
						a.featured ? el( c.TextControl, { label: __( 'Badge', 'w87-viza' ), value: a.badge, onChange: function ( v ) {
							set( { badge: v } );
						}, __nextHasNoMarginBottom: true } ) : null ) ),
				el( 'div', useBlockProps( { className: 'w87-plan' + ( a.featured ? ' is-featured' : '' ) } ),
					a.featured && a.badge ? el( 'span', { className: 'w87-plan__badge' }, a.badge ) : null,
					el( 'div', inner ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'div', useBlockProps.save( { className: 'w87-plan' + ( a.featured ? ' is-featured' : '' ) } ),
				a.featured && a.badge ? el( 'span', { className: 'w87-plan__badge' }, a.badge ) : null,
				el( 'div', useInnerBlocksProps.save( { className: 'w87-plan__body' } ) ) );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Team member                                                        */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'w87/team', {
		apiVersion: 3,
		title: __( 'Team member', 'w87-viza' ),
		description: __( 'A photo, a name, a role and a short bio.', 'w87-viza' ),
		category: 'w87',
		icon: 'admin-users',
		attributes: {
			photoUrl: { type: 'string', default: '' },
			photoId: { type: 'number', default: 0 },
			photoAlt: { type: 'string', default: '' }
		},
		supports: { anchor: true, spacing: { padding: true }, color: { background: true, text: true }, __experimentalBorder: { radius: true } },
		edit: function ( props ) {
			var a = props.attributes;
			var inner = useInnerBlocksProps( { className: 'w87-member__body' }, {
				template: [
					[ 'core/heading', { level: 3, content: __( 'Name', 'w87-viza' ) } ],
					[ 'core/paragraph', { className: 'w87-member__role', content: __( 'Role', 'w87-viza' ) } ],
					[ 'core/paragraph', { content: __( 'A sentence about what they do.', 'w87-viza' ) } ]
				]
			} );
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Photo', 'w87-viza' ) },
						el( ImagePicker, { url: a.photoUrl, id: a.photoId, label: __( 'Choose photo', 'w87-viza' ), onChange: function ( m ) {
							props.setAttributes( { photoUrl: m.url, photoId: m.id, photoAlt: m.alt } );
						} } ) ) ),
				el( 'div', useBlockProps( { className: 'w87-member' } ), memberPhoto( a ), el( 'div', inner ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'div', useBlockProps.save( { className: 'w87-member' } ), memberPhoto( a ), el( 'div', useInnerBlocksProps.save( { className: 'w87-member__body' } ) ) );
		}
	} );

	function memberPhoto( a ) {
		return a.photoUrl
			? el( 'figure', { className: 'w87-member__photo' }, el( 'img', { src: a.photoUrl, alt: a.photoAlt || '' } ) )
			: el( 'figure', { className: 'w87-member__photo is-empty' }, svg( 'users', 48 ) );
	}

	/* ------------------------------------------------------------------ */
	/* Icon                                                               */
	/* ------------------------------------------------------------------ */

	registerBlockType( 'w87/icon', {
		apiVersion: 3,
		title: __( 'Icon', 'w87-viza' ),
		description: __( 'A line icon in the brand colour.', 'w87-viza' ),
		category: 'w87',
		icon: 'star-filled',
		attributes: {
			icon: { type: 'string', default: 'star' },
			size: { type: 'number', default: 48 },
			align: { type: 'string', default: '' }
		},
		supports: { color: { text: true, background: true }, spacing: { padding: true, margin: true }, __experimentalBorder: { radius: true } },
		edit: function ( props ) {
			var a = props.attributes;
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Icon', 'w87-viza' ) },
						el( IconPicker, { value: a.icon, onChange: function ( v ) {
							props.setAttributes( { icon: v } );
						} } ),
						el( c.RangeControl, { label: __( 'Size (px)', 'w87-viza' ), value: a.size, min: 16, max: 160, step: 4, onChange: function ( v ) {
							props.setAttributes( { size: v || 48 } );
						}, __nextHasNoMarginBottom: true } ) ) ),
				el( 'div', useBlockProps( { className: 'w87-icon' } ), svg( a.icon, a.size ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			return el( 'div', useBlockProps.save( { className: 'w87-icon' } ), svg( a.icon, a.size ) );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Map                                                                */
	/* ------------------------------------------------------------------ */

	function mapSrc( a ) {
		return 'https://maps.google.com/maps?q=' + encodeURIComponent( a.address || '' ) + '&z=' + ( a.zoom || 14 ) + '&output=embed';
	}

	registerBlockType( 'w87/map', {
		apiVersion: 3,
		title: __( 'Map', 'w87-viza' ),
		description: __( 'A Google map of an address.', 'w87-viza' ),
		category: 'w87',
		icon: 'location-alt',
		attributes: {
			address: { type: 'string', default: '' },
			zoom: { type: 'number', default: 14 },
			height: { type: 'number', default: 400 }
		},
		supports: { anchor: true, align: [ 'wide', 'full' ], spacing: { margin: [ 'top', 'bottom' ] }, __experimentalBorder: { radius: true } },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el( Fragment, null,
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Map', 'w87-viza' ) },
						el( c.TextControl, { label: __( 'Address', 'w87-viza' ), value: a.address, onChange: function ( v ) {
							set( { address: v } );
						}, __nextHasNoMarginBottom: true } ),
						el( c.RangeControl, { label: __( 'Zoom', 'w87-viza' ), value: a.zoom, min: 3, max: 20, onChange: function ( v ) {
							set( { zoom: v || 14 } );
						}, __nextHasNoMarginBottom: true } ),
						el( c.RangeControl, { label: __( 'Height (px)', 'w87-viza' ), value: a.height, min: 200, max: 800, step: 20, onChange: function ( v ) {
							set( { height: v || 400 } );
						}, __nextHasNoMarginBottom: true } ) ) ),
				el( 'div', useBlockProps( { className: 'w87-map', style: { height: a.height + 'px' } } ),
					a.address
						? el( 'iframe', { title: a.address, src: mapSrc( a ), loading: 'lazy', style: { pointerEvents: 'none' } } )
						: el( c.Placeholder, { icon: 'location-alt', label: __( 'Map', 'w87-viza' ), instructions: __( 'Type an address in the block settings.', 'w87-viza' ) } ) ) );
		},
		save: function ( props ) {
			var a = props.attributes;
			if ( ! a.address ) {
				return null;
			}
			return el( 'div', useBlockProps.save( { className: 'w87-map', style: { height: a.height + 'px' } } ),
				el( 'iframe', { title: a.address, src: mapSrc( a ), loading: 'lazy', referrerPolicy: 'no-referrer-when-downgrade' } ) );
		}
	} );

	// For the builder's library and tests.
	window.w87Viza = window.w87Viza || {};
	window.w87Viza.icons = ICON_NAMES;
	window.w87Viza.backgroundStyle = backgroundStyle;
}( window.wp ) );
