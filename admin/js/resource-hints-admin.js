(function( $ ) {
	'use strict';

	/**
	 * All of the code for your admin-facing JavaScript source
	 * should reside in this file.
	 *
	 * Note: It has been assumed you will write jQuery code here, so the
	 * $ function reference has been prepared for usage within the scope
	 * of this function.
	 *
	 * This enables you to define handlers, for when the DOM is ready:
	 *
	 * $(function() {
	 *
	 * });
	 *
	 * When the window is loaded:
	 *
	 * $( window ).load(function() {
	 *
	 * });
	 *
	 * ...and/or other possibilities.
	 *
	 * Ideally, it is not considered best practise to attach more than a
	 * single DOM-ready or window-load handler for a particular page.
	 * Although scripts in the WordPress core, Plugins and Themes may be
	 * practising this, we should strive to set a better example in our own work.
	 */
	
	 $(document).ready(function() {
		var rel = document.getElementById("rel");

		function show() {
			var strRel = rel.options[rel.selectedIndex].value;
			if ("dns-prefetch" == strRel || "prerender" == strRel) {
				$("#as").hide();
				$("#crossorigin").hide();
			}else if("preconnect" == strRel){
				$("#as").hide();
				$("#crossorigin").show();
			}else{
				$("#as").show();
				$("#crossorigin").show();
			}
		}
		rel.onchange = show;		
	});

	$(document).ready(function() {
			
		$('.checkbox').on('click', function() {

			var checked = document.getElementById("c");
			var Unchecked = document.getElementById("u");

			let checkedurl = checked.dataset.url;
			
			let Uncheckedurl = Unchecked.dataset.url;

			var val = [];
			var Unchecked_val = [];

			$(':checkbox:checked').each(function(i) {
				val[i] = $(this).val();
			});
			$.ajax({
				method: "POST",
				url: checkedurl,
				data: {
					checked_id: val
				}
			});

			$("input:checkbox:not(:checked)").each(function(i) {
				Unchecked_val[i] = $(this).val();
			});
			$.ajax({
				method: "POST",
				url: Uncheckedurl,
				data: {
					Unchecked_id: Unchecked_val
				}
			});

		});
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
					action : 'resource_hints_form',
					nonce : resource_hints_form_id.querySelector('[ name="resource_hints_nonce"]').value,
				},
				success: function (data) {                    
					var html = '<tr>';
					html += '<td><label class=resource-hints-switch><input type=checkbox class=checkbox name=checkbox id=check_all checked><div class=resource-hints-slider></div></label></td>';
					html += '<td>'+data.data.rel+'</td>';
					html += '<td>'+data.data.as+'</td>';
					html += '<td>'+data.data.crossorigin+'</td>';
					html += '<td>'+data.data.href+'</td>';
					html += '<td>'+data.data.date+'</td>';
					html += '</tr>';
				
					$('#table_data').prepend(html);					
					
				}
			})

		});

	});



})( jQuery );
