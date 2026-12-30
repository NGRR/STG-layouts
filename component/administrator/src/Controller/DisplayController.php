<?php
namespace STG\Component\Stgbuilder\Administrator\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use STG\Component\Stgbuilder\Administrator\Service\Store;
use STG\Component\Stgbuilder\Administrator\Service\Layout;
use Joomla\CMS\Uri\Uri;
use STG\Component\Stgbuilder\Administrator\Service\Theme;
use STG\Component\Stgbuilder\Administrator\Service\ContentSource;
use STG\Component\Stgbuilder\Administrator\Service\TemplateStyle;
use STG\Component\Stgbuilder\Administrator\Service\Migration;
class DisplayController extends BaseController{
 protected $default_view='workspace';
 public function display($cachable=false,$urlparams=[]){Store::manage();$view=$this->input->getCmd('view');$this->input->set('view',in_array($view,['theme','migration'],true)?$view:'workspace');return parent::display(false,$urlparams);}
 public function preview(){
  $app=Factory::getApplication();$response=[];$code=200;
  try{
   Store::manage();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
   $p=$this->input->post;Store::article(($p->getInt('id',0)??0));
   $html=Layout::render($p->get('layout','','raw'),Uri::root(true),true,ContentSource::articles(...));
   $style=TemplateStyle::row(($p->getInt('style_id',0)??0));$theme=Theme::fromParams(TemplateStyle::params($style));
   $response=['html'=>$p->getCmd('preview_mode')==='page'?Theme::preview($theme,$html,Uri::root(true).'/'):'<div class="stg-preview-content" style="'.Layout::esc(Theme::css($theme)).'">'.$html.'</div>'];
  }catch(\Throwable $e){$code=in_array($e->getCode(),[400,403,404,409],true)?(int)$e->getCode():500;$response=['error'=>$code===500?'Vista previa no disponible.':$e->getMessage()];}
  http_response_code($code);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
  echo json_encode($response,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);$app->close();
 }
 public function themePreview(){
  $app=Factory::getApplication();$code=200;
  try{
   TemplateStyle::access();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
   $theme=Theme::normalize($this->input->post->get('theme',[],'array'),true);
   $sample=['version'=>1,'sections'=>[['style'=>'accent','columns'=>[[['type'=>'hero','text'=>'Diseño institucional','body'=>'Vista previa de tipografía, color y composición.'],['type'=>'button','text'=>'Ver información','url'=>'/']]]],['style'=>'soft','columns'=>[[['type'=>'heading','text'=>'Contenidos y recursos'],['type'=>'text','text'=>'Ejemplo de lectura y jerarquía tipográfica.']],[['type'=>'cards','text'=>'Publicaciones','items'=>[['label'=>'Recursos','value'=>'Contenido de demostración.'],['label'=>'Actividades','value'=>'Información institucional.']]]]]]]];
   $response=['html'=>Theme::preview($theme,Layout::render(Layout::encode($sample),Uri::root(true)),Uri::root(true).'/')];
  }catch(\Throwable $e){$code=in_array($e->getCode(),[400,403,404,409],true)?(int)$e->getCode():500;$response=['error'=>$code===500?'Vista previa no disponible.':$e->getMessage()];}
  http_response_code($code);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');echo json_encode($response,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);$app->close();
 }
 public function themeSave(){
  TemplateStyle::access();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
  $p=$this->input->post;$id=($p->getInt('style_id',0)??0);$app=Factory::getApplication();
  try{TemplateStyle::save($id,$p->getString('revision'),$p->get('theme',[],'array'));$app->enqueueMessage('Estilo de plantilla guardado.','message');}
  catch(\Throwable $e){$app->enqueueMessage(in_array($e->getCode(),[400,403,404,409],true)?$e->getMessage():'No se pudo guardar el estilo.','error');}
  $this->setRedirect('index.php?option=com_stgbuilder&view=theme&style_id='.$id);
 }
 public function migrationPreview(){ $this->migration(false); }
 public function migrationStage(){ $this->migration(true); }
 private function migration(bool $stage):void{
  $app=Factory::getApplication();$code=200;
  try{Migration::access();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
   $raw=$this->input->post->get('bundle','','raw');$entries=Migration::entries($raw);$hash=hash('sha256',$raw);$session=$app->getSession();
   if($stage){if(!hash_equals((string)$session->get('stgb_migration_sha',''),$hash))throw new \RuntimeException('Comprueba nuevamente este mismo bundle.',409);$session->set('stgb_migration_sha','');}
   $response=Migration::inspect($entries,$stage);if(!$stage)$session->set('stgb_migration_sha',$hash);
  }catch(\Throwable $e){$code=in_array($e->getCode(),[400,403,404,409],true)?(int)$e->getCode():500;$response=['error'=>$code===500?'Migración no confirmada.':$e->getMessage()];}
  http_response_code($code);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');echo json_encode($response,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);$app->close();
 }
 public function saveDraft(){
  $app=Factory::getApplication();$code=200;
  try{
   Store::manage();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
   $p=$this->input->post;$id=($p->getInt('id',0)??0);$expected=($p->getInt('revision',-1)??-1);Store::change($id,$expected,'save',$p->get('layout','','raw'));
   $response=['revision'=>$expected+1];
  }catch(\Throwable $e){$code=in_array($e->getCode(),[400,403,404,409],true)?(int)$e->getCode():500;$response=['error'=>$code===500?'No se confirmó el guardado.':$e->getMessage()];}
  http_response_code($code);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');echo json_encode($response,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);$app->close();
 }
 public function change(){
  Store::manage();if($this->input->getMethod()!=='POST'||!Session::checkToken('post'))throw new \RuntimeException('Token inválido.',403);
  $p=$this->input->post;$id=($p->getInt('id',0)??0);$action=$p->getCmd('operation','');$app=Factory::getApplication();
  try{Store::change($id,($p->getInt('revision',-1)??-1),$action,$p->get('layout','','raw'),($p->getInt('previous',0)??0));$app->enqueueMessage('Operación registrada.','message');}
  catch(\Throwable $e){$ref=bin2hex(random_bytes(6));if(in_array($e->getCode(),[400,403,404,409],true))$msg=$e->getMessage();else{$msg='Operación no confirmada. Código: '.$ref;error_log('STG Builder '.$ref.' '.get_class($e).' '.basename($e->getFile()).':'.$e->getLine());}$app->enqueueMessage($msg,'error');}
  $this->setRedirect('index.php?option=com_stgbuilder&id='.$id);
 }
}
