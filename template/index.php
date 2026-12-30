<?php
defined('_JEXEC') or die;
use Joomla\CMS\Uri\Uri;
use STG\Component\Stgbuilder\Administrator\Service\Theme;
$service=JPATH_ADMINISTRATOR.'/components/com_stgbuilder/src/Service/';
$hasTheme=is_file($service.'Layout.php')&&is_file($service.'Theme.php');
if($hasTheme){require_once $service.'Layout.php';require_once $service.'Theme.php';}
$theme=$hasTheme?Theme::fromParams($this->params->toArray()):[];

$this->getWebAssetManager()->registerAndUseStyle('template.stginstitucional',preg_replace('~/index\.php/?$~','/',Uri::root()).'templates/stginstitucional/css/site.css',['version'=>'auto']);
$base=Uri::root();
$this->getWebAssetManager()->registerAndUseStyle('com_stgbuilder.render',$base.'media/com_stgbuilder/css/render.css',['version'=>'auto']);
$this->getWebAssetManager()->registerAndUseScript('com_stgbuilder.runtime',$base.'media/com_stgbuilder/js/runtime.js',['version'=>'auto'],['defer'=>true]);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($this->language,ENT_QUOTES,'UTF-8') ?>" dir="<?= htmlspecialchars($this->direction,ENT_QUOTES,'UTF-8') ?>">
<head><meta name="viewport" content="width=device-width, initial-scale=1"><jdoc:include type="metas"/><jdoc:include type="styles"/><jdoc:include type="scripts"/></head>
<body class="<?= htmlspecialchars(($hasTheme?Theme::classes($theme):''),ENT_QUOTES,'UTF-8') ?>" style="<?= htmlspecialchars(($hasTheme?Theme::css($theme):''),ENT_QUOTES,'UTF-8') ?>">
<a class="stg-skip" href="#stg-main">Saltar al contenido</a>
<header class="stg-header"><div class="stg-shell">
<?= $hasTheme?Theme::brand($theme,Uri::root()):'<a class="stg-brand" href="'.htmlspecialchars(Uri::root(),ENT_QUOTES,'UTF-8').'">STG</a>' ?>
<jdoc:include type="modules" name="top" style="none"/>
<nav class="stg-nav" aria-label="Navegación principal"><jdoc:include type="modules" name="menu" style="none"/></nav>
</div></header>
<main class="stg-shell stg-main" id="stg-main"><jdoc:include type="modules" name="breadcrumbs" style="none"/><jdoc:include type="message"/><jdoc:include type="modules" name="above-content" style="none"/><jdoc:include type="component"/><jdoc:include type="modules" name="below-content" style="none"/></main>
<footer class="stg-footer"><div class="stg-shell"><jdoc:include type="modules" name="footer" style="none"/><?= $hasTheme?Theme::footer($theme):'' ?></div></footer>
</body></html>
