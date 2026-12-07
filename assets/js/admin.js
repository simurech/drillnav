/**
 * DrillNav – Admin scripts.
 * Handles cache-clear AJAX and the WooCommerce attribute filter rules UI.
 *
 * @package DrillNav
 */

( function () {
	'use strict';

	/* ---------------------------------------------------------------
	 * Settings tabs
	 * ------------------------------------------------------------- */

	const tabNav = document.querySelector( '.drillnav-tab-nav' );
	if ( tabNav ) {
		const tabLinks  = tabNav.querySelectorAll( '.nav-tab' );
		const tabPanels = document.querySelectorAll( '.drillnav-tab-panel' );

		function activateTab( tabId ) {
			tabPanels.forEach( function ( p ) { p.hidden = true; } );
			tabLinks.forEach( function ( l ) { l.classList.remove( 'nav-tab-active' ); } );

			var panel = document.getElementById( tabId );
			var link  = tabNav.querySelector( '[data-tab="' + tabId.replace( 'tab-', '' ) + '"]' );

			if ( panel ) { panel.hidden = false; }
			if ( link )  { link.classList.add( 'nav-tab-active' ); }
		}

		tabLinks.forEach( function ( link ) {
			link.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var tabId = 'tab-' + link.dataset.tab;
				activateTab( tabId );
				try { localStorage.setItem( 'drillnav_active_tab', tabId ); } catch ( _e ) {}
			} );
		} );

		// Restore the active tab (after save redirect or page reload).
		var initialTab = 'tab-general';
		try {
			var saved = localStorage.getItem( 'drillnav_active_tab' );
			if ( saved && document.getElementById( saved ) ) {
				initialTab = saved;
			}
		} catch ( _e ) {}
		activateTab( initialTab );
	}

	/* ---------------------------------------------------------------
	 * Cache clear
	 * ------------------------------------------------------------- */

	const clearBtn = document.getElementById( 'drillnav-clear-cache' );
	if ( clearBtn ) {
		clearBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			const url    = drillnavAdmin.ajaxUrl;
			const notice = document.getElementById( 'drillnav-cache-notice' );

			clearBtn.disabled    = true;
			clearBtn.textContent = drillnavAdmin.clearing;

			fetch( url, {
				method:      'POST',
				credentials: 'same-origin',
				headers:     { 'Content-Type': 'application/x-www-form-urlencoded' },
				body:        new URLSearchParams( {
					action: 'drillnav_clear_cache',
					nonce:  drillnavAdmin.nonce,
				} ).toString(),
			} )
				.then( ( r ) => r.json() )
				.then( ( data ) => {
					if ( notice ) {
						notice.textContent = data.success ? drillnavAdmin.cleared : drillnavAdmin.error;
						notice.className   = 'drillnav-notice ' + ( data.success ? 'drillnav-notice--success' : 'drillnav-notice--error' );
						notice.removeAttribute( 'hidden' );
					}
				} )
				.catch( () => {
					if ( notice ) {
						notice.textContent = drillnavAdmin.error;
						notice.className   = 'drillnav-notice drillnav-notice--error';
						notice.removeAttribute( 'hidden' );
					}
				} )
				.finally( () => {
					clearBtn.disabled    = false;
					clearBtn.textContent = drillnavAdmin.clearLabel;
				} );
		} );
	}

	/* ---------------------------------------------------------------
	 * Live preview
	 * ------------------------------------------------------------- */

	const preview = document.getElementById( 'drillnav-settings-preview' );
	if ( preview ) {
		const SCHEME_PREFIX = 'drillnav--scheme-';
		const LAYOUT_PREFIX = 'drillnav--layout-';
		const PRESET_PREFIX = 'drillnav--preset-';

		function applyClass( prefix, value ) {
			preview.classList.forEach( function ( cls ) {
				if ( cls.startsWith( prefix ) ) {
					preview.classList.remove( cls );
				}
			} );
			if ( value && value !== 'default' && value !== 'list' ) {
				preview.classList.add( prefix + value );
			}
		}

		function applyProp( prop, value ) {
			if ( value ) {
				preview.style.setProperty( prop, value );
			} else {
				preview.style.removeProperty( prop );
			}
		}

		const schemeSelect   = document.getElementById( 'drillnav_color_scheme' );
		const layoutSelect   = document.getElementById( 'drillnav_layout' );
		const presetSelect   = document.getElementById( 'drillnav_style_preset' );
		const maxWidthInput  = document.getElementById( 'drillnav_max_width' );
		const showBackCheck  = document.getElementById( 'drillnav_show_back_button' );
		const multiBackCheck = document.getElementById( 'drillnav_multiple_back_buttons' );
		const backWrap       = preview.querySelector( '.drillnav__back-wrap' );
		const backDemo       = document.getElementById( 'drillnav-preview-back-demo' );

		if ( schemeSelect ) {
			schemeSelect.addEventListener( 'change', function () { applyClass( SCHEME_PREFIX, schemeSelect.value ); } );
		}
		if ( layoutSelect ) {
			layoutSelect.addEventListener( 'change', function () { applyClass( LAYOUT_PREFIX, layoutSelect.value ); } );
		}
		if ( presetSelect ) {
			presetSelect.addEventListener( 'change', function () { applyClass( PRESET_PREFIX, presetSelect.value ); } );
		}
		const titleInput   = document.getElementById( 'drillnav_nav_title' );
		const titlePreview = document.getElementById( 'drillnav-preview-title' );
		if ( titleInput && titlePreview ) {
			titleInput.addEventListener( 'input', function () {
				titlePreview.textContent = titleInput.value.trim();
				titlePreview.hidden      = titlePreview.textContent === '';
			} );
		}
		if ( maxWidthInput ) {
			maxWidthInput.addEventListener( 'input', function () { applyProp( '--drillnav-max-width', maxWidthInput.value.trim() ); } );
		}
		if ( showBackCheck && backWrap ) {
			showBackCheck.addEventListener( 'change', function () {
				backWrap.hidden = ! showBackCheck.checked;
				if ( ! showBackCheck.checked && multiBackCheck ) {
					multiBackCheck.checked = false;
					if ( backDemo ) {
						backDemo.hidden = true;
					}
				}
			} );
		}
		if ( multiBackCheck && backDemo ) {
			multiBackCheck.addEventListener( 'change', function () {
				backDemo.hidden = ! multiBackCheck.checked || ! ( showBackCheck && showBackCheck.checked );
			} );
		}
	}

} )();
