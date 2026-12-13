(function (global) {
	'use strict';

	function clone(value) {
		if (typeof value === 'undefined') { return undefined; }
		return JSON.parse(JSON.stringify(value));
	}

	function replacePath(source, path, value) {
		var result = clone(source);
		var target = result;
		var parts = path.split('.');
		parts.slice(0, -1).forEach(function (part, index) {
			var nextPart = parts[index + 1];
			var nextIsIndex = /^\d+$/.test(nextPart);
			var existing = target[part];
			if (!existing || typeof existing !== 'object' || (Array.isArray(existing) && !nextIsIndex)) {
				target[part] = nextIsIndex ? [] : {};
			}
			target = target[part];
		});
		target[parts[parts.length - 1]] = value;
		return result;
	}
	function removePath(source, path) {
		var result = clone(source), parts = path.split('.'), target = result;
		parts.slice(0, -1).forEach(function (part) { target = target && target[part]; });
		if (target) { delete target[parts[parts.length - 1]]; }
		return result;
	}
	function moveCollection(source, path, from, to) {
		var collection = path.split('.').reduce(function (value, part) { return value && value[part]; }, source);
		if (!Array.isArray(collection) || from < 0 || to < 0 || from >= collection.length || to >= collection.length) { return source; }
		var moved = collection.slice(), item = moved.splice(from, 1)[0];
		moved.splice(to, 0, item);
		return replacePath(source, path, moved);
	}

	function create(initialState) {
		var state = clone(initialState);
		var listeners = [];
		var undo = [];
		var redo = [];

		function notify(action) {
			listeners.slice().forEach(function (listener) { listener(state, action); });
		}

		function patch(path, value) {
			var before = path.split('.').reduce(function (current, part) {
				return current && current[part];
			}, state);
			if (JSON.stringify(before) === JSON.stringify(value)) { return; }
			undo.push({ path: path, before: clone(before), after: clone(value) });
			if (undo.length > 50) { undo.shift(); }
			redo = [];
			state = replacePath(state, path, value);
			state.ui.dirty = true;
		}

		function dispatch(action) {
			switch (action.type) {
				case 'BOOTSTRAP_LOADING':
					state.ui.bootstrapStatus = 'loading';
					state.ui.bootstrapError = null;
					break;
				case 'BOOTSTRAP_SUCCESS':
					state.boot = action.data;
					state.product = action.data.products.length ? action.data.products[0] : null;
					state.draft = clone(action.data.settings);
					state.saved = clone(action.data.settings);
					state.ui.bootstrapStatus = 'ready';
					state.ui.bootstrapError = null;
					break;
				case 'BOOTSTRAP_ERROR':
					state.ui.bootstrapStatus = 'error';
					state.ui.bootstrapError = action.message;
					break;
				case 'ROUTE_SET':
					state = replacePath(state, 'route', action.route);
					break;
				case 'PRODUCT_SET':
					state = replacePath(state, 'product', action.product);
					state = replacePath(state, 'selection', { type: 'navigation', id: null });
					break;
				case 'DEVICE_SET':
					state = replacePath(state, 'preview.device', action.device);
					break;
				case 'PREVIEW_EXPERIENCE_SET':
					state = replacePath(state, 'preview.experience', action.experience);
					break;
				case 'PREVIEW_RELOAD':
					state = replacePath(state, 'preview.reload', state.preview.reload + 1);
					break;
				case 'PREVIEW_STATUS':
					state = replacePath(state, 'preview.status', action.status);
					state = replacePath(state, 'preview.error', action.error || null);
					break;
				case 'PREVIEW_CREATED':
					state = replacePath(state, 'draft.items', clone(action.items || []));
					state = replacePath(state, 'saved.items', clone(action.items || []));
					state = replacePath(state, 'preview.status', 'loading');
					state = replacePath(state, 'preview.error', null);
					break;
				case 'SELECTION_SET':
					state = replacePath(state, 'selection', action.selection);
					break;
				case 'SELECTION_CLEAR':
					state = replacePath(state, 'selection', null);
					break;
				case 'PROPERTY_TAB_SET':
					state = replacePath(state, 'properties.tab', action.tab);
					break;
				case 'DRAFT_PATCH':
					patch(action.path, action.value);
					break;
				case 'DRAFT_REMOVE':
					state = removePath(state, action.path);
					state.ui.dirty = true;
					break;
				case 'COLLECTION_MOVE':
					state = moveCollection(state, action.path, action.from, action.to);
					state.ui.dirty = true;
					break;
				case 'UNDO':
					if (undo.length) {
						var previous = undo.pop();
						state = replacePath(state, previous.path, previous.before);
						redo.push(previous);
						state.ui.dirty = true;
					}
					break;
				case 'REDO':
					if (redo.length) {
						var next = redo.pop();
						state = replacePath(state, next.path, next.after);
						undo.push(next);
						state.ui.dirty = true;
					}
					break;
				case 'SAVED':
					if (action.settings) { state.draft = clone(action.settings); }
					state.saved = clone(state.draft);
					state.ui.dirty = false;
					state.ui.saveError = null;
					undo = [];
					redo = [];
					break;
				case 'SAVE_ERROR':
					state.ui.saveError = action.message;
					break;
				case 'DISCARD':
					state.draft = clone(state.saved);
					state.ui.dirty = false;
					undo = [];
					redo = [];
					break;
			}
			notify(action);
		}

		return {
			getState: function () { return clone(state); },
			dispatch: dispatch,
			subscribe: function (listener) {
				listeners.push(listener);
				return function () { listeners = listeners.filter(function (item) { return item !== listener; }); };
			},
			history: function () { return { undo: undo.length, redo: redo.length }; }
		};
	}

	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.Store = { create: create };
}(window));
