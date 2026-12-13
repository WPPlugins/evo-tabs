(function (global) {
	'use strict';
	var __ = global.EvoTabsI18n.__;
	if (window.__evoTabsPreviewBridgeStarted) { return; }
	window.__evoTabsPreviewBridgeStarted = true;
	var boot = window.evoTabsPreviewBoot || {}, channel = 'evo-tabs-preview-v1', revision = 0, config = {};
	function merge(base, override) { var result=JSON.parse(JSON.stringify(base||{})); Object.keys(override||{}).forEach(function(key){if(override[key]&&typeof override[key]==='object'&&!Array.isArray(override[key])){result[key]=merge(result[key]||{},override[key]);}else{result[key]=override[key];}}); return result; }
	function effective(settings) { var responsive=(settings||{}).responsive||{}, value=settings||{}; if(window.innerWidth<=768){value=merge(value,responsive.tablet||{});} if(window.innerWidth<=390){value=merge(value,responsive.mobile||{});} return value; }
	function number(value, fallback) { return value === null || typeof value === 'undefined' || value === '' ? fallback : Number(value); }
	function alignment(value) { var rtl=global.getComputedStyle(global.document.documentElement).direction==='rtl'; return value==='right'?(rtl?'flex-start':'flex-end'):value==='left'?(rtl?'flex-end':'flex-start'):'center'; }
	function tokenFromHash() { var match = window.location.hash.match(/(?:^#|&)evo-tabs-token=([^&]+)/); return match ? decodeURIComponent(match[1]) : ''; }
	function send(type, payload) { if (window.parent === window) { return; } window.parent.postMessage({ channel:channel, sessionId:boot.sessionId, revision:revision, type:type, payload:payload || {} }, window.location.origin); }
	function css(settings) {
		var indicator = settings.indicator || {}, tab = settings.tab || {}, tabStyle = tab.style === 'button' ? 'button' : 'default', cta = settings.cta || {};
		return { '--evo-tabs-height':number(settings.height, 56)+'px', '--evo-tabs-gap':number(settings.gap, 32)+'px', '--evo-tabs-padding-inline':number(settings.paddingInline, 24)+'px', '--evo-tabs-background':settings.background || 'transparent', '--evo-tabs-sticky-background':settings.background || 'transparent', '--evo-tabs-text-color':settings.textColor || '#151525', '--evo-tabs-active-color':settings.activeColor || '#A26EFC', '--evo-tabs-tab-background':tabStyle==='button'?(tab.background||'transparent'):'transparent', '--evo-tabs-tab-hover-background':tabStyle==='button'?(tab.hoverBackground||'transparent'):'transparent', '--evo-tabs-tab-active-background':tabStyle==='button'?(tab.activeBackground||'transparent'):'transparent', '--evo-tabs-tab-border-color':tabStyle==='button'?(tab.borderColor||'transparent'):'transparent', '--evo-tabs-tab-border-width':(tabStyle==='button'?number(tab.borderWidth, 0):0)+'px', '--evo-tabs-tab-border-radius':(tabStyle==='button'?number(tab.borderRadius, 0):0)+'px', '--evo-tabs-tab-padding-inline':(tabStyle==='button'?number(tab.paddingInline, 0):0)+'px', '--evo-tabs-indicator-color':indicator.color || '#A26EFC', '--evo-tabs-indicator-thickness':number(indicator.thickness, 2)+'px', '--evo-tabs-indicator-offset':number(indicator.offset, 0)+'px', '--evo-tabs-cta-background':cta.background || '#22232B', '--evo-tabs-cta-text-color':cta.textColor || '#FFFFFF' };
	}
	function applyItems(root, settings) {
		var list = root.querySelector('.evo-pn__list'), items = Array.isArray(settings.items) ? settings.items : [];
		if (!list || !items.length) { return; }
		var action = list.querySelector('.evo-pn__item--action'), links = {};
		list.querySelectorAll('[data-evo-tabs-id]').forEach(function (link) { links[link.getAttribute('data-evo-tabs-id')] = link; });
		items.forEach(function (item) {
			var link = links[item.id], row = link && link.closest('.evo-pn__item');
			if (!link || !row) { return; }
			link.textContent = item.label || item.originalLabel || item.id;
			row.hidden = item.visible === false || item.available === false;
			list.insertBefore(row, action || null);
		});
		window.dispatchEvent(new Event('resize'));
	}
	function apply(settings) {
		config = settings || config;
		var current=effective(config), root = document.querySelector('[data-evo-tabs-instance], .evo-pn__nav'); if (!root) { return; }
		applyItems(root, current);
		var vars = css(current); Object.keys(vars).forEach(function (key) { root.style.setProperty(key, vars[key]); });
		var list=root.querySelector('.evo-pn__list'), links=root.querySelectorAll('.evo-pn__link'), active=root.querySelector('.evo-pn__item--active .evo-pn__link'), button=root.querySelector('.evo-pn__configure');
		var tabStyle=(current.tab||{}).style==='button'?'button':'default'; root.setAttribute('data-evo-tabs-tab-style',tabStyle); root.setAttribute('data-evo-tabs-indicator',tabStyle==='button'?'none':((current.indicator||{}).type||'underline'));
		root.style.removeProperty('background-color'); root.style.removeProperty('border-color'); root.style.removeProperty('border-width'); root.style.removeProperty('border-style'); root.style.color=current.textColor||'#151525'; root.style.overflowX=((current.overflow||{})[window.innerWidth<=390?'mobile':window.innerWidth<=768?'tablet':'desktop']==='scroll')?'auto':'visible';
		if(list){list.style.gap=number(current.gap, 32)+'px'; list.style.paddingInline=number(current.paddingInline, 24)+'px'; list.style.minHeight=number(current.height, 56)+'px'; list.style.justifyContent=alignment(current.alignment); list.setAttribute('data-evo-tabs-alignment', current.alignment || 'center');}
		links.forEach(function(link){link.style.color=current.textColor||'#151525';link.style.removeProperty('box-shadow');}); if(active){active.style.color=current.activeColor||'#A26EFC';} if(button){button.style.backgroundColor=(current.cta||{}).background||'#22232B'; button.style.color=(current.cta||{}).textColor||'#FFFFFF';}
	}
	function exchange() {
		var token = tokenFromHash();
		var url = token ? boot.restUrl + '/exchange' : boot.restUrl;
		var options = token ? { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify({token:token}) } : { method:'GET', credentials:'same-origin', headers:{'X-WP-Nonce':boot.nonce} };
		fetch(url, options).then(function(response){return response.json().then(function(data){if(!response.ok){throw new Error(data.message || __( 'Authorization failed.', 'evo-tabs' ));} return data;});}).catch(function(error){
			if (!token) { throw error; }
			return fetch(boot.restUrl,{method:'GET',credentials:'same-origin',headers:{'X-WP-Nonce':boot.nonce}}).then(function(response){return response.json().then(function(data){if(!response.ok){throw error;} return data;});});
		}).then(function(data){
			revision = Number(data.revision); config = data.config || {}; history.replaceState(null, document.title, window.location.pathname + window.location.search); apply(config); send('READY', { viewportWidth:window.innerWidth });
		}).catch(function(error){send('ERROR',{code:'exchange_failed',message:error.message,recoverable:true});});
	}
	window.addEventListener('message', function(event) {
		if (event.origin !== window.location.origin || event.source !== window.parent) { return; }
		var message=event.data||{}; if(message.channel!==channel || message.sessionId!==boot.sessionId || Number(message.revision)<revision){return;}
		revision=Number(message.revision); if(message.type==='PATCH'||message.type==='REINITIALIZE'){apply((message.payload||{}).config); if(message.type==='REINITIALIZE'){document.dispatchEvent(new CustomEvent('evo-tabs:preview-reinitialize',{detail:{config:config}}));} send('UPDATED',{});} if(message.type==='PING'){send('PONG',{});}
	});
	document.addEventListener('click', function(event) { var selected=event.target.closest('[data-evo-tabs-select]'); if(selected){event.preventDefault(); event.stopPropagation(); send('SELECT',{id:selected.getAttribute('data-evo-tabs-select')});} }, true);
	if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',exchange);}else{exchange();}
}(window));
