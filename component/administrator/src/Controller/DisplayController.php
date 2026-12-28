<?php
namespace STG\Component\Stgbuilder\Administrator\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use STG\Component\Stgbuilder\Administrator\Service\Store;
class DisplayController extends BaseController{
 protected $default_view='workspace';
 public function display($cachable=false,$urlparams=[]){Store::manage();$this->input->set('view','workspace');return parent::display(false,$urlparams);}
 public function change(){
  Store::manage();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
  $p=$this->input->post;$id=$p->getInt('id',0);$action=$p->getCmd('operation','');$app=Factory::getApplication();
  try{Store::change($id,$p->getInt('revision',-1),$action,$p->get('layout','','raw'),$p->getInt('previous',0));$app->enqueueMessage('Operación registrada.','message');}
  catch(\Throwable $e){$ref=bin2hex(random_bytes(6));if(in_array($e->getCode(),[400,403,404,409],true))$msg=$e->getMessage();else{$msg='Operación no confirmada. Código: '.$ref;error_log('STG Builder '.$ref.' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine());}$app->enqueueMessage($msg,'error');}
  $this->setRedirect('index.php?option=com_stgbuilder&id='.$id);
 }
}
