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
class Editorial(HTMLParser):
    """Inert, bounded transport for editorial HTML; PHP rebuilds it again on render."""
    DROP={'script','style','iframe','object','embed','form','input','textarea','select','svg','math','canvas','template','link','meta','base','audio','video','noscript'}
    VOID={'br','hr','img','col','input','embed','link','meta','base'}
    KEEP={'p','div','span','section','article','header','footer','h1','h2','h3','h4','h5','h6','br','hr','strong','b','em','i','u','s','small','mark','sub','sup','blockquote','cite','pre','code','ul','ol','li','dl','dt','dd','table','thead','tbody','tfoot','tr','td','th','caption','colgroup','col','figure','figcaption','a','img','details','summary','button'}
    ATTR={'class','id','href','src','alt','width','height','rowspan','colspan','span','scope','target','style','uk-modal','uk-toggle','uk-close','open'}
    def __init__(self):
        super().__init__(convert_charrefs=True);self.parts=[];self.blocked=[];self.removed=set()
    def handle_starttag(self,tag,attrs):
        if self.blocked:
            if tag not in self.VOID:self.blocked.append(tag)
            return
        if tag in self.DROP:
            self.removed.add(tag)
            if tag not in self.VOID:self.blocked.append(tag)
            return
        if tag not in self.KEEP:self.removed.add(tag);return
        accepted=[]
        for name,value in attrs:
            if name not in self.ATTR:
                self.removed.add('attribute');continue
            val=value or ''
            if name in ('href','src') and re.match(r'^\s*(javascript|data|vbscript|file|blob):',val,re.I):
                self.removed.add('unsafe_url');continue
            accepted.append(' '+name+'="'+html.escape(val,quote=True)+'"')
        self.parts.append('<'+tag+''.join(accepted)+'>')
    def handle_endtag(self,tag):
        if self.blocked:
            if tag in self.blocked:
                while self.blocked:
                    if self.blocked.pop()==tag:break
            return
        if tag in self.KEEP and tag not in self.VOID:self.parts.append('</'+tag+'>')
    def handle_startendtag(self,tag,attrs):
        self.handle_starttag(tag,attrs)
        if tag not in self.VOID:self.handle_endtag(tag)
    def handle_data(self,data):
        if not self.blocked:self.parts.append(html.escape(data))
def editorial(value):
    if not isinstance(value,str):return '',set()
    parser=Editorial();parser.feed(value);parser.close()
    return ''.join(parser.parts),parser.removed
