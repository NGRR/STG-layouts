<?php
namespace STG\Component\Stgbuilder\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
/** Reuse only currently eligible Joomla modules, never dispatch legacy extension modules. */
final class ModuleBridge {
 private const CORE=['mod_menu','mod_breadcrumbs','mod_articles','mod_articles_latest','mod_articles_category','mod_articles_news','mod_articles_popular','mod_finder','mod_tags_popular','mod_tags_similar'];
 public static function render(int $id,string $root):string {
  if($id<1||!Factory::getApplication()->isClient('site'))return '';
  foreach(ModuleHelper::getModuleList() as $m){
   if((int)($m->id??0)!==$id)continue;
   $type=$m->module??'';
   if($type==='mod_custom'){require_once __DIR__.'/RichText.php';return RichText::render((string)($m->content??''),$root,'stgr-module-'.$id);}
   if(!in_array($type,self::CORE,true))return '';
   return ModuleHelper::renderModule($m,['style'=>'none']);
  }return '';
 }
}
