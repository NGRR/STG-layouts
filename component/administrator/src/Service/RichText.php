<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
/** Rebuilds an untrusted HTML fragment using a finite, inert HTML vocabulary.
 * No original scripts, opaque attributes, stylesheets, frames or event handlers are emitted. */
final class RichText {
 private const TAGS=['p','div','span','section','article','header','footer','h1','h2','h3','h4','h5','h6','br','hr','strong','b','em','i','u','s','small','mark','sub','sup','blockquote','cite','pre','code','ul','ol','li','dl','dt','dd','table','thead','tbody','tfoot','tr','td','th','caption','colgroup','col','figure','figcaption','a','img','details','summary'];
 private const DROP=['script','style','iframe','object','embed','form','input','textarea','select','option','svg','math','canvas','template','link','meta','base','audio','video','noscript'];
 private const CLASSES=['button','button-default','button-primary','button-secondary','button-small','button-large','card','card-body','card-default','card-primary','card-secondary','table','table-divider','table-hover','table-small','table-responsive','overflow-auto','description-list','description-list-divider','heading-divider','heading-primary','heading-small','text-left','text-center','text-right','text-bold','text-meta','text-uppercase','text-small','text-large','list','list-divider','list-bullet','margin','margin-small','margin-small-bottom','margin-small-right','margin-remove','margin-remove-top','margin-remove-bottom','width-1-1','width-4-5','height-large','modal-dialog','modal-body','close-large'];
 private static function ident(string $v,string $scope):string{return preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,100}$/D',$v)?$scope.'-'.$v:'';}
 private static function url(string $v,string $root,string $scope,bool $image=false):string{
  $v=trim($v);
  if(!$image&&str_starts_with($v,'#')){$id=self::ident(substr($v,1),$scope);return $id!==''?'#'.$id:'';}
  if(!$image&&str_starts_with($v,'mailto:')&&filter_var(substr($v,7),FILTER_VALIDATE_EMAIL))return $v;
  if(!$image&&preg_match('/^tel:\+?[0-9() -]{3,24}$/D',$v))return $v;
  try{$v=Layout::url($v,$image);return $v!==''?Layout::href($v,$root):'';}catch(\RuntimeException $e){return '';}
 }
 private static function styles(string $s):string{
  $out=[];foreach(explode(';',$s) as $pair){
   if(!str_contains($pair,':'))continue;[$k,$v]=array_map('trim',explode(':',$pair,2));$k=strtolower($k);$v=strtolower($v);
   $ok=match($k){
    'color','background-color'=>preg_match('/^(?:#[0-9a-f]{3,8}|transparent|black|white|gray|grey|red|blue|green|purple)$/D',$v),
    'text-align'=>in_array($v,['left','right','center','justify'],true),
    'vertical-align'=>in_array($v,['top','middle','bottom','baseline'],true),
    'font-weight'=>in_array($v,['normal','bold','400','500','600','700','800'],true),
    'font-style'=>in_array($v,['normal','italic','oblique'],true),
    'text-decoration'=>in_array($v,['none','underline','line-through'],true),
    'font-size','width','max-width','height','margin','margin-top','margin-bottom','padding','padding-top','padding-bottom','border-radius'=>preg_match('/^(?:0|[0-9]{1,3}(?:\.[0-9]{1,2})?(?:px|%|em|rem))$/D',$v),
    default=>false
   };
   if($ok)$out[]=$k.':'.$v;
  }return implode(';',$out);
 }
 public static function render(string $html,string $root,string $scope):string{
  if($html==='')return '';
  if(!class_exists(\DOMDocument::class))return '<p>'.Layout::esc(strip_tags($html)).'</p>';
  if(!preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,150}$/D',$scope))$scope='stgr-safe';
  $doc=new \DOMDocument();$prior=libxml_use_internal_errors(true);
  try{$ok=$doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$body=$doc->getElementsByTagName('body')->item(0);}finally{libxml_clear_errors();libxml_use_internal_errors($prior);}
  if(!$ok||!$body)return '';
  $count=0;$seen=[];$e=Layout::esc(...);
  $walk=function(\DOMNode $n,int $depth=0)use(&$walk,&$count,&$seen,$root,$scope,$e):string{
   if(++$count>12000||$depth>64)return '';
   if($n instanceof \DOMText)return $e($n->nodeValue??'');
   if(!$n instanceof \DOMElement)return '';
   $tag=strtolower($n->tagName);if(in_array($tag,self::DROP,true))return '';
   $classes=preg_split('/\s+/',trim($n->getAttribute('class')),-1,PREG_SPLIT_NO_EMPTY)?:[];
   $id=self::ident($n->getAttribute('id'),$scope);if(isset($seen[$id]))$id='';if($id!=='')$seen[$id]=true;
   $modal=$n->hasAttribute('uk-modal')&&$id!=='';
   $close=$tag==='button'&&($n->hasAttribute('uk-close')||array_filter($classes,fn($x)=>str_starts_with($x,'uk-modal-close')));
   $toggle=$n->hasAttribute('uk-toggle');$target='';
   if($toggle){$candidate=$n->getAttribute('href');if(!str_starts_with($candidate,'#')&&preg_match('/^(?:target:\s*)?(#[A-Za-z0-9_-]+)\s*;?$/D',$n->getAttribute('uk-toggle'),$m))$candidate=$m[1];if(str_starts_with($candidate,'#'))$target=self::ident(substr($candidate,1),$scope);}
   $inner='';foreach($n->childNodes as $child)$inner.=$walk($child,$depth+1);
   if($modal)$tag='dialog';elseif($close||($tag==='button'&&$target!==''))$tag='button';elseif($tag==='button')return $inner;
   if(!in_array($tag,self::TAGS,true)&&!in_array($tag,['dialog','button'],true))return $inner;
   $attrs='';$safeClasses=[];foreach($classes as $c){if(str_starts_with($c,'uk-')&&in_array(substr($c,3),self::CLASSES,true))$safeClasses[]='stgr-'.substr($c,3);}
   if($safeClasses)$attrs.=' class="'.$e(implode(' ',array_unique($safeClasses))).'"';
   if($id!=='')$attrs.=' id="'.$e($id).'"';
   if($style=self::styles($n->getAttribute('style')))$attrs.=' style="'.$e($style).'"';
   if($modal)$attrs.=' data-stgb-dialog="" aria-label="Contenido ampliado"';
   if($close){$attrs.=' type="button" data-stgb-close="" aria-label="Cerrar"';if(trim(strip_tags($inner))==='')$inner='Cerrar';}
   elseif($tag==='button')$attrs.=' type="button"';
   if($target!==''&&in_array($tag,['a','button'],true))$attrs.=' data-stgb-open="'.$e($target).'" aria-haspopup="dialog"';
   if($tag==='a'){
    $url=self::url($n->getAttribute('href'),$root,$scope);if($url==='')return $inner;
    $attrs.=' href="'.$e($url).'"';if($n->getAttribute('target')==='_blank')$attrs.=' target="_blank" rel="noopener noreferrer"';
   }
   if($tag==='img'){
    $url=self::url($n->getAttribute('src'),$root,$scope,true);if($url==='')return '';
    $attrs.=' src="'.$e($url).'" alt="'.$e(mb_substr($n->getAttribute('alt'),0,500)).'" loading="lazy" decoding="async"';
   }
   foreach(['width','height','colspan','rowspan','span'] as $key){if(in_array($tag,['img','table','td','th','col','colgroup'],true)&&preg_match('/^[1-9][0-9]{0,3}$/D',$n->getAttribute($key)))$attrs.=' '.$key.'="'.$e($n->getAttribute($key)).'"';}
   if($tag==='th'&&in_array($n->getAttribute('scope'),['row','col','rowgroup','colgroup'],true))$attrs.=' scope="'.$e($n->getAttribute('scope')).'"';
   if($tag==='details'&&$n->hasAttribute('open'))$attrs.=' open';
   if(in_array($tag,['br','hr','img','col'],true))return '<'.$tag.$attrs.'>';
   return '<'.$tag.$attrs.'>'.$inner.'</'.$tag.'>';
  };
  $out='';foreach($body->childNodes as $n)$out.=$walk($n);
  return '<div class="stgb-rich">'.$out.'</div>';
 }
}
