<?php
namespace STG\Component\Stgbuilder\Administrator\View\Workspace;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use STG\Component\Stgbuilder\Administrator\Service\Store;
use STG\Component\Stgbuilder\Administrator\Service\TemplateStyle;
use STG\Component\Stgbuilder\Administrator\Service\ContentSource;
class HtmlView extends BaseHtmlView{
 public $canMigrate=false,$categories=[],$styles=[],$canTheme=false,$article=null,$row=[],$history=[],$catalog=[],$q='',$canPublish=false;
 public function display($tpl=null){
  Store::manage();$this->canMigrate=Store::user()->authorise('core.admin','com_stgbuilder');$this->canTheme=TemplateStyle::canEdit();$this->styles=TemplateStyle::list();$app=Factory::getApplication();$id=($app->input->getInt('id',0)??0);$this->q=$app->input->getString('q','');
  if($id){$this->categories=ContentSource::categories();$this->article=Store::article($id);$this->row=Store::row($id);$this->history=Store::history($id);$u=Store::user();$this->canPublish=$u->authorise('core.edit.state','com_stgbuilder')&&$u->authorise('core.edit.state','com_content.article.'.$id);}
  else $this->catalog=Store::catalog($this->q);
  $base=preg_replace('~/administrator(?:/index\.php)?$~','',rtrim(\Joomla\CMS\Uri\Uri::base(),'/')).'/';
  $wa=$app->getDocument()->getWebAssetManager();$wa->registerAndUseStyle('com_stgbuilder.workspace',$base.'media/com_stgbuilder/css/workspace.css',['version'=>'auto']);$wa->registerAndUseScript('com_stgbuilder.studio',$base.'media/com_stgbuilder/js/studio.js',['version'=>'auto'],['defer'=>true]);$wa->registerAndUseScript('com_stgbuilder.runtime',$base.'media/com_stgbuilder/js/runtime.js',['version'=>'auto'],['defer'=>true]);$wa->registerAndUseScript('com_stgbuilder.workspace',$base.'media/com_stgbuilder/js/workspace.js',['version'=>'auto'],['defer'=>true]);
  $app->setHeader('Cache-Control','no-store',true);parent::display($tpl);
 }
}
