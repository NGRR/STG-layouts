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
assert [b['type'] for b in s['columns'][0]]==['heading','button','gallery','accordions','video']
assert s['columns'][0][2]['items'][0]['image']=='images/photo.jpg'
assert any(r['type']=='html' for r in report)
print('OK conversion of collections, buttons, images, video links and warnings')
