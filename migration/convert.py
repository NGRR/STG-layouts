#!/usr/bin/env python3
"""Offline conversion of owned exported layout JSON, no network and no server writes."""
import argparse,json,re,html
from html.parser import HTMLParser
from pathlib import Path
class Plain(HTMLParser):
    def __init__(self): super().__init__(convert_charrefs=True); self.parts=[]; self.unsafe=False
    def handle_starttag(self,tag,attrs):
        if tag in ('script','style','iframe','object','embed','form','svg','math','video','audio','canvas','table') or any(k.startswith('on') for k,v in attrs): self.unsafe=True
        if tag in ('br','p','div','li','h1','h2','h3','h4'): self.parts.append('\n')
        if tag in ('a','img'): self.unsafe=True
    def handle_data(self,data): self.parts.append(data)
def plain(value):
    if not isinstance(value,str): return None
    p=Plain();p.feed(value)
    if p.unsafe or re.search(r'\{[^{}]{1,100}\}',value): return None
    return re.sub(r'\n{3,}','\n\n',''.join(p.parts)).strip()
def convert(src):
    if not isinstance(src,dict) or src.get('type')!='layout': raise ValueError('Formato de origen no reconocido')
    report=[]; sections=[]
    def warn(path,n,why):
        report.append({'path':path,'type':n.get('type','?') if isinstance(n,dict) else '?','reason':why})
    def block(n,path):
        t=n.get('type');p=n.get('props',{})
        if not isinstance(p,dict): warn(path,n,'propiedades inválidas');return None
        if t in ('text','headline'):
            value=plain(p.get('content',''))
            if value is None:warn(path,n,'HTML con enlaces, multimedia, scripts o código especial; requiere reconstrucción manual');return None
            if not value:return None
            if len(value.encode())>(16000 if t=='text' else 500):warn(path,n,'texto supera límite');return None
            if '<' in p.get('content',''):warn(path,n,'texto convertido a plano; formato visual omitido')
            return {'type':'text' if t=='text' else 'heading','text':value}
        if t=='image':
            url=p.get('image','')
            if isinstance(url,str) and re.fullmatch(r'/?images/[\w.%/()+-]+\.(png|jpe?g|webp|gif|avif)',url,re.I) and not re.search(r'(^|/)\.\.?(/|$)|%(?:0[0-9a-f]|1[0-9a-f]|2f|5c|7f|25|2e)',url,re.I):
                return {'type':'image','text':'','url':url.lstrip('/'),'alt':str(p.get('image_alt',''))[:300]}
        warn(path,n,'bloque no convertido; revisar y reconstruir');return None
    for si,s in enumerate(src.get('children',[])):
        path=f'section/{si}'
        if s.get('type')!='section':warn(path,s,'no es sección');continue
        warn(path,s,'estilos, imagen de fondo, animaciones y opciones originales no transferidos')
        for ri,r in enumerate(s.get('children',[])):
            rp=f'{path}/row/{ri}'
            if r.get('type')!='row':warn(rp,r,'no es fila');continue
            cols=[]
            for ci,c in enumerate(r.get('children',[])):
                cp=f'{rp}/column/{ci}'
                if c.get('type')!='column':warn(cp,c,'no es columna');continue
                blocks=[]
                for bi,b in enumerate(c.get('children',[])):
                    bp=f'{cp}/block/{bi}'; converted=block(b,bp)
                    if converted:blocks.append(converted)
                cols.append(blocks)
            for i in range(0,len(cols),3):
                group=cols[i:i+3]
                if any(group):sections.append({'style':'plain','columns':group})
    if len(sections)>30 or any(len(c)>30 for s in sections for c in s['columns']) or sum(len(c) for s in sections for c in s['columns'])>150: raise ValueError('Divide el origen en diseños menores; no se truncó.')
    result={'version':1,'sections':sections}
    return result,report
def main():
    p=argparse.ArgumentParser();p.add_argument('source',type=Path);p.add_argument('output',type=Path);p.add_argument('report',type=Path);a=p.parse_args()
    if a.source.stat().st_size>2_000_000:raise ValueError('Archivo demasiado grande')
    paths=[x.resolve() for x in (a.source,a.output,a.report)]
    if len(set(paths))!=3:raise ValueError('El origen, salida e informe deben ser distintos')
    result,report=convert(json.loads(a.source.read_text()))
    payload=json.dumps(result,ensure_ascii=False,indent=2)
    if len(payload.encode())>262144:raise ValueError('Diseño supera 256 KB')
    for path in (a.output,a.report):
        if path.exists():raise FileExistsError(path)
    a.output.write_text(payload);a.report.write_text(json.dumps(report,ensure_ascii=False,indent=2))
    print(f'Secciones: {len(result["sections"])}; advertencias: {len(report)}. Revisar antes de importar.')
if __name__=='__main__':main()
