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
                    if len(raw.encode())>1048576:raise ValueError('tamaño')
                except (ValueError,TypeError,AttributeError):stats['errors']+=1;continue
                if not layout['sections']:stats['empty']+=1;continue
                stats['drafts']+=1;stats['blocks']+=sum(len(c) for s in layout['sections'] for r in s['rows'] for c in r['columns']);stats['warnings']+=len(report)
                if output:
                    name=f'article-{ident}-{field}-{i+1}'
                    (output/(name+'.json')).write_text(raw,encoding='utf-8')
                    (output/(name+'.warnings.json')).write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8')
    return dict(stats)
def bundle(path,output):
    # The bundle contains institutional text and is intentionally excluded from Git.
    dest=output.resolve();repo=Path(__file__).resolve().parents[1]
    if dest.is_relative_to(repo):raise ValueError('El bundle privado debe guardarse fuera del repositorio')
    rows=[];summary=Counter()
    for article in content(path):
        ident=article.get('id');catid=article.get('catid');alias=article.get('alias')
        if not str(ident).isdigit() or not str(catid).isdigit() or not isinstance(alias,str) or not alias:continue
        layouts=[o for field in ('introtext','fulltext') for o in embedded_layouts(article.get(field,'') or '')]
        if len(layouts)!=1:
            if len(layouts)>1:summary['multiple_layouts']+=1
            continue
        try:
            layout,report=convert(layouts[0])
            if not layout['sections'] or len(json.dumps(layout,ensure_ascii=False,separators=(',',':')).encode())>1048576:raise ValueError('layout')
        except (ValueError,TypeError,AttributeError):summary['invalid']+=1;continue
        rows.append({'article_id':int(ident),'catid':int(catid),'alias':alias,'layout':layout,'warnings':len(report)})
        summary['drafts']+=1;summary['warnings']+=len(report)
    payload=json.dumps({'schema':'stg-migration-1','entries':rows},ensure_ascii=False,separators=(',',':')).encode()
    if len(payload)>8_000_000:raise ValueError('Bundle supera límite de 8 MB; dividir por conjunto')
    os.umask(0o077)
    with dest.open('xb') as handle:handle.write(payload)
    print(json.dumps({**summary,'bytes':len(payload)},indent=2))
if __name__=='__main__':
    p=argparse.ArgumentParser();p.add_argument('archive',type=Path)
    group=p.add_mutually_exclusive_group()
    group.add_argument('--output',type=Path,help='Directorio nuevo PRIVADO, fuera de Git; no importa ni modifica Joomla')
    group.add_argument('--bundle',type=Path,help='Archivo JSON nuevo y PRIVADO, fuera de Git, para preflight en Joomla')
    a=p.parse_args()
    if a.bundle:bundle(a.archive,a.bundle)
    else:print(json.dumps(run(a.archive,a.output),indent=2))
