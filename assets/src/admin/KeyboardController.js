(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;

	function create(store, announce, actions) {
		function editable(target) {
			if (!target) { return false; }
			var tag = (target.tagName || '').toLowerCase();
			return ['input', 'textarea', 'select'].indexOf(tag) !== -1 || target.isContentEditable;
		}

		function handle(event) {
			if (editable(event.target)) { return; }
			var key = String(event.key || '').toLowerCase();
			var command = event.ctrlKey || event.metaKey;

			if (command && key === 's') {
				event.preventDefault();
				actions.save();
				announce(__( 'Save requested', 'evo-tabs' ));
			} else if (command && key === 'z' && !event.shiftKey) {
				event.preventDefault();
				store.dispatch({ type: 'UNDO' });
				announce(__( 'Undo', 'evo-tabs' ));
			} else if ((command && key === 'y') || (command && event.shiftKey && key === 'z')) {
				event.preventDefault();
				store.dispatch({ type: 'REDO' });
				announce(__( 'Redo', 'evo-tabs' ));
			} else if (['1', '2', '3'].indexOf(key) !== -1) {
				store.dispatch({ type: 'DEVICE_SET', device: { '1': 'desktop', '2': 'tablet', '3': 'mobile' }[key] });
				announce(__( 'Preview device changed', 'evo-tabs' ));
			} else if (key === 'r') {
				actions.reload();
				announce(__( 'Preview reload requested', 'evo-tabs' ));
			} else if (key === '?') {
				actions.help();
				announce(__( 'Keyboard shortcuts opened', 'evo-tabs' ));
			} else if (key === 'escape') {
				store.dispatch({ type: 'SELECTION_CLEAR' });
				announce(__( 'Selection cleared', 'evo-tabs' ));
			}
		}

		return {
			attach: function () { global.addEventListener('keydown', handle); },
			detach: function () { global.removeEventListener('keydown', handle); },
			handle: handle
		};
	}

	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.KeyboardController = { create: create };
}(window));

