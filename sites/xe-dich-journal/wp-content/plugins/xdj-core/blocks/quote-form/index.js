/**
 * Block xdj/quote-form – editor: server preview of the form, destination chosen in the sidebar.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	wp.blocks.registerBlockType( 'xdj/quote-form', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Quote form', 'xdj' ) },
						el( X.DestinationSelect, {
							value: a.destination,
							onChange: function ( v ) {
								props.setAttributes( { destination: v } );
							},
						} ),
						el( 'p', null, __( 'The price estimate uses the "Cost per day" of the destination. Budgets, interests and the thank-you message are in Settings › Xê Dịch Journal › Forms.', 'xdj' ) ),
						X.data.canManage ? el( c.Button, { variant: 'secondary', href: X.data.formsUrl, target: '_blank', rel: 'noopener' }, __( 'Open the form settings', 'xdj' ) ) : null
					)
				),
				el( X.FormPreview, { block: 'xdj/quote-form', attributes: { destination: a.destination } } )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
