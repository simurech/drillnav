/**
 * DrillNav – Gutenberg Block Editor script.
 *
 * Written with wp.element.createElement (no JSX, no build step required).
 * Runs in the block editor only. The frontend rendering is done server-side
 * via the PHP render_callback; this file only provides the editor UI.
 *
 * @package DrillNav
 */

( function () {
	'use strict';

	const { registerBlockType }                = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { applyFilters }               = wp.hooks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const ServerSideRender                     = wp.serverSideRender;
	const {
		PanelBody,
		PanelRow,
		ToggleControl,
		RangeControl,
		TextControl,
		SelectControl,
		Spinner,
	} = wp.components;
	const { __ } = wp.i18n;

	const upgradeUrl = ( typeof drillnavBlock !== 'undefined' && drillnavBlock.upgradeUrl ) ? drillnavBlock.upgradeUrl : '#';

	/* ------------------------------------------------------------------
	 * Block definition
	 * ----------------------------------------------------------------- */
	registerBlockType( 'drillnav/contextual-nav', {

		/**
		 * Editor component.
		 */
		edit: function ( { attributes, setAttributes } ) {
			const {
				layout,
				depth,
				showHome,
				homeLabel,
				showBackButton,
				animation,
				colorScheme,
				mobileToggle,
				postType,
				maxWidth,
				multipleBackButtons,
				stylePreset,
				title,
				rootId,
				excludeIds,
			} = attributes;

			// Section mode select: undefined = global setting, 0 = whole
			// hierarchy, -1 = current top-level section, >0 = specific page.
			let rootMode = 'global';
			if ( 0 === rootId ) {
				rootMode = 'all';
			} else if ( -1 === rootId ) {
				rootMode = 'auto';
			} else if ( typeof rootId === 'number' && rootId > 0 ) {
				rootMode = 'page';
			}

			const blockProps = useBlockProps( {
				className: 'drillnav-editor-preview',
			} );

			const inspectorPanel = el(
				InspectorControls,
				null,

				/* --- General --- */
				el( PanelBody,
					{
						title:       __( 'General', 'drillnav-drilldown-navigation' ),
						initialOpen: true,
					},
					el( PanelRow, null,
						el( ToggleControl, {
							label:    __( 'Show home link', 'drillnav-drilldown-navigation' ),
							help:     __( 'Adds a link to the site home as the first back-navigation step.', 'drillnav-drilldown-navigation' ),
							checked:  showHome,
							onChange: ( val ) => setAttributes( { showHome: val } ),
						} )
					),
					showHome && el( PanelRow, null,
						el( TextControl, {
							label:    __( 'Home label', 'drillnav-drilldown-navigation' ),
							help:     __( 'Leave empty to use the site name.', 'drillnav-drilldown-navigation' ),
							value:    homeLabel,
							onChange: ( val ) => setAttributes( { homeLabel: val } ),
						} )
					),
					el( PanelRow, null,
						el( RangeControl, {
							label:    __( 'Max depth (0 = unlimited)', 'drillnav-drilldown-navigation' ),
							value:    depth,
							min:      0,
							max:      10,
							onChange: ( val ) => setAttributes( { depth: val } ),
						} )
					),
					el( PanelRow, null,
						el( TextControl, {
							label:    __( 'Heading', 'drillnav-drilldown-navigation' ),
							help:     __( 'Optional heading above the navigation. Leave empty to use the global setting.', 'drillnav-drilldown-navigation' ),
							value:    title,
							onChange: ( val ) => setAttributes( { title: val } ),
						} )
					),
					el( PanelRow, null,
						el( SelectControl, {
							label:    __( 'Start from', 'drillnav-drilldown-navigation' ),
							value:    rootMode,
							options:  [
								{ label: __( 'Global setting', 'drillnav-drilldown-navigation' ), value: 'global' },
								{ label: __( 'Whole page hierarchy', 'drillnav-drilldown-navigation' ), value: 'all' },
								{ label: __( 'Current top-level section', 'drillnav-drilldown-navigation' ), value: 'auto' },
								{ label: __( 'Specific page', 'drillnav-drilldown-navigation' ), value: 'page' },
							],
							onChange: ( val ) => {
								const map = { global: undefined, all: 0, auto: -1, page: 1 };
								setAttributes( { rootId: map[ val ] } );
							},
						} )
					),
					'page' === rootMode && el( PanelRow, null,
						el( TextControl, {
							label:    __( 'Start page ID', 'drillnav-drilldown-navigation' ),
							help:     __( 'Only the sub-pages of this page are shown.', 'drillnav-drilldown-navigation' ),
							type:     'number',
							min:      1,
							value:    rootId,
							onChange: ( val ) => setAttributes( { rootId: Math.max( 1, parseInt( val, 10 ) || 1 ) } ),
						} )
					),
					el( PanelRow, null,
						el( TextControl, {
							label:    __( 'Hide pages (IDs)', 'drillnav-drilldown-navigation' ),
							help:     __( 'Comma-separated page IDs, incl. their sub-pages. Replaces the global list; leave empty to use it.', 'drillnav-drilldown-navigation' ),
							value:    excludeIds,
							onChange: ( val ) => setAttributes( { excludeIds: val } ),
						} )
					),
				),

				/* --- Layout --- */
				el( PanelBody,
					{
						title:       __( 'Layout', 'drillnav-drilldown-navigation' ),
						initialOpen: true,
					},
					el( PanelRow, null,
						el( SelectControl, {
							label:    __( 'Display layout', 'drillnav-drilldown-navigation' ),
							value:    layout,
							options:  applyFilters( 'drillnav.blockLayoutOptions', [
								{ label: __( 'List (default)', 'drillnav-drilldown-navigation' ), value: 'list'       },
								{ label: __( 'Horizontal', 'drillnav-drilldown-navigation' ),      value: 'horizontal' },
							] ),
							onChange: ( val ) => setAttributes( { layout: val } ),
						} )
					)
				),

				/* --- Style preset --- */
				el( PanelBody,
					{
						title:       __( 'Style preset', 'drillnav-drilldown-navigation' ),
						initialOpen: false,
					},
					el( PanelRow, null,
						el( SelectControl, {
							label:    __( 'Preset', 'drillnav-drilldown-navigation' ),
							value:    stylePreset,
							options:  applyFilters( 'drillnav.blockPresetOptions', [
								{ label: __( 'Default', 'drillnav-drilldown-navigation' ),       value: 'default'     },
								{ label: __( 'Compact', 'drillnav-drilldown-navigation' ),       value: 'compact'     },
								{ label: __( 'Comfortable', 'drillnav-drilldown-navigation' ),   value: 'comfortable' },
							] ),
							onChange: ( val ) => setAttributes( { stylePreset: val } ),
						} )
					)
				),

				/* --- Display --- */
				el( PanelBody,
					{
						title:       __( 'Display', 'drillnav-drilldown-navigation' ),
						initialOpen: false,
					},
					el( PanelRow, null,
						el( ToggleControl, {
							label:    __( 'Show back button', 'drillnav-drilldown-navigation' ),
							checked:  showBackButton,
							onChange: ( val ) => setAttributes( { showBackButton: val } ),
						} )
					),
					showBackButton && el( PanelRow, null,
						el( ToggleControl, {
							label:    __( 'Multiple back buttons', 'drillnav-drilldown-navigation' ),
							help:     __( 'Shows one back button per drilled level (oldest first). Click any to jump directly to that level.', 'drillnav-drilldown-navigation' ),
							checked:  multipleBackButtons,
							onChange: ( val ) => setAttributes( { multipleBackButtons: val } ),
						} )
					),
					el( PanelRow, null,
						el( SelectControl, {
							label:    __( 'Animation', 'drillnav-drilldown-navigation' ),
							value:    animation,
							options:  [
								{ label: __( 'Slide (default)', 'drillnav-drilldown-navigation' ), value: 'slide' },
								{ label: __( 'Fade', 'drillnav-drilldown-navigation' ),            value: 'fade'  },
								{ label: __( 'None', 'drillnav-drilldown-navigation' ),            value: 'none'  },
							],
							onChange: ( val ) => setAttributes( { animation: val } ),
						} )
					),
					el( PanelRow, null,
						el( SelectControl, {
							label:    __( 'Colour scheme', 'drillnav-drilldown-navigation' ),
							value:    colorScheme,
							options:  [
								{ label: __( 'Default (inherits from theme)', 'drillnav-drilldown-navigation' ), value: 'default' },
								{ label: __( 'Auto (follows OS preference)', 'drillnav-drilldown-navigation' ),  value: 'auto'    },
								{ label: __( 'Light', 'drillnav-drilldown-navigation' ),                        value: 'light'   },
								{ label: __( 'Dark', 'drillnav-drilldown-navigation' ),                        value: 'dark'    },
							],
							onChange: ( val ) => setAttributes( { colorScheme: val } ),
						} )
					),
					el( PanelRow, null,
						el( TextControl, {
							label:       __( 'Max width', 'drillnav-drilldown-navigation' ),
							help:        __( 'e.g. 300px or 60%. Leave empty for full width.', 'drillnav-drilldown-navigation' ),
							value:       maxWidth,
							onChange:    ( val ) => setAttributes( { maxWidth: val } ),
							placeholder: '',
						} )
					),
				),

				/* --- Mobile --- */
				el( PanelBody,
					{
						title:       __( 'Mobile', 'drillnav-drilldown-navigation' ),
						initialOpen: false,
					},
					el( PanelRow, null,
						el( ToggleControl, {
							label:    __( 'Mobile hamburger toggle', 'drillnav-drilldown-navigation' ),
							help:     __( 'On mobile (≤768 px) the navigation is hidden behind a hamburger icon and slides in as a side drawer.', 'drillnav-drilldown-navigation' ),
							checked:  mobileToggle,
							onChange: ( val ) => setAttributes( { mobileToggle: val } ),
						} )
					),
				),

				/* --- Pro panels (DrillNav Pro adds its own controls here) --- */
				applyFilters( 'drillnav.blockInspectorPanels', [
					el( PanelBody,
						{
							key:         'drillnav-pro-info',
							title:       __( 'More options', 'drillnav-drilldown-navigation' ),
							initialOpen: false,
						},
						el( 'p', { style: { margin: 0 } },
							__( 'Accordion layout, cards preset, search filter, granular styling, WordPress menus and WooCommerce categories as navigation source are available in ', 'drillnav-drilldown-navigation' ),
							el( 'a', { href: upgradeUrl, target: '_blank', rel: 'noopener noreferrer' }, __( 'DrillNav Pro', 'drillnav-drilldown-navigation' ) ),
							'.'
						)
					),
				], { attributes, setAttributes } ),
			);

			// Server-side render preview.
			const preview = el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block:      'drillnav/contextual-nav',
					attributes: attributes,
					EmptyResponsePlaceholder: () => el(
						'div',
						{ className: 'drillnav-editor-empty' },
						__( 'DrillNav: No pages to show at this level. Add child pages or visit a page that belongs to a hierarchy.', 'drillnav-drilldown-navigation' )
					),
					LoadingResponsePlaceholder: () => el(
						'div',
						{ className: 'drillnav-editor-loading' },
						el( Spinner )
					),
				} )
			);

			return el( Fragment, null, inspectorPanel, preview );
		},

		/**
		 * The block is fully server-side rendered; save returns null.
		 */
		save: function () {
			return null;
		},
	} );

	/* ------------------------------------------------------------------
	 * Block Variations
	 * ----------------------------------------------------------------- */
	const { registerBlockVariation } = wp.blocks;

	const variations = [
		{
			name:        'drillnav-horizontal',
			title:       __( 'DrillNav – Horizontal Navigation', 'drillnav-drilldown-navigation' ),
			description: __( 'Navigation items arranged in a horizontal row.', 'drillnav-drilldown-navigation' ),
			icon:        'align-wide',
			attributes:  { layout: 'horizontal' },
			scope:       [ 'inserter', 'transform' ],
			isDefault:   false,
		},
		{
			name:        'drillnav-compact',
			title:       __( 'DrillNav – Compact List', 'drillnav-drilldown-navigation' ),
			description: __( 'Smaller font and reduced padding for tight sidebar use.', 'drillnav-drilldown-navigation' ),
			icon:        'list-view',
			attributes:  { stylePreset: 'compact' },
			scope:       [ 'inserter', 'transform' ],
			isDefault:   false,
		},
		{
			name:        'drillnav-dark',
			title:       __( 'DrillNav – Dark Navigation', 'drillnav-drilldown-navigation' ),
			description: __( 'Dark colour scheme – works on any background.', 'drillnav-drilldown-navigation' ),
			icon:        'admin-appearance',
			attributes:  { colorScheme: 'dark' },
			scope:       [ 'inserter', 'transform' ],
			isDefault:   false,
		},
	];

	variations.forEach( function ( v ) {
		registerBlockVariation( 'drillnav/contextual-nav', v );
	} );

} )();
