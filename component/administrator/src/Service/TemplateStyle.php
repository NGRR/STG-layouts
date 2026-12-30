<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
/** Native Joomla template styles; only STG keys are changed. */
final class TemplateStyle {
 private static function db(){return Factory::getContainer()->get(DatabaseInterface::class);}
 public static function canEdit():bool{$u=Store::user();return !$u->guest&&$u->authorise('core.manage','com_stgbuilder')&&$u->authorise('core.manage','com_templates')&&$u->authorise('core.edit','com_templates');}
 public static function access():void{Store::manage();if(!self::canEdit())throw new \RuntimeException('No tienes permiso para administrar estilos de plantilla.',403);}
 public static function list():array{
  Store::manage();$db=self::db();
  return $db->setQuery('SELECT id,title,home FROM '.$db->quoteName('#__template_styles')." WHERE client_id=0 AND template=".$db->quote('stginstitucional').' ORDER BY home DESC,id')->loadAssocList();
 }
 public static function row(int $id=0,bool $lock=false):array{
  $db=self::db();$sql='SELECT id,title,home,params FROM '.$db->quoteName('#__template_styles')." WHERE client_id=0 AND template=".$db->quote('stginstitucional');
  if($id>0)$sql.=' AND id='.$id;
  $sql.=' ORDER BY home DESC,id LIMIT 1'.($lock?' FOR UPDATE':'');
  return $db->setQuery($sql)->loadAssoc()?:[];
 }
 public static function params(array $row):array{
  if(!$row||trim((string)($row['params']??''))==='')return [];try{$p=json_decode($row['params']??'{}',true,32,JSON_THROW_ON_ERROR);}catch(\JsonException $e){throw new \RuntimeException('Parámetros de plantilla no válidos.',409);}
  if(!is_array($p))throw new \RuntimeException('Parámetros de plantilla no válidos.',409);return $p;
 }
 public static function save(int $id,string $expected,array $values):void{
  self::access();if($id<1)throw new \RuntimeException('Estilo no válido.',400);$values=Theme::normalize($values,true);
  $db=self::db();$db->transactionStart();
  try{$row=self::row($id,true);if(!$row)throw new \RuntimeException('Estilo no disponible.',404);
   if(!hash_equals(hash('sha256',(string)$row['params']),$expected))throw new \RuntimeException('El estilo cambió desde la última carga. Recarga antes de guardar.',409);
   $params=self::params($row);foreach($values as $k=>$v)$params['stg_'.$k]=$v;
   $json=json_encode($params,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
   $db->setQuery('UPDATE '.$db->quoteName('#__template_styles').' SET params='.$db->quote($json).' WHERE id='.$id.' AND client_id=0 AND template='.$db->quote('stginstitucional'))->execute();$db->transactionCommit();
  }catch(\Throwable $e){$db->transactionRollback();throw $e;}
  // Clear template-related cached output where available.
  try{Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)->createCacheController('callback',['defaultgroup'=>'com_templates'])->clean();}catch(\Throwable $e){error_log('STG template cache clear unavailable');}
 }
}
