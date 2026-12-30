<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use STG\Component\Stgbuilder\Administrator\Service\Layout;
$e=Layout::esc(...);
?>
<div class="stgb-admin stgb-studio" data-stgb-studio>
<header class="stgb-studio-top"><a class="stgb-brandmark" href="index.php?option=com_stgbuilder">STG<span>studio</span></a>
<nav class="stgb-area-nav"><a aria-current="page" href="index.php?option=com_stgbuilder">Páginas</a><?php if($this->canTheme): ?><a href="index.php?option=com_stgbuilder&amp;view=theme">Plantilla</a><?php endif ?><?php if($this->canMigrate): ?><a href="index.php?option=com_stgbuilder&amp;view=migration">Migración</a><?php endif ?><a href="index.php?option=com_menus&amp;view=menus">Menús</a><a href="index.php?option=com_modules&amp;view=modules">Módulos</a></nav><div class="stgb-studio-end"><a class="stgb-exit" href="index.php">Salir al administrador</a></div></header>
<?php if(!$this->article): ?>
<div class="stgb-catalog"><div class="stgb-catalog-heading"><div><h1>Páginas y composiciones</h1><p>Selecciona un artículo Joomla para diseñar su composición.</p></div><a class="stgb-primary" href="index.php?option=com_content&amp;view=articles">Administrar artículos ↗</a></div><form class="stgb-search" method="get"><input type="hidden" name="option" value="com_stgbuilder"><label>Buscar por título o ID <input name="q" value="<?= $e($this->q) ?>"></label><button class="btn btn-primary">Buscar</button></form>
<table class="table"><thead><tr><th>Artículo</th><th>Categoría</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach($this->catalog as $a): ?><tr><td><?= $e($a['title']) ?> <small>#<?= (int)$a['id'] ?></small></td><td><?= $e($a['category']) ?></td><td><?= [0=>'No publicado',1=>'Publicado',2=>'Archivado'][(int)$a['state']] ?></td><td><a href="index.php?option=com_stgbuilder&amp;id=<?= (int)$a['id'] ?>">Editar composición</a></td></tr><?php endforeach; ?>
</tbody></table><p>Hasta 200 resultados recientes antes del filtro de permisos. Busca por título o identificador.</p></div>
<?php else: $id=(int)$this->article['id'];$v=(int)$this->row['revision']; ?>
<form id="stgb-save" class="stgb-studio-form" method="post" action="index.php?option=com_stgbuilder&amp;task=display.change">
<input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v ?>"><input type="hidden" name="operation" value="save"><?= HTMLHelper::_('form.token') ?>
<textarea hidden id="stgb-categories"><?= $e(json_encode($this->categories,JSON_INVALID_UTF8_SUBSTITUTE)) ?></textarea>
<textarea hidden name="layout" id="stgb-layout"><?= $e($this->row['draft']) ?></textarea>
<div class="stgb-studio-toolbar"><div class="stgb-document-title"><strong><?= $e($this->article['title']) ?></strong><span class="stgb-subtitle">Artículo #<?= $id ?> · Revisión <?= $v ?> · <?= $this->row['published']!==null?'Publicado':'Sin diseño publicado' ?></span></div>
<a class="stgb-control" href="index.php?option=com_content&amp;task=article.edit&amp;id=<?= $id ?>">Contenido Joomla ↗</a>
<span class="stgb-toolbar-spacer"></span><span id="stgb-status" role="status" aria-live="polite"></span>
<button type="submit" class="stgb-primary" id="stgb-submit">Guardar borrador</button>
<?php if($this->canPublish): ?><button class="stgb-primary stgb-publish-quick" type="submit" form="stgb-publish-form" name="operation" value="publish" <?= $v?'':'disabled' ?>>Publicar guardado</button><?php endif ?>
</div>
<div class="stgb-actions">
 <button type="button" class="stgb-control" data-pane="tree" aria-pressed="true" title="Mostrar u ocultar estructura">Estructura</button>
 <button type="button" class="stgb-control" data-pane="inspector" aria-pressed="true" title="Mostrar u ocultar inspector">Propiedades</button>
 <button type="button" class="btn btn-outline-secondary" id="stgb-add">+ Sección</button>
 <button type="button" class="btn btn-outline-secondary" id="stgb-example">Biblioteca de diseños</button>
 <button type="button" class="btn btn-outline-secondary" id="stgb-undo">Deshacer</button>
 <button type="button" class="btn btn-outline-secondary" id="stgb-redo">Rehacer</button>
 <button type="button" class="btn btn-outline-secondary" id="stgb-export">Exportar JSON</button>
 <label class="btn btn-outline-secondary" for="stgb-import">Importar JSON</label><input id="stgb-import" type="file" accept=".json,application/json" class="visually-hidden">
 <span class="stgb-toolbar-spacer"></span>
 <label class="stgb-style-select">Estilo <select name="style_id" id="stgb-preview-style"><?php if(!$this->styles): ?><option value="0">Base</option><?php endif ?><?php foreach($this->styles as $s): ?><option value="<?= (int)$s['id'] ?>"><?= $e($s['title']) ?></option><?php endforeach ?></select></label>
 <label class="stgb-style-select">Vista <select name="preview_mode" id="stgb-preview-mode"><option value="page">Página</option><option value="content">Solo contenido</option></select></label>
