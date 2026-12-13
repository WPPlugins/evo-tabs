(function () {
	'use strict';

	var root = document.getElementById('evo-tabs-admin');
	var boot = window.evoTabsBoot || {};
	var api = window.EvoTabs || {};
	var __ = window.EvoTabsI18n.__;
	var _n = window.EvoTabsI18n._n;
	var sprintf = window.EvoTabsI18n.sprintf;
	if (!root || !api.Store || !api.DirtyStateController || !api.KeyboardController || !api.ApiClient || !api.DrawerController || !api.PropertyRegistry || !api.PropertyPanel || !api.PropertyValidator || !api.NativePreviewClient) { return; }

	var routes = ['home', 'diagnostics'];
	var routeLabels = { home: __( 'Edit', 'evo-tabs' ), diagnostics: __( 'Diagnostics', 'evo-tabs' ) };
	var experiences = [
		{ id: 'minimal', label: __( 'Minimal', 'evo-tabs' ), tier: __( 'Free', 'evo-tabs' ), locked: false }
	];

	function escapeHtml(value) {
		return String(value).replace(/[&<>'"]/g, function (character) {
			return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' })[character];
		});
	}

	function clone(value) { return typeof value === 'undefined' ? undefined : JSON.parse(JSON.stringify(value)); }
	function deviceLabel(device) { return ({ desktop:__( 'Desktop', 'evo-tabs' ), tablet:__( 'Tablet', 'evo-tabs' ), mobile:__( 'Mobile', 'evo-tabs' ) })[device] || device; }
	function statusLabel(status) { return ({ idle:__( 'Idle', 'evo-tabs' ), creating:__( 'Creating', 'evo-tabs' ), ready:__( 'Ready', 'evo-tabs' ), error:__( 'Error', 'evo-tabs' ), stale:__( 'Stale', 'evo-tabs' ) })[status] || status; }
	function mergeSettings(base, override) {
		var result = clone(base);
		Object.keys(override || {}).forEach(function (key) {
			if (override[key] && typeof override[key] === 'object' && !Array.isArray(override[key])) {
				result[key] = mergeSettings(result[key] || {}, override[key]);
			} else { result[key] = clone(override[key]); }
		});
		return result;
	}
	function deviceOverride(draft, device) {
		return device === 'desktop' ? draft : (((draft || {}).responsive || {})[device] || {});
	}
	function inheritedForDevice(draft, device) {
		if (device === 'desktop') { return {}; }
		if (device === 'tablet') { return draft; }
		return mergeSettings(draft, (((draft || {}).responsive || {}).tablet || {}));
	}
	function effectiveForDevice(draft, device) {
		if (device === 'desktop') { return draft; }
		return mergeSettings(inheritedForDevice(draft, device), deviceOverride(draft, device));
	}
	function draftPropertyPath(device, property, propertyScope) {
		var definition = propertyRegistry && propertyRegistry.all()[property];
		var supportsDeviceOverride = definition && Array.isArray(definition.scopes) && definition.scopes.indexOf('device') !== -1;
		return device !== 'desktop' && (propertyScope === 'responsive' || supportsDeviceOverride) ? 'draft.responsive.' + device + '.' + property : 'draft.' + property;
	}

	function routeFromUrl() {
		var value = new URLSearchParams(window.location.search).get('view') || 'home';
		return routes.indexOf(value) === -1 ? 'home' : value;
	}

	var initialDraft = { experience: 'minimal' };
	var store = api.Store.create({
		route: routeFromUrl(),
		boot: boot,
		product: null,
		draft: initialDraft,
		saved: initialDraft,
		revision: 0,
		selection: { type: 'navigation', id: null },
		properties: { tab: 'content' },
		preview: { device: 'desktop', experience: 'minimal', reload: 0, status: 'idle', error: null },
		ui: { dirty: false, announcement: '', shortcuts: false, bootstrapStatus: 'loading', bootstrapError: null },
		validation: { status: 'idle' }
	});
	var dirty = api.DirtyStateController.create(store);
	var previewClient = api.NativePreviewClient.create({ restUrl:String(boot.restUrl || '').replace(/\/$/, ''), nonce:boot.nonce });
	var previewExpanded = false;
	var previewModel = null, previewPatchTimer = null, fieldErrors = {};
	var propertyRegistry = null;
	var drawers = api.DrawerController.create(root, announce);
	var client = api.ApiClient.create({
		url: String(boot.restUrl || '').replace(/\/$/, '') + '/admin/bootstrap',
		saveUrl: String(boot.restUrl || '').replace(/\/$/, '') + '/config',
		ajaxUrl: boot.ajaxUrl,
		saveNonce: boot.saveNonce,
		nonce: boot.nonce,
		fallback: boot.initialData || null,
		delays: [1000, 2000, 4000]
	});

	function announce(message) {
		var live = document.getElementById('evo-tabs-announcer');
		if (live) { live.textContent = message; }
	}

	function hasFieldErrors() { return Object.keys(fieldErrors).length > 0; }
	function syncSaveAvailability() {
		var button = root.querySelector('.evo-tabs-admin__save');
		if (button) { button.disabled = !store.getState().ui.dirty || hasFieldErrors(); }
	}
	function setFieldError(property, message) {
		if (message) { fieldErrors[property] = message; } else { delete fieldErrors[property]; }
		root.querySelectorAll('[data-property-error="' + property + '"]').forEach(function (node) { node.textContent = message || ''; });
		syncSaveAvailability();
	}
	function validatePropertyValue(property, value) {
		var definitions = {}, values = {}, definition = propertyRegistry && propertyRegistry.all()[property];
		if (!definition) { return { valid:false, value:value, message:__( 'This setting is unavailable.', 'evo-tabs' ) }; }
		definitions[property] = definition; values[property] = value;
		var result = api.PropertyValidator.validate(definitions, values);
		if (result.valid) { return { valid:true, value:result.values[property], message:'' }; }
		if (property === 'customClass') {
			return { valid:false, value:value, message:result.errors[0] && result.errors[0].code === 'too_many_classes' ? __( 'Limit is up to five class names.', 'evo-tabs' ) : __( 'Enter a valid CSS class.', 'evo-tabs' ) };
		}
		return { valid:false, value:value, message:sprintf(__( 'Enter a valid %s.', 'evo-tabs' ), definition.label.toLowerCase()) };
	}
	function validateActionSettings() {
		var cta = (store.getState().draft || {}).cta || {};
		var mode = cta.mode || 'configure';
		var label = typeof cta.label === 'string' ? cta.label.trim() : '';
		if (mode !== 'none' && !label) { setFieldError('cta.label', __( 'Enter an action button label.', 'evo-tabs' )); }
		else if (label.length > 80) { setFieldError('cta.label', __( 'Action button labels are limited to 80 characters.', 'evo-tabs' )); }
		else { setFieldError('cta.label', ''); }
		if (mode === 'link') {
			var url = typeof cta.url === 'string' ? cta.url.trim() : '';
			var checked = validatePropertyValue('cta.url', url);
			setFieldError('cta.url', !url || !checked.valid ? __( 'Enter a valid CTA URL.', 'evo-tabs' ) : '');
		} else { setFieldError('cta.url', ''); setFieldError('cta.target', ''); }
	}

	function requestSave() {
		var state = store.getState();
		if (hasFieldErrors()) { announce(__( 'Correct the highlighted setting before publishing', 'evo-tabs' )); return; }
		if (!state.ui.dirty) { announce(__( 'No changes to save', 'evo-tabs' )); return; }
		var experience = experiences.filter(function (item) { return item.id === state.draft.experience; })[0];
		if (experience && experience.locked) { announce(__( 'Upgrade required before this experience can be saved', 'evo-tabs' )); return; }
		announce(__( 'Publishing changes', 'evo-tabs' ));
		client.save(state.draft).then(function (data) {
			store.dispatch({ type: 'SAVED', settings: data.settings });
			announce(__( 'Changes published', 'evo-tabs' ));
		}).catch(function (error) {
			store.dispatch({ type: 'SAVE_ERROR', message: error.message });
			announce(sprintf(__( 'Changes could not be published: %s', 'evo-tabs' ), error.message));
		});
	}

	function requestReload() {
		store.dispatch({ type: 'PREVIEW_RELOAD' });
		startPreview(true);
	}

	function startPreview(force) {
		var state = store.getState();
		if (hasFieldErrors()) { announce(__( 'Correct the highlighted setting before refreshing the preview', 'evo-tabs' )); return; }
		if (!state.product || (previewModel && !force)) { return; }
		var replacing = !!previewModel;
		if (!replacing) { store.dispatch({type:'PREVIEW_STATUS',status:'creating'}); }
		previewClient.load(state.product.id, state.draft).then(function (model) {
			previewModel = model;
			if (replacing) {
				replaceNativePreview();
				store.dispatch({type:'PREVIEW_STATUS',status:'ready'});
				announce(__( 'Interactive preview updated', 'evo-tabs' ));
				return;
			}
			store.dispatch({type:'PREVIEW_CREATED',items:model.config && Array.isArray(model.config.items) ? model.config.items : []});
			store.dispatch({type:'PREVIEW_STATUS',status:'ready'});
			announce(__( 'Interactive preview ready', 'evo-tabs' ));
		}).catch(function (error) {
			if (error.name === 'AbortError' || error.stale) { return; }
			store.dispatch({type:'PREVIEW_STATUS',status:'error',error:error.message});
		});
	}

	function changeProduct(productId) {
		var product=store.getState().boot.products.filter(function(item){return String(item.id)===String(productId);})[0];
		if(!product){return;}
		previewClient.cancel(); previewModel=null;
		store.dispatch({type:'PRODUCT_SET',product:product}); startPreview();
	}

	function queuePreviewPatch(refreshType) {
		clearTimeout(previewPatchTimer);
		previewPatchTimer = setTimeout(function () { startPreview(true); }, refreshType === 'soft' ? 80 : 180);
	}
	function refreshForAction(action) {
		if (!propertyRegistry || !action.path) { return action.type==='COLLECTION_MOVE' ? 'runtime' : 'soft'; }
		var path=action.path.replace(/^draft\.(responsive\.(tablet|mobile)\.)?/,'');
		var definition=propertyRegistry.all()[path]; return definition ? definition.refreshType : 'soft';
	}

	function showHelp() {
		announce(__( 'Shortcuts: Command or Control S save, Z undo, Y redo, 1 2 3 devices, R reload, Escape clear selection', 'evo-tabs' ));
	}

	var keyboard = api.KeyboardController.create(store, announce, {
		save: requestSave,
		reload: requestReload,
		help: showHelp
	});
	keyboard.attach();

	function renderSidebar(state) {
		var links = routes.filter(function(item){return item!=='diagnostics';}).map(function (item) {
			return '<button class="evo-tabs-admin__route' + (state.route === item ? ' is-active' : '') + '" type="button" data-route="' + item + '"' + (state.route === item ? ' aria-current="page"' : '') + '>' + escapeHtml(routeLabels[item]) + '</button>';
		}).join('');
		var cards = experiences.map(function (experience) {
			var selected = state.preview.experience === experience.id;
			return '<button class="evo-tabs-admin__experience' + (selected ? ' is-active' : '') + '" type="button" data-experience="' + experience.id + '" aria-pressed="' + (selected ? 'true' : 'false') + '" aria-describedby="' + (experience.locked ? 'evo-tabs-locked-note' : '') + '"><span>' + escapeHtml(experience.label) + '</span><small>' + escapeHtml(experience.tier) + '</small></button>';
		}).join('');
		var iconUrl = String(boot.assetsUrl || '') + 'images/evo-product-navigator-icon.svg?ver=' + encodeURIComponent(boot.version || '');
		return '<aside class="evo-tabs-admin__sidebar" aria-label="' + escapeHtml(__( 'EVO Tabs navigation', 'evo-tabs' )) + '" aria-hidden="false" tabindex="-1"><button type="button" class="evo-tabs-admin__drawer-close" data-close-drawer aria-label="' + escapeHtml(__( 'Close navigation menu', 'evo-tabs' )) + '">' + escapeHtml(__( 'Close', 'evo-tabs' )) + '</button><div class="evo-tabs-admin__brand"><img src="' + escapeHtml(iconUrl) + '" width="40" height="40" alt=""><div><strong>EVO <span>Tabs</span></strong><small>' + escapeHtml(__( 'Product Navigator', 'evo-tabs' )) + '</small></div></div><nav class="evo-tabs-admin__routes" aria-label="' + escapeHtml(__( 'Editor sections', 'evo-tabs' )) + '">' + links + '</nav><div class="evo-tabs-admin__experience-list"><h2>' + escapeHtml(__( 'Navigation experience', 'evo-tabs' )) + '</h2>' + cards + '<p class="evo-tabs-admin__pro-note">' + escapeHtml(__( 'Additional experiences are available through the separately installed EVO Tabs Pro add-on.', 'evo-tabs' )) + '</p></div></aside>';
	}

	function renderNativePreview() {
		if (!previewModel || !previewModel.product) { return ''; }
		var product = previewModel.product;
		var image = product.imageUrl ? '<img src="' + escapeHtml(product.imageUrl) + '" alt="">' : '<div class="evo-tabs-admin__product-placeholder" aria-hidden="true"></div>';
		var reviewCount = Number(product.reviewCount || 0);
		var rating = product.ratingHtml ? '<div class="evo-tabs-admin__product-rating">' + product.ratingHtml + '<span>' + escapeHtml(sprintf(_n( '%s review', '%s reviews', reviewCount , 'evo-tabs' ), reviewCount)) + '</span></div>' : '';
		return '<div class="evo-tabs-admin__native-preview" data-native-preview>' +
			'<div class="evo-tabs-admin__product-hero"><div class="evo-tabs-admin__product-media">' + image + '</div><div class="evo-tabs-admin__product-summary"><p class="evo-tabs-admin__eyebrow">' + escapeHtml(__( 'Interactive product preview', 'evo-tabs' )) + '</p><h2>' + escapeHtml(product.name) + '</h2>' + rating + '<div class="evo-tabs-admin__product-price">' + (product.priceHtml || '<span>' + escapeHtml(__( 'Price unavailable', 'evo-tabs' )) + '</span>') + '</div><div class="evo-tabs-admin__product-description">' + (product.shortDescription || '<p>' + escapeHtml(__( 'Product description preview.', 'evo-tabs' )) + '</p>') + '</div></div></div>' +
			'<div class="evo-tabs-admin__shared-navigation">' + (previewModel.navigationHtml || '') + '</div>' +
			'<div class="evo-tabs-admin__product-sections">' + (previewModel.sections || []).map(function (section) { return '<section id="' + escapeHtml(section.target) + '" tabindex="-1"><h3>' + escapeHtml(section.label) + '</h3><p>' + escapeHtml(__( 'Selected-product content appears here on the storefront. This controlled canvas verifies navigation structure, styling, active state, and responsive overflow.', 'evo-tabs' )) + '</p></section>'; }).join('') + '</div></div>';
	}

	function previewOverlayMarkup(state) {
		var status = state.preview.status, error = state.preview.error;
		if (status === 'ready') { return ''; }
		return '<div class="evo-tabs-admin__preview-state" role="status"><p class="evo-tabs-admin__eyebrow">' + escapeHtml(__( 'Interactive product canvas', 'evo-tabs' )) + '</p><h2>' + escapeHtml(status === 'error' || status === 'stale' ? __( 'Preview needs attention', 'evo-tabs' ) : __( 'Building interactive preview', 'evo-tabs' )) + '</h2><p>' + escapeHtml(error || __( 'Loading selected-product data and the shared navigation renderer.', 'evo-tabs' )) + '</p>' + (status === 'error' || status === 'stale' ? '<button type="button" class="button" data-preview-retry>' + escapeHtml(__( 'Retry', 'evo-tabs' )) + '</button>' : '') + '</div>';
	}

	function updatePreviewState(state) {
		var preview = root.querySelector('.evo-tabs-admin__preview--native');
		if (!preview) { render(); return; }
		var existing = preview.querySelector('.evo-tabs-admin__preview-state');
		if (existing) { existing.remove(); }
		var markup = previewOverlayMarkup(state);
		if (markup) { preview.insertAdjacentHTML('beforeend', markup); }
		var retry = preview.querySelector('[data-preview-retry]');
		if (retry) { retry.addEventListener('click', function () { startPreview(true); }); }
	}

	function renderCanvas(state) {
		if (state.route !== 'home') {
			if(state.route==='diagnostics'){
				var warnings=(state.boot.compatibilityWarnings||[]).map(function(warning){return '<li>'+escapeHtml(warning)+'</li>';}).join('')||'<li>'+escapeHtml(__( 'No compatibility warnings reported.', 'evo-tabs' ))+'</li>';
				var unavailable=((state.draft&&state.draft.items)||[]).filter(function(item){return item.available===false;}).map(function(item){return '<li>'+escapeHtml(item.originalLabel||item.label||item.id)+' <code>'+escapeHtml(item.id)+'</code></li>';}).join('')||'<li>'+escapeHtml(__( 'No saved tabs are missing from this product.', 'evo-tabs' ))+'</li>';
				return '<main class="evo-tabs-admin__canvas" id="evo-tabs-main" tabindex="-1"><section class="evo-tabs-admin__diagnostics"><p class="evo-tabs-admin__eyebrow">'+escapeHtml(__( 'Preview diagnostics', 'evo-tabs' ))+'</p><h2>'+escapeHtml(__( 'Interactive preview status', 'evo-tabs' ))+'</h2><dl><dt>'+escapeHtml(__( 'Status', 'evo-tabs' ))+'</dt><dd>'+escapeHtml(statusLabel(state.preview.status))+'</dd><dt>'+escapeHtml(__( 'Product', 'evo-tabs' ))+'</dt><dd>'+escapeHtml(state.product?state.product.name:__( 'Unavailable', 'evo-tabs' ))+'</dd><dt>'+escapeHtml(__( 'Viewport', 'evo-tabs' ))+'</dt><dd>'+escapeHtml(deviceLabel(state.preview.device))+'</dd><dt>'+escapeHtml(__( 'Renderer', 'evo-tabs' ))+'</dt><dd>'+escapeHtml(__( 'Shared native renderer', 'evo-tabs' ))+'</dd><dt>'+escapeHtml(__( 'Persistence', 'evo-tabs' ))+'</dt><dd>'+escapeHtml(__( 'Draft is not stored before Publish Changes', 'evo-tabs' ))+'</dd></dl><h3>'+escapeHtml(__( 'Unavailable tabs', 'evo-tabs' ))+'</h3><ul>'+unavailable+'</ul><h3>'+escapeHtml(__( 'Compatibility', 'evo-tabs' ))+'</h3><ul>'+warnings+'</ul><p><button type="button" class="button button-primary" data-route="home">'+escapeHtml(__( 'Return to editor', 'evo-tabs' ))+'</button></p></section></main>';
			}
			return '';
		}
		var active = experiences.filter(function (item) { return item.id === state.preview.experience; })[0];
		var previewLabel = active.locked ? sprintf(__( 'Previewing %s — Pro preview; saving locked.', 'evo-tabs' ), active.label) : sprintf(__( 'Previewing %s.', 'evo-tabs' ), active.label);
		return '<main class="evo-tabs-admin__canvas" id="evo-tabs-main" tabindex="-1" data-device="' + state.preview.device + '"><div class="evo-tabs-admin__edit-notice" role="status"><strong>'+escapeHtml(__( 'Interactive preview', 'evo-tabs' ))+'</strong><span>' + escapeHtml(previewLabel) + '</span><button type="button" data-preview-reload>'+escapeHtml(__( 'Reload', 'evo-tabs' ))+'</button><button type="button" data-expand-preview aria-pressed="'+(previewExpanded?'true':'false')+'">'+escapeHtml(previewExpanded?__( 'Restore editor', 'evo-tabs' ):__( 'Expand preview', 'evo-tabs' ))+'</button></div><section class="evo-tabs-admin__preview evo-tabs-admin__preview--native" aria-label="'+escapeHtml(__( 'Interactive product preview', 'evo-tabs' ))+'"><div class="evo-tabs-admin__preview-viewport">' + renderNativePreview() + '</div>' + previewOverlayMarkup(state) + '</section></main>';
	}

	function renderProperties(state) {
		if (!state.selection) {
			return '<aside class="evo-tabs-admin__properties" aria-label="'+escapeHtml(__( 'Properties', 'evo-tabs' ))+'" aria-hidden="false" tabindex="-1"><button type="button" class="evo-tabs-admin__drawer-close" data-close-drawer aria-label="'+escapeHtml(__( 'Close properties panel', 'evo-tabs' ))+'">'+escapeHtml(__( 'Close', 'evo-tabs' ))+'</button><p class="evo-tabs-admin__eyebrow">'+escapeHtml(__( 'Properties', 'evo-tabs' ))+'</p><h2>'+escapeHtml(__( 'Nothing selected', 'evo-tabs' ))+'</h2><p>'+escapeHtml(__( 'Select the sticky navigation or another editable object in the canvas.', 'evo-tabs' ))+'</p></aside>';
		}
		var panelState = clone(state);
		panelState.draft = deviceOverride(state.draft || {}, state.preview.device);
		panelState.globalDraft = state.draft || {};
		panelState.inheritedDraft = inheritedForDevice(state.draft || {}, state.preview.device);
		var propertyTabLabels = { content:__( 'Content', 'evo-tabs' ), style:__( 'Style', 'evo-tabs' ), behavior:__( 'Behavior', 'evo-tabs' ) };
		var propertyTabs = ['content', 'style', 'behavior'].map(function (tab) {
			return '<button type="button" data-property-tab="' + tab + '" aria-selected="' + (state.properties.tab === tab ? 'true' : 'false') + '">' + escapeHtml(propertyTabLabels[tab]) + '</button>';
		}).join('');
		var deviceName = deviceLabel(state.preview.device);
		var scopeNote = state.preview.device === 'desktop' ? __( 'Base design shared across all devices.', 'evo-tabs' ) : sprintf(__( '%s preview. Styling is shared; responsive layout overrides are labeled below.', 'evo-tabs' ), deviceName);
		return '<aside class="evo-tabs-admin__properties" aria-label="'+escapeHtml(__( 'Properties', 'evo-tabs' ))+'"><button type="button" class="evo-tabs-admin__drawer-close" data-close-drawer aria-label="'+escapeHtml(__( 'Close properties panel', 'evo-tabs' ))+'">'+escapeHtml(__( 'Close', 'evo-tabs' ))+'</button><p class="evo-tabs-admin__eyebrow">'+escapeHtml(__( 'Canvas › Sticky Navigation', 'evo-tabs' ))+'</p><h2>'+escapeHtml(__( 'Sticky Navigation', 'evo-tabs' ))+'</h2><p>' + escapeHtml(scopeNote) + '</p><div class="evo-tabs-admin__property-tabs" role="tablist" aria-label="'+escapeHtml(__( 'Sticky Navigation properties', 'evo-tabs' ))+'">' + propertyTabs + '</div><div class="evo-tabs-admin__property-panel">' + (propertyRegistry ? api.PropertyPanel.render(propertyRegistry, panelState) : '<p>'+escapeHtml(__( 'Property schema unavailable.', 'evo-tabs' ))+'</p>') + '</div></aside>';
	}

	function replaceProperties() {
		var current = root.querySelector('.evo-tabs-admin__properties');
		if (!current) { render(); return; }
		var pageX = window.scrollX, pageY = window.scrollY, panelScrollTop = current.scrollTop;
		var activeProperty = document.activeElement && current.contains(document.activeElement) ? (document.activeElement.getAttribute('data-property') || document.activeElement.getAttribute('data-property-text')) : null;
		var holder = document.createElement('div');
		holder.innerHTML = renderProperties(store.getState());
		var replacement = holder.firstElementChild;
		current.parentNode.replaceChild(replacement, current);
		bindPropertyControls(replacement);
		replacement.scrollTop = panelScrollTop;
		if (activeProperty) {
			var restoredControl = replacement.querySelector('[data-property="' + activeProperty + '"],[data-property-text="' + activeProperty + '"]');
			if (restoredControl) { restoredControl.focus({ preventScroll: true }); }
		}
		window.scrollTo(pageX, pageY);
		var close = replacement.querySelector('[data-close-drawer]');
		if (close) { close.addEventListener('click', drawers.close); }
	}

	function updateDeviceView() {
		var state = store.getState();
		root.querySelectorAll('.evo-tabs-admin__devices [data-device]').forEach(function (button) {
			button.setAttribute('aria-pressed', button.getAttribute('data-device') === state.preview.device ? 'true' : 'false');
		});
		var canvas = root.querySelector('.evo-tabs-admin__canvas');
		if (canvas) { canvas.setAttribute('data-device', state.preview.device); }
		replaceProperties();
		requestAnimationFrame(initializeNativePreview);
	}

	function initializeNativePreview() {
		var runtime = window.EvoTabsFrontend && window.EvoTabsFrontend.RuntimeController;
		if (runtime) {
			runtime.destroy();
			runtime.start();
		}
	}

	function bindNativePreviewSelection() {
		var nav = root.querySelector('[data-evo-tabs-select="navigation"]');
		if (!nav) { return; }
		function selectNavigation() {
			store.dispatch({ type: 'SELECTION_SET', selection: { type: 'navigation', id: null } });
			document.dispatchEvent(new CustomEvent('evo-tabs:selection-change', { detail: { type: 'navigation', id: null } }));
		}
		// The storefront runtime stops the Menu-toggle event after it opens or
		// closes the menu. Select the editor object during capture so the same
		// click can both expose Style > Menu and preserve the native toggle.
		nav.addEventListener('click', function (event) {
			if (event.target.closest('[data-evo-tabs-menu-toggle]')) { selectNavigation(); }
		}, true);
		nav.addEventListener('click', function (event) {
			var actionButton = event.target.closest('[data-evo-tabs-cta-mode]');
			if (!actionButton) { return; }
			event.preventDefault();
			event.stopImmediatePropagation();
			nav.setAttribute('data-evo-tabs-menu-open', 'false');
			var menuToggle = nav.querySelector('[data-evo-tabs-menu-toggle]');
			if (menuToggle) { menuToggle.setAttribute('aria-expanded', 'false'); }
			selectNavigation();
			announce(actionButton.getAttribute('data-evo-tabs-cta-mode') === 'link' ? __( 'Custom link navigation is disabled inside the editor preview', 'evo-tabs' ) : __( 'Action button navigation is disabled inside the editor preview', 'evo-tabs' ));
		}, true);
		nav.addEventListener('click', function (event) {
			if (event.target.closest('[data-evo-tabs-menu-toggle]')) { return; }
			selectNavigation();
		});
	}

	function replaceNativePreview() {
		var viewport = root.querySelector('.evo-tabs-admin__preview-viewport');
		if (!viewport) { render(); return; }
		var pageX = window.scrollX, pageY = window.scrollY;
		var previewScroller = viewport.closest('.evo-tabs-admin__preview--native');
		var previewScrollTop = previewScroller ? previewScroller.scrollTop : 0;
		viewport.innerHTML = renderNativePreview();
		initializeNativePreview();
		bindNativePreviewSelection();
		if (previewScroller) { previewScroller.scrollTop = previewScrollTop; }
		window.scrollTo(pageX, pageY);
		requestAnimationFrame(function () { window.scrollTo(pageX, pageY); });
	}

	function render() {
		var state = store.getState();
		if (state.ui.bootstrapStatus === 'loading') {
			root.setAttribute('aria-busy', 'true');
			root.innerHTML = '<div class="evo-tabs-admin__bootstrap-state" role="status"><h2>'+escapeHtml(__( 'Loading EVO Tabs', 'evo-tabs' ))+'</h2><p>'+escapeHtml(__( 'Retrieving products and editor settings.', 'evo-tabs' ))+'</p></div>';
			return;
		}
		root.removeAttribute('aria-busy');
		if (state.ui.bootstrapStatus === 'error') {
			root.innerHTML = '<div class="evo-tabs-admin__bootstrap-state" role="alert"><h2>'+escapeHtml(__( 'EVO Tabs could not load', 'evo-tabs' ))+'</h2><p>' + escapeHtml(state.ui.bootstrapError || __( 'The bootstrap request failed.', 'evo-tabs' )) + '</p><p><button type="button" class="button button-primary" data-bootstrap-retry>'+escapeHtml(__( 'Retry', 'evo-tabs' ))+'</button> <a class="button" href="' + escapeHtml(boot.adminUrl || '') + '&amp;view=diagnostics">'+escapeHtml(__( 'Diagnostics', 'evo-tabs' ))+'</a></p></div>';
			var retry = root.querySelector('[data-bootstrap-retry]');
			if (retry) { retry.addEventListener('click', loadBootstrap); retry.focus(); }
			return;
		}
		if (!state.product) {
			root.innerHTML = '<div class="evo-tabs-admin__bootstrap-state"><h2>'+escapeHtml(__( 'No WooCommerce products found', 'evo-tabs' ))+'</h2><p>'+escapeHtml(__( 'Create a product before configuring its navigation.', 'evo-tabs' ))+'</p><p><a class="button button-primary" href="' + escapeHtml(state.boot.addProductUrl || '') + '">'+escapeHtml(__( 'Add Product', 'evo-tabs' ))+'</a></p></div>';
			return;
		}
		var devices = ['desktop', 'tablet', 'mobile'].map(function (device) {
			return '<button type="button" data-device="' + device + '" aria-pressed="' + (state.preview.device === device ? 'true' : 'false') + '">' + escapeHtml(deviceLabel(device)) + '</button>';
		}).join('');
		var productOptions=(state.boot.products||[]).map(function(product){return '<option value="'+escapeHtml(product.id)+'"'+(product.id===state.product.id?' selected':'')+'>'+escapeHtml(product.name)+'</option>';}).join('');
		root.innerHTML = '<div class="evo-tabs-admin__app'+(experiences.length===1?' is-single-experience':'')+(previewExpanded&&state.route==='home'?' is-preview-expanded':'')+'"><button type="button" class="evo-tabs-admin__drawer-trigger evo-tabs-admin__drawer-trigger--menu" data-open-drawer=".evo-tabs-admin__sidebar" aria-label="'+escapeHtml(__( 'Open navigation menu', 'evo-tabs' ))+'">'+escapeHtml(__( 'Menu', 'evo-tabs' ))+'</button><button type="button" class="evo-tabs-admin__drawer-trigger evo-tabs-admin__drawer-trigger--properties" data-open-drawer=".evo-tabs-admin__properties" aria-label="'+escapeHtml(__( 'Open properties panel', 'evo-tabs' ))+'">'+escapeHtml(__( 'Properties', 'evo-tabs' ))+'</button>' + renderSidebar(state) + '<section class="evo-tabs-admin__workspace"><header class="evo-tabs-admin__command"><label class="evo-tabs-admin__product"><small>'+escapeHtml(__( 'Preview product', 'evo-tabs' ))+'</small><select data-product aria-label="'+escapeHtml(__( 'Preview product', 'evo-tabs' ))+'">'+productOptions+'</select></label><div class="evo-tabs-admin__devices" aria-label="'+escapeHtml(__( 'Preview device', 'evo-tabs' ))+'">' + devices + '</div><div class="evo-tabs-admin__publish"><button class="evo-tabs-admin__save" type="button"' + (state.ui.dirty && !hasFieldErrors() ? '' : ' disabled') + '>'+escapeHtml(__( 'Publish Changes', 'evo-tabs' ))+'</button><small class="evo-tabs-admin__scope">'+escapeHtml(__( 'Changes apply to all eligible product pages. The selected product is for preview only.', 'evo-tabs' ))+'</small><span class="evo-tabs-admin__save-status" role="status">'+escapeHtml(state.ui.dirty ? __( 'Unsaved changes', 'evo-tabs' ) : __( 'All changes saved', 'evo-tabs' ))+'</span>' + (state.ui.saveError ? '<small role="alert">' + escapeHtml(state.ui.saveError) + '</small>' : '') + '</div></header><div class="evo-tabs-admin__body">' + renderCanvas(state) + renderProperties(state) + '</div><footer class="evo-tabs-admin__statusbar"><span>' + escapeHtml(sprintf(__( 'Version %s', 'evo-tabs' ), boot.version || '')) + '</span></footer></section><div id="evo-tabs-announcer" class="screen-reader-text" aria-live="polite"></div></div>';
		initializeNativePreview();
		bind();
	}

	function navigate(route) {
		var state = store.getState();
		if (state.ui.dirty && route !== state.route && !dirty.confirmLeave()) { return; }
		if (state.ui.dirty && route !== state.route) { store.dispatch({ type: 'DISCARD' }); }
		var url = new URL(window.location.href);
		url.searchParams.set('view', route);
		window.history.pushState({ route: route }, '', url);
		store.dispatch({ type: 'ROUTE_SET', route: route });
	}

	function bindPropertyControls(scope) {
		scope.querySelectorAll('[data-property-tab]').forEach(function (button) {
			button.addEventListener('click', function () {
				store.dispatch({ type: 'PROPERTY_TAB_SET', tab: button.getAttribute('data-property-tab') });
				announce(sprintf(__( '%s properties selected', 'evo-tabs' ), button.textContent));
			});
		});
		scope.querySelectorAll('[data-property]').forEach(function (control) {
			control.addEventListener('change', function () {
				var property = control.getAttribute('data-property');
				var definition = propertyRegistry.all()[property];
				var value = control.type === 'checkbox' ? control.checked : control.type === 'number' ? (control.value.trim() === '' ? definition.default : Number(control.value)) : control.value;
				var checked = validatePropertyValue(property, value);
				if (!checked.valid) { setFieldError(property, checked.message); announce(sprintf(__( 'Correct %s before continuing', 'evo-tabs' ), definition.label)); return; }
				value = checked.value;
				if (control.type !== 'checkbox') { control.value = value; }
				setFieldError(property, '');
				var textControl = control.type === 'color' ? scope.querySelector('[data-property-text="' + property + '"]') : null;
				if (textControl) { textControl.value = value; }
				dirty.mark(draftPropertyPath(store.getState().preview.device, property, control.getAttribute('data-property-scope')), value);
				if (property === 'tab.style') {
					Object.keys(fieldErrors).forEach(function (key) { if (key.indexOf('tab.') === 0 || key.indexOf('indicator.') === 0) { setFieldError(key, ''); } });
				}
				if (property === 'cta.mode' || property === 'tab.style' || property === 'indicator.type') { replaceProperties(); }
				if (property.indexOf('cta.') === 0) { validateActionSettings(); }
				announce(__( 'Property updated', 'evo-tabs' ));
			});
		});
		scope.querySelectorAll('[data-property-text]').forEach(function (control) {
			control.addEventListener('input', function () {
				var property = control.getAttribute('data-property-text'), definition = propertyRegistry.all()[property], raw = control.value.trim();
				if (raw === '') { setFieldError(property, __( 'Enter a hex color or “transparent”.', 'evo-tabs' )); return; }
				var checked = validatePropertyValue(property, raw);
				if (!checked.valid) { setFieldError(property, __( 'Finish entering a hex color or “transparent”.', 'evo-tabs' )); return; }
				control.value = checked.value;
				var picker = scope.querySelector('input[type="color"][data-property="' + property + '"]');
				if (picker && /^#[0-9a-f]{6}$/i.test(checked.value)) { picker.value = checked.value; }
				setFieldError(property, '');
				dirty.mark(draftPropertyPath(store.getState().preview.device, property, control.getAttribute('data-property-scope')), checked.value);
			});
			control.addEventListener('change', function () {
				var property = control.getAttribute('data-property-text'), definition = propertyRegistry.all()[property];
				if (control.value.trim() === '' && definition.allowTransparent) {
					control.value = 'transparent'; setFieldError(property, '');
					dirty.mark(draftPropertyPath(store.getState().preview.device, property, control.getAttribute('data-property-scope')), 'transparent');
				}
			});
		});
		scope.querySelectorAll('[data-reset-tab-style]').forEach(function (button) {
			button.addEventListener('click', function () {
				var defaults = { 'tab.style':'default', textColor:'#151525', activeColor:'#A26EFC', 'tab.background':'transparent', 'tab.hoverBackground':'transparent', 'tab.activeBackground':'transparent', 'tab.borderColor':'transparent', 'tab.borderWidth':0, 'tab.borderRadius':0, 'tab.paddingInline':0, 'indicator.type':'underline', 'indicator.color':'#A26EFC', 'indicator.thickness':2, 'indicator.offset':0, background:'transparent' };
				Object.keys(defaults).forEach(function (property) { setFieldError(property, ''); dirty.mark('draft.' + property, defaults[property]); });
				replaceProperties(); announce(__( 'Tab styling reset to default', 'evo-tabs' ));
			});
		});
		scope.querySelectorAll('[data-reset-property]').forEach(function (button) {
			button.addEventListener('click', function () { store.dispatch({ type: 'DRAFT_REMOVE', path: draftPropertyPath(store.getState().preview.device, button.getAttribute('data-reset-property'), 'responsive') }); announce(__( 'Override removed; inherited value restored', 'evo-tabs' )); });
		});
		scope.querySelectorAll('[data-move]').forEach(function (button) {
			button.addEventListener('click', function () {
				var collection = button.closest('[data-collection]'), from = Number(button.getAttribute('data-index'));
				var target = button.getAttribute('data-target-index');
				var to = target === null ? (button.getAttribute('data-move') === 'up' ? from - 1 : from + 1) : Number(target);
				store.dispatch({ type: 'COLLECTION_MOVE', path: 'draft.' + collection.getAttribute('data-collection'), from: from, to: to });
				announce(__( 'Navigation item reordered', 'evo-tabs' ));
			});
		});
		scope.querySelectorAll('[data-item-label]').forEach(function (control) {
			control.addEventListener('input', function () {
				dirty.mark('draft.items.' + control.getAttribute('data-index') + '.label', control.value);
			});
		});
		scope.querySelectorAll('[data-item-visible]').forEach(function (control) {
			control.addEventListener('change', function () {
				dirty.mark('draft.items.' + control.getAttribute('data-index') + '.visible', control.checked);
				announce(control.checked ? __( 'Tab shown', 'evo-tabs' ) : __( 'Tab hidden', 'evo-tabs' ));
			});
		});
		scope.querySelectorAll('[data-item-reset]').forEach(function (button) {
			button.addEventListener('click', function () {
				var index = button.getAttribute('data-index'), input = scope.querySelector('[data-item-label][data-index="' + index + '"]');
				if (input) { input.value = button.getAttribute('data-original-label') || ''; dirty.mark('draft.items.' + index + '.label', input.value); }
				announce(__( 'Original tab label restored', 'evo-tabs' ));
			});
		});
	}

	function bind() {
		var expand = root.querySelector('[data-expand-preview]');
		if (expand) { expand.addEventListener('click', function () {
			previewExpanded = !previewExpanded;
			root.querySelector('.evo-tabs-admin__app').classList.toggle('is-preview-expanded', previewExpanded);
			expand.setAttribute('aria-pressed', String(previewExpanded));
			expand.textContent = previewExpanded ? __( 'Restore editor', 'evo-tabs' ) : __( 'Expand preview', 'evo-tabs' );
		}); }
		var productControl=root.querySelector('[data-product]'); if(productControl){productControl.addEventListener('change',function(){changeProduct(productControl.value);});}
		var reload = root.querySelector('[data-preview-reload]');
		if (reload) { reload.addEventListener('click', requestReload); }
		var retryPreview = root.querySelector('[data-preview-retry]');
		if (retryPreview) { retryPreview.addEventListener('click', function () { startPreview(true); }); }
		root.querySelectorAll('[data-open-drawer]').forEach(function (button) {
			button.addEventListener('click', function () {
				drawers.open(button.getAttribute('data-open-drawer'), button);
			});
		});
		root.querySelectorAll('[data-route]').forEach(function (button) {
			button.addEventListener('click', function () { navigate(button.getAttribute('data-route')); });
		});
		root.querySelectorAll('[data-device]').forEach(function (button) {
			button.addEventListener('click', function () {
				store.dispatch({ type: 'DEVICE_SET', device: button.getAttribute('data-device') });
				announce(__( 'Viewport preview changed', 'evo-tabs' ));
			});
		});
		root.querySelectorAll('[data-experience]').forEach(function (button) {
			button.addEventListener('click', function () {
				var id = button.getAttribute('data-experience');
				var experience = experiences.filter(function (item) { return item.id === id; })[0];
				store.dispatch({ type: 'PREVIEW_EXPERIENCE_SET', experience: id });
				store.dispatch({ type: 'SELECTION_CLEAR' });
				if (!experience.locked) { dirty.mark('draft.experience', id); }
				announce(experience.locked ? __( 'Pro experience previewed. Upgrade required to save.', 'evo-tabs' ) : __( 'Free experience selected', 'evo-tabs' ));
			});
		});
		bindNativePreviewSelection();
		root.querySelectorAll('[data-close-drawer]').forEach(function (button) {
			button.addEventListener('click', drawers.close);
		});
		var save = root.querySelector('.evo-tabs-admin__save');
		if (save) { save.addEventListener('click', requestSave); }
		bindPropertyControls(root);
	}

	function loadBootstrap() {
		store.dispatch({ type: 'BOOTSTRAP_LOADING' });
		client.load().then(function (data) {
			propertyRegistry = api.PropertyRegistry.hydrate(data.propertySchema);
			store.dispatch({ type: 'BOOTSTRAP_SUCCESS', data: data });
			startPreview();
			announce(data.products.length ? __( 'EVO Tabs loaded', 'evo-tabs' ) : __( 'No WooCommerce products found', 'evo-tabs' ));
		}).catch(function (error) {
			store.dispatch({ type: 'BOOTSTRAP_ERROR', message: error.message });
		});
	}

	store.subscribe(function (state, action) {
		if (action.type === 'DRAFT_PATCH') {
			var saveButton=root.querySelector('.evo-tabs-admin__save'),statusItems=root.querySelectorAll('.evo-tabs-admin__save-status');
			if(saveButton){saveButton.disabled=hasFieldErrors();}
			if(statusItems.length){statusItems[0].textContent=__( 'Unsaved changes', 'evo-tabs' );}
			if (/^draft\.responsive\.(tablet|mobile)\./.test(action.path || '')) { requestAnimationFrame(replaceProperties); }
			queuePreviewPatch(refreshForAction(action));
			return;
		}
		if (action.type === 'PREVIEW_STATUS') {
			updatePreviewState(state);
			return;
		}
		if (action.type === 'COLLECTION_MOVE' || action.type === 'DRAFT_REMOVE') {
			replaceProperties();
			syncSaveAvailability();
			var dirtyStatusItems=root.querySelectorAll('.evo-tabs-admin__save-status');
			if(dirtyStatusItems.length){dirtyStatusItems[0].textContent=__( 'Unsaved changes', 'evo-tabs' );}
			queuePreviewPatch(refreshForAction(action));
			return;
		}
		if (action.type === 'SELECTION_SET' || action.type === 'SELECTION_CLEAR' || action.type === 'PROPERTY_TAB_SET') {
			replaceProperties();
			return;
		}
		if (action.type === 'DEVICE_SET') {
			updateDeviceView();
			return;
		}
		if (action.type === 'SAVED' || action.type === 'DISCARD') { fieldErrors = {}; }
		render();
		if (['DRAFT_REMOVE','COLLECTION_MOVE','UNDO','REDO','PREVIEW_EXPERIENCE_SET'].indexOf(action.type) !== -1) { queuePreviewPatch(refreshForAction(action)); }
	});
	window.addEventListener('popstate', function () {
		var route = routeFromUrl();
		if (!store.getState().ui.dirty || dirty.confirmLeave()) {
			store.dispatch({ type: 'DISCARD' });
			store.dispatch({ type: 'ROUTE_SET', route: route });
		}
	});
	window.addEventListener('beforeunload', function () { previewClient.cancel(); });

	try {
		render();
		loadBootstrap();
		var heading = document.getElementById('evo-tabs-heading');
		if (heading) { heading.focus(); }
	} catch (error) {
		try { sessionStorage.setItem('evo-tabs-recovery-draft', JSON.stringify(store.getState().draft)); } catch (storageError) {}
		root.innerHTML = '<p class="evo-tabs-admin__fatal" role="alert">' + escapeHtml(__( 'EVO Tabs could not load.', 'evo-tabs' )) + ' <a href="' + escapeHtml(boot.adminUrl || '') + '&amp;view=diagnostics">' + escapeHtml(__( 'Open Diagnostics', 'evo-tabs' )) + '</a>.</p>';
	}
}());
