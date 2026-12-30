'use strict';
(() => {
 let sequence=0;
 function mount(root) {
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
