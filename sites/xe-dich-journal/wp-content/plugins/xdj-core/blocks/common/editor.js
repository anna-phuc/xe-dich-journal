/**
 * Xê Dịch Journal blocks – helpers shared by the block editor scripts (no build step, plain wp.element).
 *
 * window.xdjBlocks: data (texts of the shared sections, featured story, destinations, settings URLs – printed by
 * includes/blocks.php), icon(), noFollow(), SharedPanel, LinkToolbar, FormPreview, DestinationSelect, fill().
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var data = window.xdjBlocksData || {};

	// Same drawings as the theme sprite (inc/template-tags.php); the editor canvas has no sprite.
	var ICONS = {
		'arrow-right': [ [ 'path', { d: 'M4 12h16M14 6l6 6-6 6' } ] ],
		calendar: [ [ 'rect', { x: 4, y: 5, width: 16, height: 15, rx: 2 } ], [ 'path', { d: 'M4 10h16M8 3v4M16 3v4' } ] ],
		clock: [ [ 'circle', { cx: 12, cy: 12, r: 9 } ], [ 'path', { d: 'M12 7v5l3 2' } ] ],
	};

	/**
	 * Decorative icon with the theme class.
	 *
	 * @param {string} name Icon name.
	 * @return {Object} Element.
	 */
	function icon( name ) {
		return el.apply(
			null,
			[ 'svg', { className: 'xdj-icon', viewBox: '0 0 24 24', 'aria-hidden': 'true', focusable: 'false' } ].concat(
				( ICONS[ name ] || [] ).map( function ( part, i ) {
					return el( part[ 0 ], Object.assign( { key: i }, part[ 1 ] ) );
				} )
			)
		);
	}

	/** Links on the canvas look real but never navigate away from the editor. */
	function noFollow( event ) {
		event.preventDefault();
	}

	/**
	 * Escape text for HTML.
	 *
	 * @param {string} text Text.
	 * @return {string} HTML.
	 */
	function escapeHtml( text ) {
		return String( text ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}

	/**
	 * Replace {destination} and {reply_time} like the PHP render does.
	 *
	 * @param {string}  text        Text (plain, or HTML when isHtml).
	 * @param {string}  destination Destination name.
	 * @param {boolean} isHtml      The text is HTML: the inserted values are escaped.
	 * @return {string} Text.
	 */
	function fill( text, destination, isHtml ) {
		var dest = destination || __( 'this destination', 'xdj' );
		var reply = ( data.plan && data.plan.reply ) || '';
		return String( text || '' )
			.split( '{destination}' ).join( isHtml ? escapeHtml( dest ) : dest )
			.split( '{reply_time}' ).join( isHtml ? escapeHtml( reply ) : reply );
	}

	/**
	 * Sidebar of a section shared by the whole site: where to edit its texts, plus optional toggles.
	 *
	 * @param {Object} props { url, children }.
	 * @return {Object} Element.
	 */
	function SharedPanel( props ) {
		return el(
			be.InspectorControls,
			null,
			el(
				c.PanelBody,
				{ title: __( 'Shared content', 'xdj' ), initialOpen: true },
				el( 'p', null, __( 'The texts of this block are shared by the whole site (one source). Edit them in Settings › Xê Dịch Journal; every page that shows this block changes at once.', 'xdj' ) ),
				data.canManage
					? el( c.Button, { variant: 'secondary', href: props.url || data.settingsUrl, target: '_blank', rel: 'noopener' }, __( 'Open Settings › Xê Dịch Journal', 'xdj' ) )
					: el( 'p', null, __( 'Ask an administrator to change them.', 'xdj' ) )
			),
			props.children ? el( c.PanelBody, { title: __( 'Display', 'xdj' ), initialOpen: true }, props.children ) : null
		);
	}

	/**
	 * Toolbar button that opens a link field (LinkControl like the core Button block).
	 *
	 * @param {Object} props { url, fallback, fallbackLabel, onChange }.
	 * @return {Object} Element.
	 */
	function LinkToolbar( props ) {
		var LinkControl = be.LinkControl || be.__experimentalLinkControl;
		return el(
			be.BlockControls,
			{ group: 'block' },
			el(
				c.ToolbarGroup,
				null,
				el( c.Dropdown, {
					popoverProps: { placement: 'bottom-start' },
					renderToggle: function ( toggle ) {
						return el( c.ToolbarButton, {
							icon: 'admin-links',
							label: __( 'Edit link', 'xdj' ),
							onClick: toggle.onToggle,
							isPressed: toggle.isOpen,
							'aria-expanded': toggle.isOpen,
						} );
					},
					renderContent: function () {
						return el(
							'div',
							{ className: 'xdj-link-popover' },
							LinkControl
								? el( LinkControl, {
									value: { url: props.url || props.fallback },
									settings: [],
									onChange: function ( value ) {
										props.onChange( value && value.url ? value.url : '' );
									},
								} )
								: el( be.URLInput, { value: props.url, onChange: props.onChange } ),
							el( 'p', { className: 'xdj-link-popover__hint' }, props.fallbackLabel ),
							props.url
								? el( c.Button, { variant: 'link', onClick: function () {
									props.onChange( '' );
								} }, __( 'Use the default link', 'xdj' ) )
								: null
						);
					},
				} )
			)
		);
	}

	/**
	 * Server-rendered preview of a form or listing (not clickable on the canvas).
	 *
	 * @param {Object} props { block, attributes }.
	 * @return {Object} Element.
	 */
	function FormPreview( props ) {
		return el(
			c.Disabled,
			null,
			el( wp.serverSideRender, { block: props.block, attributes: props.attributes || {}, httpMethod: 'GET' } )
		);
	}

	/**
	 * Destination select for the quote blocks.
	 *
	 * @param {Object} props { value, onChange }.
	 * @return {Object} Element.
	 */
	function DestinationSelect( props ) {
		var options = [ { value: '0', label: __( 'Automatic (this destination, or the one linked to this story)', 'xdj' ) } ].concat(
			( data.destinations || [] ).map( function ( d ) {
				return { value: String( d.id ), label: d.title };
			} )
		);
		return el( c.SelectControl, {
			label: __( 'Destination of the quote form', 'xdj' ),
			value: String( props.value || 0 ),
			options: options,
			onChange: function ( v ) {
				props.onChange( parseInt( v, 10 ) || 0 );
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	/**
	 * Destination name for the canvas preview.
	 *
	 * @param {number} id Destination ID (0 = automatic).
	 * @return {string} Name or ''.
	 */
	function destinationName( id ) {
		var postType = wp.data.select( 'core/editor' ) ? wp.data.select( 'core/editor' ).getCurrentPostType() : '';
		var current = postType === 'destination' ? wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) : '';
		var found = ( data.destinations || [] ).filter( function ( d ) {
			return d.id === id;
		} )[ 0 ];
		return found ? found.title : current;
	}

	window.xdjBlocks = {
		data: data,
		el: el,
		icon: icon,
		noFollow: noFollow,
		fill: fill,
		SharedPanel: SharedPanel,
		LinkToolbar: LinkToolbar,
		FormPreview: FormPreview,
		DestinationSelect: DestinationSelect,
		destinationName: destinationName,
	};
}( window.wp ) );
