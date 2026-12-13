(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;
	var sprintf = global.EvoTabsI18n.sprintf;

	function create(options) {
		var delays = options.delays || [1000, 2000, 4000];
		var fallback = options.fallback || null;

		function parse(response) {
			if (!response.ok) { throw new Error(sprintf(__( 'Bootstrap request failed with status %s.', 'evo-tabs' ), response.status)); }
			return response.text().then(function (body) {
				if (!body || !body.trim()) { throw new Error(__( 'Bootstrap endpoint returned an empty response.', 'evo-tabs' )); }
				try { return JSON.parse(body); }
				catch (error) { throw new Error(__( 'Bootstrap endpoint returned invalid JSON.', 'evo-tabs' )); }
			});
		}

		function request(attempt) {
			return global.fetch(options.url, {
				method: 'GET',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': options.nonce }
			}).then(function (response) {
				return parse(response);
			}).catch(function (error) {
				if (fallback && Array.isArray(fallback.products)) { return fallback; }
				if (attempt >= delays.length) { throw error; }
				return new Promise(function (resolve) {
					global.setTimeout(resolve, delays[attempt]);
				}).then(function () { return request(attempt + 1); });
			});
		}
		function save(settings) {
			var body = new global.URLSearchParams();
			body.set('action', 'evo_tabs_save_config');
			body.set('nonce', options.saveNonce);
			body.set('settings', JSON.stringify(settings));
			return global.fetch(options.ajaxUrl, {
				method: 'POST', credentials: 'same-origin', body: body
			}).then(function (response) {
				if (!response.ok) { throw new Error(sprintf(__( 'Save request failed with status %s.', 'evo-tabs' ), response.status)); }
				return response.text();
			}).then(function (text) {
				if (!text || !text.trim()) { throw new Error(__( 'WordPress returned an empty save response.', 'evo-tabs' )); }
				var payload;
				try { payload = JSON.parse(text); } catch (error) { throw new Error(__( 'WordPress returned an invalid save response.', 'evo-tabs' )); }
				if (!payload.success) { throw new Error((payload.data && payload.data.message) || __( 'WordPress rejected the settings.', 'evo-tabs' )); }
				return payload.data;
			});
		}

		return { load: function () { return request(0); }, save: save };
	}

	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.ApiClient = { create: create };
}(window));
