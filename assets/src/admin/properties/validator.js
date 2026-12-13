(function (global) {
	'use strict';
	function validate(definitions, values) {
		var normalized = {}, errors = [];
		Object.keys(values).forEach(function (key) {
			var definition = definitions[key], value = values[key], clean = value;
			if (!definition || key.charAt(0) === '_') { errors.push({path:key,code:'unknown_key'}); return; }
			if (definition.type === 'color') {
				clean = typeof value === 'string' ? value.trim() : null;
				if (clean !== null && definition.allowTransparent && clean.toLowerCase() === 'transparent') { clean = 'transparent'; }
				else if (clean !== null && /^#[0-9a-f]{3,4}$/i.test(clean)) { clean = '#' + clean.slice(1).split('').map(function (digit) { return digit + digit; }).join('').toUpperCase(); }
				else if (clean !== null && /^#[0-9a-f]{6}([0-9a-f]{2})?$/i.test(clean)) { clean = clean.toUpperCase(); }
				else { clean = null; }
			}
			if (definition.type === 'string' && definition.format === 'cssClass') {
				clean = typeof value === 'string' ? value.trim().replace(/\s+/g, ' ') : null;
				if (clean !== null && clean !== '' && clean.split(' ').length > 5) { errors.push({path:key,code:'too_many_classes'}); return; }
				if (clean !== null && clean !== '' && !clean.split(' ').every(function (name) { return /^-?[_a-zA-Z]+[_a-zA-Z0-9-]*$/.test(name); })) { clean = null; }
			}
			if (definition.type === 'integer') { clean = typeof value === 'number' && Number.isInteger(value) ? value : null; }
			if (definition.type === 'boolean') { clean = typeof value === 'boolean' ? value : null; }
			if (definition.type === 'enum') { clean = typeof value === 'string' && definition.enum.indexOf(value) !== -1 ? value : null; }
			if (definition.type === 'url') { try { clean = value === '' ? '' : new URL(value).href; if (clean && !/^https?:$/i.test(new URL(clean).protocol)) { clean = null; } } catch (error) { clean = null; } }
			if (definition.type === 'string' && definition.maxLength && typeof clean === 'string' && clean.length > definition.maxLength) { errors.push({path:key,code:'too_long'}); return; }
			if (clean === null) { errors.push({path:key,code:'invalid_type'}); return; }
			if (typeof clean === 'number' && ((definition.min != null && clean < definition.min) || (definition.max != null && clean > definition.max))) { errors.push({path:key,code:'out_of_range'}); return; }
			normalized[key] = clean;
		});
		return { valid:errors.length === 0, values:errors.length ? {} : normalized, errors:errors };
	}
	global.EvoTabs = global.EvoTabs || {};
	global.EvoTabs.PropertyValidator = { validate:validate };
}(window));
