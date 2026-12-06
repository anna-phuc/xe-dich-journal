/**
 * Block xdj/subscribe-band – editor. Shared section: the canvas shows the texts and photo from
 * Settings › Xê Dịch Journal (same DOM as the site), the sidebar links there and has the display toggles.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var Fragment = wp.element.Fragment;

	wp.blocks.registerBlockType( 'xdj/subscribe-band', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var band = X.data.band || {};
			var blockProps = be.useBlockProps( { className: 'wp-block-group xdj-subscribe' } );
			var showText = a.showText && ( band.heading || band.text );

			return el(
				Fragment,
				null,
				el(
					be.BlockControls,
					{ group: 'other' },
					X.data.canManage ? el( c.ToolbarButton, { icon: 'admin-generic', label: __( 'Edit the shared texts in Settings', 'xdj' ), href: X.data.bandUrl, target: '_blank' } ) : null
				),
				el(
					X.SharedPanel,
					{ url: X.data.bandUrl },
					el( c.ToggleControl, {
						label: __( 'Show the background photo', 'xdj' ),
						checked: !! a.showImage,
						onChange: function ( v ) {
							set( { showImage: v } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( c.ToggleControl, {
						label: __( 'Show the heading and text', 'xdj' ),
						checked: !! a.showText,
						onChange: function ( v ) {
							set( { showText: v } );
						},
						__nextHasNoMarginBottom: true,
					} )
				),
				el(
					'section',
					blockProps,
					props.isSelected ? el( 'span', { className: 'xdj-shared-badge' }, __( 'Shared – edit in Settings', 'xdj' ) ) : null,
					a.showImage && band.image
						? el( 'figure', { className: 'wp-block-image size-full xdj-parallax-bg', 'aria-hidden': 'true' }, el( 'img', { src: band.image, alt: '' } ) )
						: null,
					el(
						'div',
						{ className: 'wp-block-group xdj-wrap' },
						showText
							? el(
								'div',
								{ className: 'wp-block-group' },
								band.heading ? el( 'h2', { className: 'wp-block-heading' }, band.heading ) : null,
								band.text ? el( 'p', { dangerouslySetInnerHTML: { __html: band.text } } ) : null
							)
							: null,
						el( X.FormPreview, { block: 'xdj/newsletter-form' } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
