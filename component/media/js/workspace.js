'use strict';
(() => {
const $=s=>document.querySelector(s), field=$('#stgb-layout');if(!field)return;
const tree=$('#stgb-sections'), inspector=$('#stgb-inspector'), frame=$('#stgb-preview'), status=$('#stgb-status'), previewStatus=$('#stgb-preview-status'), form=$('#stgb-save');
const types={hero:'Portada',heading:'Título',text:'Texto',image:'Imagen',button:'Botón',link:'Enlace',document:'Documento',cards:'Tarjetas',accordion:'Acordeón',tabs:'Pestañas',slides:'Diapositivas de texto',quote:'Cita',divider:'Separador',spacer:'Espaciador',chart:'Gráfico de barras',table:'Tabla',grid:'Cuadrícula',gallery:'Galería',news:'Noticias Joomla',list:'Lista',video:'Video',accordions:'Acordeón múltiple'};
const groups={'Contenido':['hero','heading','text','quote','image','video','list'],'Enlaces':['button','link','document'],'Colecciones':['cards','grid','gallery','news'],'Interacción':['accordion','accordions','tabs','slides'],'Estructura':['divider','spacer'],'Datos':['chart','table']};
const itemTypes=['chart','table','cards','tabs','slides','grid','gallery','list','accordions'], bodyTypes=['hero','accordion','quote'], urlTypes=['image','hero','button','link','document','video'];
const sectionOptions={style:{plain:'Blanco',soft:'Suave',accent:'Institucional'},spacing:{compact:'Compacto',normal:'Normal',large:'Amplio'},gap:{small:'Pequeño',normal:'Normal',large:'Amplio'},stack:{phone:'Móvil',tablet:'Tableta',never:'Mantener columnas'},width:{normal:'Normal',narrow:'Estrecho',wide:'Amplio'},ratio:{equal:'Iguales',third:'1/3 + 2/3','two-thirds':'2/3 + 1/3','half-quarter':'1/2 + 1/4 + 1/4','quarter-half':'1/4 + 1/4 + 1/2'},height:{auto:'Contenido',medium:'Altura media',viewport:'Altura de pantalla'},vertical:{top:'Arriba',center:'Centro',bottom:'Abajo',stretch:'Estirar'}};
const designOptions={align:{left:'Izquierda',center:'Centro',right:'Derecha'},size:{small:'Pequeño',normal:'Normal',large:'Grande',display:'Display'},space:{none:'Ninguno',small:'Pequeño',normal:'Normal',large:'Amplio'},skin:{default:'Sin decoración',soft:'Fondo suave',accent:'Principal',outline:'Borde'},motion:{none:'Ninguna',fade:'Aparecer',rise:'Ascenso',zoom:'Zoom suave'},visibility:{all:'Todos',desktop:'Escritorio',mobile:'Móvil'},shape:{default:'Tema',square:'Recto',round:'Redondeado'},ratio:{auto:'Original',square:'Cuadrado',landscape:'Panorámico',portrait:'Vertical'},fit:{cover:'Recortar',contain:'Contener'}};
const categories={'0':'Elegir categoría'};try{for(const c of JSON.parse($('#stgb-categories').value))categories[c.id]=c.title+' #'+c.id}catch{}
const mediaItems=['cards','slides','grid','gallery'];let inspectorTab='content';
const clone=x=>JSON.parse(JSON.stringify(x)), str=JSON.stringify;
function valid(d){
 if(!d||d.version!==1||!Array.isArray(d.sections)||d.sections.length>30)return false;
 let count=0;
 return d.sections.every(s=>s&&Object.hasOwn(sectionOptions.style,s.style??'plain')&&Object.entries(sectionOptions).every(([k,v])=>s[k]===undefined||Object.hasOwn(v,s[k]))&&Array.isArray(s.columns)&&s.columns.length>0&&s.columns.length<=3&&s.columns.every(c=>Array.isArray(c)&&c.length<=30&&c.every(b=>++count<=150&&b&&Object.hasOwn(types,b.type)&&typeof (b.text??'')==='string'&&(!itemTypes.includes(b.type)||Array.isArray(b.items??[])&&(b.items??[]).length<=60&&(b.items??[]).every(r=>r&&typeof r.label==='string'&&typeof r.value==='string')))));
}
let data;try{data=JSON.parse(field.value);if(!valid(data))throw Error()}catch{status.textContent='Composición incompatible con esta versión.';$('#stgb-submit').disabled=true;return}
let saved=str(data), snapshot=saved, undo=[], redo=[], selected=null, dragging=null, timer=null, serial=0, request=null;
function make(tag,text,cl){const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cl)n.className=cl;return n}
function btn(text,fn,cl='stgb-control'){const n=make('button',text,cl);n.type='button';n.onclick=fn;return n}
function label(text,child){const n=make('label',text,'stgb-field');n.append(child);return n}
function input(name,value,fn,multi=false){const i=make(multi?'textarea':'input');i.value=value??'';i.oninput=()=>{fn(i.value);changed(false)};return label(name,i)}
function select(name,choices,value,fn){const n=make('select');for(const [k,v] of Object.entries(choices)){const o=make('option',v);o.value=k;n.append(o)}n.value=value;n.onchange=()=>{fn(n.value);changed(false)};return label(name,n)}
function pathString(p){return p?.join(':')??''}
function resolve(p){if(!p)return null;const s=data.sections[p[0]],c=s?.columns[p[1]],b=c?.[p[2]];return p.length===1?s:p.length===2?c:b}
function pick(p){selected=resolve(p)?p:null;inspectorTab='content';drawTree();drawInspector();highlight()}
function highlight(){const doc=frame.contentDocument;if(!doc)return;doc.querySelectorAll('[data-stgb-node]').forEach(e=>e.classList.toggle('stgb-selected',selected!==null&&e.dataset.stgbNode===pathString(selected)))}
function state(){field.value=str(data);status.textContent=field.value===saved?'Sin cambios pendientes':'Cambios sin guardar';$('#stgb-undo').disabled=!undo.length;$('#stgb-redo').disabled=!redo.length}
function changed(full=true){
 const v=str(data);if(v!==snapshot){undo.push(snapshot);if(undo.length>60)undo.shift();redo=[];snapshot=v}
 state();if(full){if(!resolve(selected))selected=null;drawTree();drawInspector()}else drawTree();schedule();
}
function recall(from,to){if(!from.length)return;to.push(snapshot);snapshot=from.pop();data=JSON.parse(snapshot);if(!resolve(selected))selected=null;state();drawTree();drawInspector();schedule()}
function listFor(p){return p.length===1?data.sections:p.length===2?data.sections[p[0]].columns:data.sections[p[0]].columns[p[1]]}
function move(p,dir){const list=listFor(p),i=p.at(-1),j=i+dir;if(j<0||j>=list.length)return;[list[i],list[j]]=[list[j],list[i]];selected=[...p.slice(0,-1),j];changed()}
function duplicate(p){const list=listFor(p),i=p.at(-1),max=p.length===2?3:30;if(list.length>=max)return;const candidate=clone(data);let dest=p.length===1?candidate.sections:p.length===2?candidate.sections[p[0]].columns:candidate.sections[p[0]].columns[p[1]];dest.splice(i+1,0,clone(list[i]));if(!valid(candidate)){status.textContent='Límite de composición alcanzado.';return}data=candidate;selected=[...p.slice(0,-1),i+1];changed()}
function remove(p){const list=listFor(p);if(p.length===2&&list.length===1)return;if(p.length<3&&!confirm('¿Quitar la estructura seleccionada y su contenido?'))return;list.splice(p.at(-1),1);selected=p.length>1?p.slice(0,-1):null;changed()}
function addSection(){if(data.sections.length>=30)return;data.sections.push({style:'plain',columns:[[]]});selected=[data.sections.length-1];changed()}
function addColumn(p){const s=data.sections[p[0]];if(s.columns.length>=3)return;s.columns.push([]);selected=[p[0],s.columns.length-1];changed()}
function addBlock(p,type){const col=resolve(p);if(!Array.isArray(col)||col.length>=30)return;const b={type,text:''};if(bodyTypes.includes(type))b.body='';if(urlTypes.includes(type))b.url='';if(type==='image'||type==='hero')b.alt='';if(type==='news')b.source={category:0,limit:6,order:'recent'};if(itemTypes.includes(type))b.items=[];col.push(b);if(!valid(data)){col.pop();status.textContent='Límite de composición alcanzado.';return}selected=[...p,col.length-1];changed()}
function drop(event,target){
 if(!dragging||dragging.length!==3||!target||![2,3].includes(target.length))return;
 event.preventDefault();event.stopPropagation();const src=dragging;dragging=null;const list=listFor(src),to=target.length===2?resolve(target):listFor(target);if(!list||!to||!resolve(src)||list!==to&&to.length>=30)return;
 let index=target.length===2?to.length:target[2];const [b]=list.splice(src[2],1);if(list===to&&src[2]<index)index--;to.splice(index,0,b);
 selected=[target[0],target[1],index];changed();
}
function node(p,name,kind){
 const n=make('div',undefined,'stgb-tree-row '+kind), choose=btn(name,()=>pick(p),'stgb-tree-select');choose.setAttribute('aria-pressed',String(pathString(p)===pathString(selected)));choose.title=name;n.append(choose);
 if(kind==='block'||kind==='section'){const handle=make('span','⋮⋮','stgb-grip');handle.title='Arrastrar bloque';handle.draggable=true;handle.ondragstart=e=>{dragging=p;e.dataTransfer.setData('text/plain','stgb-block');e.dataTransfer.effectAllowed='move'};handle.ondragend=()=>dragging=null;n.prepend(handle)}
 if(kind==='section'){n.ondragover=e=>{if(dragging?.length===1){e.preventDefault();e.dataTransfer.dropEffect='move'}};n.ondrop=e=>{if(dragging?.length!==1)return;e.preventDefault();const from=dragging[0];dragging=null;const [section]=data.sections.splice(from,1);data.sections.splice(p[0],0,section);selected=[p[0]];changed()}}else{n.ondragover=e=>{if(dragging){e.preventDefault();e.dataTransfer.dropEffect='move'}};n.ondrop=e=>drop(e,p)}
 return n
}
function drawTree(){
 tree.replaceChildren();
 data.sections.forEach((s,si)=>{const section=make('div',undefined,'stgb-tree-section');section.append(node([si],'Sección '+(si+1),'section'));s.columns.forEach((c,ci)=>{const col=make('div',undefined,'stgb-tree-column');col.append(node([si,ci],'Columna '+(ci+1),'column'));c.forEach((b,bi)=>col.append(node([si,ci,bi],types[b.type]+(b.text?' · '+b.text.slice(0,36):''),'block')));col.append(btn('+ Elemento',()=>pick([si,ci]),'stgb-add-child'));section.append(col)});tree.append(section)});
 if(!data.sections.length)tree.append(make('p','La composición está vacía.','stgb-muted'));tree.append(btn('+ Añadir sección',addSection,'stgb-add-child'));
}
function mediaLink(){const a=make('a','Abrir gestor de medios Joomla ↗','stgb-media-link');a.href='index.php?option=com_media';a.target='_blank';a.rel='noopener';return a}
function drawInspector(){
 inspector.replaceChildren();let v=resolve(selected);
 if(!v){inspector.append(make('p','Selecciona una sección, columna o elemento en la estructura o en la vista previa.','stgb-muted'));return}
 const p=selected,kind=p.length===1?'Sección':p.length===2?'Columna':types[v.type];inspector.append(make('h3',kind));
 const tools=make('div',undefined,'stgb-inspector-tools');tools.append(btn('Subir',()=>move(p,-1)),btn('Bajar',()=>move(p,1)),btn('Duplicar',()=>duplicate(p)),btn('Quitar',()=>remove(p)));inspector.append(tools);
 if(p.length===1){
  for(const [k,txt] of Object.entries({style:'Fondo',spacing:'Espaciado',gap:'Separación',stack:'Apilar columnas',width:'Ancho del contenido',height:'Altura',vertical:'Alineación vertical'}))inspector.append(select(txt,sectionOptions[k],v[k]??({style:'plain',stack:'phone',height:'auto',vertical:'stretch'}[k]??'normal'),x=>v[k]=x));
  if(v.columns.length>1){const ratios=Object.fromEntries(Object.entries(sectionOptions.ratio).filter(([k])=>k==='equal'||(v.columns.length===2?['third','two-thirds'].includes(k):['half-quarter','quarter-half'].includes(k))));inspector.append(select('Proporción de columnas',ratios,Object.hasOwn(ratios,v.ratio)?v.ratio:'equal',x=>v.ratio=x))}
  inspector.append(input('Imagen de fondo local',v.background,x=>v.background=x));inspector.append(mediaLink());
  inspector.append(btn('+ Añadir columna',()=>addColumn(p)));return
 }
 if(p.length===2){
  for(const [title,elements] of Object.entries(groups)){inspector.append(make('h4',title));const group=make('div',undefined,'stgb-element-picker');for(const type of elements)group.append(btn(types[type],()=>addBlock(p,type)));inspector.append(group)}return
 }
 const tabs=make('div',undefined,'stgb-inspector-tabs');for(const [id,title] of [['content','Contenido'],['design','Diseño']]){const t=btn(title,()=>{inspectorTab=id;drawInspector()});t.setAttribute('aria-pressed',String(inspectorTab===id));tabs.append(t)}inspector.append(tabs);
 if(inspectorTab==='design'){
  const labels={align:'Alineación',size:'Tamaño tipográfico',space:'Espacio interior',skin:'Superficie',motion:'Animación de entrada',visibility:'Visibilidad',shape:'Forma',ratio:'Proporción de imagen',fit:'Ajuste de imagen'};
  for(const [k,choices] of Object.entries(designOptions))inspector.append(select(labels[k],choices,v.design?.[k]??Object.keys(choices)[0],x=>{v.design??={};v.design[k]=x}));
  return;
 }
 if(!['divider','spacer'].includes(v.type))inspector.append(input(v.type==='text'?'Contenido':'Título o etiqueta',v.text,x=>v.text=x,v.type==='text'));
 if(bodyTypes.includes(v.type))inspector.append(input('Contenido',v.body,x=>v.body=x,true));
 if(urlTypes.includes(v.type))inspector.append(input(['image','hero'].includes(v.type)?'Ruta de imagen local (images/...)':'URL HTTPS o ruta local',v.url,x=>v.url=x));
 if(['image','hero'].includes(v.type)){inspector.append(input('Texto alternativo',v.alt,x=>v.alt=x));inspector.append(mediaLink())}
 if(v.type==='news'){v.source??={category:0,limit:6,order:'recent'};inspector.append(select('Categoría pública',categories,String(v.source.category),x=>v.source.category=Number(x)),select('Cantidad',{'3':'3','6':'6','9':'9','12':'12','24':'24'},String(v.source.limit),x=>v.source.limit=Number(x)),select('Orden',{recent:'Recientes',oldest:'Antiguos',title:'Alfabético'},v.source.order,x=>v.source.order=x));}
 if(itemTypes.includes(v.type)){
  v.items??=[];v.items.forEach((r,i)=>{const row=make('div',undefined,'stgb-item');row.append(make('strong','Entrada '+(i+1)),input('Etiqueta',r.label,x=>r.label=x),input(v.type==='chart'?'Valor numérico':'Contenido',r.value,x=>r.value=x,v.type!=='chart'),btn('Quitar entrada',()=>{v.items.splice(i,1);changed()}));if(mediaItems.includes(v.type))row.append(input('Imagen local',r.image,x=>r.image=x),input('Texto alternativo',r.alt,x=>r.alt=x),input('Enlace',r.link,x=>r.link=x));row.append(btn('Subir',()=>{if(i>0){[v.items[i-1],v.items[i]]=[v.items[i],v.items[i-1]];changed()}}),btn('Bajar',()=>{if(i<v.items.length-1){[v.items[i+1],v.items[i]]=[v.items[i],v.items[i+1]];changed()}}));inspector.append(row)});
  if(mediaItems.includes(v.type))inspector.append(mediaLink());
  inspector.append(btn('+ Añadir entrada',()=>{if(v.items.length<60){v.items.push({label:'',value:v.type==='chart'?'0':''});changed()}}));
 }
 if(p.length===3){
  const options={};data.sections.forEach((s,si)=>s.columns.forEach((c,ci)=>{if(si!==p[0]||ci!==p[1])options[si+':'+ci]='Sección '+(si+1)+' / columna '+(ci+1)}));
  if(Object.keys(options).length){const n=make('select');const placeholder=make('option','Elegir destino');placeholder.value='';n.append(placeholder);for(const [k,t] of Object.entries(options)){const opt=make('option',t);opt.value=k;n.append(opt)}n.onchange=()=>{if(!n.value)return;const target=n.value.split(':').map(Number),dest=resolve(target);if(dest.length>=30){n.value='';return}const [b]=listFor(p).splice(p[2],1);dest.push(b);selected=[...target,dest.length-1];changed()};inspector.append(label('Mover a otra columna',n))}
 }
}
function schedule(){clearTimeout(timer);request?.abort();const id=++serial;previewStatus.textContent='Actualizando vista previa…';timer=setTimeout(()=>render(id),220)}
function escapeAttr(s){return s.replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;').replaceAll('>','&gt;')}
async function render(id){
 request=new AbortController();const payload=new FormData(form);payload.set('layout',str(data));payload.delete('operation');
 const endpoint=new URL(form.action);endpoint.searchParams.set('task','display.preview');
 try{
  const r=await fetch(endpoint,{method:'POST',body:payload,credentials:'same-origin',cache:'no-store',signal:request.signal,headers:{Accept:'application/json'}});
  const obj=await r.json();if(id!==serial)return;if(!r.ok||typeof obj.html!=='string')throw Error(obj.error||'No se pudo renderizar.');
  const css=escapeAttr(frame.dataset.css),siteCss=escapeAttr(frame.dataset.siteCss);frame.srcdoc='<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\'; media-src \'self\'; base-uri \'none\'; form-action \'none\'"><link rel="stylesheet" href="'+siteCss+'"><link rel="stylesheet" href="'+css+'"><style>body{margin:0;background:#fff}.stgb-selected{outline:2px solid #8c5a8a!important;outline-offset:-2px}.stgb-column:empty{min-height:40px;border:1px dashed #aaa}</style></head><body>'+obj.html+'</body></html>';
  previewStatus.textContent='Renderizado por el motor PHP · borrador sin publicar';
 }catch(e){if(e.name!=='AbortError'&&id===serial)previewStatus.textContent='Vista previa: '+e.message}
}
frame.onload=()=>{const doc=frame.contentDocument;if(!doc)return;window.STGLayoutRuntime?.mount(doc);doc.addEventListener('click',e=>{const a=e.target.closest('a');if(a)e.preventDefault();if(e.target.closest('button,summary'))return;const p=e.target.closest('[data-stgb-node]')?.dataset.stgbNode;if(p)pick(p.split(':').map(Number))});highlight()};
$('#stgb-preview-style').onchange=schedule;$('#stgb-preview-mode').onchange=schedule;
$('#stgb-add').onclick=addSection;
$('#stgb-undo').onclick=()=>recall(undo,redo);$('#stgb-redo').onclick=()=>recall(redo,undo);
const presets={
 'Página institucional':{version:1,sections:[{style:'accent',spacing:'large',columns:[[{type:'hero',text:'Información institucional',body:'Presentación del área y sus objetivos.'}]]},{style:'plain',ratio:'third',columns:[[{type:'heading',text:'Conócenos'},{type:'text',text:'Información introductoria.'}],[{type:'grid',text:'Áreas de trabajo',items:[{label:'Formación',value:'Cursos y talleres'},{label:'Publicaciones',value:'Guías y documentos'}]}]]}]},
 'Noticias':{version:1,sections:[{style:'plain',columns:[[{type:'heading',text:'Actualidad'},{type:'news',text:'Últimas noticias',source:{category:0,limit:6,order:'recent'}}]]}]},
 'Recursos':{version:1,sections:[{style:'soft',columns:[[{type:'heading',text:'Recursos y publicaciones'},{type:'grid',text:'Documentos',items:[{label:'Publicación',value:'Descripción',link:''},{label:'Guía',value:'Descripción',link:''}]}]]},{style:'plain',columns:[[{type:'accordion',text:'Información adicional',body:'Contenido de muestra.'}]]}]},
 'Galería y actividades':{version:1,sections:[{style:'accent',columns:[[{type:'hero',text:'Actividades',body:'Encuentros y registros.'}]]},{style:'plain',columns:[[{type:'gallery',text:'Galería',items:[{label:'Imagen 1',value:'',image:''},{label:'Imagen 2',value:'',image:''}]}],[{type:'slides',text:'Destacados',items:[{label:'Actividad',value:'Descripción'},{label:'Encuentro',value:'Descripción'}]}]]}]}
};
$('#stgb-example').onclick=()=>{
 const d=make('dialog',undefined,'stgb-library-dialog');d.append(make('h2','Biblioteca de diseños'));const list=make('div',undefined,'stgb-presets');
 for(const [title,preset] of Object.entries(presets)){const card=make('article',undefined,'stgb-preset');card.append(make('div',undefined,'stgb-preset-diagram'),make('strong',title));card.append(btn('Añadir',()=>{const next={version:1,sections:[...data.sections,...clone(preset.sections)]};if(!valid(next)){status.textContent='Límite alcanzado.';return}data=next;selected=[data.sections.length-preset.sections.length];d.close();changed()}),btn('Reemplazar',()=>{if(data.sections.length&&!confirm('¿Reemplazar el borrador visible?'))return;data=clone(preset);selected=[0];d.close();changed()}));list.append(card)}
 d.append(list,btn('Cerrar',()=>d.close()));d.onclose=()=>d.remove();document.querySelector('[data-stgb-studio]').append(d);d.showModal()
};
$('#stgb-export').onclick=()=>{const url=URL.createObjectURL(new Blob([JSON.stringify(data,null,2)],{type:'application/json'}));const a=make('a');a.href=url;a.download='stg-layout.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000)};
$('#stgb-import').onchange=async e=>{const f=e.target.files[0];if(!f)return;try{if(f.size>262144)throw Error();const d=JSON.parse(await f.text());if(!valid(d))throw Error();if(confirm('¿Reemplazar el borrador visible?')){data=d;selected=null;changed()}}catch{status.textContent='Archivo no compatible con el esquema STG.'}e.target.value=''};
let saving=false;
form.addEventListener('submit',async e=>{
 e.preventDefault();if(saving)return;const current=str(data);
 if(!valid(data)||new Blob([current]).size>262144){status.textContent='Revisa tamaño y estructura.';return}
 saving=true;$('#stgb-submit').disabled=true;status.textContent='Guardando…';const payload=new FormData(form);payload.set('layout',current);
 try{
  const endpoint=new URL(form.action);endpoint.searchParams.set('task','display.saveDraft');
  const r=await fetch(endpoint,{method:'POST',body:payload,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
  const result=await r.json();if(!r.ok||!Number.isInteger(result.revision))throw Error(result.error||'Guardado no confirmado.');
  saved=current;document.querySelectorAll('.stgb-admin input[name=revision]').forEach(x=>x.value=result.revision);
  document.querySelectorAll('.stgb-admin button[name=operation][value=publish]').forEach(x=>x.disabled=false);
  const sub=document.querySelector('.stgb-document-title .stgb-subtitle');if(sub)sub.textContent=sub.textContent.replace(/Revisión \d+/,'Revisión '+result.revision);
  state();if(str(data)===saved)status.textContent='Borrador guardado · revisión '+result.revision;
 }catch(err){status.textContent='No guardado: '+err.message}
 finally{saving=false;$('#stgb-submit').disabled=false}
});
document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();form.requestSubmit()}});
document.querySelectorAll('.stgb-admin form:not(#stgb-save)').forEach(f=>f.addEventListener('submit',e=>{if(str(data)!==saved){e.preventDefault();status.textContent='Guarda primero el borrador.'}else if(e.submitter?.value==='unpublish'&&!confirm('¿Retirar la composición pública?'))e.preventDefault()}));
window.addEventListener('beforeunload',e=>{if(str(data)!==saved){e.preventDefault();e.returnValue=''}});
state();drawTree();drawInspector();schedule();
})();
