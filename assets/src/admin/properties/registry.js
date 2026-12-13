(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;
	var controls = {};
	var frozen = false;
	function hydrate(schema) {
		if (!schema || !schema.registryRevision || !schema.properties) { throw new Error(__( 'Property schema is unavailable.', 'evo-tabs' )); }
		frozen = true;
		return {
			revision: schema.registryRevision,
			all: function () { return schema.properties; },
			groupsFor: function (selection, panel) {
				if (!selection || selection.type !== 'navigation') { return {}; }
				return Object.keys(schema.properties).reduce(function (groups, key) {
					var definition = schema.properties[key];
					if (definition.editorHidden || (panel && definition.panel !== panel)) { return groups; }
					groups[definition.group] = groups[definition.group] || [];
					groups[definition.group].push(definition);
					return groups;
				}, {});
			}
		};
	}
	function registerPropertyControl(type, renderer) {
		if (frozen) { throw new Error(__( 'Property control registry is frozen.', 'evo-tabs' )); }
		if (controls[type]) { throw new Error(global.EvoTabsI18n.sprintf(__( 'Duplicate property control: %s', 'evo-tabs' ), type)); }
		controls[type] = renderer;
	}
	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.PropertyRegistry = { hydrate: hydrate, controls: controls };
	global.evoTabs = global.evoTabs || {};
	global.evoTabs.registerPropertyControl = registerPropertyControl;
}(window));
