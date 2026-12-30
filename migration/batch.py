#!/usr/bin/env python3
"""Read-only dry run by default. Explicit output is local only and may contain institutional data."""
import argparse,json,os,tarfile,zipfile
from pathlib import Path
from collections import Counter
from inventory import embedded_layouts,LIMIT
from convert import convert
def content(path):
    if zipfile.is_zipfile(path):
        with zipfile.ZipFile(path) as z:
            members=[m for m in z.infolist() if not m.is_dir() and Path(m.filename).name=='content.json']
            if len(members)!=1 or members[0].file_size>LIMIT:raise ValueError('content.json ambiguo o demasiado grande')
            return json.loads(z.read(members[0]))
    if tarfile.is_tarfile(path):
        with tarfile.open(path) as t:
            members=[m for m in t if m.isfile() and Path(m.name).name=='content.json']
            if len(members)!=1 or members[0].size>LIMIT:raise ValueError('content.json ambiguo o demasiado grande')
            return json.load(t.extractfile(members[0]))
    if path.stat().st_size>LIMIT:raise ValueError('Archivo demasiado grande')
    return json.loads(path.read_text())
def run(path,output=None):
    records=content(path)
    if not isinstance(records,list):raise ValueError('Se esperaba un inventario de artículos')
    stats=Counter()
    if output:
        os.umask(0o077);output.mkdir(mode=0o700,parents=False,exist_ok=False)
    for article in records:
        ident=article.get('id')
        if isinstance(ident,str) and ident.isascii() and ident.isdecimal() and len(ident)<=10:ident=int(ident)
        if not isinstance(ident,int) or ident<1:continue
        for field in ('introtext','fulltext'):
            val=article.get(field,'')
            if not isinstance(val,str) or len(val)>LIMIT:continue
            for i,src in enumerate(embedded_layouts(val)):
                stats['layouts']+=1
                try:
                    layout,report=convert(src)
                    raw=json.dumps(layout,ensure_ascii=False,separators=(',',':'))
                    if len(raw.encode())>262144:raise ValueError('tamaño')
                except (ValueError,TypeError,AttributeError):stats['errors']+=1;continue
                if not layout['sections']:stats['empty']+=1;continue
                stats['drafts']+=1;stats['blocks']+=sum(len(c) for s in layout['sections'] for c in s['columns']);stats['warnings']+=len(report)
                if output:
                    name=f'article-{ident}-{field}-{i+1}'
                    (output/(name+'.json')).write_text(raw,encoding='utf-8')
                    (output/(name+'.warnings.json')).write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8')
    return dict(stats)
if __name__=='__main__':
    p=argparse.ArgumentParser();p.add_argument('archive',type=Path);p.add_argument('--output',type=Path,help='Directorio nuevo PRIVADO, fuera de Git; no importa ni modifica Joomla');a=p.parse_args();print(json.dumps(run(a.archive,a.output),indent=2))
