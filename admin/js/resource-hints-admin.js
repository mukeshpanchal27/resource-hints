(function( $ ) {
	'use strict';

	
	 $(document).ready(function() {
		var rel = document.getElementById("rel");

		function show() {
			var strRel = rel.options[rel.selectedIndex].value;
			var isPreload = 'preload' === strRel;

			$('#as').toggle( 'prefetch' === strRel || isPreload );
			$('#crossorigin').toggle( 'preconnect' === strRel || 'prefetch' === strRel || isPreload );
			$('#preload-fields').toggle( isPreload );

			// font and fetch are valid only for preload.
			$('#as option[data-preload-only]').prop( 'disabled', ! isPreload );
			if ( ! isPreload && $('#as select option:selected').is('[data-preload-only]') ) {
				$('#as select').val('');
			}
		}
		rel.onchange = show;
		show();		
	});

	$(document).ready(function() {
		var form = document.getElementById('resource_hints_form_id');

		// Delegated, so rows added after page load also work.
		$(document).on('change', '.resource-hints-table .checkbox', function() {
			var checkbox = this;

			$.post(form.dataset.url, {
				action: 'resource_hints_toggle',
				nonce: form.querySelector('[name="resource_hints_nonce"]').value,
				id: checkbox.value,
				status: checkbox.checked ? 1 : 0
			}).fail(function() {
				// Undo the visual change when the server did not save it.
				checkbox.checked = ! checkbox.checked;
			});
		});

		// Delegated, so rows added after page load also work.
		$(document).on('click', '.resource-hints-table .resource-hints-delete', function() {
			var button = this;

			if ( ! window.confirm( resourceHintsAdmin.i18n.confirmDelete ) ) {
				return;
			}

			button.disabled = true;

			$.post(form.dataset.url, {
				action: 'resource_hints_delete',
				nonce: form.querySelector('[name="resource_hints_nonce"]').value,
				id: button.dataset.id
			}).done(function() {
				$(button).closest('tr').remove();
			}).fail(function() {
				button.disabled = false;
				window.alert( resourceHintsAdmin.i18n.deleteFailed );
			});
		});
	});
	

	/**
	 * Adds a saved hint to the top of the hints table.
	 *
	 * @param {Object} hint The hint from an AJAX response.
	 */
	function addHintRow( hint ) {
		var row = document.createElement('tr');

		// Status switch.
		var cell = document.createElement('td');
		var label = document.createElement('label');
		label.className = 'resource-hints-switch';
		var checkbox = document.createElement('input');
		checkbox.type = 'checkbox';
		checkbox.className = 'checkbox';
		checkbox.name = 'checkbox';
		checkbox.value = hint.id;
		checkbox.checked = true;
		var slider = document.createElement('div');
		slider.className = 'resource-hints-slider';
		label.appendChild(checkbox);
		label.appendChild(slider);
		cell.appendChild(label);
		row.appendChild(cell);

		// Text cells. textContent never parses HTML.
		['rel', 'as', 'crossorigin', 'href', 'type', 'media', 'load_on', 'created'].forEach(function(key) {
			var td = document.createElement('td');
			td.textContent = 'load_on' === key ? resourceHintsAdmin.loadOn[ hint.load_on ] : hint[key];
			row.appendChild(td);
		});

		// Delete button.
		var actions = document.createElement('td');
		var del = document.createElement('button');
		del.type = 'button';
		del.className = 'button-link button-link-delete resource-hints-delete';
		del.dataset.id = hint.id;
		del.textContent = resourceHintsAdmin.i18n.delete;
		actions.appendChild(del);
		row.appendChild(actions);

		document.getElementById('table_data').prepend(row);
	}

	/**
	 * Posts an AJAX action with the plugin nonce.
	 *
	 * @param {string} action The action name.
	 * @param {Object} data   More POST fields.
	 * @return {jqXHR} The request.
	 */
	function post( action, data ) {
		var form = document.getElementById('resource_hints_form_id');

		return $.post( form.dataset.url, $.extend( {
			action: action,
			nonce: form.querySelector('[name="resource_hints_nonce"]').value
		}, data ) );
	}

	/**
	 * Returns the error message of a failed AJAX request.
	 *
	 * @param {jqXHR}  xhr      The request.
	 * @param {string} fallback Message to use when the response has none.
	 * @return {string} The message.
	 */
	function errorMessage( xhr, fallback ) {
		return xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
			? xhr.responseJSON.data.message
			: fallback;
	}

	/**
	 * Scans the front page and lists the suggested preconnect hints.
	 *
	 * @param {boolean} refresh Whether to scan again instead of using the last scan.
	 */
	function scan( refresh ) {
		var status = document.getElementById('resource-hints-scan-status');
		var error = document.getElementById('resource-hints-scan-error');
		var table = document.getElementById('resource-hints-suggestions-table');
		var buttons = $('#resource-hints-scan, #resource-hints-rescan');

		error.hidden = true;
		status.textContent = resourceHintsAdmin.i18n.scanning;
		buttons.prop('disabled', true);

		post( 'resource_hints_scan', { refresh: refresh ? 1 : 0 } ).done( function( response ) {
			var tbody = table.querySelector('tbody');
			tbody.textContent = '';

			response.data.suggestions.forEach( function( suggestion ) {
				var row = document.createElement('tr');
				var origin = document.createElement('td');
				origin.textContent = suggestion.origin;
				var types = document.createElement('td');
				types.textContent = suggestion.types.join(', ');
				var actions = document.createElement('td');
				var add = document.createElement('button');
				add.type = 'button';
				add.className = 'button button-small resource-hints-add-suggestion';
				add.textContent = resourceHintsAdmin.i18n.addPreconnect;
				add.dataset.origin = suggestion.origin;
				add.dataset.crossorigin = suggestion.crossorigin;
				actions.appendChild(add);
				row.appendChild(origin);
				row.appendChild(types);
				row.appendChild(actions);
				tbody.appendChild(row);
			} );

			table.hidden = 0 === response.data.suggestions.length;
			status.textContent = resourceHintsAdmin.i18n.scannedAt.replace( '%s', response.data.scanned_at ) +
				( response.data.suggestions.length ? '' : ' ' + resourceHintsAdmin.i18n.noSuggestions );
			document.getElementById('resource-hints-rescan').hidden = false;
		} ).fail( function( xhr ) {
			status.textContent = '';
			error.querySelector('p').textContent = errorMessage( xhr, resourceHintsAdmin.i18n.scanFailed );
			error.hidden = false;
		} ).always( function() {
			buttons.prop('disabled', false);
		} );
	}

	$(document).on('click', '#resource-hints-scan', function() {
		scan( false );
	});

	$(document).on('click', '#resource-hints-rescan', function() {
		scan( true );
	});

	$(document).on('click', '.resource-hints-add-suggestion', function() {
		var button = this;
		button.disabled = true;

		post( 'resource_hints_form', {
			rel: 'preconnect',
			href: button.dataset.origin,
			crossorigin: button.dataset.crossorigin,
			load_on: 'all'
		} ).done( function( response ) {
			addHintRow( response.data );
			$(button).closest('tr').remove();
		} ).fail( function( xhr ) {
			button.disabled = false;
			window.alert( errorMessage( xhr, resourceHintsAdmin.i18n.saveFailed ) );
		} );
	});

	document.addEventListener('DOMContentLoaded',function(){
		let resource_hints_form_id = document.getElementById('resource_hints_form_id');
		
		resource_hints_form_id.addEventListener('submit',(e) => {
			e.preventDefault();

			let resource_hints_form_idurl = resource_hints_form_id.dataset.url;			
		
			$.ajax({
				url:resource_hints_form_idurl,
				method : 'post',
				async: false,	
				data : {
					rel : resource_hints_form_id.querySelector('[ name="rel"]').value,
					as : resource_hints_form_id.querySelector('[ name="as"]').value,
					crossorigin : resource_hints_form_id.querySelector('[ name="crossorigin"]').value,
					href: resource_hints_form_id.querySelector('[ name="href"]').value,
					type: resource_hints_form_id.querySelector('[ name="type"]').value,
					media: resource_hints_form_id.querySelector('[ name="media"]').value,
					load_on: resource_hints_form_id.querySelector('[ name="load_on"]').value,
					action : 'resource_hints_form',
					nonce : resource_hints_form_id.querySelector('[ name="resource_hints_nonce"]').value,
				},
				error: function (xhr) {
					var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
						? xhr.responseJSON.data.message
						: resourceHintsAdmin.i18n.saveFailed;
					var notice = resource_hints_form_id.querySelector('.resource-hints-error');
					notice.querySelector('p').textContent = message;
					notice.hidden = false;
				},
				success: function (response) {
					if ( ! response.success ) {
						return;
					}

					resource_hints_form_id.querySelector('.resource-hints-error').hidden = true;
					addHintRow( response.data );
				}
			})

		});

	});



})( jQuery );
