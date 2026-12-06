/**
 * Block xdj/newsletter-form – editor: server preview of the form; the sidebar says where its messages are edited.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	wp.blocks.registerBlockType( 'xdj/newsletter-form', {
		edit: function () {
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Newsletter form', 'xdj' ) },
						el( 'p', null, __( 'Sign-ups are saved in Inquiries. The thank-you message is in Settings › Xê Dịch Journal › Forms.', 'xdj' ) ),
						X.data.canManage ? el( c.Button, { variant: 'secondary', href: X.data.formsUrl, target: '_blank', rel: 'noopener' }, __( 'Open the form settings', 'xdj' ) ) : null
					)
				),
				el( X.FormPreview, { block: 'xdj/newsletter-form' } )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
