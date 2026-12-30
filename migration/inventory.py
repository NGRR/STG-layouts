#!/usr/bin/env python3
"""Read-only structural inventory of authorized JSON references; no private values in report."""
import argparse, json, re, tarfile, zipfile
from collections import Counter
from pathlib import Path
LIMIT=32*1024*1024
TOTAL=512*1024*1024
MAX_FILES=1000
KNOWN={'layout','section','row','column','text','headline','image','button','divider','gallery','grid','panel','slideshow','slider','tabs','accordion','video','map','widget','widgetkit','module','html','list','icon','overlay','switcher','quotation','alert','popover','joomla_module','mod_widgetkit','mod_breezingforms','description_list','button_item','grid_item','accordion_item','list_item','gallery_item','popover_item','slideshow_item','switcher_item','slider_item','description_list_item'}
def inputs(path):
 if zipfile.is_zipfile(path):
  with zipfile.ZipFile(path) as z:
   for f in z.infolist():
    if f.filename.lower().endswith('.json') and not f.is_dir() and f.file_size<=LIMIT:
     yield z.read(f)
 elif tarfile.is_tarfile(path):
  with tarfile.open(path) as t:
   for f in t:
    if f.isfile() and f.name.lower().endswith('.json') and f.size<=LIMIT:
     stream=t.extractfile(f)
     if stream: yield stream.read(LIMIT+1)
 else:
  if path.stat().st_size>LIMIT: raise ValueError('JSON supera límite de lectura')
  yield path.read_bytes()
def embedded_layouts(text):
 # Decode complete JSON rather than searching for the first -->, which may
 # appear inside the serialized content of a text element.
 decoder=json.JSONDecoder()
 for match in re.finditer(r'<!--\s*(?=\{)',text):
  try: obj,end=decoder.raw_decode(text,match.end())
  except (ValueError,RecursionError):continue
  if isinstance(obj,dict) and obj.get('type')=='layout' and text[end:].lstrip().startswith('-->'):
   yield obj

def scan(paths):
 counts=Counter();keys=Counter();result=Counter();size=0
 def walk(obj,depth=0):
  if depth>64:return
  if isinstance(obj,list):
   for v in obj:walk(v,depth+1)
  elif isinstance(obj,dict):
   t=obj.get('type')
   if isinstance(t,str) and ('props' in obj or 'children' in obj):
    kind=t if t in KNOWN else '__otro__'
    counts[kind]+=1
    if kind=='layout':result['layout_roots']+=1
    props=obj.get('props')
    if isinstance(props,dict):
     for k in props:
      # only allow schema vocabulary (not custom labels or actual IDs)
      if k in ('content','image','image_alt','link','title','animation','width','height','style','layout','source','dynamic','columns','margin','padding','position','media','background','class','id'):
       keys[kind+'.'+k]+=1
   for v in obj.values():walk(v,depth+1)
  elif isinstance(obj,str) and len(obj)<=LIMIT:
   if obj.lstrip().startswith(('{','[')):
    try:
     walk(json.loads(obj),depth+1)
     return
    except (ValueError,RecursionError):pass
   if '<!--' in obj:
    for layout in embedded_layouts(obj):
     result['embedded_layouts']+=1
     walk(layout,depth+1)
 for path in paths:
  for raw in inputs(path):
   size+=len(raw);result['json_files']+=1
   if size>TOTAL or result['json_files']>MAX_FILES:raise ValueError('Límite de inventario alcanzado')
   try:walk(json.loads(raw))
   except (UnicodeError,ValueError,RecursionError):result['unreadable']+=1
 return {'summary':dict(result),'element_counts':dict(counts.most_common()),'observed_property_counts':dict(keys.most_common()),'note':'No contiene datos de contenido. Cero nodos no implica ausencia de layouts: el formato puede ser distinto.'}
if __name__=='__main__':
 p=argparse.ArgumentParser();p.add_argument('inputs',nargs='+',type=Path);a=p.parse_args();print(json.dumps(scan(a.inputs),ensure_ascii=False,indent=2))
