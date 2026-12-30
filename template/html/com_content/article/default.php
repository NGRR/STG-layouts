<?php
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use STG\Component\Stgbuilder\Administrator\Service\Layout;
use STG\Component\Stgbuilder\Administrator\Service\ContentSource;
use STG\Component\Stgbuilder\Administrator\Service\ModuleBridge;
$html=null;
try{
 $a=$this->item;
 // Core article controller/model has resolved category, view level and publication eligibility.
 // Do not substitute for restricted, unpublished, or nonstandard views.
 if((int)$a->state===1 && $a->params->get('access-view',false) && (int)$a->id>0){
  $db=Factory::getContainer()->get(DatabaseInterface::class);
  $json=$db->setQuery('SELECT published FROM '.$db->quoteName('#__stgbuilder_layouts').' WHERE article_id='.(int)$a->id)->loadResult();
  if(is_string($json)&&$json!==''){
   require_once JPATH_ADMINISTRATOR.'/components/com_stgbuilder/src/Service/Layout.php';
   require_once JPATH_ADMINISTRATOR.'/components/com_stgbuilder/src/Service/ContentSource.php';
   require_once JPATH_ADMINISTRATOR.'/components/com_stgbuilder/src/Service/ModuleBridge.php';
   $html=Layout::render($json,Uri::root(true),false,ContentSource::articles(...),ModuleBridge::render(...));
  }
 }
}catch(\Throwable $e){error_log('STG template: composition unavailable '.get_class($e));}
if($html===null){require JPATH_ROOT.'/components/com_content/tmpl/article/default.php';return;}
?>
<article class="stg-article">
<?php if($this->item->params->get('show_title')): ?><h1><?= htmlspecialchars($this->item->title,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></h1><?php endif; ?>
<?= $html ?>
</article>
