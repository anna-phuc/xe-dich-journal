/**
 * Xê Dịch Journal – inline format "Value from Site settings" for the block editor (xdj-core, includes/setting-tokens.php).
 *
 * Toolbar button (database icon) in paragraphs, headings and list items: inserts a value of Settings › Xê Dịch Journal
 * (reply times…) as <span class="xdj-token" data-xdj-token="contact_reply">within a week</span>. The canvas shows the
 * current value; on the site the token always prints the current value from Settings.
 * With the caret in a token, a small popover explains where the value comes from and links to Settings.
 * No build step: plain wp.* globals.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.richText || ! wp.blockEditor || ! wp.components || ! wp.element || ! wp.i18n ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var c = wp.components;
	var data = window.xdjSettingTokens || {};
	var tokens = data.tokens || [];
	var name = 'xdj/setting-token';

	var settings = {
		title: __( 'Value from Site settings', 'xdj' ),
		tagName: 'span',
		className: 'xdj-token',
		attributes: { token: 'data-xdj-token' },
	};

	function find( key ) {
		for ( var i = 0; i < tokens.length; i++ ) {
			if ( tokens[ i ].key === key ) {
				return tokens[ i ];
			}
		}
		return null;
	}

	function insertToken( props, token ) {
		var text = token.text || token.label;
		var piece = wp.richText.applyFormat(
			wp.richText.create( { text: text } ),
			{ type: name, attributes: { token: token.key } },
			0,
			text.length
		);
		props.onChange( wp.richText.insert( props.value, piece ) );
	}

	function TokenPopover( props ) {
		var anchor = wp.richText.useAnchor( {
			editableContentElement: props.contentRef ? props.contentRef.current : null,
			settings: Object.assign( { name: name }, settings ),
		} );
		var key = props.activeAttributes ? props.activeAttributes.token : '';
		var token = find( key );

		return el(
			c.Popover,
			{
				anchor: anchor,
				placement: 'bottom-start',
				focusOnMount: false,
				className: 'xdj-token-popover',
			},
			el(
				'div',
				{ style: { padding: '8px 12px', width: '260px', boxSizing: 'border-box' } },
				el( 'strong', null, token ? token.label : __( 'Value from Site settings', 'xdj' ) ),
				el( 'p', { style: { margin: '4px 0 0' } }, __( 'Updates automatically from Site settings', 'xdj' ) ),
				data.settingsUrl
					? el(
						'p',
						{ style: { margin: '4px 0 0' } },
						el( c.ExternalLink, { href: data.settingsUrl }, __( 'Change it in Settings › Xê Dịch Journal', 'xdj' ) )
					)
					: null
			)
		);
	}

	function Edit( props ) {
		return el(
			Fragment,
			null,
			el(
				wp.blockEditor.BlockControls,
				{ group: 'other' },
				el(
					c.ToolbarGroup,
					null,
					el( c.ToolbarDropdownMenu, {
						icon: 'database',
						label: __( 'Insert value from Site settings', 'xdj' ),
						controls: tokens.map( function ( token ) {
							return {
								title: token.label + ': ' + ( token.text || '–' ),
								onClick: function () {
									insertToken( props, token );
								},
							};
						} ),
					} )
				)
			),
			props.isActive ? el( TokenPopover, props ) : null
		);
	}

	if ( ! tokens.length ) {
		return;
	}

	wp.richText.registerFormatType( name, Object.assign( {}, settings, { edit: Edit } ) );
} )( window.wp );
