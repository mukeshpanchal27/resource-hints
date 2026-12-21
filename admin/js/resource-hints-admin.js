/**
 * Admin screen of the Resource Hints plugin.
 *
 * Plain JavaScript, with no jQuery. resourceHintsAdmin comes from
 * wp_localize_script() in Resource_Hints_Admin::enqueue_scripts().
 */
( function () {
	'use strict';

	const { i18n, loadOn } = window.resourceHintsAdmin;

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
	 * Adds a saved hint to the top of the hints table.
	 *
	 * @param {Object} hint The hint from an AJAX response.
	 */
	function addHintRow( hint ) {
		const row = document.createElement( 'tr' );

		// Status switch.
		const cell = document.createElement( 'td' );
		const label = document.createElement( 'label' );
		label.className = 'resource-hints-switch';
		const checkbox = document.createElement( 'input' );
		checkbox.type = 'checkbox';
		checkbox.className = 'checkbox';
		checkbox.name = 'checkbox';
		checkbox.value = hint.id;
		checkbox.checked = true;
		const slider = document.createElement( 'div' );
		slider.className = 'resource-hints-slider';
		label.appendChild( checkbox );
		label.appendChild( slider );
		cell.appendChild( label );
		row.appendChild( cell );

		// Text cells. textContent never parses HTML.
		[
			'rel',
			'as',
			'crossorigin',
			'href',
			'type',
			'media',
			'load_on',
			'created',
		].forEach( function ( key ) {
			const td = document.createElement( 'td' );
			td.textContent =
				'load_on' === key ? loadOn[ hint.load_on ] : hint[ key ];
			row.appendChild( td );
		} );

		// Delete button.
		const actions = document.createElement( 'td' );
		const del = document.createElement( 'button' );
		del.type = 'button';
		del.className = 'button-link button-link-delete resource-hints-delete';
		del.dataset.id = hint.id;
		del.textContent = i18n.delete;
		actions.appendChild( del );
		row.appendChild( actions );

		document.getElementById( 'table_data' ).prepend( row );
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
				button.disabled = disabled;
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
		if ( submit.disabled ) {
			return;
		}
		submit.disabled = true;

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
			} )
			.catch( function ( err ) {
				notice.querySelector( 'p' ).textContent = errorMessage(
					err,
					i18n.saveFailed
				);
				notice.hidden = false;
			} )
			.finally( function () {
				submit.disabled = false;
			} );
	}

	// Turns a hint on or off.
	on( 'change', '.resource-hints-table .checkbox', function ( checkbox ) {
		post( 'resource_hints_toggle', {
			id: checkbox.value,
			status: checkbox.checked ? 1 : 0,
		} ).catch( function () {
			// Undo the visual change when the server did not save it.
			checkbox.checked = ! checkbox.checked;
		} );
	} );

	// Deletes a hint.
	on(
		'click',
		'.resource-hints-table .resource-hints-delete',
		function ( button ) {
			// eslint-disable-next-line no-alert -- Ask before deleting, as WordPress core screens do.
			if ( ! window.confirm( i18n.confirmDelete ) ) {
				return;
			}

			button.disabled = true;

			post( 'resource_hints_delete', { id: button.dataset.id } )
				.then( function () {
					button.closest( 'tr' ).remove();
				} )
				.catch( function () {
					button.disabled = false;
					// eslint-disable-next-line no-alert -- The table row has no place for an error notice.
					window.alert( i18n.deleteFailed );
				} );
		}
	);

	on( 'click', '#resource-hints-scan', function () {
		scan( false );
	} );

	on( 'click', '#resource-hints-rescan', function () {
		scan( true );
	} );

	// Adds a suggested preconnect hint.
	on( 'click', '.resource-hints-add-suggestion', function ( button ) {
		button.disabled = true;

		post( 'resource_hints_form', {
			rel: 'preconnect',
			href: button.dataset.origin,
			crossorigin: button.dataset.crossorigin,
			load_on: 'all',
		} )
			.then( function ( response ) {
				addHintRow( response.data );
				button.closest( 'tr' ).remove();
			} )
			.catch( function ( err ) {
				button.disabled = false;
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
