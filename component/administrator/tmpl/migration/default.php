<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
?>
<div class="stgb-admin stgb-studio" data-stgb-studio>
<header class="stgb-studio-top"><a class="stgb-brandmark" href="index.php?option=com_stgbuilder">STG<span>studio</span></a><nav class="stgb-area-nav"><a href="index.php?option=com_stgbuilder">Páginas</a><a href="index.php?option=com_stgbuilder&amp;view=theme">Plantilla</a><a aria-current="page" href="index.php?option=com_stgbuilder&amp;view=migration">Migración</a></nav><div class="stgb-studio-end"><a class="stgb-exit" href="index.php">Salir al administrador</a></div></header>
<div class="stgb-catalog">
 <div class="stgb-catalog-heading"><div><h1>Migración de composiciones</h1><p>Comprueba el bundle convertido y prepara diseños nuevos como borradores. No modifica artículos ni publica ninguna composición.</p></div></div>
 <form id="stgb-migration-form" method="post" action="index.php?option=com_stgbuilder&amp;task=display.migrationPreview"><?= HTMLHelper::_('form.token') ?>
 <label class="stgb-field">Bundle STG privado (JSON, máximo 8 MB)<input id="stgb-migration-file" type="file" accept=".json,application/json"></label>
 <div class="stgb-actions"><button class="stgb-primary" type="submit" id="stgb-migration-check">Comprobar correspondencias</button><button type="button" class="stgb-control" id="stgb-migration-stage" disabled>Preparar sólo borradores nuevos</button><span id="stgb-migration-status" role="status"></span></div></form>
 <div id="stgb-migration-results"></div>
 <p class="stgb-muted">El ID, alias y categoría del artículo deben coincidir con el respaldo. Si ya tiene un diseño STG, se omite. Las advertencias requieren revisión de la página antes de publicar.</p>
</div></div>
