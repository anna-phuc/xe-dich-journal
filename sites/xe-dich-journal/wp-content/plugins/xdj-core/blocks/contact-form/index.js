/**
 * Block xdj/contact-form – editor: server preview of the form; the sidebar says where its topics and messages are.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	wp.blocks.registerBlockType( 'xdj/contact-form', {
		edit: function () {
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Contact form', 'xdj' ) },
						el( 'p', null, __( 'Messages are saved in Inquiries and sent to the site email address. Topics, the thank-you message and the reply time are in Settings › Xê Dịch Journal › Forms.', 'xdj' ) ),
						X.data.canManage ? el( c.Button, { variant: 'secondary', href: X.data.formsUrl, target: '_blank', rel: 'noopener' }, __( 'Open the form settings', 'xdj' ) ) : null
					)
				),
				el( X.FormPreview, { block: 'xdj/contact-form' } )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
