<?php
namespace STG\Component\Stgbuilder\Administrator\View\Theme;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use STG\Component\Stgbuilder\Administrator\Service\TemplateStyle;
use STG\Component\Stgbuilder\Administrator\Service\Theme;
class HtmlView extends BaseHtmlView{
 public $styles=[],$row=[],$values=[];
 public function display($tpl=null){
  TemplateStyle::access();$app=Factory::getApplication();$this->styles=TemplateStyle::list();
  $this->row=TemplateStyle::row(($app->input->getInt('style_id',0)??0));$this->values=Theme::fromParams(TemplateStyle::params($this->row));
  $base=Uri::root();$wa=$app->getDocument()->getWebAssetManager();
  $wa->registerAndUseStyle('com_stgbuilder.workspace',$base.'media/com_stgbuilder/css/workspace.css',['version'=>'auto']);
  $wa->registerAndUseScript('com_stgbuilder.studio',$base.'media/com_stgbuilder/js/studio.js',['version'=>'auto'],['defer'=>true]);
  $wa->registerAndUseScript('com_stgbuilder.theme',$base.'media/com_stgbuilder/js/theme.js',['version'=>'auto'],['defer'=>true]);
  $app->setHeader('Cache-Control','no-store',true);parent::display($tpl);
 }
}
