#!/usr/bin/env python3
from pathlib import Path
import zipfile,hashlib,sys,xml.etree.ElementTree as ET
root=Path(__file__).resolve().parent
out=Path(sys.argv[1] if len(sys.argv)>1 else root/'dist').resolve()
out.mkdir(parents=True,exist_ok=True)
def package(folder,dest):
    with zipfile.ZipFile(dest,'w',zipfile.ZIP_DEFLATED) as z:
        for p in sorted(folder.rglob('*')):
            if p.is_file() and '__pycache__' not in p.parts:z.write(p,p.relative_to(folder))
    with zipfile.ZipFile(dest) as z: assert z.testzip() is None
for p in root.rglob('*.xml'):ET.parse(p)
component=out/'com_stgbuilder.zip';template=out/'tpl_stginstitucional.zip'
package(root/'component',component);package(root/'template',template)
version=ET.parse(root/'package/pkg_stgbuilder.xml').findtext('version')
dest=out/f'pkg_stgbuilder-{version}-alpha.zip'
with zipfile.ZipFile(dest,'w',zipfile.ZIP_DEFLATED) as z:
    z.write(root/'package/pkg_stgbuilder.xml','pkg_stgbuilder.xml')
    z.write(component,'packages/com_stgbuilder.zip')
    z.write(template,'packages/tpl_stginstitucional.zip')
with zipfile.ZipFile(dest) as z:assert z.testzip() is None
print(dest.name,hashlib.sha256(dest.read_bytes()).hexdigest())
