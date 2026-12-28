( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'autodyp/quoter', {
		apiVersion: 3,
		title: __( 'Cotizador DyP', 'autodyp-quoter' ),
		icon: 'car',
		category: 'widgets',
		attributes: {
			title: { type: 'string', default: '' },
			subtitle: { type: 'string', default: '' },
		},
		edit: function ( props ) {
			var blockProps = wp.blockEditor.useBlockProps ? wp.blockEditor.useBlockProps() : {};
			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Textos', 'autodyp-quoter' ) },
						el( TextControl, {
							label: __( 'Título', 'autodyp-quoter' ),
							value: props.attributes.title,
							onChange: function ( v ) { props.setAttributes( { title: v } ); },
						} ),
						el( TextControl, {
							label: __( 'Subtítulo', 'autodyp-quoter' ),
							value: props.attributes.subtitle,
							onChange: function ( v ) { props.setAttributes( { subtitle: v } ); },
						} )
					)
				),
				el( ServerSideRender, { block: 'autodyp/quoter', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
