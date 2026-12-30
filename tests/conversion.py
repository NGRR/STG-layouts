#!/usr/bin/env python3
import sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'migration'))
from convert import convert
def n(t,p=None,c=None):return {'type':t,'props':p or {},'children':c or []}
src=n('layout',c=[n('section',{'style':'primary','image':'images/bg.png'},[n('row',c=[n('column',c=[n('headline',{'content':'Título'}),n('button',c=[n('button_item',{'content':'Ver','link':'/test'})]),n('gallery',c=[n('gallery_item',{'title':'Foto','image':'images/photo.jpg'})]),n('accordion',c=[n('accordion_item',{'title':'Detalle','content':'Texto'})]),n('video',{'video':'https://example.org/video'}),n('html',{'content':'<script>bad</script>'})])])])])
result,report=convert(src)
s=result['sections'][0]
assert s['background']=='images/bg.png' and s['style']=='accent'
assert [b['type'] for b in s['rows'][0]['columns'][0]]==['heading','button','gallery','accordions','video']
assert s['rows'][0]['columns'][0][2]['items'][0]['image']=='images/photo.jpg'
assert any(r['type']=='html' for r in report)
print('OK conversion of collections, buttons, images, video links and warnings')
src=n('layout',c=[n('section',{'style':'secondary','image_position':'center-right','padding_remove_bottom':True},[
  n('row',{'layout':'1-4,1-4,1-4,1-4','column_gap':'collapse','row_gap':'large'},[
    n('column',c=[n('headline',{'content':'Encabezado','title_element':'h1','title_style':'h3','margin_top':'remove','text_align':'center'})]),
    n('column',c=[n('text',{'content':'<table><tr><td>Dato</td></tr></table><script>bad()</script>'})]),
    n('column',c=[n('module',{'module':'42'})]),n('column',c=[n('panel',{'title':'Tarjeta','image_align':'left','panel_style':'card-secondary','image':'images/x.png'})])]),
  n('row',c=[n('column',c=[n('grid',{'grid_default':'1','grid_medium':'3','grid_large':'4'},[n('grid_item',{'title':'Uno'})])])])])])
result,report=convert(src);sec=result['sections'][0]
assert sec['style']=='secondary' and sec['background_position']=='right' and sec['padding_bottom']=='none'
r=sec['rows'][0];assert len(sec['rows'])==2 and len(r['columns'])==4 and r['spans']==[3,3,3,3] and r['gap']=='none' and r['row_gap']=='large'
assert r['columns'][0][0]['design']=={'align':'center','margin_top':'none','heading_tag':'h1','heading_style':'h3'}
assert '<table>' in r['columns'][1][0]['html'] and 'bad()' not in r['columns'][1][0]['html']
assert r['columns'][2][0]['module_id']==42
assert r['columns'][3][0]['design']['image_align']=='left'
assert sec['rows'][1]['columns'][0][0]['design']['grid_desktop']=='4'
print('OK properties, multiple rows, four columns, rich HTML and Joomla module mapping')
