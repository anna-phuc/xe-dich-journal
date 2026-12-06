/**
 * Block xdj/trip-info-box – editor. Heading and small print are edited on the canvas; each fact is a child block
 * xdj/trip-fact (add with +, remove/duplicate/move with the block toolbar). The saved HTML
 * mirrors what the server renders.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	var TEMPLATE = [
		[ 'xdj/trip-fact', { label: __( 'Best time', 'xdj' ), value: __( 'October to April', 'xdj' ) } ],
		[ 'xdj/trip-fact', { label: __( 'How long', 'xdj' ), value: __( '3 days', 'xdj' ) } ],
		[ 'xdj/trip-fact', { label: __( 'Daily budget', 'xdj' ), value: __( 'From $45 per person', 'xdj' ) } ],
		[ 'xdj/trip-fact', { label: __( 'Getting there', 'xdj' ), value: __( 'Fly into the nearest airport, then take a taxi or Grab into town.', 'xdj' ) } ],
	];

	wp.blocks.registerBlockType( 'xdj/trip-info-box', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps( { className: 'wp-block-group xdj-trip-box' } );
			var listProps = be.useInnerBlocksProps(
				{ className: 'wp-block-list xdj-trip-box__list' },
				{
					allowedBlocks: [ 'xdj/trip-fact' ],
					template: TEMPLATE,
					orientation: 'vertical',
					renderAppender: be.InnerBlocks.ButtonBlockAppender,
				}
			);

			return el(
				'aside',
				blockProps,
				el( be.RichText, {
					tagName: 'h2',
					className: 'wp-block-heading xdj-trip-box__title',
					value: a.title,
					allowedFormats: [],
					placeholder: __( 'Box heading, e.g. Trip at a glance', 'xdj' ),
					onChange: function ( v ) {
						set( { title: v } );
					},
				} ),
				el( 'ul', listProps ),
				el( be.RichText, {
					tagName: 'p',
					className: 'xdj-trip-box__note',
					value: a.note,
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
					placeholder: __( 'Small print (optional), e.g. Prices checked at the time of writing.', 'xdj' ),
					onChange: function ( v ) {
						set( { note: v } );
					},
				} )
			);
		},
		// The server renders the box (render_callback); this saved HTML is the same markup, kept so the text is
		// part of the post content (search, reading time, feeds without blocks).
		save: function ( props ) {
			var a = props.attributes;
			return el(
				'aside',
				be.useBlockProps.save( { className: 'wp-block-group xdj-trip-box' } ),
				a.title ? el( be.RichText.Content, { tagName: 'h2', className: 'wp-block-heading xdj-trip-box__title', value: a.title } ) : null,
				el( 'ul', { className: 'wp-block-list xdj-trip-box__list' }, el( be.InnerBlocks.Content ) ),
				a.note ? el( be.RichText.Content, { tagName: 'p', className: 'xdj-trip-box__note', value: a.note } ) : null
			);
		},
	} );
}( window.wp, window.xdjBlocks ) );
