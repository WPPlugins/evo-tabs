(function (global) {
	'use strict';

	function translate(message) {
		if (global.wp && global.wp.i18n && typeof global.wp.i18n.__ === 'function') {
			return global.wp.i18n.__(message, 'evo-tabs');
		}
		return message;
	}

	function format(message) {
		var args = Array.prototype.slice.call(arguments, 1);
		if (global.wp && global.wp.i18n && typeof global.wp.i18n.sprintf === 'function') {
			return global.wp.i18n.sprintf.apply(null, [message].concat(args));
		}
		return String(message).replace(/%([0-9]+\$)?s/g, function () {
			return String(args.shift());
		});
	}

	function plural(single, plural, number) {
		if (global.wp && global.wp.i18n && typeof global.wp.i18n._n === 'function') {
			return global.wp.i18n._n(single, plural, number, 'evo-tabs');
		}
		return Number(number) === 1 ? single : plural;
	}

	global.EvoTabsI18n = { __: translate, _n: plural, sprintf: format };
}(window));
