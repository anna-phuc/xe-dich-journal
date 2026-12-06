/**
 * Block xdj/story-grid – server preview only (not in the inserter; the Latest stories section shows it).
 */
( function ( wp, X ) {
	'use strict';

	wp.blocks.registerBlockType( 'xdj/story-grid', {
		edit: function ( props ) {
			return X.el( 'div', wp.blockEditor.useBlockProps(), X.el( X.FormPreview, { block: 'xdj/story-grid', attributes: props.attributes } ) );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
