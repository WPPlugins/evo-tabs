(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;
	var sprintf = global.EvoTabsI18n.sprintf;
	function escape(value) { return String(value).replace(/[&<>'"]/g, function (character) { return ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'})[character]; }); }
	function getPath(source, path) { return path.split('.').reduce(function (value, part) { return value && typeof value === 'object' ? value[part] : undefined; }, source); }
	function hasPath(source, path) { return typeof getPath(source, path) !== 'undefined'; }
	function pickerColor(value) { return typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value) ? value : '#ffffff'; }
	function isVisible(definition, state) {
		var condition = definition.visibleWhen;
		var values = state.globalDraft || state.draft || {};
		function matches(rule) {
			var actual;
			if (!rule) { return true; }
			if (Array.isArray(rule.all)) { return rule.all.every(matches); }
			if (Array.isArray(rule.any)) { return rule.any.some(matches); }
			if (!rule.path) { return true; }
			actual = getPath(values, rule.path);
			if (Array.isArray(rule.in)) { return rule.in.indexOf(actual) !== -1; }
			return actual === rule.equals;
		}
		return matches(condition);
	}
	function groupNames(groups, panel) {
		var names = Object.keys(groups), behaviorOrder = { 'Sticky': 0, 'Responsive': 1, 'Advanced': 2 }, styleOrder = { 'Tabs': 0, 'Layout': 1, 'Menu': 2, 'Action button': 3 };
		if (panel === 'style') {
			return names.sort(function (first, second) { return (Object.prototype.hasOwnProperty.call(styleOrder, first) ? styleOrder[first] : 99) - (Object.prototype.hasOwnProperty.call(styleOrder, second) ? styleOrder[second] : 99); });
		}
		if (panel === 'content') { return names.sort(function (a,b) { return (a === 'Navigation' ? 0 : 1) - (b === 'Navigation' ? 0 : 1); }); }
		if (panel !== 'behavior') { return names; }
		return names.sort(function (first, second) {
			var firstOrder = Object.prototype.hasOwnProperty.call(behaviorOrder, first) ? behaviorOrder[first] : 99;
			var secondOrder = Object.prototype.hasOwnProperty.call(behaviorOrder, second) ? behaviorOrder[second] : 99;
			return firstOrder - secondOrder;
		});
	}
	function input(definition, value, disabled, propertyScope) {
		var common = ' data-property="' + escape(definition.key) + '" data-property-scope="' + escape(propertyScope) + '"' + (disabled ? ' disabled' : '');
		if (definition.type === 'boolean') { return '<input type="checkbox"' + common + (value ? ' checked' : '') + '>';
		}
		if (definition.type === 'enum') { return '<select' + common + '>' + definition.enum.map(function (option) { var label = definition.enumLabels && definition.enumLabels[option] ? definition.enumLabels[option] : option; return '<option value="' + escape(option) + '"' + (option === value ? ' selected' : '') + '>' + escape(label) + '</option>'; }).join('') + '</select>' + (definition.help ? '<small class="evo-tabs-property__help">' + escape(definition.help) + '</small>' : ''); }
		if (definition.type === 'integer' || definition.type === 'number') { return '<input type="number" value="' + escape(value) + '" min="' + escape(definition.min == null ? '' : definition.min) + '" max="' + escape(definition.max == null ? '' : definition.max) + '"' + common + '>'; }
		if (definition.type === 'color') { return '<span class="evo-tabs-property__color"><input type="color" value="' + escape(pickerColor(value)) + '" aria-label="' + escape(sprintf(__( '%s color picker', 'evo-tabs' ), definition.label)) + '"' + common + '><input type="text" value="' + escape(value) + '" aria-label="' + escape(sprintf(__( '%s value', 'evo-tabs' ), definition.label)) + '"' + (definition.allowTransparent ? ' placeholder="#RRGGBB or transparent" title="' + escape(__( 'Use a hex color or transparent to inherit the theme.', 'evo-tabs' )) + '"' : '') + ' data-property-text="' + escape(definition.key) + '" data-property-scope="' + escape(propertyScope) + '"' + (disabled ? ' disabled' : '') + '></span>'; }
		if (definition.type === 'collection') {
			var entries = Array.isArray(value) ? value.map(function (item, index) { return { item:item, index:index }; }).filter(function (entry) { return entry.item.editorVisible !== false; }) : [];
			return '<div class="evo-tabs-property__collection" data-collection="' + escape(definition.key) + '">' + entries.map(function (entry, position) {
				var item = entry.item, index = entry.index, label = item.label || item.originalLabel || item.id, unavailable = item.available === false;
				var previousIndex = position > 0 ? entries[position - 1].index : index, nextIndex = position < entries.length - 1 ? entries[position + 1].index : index;
				return '<div class="evo-tabs-property__item' + (unavailable ? ' is-unavailable' : '') + '"><div class="evo-tabs-property__item-heading"><strong>' + escape(item.originalLabel || label) + '</strong>' + (unavailable ? '<small>' + escape(__( 'Unavailable on this product', 'evo-tabs' )) + '</small>' : '') + '</div><label>' + escape(__( 'Tab label', 'evo-tabs' )) + '<input type="text" maxlength="80" value="' + escape(label) + '" data-item-label data-index="' + index + '"' + (unavailable ? ' disabled' : '') + '></label><label class="evo-tabs-property__visibility"><input type="checkbox" data-item-visible data-index="' + index + '"' + (item.visible !== false ? ' checked' : '') + (unavailable ? ' disabled' : '') + '> ' + escape(__( 'Show in navigation', 'evo-tabs' )) + '</label><div class="evo-tabs-property__item-actions"><button type="button" data-item-reset data-index="' + index + '" data-original-label="' + escape(item.originalLabel || label) + '"' + (unavailable ? ' disabled' : '') + '>' + escape(__( 'Restore label', 'evo-tabs' )) + '</button><button type="button" data-move="up" data-index="' + index + '" data-target-index="' + previousIndex + '" aria-label="' + escape(sprintf(__( 'Move %s up', 'evo-tabs' ), label)) + '"' + (unavailable || position === 0 ? ' disabled' : '') + '>↑</button><button type="button" data-move="down" data-index="' + index + '" data-target-index="' + nextIndex + '" aria-label="' + escape(sprintf(__( 'Move %s down', 'evo-tabs' ), label)) + '"' + (unavailable || position === entries.length - 1 ? ' disabled' : '') + '>↓</button></div></div>';
			}).join('') + '</div>';
		}
		if (definition.type === 'url') { return '<input type="url" inputmode="url" autocomplete="off" value="' + escape(value == null ? '' : value) + '" placeholder="https://example.com/"' + common + '>' + (definition.help ? '<small class="evo-tabs-property__help">' + escape(definition.help) + '</small>' : ''); }
		return '<input type="text" value="' + escape(value == null ? '' : value) + '"' + (definition.maxLength ? ' maxlength="' + escape(definition.maxLength) + '"' : '') + (definition.format === 'cssClass' ? ' placeholder="e.g. evo-tabs-brand is-compact" title="' + escape(__( 'Enter up to five class names, separated by spaces.', 'evo-tabs' )) + '"' : '') + common + '>' + (definition.help ? '<small class="evo-tabs-property__help">' + escape(definition.help) + '</small>' : '');
	}
	function render(registry, state) {
		var device = state.preview && state.preview.device ? state.preview.device : 'desktop';
		var panel = state.properties && state.properties.tab ? state.properties.tab : 'style';
		var groups = registry.groupsFor(state.selection, panel);
		return groupNames(groups, panel).map(function (group, groupIndex) {
			var definitions = groups[group].filter(function (definition) { return isVisible(definition, state); }).sort(function (first, second) { return Number(first.editorOrder || 0) - Number(second.editorOrder || 0); });
			if (!definitions.length) { return ''; }
			return '<details class="evo-tabs-property-group"' + ((panel === 'content' ? groupIndex === 0 : groupIndex < 3) ? ' open' : '') + '><summary>' + escape(definitions[0].groupLabel || group) + '</summary>' + definitions.map(function (definition) {
				var responsive = device !== 'desktop' && definition.scopes && definition.scopes.indexOf('device') !== -1;
				var sourceDraft = responsive ? state.draft : (state.globalDraft || state.draft);
				var overridden = hasPath(sourceDraft, definition.key);
				var inherited = state.inheritedDraft && hasPath(state.inheritedDraft, definition.key) ? getPath(state.inheritedDraft, definition.key) : definition.default;
				var value = overridden ? getPath(sourceDraft, definition.key) : inherited;
				var locked = !state.boot.capabilities[definition.capability];
				var deviceLabels = { desktop:__( 'Desktop', 'evo-tabs' ), tablet:__( 'Tablet', 'evo-tabs' ), mobile:__( 'Mobile', 'evo-tabs' ) };
				var inheritedFrom = device === 'mobile' ? __( 'Tablet', 'evo-tabs' ) : __( 'Desktop', 'evo-tabs' );
				var status = responsive ? (overridden ? sprintf(__( '%s override', 'evo-tabs' ), deviceLabels[device]) : sprintf(__( 'Inherited from %s', 'evo-tabs' ), inheritedFrom)) : __( 'Shared across devices', 'evo-tabs' );
				return '<div class="evo-tabs-property" data-property-row="' + escape(definition.key) + '"><div class="evo-tabs-property__heading"><label>' + escape(definition.label) + '</label><small>' + (locked ? escape(__( 'Pro — preserved but inactive', 'evo-tabs' )) : escape(status)) + '</small></div>' + input(definition, value, locked, responsive ? 'responsive' : 'shared') + (responsive && overridden && !locked ? '<button type="button" class="evo-tabs-property__reset" data-reset-property="' + escape(definition.key) + '">' + escape(__( 'Reset to inherited', 'evo-tabs' )) + '</button>' : '') + '<p class="evo-tabs-property__error" data-property-error="' + escape(definition.key) + '" aria-live="polite"></p></div>';
			}).join('') + (panel === 'style' && group === 'Tabs' ? '<button type="button" class="evo-tabs-property__reset evo-tabs-property__reset--tabs" data-reset-tab-style>' + escape(__( 'Reset tab styling to default', 'evo-tabs' )) + '</button>' : '') + '</details>';
		}).join('');
	}
	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.PropertyPanel = { render: render, getPath: getPath };
}(window));
