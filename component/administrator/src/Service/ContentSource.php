<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Access\Access;
use Joomla\Database\DatabaseInterface;
/** Deliberately public-only category collection; never loads unpublished or restricted records. */
final class ContentSource {
 private static function db(){return Factory::getContainer()->get(DatabaseInterface::class);}
 public static function categories():array{
  $db=self::db();return $db->setQuery('SELECT c.id,c.title FROM '.$db->quoteName('#__categories')." c WHERE c.extension='com_content' AND c.published=1 AND c.access=1 ORDER BY c.title",0,500)->loadAssocList();
 }
 public static function articles(array $source):array{
  if((int)($source['category']??0)<1||!in_array(1,array_map('intval',Access::getAuthorisedViewLevels(0)),true))return [];$db=self::db();$cat=(int)$source['category'];$max=max(1,min(24,(int)$source['limit']));
  $sort=['recent'=>'a.publish_up DESC,a.id DESC','oldest'=>'a.publish_up ASC,a.id ASC','title'=>'a.title ASC,a.id ASC'][$source['order']]??'a.id DESC';$now=$db->quote(gmdate('Y-m-d H:i:s'));
  $content=$db->quoteName('#__content');$categories=$db->quoteName('#__categories');
  $app=Factory::getApplication();$lang=$db->quote($app->getLanguage()->getTag());
  $language=$app->isClient('site')?" AND a.language IN ('*',".$lang.") AND c.language IN ('*',".$lang.")":'';
  $sql="SELECT a.id,a.title,a.metadesc,a.images FROM $content a JOIN $categories c ON c.id=a.catid WHERE a.catid=$cat AND a.state=1 AND a.access=1 AND c.access=1 AND c.published=1 AND c.extension='com_content' AND (a.publish_up IS NULL OR a.publish_up<=$now) AND (a.publish_down IS NULL OR a.publish_down>$now) AND NOT EXISTS(SELECT 1 FROM $categories p WHERE p.lft<c.lft AND p.rgt>c.rgt AND p.extension='com_content' AND (p.published<>1 OR p.access<>1))".$language.' ORDER BY '.$sort;
  $rows=$db->setQuery($sql,0,$max)->loadAssocList();$out=[];
  foreach($rows as $r){
   $title=mb_substr((string)$r['title'],0,500);$text=html_entity_decode(strip_tags((string)$r['metadesc']),ENT_QUOTES|ENT_HTML5,'UTF-8');$text=trim(preg_replace('/\s+/u',' ',$text)??'');$text=mb_substr($text,0,220);
   $item=['label'=>$title,'value'=>$text,'link'=>'index.php?option=com_content&view=article&id='.(int)$r['id']];
   $images=json_decode($r['images']??'{}',true);if(is_array($images)&&!empty($images['image_intro'])){try{$item['image']=Layout::url($images['image_intro'],true);$item['alt']=mb_substr((string)($images['image_intro_alt']??''),0,500);}catch(\RuntimeException $e){}}
   $out[]=$item;
  }return $out;
 }
}
