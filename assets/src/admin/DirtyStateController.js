(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;

	function create(store) {
		function isDirty() {
			return !!store.getState().ui.dirty;
		}

		function confirmLeave(message) {
			return !isDirty() || global.confirm(message || __( 'Discard unsaved EVO Tabs changes?', 'evo-tabs' ));
		}

		function beforeUnload(event) {
			if (!isDirty()) { return; }
			event.preventDefault();
			event.returnValue = '';
		}

		global.addEventListener('beforeunload', beforeUnload);

		return {
			mark: function (path, value) { store.dispatch({ type: 'DRAFT_PATCH', path: path, value: value }); },
			clear: function () { store.dispatch({ type: 'SAVED' }); },
			isDirty: isDirty,
			confirmLeave: confirmLeave,
			detach: function () { global.removeEventListener('beforeunload', beforeUnload); }
		};
	}

	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.DirtyStateController = { create: create };
}(window));

