import sys,json,tempfile,zipfile
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'migration'))
from inventory import scan
with tempfile.TemporaryDirectory() as tmp:
 p=Path(tmp)/'ref.zip'
 with zipfile.ZipFile(p,'w') as z:
  z.writestr('test.json',json.dumps({'type':'layout','children':[{'type':'text','props':{'content':'PRIVATE_TEST_VALUE','animation':'fade'}},{'type':'unknown-secret-name','props':{'private-property':'private'}}]}))
 r=scan([p])
 assert r['element_counts']=={'layout':1,'text':1,'__otro__':1}
 assert r['observed_property_counts']=={'text.content':1,'text.animation':1}
 assert 'PRIVATE_TEST_VALUE' not in json.dumps(r) and 'unknown-secret-name' not in json.dumps(r)
 embedded={'type':'layout','children':[{'type':'headline','props':{'content':'<!-- nested --> PRIVATE_MARKER'}}]}
 p2=Path(tmp)/'articles.json'
 p2.write_text(json.dumps([{'introtext':'intro <!-- '+json.dumps(embedded)+' -->','fulltext':'<!-- not JSON -->'}]))
 r=scan([p2])
 assert r['summary']['embedded_layouts']==1 and r['summary']['layout_roots']==1
 assert r['element_counts']=={'layout':1,'headline':1}
 assert 'PRIVATE_MARKER' not in json.dumps(r)
 print('OK reference inventory, embedded layouts and data minimization')
