'use strict';
(() => {
 const studio=document.querySelector('[data-stgb-studio]');if(!studio)return;
 document.body.classList.add('stgb-studio-active');
 // Move to body to escape Joomla's stacking contexts and free the entire viewport.
 document.body.append(studio);
 const messages=document.querySelector('#system-message-container');
 if(messages&&messages.querySelector('joomla-alert,.alert')){messages.classList.add('stgb-studio-messages');studio.append(messages)}
 // The Joomla shell stays in DOM for compatibility, but cannot receive keyboard focus.
 for(const el of document.body.children){if(el!==studio&&!['SCRIPT','STYLE','LINK'].includes(el.tagName))el.inert=true}
 const work=studio.querySelector('.stgb-work');
 for(const button of studio.querySelectorAll('[data-pane]'))button.addEventListener('click',()=>{const name=button.dataset.pane;const hidden=work.classList.toggle('stgb-hide-'+name);button.setAttribute('aria-pressed',String(!hidden))});
 const wrap=studio.querySelector('.stgb-frame-wrap'),frame=wrap?.querySelector('iframe');
 if(wrap&&frame){
  let width='fit';
  const resize=()=>{const available=Math.max(1,wrap.clientWidth-24);const siteWidth=width==='fit'?available:Number(width);const scale=Math.min(1,available/siteWidth);frame.style.width=siteWidth+'px';frame.style.height=Math.max(1,(wrap.clientHeight-24)/scale)+'px';frame.style.transform='scale('+scale+')';frame.style.transformOrigin='top left';const viewport=frame.parentElement;viewport.style.width=(siteWidth*scale)+'px';viewport.style.height=(Math.max(1,wrap.clientHeight-24))+'px';};
  const viewport=document.createElement('div');viewport.className='stgb-viewport';frame.before(viewport);viewport.append(frame);
  studio.querySelectorAll('[data-width]').forEach(b=>b.addEventListener('click',()=>{width=b.dataset.width;studio.querySelectorAll('[data-width]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));resize()}));
  new ResizeObserver(resize).observe(wrap);resize();
 }
})();