def spans(raw,n):
    """Map supported fractions to a 12-column grid; blank cells share remaining space."""
    if not raw or not isinstance(raw,str):return [12//n]*n
    parts=raw.split(',')
    if len(parts)!=n:return [12//n]*n
    result=[]
    for p in parts:
        m=re.fullmatch(r'(\d+)-(\d+)',p)
        if m and int(m[2]) and 12*int(m[1])%int(m[2])==0:
            result.append(max(1,min(12,12*int(m[1])//int(m[2]))))
        else:result.append(0)
    remaining=12-sum(result);missing=result.count(0)
    if missing:
        weight=max(1,remaining//missing) if remaining>0 else 12//n
        result=[v or weight for v in result]
    return result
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
    def rich(value,maxbytes,n,path):
        value,removed=editorial(value)
        if removed:warn(path,n,'HTML activo o atributos fuera del perfil retirados; revisar')
        if len(value.encode())>maxbytes:warn(path,n,'HTML excede límite; revisar');return ''
        return value
    def block(n,path):
        if not isinstance(n,dict):warn(path,n,'bloque inválido');return []
        t=n.get('type');p=n.get('props',{})
        if not isinstance(p,dict): warn(path,n,'propiedades inválidas');return []
        if p.get('source') or n.get('source') or p.get('dynamic') or n.get('dynamic'):
            warn(path,n,'fuente dinámica requiere remapeo explícito')
        def design(b):
            settings={}
            if p.get('text_align') in ('left','center','right','justify'):settings['align']=p['text_align']
            if p.get('animation') in ('fade','slide-bottom','slide-bottom-small','slide-bottom-medium','scale-up'):settings['motion']='fade' if p['animation']=='fade' else 'zoom' if p['animation']=='scale-up' else 'rise'
            for side in ('top','bottom'):
                margin=p.get('margin_'+side)
                if p.get('margin_remove_'+side) or margin=='remove' or p.get('margin') in ('remove-vertical','remove-'+side):settings['margin_'+side]='none'
                elif margin in ('small','medium','large','xlarge'):settings['margin_'+side]=margin
                elif p.get('margin') in ('small','medium','large','xlarge'):settings['margin_'+side]=p['margin']
            widths={'small':'small','medium':'medium','large':'large','xlarge':'xlarge','xxlarge':'xxlarge','2xlarge':'xxlarge'}
            if p.get('maxwidth') in widths:settings['max_width']=widths[p['maxwidth']]
            align=p.get('maxwidth_align') or p.get('block_align')
            if align in ('left','center','right'):settings['block_align']=align
            if p.get('title_element') in ('h1','h2','h3','h4','h5','h6'):settings['heading_tag']=p['title_element']
            hs=p.get('title_style')
            if hs in ('h1','h2','h3','h4','h5','h6'):settings['heading_style']=hs
            elif hs in ('heading-primary','heading-small','heading-medium','heading-large','heading-xlarge','heading-2xlarge'):settings['heading_style']='display' if hs!='heading-small' else 'h1'
            if p.get('title_decoration') in ('divider','line'):settings['decoration']=p['title_decoration']
            if p.get('image_align') in ('top','left','right','bottom') and b['type'] in ('grid','cards','gallery'):settings['image_align']=p['image_align']
            for source,dest in [('grid_default','grid_phone'),('grid_medium','grid_tablet'),('grid_large','grid_desktop')]:
                if str(p.get(source)) in ('1','2','3','4','5','6'):settings[dest]=str(p[source])
            if p.get('text_color') in ('muted','primary'):settings['text_tone']='muted' if p['text_color']=='muted' else 'accent'
            if p.get('visibility') in ('hidden-s','visible@s','hidden@m','hidden@l','visible@m','visible@l'):
                # hidden-s in the archived data denotes hide at the small breakpoint, not a fixed phone-only rule.
                if p['visibility'] in ('visible@s','visible@m','visible@l'):settings['visibility']='wide-up' if p['visibility']=='visible@l' else 'tablet-up'
                else:warn(path,n,'visibilidad por breakpoint requiere comprobación')
            ps=p.get('panel_style')
            if b['type'] in ('cards','grid','gallery') and ps is not None:
                style={'':'plain','none':'plain','card-default':'default','card-primary':'accent','card-secondary':'secondary','card-muted':'soft','default':'default','primary':'accent','secondary':'secondary','muted':'soft'}.get(ps)
                if style:settings['card_style']=style
            if b['type']=='button' and p.get('fullwidth') in (True,1,'1'):settings['button_width']='full'
            if p.get('css') or p.get('class'):warn(path,n,'CSS o clase específica no ejecutada; trasladar a estilo STG revisado')
            if settings:b['design']={**b.get('design',{}),**settings}
            return b
        def item(child,cp,kind):
            props=child.get('props',{}) if isinstance(child,dict) else {}
            if not isinstance(props,dict):warn(cp,child,'entrada inválida');return None
            title=text_value(props,'title',500,child,cp) or text_value(props,'label',500,child,cp)
            original=props.get('content','');content=plain(original)
            formatted=rich(original,30000,child,cp) if isinstance(original,str) and ('<' in original or content is None or len((content or '').encode())>500) else ''
            if formatted:content=''
            if content is None or len(content.encode())>500:content=''
            if kind=='list' and not formatted:title,content=content,''
            result={'label':title,'value':content}
            if formatted:result['html']=formatted
            meta=text_value(props,'meta',500,child,cp)
            if meta:result['meta']=meta
            if kind in ('cards','grid','gallery','slides'):
                url=safe_image(props.get('image'))
                if url:result.update(image=url,alt=str(props.get('image_alt',''))[:250])
                elif props.get('image'):warn(cp,child,'imagen no convertida')
                link=safe_url(props.get('link'))
                if link:result['link']=link
                elif props.get('link'):warn(cp,child,'enlace no convertido')
            elif props.get('link') or props.get('image'):warn(cp,child,'enlace o imagen de entrada requiere revisión')
            if props.get('icon'):warn(cp,child,'iconos no convertidos')
            return result if any(result.values()) else None
        if t in ('text','headline','html'):
            original=p.get('content','')
            if t=='html' or isinstance(original,str) and ('<' in original or plain(original) is None or len(original.encode())>500 and t=='headline'):
                val=rich(original,120000,n,path)
                if val:
                    if t=='headline':
                        tag=p.get('title_element','h2');tag=tag if tag in ('h1','h2','h3','h4','h5','h6') else 'h2';val='<'+tag+'>'+val+'</'+tag+'>'
                    return [design({'type':'richtext','text':'','html':val})]
                warn(path,n,'HTML sin contenido seguro');return []
            value=text_value(p,'content',16000 if t=='text' else 500,n,path)
            return [design({'type':'text' if t=='text' else 'heading','text':value})] if value else []
        if t in ('module','joomla_module'):
            mid=p.get('module')
            if isinstance(mid,(str,int)) and str(mid).isdigit() and 0<int(mid)<=2147483647:
                warn(path,n,'módulo: validar existencia, tipo permitido y asignación')
                return [design({'type':'module','text':'','module_id':int(mid)})]
        if t=='alert':
            val=rich(p.get('content',''),120000,n,path)
            if val:return [design({'type':'richtext','text':'','html':val,'design':{'skin':'soft'}})]
        if t=='description_list':
            parts=[]
            for i,c in enumerate(n.get('children',[])):
                props=c.get('props',{});title=text_value(props,'title',500,c,path);val=rich(props.get('content',''),30000,c,path)
                if title or val:parts.append('<dt>'+html.escape(title)+'</dt><dd>'+val+'</dd>')
            if parts:return [design({'type':'richtext','text':'','html':'<dl>'+''.join(parts)+'</dl>'})]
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
                if label and url:
                    btn={'type':'button','text':label,'url':url}
                    bs={'primary':'primary','secondary':'secondary','default':'outline','text':'text','link':'text'}.get(props.get('button_style'))
                    if bs:btn['design']={'button_style':bs}
                    if props.get('icon') or props.get('lightbox') or props.get('dialog_layout'):warn(cp,c,'icono o interacción adicional del botón requiere comprobación')
                    blocks.append(design(btn))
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
        warn(path,s,'validación visual de sección requerida')
        sp=s.get('props',{});style={'primary':'accent','secondary':'secondary','muted':'soft','default':'plain'}.get(sp.get('style'),'plain')
        settings={'style':style,'rows':[]}
        if safe_image(sp.get('image')):settings['background']=safe_image(sp['image'])
        elif sp.get('image'):warn(path,s,'imagen de fondo no convertida')
        pos={'center-center':'center','top-center':'top','bottom-center':'bottom','center-left':'left','center-right':'right','top-left':'top-left','top-right':'top-right','bottom-left':'bottom-left','bottom-right':'bottom-right','top':'top','bottom':'bottom','left':'left','right':'right','center':'center'}.get(sp.get('image_position'))
        if pos:settings['background_position']=pos
        if sp.get('image_size') in ('cover','contain'):settings['background_fit']=sp['image_size']
        pad={'none':'none','xsmall':'compact','small':'compact','large':'large','xlarge':'xlarge'}.get(sp.get('padding'))
        if pad:settings['spacing']=pad
        for side in ('top','bottom'):
            if sp.get('padding_remove_'+side) in (True,1,'1'):settings['padding_'+side]='none'
        width={'small':'narrow','xsmall':'narrow','large':'wide','xlarge':'wide','expand':'full','none':'edge'}.get(sp.get('width'))
        if width:settings['width']=width
        height={'full':'viewport','percent':'medium','expand':'viewport','section':'medium'}.get(sp.get('height'))
        if height:settings['height']=height
        if sp.get('vertical_align') in ('top','center','bottom','stretch'):settings['vertical']=sp['vertical_align']
        if sp.get('text_color') in ('light','dark'):settings['text_tone']=sp['text_color']
        anim=sp.get('animation','')
        if isinstance(anim,str) and anim:
            motion='left' if 'slide-left' in anim else 'right' if 'slide-right' in anim else 'rise' if 'slide-bottom' in anim else 'zoom' if 'scale' in anim else 'fade' if 'fade' in anim else None
            if motion:settings['motion']=motion
        if sp.get('image_effect') or sp.get('media_blend_mode') or sp.get('overlap'):warn(path,s,'efectos de fondo o superposición requieren equivalencia visual')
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
            if not cols:continue
            if len(cols)>6:raise ValueError('Fila con más de seis columnas; no se truncó.')
            rpvals=r.get('props',{});row={'columns':cols}
            layout=rpvals.get('layout','') or ''
            if isinstance(layout,str):
                variants=layout.split('|')
                # Equal fifths are a native five-track grid; other fractions use 12 tracks.
                if len(cols)!=5:row['spans']=spans(variants[0],len(cols))
                elif any(p not in ('','1-5') for p in variants[0].split(',')):warn(rp,r,'quinta variable requiere ajuste de fracciones')
                # Column-specific medium widths from the original export are more precise than the row layout.
                explicit=[str(c.get('props',{}).get('width_medium','') or '') for c in r.get('children',[]) if c.get('type')=='column']
                if len(explicit)==len(cols) and any(explicit) and len(cols)!=5:
                    if all(not x or re.fullmatch(r'\d+-\d+',x) for x in explicit):row['tablet_spans']=spans(','.join(explicit),len(cols))
                    else:warn(rp,r,'anchura fija de columna requiere revisión')
                if len(variants)>1:row['tablet_spans']=spans(variants[1],len(cols));warn(rp,r,'proporción responsive requiere comprobación')
            gaps={'collapse':'none','small':'small','medium':'normal','large':'large'}
            for source,key in [('gutter','gap'),('column_gap','gap'),('row_gap','row_gap')]:
                if rpvals.get(source) in gaps:row[key]=gaps[rpvals[source]]
            rw={'small':'narrow','large':'wide','xlarge':'wide','expand':'full','none':'edge'}.get(rpvals.get('width'))
            if rw:row['width']=rw
            for side in ('top','bottom'):
                m=rpvals.get('margin_'+side)
                if rpvals.get('margin_remove_'+side) or m=='remove':row['margin_'+side]='none'
                elif m in ('small','medium','large','xlarge'):row['margin_'+side]=m
            if rpvals.get('divider') in (True,1,'1'):row['divider']='yes'
            if rpvals.get('breakpoint') in ('m','l','xl'):row['stack']='tablet'
            if rpvals.get('breakpoint') in ('none','never'):row['stack']='never'
            if rpvals.get('vertical_align') in ('top','center','bottom','stretch'):row['vertical']=rpvals['vertical_align']
            settings['rows'].append(row)
        if settings['rows']:sections.append(settings)
    if len(sections)>30 or any(len(s['rows'])>24 for s in sections) or any(len(c)>30 for s in sections for r in s['rows'] for c in r['columns']) or sum(len(c) for s in sections for r in s['rows'] for c in r['columns'])>400:raise ValueError('Divide el origen en diseños menores; no se truncó.')
    result={'version':1,'sections':sections}
    return result,report
def main():
    p=argparse.ArgumentParser();p.add_argument('source',type=Path);p.add_argument('output',type=Path);p.add_argument('report',type=Path);a=p.parse_args()
    if a.source.stat().st_size>2_000_000:raise ValueError('Archivo demasiado grande')
    paths=[x.resolve() for x in (a.source,a.output,a.report)]
    if len(set(paths))!=3:raise ValueError('El origen, salida e informe deben ser distintos')
    result,report=convert(json.loads(a.source.read_text()))
    payload=json.dumps(result,ensure_ascii=False,indent=2)
    if len(payload.encode())>1048576:raise ValueError('Diseño supera 1 MB')
    for path in (a.output,a.report):
        if path.exists():raise FileExistsError(path)
    a.output.write_text(payload);a.report.write_text(json.dumps(report,ensure_ascii=False,indent=2))
    print(f'Secciones: {len(result["sections"])}; advertencias: {len(report)}. Revisar antes de importar.')
if __name__=='__main__':main()
