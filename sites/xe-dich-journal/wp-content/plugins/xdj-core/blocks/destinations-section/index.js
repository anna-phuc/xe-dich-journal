/**
 * Block xdj/destinations-section – editor. Heading and button text on the canvas, button link in the toolbar,
 * the destination list is a server preview (xdj/destination-regions).
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var Fragment = wp.element.Fragment;

	wp.blocks.registerBlockType( 'xdj/destinations-section', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps( { className: 'wp-block-group xdj-section' } );

			return el(
				Fragment,
				null,
				el( X.LinkToolbar, {
					url: a.buttonUrl,
					fallback: X.data.destinationsUrl,
					fallbackLabel: __( 'Empty: the Destinations page (/destinations/).', 'xdj' ),
					onChange: function ( v ) {
						set( { buttonUrl: v } );
					},
				} ),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'xdj-wrap' },
						el(
							'div',
							{ className: 'xdj-section-head' },
							el( be.RichText, {
								tagName: 'h2',
								value: a.heading,
								allowedFormats: [],
								placeholder: __( 'Section heading…', 'xdj' ),
								onChange: function ( v ) {
									set( { heading: v } );
								},
							} ),
							el(
								'p',
								{ className: 'xdj-section-head__link' },
								el(
									'a',
									{ className: 'xdj-btn xdj-btn--sec', href: a.buttonUrl || X.data.destinationsUrl, onClick: X.noFollow },
									el( be.RichText, {
										tagName: 'span',
										value: a.buttonText,
										allowedFormats: [],
										withoutInteractiveFormatting: true,
										placeholder: __( 'Button text…', 'xdj' ),
										'aria-label': __( 'Button text', 'xdj' ),
										onChange: function ( v ) {
											set( { buttonText: v } );
										},
									} ),
									X.icon( 'arrow-right' )
								)
							)
						),
						el( X.FormPreview, { block: 'xdj/destination-regions' } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
