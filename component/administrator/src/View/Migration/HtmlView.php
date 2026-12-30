<?php
namespace STG\Component\Stgbuilder\Administrator\View\Migration;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use STG\Component\Stgbuilder\Administrator\Service\Migration;
class HtmlView extends BaseHtmlView{
 public function display($tpl=null){
  Migration::access();$app=Factory::getApplication();$base=Uri::root();$wa=$app->getDocument()->getWebAssetManager();
  $wa->registerAndUseStyle('com_stgbuilder.workspace',$base.'media/com_stgbuilder/css/workspace.css',['version'=>'auto']);
  $wa->registerAndUseScript('com_stgbuilder.studio',$base.'media/com_stgbuilder/js/studio.js',['version'=>'auto'],['defer'=>true]);
  $wa->registerAndUseScript('com_stgbuilder.migration',$base.'media/com_stgbuilder/js/migration.js',['version'=>'auto'],['defer'=>true]);
  $app->setHeader('Cache-Control','no-store',true);parent::display($tpl);
 }
}
