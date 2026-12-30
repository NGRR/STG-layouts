<?php
defined('_JEXEC') or die;
use Joomla\CMS\Uri\Uri;
$this->getWebAssetManager()->registerAndUseStyle('template.stginstitucional',preg_replace('~/index\.php/?$~','/',Uri::root()).'templates/stginstitucional/css/site.css',['version'=>'auto']);
$base=Uri::root();
$this->getWebAssetManager()->registerAndUseStyle('com_stgbuilder.render',$base.'media/com_stgbuilder/css/render.css',['version'=>'auto']);
$this->getWebAssetManager()->registerAndUseScript('com_stgbuilder.runtime',$base.'media/com_stgbuilder/js/runtime.js',['version'=>'auto'],['defer'=>true]);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($this->language,ENT_QUOTES,'UTF-8') ?>" dir="<?= htmlspecialchars($this->direction,ENT_QUOTES,'UTF-8') ?>">
<head><meta name="viewport" content="width=device-width, initial-scale=1"><jdoc:include type="metas"/><jdoc:include type="styles"/><jdoc:include type="scripts"/></head>
<body>
<a class="stg-skip" href="#stg-main">Saltar al contenido</a>
<header class="stg-header"><div class="stg-shell">
<a class="stg-brand" href="<?= htmlspecialchars(Uri::root(),ENT_QUOTES,'UTF-8') ?>">Secretaría Técnica de Igualdad de Género y No Discriminación</a>
<jdoc:include type="modules" name="top" style="none"/>
<nav class="stg-nav" aria-label="Navegación principal"><jdoc:include type="modules" name="menu" style="none"/></nav>
</div></header>
<main class="stg-shell stg-main" id="stg-main"><jdoc:include type="modules" name="breadcrumbs" style="none"/><jdoc:include type="message"/><jdoc:include type="modules" name="above-content" style="none"/><jdoc:include type="component"/><jdoc:include type="modules" name="below-content" style="none"/></main>
<footer class="stg-footer"><div class="stg-shell"><jdoc:include type="modules" name="footer" style="none"/></div></footer>
</body></html>
