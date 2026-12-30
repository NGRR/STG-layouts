<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
final class Layout {
 const DESIGN=[
  'align'=>['left','center','right','justify'],'size'=>['small','normal','large','display'],'space'=>['none','small','normal','large'],'skin'=>['default','soft','accent','outline'],'motion'=>['none','fade','rise','zoom'],'visibility'=>['all','desktop','mobile','tablet-up','wide-up','phone-only','tablet-only'],'shape'=>['default','square','round'],'ratio'=>['auto','square','landscape','portrait'],'fit'=>['cover','contain'],
  'margin_top'=>['default','none','small','medium','large','xlarge'],'margin_bottom'=>['default','none','small','medium','large','xlarge'],
  'max_width'=>['none','small','medium','large','xlarge','xxlarge'],'block_align'=>['left','center','right'],
  'heading_tag'=>['h1','h2','h3','h4','h5','h6'],'heading_style'=>['default','h1','h2','h3','h4','h5','h6','display'],
  'decoration'=>['none','divider','line'],'image_align'=>['top','left','right','bottom'],
  'grid_phone'=>['1','2','3','4','5','6'],'grid_tablet'=>['1','2','3','4','5','6'],'grid_desktop'=>['1','2','3','4','5','6'],
  'button_style'=>['primary','secondary','outline','text'],'button_width'=>['auto','full'],
  'text_tone'=>['inherit','muted','accent'],'card_style'=>['default','plain','soft','accent','secondary','outline']
 ];
 private static function design($v):array{
  self::keys($v,array_keys(self::DESIGN));$out=[];
  foreach($v as $k=>$choice){if(!in_array($choice,self::DESIGN[$k],true))self::invalid('Control de diseño no admitido.');$out[$k]=$choice;}return $out;
 }
 const EMPTY='{"version":1,"sections":[]}';
 private static function invalid(string $m): never { throw new \RuntimeException($m,400); }
 private static function line($v,int $max=2000): string {
  if(!is_string($v)||strlen($v)>$max||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$v)) self::invalid('Texto no válido o demasiado largo.');
  return $v;
 }
 public static function url($v,bool $image=false): string {
  $v=self::line($v,1500); if($v==='')return '';
  if(preg_match('~[\s\\\\<>"]~u',$v)||preg_match('~%(?:0[0-9a-f]|1[0-9a-f]|2f|5c|7f|25|2e)~i',$v))self::invalid('Ruta no admitida.');
  if($image){if(!preg_match('~^/?images/[\pL\pN_.%()/+-]+(?:/[\pL\pN_.%()/+-]+)*\.(?:png|jpe?g|webp|gif|avif)$~iu',$v)||preg_match('~(?:^|/)\.\.?(/|$)~',$v))self::invalid('La imagen debe ser un archivo local de images/.');return ltrim($v,'/');}
  if(str_starts_with($v,'https://')&&filter_var($v,FILTER_VALIDATE_URL)&&!isset(parse_url($v)['user'])&&!isset(parse_url($v)['pass']))return $v;
  if((str_starts_with($v,'/')&&!str_starts_with($v,'//')||str_starts_with($v,'images/')||str_starts_with($v,'index.php'))&&!preg_match('~(?:^|/)\.\.?(/|$)~',$v))return $v;
  self::invalid('Usa una URL HTTPS o una ruta local.');
 }
 private static function list($v,int $max): array {if(!is_array($v)||!array_is_list($v)||count($v)>$max)self::invalid('Lista de bloques inválida.');return $v;}
 private static function keys($v,array $allowed): void {if(!is_array($v)||array_diff(array_keys($v),$allowed))self::invalid('Campo de composición no reconocido.');}
 public static function decode(string $json): array {
  if(strlen($json)>1048576)self::invalid('El diseño supera 1 MB.');
  try{$d=json_decode($json,true,24,JSON_THROW_ON_ERROR);}catch(\JsonException $e){self::invalid('JSON inválido.');}
  self::keys($d,['version','sections']);if(($d['version']??null)!==1)self::invalid('Versión de esquema no admitida.');
  $out=['version'=>1,'sections'=>[]];$count=0;
  foreach(self::list($d['sections']??null,30) as $s){
   self::keys($s,['style','columns','rows','spacing','gap','stack','width','ratio','background','height','vertical','background_position','background_fit','padding_top','padding_bottom','text_tone','motion']);$style=$s['style']??'plain';if(!in_array($style,['plain','soft','accent','secondary'],true))self::invalid('Estilo no reconocido.');
   $section=['style'=>$style];
   foreach(['spacing'=>['none','compact','normal','large','xlarge'],'gap'=>['none','small','normal','large'],'stack'=>['phone','tablet','never'],'width'=>['normal','narrow','wide','full','edge'],'ratio'=>['equal','third','two-thirds','half-quarter','quarter-half'],'height'=>['auto','medium','viewport'],'vertical'=>['top','center','bottom','stretch'],'background_position'=>['center','top','bottom','left','right','top-left','top-right','bottom-left','bottom-right'],'background_fit'=>['cover','contain'],'padding_top'=>['normal','none'],'padding_bottom'=>['normal','none'],'text_tone'=>['auto','light','dark'],'motion'=>['none','fade','rise','zoom','left','right']] as $key=>$choices){
    if(isset($s[$key])){if(!in_array($s[$key],$choices,true))self::invalid('Propiedad de sección no admitida.');$section[$key]=$s[$key];}
   }
   if(isset($s['background']))$section['background']=self::url($s['background'],true);
   if(isset($s['rows'])){
    if(isset($s['columns']))self::invalid('Utiliza filas o columnas, no ambas.');
    $section['rows']=[];$rows=self::list($s['rows'],24);if(!$rows)self::invalid('Cada sección requiere una fila.');
    foreach($rows as $row){self::keys($row,['columns','spans','tablet_spans','gap','row_gap','stack','vertical','width','margin_top','margin_bottom','divider']);$columns=self::list($row['columns']??null,6);if(!$columns)self::invalid('Cada fila requiere una columna.');
     $r=['columns'=>self::columns($columns,$count)];
     foreach(['gap'=>['none','small','normal','large'],'row_gap'=>['none','small','normal','large'],'stack'=>['phone','tablet','never'],'vertical'=>['top','center','bottom','stretch'],'width'=>['normal','narrow','wide','full','edge'],'margin_top'=>['default','none','small','medium','large','xlarge'],'margin_bottom'=>['default','none','small','medium','large','xlarge'],'divider'=>['no','yes']] as $key=>$choices){if(isset($row[$key])){if(!in_array($row[$key],$choices,true))self::invalid('Ajuste de fila no válido.');$r[$key]=$row[$key];}}
     foreach(['spans','tablet_spans'] as $key){if(isset($row[$key])){$spans=self::list($row[$key],6);if(count($spans)!==count($columns)||array_filter($spans,fn($v)=>!is_int($v)||$v<1||$v>12))self::invalid('Ancho de columna no válido.');$r[$key]=$spans;}}
     $section['rows'][]=$r;
    }
   }else{
    $columns=self::list($s['columns']??null,3);if(!$columns)self::invalid('Cada sección requiere una columna.');
    if(count($columns)!==2&&in_array($section['ratio']??'equal',['third','two-thirds'],true)||count($columns)!==3&&in_array($section['ratio']??'equal',['half-quarter','quarter-half'],true))$section['ratio']='equal';
    $section['columns']=self::columns($columns,$count);
   }$out['sections'][]=$section;
  }if(strlen(self::encode($out))>1048576)self::invalid('Diseño normalizado demasiado grande.');return $out;
 }
 private static function columns(array $columns,int &$count):array{
  $result=[];foreach($columns as $col){$blocks=[];foreach(self::list($col,30) as $b){if(++$count>400)self::invalid('Demasiados bloques.');
    self::keys($b,['type','text','url','alt','items','body','design','source','html','module_id']);$t=$b['type']??'';
    if(!in_array($t,['heading','text','image','link','document','chart','table','hero','accordion','quote','divider','cards','tabs','slides','button','spacer','grid','gallery','news','list','video','accordions','richtext','module'],true))self::invalid('Bloque no admitido.');
    $allowed=match($t){
     'image'=>['url','alt'], 'link','document','button'=>['url'], 'table','chart','cards','tabs','slides','grid','gallery','list','accordions'=>['items'],
     'news'=>['source'],'video'=>['url'],'richtext'=>['html'],'module'=>['module_id'],
     'hero'=>['body','url','alt'], 'accordion','quote'=>['body'], default=>[]
    };
    self::keys($b,['type','text','design',...$allowed]);
    $n=['type'=>$t,'text'=>self::line($b['text']??'', $t==='text'?16000:500)];
    if($t==='richtext')$n['html']=self::line($b['html']??'',120000);
    if($t==='module'){$mid=$b['module_id']??0;if(!is_int($mid)||$mid<0||$mid>2147483647)self::invalid('ID de módulo inválido.');$n['module_id']=$mid;}
    if(isset($b['design']))$n['design']=self::design($b['design']);
    if(in_array($t,['hero','image','link','document','button'],true)&&($t!=='hero'||isset($b['url'])))$n['url']=self::url($b['url']??'',in_array($t,['image','hero'],true));
    if($t==='video'){$url=self::url($b['url']??'');$n['url']=$url;}
    if($t==='image'||($t==='hero'&&isset($b['alt'])))$n['alt']=self::line($b['alt']??'',500);
    if(in_array($t,['hero','accordion','quote'],true))$n['body']=self::line($b['body']??'',8000);
    if($t==='news'){
     $source=$b['source']??[];self::keys($source,['category','limit','order']);
     $cat=$source['category']??0;$limit=$source['limit']??6;$order=$source['order']??'recent';
     if(!is_int($cat)||$cat<0||$cat>2147483647||!is_int($limit)||$limit<1||$limit>24||!in_array($order,['recent','oldest','title'],true))self::invalid('Fuente de artículos no válida.');
     $n['source']=['category'=>$cat,'limit'=>$limit,'order'=>$order];
    }
    if(in_array($t,['chart','table','cards','tabs','slides','grid','gallery','list','accordions'],true)){
     $n['items']=[];foreach(self::list($b['items']??[],60) as $row){self::keys($row,in_array($t,['cards','slides','grid','gallery'],true)?['label','value','image','alt','link','html','meta']:['label','value','html','meta']);$value=self::line($row['value']??'',500);
      if($t==='chart'&&(!preg_match('/^\d{1,9}(?:\.\d{1,4})?$/D',$value)))self::invalid('Los gráficos requieren números no negativos.');
      $item=['label'=>self::line($row['label']??'',500),'value'=>$value];
      if(isset($row['image']))$item['image']=self::url($row['image'],true);
      if(isset($row['alt']))$item['alt']=self::line($row['alt'],500);
      if(isset($row['link']))$item['link']=self::url($row['link']);
      if(isset($row['html'])&&$t!=='chart')$item['html']=self::line($row['html'],30000);
      if(isset($row['meta']))$item['meta']=self::line($row['meta'],500);
      $n['items'][]=$item;
     }
    }
    $blocks[]=$n;
   }$result[]=$blocks;}return $result;

 }
 public static function encode(array $d): string {return json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
 public static function esc(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
 public static function href(string $s,string $root): string {if(str_starts_with($s,'https://')||str_starts_with($s,'/'))return $s;return rtrim($root,'/').'/'.$s;}
 private static function rich(string $html,string $root,string $scope):string{require_once __DIR__.'/RichText.php';return RichText::render($html,$root,$scope);}
 private static function media(array $r,string $root):string{
  if(empty($r['image']))return '';return '<img loading="lazy" decoding="async" src="'.self::esc(self::href($r['image'],$root)).'" alt="'.self::esc($r['alt']??'').'">';
 }
 private static function card(array $r,string $root,string $scope,array $design=[]):string{
  $e=self::esc(...);$title=$e($r['label']);if(!empty($r['link']))$title='<a href="'.$e(self::href($r['link'],$root)).'">'.$title.'</a>';
  $tag=$design['heading_tag']??'h3';return '<article>'.self::media($r,$root).'<div class="stgb-card-content"><'.$tag.'>'.$title.'</'.$tag.'>'.(!empty($r['meta'])?'<p class="stgb-card-meta">'.$e($r['meta']).'</p>':'').(isset($r['html'])?self::rich($r['html'],$root,$scope):($r['value']!==''?'<p>'.nl2br($e($r['value']),false).'</p>':'')).'</div></article>';
 }
 public static function render(string $json,string $root='/',bool $preview=false,?callable $source=null,?callable $module=null): string {
  $d=self::decode($json);$e=self::esc(...);$html='<div class="stgb-layout">';
  foreach($d['sections'] as $si=>$s){
   $classes='stgb-section stgb-'.$s['style'];
   foreach(['spacing','gap','stack','width','ratio','height','vertical','background_position','background_fit','padding_top','padding_bottom','text_tone','motion'] as $key)if(isset($s[$key]))$classes.=' stgb-'.$key.'-'.$s[$key];
   $html.='<section class="'.$classes.(empty($s['background'])?'':' stgb-section-image').'"'.($preview?' data-stgb-node="'.$si.'"':'').' >'.(!empty($s['background'])?'<img class="stgb-section-bg" loading="lazy" src="'.$e(self::href($s['background'],$root)).'" alt="">':'').'';
   $modern=isset($s['rows']);$rows=$modern?$s['rows']:[['columns'=>$s['columns']]];
   foreach($rows as $ri=>$row){
    $prefix=$modern?$si.':'.$ri:(string)$si;$cols=$row['columns'];$rowClass='stgb-columns stgb-cols-'.count($cols);
    if($modern){$rowClass.=' stgb-real-row'.(!isset($row['spans'])&&!isset($row['tablet_spans'])?' stgb-equal-row':'');foreach(['gap','row_gap','stack','vertical','width','margin_top','margin_bottom','divider'] as $key)if(isset($row[$key]))$rowClass.=' stgb-row-'.$key.'-'.$row[$key];}
    $html.='<div class="'.$rowClass.'"'.($modern&&$preview?' data-stgb-node="'.$prefix.'"':'').'>';
    foreach($cols as $ci=>$col){$colClass='stgb-column';if($modern){$span=$row['spans'][$ci]??(int)floor(12/count($cols));$tablet=$row['tablet_spans'][$ci]??$span;$colClass.=' stgb-span-'.$span.' stgb-tablet-span-'.$tablet;}
     $html.='<div class="'.$colClass.'"'.($preview?' data-stgb-node="'.$prefix.':'.$ci.'"':'').' >';foreach($col as $bi=>$b){$t=$b['type'];$text=$e($b['text']);
    $dc='';foreach($b['design']??[] as $key=>$value)$dc.=' stgb-d-'.$key.'-'.$value;
    $html.='<div class="stgb-element stgb-element-'.$t.$dc.'"'.($preview?' data-stgb-node="'.$prefix.':'.$ci.':'.$bi.'"':'').' >';
    if($t==='richtext'){$html.=self::rich($b['html'],$root,'stgr-'.str_replace(':','-',$prefix).'-'.$ci.'-'.$bi);}
    elseif($t==='module'){$html.=$module?$module($b['module_id'],$root):($preview?'<div class="stgb-module-placeholder">Módulo Joomla #'.$b['module_id'].' · validar en la página real</div>':'');}
    elseif($t==='hero')$html.='<header class="stgb-hero">'.(!empty($b['url'])?self::media(['image'=>$b['url'],'alt'=>$b['alt']??''],$root):'').'<h2>'.$text.'</h2><p>'.nl2br($e($b['body']),false).'</p></header>';
    elseif($t==='accordion')$html.='<details><summary>'.$text.'</summary><p>'.nl2br($e($b['body']),false).'</p></details>';
    elseif($t==='quote')$html.='<blockquote><p>'.$e($b['body']).'</p><cite>'.$text.'</cite></blockquote>';
    elseif($t==='divider')$html.='<hr>';
    elseif($t==='spacer')$html.='<div class="stgb-spacer" aria-hidden="true"></div>';
    elseif($t==='button'&&$b['url']!=='')$html.='<a class="stgb-button" href="'.$e(self::href($b['url'],$root)).'">'.$text.'</a>';
    elseif($t==='tabs'||$t==='slides'){
     $html.='<div class="stgb-interactive" data-stgb-interactive="'.$t.'"><h2>'.$text.'</h2>';
     if($t==='tabs'){$html.='<div class="stgb-tablist" role="tablist" aria-label="'.$text.'">';
      foreach($b['items'] as $i=>$r)$html.='<button type="button" role="tab" data-stgb-tab="'.$i.'" aria-selected="'.($i===0?'true':'false').'">'.$e($r['label']).'</button>';
      $html.='</div>';
     }else $html.='<div class="stgb-slide-controls"><button type="button" data-stgb-step="-1" aria-label="Anterior">Anterior</button><span aria-live="polite" data-stgb-counter></span><button type="button" data-stgb-step="1" aria-label="Siguiente">Siguiente</button></div>';
     foreach($b['items'] as $i=>$r)$html.='<div class="stgb-panel" data-stgb-panel="'.$i.'"'.($t==='tabs'?' role="tabpanel"':' role="group" aria-roledescription="diapositiva"').' >'.self::media($r,$root).'<h3>'.$e($r['label']).'</h3>'.(isset($r['html'])?self::rich($r['html'],$root,'stgr-'.str_replace(':','-',$prefix).'-'.$ci.'-'.$bi.'-'.$i):'<p>'.nl2br($e($r['value']),false).'</p>').''.(!empty($r['link'])?'<a href="'.$e(self::href($r['link'],$root)).'">Ver más</a>':'').'</div>';
     $html.='</div>';
    }
    elseif(in_array($t,['cards','grid','gallery','news'],true)){
     $items=$t==='news'?($source?$source($b['source']):[]):$b['items'];
     $html.=($text!==''?'<h2>'.$text.'</h2>':'').'<div class="stgb-cards stgb-collection-'.$t.'">';
     foreach($items as $ii=>$r)$html.=self::card($r,$root,'stgr-'.str_replace(':','-',$prefix).'-'.$ci.'-'.$bi.'-'.$ii,$b['design']??[]);
     $html.='</div>';if(!$items&&$preview)$html.='<p>No hay elementos para mostrar.</p>';
    }
    elseif($t==='accordions'||$t==='list'){
     $html.=($text!==''?'<h2>'.$text.'</h2>':'');
     if($t==='list'){$html.='<ul class="stgb-list">';foreach($b['items'] as $ii=>$r)$html.='<li>'.$e($r['label']).(isset($r['html'])?self::rich($r['html'],$root,'stgr-'.str_replace(':','-',$prefix).'-'.$ci.'-'.$bi.'-'.$ii):($r['value']!==''?' — '.$e($r['value']):'')).'</li>';$html.='</ul>';}
     else foreach($b['items'] as $ii=>$r)$html.='<details><summary>'.$e($r['label']).'</summary>'.(isset($r['html'])?self::rich($r['html'],$root,'stgr-'.str_replace(':','-',$prefix).'-'.$ci.'-'.$bi.'-'.$ii):'<p>'.nl2br($e($r['value']),false).'</p>').'</details>';
    }
    elseif($t==='video'&&$b['url']!==''){
     $url=$e(self::href($b['url'],$root));$html.=($text!==''?'<h2>'.$text.'</h2>':'');
     if(preg_match('~^/?images/[\pL\pN_.%()/+-]+(?:/[\pL\pN_.%()/+-]+)*\.(?:mp4|webm)$~iuD',$b['url']))$html.='<video controls preload="metadata" playsinline src="'.$url.'"></video>';
     else $html.='<a class="stgb-button" href="'.$url.'">Ver video</a>';
    }
    elseif($t==='heading'){$tag=$b['design']['heading_tag']??'h2';$html.='<'.$tag.'>'.$text.'</'.$tag.'>';}
    elseif($t==='text')$html.='<p>'.nl2br($text,false).'</p>';
    elseif($t==='image'&&$b['url']!=='')$html.='<figure><img loading="lazy" src="'.$e(self::href($b['url'],$root)).'" alt="'.$e($b['alt']).'"><figcaption>'.$text.'</figcaption></figure>';
    elseif(in_array($t,['link','document'],true)&&$b['url']!=='')$html.='<p><a class="stgb-link" href="'.$e(self::href($b['url'],$root)).'">'.$text.'</a></p>';
    elseif($t==='chart'||$t==='table'){$html.='<figure><figcaption>'.$text.'</figcaption>';
     if($t==='chart'){$max=max([1,...array_map(fn($r)=>(float)$r['value'],$b['items'])]);foreach($b['items'] as $row)$html.='<div class="stgb-meter"><span>'.$e($row['label']).'</span><meter min="0" max="'.$max.'" value="'.(float)$row['value'].'"></meter><strong>'.$e($row['value']).'</strong></div>';}
     else{$html.='<table><thead><tr><th>Concepto</th><th>Valor</th></tr></thead><tbody>';foreach($b['items'] as $row)$html.='<tr><th scope="row">'.$e($row['label']).'</th><td>'.$e($row['value']).'</td></tr>';$html.='</tbody></table>';}$html.='</figure>';
    }
    $html.='</div>';
   }$html.='</div>';}$html.='</div>';} $html.='</section>';
  }return $html.'</div>';
 }
}
