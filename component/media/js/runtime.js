'use strict';
(() => {
 let sequence=0;
 function mount(root) {
  for(const el of root.querySelectorAll('[data-stgb-open],[data-stgb-close]')){
   if(el.dataset.stgbDialogBound)continue;el.dataset.stgbDialogBound='1';
   el.addEventListener('click',e=>{
    if(el.hasAttribute('data-stgb-close')){const dialog=el.closest('dialog');if(dialog?.open){e.preventDefault();dialog.close()}return}
    const dialog=root.getElementById(el.dataset.stgbOpen);if(dialog?.tagName==='DIALOG'&&dialog.hasAttribute('data-stgb-dialog')){e.preventDefault();if(!dialog.open)dialog.showModal()}
   });
  }

  const win=root.defaultView||window;
  const nodes=[...root.querySelectorAll('.stgb-d-motion-fade,.stgb-d-motion-rise,.stgb-d-motion-zoom,.stgb-motion-fade,.stgb-motion-rise,.stgb-motion-zoom,.stgb-motion-left,.stgb-motion-right')];
  if(nodes.length&&win.IntersectionObserver&&!win.matchMedia('(prefers-reduced-motion: reduce)').matches){
   const observer=new win.IntersectionObserver(entries=>{for(const entry of entries){if(entry.isIntersecting){entry.target.classList.add('stgb-visible');observer.unobserve(entry.target)}}},{threshold:.12});
   for(const node of nodes)observer.observe(node);
  }

  for(const box of root.querySelectorAll('[data-stgb-interactive]')){
   if(box.dataset.stgbReady)continue;
   box.dataset.stgbReady='1';
   const tabs=[...box.querySelectorAll('[data-stgb-tab]')], panels=[...box.querySelectorAll('[data-stgb-panel]')], counter=box.querySelector('[data-stgb-counter]');
   if(!panels.length){box.querySelectorAll('button').forEach(b=>b.disabled=true);continue}
   const id='stgb-interactive-'+(++sequence);let active=0;
   function select(i,focus=false){
    active=(i+panels.length)%panels.length;
    panels.forEach((p,j)=>{p.hidden=j!==active;if(tabs.length){p.id=id+'-panel-'+j;p.setAttribute('aria-labelledby',id+'-tab-'+j)}});
    tabs.forEach((t,j)=>{t.id=id+'-tab-'+j;t.setAttribute('aria-controls',id+'-panel-'+j);t.setAttribute('aria-selected',String(j===active));t.tabIndex=j===active?0:-1});
    if(counter)counter.textContent=(active+1)+' / '+panels.length;
    if(focus&&tabs[active])tabs[active].focus();
   }
   tabs.forEach((t,i)=>{t.addEventListener('click',()=>select(i));t.addEventListener('keydown',e=>{const next={ArrowRight:i+1,ArrowLeft:i-1,Home:0,End:panels.length-1}[e.key];if(next!==undefined){e.preventDefault();select(next,true)}})});
   box.querySelectorAll('[data-stgb-step]').forEach(b=>b.addEventListener('click',()=>select(active+Number(b.dataset.stgbStep))));
   select(0);
  }
 }
 window.STGLayoutRuntime={mount};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>mount(document));else mount(document);
})();
