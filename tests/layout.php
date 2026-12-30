<?php
define('_JEXEC',1);
require __DIR__.'/../component/administrator/src/Service/Layout.php';
use STG\Component\Stgbuilder\Administrator\Service\Layout;
function check($condition,$msg){if(!$condition)throw new \Exception($msg);}
function make($block){return json_encode(['version'=>1,'sections'=>[['style'=>'plain','columns'=>[[$block]]]]]);}
function rejects($block){try{Layout::decode(make($block));}catch(\RuntimeException $e){return;}throw new \Exception('Aceptó bloque inválido');}
check(Layout::decode(Layout::EMPTY)['sections']===[],'empty');
check(str_contains(Layout::render(make(['type'=>'text','text'=>'<script>alert(1)</script>'])),'&lt;script&gt;'),'escape');
foreach(['javascript:alert(1)','//bad.test','/\\bad.test','https://x.test/%0a','https://u:p@x.test','/../private','/%2fbad.test'] as $url) rejects(['type'=>'link','url'=>$url]);
rejects(['type'=>'image','url'=>'images/test.svg']);
rejects(['type'=>'image','url'=>'https://bad.test/test.png']);
rejects(['type'=>'image','url'=>'images/../test.png']);
rejects(['type'=>'chart','items'=>[['label'=>'x','value'=>'NaN']]]);
rejects(['type'=>'html','text'=>'oops']);
rejects(['type'=>'text','script'=>'x']);
check(str_contains(Layout::render(make(['type'=>'image','url'=>'images/2026/test.png','alt'=>'"><script>'])),'&quot;&gt;&lt;script&gt;'),'image escape');
check(str_contains(Layout::render(make(['type'=>'chart','items'=>[['label'=>'x','value'=>'0']]])),'<meter'),'chart');
check(str_contains(Layout::render(make(['type'=>'link','text'=>'PDF','url'=>'images/file.pdf']),'/sub'),'/sub/images/file.pdf'),'root path');
foreach(array_slice($argv??[],1) as $path)Layout::decode(file_get_contents($path));
echo "OK layout validation and renderer\n";
foreach(['accordion','quote','hero'] as $type){
 check(str_contains(Layout::render(make(['type'=>$type,'body'=>'<script>'])),'&lt;script&gt;'),'body escaping');
}
rejects(['type'=>'text','url'=>'https://example.com']);
check(str_contains(Layout::render(make(['type'=>'cards','items'=>[['label'=>'<x>','value'=>'42']]])),'&lt;x&gt;'),'cards');
check(str_contains(Layout::render(make(['type'=>'divider'])),'<hr>'),'divider');
foreach(['tabs','slides'] as $type){
 $html=Layout::render(make(['type'=>$type,'text'=>'Ensayo','items'=>[['label'=>'<x>','value'=>'<script>']]]),'/sub',true);
 check(str_contains($html,'data-stgb-interactive="'.$type.'"'),'runtime marker');
 check(str_contains($html,'&lt;script&gt;'),'interactive escaping');
 check(str_contains($html,'data-stgb-node="0:0:0"'),'preview selection marker');
 check(!str_contains(Layout::render(make(['type'=>$type,'items'=>[]])),'data-stgb-node'),'frontend no editor selection');
}
rejects(['type'=>'button','url'=>'javascript:alert(1)']);
check(str_contains(Layout::render(make(['type'=>'button','url'=>'images/test.pdf','text'=>'Ver'])),'stgb-button'),'button renderer');
check(str_contains(Layout::render(make(['type'=>'spacer'])),'stgb-spacer'),'spacer renderer');
$design=['version'=>1,'sections'=>[['style'=>'accent','spacing'=>'large','stack'=>'tablet','gap'=>'small','width'=>'narrow','columns'=>[[['type'=>'heading','text'=>'Ensayo']]]]]];
$encoded=Layout::encode(Layout::decode(json_encode($design)));
check(str_contains($encoded,'"spacing":"large"'),'section setting persisted');
check(str_contains(Layout::render($encoded),'stgb-stack-tablet'),'responsive class');
$design['sections'][0]['spacing']='evil"><script>';
try{Layout::decode(json_encode($design));throw new \Exception('Aceptó estilo inválido');}catch(\RuntimeException $e){check($e->getCode()===400,'style rejection');}
echo "OK extended editor, sections and interaction renderer\n";
require __DIR__.'/../component/administrator/src/Service/Theme.php';
use STG\Component\Stgbuilder\Administrator\Service\Theme;
$theme=Theme::normalize(['accent'=>'#223344','header_layout'=>'centered','width'=>'1600'],true);
check(str_contains(Theme::css($theme),'--stg-accent:#223344;'),'global theme token');
check(str_contains(Theme::classes($theme),'stg-header-centered'),'header class');
check(Theme::fromParams(['stg_brand'=>'Ensayo'])['brand']==='Ensayo','native style params');
check(str_contains(Theme::brand(Theme::normalize(['brand'=>'<script>']),'/'),'&lt;script&gt;'),'theme brand escaping');
foreach([['accent'=>'red;display:none'],['logo'=>'https://example.org/logo.png'],['width'=>'1;background:red'],['unknown'=>'x']] as $bad){try{Theme::normalize($bad,true);throw new \Exception('Invalid theme accepted');}catch(\RuntimeException $e){check($e->getCode()===400,'theme rejection');}}
$grid=['type'=>'grid','text'=>'Galería','design'=>['align'=>'center','motion'=>'rise'],'items'=>[['label'=>'Imagen','value'=>'Descripción','image'=>'images/foto.jpg','alt'=>'<x>','link'=>'/info']]];
$gridHtml=Layout::render(make($grid),'/sub');
check(str_contains($gridHtml,'stgb-d-align-center')&&str_contains($gridHtml,'/sub/images/foto.jpg')&&str_contains($gridHtml,'href="/info"'),'grid design and media');
rejects(['type'=>'grid','items'=>[['label'=>'A','value'=>'B','link'=>'javascript:alert(1)']]]);
rejects(['type'=>'text','design'=>['skin'=>'evil']]);
rejects(['type'=>'news','source'=>['category'=>1,'limit'=>100,'order'=>'recent']]);
$news=make(['type'=>'news','source'=>['category'=>1,'limit'=>3,'order'=>'recent']]);
check(str_contains(Layout::render($news,'/',false,fn($src)=>[['label'=>'Artículo','value'=>'Publicación','link'=>'index.php?id=1']]),'Artículo'),'dynamic source adapter');
check(str_contains(Layout::render(make(['type'=>'video','url'=>'images/video.mp4'])),'<video'),'local video');
check(!str_contains(Layout::render(make(['type'=>'video','url'=>'https://example.org/video'])),'<iframe'),'external media no embed');
check(str_contains(Layout::render(make(['type'=>'accordions','items'=>[['label'=>'A','value'=>'B']]])),'<details>'),'multiple accordion');
echo "OK native theme, image collections, validated style controls, source adapter and local video\n";

