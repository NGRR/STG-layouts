'use strict';
(() => {
 const f=document.querySelector('#stgb-theme-form');if(!f)return;
 const frame=document.querySelector('#stgb-theme-preview'),status=document.querySelector('#stgb-theme-status'),previewStatus=document.querySelector('#stgb-theme-preview-status');
 const values=()=>JSON.stringify([...new FormData(f)].filter(([k])=>k.startsWith('theme['))),saved=values();let submitting=false,timer,seq=0,controller;
 const esc=s=>s.replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;').replaceAll('>','&gt;');
 function schedule(){clearTimeout(timer);controller?.abort();status.textContent=values()===saved?'Sin cambios':'Cambios sin guardar';const current=++seq;timer=setTimeout(()=>render(current),180)}
 async function render(current){
  controller=new AbortController();previewStatus.textContent='Actualizando…';
  try{const url=new URL(f.action);url.searchParams.set('task','display.themePreview');const r=await fetch(url,{method:'POST',body:new FormData(f),credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}});const o=await r.json();if(current!==seq)return;if(!r.ok||typeof o.html!=='string')throw Error(o.error||'No disponible');
   frame.srcdoc='<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\'; base-uri \'none\'; form-action \'none\'"><link rel="stylesheet" href="'+esc(frame.dataset.siteCss)+'"><link rel="stylesheet" href="'+esc(frame.dataset.css)+'"></head><body>'+o.html+'</body></html>';previewStatus.textContent='Vista previa del estilo · menú y contenido de muestra';
  }catch(e){if(e.name!=='AbortError'&&current===seq)previewStatus.textContent='Vista previa: '+e.message}
 }
 frame.addEventListener('load',()=>{frame.contentDocument?.addEventListener('click',e=>{if(e.target.closest('a'))e.preventDefault()})});
 f.addEventListener('input',e=>{if(e.target.type==='color'){const out=e.target.nextElementSibling;if(out)out.textContent=e.target.value}schedule()});
 f.addEventListener('submit',()=>{submitting=true});
 const style=document.querySelector('#stgb-style-switch');style.addEventListener('change',()=>{if(values()!==saved&&!confirm('¿Descartar cambios del estilo actual?')){style.value=f.elements.style_id.value;return}submitting=true;location.href='index.php?option=com_stgbuilder&view=theme&style_id='+encodeURIComponent(style.value)});
 window.addEventListener('beforeunload',e=>{if(!submitting&&values()!==saved){e.preventDefault();e.returnValue=''}});
 schedule();
})();
