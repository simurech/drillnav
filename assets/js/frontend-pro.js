/**
 * DrillNav Pro – frontend extensions.
 *
 * Registers itself on window.drillnavExtensions before the core frontend
 * script runs. Adds: accordion layout (incl. lazy loading), search filter,
 * analytics events, AJAX content loading, menu source children and item
 * icons/badges.
 *
 * Pure Vanilla ES6. No jQuery. No build step required.
 *
 * @package DrillNav
 */

( function () {
	'use strict';

	// Set once the first instance takes over AJAX content loading.
	let ajaxContentBound = false;

	const helpers = () => ( window.DrillNav && window.DrillNav.helpers ) || {};

	/* -------------------------------------------------------------------------
	 * Search filter
	 * ---------------------------------------------------------------------- */

	function filterItems( inst, query ) {
		const lower = query.toLowerCase();
		const panel = inst.root.querySelector( '.drillnav__panel' );
		if ( ! panel ) {
			return;
		}
		panel.querySelectorAll( '.drillnav__item' ).forEach( ( item ) => {
			const link  = item.querySelector( '.drillnav__link' );
			const label = link ? link.textContent.toLowerCase() : '';
			item.classList.toggle( 'is-hidden', query !== '' && ! label.includes( lower ) );
		} );
		if ( inst.searchClear ) {
			inst.searchClear.hidden = query === '';
		}
	}

	function bindSearch( inst ) {
		inst.searchInput = inst.root.querySelector( '.drillnav__search-input' );
		inst.searchClear = inst.root.querySelector( '.drillnav__search-clear' );
		if ( ! inst.searchInput ) {
			return;
		}
		let debounce;
		inst.searchInput.addEventListener( 'input', () => {
			clearTimeout( debounce );
			debounce = setTimeout( () => filterItems( inst, inst.searchInput.value.trim() ), 200 );
		} );
		if ( inst.searchClear ) {
			inst.searchClear.addEventListener( 'click', () => {
				inst.searchInput.value = '';
				filterItems( inst, '' );
				inst.searchInput.focus();
			} );
		}
	}

	/* -------------------------------------------------------------------------
	 * AJAX content loading
	 * ---------------------------------------------------------------------- */

	async function ajaxLoadContent( inst, url, shouldPushState = true ) {
		const h = helpers();
		if ( ! window.drillnavL10n || ! window.drillnavL10n.restUrl || ! h.restUrl ) {
			window.location.href = url;
			return;
		}

		const target = document.querySelector( inst.contentSelector );
		if ( ! target ) {
			window.location.href = url;
			return;
		}

		try {
			target.setAttribute( 'aria-busy', 'true' );
			const res = await fetch( h.restUrl( 'content', { url: url } ), { credentials: 'same-origin' } );
			if ( ! res.ok ) {
				throw new Error( 'HTTP ' + res.status );
			}
			const data = await res.json();
			if ( ! data || ! data.content ) {
				window.location.href = url;
				return;
			}

			target.innerHTML = data.content;
			document.title   = data.title ? h.decodeEntities( data.title ) : document.title;

			if ( shouldPushState ) {
				window.history.pushState(
					{ drillnavManaged: true, drillnavUrl: url },
					data.title || document.title,
					data.permalink || url
				);
			}

			window.scrollTo( { top: 0, behavior: 'smooth' } );
			target.focus?.( { preventScroll: true } );
		} catch ( _err ) {
			window.location.href = url;
		} finally {
			target.removeAttribute( 'aria-busy' );
		}
	}

	function bindAjaxContent( inst ) {
		// Only one instance may manage the page content and history state.
		if ( ajaxContentBound ) {
			return;
		}
		ajaxContentBound = true;

		const target          = document.querySelector( inst.contentSelector );
		const originalContent = target ? target.innerHTML : null;
		const originalTitle   = document.title;

		if ( ! window.history.state || ! window.history.state.drillnavManaged ) {
			window.history.replaceState(
				{ drillnavManaged: true, drillnavOriginal: true },
				document.title,
				window.location.href
			);
		}

		inst.root.addEventListener( 'click', ( e ) => {
			const link = e.target.closest( '.drillnav__link' );
			if ( ! link || ! inst.root.contains( link ) ) {
				return;
			}
			try {
				if ( new URL( link.href ).origin !== window.location.origin ) {
					return;
				}
			} catch ( _err ) {
				return;
			}
			e.preventDefault();
			ajaxLoadContent( inst, link.href );
		} );

		window.addEventListener( 'popstate', ( evt ) => {
			if ( ! evt.state || ! evt.state.drillnavManaged ) {
				return;
			}
			if ( evt.state.drillnavOriginal ) {
				const t = document.querySelector( inst.contentSelector );
				if ( t && originalContent !== null ) {
					t.innerHTML = originalContent;
				}
				document.title = originalTitle;
			} else if ( evt.state.drillnavUrl ) {
				ajaxLoadContent( inst, evt.state.drillnavUrl, false );
			}
		} );
	}

	/* -------------------------------------------------------------------------
	 * Accordion layout
	 * ---------------------------------------------------------------------- */

	function recalcParentHeights( inst, el ) {
		let node = el.parentElement;
		while ( node && node !== inst.root ) {
			if ( node.dataset.drillnavSub !== undefined && node.style.maxHeight ) {
				node.style.maxHeight = node.scrollHeight + 'px';
			}
			node = node.parentElement;
		}
	}

	function buildAccordionItem( inst, item ) {
		const h   = helpers();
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
		a.textContent = h.decodeEntities( item.title );
		if ( item.is_current ) {
			a.setAttribute( 'aria-current', 'page' );
		}
		row.appendChild( a );
		h.applyItemExtras( row, a, item );

		if ( item.has_children ) {
			const title = h.decodeEntities( item.title );
			const btn   = document.createElement( 'button' );
			btn.type      = 'button';
			btn.className = 'drillnav__expand-btn';
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.setAttribute(
				'aria-label',
				window.drillnavL10n ? window.drillnavL10n.showSubPages.replace( '%s', title ) : 'Show sub-pages of ' + title
			);
			btn.setAttribute( 'data-drillnav-item-id', String( item.id ) );
			btn.setAttribute( 'data-drillnav-item-type', item.post_type || 'page' );
			if ( inst.accordionLazy ) {
				btn.setAttribute( 'data-drillnav-lazy', '1' );
			}

			const arrow     = document.createElement( 'span' );
			arrow.className = 'drillnav__arrow';
			arrow.setAttribute( 'aria-hidden', 'true' );
			arrow.textContent = h.expandIconChar();
			btn.appendChild( arrow );
			row.appendChild( btn );

			const sublist = document.createElement( 'ul' );
			sublist.className = 'drillnav__sublist';
			sublist.setAttribute( 'role', 'list' );
			sublist.setAttribute( 'data-drillnav-sub', '' );
			sublist.setAttribute( 'aria-hidden', 'true' );
			li.appendChild( row );
			li.appendChild( sublist );
			return li;
		}

		li.appendChild( row );
		return li;
	}

	async function lazyLoadAccordionChildren( inst, btn ) {
		const postId   = parseInt( btn.dataset.drillnavItemId, 10 );
		const postType = btn.dataset.drillnavItemType || 'page';
		try {
			const preloaded = inst.preloadCache.get( postId + ':' + postType );
			return preloaded !== undefined
				? await preloaded
				: await helpers().fetchChildren( postId, postType, inst.excludeIds );
		} catch {
			return null;
		}
	}

	async function toggleAccordionItem( inst, btn ) {
		const li      = btn.closest( '.drillnav__item' );
		const sublist = li ? li.querySelector( '[data-drillnav-sub]' ) : null;
		if ( ! li || ! sublist ) {
			return;
		}
		const isOpen = li.classList.contains( 'is-open' );

		if ( ! isOpen && inst.accordionLazy && btn.dataset.drillnavLazy && ! sublist.children.length ) {
			btn.setAttribute( 'aria-busy', 'true' );
			const children = await lazyLoadAccordionChildren( inst, btn );
			btn.removeAttribute( 'aria-busy' );
			if ( children && children.length ) {
				children.forEach( ( item ) => sublist.appendChild( buildAccordionItem( inst, item ) ) );
			}
			delete btn.dataset.drillnavLazy;
		}

		const itemTitle = helpers().linkLabel( li.querySelector( '.drillnav__link' ) );
		const itemId    = parseInt( btn.dataset.drillnavItemId, 10 ) || 0;

		if ( isOpen ) {
			sublist.style.maxHeight = '0';
			li.classList.remove( 'is-open' );
			btn.setAttribute( 'aria-expanded', 'false' );
			sublist.setAttribute( 'aria-hidden', 'true' );
		} else {
			sublist.style.maxHeight = sublist.scrollHeight + 'px';
			li.classList.add( 'is-open' );
			btn.setAttribute( 'aria-expanded', 'true' );
			sublist.setAttribute( 'aria-hidden', 'false' );
			recalcParentHeights( inst, sublist );
		}

		inst._pushEvent( 'accordion', {
			drillnav_item_id:    itemId,
			drillnav_item_title: itemTitle,
			drillnav_action:     isOpen ? 'collapse' : 'expand',
		} );
	}

	function setupAccordion( inst ) {
		inst.root.addEventListener( 'click', ( e ) => {
			const btn = e.target.closest( '[data-drillnav-item-id]' );
			if ( btn && inst.root.contains( btn ) ) {
				e.preventDefault();
				toggleAccordionItem( inst, btn ); // Fire-and-forget is intentional.
			}
		} );

		inst.root.addEventListener( 'keydown', ( e ) => {
			if ( e.key !== 'Escape' ) {
				return;
			}
			const openItem = e.target.closest( '.drillnav__item.is-open' );
			const btn      = openItem ? openItem.querySelector( '[data-drillnav-item-id]' ) : null;
			if ( btn ) {
				e.preventDefault();
				toggleAccordionItem( inst, btn );
				btn.focus( { preventScroll: true } );
			}
		} );

		// Open the path to the current page on initial render.
		new Set( ( inst.data.ancestors || [] ).map( ( a ) => String( a.id ) ) ).forEach( ( id ) => {
			const btn = inst.root.querySelector( '[data-drillnav-item-id="' + id + '"]' );
			if ( btn ) {
				toggleAccordionItem( inst, btn );
			}
		} );
	}

	/* -------------------------------------------------------------------------
	 * Extension registration
	 * ---------------------------------------------------------------------- */

	window.drillnavExtensions = window.drillnavExtensions || [];
	window.drillnavExtensions.push( {
		setup( inst ) {
			const settings       = ( inst.data && inst.data.settings ) || {};
			inst.accordionLazy   = !! settings.accordion_lazy;
			inst.ajaxContent     = !! inst.root.dataset.drillnavAjaxContent;
			inst.contentSelector = inst.root.dataset.drillnavContentSelector || 'main';
			inst.menuChildren    = ( inst.data && inst.data.menuChildren ) || null;

			if ( inst.layout === 'accordion' ) {
				setupAccordion( inst );
				return false; // Accordion has its own interaction model.
			}
			return undefined;
		},

		ready( inst ) {
			bindSearch( inst );
			if ( inst.ajaxContent ) {
				bindAjaxContent( inst );
			}
		},

		children( inst, postId, postType ) {
			if ( postType !== 'nav_menu_item' ) {
				return undefined;
			}
			// Menu source: sub-items are shipped with the page data.
			return ( inst.menuChildren && inst.menuChildren[ postId ] ) || [];
		},

		levelChanged( inst ) {
			if ( inst.searchInput ) {
				inst.searchInput.value = '';
				filterItems( inst, '' );
			}
		},

		event( inst, type, data ) {
			const cfg = window.drillnavL10n && window.drillnavL10n.tracking;
			const ev  = cfg ? cfg[ type ] : null;
			if ( ! ev || ! ev.enabled ) {
				return;
			}
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push( Object.assign( { event: ev.name }, data ) );
		},

		itemExtras( row, a, item ) {
			if ( item.icon ) {
				const iconStr = String( item.icon );
				const icon    = document.createElement( 'span' );
				icon.setAttribute( 'aria-hidden', 'true' );
				if ( /^dashicons-[a-z0-9-]+$/.test( iconStr ) ) {
					icon.className = 'dashicons ' + iconStr + ' drillnav__icon';
				} else {
					icon.className   = 'drillnav__icon';
					icon.textContent = iconStr;
				}
				a.insertBefore( icon, a.firstChild );
			}

			if ( item.badge ) {
				const colors = [ 'red', 'green', 'blue', 'orange', 'gray' ];
				const color  = colors.indexOf( item.badge_color ) !== -1 ? item.badge_color : 'red';
				const badge  = document.createElement( 'span' );
				badge.className = 'drillnav__badge drillnav__badge--' + color;
				badge.setAttribute( 'aria-hidden', 'true' );
				badge.textContent = helpers().decodeEntities( item.badge );
				row.appendChild( badge );
			}
		},
	} );
} )();
