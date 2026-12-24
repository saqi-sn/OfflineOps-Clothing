/* OfflineOps-Clothing — province/city cascade for classic checkout.
 *
 * Progressive enhancement, deliberately tiny and dependency-free (no jQuery):
 * the city field stays a plain text input on the server, and this script
 * swaps it for a dropdown fed by window.ooIranCities once a province is
 * chosen. With JavaScript off — or on the block checkout, whose DOM this
 * does not recognise — the city simply remains a text field.
 *
 * Loaded only on checkout and the My Account address endpoints, only when
 * the theme's province/city setting is on and Persian WooCommerce is not
 * already running its own cascade (see inc/iran-checkout.php).
 */
(function () {
	'use strict';

	if (!window.ooIranCities) {
		return;
	}

	var PICK_CITY = 'یک شهر انتخاب کنید';
	var PICK_STATE_FIRST = '— ابتدا استان را انتخاب کنید —';

	function enhance(type) {
		var state = document.getElementById(type + '_state');
		var city = document.getElementById(type + '_city');

		if (!state || !city || 'INPUT' !== city.tagName || 'SELECT' === city.tagName) {
			return; // Already a select, or not the classic field we know.
		}
		if (!state.options || state.options.length < 2) {
			return; // State is a text input (non-IR country), not our province list.
		}

		var current = city.value || '';

		var select = document.createElement('select');
		select.id = city.id;
		select.name = city.name;
		select.className = (city.className + ' state_select').replace(/\s+/g, ' ').trim();
		if (city.required) {
			select.required = true;
		}
		city.parentNode.replaceChild(select, city);

		function populate() {
			var code = state.value;
			var names = code && window.ooIranCities[code] ? window.ooIranCities[code] : null;

			select.textContent = '';

			var placeholder = document.createElement('option');
			placeholder.value = '';
			placeholder.textContent = names ? PICK_CITY : PICK_STATE_FIRST;
			select.appendChild(placeholder);

			if (names) {
				for (var i = 0; i < names.length; i++) {
					var option = document.createElement('option');
					option.value = names[i];
					option.textContent = names[i];
					select.appendChild(option);
				}
			}

			// Restore a value the server re-rendered (validation errors, saved
			// addresses) when it still belongs to the chosen province.
			if (current) {
				select.value = current;
				if (select.value !== current) {
					select.value = '';
				}
			}
		}

		state.addEventListener('change', function () {
			current = '';
			populate();
		});

		populate();
	}

	function init() {
		enhance('billing');
		enhance('shipping');
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
