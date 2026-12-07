/**
 * DrillNav – frontend drill-down navigation.
 *
 * Panel-replacement approach: each drill-down replaces the visible list with
 * the children of the clicked item. A back button returns to the previous level.
 *
 * Pure Vanilla ES6. No jQuery. No build step required.
 * Each .drillnav element on the page is an independent instance.
 *
 * @package DrillNav
 */

( function () {
	'use strict';

	/*
	 * Extension points. Additional scripts loaded before this file can push
	 * an object with optional handlers (setup, ready, children, levelChanged,
	 * event, itemExtras) onto window.drillnavExtensions; helpers are exposed
	 * as window.DrillNav.helpers.
	 */
	const extensions = Array.isArray( window.drillnavExtensions ) ? window.drillnavExtensions : [];

	/**
	 * Calls a handler on every registered extension and returns the first
	 * result that is not undefined.
	 *
	 * @param {string} name
	 * @param {...*}   args
	 * @returns {*}
	 */
	function runExtensions( name, ...args ) {
		for ( const ext of extensions ) {
			if ( typeof ext[ name ] === 'function' ) {
				const result = ext[ name ]( ...args );
				if ( result !== undefined ) {
					return result;
				}
			}
		}
		return undefined;
	}

	/* -------------------------------------------------------------------------
	 * REST helper
	 * ---------------------------------------------------------------------- */

	/**
	 * Builds a drillnav REST URL. Works with pretty permalinks
	 * (/wp-json/drillnav/v1/) and plain permalinks (?rest_route=/drillnav/v1/).
	 *
	 * @param {string} endpoint e.g. 'children'.
	 * @param {Object} params   Query parameters.
	 * @returns {string}
	 */
	function restUrl( endpoint, params ) {
		const base  = ( window.drillnavL10n && window.drillnavL10n.restUrl ) || '/wp-json/drillnav/v1/';
		const url   = new URL( base, window.location.href );
		const route = url.searchParams.get( 'rest_route' );
		if ( route !== null ) {
			url.searchParams.set( 'rest_route', route + endpoint );
		} else {
			url.pathname += endpoint;
		}
		Object.keys( params ).forEach( ( key ) => url.searchParams.set( key, String( params[ key ] ) ) );
		return url.toString();
	}

	// Note: the drillnav REST endpoints are public, so no nonce is sent.
	// A nonce baked into page-cached HTML would expire and make WordPress
	// reject the request entirely (403).
	async function fetchChildren( postId, postType, exclude ) {
		const params = { post_id: postId, post_type: postType };
		if ( exclude && exclude.length ) {
			params.exclude = exclude.join( ',' );
		}
		const url = restUrl( 'children', params );

		const res = await fetch( url, { credentials: 'same-origin' } );

		if ( ! res.ok ) {
			throw new Error( 'DrillNav REST error: ' + res.status );
		}

		return res.json();
	}

	/* -------------------------------------------------------------------------
	 * Shared item helpers
	 * ---------------------------------------------------------------------- */

	// Titles from WordPress contain HTML entities (e.g. &#8211; from
	// wptexturize). A detached <textarea> decodes them without executing
	// any markup; the result is only ever assigned via textContent.
	const entityDecoder = document.createElement( 'textarea' );

	/**
	 * @param {*} value
	 * @returns {string}
	 */
	function decodeEntities( value ) {
		entityDecoder.innerHTML = String( value ?? '' );
		return entityDecoder.value;
	}

	/**
	 * Returns the plain label of a nav link – without icon and count.
	 *
	 * @param {HTMLElement|null} link
	 * @returns {string}
	 */
	function linkLabel( link ) {
		if ( ! link ) {
			return '';
		}
		const clone = link.cloneNode( true );
		clone.querySelectorAll( '.drillnav__icon, .drillnav__count' ).forEach( ( el ) => el.remove() );
		return clone.textContent.replace( /\s+/g, ' ' ).trim();
	}

	function expandIconChar() {
		return ( window.drillnavL10n && window.drillnavL10n.expandIcon ) || '›';
	}

	function backIconChar() {
		return ( window.drillnavL10n && window.drillnavL10n.backIcon ) || '←';
	}

	/**
	 * Appends the item count to the link and lets extensions add further
	 * markup, mirroring the server-side template.
	 *
	 * @param {HTMLElement} row  The .drillnav__row element.
	 * @param {HTMLElement} a    The .drillnav__link element (already in row).
	 * @param {Object}      item Item data from the REST response.
	 */
	function applyItemExtras( row, a, item ) {
		if ( item.show_count && item.count !== undefined && item.count !== null ) {
			const count = document.createElement( 'span' );
			count.className   = 'drillnav__count';
			count.textContent = '(' + parseInt( item.count, 10 ) + ')';
			a.appendChild( count );
		}

		runExtensions( 'itemExtras', row, a, item );
	}

	/* -------------------------------------------------------------------------
	 * Item renderer
	 * ---------------------------------------------------------------------- */

	function buildItem( item ) {
		const li  = document.createElement( 'li' );
		const row = document.createElement( 'div' );
		li.setAttribute( 'role', 'listitem' );
		li.className  = 'drillnav__item';
		row.className = 'drillnav__row';

		if ( item.is_current ) {
			li.classList.add( 'drillnav__item--current' );
		}
		if ( item.has_children ) {
			li.classList.add( 'drillnav__item--has-children' );
		}

		const a       = document.createElement( 'a' );
		a.className   = 'drillnav__link';
		a.href        = item.url;
		a.textContent = decodeEntities( item.title );
		if ( item.is_current ) {
			a.setAttribute( 'aria-current', 'page' );
		}
		row.appendChild( a );
		applyItemExtras( row, a, item );

		if ( item.has_children ) {
			const btn     = document.createElement( 'button' );
			btn.type      = 'button';
			btn.className = 'drillnav__expand-btn';
			btn.setAttribute(
				'aria-label',
				( window.drillnavL10n
					? window.drillnavL10n.showSubPages.replace( '%s', decodeEntities( item.title ) )
					: 'Show sub-pages of ' + decodeEntities( item.title ) )
			);
			btn.dataset.drillnavItemId   = String( item.id );
			btn.dataset.drillnavItemType = item.post_type || 'page';

			const arrow     = document.createElement( 'span' );
			arrow.className = 'drillnav__arrow';
			arrow.setAttribute( 'aria-hidden', 'true' );
			arrow.textContent = expandIconChar();
			btn.appendChild( arrow );
			row.appendChild( btn );
		}

		li.appendChild( row );
		return li;
	}

	/* -------------------------------------------------------------------------
	 * DrillNav instance class
	 * ---------------------------------------------------------------------- */

	class DrillNavInstance {

		/** @param {HTMLElement} root */
		constructor( root ) {
			this.root       = root;
			this.instanceId = root.dataset.drillnavInstance;
			this.animation  = root.dataset.drillnavAnimation || 'slide';
			this.loading    = false;

			// Each entry: { listHTML, backHTML, backWasHidden, triggerItemId, parentTitle }.
			this.levelStack = [];

			const dataEl = document.getElementById( this.instanceId + '-data' );
			try {
				this.data = dataEl ? JSON.parse( dataEl.textContent ) : {};
			} catch ( e ) {
				this.data = {};
			}

			this.multipleBackButtons = !! ( this.data && this.data.settings && this.data.settings.multiple_back_buttons );
			this.layout              = root.dataset.drillnavLayout || 'list';
			this.preloadCache        = new Map();
			this.excludeIds          = ( this.data && this.data.settings && this.data.settings.exclude_ids ) || [];

			this.panel = document.getElementById( this.instanceId + '-panel' );
			if ( ! this.panel ) {
				return;
			}

			this.list = this.panel.querySelector( '.drillnav__list' );
			if ( ! this.list ) {
				return;
			}

			// An extension may take over the instance (e.g. other layouts).
			if ( runExtensions( 'setup', this ) === false ) {
				return;
			}

			this.backWrap = root.querySelector( '.drillnav__back-wrap' );

			// If the SSR template did not render a back-wrap, create a hidden placeholder.
			if ( ! this.backWrap ) {
				this.backWrap           = document.createElement( 'div' );
				this.backWrap.className = 'drillnav__back-wrap';
				this.backWrap.hidden    = true;
				this.panel.insertAdjacentElement( 'beforebegin', this.backWrap );
			}

			// Drawer support (mobile hamburger toggle).
			this.drawerWrap = root.closest( '[data-drillnav-drawer-wrap]' );

			this._bindEvents();
			if ( this.drawerWrap ) {
				this._bindDrawerEvents();
			}
			runExtensions( 'ready', this );
		}

		_bindEvents() {
			// Expand buttons – drill down into item's children.
			this.root.addEventListener( 'click', ( e ) => {
				const btn = e.target.closest( '[data-drillnav-item-id]' );
				if ( btn && this.root.contains( btn ) ) {
					e.preventDefault();
					this._drillDown( btn );
				}
			} );

			// Back button – JS intercepts only when we have pushed at least one level.
			// When levelStack is empty the SSR <a> tag navigates normally.
			this.root.addEventListener( 'click', ( e ) => {
				const back = e.target.closest( '[data-drillnav-back]' );
				if ( back && this.root.contains( back ) && this.levelStack.length > 0 ) {
					e.preventDefault();
					const levelAttr = back.dataset.drillnavLevel;
					if ( levelAttr !== undefined ) {
						this._goBackToLevel( parseInt( levelAttr, 10 ) );
					} else {
						this._goBack();
					}
				}
			} );

			// Keyboard: Escape navigates back one level (drawer close takes priority).
			this.root.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Escape' && this.levelStack.length > 0 && ! this._isDrawerOpen() ) {
					e.preventDefault();
					this._goBack();
				}
			} );

			// Hover preloading: kick off a children fetch when user hovers an expand button.
			this.root.addEventListener( 'mouseover', ( e ) => {
				const btn = e.target.closest( '[data-drillnav-item-id]' );
				if ( ! btn || ! this.root.contains( btn ) ) {
					return;
				}
				if ( runExtensions( 'children', this, parseInt( btn.dataset.drillnavItemId, 10 ), btn.dataset.drillnavItemType || 'page' ) !== undefined ) {
					return; // Children are already part of the page data.
				}
				const key = btn.dataset.drillnavItemId + ':' + ( btn.dataset.drillnavItemType || 'page' );
				if ( ! this.preloadCache.has( key ) ) {
					this.preloadCache.set(
						key,
						fetchChildren(
							parseInt( btn.dataset.drillnavItemId, 10 ),
							btn.dataset.drillnavItemType || 'page',
							this.excludeIds
						).catch( () => null )
					);
				}
			} );
		}

		/** @param {HTMLButtonElement} btn */
		async _drillDown( btn ) {
			if ( this.loading ) {
				return;
			}

			const postId      = parseInt( btn.dataset.drillnavItemId, 10 );
			const postType    = btn.dataset.drillnavItemType || 'page';
			const parentLink  = btn.closest( '.drillnav__row' )?.querySelector( '.drillnav__link' ) ?? null;
			const parentTitle = linkLabel( parentLink );

			// Falls back to a regular page load of the clicked item.
			const navigateToItem = () => {
				if ( parentLink && parentLink.href ) {
					window.location.href = parentLink.href;
				}
			};

			let children = runExtensions( 'children', this, postId, postType );
			if ( children === undefined ) {
				this.loading = true;
				btn.disabled = true;

				const cacheKey = postId + ':' + postType;
				try {
					const preloaded = this.preloadCache.get( cacheKey );
					if ( preloaded !== undefined ) {
						children = await preloaded;
						if ( children === null ) {
							children = await fetchChildren( postId, postType, this.excludeIds );
						}
					} else {
						children = await fetchChildren( postId, postType, this.excludeIds );
					}
				} catch ( err ) {
					// eslint-disable-next-line no-console
					console.warn( 'DrillNav: failed to load children', err );
					navigateToItem();
					return;
				} finally {
					this.loading = false;
					btn.disabled = false;
				}
			}

			if ( ! children || ! children.length ) {
				// No children – navigate to the page directly.
				navigateToItem();
				return;
			}

			// Save current state so _goBack() can fully restore it.
			this.levelStack.push( {
				listHTML:      this.list.innerHTML,
				backHTML:      this.backWrap.innerHTML,
				backWasHidden: this.backWrap.hidden,
				triggerItemId: String( postId ),
				parentTitle:   parentTitle,
			} );

			// Replace list with children.
			const frag = document.createDocumentFragment();
			children.forEach( ( item ) => frag.appendChild( buildItem( item ) ) );
			this.list.innerHTML = '';
			this.list.appendChild( frag );

			runExtensions( 'levelChanged', this );

			// Update back button(s).
			if ( this.multipleBackButtons ) {
				this._renderMultipleBackButtons();
			} else {
				this.backWrap.innerHTML = '';
				this.backWrap.hidden    = false;
				this.backWrap.appendChild( this._makeBackBtn( parentTitle ) );
			}

			// Animate: new list slides in from the right.
			this._animateList( this.list, 'in' );

			// A11Y: move focus to the first interactive element in the new list.
			requestAnimationFrame( () => {
				const first = this.list.querySelector( 'a[href], button:not([disabled])' );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
			} );

			this._pushEvent( 'drilldown', {
				drillnav_item_id:    postId,
				drillnav_item_title: parentTitle,
				drillnav_item_url:   parentLink?.href ?? '',
				drillnav_depth:      this.levelStack.length,
			} );
		}

		_goBack() {
			this._goBackToLevel( this.levelStack.length - 1 );
		}

		/**
		 * Jumps back to the state saved at targetIndex in the levelStack.
		 *
		 * @param {number} targetIndex  Stack index of the state to restore.
		 */
		_goBackToLevel( targetIndex ) {
			const state = this.levelStack[ targetIndex ];
			if ( ! state ) {
				return;
			}

			const triggerId = state.triggerItemId;
			this.levelStack = this.levelStack.slice( 0, targetIndex );

			this.list.innerHTML = state.listHTML;

			runExtensions( 'levelChanged', this );

			if ( this.multipleBackButtons ) {
				this._renderMultipleBackButtons();
			} else {
				this.backWrap.innerHTML = state.backHTML;
				this.backWrap.hidden    = state.backWasHidden;
			}

			// Animate: restored list slides in from the left.
			this._animateList( this.list, 'back' );

			// A11Y: return focus to the button that initiated the drill-down.
			requestAnimationFrame( () => {
				const btn = this.list.querySelector(
					'[data-drillnav-item-id="' + triggerId + '"]'
				);
				if ( btn ) {
					btn.focus( { preventScroll: true } );
				}
			} );

			this._pushEvent( 'back', {
				drillnav_target_depth: targetIndex,
			} );
		}

		/**
		 * Renders all accumulated back buttons, one per stack entry (oldest first).
		 * Called only when multipleBackButtons mode is active.
		 */
		_renderMultipleBackButtons() {
			this.backWrap.innerHTML = '';
			this.backWrap.hidden    = this.levelStack.length === 0;
			this.levelStack.forEach( ( state, index ) => {
				this.backWrap.appendChild( this._makeBackBtn( state.parentTitle, index ) );
			} );
		}

		/**
		 * @param {string}      label       Parent page title shown in the back button.
		 * @param {number|null} levelIndex  Stack index this button jumps back to (null = single-mode).
		 */
		_makeBackBtn( label, levelIndex = null ) {
			const btn     = document.createElement( 'button' );
			btn.type      = 'button';
			btn.className = 'drillnav__back-btn';
			btn.dataset.drillnavBack = '';
			if ( levelIndex !== null ) {
				btn.dataset.drillnavLevel = String( levelIndex );
			}
			btn.setAttribute(
				'aria-label',
				( window.drillnavL10n
					? window.drillnavL10n.backTo.replace( '%s', label )
					: 'Back to ' + label )
			);

			const arrow     = document.createElement( 'span' );
			arrow.className = 'drillnav__back-arrow';
			arrow.setAttribute( 'aria-hidden', 'true' );
			arrow.textContent = backIconChar();

			const lbl       = document.createElement( 'span' );
			lbl.className   = 'drillnav__back-label';
			lbl.textContent = label;

			btn.appendChild( arrow );
			btn.appendChild( lbl );
			return btn;
		}

		/**
		 * Reports a navigation event to extensions (e.g. analytics).
		 *
		 * @param {string} type
		 * @param {Object} data
		 */
		_pushEvent( type, data ) {
			runExtensions( 'event', this, type, data );
		}

		/**
		 * @param {HTMLElement} ul
		 * @param {'in'|'back'} direction  'in' = from right, 'back' = from left.
		 */
		_animateList( ul, direction ) {
			if ( this.animation === 'none' ) {
				return;
			}
			const cls = 'drillnav--anim-' + this.animation + '-' + direction;
			ul.classList.add( cls );
			ul.addEventListener( 'animationend', () => ul.classList.remove( cls ), { once: true } );
		}

		/** @returns {boolean} */
		_isDrawerOpen() {
			return !! ( this.drawerWrap && this.drawerWrap.classList.contains( 'is-open' ) );
		}

		_bindDrawerEvents() {
			const toggleBtn = this.drawerWrap.querySelector( '[data-drillnav-toggle]' );
			const backdrop  = this.drawerWrap.querySelector( '[data-drillnav-backdrop]' );

			if ( toggleBtn ) {
				toggleBtn.addEventListener( 'click', () => this._toggleDrawer() );
			}
			if ( backdrop ) {
				backdrop.addEventListener( 'click', () => this._closeDrawer() );
			}

			// Close on Escape (fires after the root keydown handler in bubble order).
			document.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Escape' && this._isDrawerOpen() ) {
					e.preventDefault();
					this._closeDrawer();
				}
			} );

			// Keep keyboard focus inside the open drawer (modal behaviour).
			this.drawerWrap.addEventListener( 'keydown', ( e ) => {
				if ( e.key !== 'Tab' || ! this._isDrawerOpen() ) {
					return;
				}
				const focusable = this._drawerFocusables();
				if ( ! focusable.length ) {
					return;
				}
				const first = focusable[ 0 ];
				const last  = focusable[ focusable.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			} );
		}

		/**
		 * Visible, focusable elements of the open drawer: the toggle button
		 * (to close it again) plus all links/buttons of the navigation.
		 *
		 * @returns {HTMLElement[]}
		 */
		_drawerFocusables() {
			const toggleBtn = this.drawerWrap.querySelector( '[data-drillnav-toggle]' );
			const items     = Array.from(
				this.root.querySelectorAll( 'a[href], button:not([disabled]), input:not([disabled])' )
			).filter( ( el ) => el.offsetParent !== null && ! el.closest( '[hidden], .is-hidden' ) );
			return toggleBtn && toggleBtn.offsetParent !== null ? [ toggleBtn, ...items ] : items;
		}

		_openDrawer() {
			this.drawerWrap.classList.add( 'is-open' );
			const toggleBtn = this.drawerWrap.querySelector( '[data-drillnav-toggle]' );
			if ( toggleBtn ) {
				toggleBtn.setAttribute( 'aria-expanded', 'true' );
			}
			document.body.style.overflow = 'hidden';

			// Expose the open drawer as a modal dialog to assistive technology.
			this.root.setAttribute( 'role', 'dialog' );
			this.root.setAttribute( 'aria-modal', 'true' );

			// Move focus to the first interactive element inside the nav.
			requestAnimationFrame( () => {
				const first = this.root.querySelector( 'a[href], button:not([disabled])' );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
			} );
		}

		_closeDrawer() {
			this.drawerWrap.classList.remove( 'is-open' );
			const toggleBtn = this.drawerWrap.querySelector( '[data-drillnav-toggle]' );
			if ( toggleBtn ) {
				toggleBtn.setAttribute( 'aria-expanded', 'false' );
				toggleBtn.focus( { preventScroll: true } );
			}
			document.body.style.overflow = '';

			this.root.removeAttribute( 'role' );
			this.root.removeAttribute( 'aria-modal' );
		}

		_toggleDrawer() {
			if ( this._isDrawerOpen() ) {
				this._closeDrawer();
			} else {
				this._openDrawer();
			}
		}
	}

	/* -------------------------------------------------------------------------
	 * Bootstrap: initialise every .drillnav element on the page
	 * ---------------------------------------------------------------------- */

	window.DrillNav = {
		helpers: { restUrl, fetchChildren, decodeEntities, linkLabel, expandIconChar, applyItemExtras },
	};

	function init() {
		document.querySelectorAll( '.drillnav[data-drillnav-instance]' ).forEach( ( el ) => {
			new DrillNavInstance( el );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

} )();
