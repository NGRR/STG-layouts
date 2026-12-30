'use strict';
(() => {
 const form=document.querySelector('#stgb-migration-form');if(!form)return;
 const file=document.querySelector('#stgb-migration-file'),status=document.querySelector('#stgb-migration-status'),stage=document.querySelector('#stgb-migration-stage'),check=document.querySelector('#stgb-migration-check'),results=document.querySelector('#stgb-migration-results');let raw=null,busy=false;
 const make=(tag,t)=>{const el=document.createElement(tag);if(t!==undefined)el.textContent=t;return el};
 function show(o){
  results.replaceChildren();results.append(make('h3','Preparados: '+o.counts.staged+' · Listos: '+o.counts.ready+' · Omitidos: '+o.counts.skipped));
  const table=make('table');table.className='table';const head=make('thead'),tr=make('tr');for(const t of ['Artículo','Advertencias','Estado','Detalle'])tr.append(make('th',t));head.append(tr);table.append(head);const body=make('tbody');
  for(const row of o.rows){const tr=make('tr');const a=make('a','#'+row.id);a.href='index.php?option=com_stgbuilder&id='+encodeURIComponent(row.id);const cell=make('td');cell.append(a);tr.append(cell,make('td',row.warnings),make('td',({ready:'Listo',staged:'Borrador',skipped:'Omitido'})[row.status]),make('td',row.message));body.append(tr)}table.append(body);results.append(table);
 }
 async function send(apply){
  if(busy)return;busy=true;stage.disabled=true;check.disabled=true;status.textContent=apply?'Preparando borradores…':'Comprobando…';
  try{
   if(!apply){const f=file.files[0];if(!f||f.size>8000000)throw Error('Selecciona un bundle de hasta 8 MB.');raw=await f.text()}
   if(raw===null)throw Error('Primero comprueba el bundle.');
   const fd=new FormData(form);fd.set('bundle',raw);const endpoint=new URL(form.action);endpoint.searchParams.set('task',apply?'display.migrationStage':'display.migrationPreview');
   const r=await fetch(endpoint,{method:'POST',body:fd,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const o=await r.json();
   if(!r.ok||!o.counts)throw Error(o.error||'Operación no confirmada');
   show(o);status.textContent=apply?'Completado. No se publicó ninguna composición.':'Comprobación completada. No se modificaron datos.';
   if(!apply&&o.counts.ready>0)stage.disabled=false;
  }catch(e){raw=null;status.textContent=e.message}
  finally{busy=false;check.disabled=false}
 }
 file.addEventListener('change',()=>{raw=null;stage.disabled=true;results.replaceChildren();status.textContent=''});
 form.addEventListener('submit',e=>{e.preventDefault();send(false)});
 stage.addEventListener('click',()=>{if(confirm('¿Preparar los borradores nuevos verificados? No se sobrescribirán composiciones.'))send(true)});
})();