$rich='<table><tr><td>Dato</td></tr></table><script>bad()</script><img src="images/foto.jpg" onerror="bad()"><a href="javascript:bad()">Enlace</a><a href="#details" uk-toggle>Ver</a><div id="details" uk-modal><p>Detalles</p><button uk-close></button></div>';
$modern=['version'=>1,'sections'=>[['style'=>'secondary','padding_bottom'=>'none','rows'=>[
 ['columns'=>[[['type'=>'heading','text'=>'Título','design'=>['heading_tag'=>'h1','heading_style'=>'h3','margin_top'=>'none']]], [['type'=>'richtext','html'=>$rich]], [['type'=>'module','module_id'=>42]], []], 'spans'=>[3,3,3,3],'gap'=>'none','row_gap'=>'large'],
 ['columns'=>[[],[],[],[],[],[]]]
]]]];
$html=Layout::render(Layout::encode($modern),'/sub',true,null,fn($id,$root)=>'<p>Modulo '.$id.'</p>');
check(str_contains($html,'<h1>Título</h1>')&&str_contains($html,'stgb-d-heading_style-h3'),'semantic heading and visual style');
check(str_contains($html,'data-stgb-node="0:0:0:0"')&&str_contains($html,'stgb-cols-6'),'multiple rows and six columns');
check(str_contains($html,'stgb-row-gap-none')&&str_contains($html,'stgb-padding_bottom-none'),'row and section props');
check(str_contains($html,'<table>')&&str_contains($html,'/sub/images/foto.jpg'),'sanitized editorial markup and local image');
check(!str_contains($html,'bad()')&&!str_contains($html,'onerror')&&!str_contains($html,'javascript:'),'active HTML rejected');
check(str_contains($html,'data-stgb-dialog')&&str_contains($html,'data-stgb-open="stgr-0-0-1-0-details"'),'scoped dialog');
check(str_contains($html,'Modulo 42'),'module bridge callback');
rejects(['type'=>'heading','design'=>['heading_tag'=>'script']]);
require __DIR__.'/../component/administrator/src/Service/Migration.php';
use STG\Component\Stgbuilder\Administrator\Service\Migration;
$entry=['article_id'=>42,'catid'=>3,'alias'=>'ensayo','layout'=>$modern,'warnings'=>1];
$bundle=['schema'=>'stg-migration-1','entries'=>[$entry,array_replace($entry,['article_id'=>43,'layout'=>['version'=>999]])]];
$entries=Migration::entries(Layout::encode($bundle));
check(count($entries)===2&&$entries[0]['invalid']===''&&$entries[1]['invalid']!=='','migration isolates invalid layouts');
try{Migration::entries(Layout::encode(['schema'=>'stg-migration-1','entries'=>[$entry,$entry]]));throw new \Exception('duplicate identity accepted');}catch(\RuntimeException $e){check($e->getCode()===400,'duplicate identity rejection');}
echo "OK enhanced properties, safe rich text, scoped modal, module callback and migration preflight\n";
require __DIR__.'/theme_route.php';
