/**
 * Settings → Xê Dịch Journal: choose / remove the Subscribe band photo with the Media Library (no build step).
 */
( function ( $ ) {
	'use strict';
	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( s ) {
		return s;
	};

	$( document ).on( 'click', '.xdj-media-pick', function ( event ) {
		event.preventDefault();
		var target = $( this ).data( 'for' );
		var frame = window.wp.media( {
			title: __( 'Choose the background photo', 'xdj' ),
			button: { text: __( 'Use this photo', 'xdj' ) },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var size = image.sizes && image.sizes.medium ? image.sizes.medium : image;
			$( '#' + target ).val( image.id );
			var img = $( '<img>' ).attr( { src: size.url, alt: '' } ).css( { maxWidth: '300px', height: 'auto', display: 'block', marginBottom: '8px' } );
			$( '.xdj-media-preview[data-for="' + target + '"]' ).empty().append( img );
			$( '.xdj-media-clear[data-for="' + target + '"]' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.xdj-media-clear', function ( event ) {
		event.preventDefault();
		var target = $( this ).data( 'for' );
		$( '#' + target ).val( '0' );
		$( '.xdj-media-preview[data-for="' + target + '"]' ).empty();
		$( this ).prop( 'hidden', true );
	} );
}( jQuery ) );
