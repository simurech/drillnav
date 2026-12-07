/**
 * DrillNav Pro – settings page extensions: live preview for the Pro
 * options and the WooCommerce attribute filter rule editor.
 *
 * @package DrillNav
 */

( function () {
	'use strict';

	const preview = document.getElementById( 'drillnav-settings-preview' );
	if ( preview ) {
		const applyProp = function ( prop, value ) {
			if ( value ) {
				preview.style.setProperty( prop, value );
			} else {
				preview.style.removeProperty( prop );
			}
		};
		const searchCheck = document.getElementById( 'drillnav_search_filter' );
		const searchDemo  = document.getElementById( 'drillnav-preview-search' );

		if ( searchCheck && searchDemo ) {
			searchCheck.addEventListener( 'change', function () {
				searchDemo.hidden = ! searchCheck.checked;
			} );
		}

		document.querySelectorAll( 'input[name="drillnav_settings[expand_icon]"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				preview.querySelectorAll( '.drillnav__arrow' ).forEach( function ( el ) { el.textContent = radio.value; } );
			} );
		} );
		document.querySelectorAll( 'input[name="drillnav_settings[back_icon]"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				preview.querySelectorAll( '.drillnav__back-arrow' ).forEach( function ( el ) { el.textContent = radio.value; } );
			} );
		} );

		var customPropsMap = {
			drillnav_custom_font_size:        '--drillnav-font-size',
			drillnav_custom_padding_y:        '--drillnav-item-padding-y',
			drillnav_custom_padding_x:        '--drillnav-item-padding-x',
			drillnav_custom_border_radius:    '--drillnav-border-radius',
			drillnav_custom_transition_speed: '--drillnav-transition-speed',
			drillnav_custom_color_link:       '--drillnav-color-link',
			drillnav_custom_color_current_bg: '--drillnav-color-current-bg',
			drillnav_custom_color_hover:      '--drillnav-color-btn-hover',
			drillnav_custom_color_arrow:      '--drillnav-color-arrow',
		};
		Object.keys( customPropsMap ).forEach( function ( fieldId ) {
			var input = document.getElementById( fieldId );
			if ( input ) {
				input.addEventListener( 'input', function () {
					applyProp( customPropsMap[ fieldId ], input.value.trim() );
				} );
			}
		} );
	}

	/* ---------------------------------------------------------------
	 * WooCommerce attribute filter rules
	 * ------------------------------------------------------------- */

	const filterContainer = document.getElementById( 'drillnav-woo-filters' );
	if ( ! filterContainer ) {
		return;
	}

	const termsData = JSON.parse( filterContainer.dataset.terms || '{}' );
	const tbody     = document.getElementById( 'drillnav-filter-rules-body' );
	const addBtn    = document.getElementById( 'drillnav-add-filter-rule' );
	const template  = document.getElementById( 'drillnav-filter-rule-template' );

	/**
	 * Repopulates the term <select> for the given taxonomy.
	 *
	 * @param {HTMLSelectElement} taxSelect
	 * @param {HTMLSelectElement} termSelect
	 * @param {number|null}       selectedTermId  Pre-select this term (null = leave unselected).
	 */
	function populateTermSelect( taxSelect, termSelect, selectedTermId ) {
		const taxonomy    = taxSelect.value;
		const terms       = termsData[ taxonomy ] || [];
		const placeholder = termSelect.dataset.placeholder || '';

		termSelect.innerHTML = '<option value="">' + placeholder + '</option>';

		terms.forEach( function ( term ) {
			const opt       = document.createElement( 'option' );
			opt.value       = String( term.id );
			opt.textContent = term.name;
			if ( selectedTermId !== null && selectedTermId === term.id ) {
				opt.selected = true;
			}
			termSelect.appendChild( opt );
		} );
	}

	/** Removes the empty-state row when the first real rule is added. */
	function removeEmptyRow() {
		const row = document.getElementById( 'drillnav-filter-empty-row' );
		if ( row ) {
			row.remove();
		}
	}

	/** Re-inserts an empty-state row when all rules have been removed. */
	function maybeShowEmptyRow() {
		if ( tbody.querySelector( '.drillnav-filter-row' ) ) {
			return;
		}
		const tr  = document.createElement( 'tr' );
		tr.id     = 'drillnav-filter-empty-row';
		const td  = document.createElement( 'td' );
		td.colSpan = 4;
		td.innerHTML = '<em>' + ( tbody.dataset.emptyLabel || 'No rules yet.' ) + '</em>';
		tr.appendChild( td );
		tbody.appendChild( tr );
	}

	/**
	 * Renumbers all row name-attributes after an insertion or removal so
	 * indices remain sequential (0, 1, 2 …).
	 */
	function renumberRows() {
		tbody.querySelectorAll( '.drillnav-filter-row' ).forEach( function ( row, idx ) {
			row.querySelectorAll( '[name]' ).forEach( function ( el ) {
				el.setAttribute(
					'name',
					el.getAttribute( 'name' ).replace(
						/woo_attribute_filters\]\[\d+\]/,
						'woo_attribute_filters][' + idx + ']'
					)
				);
			} );
		} );
	}

	/** Wires up event listeners for a single rule row. */
	function initRow( row ) {
		const taxSelect  = row.querySelector( '.drillnav-filter-taxonomy' );
		const termSelect = row.querySelector( '.drillnav-filter-term' );
		const removeBtn  = row.querySelector( '.drillnav-remove-rule' );

		if ( taxSelect && termSelect ) {
			taxSelect.addEventListener( 'change', function () {
				populateTermSelect( taxSelect, termSelect, null );
			} );
		}

		if ( removeBtn ) {
			removeBtn.addEventListener( 'click', function () {
				row.remove();
				renumberRows();
				maybeShowEmptyRow();
			} );
		}
	}

	// Initialise rows that were server-rendered (saved rules).
	tbody.querySelectorAll( '.drillnav-filter-row' ).forEach( initRow );

	// Add rule.
	if ( addBtn && template ) {
		addBtn.addEventListener( 'click', function () {
			const idx   = tbody.querySelectorAll( '.drillnav-filter-row' ).length;
			const clone = template.content.cloneNode( true );
			const row   = clone.querySelector( '.drillnav-filter-row' );

			// Swap the __INDEX__ placeholder with the real sequential index.
			row.querySelectorAll( '[name]' ).forEach( function ( el ) {
				el.setAttribute( 'name', el.getAttribute( 'name' ).replace( /__INDEX__/g, String( idx ) ) );
			} );

			removeEmptyRow();
			tbody.appendChild( clone );

			const newRow = tbody.lastElementChild;
			initRow( newRow );

			// Move keyboard focus to the first select so the user can pick an attribute immediately.
			const firstSelect = newRow.querySelector( 'select' );
			if ( firstSelect ) {
				firstSelect.focus();
			}
		} );
	}
} )();
