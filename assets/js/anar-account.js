/* OfflineOps × Anar account merge — move WooCommerce endpoint tabs into the
 * Anar panel. The server renders each endpoint into the hidden container the
 * PHP appends after the panel; this script lifts them in as extra tabs. Anar's
 * own CSS styles the buttons and views, so nothing here restyles anything —
 * only the layout fixes the merged WooCommerce markup needs live in
 * anar-account.css.
 */
(function () {
	'use strict';

	function merge() {
		var src = document.querySelector('.oo-anar-merge');
		var panel = document.querySelector('.anar-panel');
		if (!src || !panel || panel.dataset.ooMerged) {
			return !!src && !!panel;
		}
		var nav = panel.querySelector('.anar-panel__nav');
		var main = panel.querySelector('.anar-panel__main');
		if (!nav || !main) {
			return false;
		}
		panel.dataset.ooMerged = '1';

		// Same toggle Anar's own script uses, so mixed tabs stay in sync.
		function activate(name) {
			panel.querySelectorAll('[data-anar-tab]').forEach(function (button) {
				var active = button.dataset.anarTab === name;
				button.classList.toggle('is-active', active);
				if (active) {
					button.setAttribute('aria-current', 'page');
				} else {
					button.removeAttribute('aria-current');
				}
			});
			panel.querySelectorAll('[data-anar-view]').forEach(function (view) {
				var active = view.dataset.anarView === name;
				view.hidden = !active;
				view.classList.toggle('is-active', active);
			});
		}

		// Notices first, above every view, so they survive tab switches.
		var notices = src.querySelector('.oo-anar-merge__notices');
		if (notices && notices.innerHTML.trim()) {
			notices.removeAttribute('hidden');
			notices.classList.add('oo-anar-merge__notices--live');
			main.insertBefore(notices, main.firstChild);
		}

		var sections = src.querySelectorAll('section[data-oo-ep]');
		var active = src.getAttribute('data-oo-active') || '';
		var landing = '';

		sections.forEach(function (section) {
			var key = section.getAttribute('data-oo-ep');
			var parent = section.getAttribute('data-oo-parent') || '';
			var label = section.getAttribute('data-oo-label') || '';
			var icon = section.getAttribute('data-oo-icon') || '';

			var view = document.createElement('div');
			view.className = 'anar-panel__view oo-anar-merge__view';
			view.setAttribute('data-anar-view', 'oo-' + key);
			view.hidden = true;
			view.innerHTML = section.innerHTML;
			main.appendChild(view);

			if (label) {
				var button = document.createElement('button');
				button.type = 'button';
				button.setAttribute('data-anar-tab', 'oo-' + key);
				var glyph = document.createElement('span');
				glyph.setAttribute('aria-hidden', 'true');
				glyph.textContent = icon;
				button.appendChild(glyph);
				button.appendChild(document.createTextNode(label));
				nav.appendChild(button);
				button.addEventListener('click', function () {
					activate('oo-' + key);
				});
			}

			if (active === key || (parent && active === parent && !landing)) {
				landing = parent ? 'oo-' + parent : 'oo-' + key;
				if (parent) {
					// Sub-endpoint (order view, add payment method): highlight
					// the parent tab but show the sub-endpoint's own view.
					activate(landing);
					var parentView = panel.querySelector('[data-anar-view="' + landing + '"]');
					if (parentView) {
						parentView.hidden = true;
						parentView.classList.remove('is-active');
					}
					view.hidden = false;
					view.classList.add('is-active');
				}
			}
		});

		if (landing && active) {
			activate(landing);
			if (active !== landing.replace(/^oo-/, '')) {
				// Re-show the right view for sub-endpoints after activate().
				var match = src.querySelector('section[data-oo-ep="' + active + '"]');
				if (match && match.getAttribute('data-oo-parent')) {
					var subView = panel.querySelector('[data-anar-view="oo-' + active + '"]');
					var mainView = panel.querySelector('[data-anar-view="' + landing + '"]');
					if (mainView) {
						mainView.hidden = true;
						mainView.classList.remove('is-active');
					}
					if (subView) {
						subView.hidden = false;
						subView.classList.add('is-active');
					}
				}
			}
		}

		return true;
	}

	if (!merge()) {
		// Anar's script is deferred too; whichever runs first, the panel is
		// in the DOM at parse time. A couple of retries cover load order.
		document.addEventListener('DOMContentLoaded', function () {
			merge();
		});
		window.setTimeout(function () {
			merge();
		}, 300);
	}
})();