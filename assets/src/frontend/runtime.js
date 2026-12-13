(function(global){'use strict';var api=global.EvoTabsFrontend||{},instances=[];
	function merge(base,override){var result=JSON.parse(JSON.stringify(base||{}));Object.keys(override||{}).forEach(function(key){result[key]=override[key]&&typeof override[key]==='object'&&!Array.isArray(override[key])?merge(result[key]||{},override[key]):override[key];});return result;}
	function previewDevice(root){var preview=root.closest('[data-native-preview]'),canvas=preview&&preview.closest('[data-device]'),device=canvas&&canvas.getAttribute('data-device');return ['desktop','tablet','mobile'].indexOf(device)>=0?device:null;}
	function viewportWidth(root){var device=previewDevice(root);if(device){return device==='mobile'?390:(device==='tablet'?768:1024);}return global.innerWidth;}
	function effective(root,config){var responsive=config.responsive||{},value=config,width=viewportWidth(root);if(width<=768){value=merge(value,responsive.tablet||{});}if(width<=390){value=merge(value,responsive.mobile||{});}return value;}
	function align(value){var rtl=global.getComputedStyle(global.document.documentElement).direction==='rtl';return value==='right'?(rtl?'flex-start':'flex-end'):value==='left'?(rtl?'flex-end':'flex-start'):'center';}
	function number(value,fallback){return value===null||typeof value==='undefined'||value===''?fallback:Number(value);}
	function overflowMode(root,config){var overflow=(config||{}).overflow||{},width=viewportWidth(root);return width<=390?(overflow.mobile||'scroll'):(width<=768?(overflow.tablet||'scroll'):(overflow.desktop||'wrap'));}
	function apply(root,config){var current=effective(root,config),indicator=current.indicator||{},tab=current.tab||{},menu=current.menu||{},tabStyle=tab.style==='button'?'button':'default',cta=current.cta||{},navigationBackground=current.background||'transparent',list=root.querySelector('.evo-pn__list'),mode=overflowMode(root,current),toggle=root.querySelector('[data-evo-tabs-menu-toggle]'),vars={'--evo-tabs-alignment':align(current.alignment),'--evo-tabs-height':number(current.height,56)+'px','--evo-tabs-gap':number(current.gap,32)+'px','--evo-tabs-padding-inline':number(current.paddingInline,24)+'px','--evo-tabs-background':navigationBackground,'--evo-tabs-sticky-background':navigationBackground,'--evo-tabs-text-color':current.textColor||'#151525','--evo-tabs-active-color':current.activeColor||'#A26EFC','--evo-tabs-tab-background':tabStyle==='button'?(tab.background||'transparent'):'transparent','--evo-tabs-tab-hover-background':tabStyle==='button'?(tab.hoverBackground||'transparent'):'transparent','--evo-tabs-tab-active-background':tabStyle==='button'?(tab.activeBackground||'transparent'):'transparent','--evo-tabs-tab-border-color':tabStyle==='button'?(tab.borderColor||'transparent'):'transparent','--evo-tabs-tab-border-width':(tabStyle==='button'?number(tab.borderWidth,0):0)+'px','--evo-tabs-tab-border-radius':(tabStyle==='button'?number(tab.borderRadius,0):0)+'px','--evo-tabs-tab-padding-inline':(tabStyle==='button'?number(tab.paddingInline,0):0)+'px','--evo-tabs-indicator-color':indicator.color||'#A26EFC','--evo-tabs-indicator-thickness':number(indicator.thickness,2)+'px','--evo-tabs-indicator-offset':number(indicator.offset,0)+'px','--evo-tabs-menu-button-background':menu.background||'transparent','--evo-tabs-menu-button-text-color':menu.textColor||'#151525','--evo-tabs-cta-background':cta.background||'#22232B','--evo-tabs-cta-text-color':cta.textColor||'#FFFFFF'};Object.keys(vars).forEach(function(key){root.style.setProperty(key,vars[key]);});['--evo-tabs-border-color','--evo-tabs-border-width'].forEach(function(key){root.style.removeProperty(key);});root.setAttribute('data-evo-tabs-tab-style',tabStyle);root.setAttribute('data-evo-tabs-indicator',tabStyle==='button'?'none':(indicator.type||'underline'));root.setAttribute('data-evo-tabs-shadow','false');root.setAttribute('data-evo-tabs-overflow',mode);if(mode!=='scroll'){root.classList.remove('is-scrollbar-near');}if(toggle){toggle.hidden=mode!=='menu';if(mode!=='menu'){root.setAttribute('data-evo-tabs-menu-open','false');toggle.setAttribute('aria-expanded','false');}}if(list){list.setAttribute('data-evo-tabs-alignment',current.alignment||'center');}}
	function setupScrollbarProximity(root){function move(event){var bounds=root.getBoundingClientRect(),scrollMode=root.getAttribute('data-evo-tabs-overflow')==='scroll',hasOverflow=root.scrollWidth>root.clientWidth,nearBottom=bounds.bottom-event.clientY<=40&&event.clientY>=bounds.top;root.classList.toggle('is-scrollbar-near',scrollMode&&hasOverflow&&nearBottom);}function leave(){root.classList.remove('is-scrollbar-near');}root.addEventListener('pointermove',move,{passive:true});root.addEventListener('pointerleave',leave,{passive:true});return{destroy:function(){root.removeEventListener('pointermove',move);root.removeEventListener('pointerleave',leave);root.classList.remove('is-scrollbar-near');}};}
	function setupMenu(root) {
		var list = root.querySelector('.evo-pn__list');
		var button = root.querySelector('[data-evo-tabs-menu-toggle]');
		if (!list || !button) { return { close:function(){}, toggle:function(){}, destroy:function(){} }; }
		root.setAttribute('data-evo-tabs-menu-open','false');
		function isOpen() { return root.getAttribute('data-evo-tabs-menu-open') === 'true'; }
		function close() {
			if (!isOpen()) { return false; }
			root.setAttribute('data-evo-tabs-menu-open','false');
			button.setAttribute('aria-expanded','false');
			return true;
		}
		function toggle() {
			var open = !isOpen();
			root.setAttribute('data-evo-tabs-menu-open',open?'true':'false');
			button.setAttribute('aria-expanded',open?'true':'false');
		}
		function outside(event) { if (isOpen() && !root.contains(event.target)) { close(); } }
		function key(event) {
			if (event.key !== 'Escape' || !isOpen()) { return; }
			event.preventDefault();
			event.stopPropagation();
			close();
			if (!button.hidden) { button.focus(); }
		}
		document.addEventListener('click',outside);
		root.addEventListener('keydown',key);
		return {
			close:close,
			toggle:toggle,
			destroy:function(){
				document.removeEventListener('click',outside);
				root.removeEventListener('keydown',key);
				root.setAttribute('data-evo-tabs-menu-open','false');
				button.setAttribute('aria-expanded','false');
				button.hidden=true;
			}
		};
	}
	function init(root) {
		if (root.getAttribute('data-evo-tabs-ready')) { return; }
		var node=root.querySelector('[data-evo-tabs-config]'),payload={config:{}};
		try { payload=JSON.parse(node?node.textContent:'{}'); } catch(error) { return; }
		var config=payload.config||{},links=Array.prototype.slice.call(root.querySelectorAll('[data-evo-pn-section]')),menu=setupMenu(root),scrollbar=setupScrollbarProximity(root);
		apply(root,config);
		var sticky=api.StickyController.create(root,config),a11y=api.A11yController.create(root),active=api.ActiveSectionController.create(root,links,function(){return sticky.offset()+root.offsetHeight;}),focusMode=((config.accessibility||{}).focusTarget||'heading'),scroll=api.ScrollController.create(root,function(){return sticky.offset()+root.offsetHeight;},active,a11y,focusMode);
		a11y.apply();
		sticky.start();
		active.start();
		function click(event) {
			var menuButton=event.target.closest('[data-evo-tabs-menu-toggle]'),link=event.target.closest('[data-evo-pn-section]'),cta=event.target.closest('[data-evo-tabs-cta-mode]');
			if (menuButton) {
				event.preventDefault();
				event.stopImmediatePropagation();
				menu.toggle();
				return;
			}
			if (link) {
				event.preventDefault();
				var menuWasOpen=root.getAttribute('data-evo-tabs-overflow')==='menu'&&root.getAttribute('data-evo-tabs-menu-open')==='true';
				menu.close();
				if(event.detail===0&&focusMode==='none'&&menuWasOpen){var visibleMenuButton=root.querySelector('[data-evo-tabs-menu-toggle]');if(visibleMenuButton&&!visibleMenuButton.hidden){visibleMenuButton.focus();}}
				scroll.navigate(link.hash.slice(1),event.detail===0?'keyboard':'pointer');
				return;
			}
			if (cta) {
				var mode=cta.getAttribute('data-evo-tabs-cta-mode');
				menu.close();
				if (mode==='link') { return; }
				var selector=mode==='cart'?'form.cart,.single_add_to_cart_button':'#yith-wapo-container,.yith-wapo-block,.yith-wapo-container,.yith_wapo_groups_container,form.cart,.single_add_to_cart_button',target=document.querySelector(selector);
				if (target) {
					event.preventDefault();
					var top=target.getBoundingClientRect().top+global.scrollY-sticky.offset()-root.offsetHeight-8;
					global.scrollTo({top:Math.max(0,top),behavior:global.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
					if (event.detail===0) {
						var focus=mode==='cart'?(target.matches('.single_add_to_cart_button')?target:target.querySelector('.single_add_to_cart_button')):target;
						if (focus) {
							if (!focus.hasAttribute('tabindex')&&!/^(A|BUTTON|INPUT|SELECT|TEXTAREA)$/.test(focus.tagName)) { focus.setAttribute('tabindex','-1'); }
							focus.focus({preventScroll:true});
						}
					}
				}
			}
		}
		root.addEventListener('click',click);
		root.setAttribute('data-evo-tabs-ready','true');
		instances.push({root:root,destroy:function(){root.removeEventListener('click',click);sticky.stop();active.stop();scroll.cancel();scrollbar.destroy();a11y.destroy();menu.destroy();root.removeAttribute('data-evo-tabs-ready');}});
		if (!root.closest('[data-native-preview]')&&global.location&&global.location.hash&&links.some(function(link){return link.hash===global.location.hash;})) { scroll.navigate(global.location.hash.slice(1),'initial'); }
	}
	function start(){Array.prototype.forEach.call(document.querySelectorAll('[data-evo-tabs-instance]'),init);}
	function destroy(){instances.forEach(function(instance){instance.destroy();});instances=[];}
	global.EvoTabsFrontend=api;api.RuntimeController={start:start,destroy:destroy};global.addEventListener('resize',function(){instances.forEach(function(instance){var node=instance.root.querySelector('[data-evo-tabs-config]');if(node){try{apply(instance.root,JSON.parse(node.textContent).config||{});}catch(error){}}});},{passive:true});if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',start);}else{start();}
}(window));
