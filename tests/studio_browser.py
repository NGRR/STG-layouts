"""Browser smoke test of studio JS/CSS using a synthetic, mocked PHP endpoint."""
import json, threading, os
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from playwright.sync_api import sync_playwright
ROOT=Path(__file__).resolve().parents[1]
ASSETS=ROOT/'component/media'
SCRIPTS='<link rel="stylesheet" href="/css/workspace.css"><script defer src="/js/studio.js"></script><script defer src="/js/runtime.js"></script>'
NAV='<header class="stgb-studio-top"><a class="stgb-brandmark">STG<span>studio</span></a><nav class="stgb-area-nav"><a aria-current="page">Páginas</a><a>Plantilla</a></nav></header>'
DEVICES='<div class="stgb-devices"><button type="button" data-width="fit" aria-pressed="true">Ajustar</button><button type="button" data-width="1440">1440</button><button type="button" data-width="390">390</button></div>'
def fixture(theme=False):
    frame='<div class="stgb-frame-wrap"><iframe id="stgb-'+('theme-' if theme else '')+'preview" sandbox="allow-same-origin" data-css="/css/render.css" data-site-css="/site.css"></iframe></div><div class="stgb-preview-status" id="stgb-'+('theme-' if theme else '')+'preview-status"></div>'
    canvas='<section class="stgb-canvas"><div class="stgb-canvas-bar">Lienzo '+DEVICES+'</div>'+frame+'</section>'
    if theme:
        form='<form id="stgb-theme-form" class="stgb-studio-form" action="/index.php?task=display.themeSave"><div class="stgb-studio-toolbar"><select id="stgb-style-switch"><option value="1">Base</option></select><span id="stgb-theme-status"></span></div><div class="stgb-theme-work"><aside class="stgb-theme-controls"><label>Color<input type="color" name="theme[accent]" value="#573751"><output>#573751</output></label></aside>'+canvas+'</div></form>'
        script='theme'
    else:
        layout=json.dumps({'version':1,'sections':[{'style':'accent','columns':[[{'type':'hero','text':'Prueba','body':'Contenido sintético.'}]]}]})
        form='<form id="stgb-save" class="stgb-studio-form" action="/index.php?task=display.change"><textarea hidden id="stgb-layout" name="layout">'+layout+'</textarea><textarea hidden id="stgb-categories">[{"id":1,"title":"Noticias"}]</textarea><div class="stgb-studio-toolbar"><strong>Artículo de prueba</strong><span id="stgb-status"></span><button id="stgb-submit">Guardar</button></div><div class="stgb-actions"><button type="button" data-pane="tree" aria-pressed="true">Estructura</button><button type="button" data-pane="inspector" aria-pressed="true">Propiedades</button>'+''.join('<button type="button" id="stgb-'+key+'">'+val+'</button>' for key,val in [('add','Sección'),('example','Biblioteca'),('undo','Deshacer'),('redo','Rehacer'),('export','Exportar')])+'<input type="file" id="stgb-import"><select id="stgb-preview-style" name="style_id"><option>1</option></select><select id="stgb-preview-mode" name="preview_mode"><option value="page">Página</option><option value="content">Contenido</option></select></div><div class="stgb-work"><aside class="stgb-sidebar"><div id="stgb-sections"></div></aside>'+canvas+'<aside class="stgb-inspector"><div id="stgb-inspector"></div></aside></div></form>'
        script='workspace'
    return '<!doctype html><html><head>'+SCRIPTS+'<script defer src="/js/'+script+'.js"></script></head><body><div style="transform:translateX(200px)" id="mock-admin"><button>Joomla</button><div class="stgb-admin stgb-studio" data-stgb-studio>'+NAV+form+'</div></div></body></html>'
class Handler(BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def do_GET(self):
        path=self.path.split('?',1)[0]
        if path in ('/','/theme'):
            payload=fixture(path=='/theme').encode();mime='text/html'
        elif path=='/site.css':payload=(ROOT/'template/css/site.css').read_bytes();mime='text/css'
        elif path.startswith(('/js/','/css/')) and '..' not in path:
            payload=(ASSETS/path.lstrip('/')).read_bytes();mime='text/css' if path.endswith('.css') else 'application/javascript'
        else:self.send_error(404);return
        self.send_response(200);self.send_header('Content-Type',mime);self.end_headers();self.wfile.write(payload)
    def do_POST(self):
        self.rfile.read(int(self.headers.get('Content-Length',0)))
        html='<div class="stg-preview-shell" style="--stg-accent:#573751"><header class="stg-header"><div class="stg-shell"><span class="stg-brand">Marca de ensayo</span></div></header><main class="stg-shell"><section class="stgb-section stgb-accent" data-stgb-node="0"><div data-stgb-node="0:0"><div data-stgb-node="0:0:0"><div data-stgb-node="0:0:0:0"><h2>Prueba</h2></div></div></div></section></main></div>'
        b=json.dumps({'html':html}).encode();self.send_response(200);self.send_header('Content-Type','application/json');self.end_headers();self.wfile.write(b)
def main():
    server=ThreadingHTTPServer(('127.0.0.1',0),Handler);threading.Thread(target=server.serve_forever,daemon=True).start()
    with sync_playwright() as p:
        browser=p.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH'),args=['--no-sandbox'])
        page=browser.new_page(viewport={'width':1440,'height':900});errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
        url=f'http://127.0.0.1:{server.server_port}'
        page.goto(url);page.wait_for_function("document.querySelector('#stgb-preview-status').textContent.includes('Renderizado')")
        bounds=page.locator('[data-stgb-studio]').bounding_box()
        assert bounds['x']==0 and bounds['y']==0 and bounds['width']==1440 and bounds['height']==900
        assert page.locator('#mock-admin').evaluate('(e)=>e.inert')
        page.locator('[data-width="390"]').click();assert page.locator('#stgb-preview').evaluate('(e)=>e.clientWidth')==390
        page.locator('[data-width="1440"]').click();assert page.locator('#stgb-preview').evaluate('(e)=>e.clientWidth')==1440
        page.locator('[data-pane="tree"]').click();assert page.locator('.stgb-work').evaluate("(e)=>e.classList.contains('stgb-hide-tree')")
        page.locator('[data-pane="tree"]').click()
        page.locator('.stgb-tree-row.block button').first.click();page.get_by_role('button',name='Diseño',exact=True).click()
        page.get_by_label('Alineación',exact=True).select_option('center')
        assert json.loads(page.locator('#stgb-layout').input_value())['sections'][0]['rows'][0]['columns'][0][0]['design']['align']=='center'
        page.locator('#stgb-example').click();page.get_by_role('button',name='Añadir',exact=True).first.click()
        assert len(json.loads(page.locator('#stgb-layout').input_value())['sections'])==3
        page.locator('#stgb-undo').click();assert len(json.loads(page.locator('#stgb-layout').input_value())['sections'])==1
        page.on('dialog',lambda d:d.accept());page.goto(url+'/theme')
        page.wait_for_function("document.querySelector('#stgb-theme-preview-status').textContent.includes('Vista previa del estilo')")
        page.locator('input[type=color]').evaluate("(el)=>{el.value='#224466';el.dispatchEvent(new Event('input',{bubbles:true}))}")
        assert page.locator('#stgb-theme-status').text_content()=='Cambios sin guardar'
        assert page.locator('output').text_content()=='#224466'
        assert not errors,errors
        browser.close()
    server.shutdown();print('OK studio viewport, devices, panes, design controls, presets, undo, theme preview (mock endpoint)')
if __name__=='__main__':main()
