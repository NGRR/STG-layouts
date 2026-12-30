<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
final class Store {
 private static function db(){return Factory::getContainer()->get(DatabaseInterface::class);}
 public static function user(){return Factory::getApplication()->getIdentity();}
 public static function manage():void{if(self::user()->guest||!self::user()->authorise('core.manage','com_stgbuilder'))throw new \RuntimeException('Acceso denegado.',403);}
 public static function article(int $id,bool $publish=false,bool $lock=false):array{
  self::manage();$u=self::user();$db=self::db();$levels=array_map('intval',$u->getAuthorisedViewLevels());
  if($id<1||!$levels||!$u->authorise('core.edit','com_stgbuilder')||!$u->authorise('core.edit','com_content.article.'.$id))throw new \RuntimeException('No tienes permiso para editar este artículo.',403);
  if($publish&&(!$u->authorise('core.edit.state','com_stgbuilder')||!$u->authorise('core.edit.state','com_content.article.'.$id)))throw new \RuntimeException('No tienes permiso de publicación.',403);
  $sql='SELECT a.id,a.title,a.alias,a.state,a.checked_out,a.catid FROM '.$db->quoteName('#__content').' a JOIN '.$db->quoteName('#__categories').' c ON c.id=a.catid WHERE a.id='.$id.' AND a.state IN (0,1,2) AND a.access IN ('.implode(',',$levels).') AND c.access IN ('.implode(',',$levels).')';
  $a=$db->setQuery($sql.($lock?' FOR UPDATE':''))->loadAssoc();if(!$a)throw new \RuntimeException('Artículo no disponible.',404);
  if($lock&&(int)$a['checked_out']!==0&&(int)$a['checked_out']!==(int)$u->id)throw new \RuntimeException('El artículo está bloqueado por otra persona. Coordina su liberación en Joomla.',409);
  return $a;
 }
 public static function catalog(string $q=''):array{
  self::manage();$u=self::user();$db=self::db();$levels=array_map('intval',$u->getAuthorisedViewLevels());if(!$levels||!$u->authorise('core.edit','com_stgbuilder'))return [];
  $sql='SELECT a.id,a.title,a.state,c.title AS category FROM '.$db->quoteName('#__content').' a JOIN '.$db->quoteName('#__categories').' c ON c.id=a.catid WHERE a.state IN (0,1,2) AND a.access IN ('.implode(',',$levels).') AND c.access IN ('.implode(',',$levels).')';
  if($q!=='')$sql.=' AND (a.title LIKE '.$db->quote('%'.$db->escape($q,true).'%',false).' OR a.id='.(int)$q.')';
  $rows=$db->setQuery($sql.' ORDER BY a.modified DESC,a.id DESC',0,200)->loadAssocList();return array_values(array_filter($rows,fn($a)=>$u->authorise('core.edit','com_content.article.'.(int)$a['id'])));
 }
 public static function row(int $id,bool $lock=false):array{
  $db=self::db();$r=$db->setQuery('SELECT * FROM '.$db->quoteName('#__stgbuilder_layouts').' WHERE article_id='.$id.($lock?' FOR UPDATE':''))->loadAssoc();
  return $r?:['revision'=>0,'draft'=>Layout::EMPTY,'published'=>null];
 }
 public static function history(int $id):array{
  self::article($id);$db=self::db();return $db->setQuery('SELECT revision,action,created,user_id FROM '.$db->quoteName('#__stgbuilder_history').' WHERE article_id='.$id.' ORDER BY revision DESC',0,100)->loadAssocList();
 }
 public static function change(int $id,int $expected,string $action,string $json='',int $previous=0,array $identity=[]):void{
  if(!in_array($action,['save','publish','restore','unpublish'],true))throw new \RuntimeException('Operación no válida.',400);
  $db=self::db();$db->transactionStart();
  try{
   $article=self::article($id,in_array($action,['publish','unpublish'],true),true);
   if($identity&&((int)$article['catid']!==$identity['catid']||$article['alias']!==$identity['alias']))throw new \RuntimeException('La identidad del artículo no coincide.',409);
   $r=self::row($id,true);$v=(int)$r['revision'];if($v!==$expected)throw new \RuntimeException('Otra persona modificó el diseño. Recarga antes de continuar.',409);
   $draft=$r['draft'];$published=$r['published'];
   if($action==='save')$draft=Layout::encode(Layout::decode($json));
   elseif($action==='publish'){if(!$v||!Layout::decode($draft)['sections'])throw new \RuntimeException('Guarda un diseño con secciones antes de publicar.',400);$published=Layout::encode(Layout::decode($draft));}
   elseif($action==='unpublish')$published=null;
   else{$old=$db->setQuery('SELECT draft FROM '.$db->quoteName('#__stgbuilder_history').' WHERE article_id='.$id.' AND revision='.$previous)->loadResult();if(!is_string($old))throw new \RuntimeException('Versión no disponible.',404);$draft=Layout::encode(Layout::decode($old));}
   $time=gmdate('Y-m-d H:i:s');$uid=(int)self::user()->id;$p=$published===null?'NULL':$db->quote($published);$next=$v+1;
   $table=$db->quoteName('#__stgbuilder_layouts');$h=$db->quoteName('#__stgbuilder_history');
   if(!$v)$db->setQuery('INSERT INTO '.$table.' (article_id,revision,draft,published,modified,modified_by) VALUES ('.$id.','.$next.','.$db->quote($draft).','.$p.','.$db->quote($time).','.$uid.')')->execute();
   else $db->setQuery('UPDATE '.$table.' SET revision='.$next.',draft='.$db->quote($draft).',published='.$p.',modified='.$db->quote($time).',modified_by='.$uid.' WHERE article_id='.$id.' AND revision='.$v)->execute();
   $db->setQuery('INSERT INTO '.$h.' (article_id,revision,action,draft,published,created,user_id) VALUES ('.$id.','.$next.','.$db->quote($action).','.$db->quote($draft).','.$p.','.$db->quote($time).','.$uid.')')->execute();
   $db->transactionCommit();
  }catch(\Throwable $e){$db->transactionRollback();throw $e;}
 }
}
