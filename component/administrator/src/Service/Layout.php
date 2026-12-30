<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
final class Layout {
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
  if(strlen($json)>262144)self::invalid('El diseño supera 256 KB.');
  try{$d=json_decode($json,true,24,JSON_THROW_ON_ERROR);}catch(\JsonException $e){self::invalid('JSON inválido.');}
  self::keys($d,['version','sections']);if(($d['version']??null)!==1)self::invalid('Versión de esquema no admitida.');
  $out=['version'=>1,'sections'=>[]];$count=0;
  foreach(self::list($d['sections']??null,30) as $s){
   self::keys($s,['style','columns','spacing','gap','stack','width']);$style=$s['style']??'plain';if(!in_array($style,['plain','soft','accent'],true))self::invalid('Estilo no reconocido.');
   $columns=self::list($s['columns']??null,3);if(!$columns)self::invalid('Cada sección requiere una columna.');
   $section=['style'=>$style,'columns'=>[]];
   foreach(['spacing'=>['compact','normal','large'],'gap'=>['small','normal','large'],'stack'=>['phone','tablet','never'],'width'=>['normal','narrow','wide']] as $key=>$choices){
    if(isset($s[$key])){if(!in_array($s[$key],$choices,true))self::invalid('Propiedad de sección no admitida.');$section[$key]=$s[$key];}
   }
   foreach($columns as $col){$blocks=[];foreach(self::list($col,30) as $b){if(++$count>150)self::invalid('Demasiados bloques.');
    self::keys($b,['type','text','url','alt','items','body']);$t=$b['type']??'';
    if(!in_array($t,['heading','text','image','link','document','chart','table','hero','accordion','quote','divider','cards','tabs','slides','button','spacer'],true))self::invalid('Bloque no admitido.');
    $allowed=match($t){
     'image'=>['url','alt'], 'link','document','button'=>['url'], 'table','chart','cards','tabs','slides'=>['items'],
     'hero','accordion','quote'=>['body'], default=>[]
    };
    self::keys($b,['type','text',...$allowed]);
    $n=['type'=>$t,'text'=>self::line($b['text']??'', $t==='text'?16000:500)];
    if(in_array($t,['image','link','document','button'],true))$n['url']=self::url($b['url']??'',$t==='image');
    if($t==='image')$n['alt']=self::line($b['alt']??'',500);
    if(in_array($t,['hero','accordion','quote'],true))$n['body']=self::line($b['body']??'',8000);
    if(in_array($t,['chart','table','cards','tabs','slides'],true)){
     $n['items']=[];foreach(self::list($b['items']??[],60) as $row){self::keys($row,['label','value']);$value=self::line($row['value']??'',500);
      if($t==='chart'&&(!preg_match('/^\d{1,9}(?:\.\d{1,4})?$/D',$value)))self::invalid('Los gráficos requieren números no negativos.');
      $n['items'][]=['label'=>self::line($row['label']??'',500),'value'=>$value];
     }
    }
    $blocks[]=$n;
   }$section['columns'][]=$blocks;}$out['sections'][]=$section;
  }if(strlen(self::encode($out))>262144)self::invalid('Diseño normalizado demasiado grande.');return $out;
 }
 public static function encode(array $d): string {return json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
 public static function esc(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
 public static function href(string $s,string $root): string {if(str_starts_with($s,'https://')||str_starts_with($s,'/'))return $s;return rtrim($root,'/').'/'.$s;}
 public static function render(string $json,string $root='/',bool $preview=false): string {
  $d=self::decode($json);$e=self::esc(...);$html='<div class="stgb-layout">';
  foreach($d['sections'] as $si=>$s){
   $classes='stgb-section stgb-'.$s['style'];
   foreach(['spacing','gap','stack','width'] as $key)if(isset($s[$key]))$classes.=' stgb-'.$key.'-'.$s[$key];
   $html.='<section class="'.$classes.'"'.($preview?' data-stgb-node="'.$si.'"':'').' ><div class="stgb-columns stgb-cols-'.count($s['columns']).'">';
   foreach($s['columns'] as $ci=>$col){$html.='<div class="stgb-column"'.($preview?' data-stgb-node="'.$si.':'.$ci.'"':'').' >';foreach($col as $bi=>$b){$t=$b['type'];$text=$e($b['text']);
    $html.='<div class="stgb-element stgb-element-'.$t.'"'.($preview?' data-stgb-node="'.$si.':'.$ci.':'.$bi.'"':'').' >';
    if($t==='hero')$html.='<header class="stgb-hero"><h2>'.$text.'</h2><p>'.nl2br($e($b['body']),false).'</p></header>';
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
     foreach($b['items'] as $i=>$r)$html.='<div class="stgb-panel" data-stgb-panel="'.$i.'"'.($t==='tabs'?' role="tabpanel"':' role="group" aria-roledescription="diapositiva"').' ><h3>'.$e($r['label']).'</h3><p>'.nl2br($e($r['value']),false).'</p></div>';
     $html.='</div>';
    }
    elseif($t==='cards'){$html.='<h2>'.$text.'</h2><div class="stgb-cards">';foreach($b['items'] as $r)$html.='<article><h3>'.$e($r['label']).'</h3><p>'.$e($r['value']).'</p></article>';$html.='</div>';}
    elseif($t==='heading')$html.='<h2>'.$text.'</h2>';
    elseif($t==='text')$html.='<p>'.nl2br($text,false).'</p>';
    elseif($t==='image'&&$b['url']!=='')$html.='<figure><img loading="lazy" src="'.$e(self::href($b['url'],$root)).'" alt="'.$e($b['alt']).'"><figcaption>'.$text.'</figcaption></figure>';
    elseif(in_array($t,['link','document'],true)&&$b['url']!=='')$html.='<p><a class="stgb-link" href="'.$e(self::href($b['url'],$root)).'">'.$text.'</a></p>';
    elseif($t==='chart'||$t==='table'){$html.='<figure><figcaption>'.$text.'</figcaption>';
     if($t==='chart'){$max=max([1,...array_map(fn($r)=>(float)$r['value'],$b['items'])]);foreach($b['items'] as $row)$html.='<div class="stgb-meter"><span>'.$e($row['label']).'</span><meter min="0" max="'.$max.'" value="'.(float)$row['value'].'"></meter><strong>'.$e($row['value']).'</strong></div>';}
     else{$html.='<table><thead><tr><th>Concepto</th><th>Valor</th></tr></thead><tbody>';foreach($b['items'] as $row)$html.='<tr><th scope="row">'.$e($row['label']).'</th><td>'.$e($row['value']).'</td></tr>';$html.='</tbody></table>';}$html.='</figure>';
    }
    $html.='</div>';
   }$html.='</div>';}$html.='</div></section>';
  }return $html.'</div>';
 }
}
