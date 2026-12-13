(function(global){'use strict';
	function create(root){var live=null;
		function apply(){live=document.createElement('span');live.className='screen-reader-text';live.setAttribute('aria-live','polite');root.appendChild(live);}
		function announce(message){if(live){live.textContent='';setTimeout(function(){live.textContent=message;},0);}}
		function focusTarget(target,mode){var selected=mode==='panel'||mode==='none'?mode:'heading';if(selected==='none'){return false;}var destination=selected==='panel'?target:(target.querySelector('h1,h2,h3,h4,h5,h6')||target),temporary=!destination.hasAttribute('tabindex');if(temporary){destination.setAttribute('tabindex','-1');}destination.focus({preventScroll:true});if(temporary){destination.addEventListener('blur',function(){destination.removeAttribute('tabindex');},{once:true});}return true;}
		function destroy(){if(live&&live.parentNode){live.parentNode.removeChild(live);}}
		return{apply:apply,announce:announce,focusTarget:focusTarget,destroy:destroy};}
	global.EvoTabsFrontend=global.EvoTabsFrontend||{};global.EvoTabsFrontend.A11yController={create:create};
}(window));
