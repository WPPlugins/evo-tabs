(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;

	function create(root, announce) {
		var active = null;
		var opener = null;

		function focusable(container) {
			return Array.prototype.slice.call(container.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'));
		}

		function close() {
			if (!active) { return; }
			active.classList.remove('is-open');
			active.setAttribute('aria-hidden', 'true');
			var previous = opener;
			active = null;
			opener = null;
			if (previous && typeof previous.focus === 'function') { previous.focus(); }
			announce(__( 'Panel closed', 'evo-tabs' ));
		}

		function handle(event) {
			if (!active) { return; }
			if (event.key === 'Escape') {
				event.preventDefault();
				close();
				return;
			}
			if (event.key !== 'Tab') { return; }
			var items = focusable(active);
			if (!items.length) { event.preventDefault(); active.focus(); return; }
			var first = items[0];
			var last = items[items.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}

		function open(selector, trigger) {
			close();
			active = root.querySelector(selector);
			if (!active) { return; }
			opener = trigger;
			active.classList.add('is-open');
			active.setAttribute('aria-hidden', 'false');
			var items = focusable(active);
			(items[0] || active).focus();
			announce(__( 'Panel opened', 'evo-tabs' ));
		}

		global.addEventListener('keydown', handle);
		return {
			open: open,
			close: close,
			isOpen: function () { return !!active; },
			detach: function () { global.removeEventListener('keydown', handle); }
		};
	}

	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.DrawerController = { create: create };
}(window));

