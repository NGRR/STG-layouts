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
    def safe_image(url):
        if isinstance(url,str) and re.fullmatch(r'/?images/[\w.%/()+-]+\.(png|jpe?g|webp|gif|avif)',url,re.I) and not re.search(r'(^|/)\.\.?(/|$)|%(?:0[0-9a-f]|1[0-9a-f]|2f|5c|7f|25|2e)',url,re.I):
            return url.lstrip('/')
        return ''
    def safe_url(url):
        if not isinstance(url,str) or len(url.encode())>1500 or re.search(r'[\s\\<>"]|%(?:0[0-9a-f]|1[0-9a-f]|2f|5c|7f|25|2e)|(^|/)\.\.?(/|$)',url,re.I):return ''
        if url.startswith(('images/','index.php')) or url.startswith('/') and not url.startswith('//'):return url
        if re.match(r'^https://[^/@:?#]+(?::[0-9]+)?(?:[/#?]|$)',url):return url
        return ''
    def text_value(props,key,maxbytes,n,path):
        value=plain(props.get(key,''))
        if value is None or len(value.encode())>maxbytes:
            warn(path,n,'contenido complejo o demasiado largo; revisar campo '+key)
            return ''
        if '<' in str(props.get(key,'')):warn(path,n,'formato original omitido de '+key)
        return value
    def block(n,path):
        if not isinstance(n,dict):warn(path,n,'bloque inválido');return []
        t=n.get('type');p=n.get('props',{})
        if not isinstance(p,dict): warn(path,n,'propiedades inválidas');return []
        if p.get('source') or n.get('source') or p.get('dynamic') or n.get('dynamic'):
            warn(path,n,'fuente dinámica requiere remapeo explícito')
        def design(b):
            settings={}
            if p.get('text_align') in ('left','center','right'):settings['align']=p['text_align']
            if p.get('animation') in ('fade','slide-bottom','scale-up'):settings['motion']={'fade':'fade','slide-bottom':'rise','scale-up':'zoom'}[p['animation']]
            if settings:b['design']=settings
            return b
        def item(child,cp,kind):
            props=child.get('props',{}) if isinstance(child,dict) else {}
            if not isinstance(props,dict):warn(cp,child,'entrada inválida');return None
            title=text_value(props,'title',500,child,cp) or text_value(props,'label',500,child,cp)
            content=text_value(props,'content',500,child,cp)
            if kind=='list':title,content=content,''
            result={'label':title,'value':content}
            if kind in ('cards','grid','gallery','slides'):
                url=safe_image(props.get('image'))
                if url:result.update(image=url,alt=str(props.get('image_alt',''))[:250])
                elif props.get('image'):warn(cp,child,'imagen no convertida')
                link=safe_url(props.get('link'))
                if link:result['link']=link
                elif props.get('link'):warn(cp,child,'enlace no convertido')
            elif props.get('link') or props.get('image'):warn(cp,child,'enlace o imagen de entrada requiere revisión')
            if props.get('meta') or props.get('icon'):warn(cp,child,'metadatos o iconos no convertidos')
            return result if any(result.values()) else None
        if t in ('text','headline'):
            value=text_value(p,'content',16000 if t=='text' else 500,n,path)
            return [design({'type':'text' if t=='text' else 'heading','text':value})] if value else []
        if t=='image':
            url=safe_image(p.get('image'))
            if url:return [design({'type':'image','text':'','url':url,'alt':str(p.get('image_alt',''))[:250]})]
        if t=='divider':return [design({'type':'divider','text':''})]
        if t=='quotation':
            value=text_value(p,'content',8000,n,path);author=text_value(p,'author',500,n,path)
            if value:return [design({'type':'quote','text':author,'body':value})]
        if t=='button':
            blocks=[]
            for i,c in enumerate(n.get('children',[])):
                cp=f'{path}/item/{i}';props=c.get('props',{});label=text_value(props,'content',500,c,cp);url=safe_url(props.get('link'))
                if label and url:blocks.append(design({'type':'button','text':label,'url':url}))
                else:warn(cp,c,'botón sin título o URL compatible')
            return blocks
        if t in ('panel','overlay'):
            r=item(n,path,'cards')
            if r:return [design({'type':'cards','text':'','items':[r]})]
        if t=='video':
            url=safe_url(p.get('video'))
            if url:return [design({'type':'video','text':'','url':url})]
        kinds={'grid':'grid','gallery':'gallery','slideshow':'slides','slider':'slides','accordion':'accordions','switcher':'tabs','list':'list'}
        if t in kinds:
            converted=[]
            for i,c in enumerate(n.get('children',[])):
                r=item(c,f'{path}/item/{i}',kinds[t])
                if r:converted.append(r)
            if len(converted)>60:warn(path,n,'colección supera límite');return []
            if converted:return [design({'type':kinds[t],'text':'','items':converted})]
        warn(path,n,'bloque no convertido; revisar y reconstruir');return []
    for si,s in enumerate(src.get('children',[])):
        path=f'section/{si}'
        if s.get('type')!='section':warn(path,s,'no es sección');continue
        warn(path,s,'opciones visuales avanzadas requieren revisión')
        sp=s.get('props',{});style={'primary':'accent','secondary':'accent','muted':'soft','default':'plain'}.get(sp.get('style'),'plain')
        settings={'style':style}
        if safe_image(sp.get('image')):settings['background']=safe_image(sp['image'])
        if sp.get('padding') in ('small','large','xlarge'):settings['spacing']='compact' if sp['padding']=='small' else 'large'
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
                    blocks.extend(converted)
                cols.append(blocks)
            for i in range(0,len(cols),3):
                group=cols[i:i+3]
                if any(group):sections.append({**settings,'columns':group})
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
