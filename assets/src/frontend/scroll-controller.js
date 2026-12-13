(function (global) {
	'use strict';

	var __ = global.EvoTabsI18n.__;
	var sectionGap = 8;

	function create(root, offset, active, a11y, focusMode) {
		var navigationId = 0;

		function nativeTab(hash) {
			return Array.prototype.find.call(document.querySelectorAll('.woocommerce-tabs ul.tabs a,.woocommerce-tabs ul.wc-tabs a'), function (tab) {
				return tab.hash === hash || tab.getAttribute('href') === hash;
			});
		}

		function cancel() {
			navigationId++;
		}

		function navigate(id, source) {
			var hash = '#' + id;
			var preview = root.closest('[data-native-preview]');
			var target = preview ? preview.querySelector(hash) : document.getElementById(id);
			if (!target) {
				a11y.announce(__( 'That product section is unavailable.', 'evo-tabs' ));
				return;
			}

			var event = new CustomEvent('evo-tabs:before-navigate', { cancelable: true, detail: { sectionId: id, source: source } });
			if (!root.dispatchEvent(event)) { return; }

			cancel();
			var currentNavigation = navigationId;
			var tab = preview ? null : nativeTab(hash);
			// Re-activating an open WooCommerce panel can trigger another theme scroll.
			if (tab && !(tab.getAttribute('aria-selected') === 'true' && target.getClientRects().length)) {
				tab.click();
			}

			requestAnimationFrame(function () {
				requestAnimationFrame(function () {
					if (currentNavigation !== navigationId) { return; }
					var behavior = global.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';

					if (preview) {
						var scroller = preview.closest('.evo-tabs-admin__preview--native');
						if (scroller) {
							var previewTop = target.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop - root.offsetHeight - sectionGap;
							scroller.scrollTo({ top: Math.max(0, previewTop), behavior: behavior });
						}
					} else {
						var top = target.getBoundingClientRect().top + global.scrollY - offset() - sectionGap;
						global.scrollTo({ top: Math.max(0, top), behavior: behavior });
						history.replaceState(null, '', hash);
					}

					active.activate(id, 'click');
					var focused = source === 'keyboard' && a11y.focusTarget(target, focusMode || 'heading');
					root.dispatchEvent(new CustomEvent('evo-tabs:after-navigate', { detail: { sectionId: id, focused: focused } }));
				});
			});
		}

		return { navigate: navigate, cancel: cancel };
	}

	global.EvoTabsFrontend = global.EvoTabsFrontend || {};
	global.EvoTabsFrontend.ScrollController = { create: create };
}(window));
