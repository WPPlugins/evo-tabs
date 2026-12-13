(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;

	function create(options) {
		var controller = null;
		var revision = 0;

		function load(productId, config) {
			revision += 1;
			var requestRevision = revision;
			if (controller) { controller.abort(); }
			controller = typeof AbortController === 'function' ? new AbortController() : null;

			return fetch(options.restUrl + '/admin/preview-model', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': options.nonce
				},
				body: JSON.stringify({ productId: productId, config: config }),
				signal: controller ? controller.signal : undefined
			}).then(function (response) {
				return response.json().catch(function () { return {}; }).then(function (data) {
					if (!response.ok) {
						var error = new Error(data.message || __( 'The interactive preview could not be generated.', 'evo-tabs' ));
						error.status = response.status;
						throw error;
					}
					if (requestRevision !== revision) {
						var stale = new Error(__( 'A newer preview request replaced this response.', 'evo-tabs' ));
						stale.stale = true;
						throw stale;
					}
					return data;
				});
			});
		}

		function cancel() {
			revision += 1;
			if (controller) { controller.abort(); controller = null; }
		}

		return { load: load, cancel: cancel };
	}

	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.NativePreviewClient = { create: create };
}(window));
