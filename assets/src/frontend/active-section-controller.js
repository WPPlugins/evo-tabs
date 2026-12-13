(function(global){'use strict';
	function create(root,links,offset){var preview=root.closest('[data-native-preview]'),scroller=preview&&preview.closest('.evo-tabs-admin__preview--native'),scrollTarget=scroller||global,observer=null,timer=0,active=null,clickLockUntil=0,sections=links.map(function(link){var row=link.closest('.evo-pn__item'),target=preview?preview.querySelector(link.hash):document.querySelector(link.hash);return target&&(!row||!row.hidden)?{id:link.hash.slice(1),link:link,target:target}:null;}).filter(Boolean);
		function visibleSections(){return sections.filter(function(item){var row=item.link.closest('.evo-pn__item');return !row||!row.hidden;}).sort(function(a,b){if(a.link===b.link){return 0;}return a.link.compareDocumentPosition(b.link)&global.Node.DOCUMENT_POSITION_FOLLOWING?-1:1;});}
		function reveal(link) {
			if (!link || root.scrollWidth <= root.clientWidth) { return; }

			var viewport = root.getBoundingClientRect();
			var tab = link.getBoundingClientRect();
			var left = tab.left + tab.width / 2 - (viewport.left + root.clientLeft + root.clientWidth / 2);
			root.scrollBy({
				left: left,
				behavior: global.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
			});
		}
		function activate(id,source){var match=null;sections.forEach(function(item){var on=item.id===id,row=item.link.closest('.evo-pn__item');if(row){row.classList.toggle('evo-pn__item--active',on);}if(on){item.link.setAttribute('aria-current','location');match=item;}else{item.link.removeAttribute('aria-current');}});if(!match){return;}if(source==='click'){clickLockUntil=Date.now()+700;}if(active===id){return;}active=id;if(source!=='initial'){reveal(match.link);}root.dispatchEvent(new CustomEvent('evo-tabs:active-change',{detail:{sectionId:id,source:source||'scroll'}}));}
		function select(){if(Date.now()<clickLockUntil){return;}var current=visibleSections(),clearance=offset(),viewportTop=scroller?scroller.getBoundingClientRect().top:0,viewportHeight=scroller?scroller.clientHeight:global.innerHeight,line=viewportTop+viewportHeight*.35,best=null;current.forEach(function(item){var top=item.target.getBoundingClientRect().top-clearance;if(top<=line&&(!best||top>best.top)){best={item:item,top:top};}});if(!best){var first=current.filter(function(item){return item.target.getBoundingClientRect().bottom>viewportTop+clearance;})[0];if(first){best={item:first};}}if((scroller?scroller.scrollTop+scroller.clientHeight>=scroller.scrollHeight-2:global.innerHeight+global.scrollY>=document.documentElement.scrollHeight-2)&&current.length){best={item:current[current.length-1]};}if(best){activate(best.item.id,'scroll');}}
		function schedule(){if(timer){return;}timer=global.setTimeout(function(){timer=0;select();},100);}
		function start(){var current=visibleSections();if(!current.length){return;}activate(current[0].id,'initial');if('IntersectionObserver' in global){observer=new IntersectionObserver(schedule,{root:scroller||null,rootMargin:'-'+offset()+'px 0px -55% 0px',threshold:[0,.01,.5,1]});sections.forEach(function(item){observer.observe(item.target);});}scrollTarget.addEventListener('scroll',schedule,{passive:true});global.addEventListener('resize',schedule,{passive:true});schedule();}
		function stop(){if(observer){observer.disconnect();}scrollTarget.removeEventListener('scroll',schedule);global.removeEventListener('resize',schedule);if(timer){clearTimeout(timer);}}
		return{start:start,activate:activate,stop:stop};}
	global.EvoTabsFrontend=global.EvoTabsFrontend||{};global.EvoTabsFrontend.ActiveSectionController={create:create};
}(window));
