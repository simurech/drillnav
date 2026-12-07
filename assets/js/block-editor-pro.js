/**
 * DrillNav Pro – block editor controls.
 *
 * Adds the Pro options to the DrillNav block via wp.hooks filters that the
 * core block editor script applies: accordion layout, cards preset, search
 * filter, granular styling, navigation source and WooCommerce info.
 *
 * Written with wp.element.createElement (no JSX, no build step required).
 *
 * @package DrillNav
 */

( function () {
	'use strict';

	const { addFilter }                                        = wp.hooks;
	const { createElement: el, Fragment, useState, useEffect } = wp.element;
	const { PanelBody, PanelRow, ToggleControl, TextControl, SelectControl } = wp.components;
	const { registerBlockVariation }                           = wp.blocks;
	const { __ }                                               = wp.i18n;

	addFilter( 'drillnav.blockLayoutOptions', 'drillnav/pro', ( options ) => options.concat( [
		{ label: __( 'Accordion', 'drillnav-drilldown-navigation' ), value: 'accordion' },
	] ) );

	addFilter( 'drillnav.blockPresetOptions', 'drillnav/pro', ( options ) => options.concat( [
		{ label: __( 'Cards', 'drillnav-drilldown-navigation' ), value: 'cards' },
	] ) );

	function ProPanels( { attributes, setAttributes } ) {
		const {
			layout,
			accordionLazy,
			searchFilter,
			customFontSize,
			customPaddingY,
			customPaddingX,
			customBorderRadius,
			customTransitionSpeed,
			customColorLink,
			customColorCurrentBg,
			customColorHover,
			customColorArrow,
			menuId,
			ajaxContent,
			contentSelector,
		} = attributes;

		// WP nav menus for the navigation source selector.
		const [ menus, setMenus ] = useState( [] );
		useEffect( () => {
			wp.apiFetch( { path: '/wp/v2/menus?per_page=100' } )
				.then( ( data ) => {
					if ( Array.isArray( data ) ) {
						setMenus( data );
					}
				} )
				.catch( () => {} );
		}, [] );

		const text = ( label, key, value, placeholder ) => el( PanelRow, null,
			el( TextControl, {
				label:       label,
				value:       value,
				onChange:    ( val ) => setAttributes( { [ key ]: val } ),
				placeholder: placeholder,
			} )
		);

		return el( Fragment, null,

			/* --- Behaviour --- */
			el( PanelBody, { title: __( 'Behaviour', 'drillnav-drilldown-navigation' ), initialOpen: false },
				layout === 'accordion' && el( PanelRow, null,
					el( ToggleControl, {
						label:    __( 'Lazy-load levels', 'drillnav-drilldown-navigation' ),
						help:     __( 'Load child levels on demand instead of server-side rendering the full tree.', 'drillnav-drilldown-navigation' ),
						checked:  !! accordionLazy,
						onChange: ( val ) => setAttributes( { accordionLazy: val } ),
					} )
				),
				el( PanelRow, null,
					el( ToggleControl, {
						label:    __( 'Search / Filter', 'drillnav-drilldown-navigation' ),
						help:     __( 'Show a live text filter above the navigation items (List and Horizontal layouts only).', 'drillnav-drilldown-navigation' ),
						checked:  !! searchFilter,
						onChange: ( val ) => setAttributes( { searchFilter: val } ),
					} )
				)
			),

			/* --- Customize --- */
			el( PanelBody, { title: __( 'Customize', 'drillnav-drilldown-navigation' ), initialOpen: false },
				text( __( 'Font size', 'drillnav-drilldown-navigation' ), 'customFontSize', customFontSize, '1rem' ),
				text( __( 'Padding top/bottom', 'drillnav-drilldown-navigation' ), 'customPaddingY', customPaddingY, '0.5rem' ),
				text( __( 'Padding left/right', 'drillnav-drilldown-navigation' ), 'customPaddingX', customPaddingX, '0.75rem' ),
				text( __( 'Border radius', 'drillnav-drilldown-navigation' ), 'customBorderRadius', customBorderRadius, '4px' ),
				text( __( 'Transition speed', 'drillnav-drilldown-navigation' ), 'customTransitionSpeed', customTransitionSpeed, '200ms' ),
				text( __( 'Link colour', 'drillnav-drilldown-navigation' ), 'customColorLink', customColorLink, 'inherit' ),
				text( __( 'Current item background', 'drillnav-drilldown-navigation' ), 'customColorCurrentBg', customColorCurrentBg, 'rgba(0,0,0,0.06)' ),
				text( __( 'Hover background', 'drillnav-drilldown-navigation' ), 'customColorHover', customColorHover, 'rgba(0,0,0,0.08)' ),
				text( __( 'Arrow colour', 'drillnav-drilldown-navigation' ), 'customColorArrow', customColorArrow, 'rgba(0,0,0,0.4)' )
			),

			/* --- Navigation source --- */
			el( PanelBody, { title: __( 'Navigation Source', 'drillnav-drilldown-navigation' ), initialOpen: false },
				el( PanelRow, null,
					el( SelectControl, {
						label:    __( 'Use WP menu as source', 'drillnav-drilldown-navigation' ),
						help:     __( 'Replace the page hierarchy with a WordPress nav menu. Hybrid: WooCommerce product-category items gain sub-categories automatically.', 'drillnav-drilldown-navigation' ),
						value:    String( menuId || 0 ),
						options:  [
							{ label: __( '— Page hierarchy (default) —', 'drillnav-drilldown-navigation' ), value: '0' },
							...menus.map( ( m ) => ( { label: m.name, value: String( m.id ) } ) ),
						],
						onChange: ( val ) => setAttributes( { menuId: parseInt( val, 10 ) || 0 } ),
					} )
				),
				el( PanelRow, null,
					el( ToggleControl, {
						label:    __( 'AJAX content loading', 'drillnav-drilldown-navigation' ),
						help:     __( 'Replace page content on link click without a full page reload (SPA-style).', 'drillnav-drilldown-navigation' ),
						checked:  !! ajaxContent,
						onChange: ( val ) => setAttributes( { ajaxContent: val } ),
					} )
				),
				ajaxContent && el( PanelRow, null,
					el( TextControl, {
						label:       __( 'Content selector', 'drillnav-drilldown-navigation' ),
						help:        __( 'CSS selector for the element to replace (e.g. main, #content, .entry-content).', 'drillnav-drilldown-navigation' ),
						value:       contentSelector || 'main',
						onChange:    ( val ) => setAttributes( { contentSelector: val } ),
						placeholder: 'main',
					} )
				)
			),

			/* --- WooCommerce --- */
			el( PanelBody, { title: __( 'WooCommerce', 'drillnav-drilldown-navigation' ), initialOpen: false },
				el( 'p', { style: { margin: '0', fontSize: '0.9em' } },
					__( 'WooCommerce product category navigation is active. Configure it on the DrillNav settings page.', 'drillnav-drilldown-navigation' )
				)
			)
		);
	}

	addFilter( 'drillnav.blockInspectorPanels', 'drillnav/pro', ( panels, props ) => [
		el( ProPanels, Object.assign( { key: 'drillnav-pro-panels' }, props ) ),
	] );

	registerBlockVariation( 'drillnav/contextual-nav', {
		name:        'drillnav-accordion',
		title:       __( 'DrillNav – Accordion', 'drillnav-drilldown-navigation' ),
		description: __( 'Full page tree with expandable levels.', 'drillnav-drilldown-navigation' ),
		icon:        'menu-alt',
		attributes:  { layout: 'accordion' },
		scope:       [ 'inserter', 'transform' ],
		isDefault:   false,
	} );
} )();
