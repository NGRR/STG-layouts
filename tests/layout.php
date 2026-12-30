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
