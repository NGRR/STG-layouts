<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
/** Validated, declarative theme tokens. Shared by Joomla template and studio. */
final class Theme {
 public const DEFAULTS=[
  'brand'=>'Secretaría Técnica de Igualdad de Género y No Discriminación','logo'=>'','accent'=>'#573751','on_accent'=>'#ffffff','secondary'=>'#40313f','on_secondary'=>'#ffffff','ink'=>'#28232b','paper'=>'#ffffff','soft'=>'#f3eef4','header'=>'#ffffff','header_text'=>'#573751','footer'=>'#f3eef4','footer_text'=>'#28232b','footer_note'=>'','font'=>'system','heading_font'=>'system','base_size'=>'16','width'=>'1360','radius'=>'8','section_gap'=>'16','header_layout'=>'inline','sticky'=>'no','nav'=>'left'
 ];
 public const CHOICES=[
  'font'=>['system'=>'Sistema','serif'=>'Georgia','humanist'=>'Trebuchet','sans'=>'Arial'],
  'heading_font'=>['system'=>'Sistema','serif'=>'Georgia','humanist'=>'Trebuchet','sans'=>'Arial'],
  'base_size'=>['14'=>'14 px','16'=>'16 px','18'=>'18 px','20'=>'20 px'],
  'width'=>['1024'=>'1024 px','1200'=>'1200 px','1360'=>'1360 px','1600'=>'1600 px','1920'=>'1920 px'],
  'radius'=>['0'=>'Recto','4'=>'4 px','8'=>'8 px','16'=>'16 px','24'=>'24 px'],
  'section_gap'=>['0'=>'Sin espacio','8'=>'8 px','16'=>'16 px','24'=>'24 px','40'=>'40 px'],
  'header_layout'=>['inline'=>'Horizontal','stacked'=>'Apilado','centered'=>'Centrado'],
  'sticky'=>['no'=>'Normal','yes'=>'Fija al desplazar'],
  'nav'=>['left'=>'Izquierda','center'=>'Centro','right'=>'Derecha']
 ];
 public const COLORS=['accent','on_accent','secondary','on_secondary','ink','paper','soft','header','header_text','footer','footer_text'];
 public static function normalize(array $values,bool $strict=false):array {
  $out=self::DEFAULTS;
  if($strict&&array_diff(array_keys($values),array_keys($out)))throw new \RuntimeException('Propiedad de plantilla no reconocida.',400);
  foreach($out as $key=>$default){if(!array_key_exists($key,$values))continue;$v=$values[$key];
   if(is_int($v))$v=(string)$v;
   $valid=is_string($v)&&strlen($v)<=1000&&!preg_match('/[\x00-\x1f\x7f]/',$v);
   if($valid&&in_array($key,self::COLORS,true))$valid=(bool)preg_match('/^#[0-9a-f]{6}$/iD',$v);
   if($valid&&isset(self::CHOICES[$key]))$valid=array_key_exists($v,self::CHOICES[$key]);
   if($valid&&$key==='logo'){try{$v=Layout::url($v,true);}catch(\RuntimeException $e){$valid=false;}}
   if(!$valid){if($strict)throw new \RuntimeException('Valor no válido: '.$key,400);continue;}$out[$key]=$v;
  }return $out;
 }
 public static function fromParams(array $params):array{
  $values=[];foreach(self::DEFAULTS as $k=>$default)if(array_key_exists('stg_'.$k,$params))$values[$k]=$params['stg_'.$k];
  return self::normalize($values);
 }
 public static function css(array $t):string{
  $t=self::normalize($t);$fonts=['system'=>'system-ui,sans-serif','serif'=>'Georgia,serif','humanist'=>'Trebuchet MS,sans-serif','sans'=>'Arial,sans-serif'];$s='';
  foreach(self::COLORS as $k)$s.='--stg-'.str_replace('_','-',$k).':'.$t[$k].';';
  foreach(['base_size','width','radius','section_gap'] as $k)$s.='--stg-'.str_replace('_','-',$k).':'.$t[$k].'px;';
  return $s.'--stg-font:'.$fonts[$t['font']].';--stg-heading-font:'.$fonts[$t['heading_font']].';';
 }
 public static function classes(array $t):string{$t=self::normalize($t);return 'stg-header-'.$t['header_layout'].' stg-nav-'.$t['nav'].($t['sticky']==='yes'?' stg-sticky':'');}
 public static function brand(array $t,string $root):string{
  $t=self::normalize($t);$e=Layout::esc(...);
  return '<a class="stg-brand" href="'.$e($root).'">'.($t['logo']!==''?'<img src="'.$e(Layout::href($t['logo'],$root)).'" alt="">':'').'<span>'.$e($t['brand']).'</span></a>';
 }
 public static function footer(array $t):string{return $t['footer_note']!==''?'<p class="stg-footer-note">'.Layout::esc($t['footer_note']).'</p>':'';}
 public static function preview(array $t,string $content,string $root):string{
  $t=self::normalize($t);$e=Layout::esc(...);
  return '<div class="stg-preview-shell '.$e(self::classes($t)).'" style="'.$e(self::css($t)).'"><header class="stg-header"><div class="stg-shell">'.self::brand($t,$root).'<nav class="stg-nav" aria-label="Menú de muestra"><ul><li><a href="#">Inicio</a></li><li><a href="#">Institucionalidad</a></li><li><a href="#">Recursos</a></li><li><a href="#">Contacto</a></li></ul></nav></div></header><main class="stg-shell stg-main">'.$content.'</main><footer class="stg-footer"><div class="stg-shell">'.self::footer($t).'<span>'.$e($t['brand']).'</span></div></footer></div>';
 }
}
