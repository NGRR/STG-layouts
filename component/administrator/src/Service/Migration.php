<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
/** Controlled, create-only staging. Never changes Joomla articles, publication or active template. */
final class Migration {
 public static function access():void{
  Store::manage();if(!Store::user()->authorise('core.admin','com_stgbuilder'))throw new \RuntimeException('La migración masiva requiere administración del componente.',403);
 }
 public static function entries(string $raw):array{
  if($raw===''||strlen($raw)>8000000)throw new \RuntimeException('Bundle vacío o superior a 8 MB.',400);
  try{$d=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(\JsonException $e){throw new \RuntimeException('Bundle JSON no válido.',400);}
  if(!is_array($d)||($d['schema']??null)!=='stg-migration-1'||!is_array($d['entries']??null)||!array_is_list($d['entries'])||count($d['entries'])>200)throw new \RuntimeException('Formato o cantidad de entradas no admitida.',400);
  $seen=[];$out=[];
  foreach($d['entries'] as $entry){
   if(!is_array($entry)||array_diff(array_keys($entry),['article_id','catid','alias','layout','warnings']))throw new \RuntimeException('Entrada de migración no válida.',400);
   $id=$entry['article_id']??null;$cat=$entry['catid']??null;$alias=$entry['alias']??null;$warnings=$entry['warnings']??0;
   if(!is_int($id)||$id<1||$id>2147483647||!is_int($cat)||$cat<1||$cat>2147483647||!is_string($alias)||$alias===''||strlen($alias)>400||isset($seen[$id])||!is_int($warnings)||$warnings<0||!is_array($entry['layout']??null))throw new \RuntimeException('Identidad o datos de migración no válidos.',400);
   $seen[$id]=true;$invalid='';$json='';
   try{$layout=Layout::decode(Layout::encode($entry['layout']));if(!$layout['sections'])throw new \RuntimeException('Diseño vacío en el bundle.',400);$json=Layout::encode($layout);}
   catch(\Throwable $x){$invalid=$x->getCode()===400?$x->getMessage():'Diseño no válido.';}
   $out[]=['id'=>$id,'catid'=>$cat,'alias'=>$alias,'layout'=>$json,'warnings'=>$warnings,'invalid'=>$invalid];
  }return $out;
 }
 private static function eligible(array $entry):void{
  $article=Store::article($entry['id']);
  if((int)$article['catid']!==$entry['catid']||$article['alias']!==$entry['alias'])throw new \RuntimeException('No coincide ID, alias y categoría.',409);
  $row=Store::row($entry['id']);if((int)$row['revision']!==0||$row['published']!==null)throw new \RuntimeException('Ya existe composición; no se sobrescribe.',409);
 }
 public static function inspect(array $entries,bool $stage=false):array{
  self::access();$results=[];$counts=['ready'=>0,'staged'=>0,'skipped'=>0];
  foreach($entries as $e){
   $status='ready';$message='Nuevo borrador';
   try{
    if($e['invalid']!=='')throw new \RuntimeException($e['invalid'],400);
    self::eligible($e);
    if($stage){Store::change($e['id'],0,'save',$e['layout'],0,['catid'=>$e['catid'],'alias'=>$e['alias']]);$status='staged';$message='Borrador preparado, sin publicar';}
   }catch(\Throwable $x){$status='skipped';$message=in_array($x->getCode(),[400,403,404,409],true)?$x->getMessage():'Operación no confirmada.';}
   $counts[$status]++;$results[]=['id'=>$e['id'],'warnings'=>$e['warnings'],'status'=>$status,'message'=>$message];
  }return ['counts'=>$counts,'rows'=>$results];
 }
}
