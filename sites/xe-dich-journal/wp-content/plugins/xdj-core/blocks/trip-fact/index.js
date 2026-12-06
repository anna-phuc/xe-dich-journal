/**
 * Block xdj/trip-fact – editor: "Label: value" on the canvas, both parts editable (value allows bold/italic/link).
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	wp.blocks.registerBlockType( 'xdj/trip-fact', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'li',
				be.useBlockProps(),
				el(
					'strong',
					null,
					el( be.RichText, {
						tagName: 'span',
						value: a.label,
						allowedFormats: [],
						placeholder: __( 'Label', 'xdj' ),
						'aria-label': __( 'Label', 'xdj' ),
						onChange: function ( v ) {
							set( { label: v } );
						},
					} ),
					':'
				),
				' ',
				el( be.RichText, {
					tagName: 'span',
					value: a.value,
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
					placeholder: __( 'Value…', 'xdj' ),
					'aria-label': __( 'Value', 'xdj' ),
					onChange: function ( v ) {
						set( { value: v } );
					},
				} )
			);
		},
		// Same markup as the server render, kept in the post content (see xdj/trip-info-box).
		save: function ( props ) {
			var a = props.attributes;
			if ( ! a.label && ! a.value ) {
				return null;
			}
			return el(
				'li',
				null,
				a.label ? el( 'strong', null, el( be.RichText.Content, { value: a.label } ), ':' ) : null,
				a.label && a.value ? ' ' : null,
				a.value ? el( be.RichText.Content, { value: a.value } ) : null
			);
		},
	} );
}( window.wp, window.xdjBlocks ) );