</div>
<div class="stgb-work">
 <aside class="stgb-sidebar"><div class="stgb-pane-title">Estructura</div><div id="stgb-sections"></div></aside>
 <main class="stgb-canvas">
  <div class="stgb-canvas-bar"><span>Lienzo de diseño</span><div class="stgb-devices" role="group" aria-label="Ancho de vista previa">
  <button type="button" data-width="fit" aria-pressed="true">Ajustar</button><button type="button" data-width="1440" aria-pressed="false">1440</button><button type="button" data-width="768" aria-pressed="false">768</button><button type="button" data-width="390" aria-pressed="false">390</button></div></div>
  <div class="stgb-frame-wrap"><iframe id="stgb-preview" sandbox="allow-same-origin" title="Vista previa del diseño" data-css="<?= $e(Uri::root().'media/com_stgbuilder/css/render.css') ?>" data-site-css="<?= $e(Uri::root().'templates/stginstitucional/css/site.css') ?>"></iframe></div>
  <div id="stgb-preview-status" class="stgb-preview-status" role="status"></div>
 </main>
 <aside class="stgb-inspector"><div class="stgb-pane-title">Propiedades</div><div id="stgb-inspector"></div></aside>
</div>
</form>
<details class="stgb-history"><summary>Revisiones y publicación</summary><div class="stgb-history-content">
<?php if($this->canPublish): ?><form id="stgb-publish-form" method="post" action="index.php?option=com_stgbuilder&amp;task=display.change" class="stgb-publish"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v ?>"><?= HTMLHelper::_('form.token') ?><button class="btn btn-success" name="operation" value="publish" <?= $v?'':'disabled' ?>>Publicar borrador guardado</button> <button class="btn btn-outline-secondary" name="operation" value="unpublish" <?= $this->row['published']!==null?'':'disabled' ?>>Retirar composición</button></form><?php endif; ?>
<h3>Historial</h3><table class="table"><thead><tr><th>Revisión</th><th>Operación</th><th>Fecha UTC</th><th>Usuario ID</th><th></th></tr></thead><tbody><?php foreach($this->history as $r): ?><tr><td><?= (int)$r['revision'] ?></td><td><?= $e(['save'=>'Borrador','publish'=>'Publicación','restore'=>'Restauración','unpublish'=>'Retiro'][$r['action']]??$r['action']) ?></td><td><?= $e($r['created']) ?></td><td><?= (int)$r['user_id'] ?></td><td><form method="post" action="index.php?option=com_stgbuilder&amp;task=display.change"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v ?>"><input type="hidden" name="previous" value="<?= (int)$r['revision'] ?>"><?= HTMLHelper::_('form.token') ?><button class="btn btn-outline-secondary btn-sm" name="operation" value="restore">Recuperar como borrador</button></form></td></tr><?php endforeach; ?></tbody></table></div></details>
<?php endif; ?>
</div>
