/**
 * Block xdj/destination-regions – server preview only (not in the inserter; the Destinations section shows it).
 */
( function ( wp, X ) {
	'use strict';

	wp.blocks.registerBlockType( 'xdj/destination-regions', {
		edit: function () {
			return X.el( 'div', wp.blockEditor.useBlockProps(), X.el( X.FormPreview, { block: 'xdj/destination-regions' } ) );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
