/* OfflineOps-Clothing — province/city cascade for classic checkout.
 *
 * Progressive enhancement: the city field stays a plain text input on the
 * server, and this script swaps it for a dropdown fed by window.ooIranCities
 * once a province is chosen. With JavaScript off — or on the block checkout,
 * whose DOM this does not recognise — the city simply remains a text field.
 *
 * WooCommerce 11 enhances the province select with selectWoo, so the cascade
 * listens through jQuery when it is on the page (select2 fires province
 * changes with jQuery's trigger, which native listeners never see) and keeps
 * the select2 pill in sync after every repopulate.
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
		// Woo 11 enhances every visible select.state_select with selectWoo and
		// reads the empty-selection prompt from data-placeholder (see its
		// country-select.min.js). Without it select2 renders the empty value as
		// a blank pill collapsed to its padding — the province field looks
		// fine only because Woo renders data-placeholder on it server-side.
		// aria-required carries Woo's required styling over from the input.
		select.setAttribute('data-placeholder', PICK_CITY);
		select.setAttribute('data-label', 'شهر');
		if (city.getAttribute('aria-required')) {
			select.setAttribute('aria-required', city.getAttribute('aria-required'));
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

			resync();
		}

		// select2 keeps its own rendered copy of the selection. Repopulating the
		// options leaves that copy stale — the pill would keep showing the
		// previous province's city, or nothing — so tell it to re-read the
		// control. Namespaced, so our own change binding does not re-enter.
		function resync() {
			var $ = window.jQuery;
			if ($ && $.fn.selectWoo && $(select).data('select2')) {
				$(select).trigger('change.select2');
			}
		}

		function onChange() {
			current = '';
			populate();
		}

		if (window.jQuery && window.jQuery.fn.on) {
			// select2 pushes province changes through jQuery's trigger, which
			// never reaches native listeners; a jQuery-bound handler receives
			// that and real user events alike.
			window.jQuery(state).on('change', onChange);
		} else {
			state.addEventListener('change', onChange);
		}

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
