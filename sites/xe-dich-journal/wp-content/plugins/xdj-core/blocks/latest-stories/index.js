/**
 * Block xdj/latest-stories – editor. Heading and link text are edited on the canvas, the link target with the
 * toolbar link button; the cards are a server preview (xdj/story-grid).
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var Fragment = wp.element.Fragment;

	wp.blocks.registerBlockType( 'xdj/latest-stories', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps( { className: 'wp-block-group xdj-section xdj-section--alt' } );

			return el(
				Fragment,
				null,
				el( X.LinkToolbar, {
					url: a.linkUrl,
					fallback: X.data.storiesUrl,
					fallbackLabel: __( 'Empty: the Stories page (Settings › Reading › Posts page).', 'xdj' ),
					onChange: function ( v ) {
						set( { linkUrl: v } );
					},
				} ),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Stories', 'xdj' ), initialOpen: true },
						el( c.RangeControl, {
							label: __( 'Number of stories', 'xdj' ),
							value: a.count,
							min: 1,
							max: 12,
							onChange: function ( v ) {
								set( { count: v || 6 } );
							},
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( c.ToggleControl, {
							label: __( 'Leave out the featured story', 'xdj' ),
							help: __( 'On the home page the featured story is already in the hero.', 'xdj' ),
							checked: !! a.skipFeatured,
							onChange: function ( v ) {
								set( { skipFeatured: v } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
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
									{ className: 'xdj-link-arrow', href: a.linkUrl || X.data.storiesUrl, onClick: X.noFollow },
									el( be.RichText, {
										tagName: 'span',
										value: a.linkText,
										allowedFormats: [],
										withoutInteractiveFormatting: true,
										placeholder: __( 'Link text…', 'xdj' ),
										'aria-label': __( 'Link text', 'xdj' ),
										onChange: function ( v ) {
											set( { linkText: v } );
										},
									} ),
									X.icon( 'arrow-right' )
								)
							)
						),
						el( X.FormPreview, { block: 'xdj/story-grid', attributes: { count: a.count, skipFeatured: a.skipFeatured } } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
