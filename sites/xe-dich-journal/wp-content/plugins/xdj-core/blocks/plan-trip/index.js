/**
 * Block xdj/plan-trip – editor. Shared section: intro and steps from Settings › Xê Dịch Journal (same DOM as the
 * site), the quote form as a server preview; the sidebar has the destination of the form and the display toggles.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var Fragment = wp.element.Fragment;

	wp.blocks.registerBlockType( 'xdj/plan-trip', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var plan = X.data.plan || {};
			var name = X.destinationName( a.destination );
			var fill = function ( text ) {
				return X.fill( text, name );
			};
			var blockProps = be.useBlockProps( { className: 'wp-block-group xdj-section xdj-quote' } );
			var steps = a.showSteps ? ( plan.steps || [] ) : [];

			return el(
				Fragment,
				null,
				el(
					be.BlockControls,
					{ group: 'other' },
					X.data.canManage ? el( c.ToolbarButton, { icon: 'admin-generic', label: __( 'Edit the shared texts in Settings', 'xdj' ), href: X.data.planUrl, target: '_blank' } ) : null
				),
				el(
					X.SharedPanel,
					{ url: X.data.planUrl },
					el( X.DestinationSelect, {
						value: a.destination,
						onChange: function ( v ) {
							set( { destination: v } );
						},
					} ),
					el( c.ToggleControl, {
						label: __( 'Show the steps', 'xdj' ),
						checked: !! a.showSteps,
						onChange: function ( v ) {
							set( { showSteps: v } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( c.ToggleControl, {
						label: __( 'Show the small print', 'xdj' ),
						checked: !! a.showHint,
						onChange: function ( v ) {
							set( { showHint: v } );
						},
						__nextHasNoMarginBottom: true,
					} )
				),
				el(
					'section',
					blockProps,
					props.isSelected ? el( 'span', { className: 'xdj-shared-badge' }, __( 'Shared – edit in Settings', 'xdj' ) ) : null,
					el(
						'div',
						{ className: 'wp-block-group xdj-wrap xdj-quote__grid' },
						el(
							'div',
							{ className: 'wp-block-group xdj-quote__intro' },
							plan.eyebrow ? el( 'p', { className: 'xdj-eyebrow' }, fill( plan.eyebrow ) ) : null,
							plan.heading ? el( 'h2', { className: 'wp-block-heading' }, fill( plan.heading ) ) : null,
							plan.text ? el( 'p', { dangerouslySetInnerHTML: { __html: X.fill( plan.text, name, true ) } } ) : null,
							steps.length
								? el(
									'ol',
									{ className: 'wp-block-list xdj-quote__steps' },
									steps.map( function ( step, i ) {
										return el( 'li', { key: i }, fill( step ) );
									} )
								)
								: null,
							a.showHint && plan.hint ? el( 'p', { className: 'xdj-hint' }, fill( plan.hint ) ) : null
						),
						el( X.FormPreview, { block: 'xdj/quote-form', attributes: { destination: a.destination } } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
