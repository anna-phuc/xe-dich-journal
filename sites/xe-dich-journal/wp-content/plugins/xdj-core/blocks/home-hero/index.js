/**
 * Block xdj/home-hero – editor. Same DOM as xdj_child_home_hero() (theme): label and button text are edited on the
 * canvas, the photo is replaced by clicking it (or from the toolbar). Title, excerpt and date belong to the
 * featured story and are edited in that story.
 */
( function ( wp, X ) {
	'use strict';

	var el = X.el;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var Fragment = wp.element.Fragment;

	wp.blocks.registerBlockType( 'xdj/home-hero', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var hero = X.data.hero;
			var media = wp.data.useSelect(
				function ( select ) {
					return a.imageId ? select( 'core' ).getMedia( a.imageId ) : null;
				},
				[ a.imageId ]
			);
			var blockProps = be.useBlockProps( { className: 'xdj-wrap' } );
			var pick = function ( m ) {
				set( { imageId: m && m.id ? m.id : 0 } );
			};

			if ( ! hero ) {
				return el(
					'div',
					blockProps,
					el( c.Placeholder, { icon: 'cover-image', label: __( 'Home hero', 'xdj' ), instructions: __( 'Publish a story and mark it "Stick to the top of the blog" – it becomes the featured story shown here.', 'xdj' ) } )
				);
			}

			var imageUrl = media && media.source_url ? media.source_url : hero.image;

			var image = el(
				be.MediaUploadCheck,
				{ fallback: imageUrl ? el( 'span', { className: 'xdj-featured__thumb' }, el( 'img', { src: imageUrl, alt: '' } ) ) : null },
				el( be.MediaUpload, {
					onSelect: pick,
					allowedTypes: [ 'image' ],
					value: a.imageId || undefined,
					render: function ( upload ) {
						return imageUrl
							? el(
								'a',
								{
									className: 'xdj-featured__thumb',
									href: '#',
									role: 'button',
									'aria-label': __( 'Replace the hero photo', 'xdj' ),
									onClick: function ( event ) {
										event.preventDefault();
										upload.open();
									},
								},
								el( 'img', { src: imageUrl, alt: '' } )
							)
							: el( be.MediaPlaceholder, {
								icon: 'format-image',
								labels: { title: __( 'Hero photo', 'xdj' ), instructions: __( 'The featured story has no image. Choose one for the hero.', 'xdj' ) },
								onSelect: pick,
								accept: 'image/*',
								allowedTypes: [ 'image' ],
							} );
					},
				} )
			);

			return el(
				Fragment,
				null,
				el(
					be.BlockControls,
					{ group: 'other' },
					el( be.MediaReplaceFlow, {
						mediaId: a.imageId || undefined,
						mediaURL: imageUrl,
						allowedTypes: [ 'image' ],
						accept: 'image/*',
						name: __( 'Replace photo', 'xdj' ),
						onSelect: pick,
						onReset: a.imageId ? function () {
							set( { imageId: 0 } );
						} : undefined,
					} )
				),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Featured story', 'xdj' ), initialOpen: true },
						el( 'p', null, __( 'The hero shows the newest sticky story (Posts › Quick Edit › "Make this post sticky"). Its title, excerpt and date are edited in that story.', 'xdj' ) ),
						hero.editUrl ? el( c.Button, { variant: 'secondary', href: hero.editUrl, target: '_blank', rel: 'noopener' }, __( 'Edit the featured story', 'xdj' ) ) : null
					),
					el(
						c.PanelBody,
						{ title: __( 'Photo', 'xdj' ), initialOpen: true },
						el( 'p', null, a.imageId ? __( 'A photo chosen for the hero replaces the story image.', 'xdj' ) : __( 'The hero uses the featured image of the story. Click the photo to choose another one.', 'xdj' ) ),
						a.imageId ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () {
							set( { imageId: 0 } );
						} }, __( 'Use the story image again', 'xdj' ) ) : null,
						el( c.ToggleControl, {
							label: __( 'Load the photo first', 'xdj' ),
							help: __( 'Recommended: the photo is the largest element at the top of the page (fetchpriority="high", never lazy).', 'xdj' ),
							checked: !! a.priority,
							onChange: function ( v ) {
								set( { priority: v } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'section',
						{ className: 'xdj-featured' },
						el(
							'div',
							null,
							el(
								'a',
								{ className: 'xdj-eyebrow', href: '#', onClick: X.noFollow },
								el( be.RichText, {
									tagName: 'span',
									value: a.label,
									allowedFormats: [],
									withoutInteractiveFormatting: true,
									placeholder: __( 'Label, e.g. Featured', 'xdj' ),
									'aria-label': __( 'Label before the category', 'xdj' ),
									onChange: function ( v ) {
										set( { label: v } );
									},
								} ),
								hero.category ? ( a.label ? ' · ' : '' ) + hero.category : ''
							),
							el( 'h1', null, el( 'a', { href: '#', onClick: X.noFollow }, hero.title ) ),
							hero.excerpt ? el( 'p', { className: 'xdj-lede' }, hero.excerpt ) : null,
							el(
								'div',
								{ className: 'xdj-meta' },
								el( 'span', null, hero.byline ),
								el( 'span', null, X.icon( 'calendar' ), el( 'time', null, hero.date ) ),
								hero.readingTime ? el( 'span', null, X.icon( 'clock' ), hero.readingTime ) : null
							),
							el(
								'a',
								{ className: 'xdj-btn', href: '#', onClick: X.noFollow },
								el( be.RichText, {
									tagName: 'span',
									value: a.buttonText,
									allowedFormats: [],
									withoutInteractiveFormatting: true,
									placeholder: __( 'Button text…', 'xdj' ),
									'aria-label': __( 'Button text', 'xdj' ),
									onChange: function ( v ) {
										set( { buttonText: v } );
									},
								} ),
								X.icon( 'arrow-right' )
							)
						),
						image
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp, window.xdjBlocks ) );
