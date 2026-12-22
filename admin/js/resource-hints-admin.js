/**
 * Admin screen of the Resource Hints plugin.
 *
 * Plain JavaScript, with no jQuery. resourceHintsAdmin comes from
 * wp_localize_script() in Resource_Hints_Admin::enqueue_scripts().
 */
( function () {
	'use strict';

	const { i18n, loadOn, labels } = window.resourceHintsAdmin;

	/**
	 * Returns a button name that says which hint or origin the button acts on.
	 *
	 * @param {string} label A label from labels, with a %s placeholder.
	 * @param {string} url   The hint URL or the origin.
	 * @return {string} The name.
	 */
	function actionLabel( label, url ) {
		return label.replace( '%s', url );
	}

	/**
	 * Tells screen reader users about a change that they cannot see.
	 *
	 * @param {string} message The message.
	 */
	function speak( message ) {
		if ( window.wp && window.wp.a11y ) {
			window.wp.a11y.speak( message );
		}
	}

	/**
	 * Marks a button as busy while its request runs, or as ready again.
	 *
	 * The disabled property would make the browser move keyboard focus away from
	 * the button, so this uses aria-disabled instead.
	 *
	 * @param {HTMLElement} button The button.
	 * @param {boolean}     busy   Whether its request runs.
	 */
	function setBusy( button, busy ) {
		if ( busy ) {
			button.setAttribute( 'aria-disabled', 'true' );
		} else {
			button.removeAttribute( 'aria-disabled' );
		}
	}

	/**
	 * Checks whether a button waits for its request.
	 *
	 * @param {HTMLElement} button The button.
	 * @return {boolean} Whether the button is busy.
	 */
	function isBusy( button ) {
		return 'true' === button.getAttribute( 'aria-disabled' );
	}

	/**
	 * Moves keyboard focus to the first ready button of the next row, or else
	 * of the previous row, or else to a fallback element.
	 *
	 * Call it before the row is removed, so focus does not fall back to the page.
	 *
	 * @param {HTMLElement} row      The row that goes away.
	 * @param {string}      selector Selector of the button to focus in a row.
	 * @param {HTMLElement} fallback Element to focus when no other row exists.
	 */
	function focusNearbyRow( row, selector, fallback ) {
		const rows = [ row.nextElementSibling, row.previousElementSibling ];

		for ( const candidate of rows ) {
			const button = candidate && candidate.querySelector( selector );

			if ( button && ! isBusy( button ) ) {
				button.focus();
				return;
			}
		}

		if ( fallback ) {
			fallback.focus();
		}
	}

	/**
	 * Returns the form that adds a hint. Its data-url is the admin-ajax.php URL.
	 *
	 * @return {HTMLFormElement} The form.
	 */
	function getForm() {
		return document.getElementById( 'resource_hints_form_id' );
	}

	/**
	 * Shows or hides an element, as jQuery's toggle() does.
	 *
	 * The form wrappers get their display value from CSS, which would override
	 * the hidden attribute, so this sets the inline style instead.
	 *
	 * @param {HTMLElement} element The element.
	 * @param {boolean}     visible Whether to show it.
	 */
	function setVisible( element, visible ) {
		element.style.display = visible ? '' : 'none';
	}

	/**
	 * Calls handler when an event happens on an element that matches selector.
	 *
	 * The listener is on the document, so it also works for table rows that
	 * the script adds after the page loads.
	 *
	 * @param {string}                                  type     The event type.
	 * @param {string}                                  selector The CSS selector.
	 * @param {(target: Element, event: Event) => void} handler  Gets the matching element and the event.
	 */
	function on( type, selector, handler ) {
		document.addEventListener( type, function ( event ) {
			const target =
				event.target instanceof window.Element
					? event.target.closest( selector )
					: null;

			if ( target ) {
				handler( target, event );
			}
		} );
	}

	/**
	 * Posts an AJAX action with the plugin nonce.
	 *
	 * The promise rejects when the request fails, when the HTTP status is not
	 * 2xx, or when the JSON response has success set to false. The error then
	 * has a serverMessage property with the message from the server, if any.
	 *
	 * @param {string} action The action name.
	 * @param {Object} data   More POST fields.
	 * @return {Promise<Object>} The JSON response.
	 */
	function post( action, data ) {
		const form = getForm();
		const fields = {
			action,
			nonce: form.querySelector( '[name="resource_hints_nonce"]' ).value,
			...data,
		};
		const body = new URLSearchParams();

		// Send a missing value as an empty string, as jQuery did, and not as "undefined".
		Object.keys( fields ).forEach( function ( key ) {
			const field = fields[ key ];
			body.append(
				key,
				undefined === field || null === field ? '' : String( field )
			);
		} );

		return window
			.fetch( form.dataset.url, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} )
			.then( function ( response ) {
				return response
					.json()
					.catch( function () {
						return null;
					} )
					.then( function ( json ) {
						if ( response.ok && json && json.success ) {
							return json;
						}

						const error = new Error( 'Resource Hints AJAX failed' );
						error.serverMessage =
							json && json.data && json.data.message
								? json.data.message
								: '';
						throw error;
					} );
			} );
	}

	/**
	 * Returns the message to show for a failed AJAX request.
	 *
	 * @param {Error}  error    The error from post().
	 * @param {string} fallback Message to use when the server sent none.
	 * @return {string} The message.
	 */
	function errorMessage( error, fallback ) {
		return error && error.serverMessage ? error.serverMessage : fallback;
	}

	/**
	 * Shows the "No hints yet" row when the hints table has no other rows.
	 */
	function updateEmptyRow() {
		const tbody = document.getElementById( 'table_data' );
		tbody.querySelector( '.no-items' ).hidden =
			null !== tbody.querySelector( 'tr[data-id]' );
	}

	/**
	 * Adds a saved hint to the top of the hints table.
	 *
	 * The row is a copy of the template row that the PHP code prints, so both
	 * use the same markup. textContent never parses HTML.
	 *
	 * @param {Object} hint The hint from an AJAX response.
	 */
	function addHintRow( hint ) {
		const template = document.getElementById(
			'resource-hints-row-template'
		);
		const row = template.content.querySelector( 'tr' ).cloneNode( true );
		const field = function ( name ) {
			return row.querySelector( '[data-field="' + name + '"]' );
		};

		row.dataset.id = hint.id;
		row.querySelectorAll( '[data-id]' ).forEach( function ( element ) {
			element.dataset.id = hint.id;
		} );

		field( 'href' ).textContent = hint.href;
		field( 'rel' ).textContent = hint.rel;
		field( 'load_on' ).textContent = loadOn[ hint.load_on ] || hint.load_on;
		field( 'created' ).textContent = hint.created;

		const details = field( 'details' );
		details.textContent = '';
		[ 'as', 'crossorigin', 'type', 'media' ].forEach( function ( key ) {
			if ( hint[ key ] ) {
				const code = document.createElement( 'code' );
				code.textContent = key + '="' + hint[ key ] + '"';
				details.appendChild( code );
			}
		} );

		row.querySelector( '.resource-hints-delete' ).setAttribute(
			'aria-label',
			actionLabel( labels.delete, hint.href )
		);
		setRowEnabled( row, !! hint.enabled );

		document.getElementById( 'table_data' ).prepend( row );
		updateEmptyRow();
	}

	/**
	 * Shows a hint row as active or inactive.
	 *
	 * @param {HTMLElement} row     The table row.
	 * @param {boolean}     enabled Whether the hint is on.
	 */
	function setRowEnabled( row, enabled ) {
		const toggle = row.querySelector( '.resource-hints-toggle' );

		row.classList.toggle( 'active', enabled );
		row.classList.toggle( 'inactive', ! enabled );
		toggle.dataset.enabled = enabled ? '1' : '0';
		toggle.textContent = enabled ? i18n.turnOff : i18n.turnOn;
		toggle.setAttribute(
			'aria-label',
			actionLabel(
				enabled ? labels.turnOff : labels.turnOn,
				row.querySelector( '[data-field="href"]' ).textContent
			)
		);
		row.querySelector( '[data-field="status"]' ).textContent = enabled
			? i18n.active
			: i18n.inactive;
	}

	/**
	 * Shows the form fields that apply to the selected hint type.
	 */
	function updateFields() {
		const rel = document.getElementById( 'rel' ).value;
		const isPreload = 'preload' === rel;
		const as = document.getElementById( 'as' );
		const asSelect = as.querySelector( 'select' );

		setVisible( as, 'prefetch' === rel || isPreload );
		setVisible(
			document.getElementById( 'crossorigin' ),
			'preconnect' === rel || 'prefetch' === rel || isPreload
		);
		setVisible( document.getElementById( 'preload-fields' ), isPreload );

		// font and fetch are valid only for preload.
		as.querySelectorAll( 'option[data-preload-only]' ).forEach(
			function ( option ) {
				option.disabled = ! isPreload;
			}
		);

		const selected = asSelect.options[ asSelect.selectedIndex ];
		if ( ! isPreload && selected && selected.dataset.preloadOnly ) {
			asSelect.value = '';
		}
	}

	/**
	 * Scans the front page and lists the suggested preconnect hints.
	 *
	 * @param {boolean} refresh Whether to scan again instead of using the last scan.
	 */
	function scan( refresh ) {
		const status = document.getElementById( 'resource-hints-scan-status' );
		const error = document.getElementById( 'resource-hints-scan-error' );
		const table = document.getElementById(
			'resource-hints-suggestions-table'
		);
		const buttons = document.querySelectorAll(
			'#resource-hints-scan, #resource-hints-rescan'
		);
		const setDisabled = function ( disabled ) {
			buttons.forEach( function ( button ) {
				setBusy( button, disabled );
			} );
		};

		error.hidden = true;
		status.textContent = i18n.scanning;
		setDisabled( true );

		post( 'resource_hints_scan', { refresh: refresh ? 1 : 0 } )
			.then( function ( response ) {
				const suggestions = response.data.suggestions;
				const tbody = table.querySelector( 'tbody' );
				tbody.textContent = '';

				suggestions.forEach( function ( suggestion ) {
					const row = document.createElement( 'tr' );
					const origin = document.createElement( 'td' );
					origin.textContent = suggestion.origin;
					const types = document.createElement( 'td' );
					types.textContent = suggestion.types.join( ', ' );
					const actions = document.createElement( 'td' );
					const add = document.createElement( 'button' );
					add.type = 'button';
					add.className =
						'button button-small resource-hints-add-suggestion';
					add.textContent = i18n.addPreconnect;
					add.setAttribute(
						'aria-label',
						actionLabel( labels.addPreconnect, suggestion.origin )
					);
					add.dataset.origin = suggestion.origin;
					add.dataset.crossorigin = suggestion.crossorigin;
					actions.appendChild( add );
					row.appendChild( origin );
					row.appendChild( types );
					row.appendChild( actions );
					tbody.appendChild( row );
				} );

				table.hidden = 0 === suggestions.length;
				status.textContent =
					i18n.scannedAt.replace( '%s', response.data.scanned_at ) +
					( suggestions.length ? '' : ' ' + i18n.noSuggestions );
				document.getElementById( 'resource-hints-rescan' ).hidden =
					false;
			} )
			.catch( function ( err ) {
				status.textContent = '';
				error.querySelector( 'p' ).textContent = errorMessage(
					err,
					i18n.scanFailed
				);
				error.hidden = false;
			} )
			.finally( function () {
				setDisabled( false );
			} );
	}

	/**
	 * Saves a new hint from the form, and adds it to the table.
	 *
	 * @param {SubmitEvent} event The submit event.
	 */
	function submitHint( event ) {
		event.preventDefault();

		const form = getForm();
		const submit = form.querySelector( '[type="submit"]' );

		// Stop a second click from saving the same hint twice.
		if ( isBusy( submit ) ) {
			return;
		}
		setBusy( submit, true );

		const notice = form.querySelector( '.resource-hints-error' );
		const value = function ( name ) {
			return form.querySelector( '[name="' + name + '"]' ).value;
		};

		post( 'resource_hints_form', {
			rel: value( 'rel' ),
			as: value( 'as' ),
			crossorigin: value( 'crossorigin' ),
			href: value( 'href' ),
			type: value( 'type' ),
			media: value( 'media' ),
			load_on: value( 'load_on' ),
		} )
			.then( function ( response ) {
				notice.hidden = true;
				addHintRow( response.data );
				speak( i18n.added );
			} )
			.catch( function ( err ) {
				notice.querySelector( 'p' ).textContent = errorMessage(
					err,
					i18n.saveFailed
				);
				notice.hidden = false;
			} )
			.finally( function () {
				setBusy( submit, false );
			} );
	}

	// Turns a hint on or off.
	on(
		'click',
		'.resource-hints-table .resource-hints-toggle',
		function ( button ) {
			if ( isBusy( button ) ) {
				return;
			}

			const row = button.closest( 'tr' );
			const enable = '1' !== button.dataset.enabled;

			setBusy( button, true );

			post( 'resource_hints_toggle', {
				id: button.dataset.id,
				status: enable ? 1 : 0,
			} )
				.then( function () {
					setRowEnabled( row, enable );
					speak( enable ? i18n.turnedOn : i18n.turnedOff );
				} )
				.catch( function () {
					// eslint-disable-next-line no-alert -- The table row has no place for an error notice.
					window.alert( i18n.toggleFailed );
				} )
				.finally( function () {
					setBusy( button, false );
				} );
		}
	);

	// Deletes a hint.
	on(
		'click',
		'.resource-hints-table .resource-hints-delete',
		function ( button ) {
			if ( isBusy( button ) ) {
				return;
			}

			// eslint-disable-next-line no-alert -- Ask before deleting, as WordPress core screens do.
			if ( ! window.confirm( i18n.confirmDelete ) ) {
				return;
			}

			setBusy( button, true );

			post( 'resource_hints_delete', { id: button.dataset.id } )
				.then( function () {
					const row = button.closest( 'tr' );

					focusNearbyRow(
						row,
						'.resource-hints-toggle',
						document.getElementById( 'resource-hints-list-heading' )
					);
					row.remove();
					updateEmptyRow();
					speak( i18n.deleted );
				} )
				.catch( function () {
					setBusy( button, false );
					// eslint-disable-next-line no-alert -- The table row has no place for an error notice.
					window.alert( i18n.deleteFailed );
				} );
		}
	);

	on( 'click', '#resource-hints-scan', function ( button ) {
		if ( ! isBusy( button ) ) {
			scan( false );
		}
	} );

	on( 'click', '#resource-hints-rescan', function ( button ) {
		if ( ! isBusy( button ) ) {
			scan( true );
		}
	} );

	// Adds a suggested preconnect hint.
	on( 'click', '.resource-hints-add-suggestion', function ( button ) {
		if ( isBusy( button ) ) {
			return;
		}
		setBusy( button, true );

		post( 'resource_hints_form', {
			rel: 'preconnect',
			href: button.dataset.origin,
			crossorigin: button.dataset.crossorigin,
			load_on: 'all',
		} )
			.then( function ( response ) {
				const row = button.closest( 'tr' );

				addHintRow( response.data );
				focusNearbyRow(
					row,
					'.resource-hints-add-suggestion',
					document.getElementById( 'resource-hints-rescan' )
				);
				row.remove();
				speak( i18n.added );
			} )
			.catch( function ( err ) {
				setBusy( button, false );
				// eslint-disable-next-line no-alert -- The suggestions table has no place for an error notice.
				window.alert( errorMessage( err, i18n.saveFailed ) );
			} );
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		document
			.getElementById( 'rel' )
			.addEventListener( 'change', updateFields );
		updateFields();

		getForm().addEventListener( 'submit', submitHint );
	} );
} )();
