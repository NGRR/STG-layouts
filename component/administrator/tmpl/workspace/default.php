<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use STG\Component\Stgbuilder\Administrator\Service\Layout;
$e=Layout::esc(...);
?>
<div class="stgb-admin">
<header class="stgb-top"><div><h1>STG Builder</h1><p>Composición de páginas institucionales</p></div><a href="index.php?option=com_content&amp;view=articles">Artículos Joomla</a></header>
<?php if(!$this->article): ?>
<form class="stgb-search" method="get"><input type="hidden" name="option" value="com_stgbuilder"><label>Buscar por título o ID <input name="q" value="<?= $e($this->q) ?>"></label><button class="btn btn-primary">Buscar</button></form>
<table class="table"><thead><tr><th>Artículo</th><th>Categoría</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach($this->catalog as $a): ?><tr><td><?= $e($a['title']) ?> <small>#<?= (int)$a['id'] ?></small></td><td><?= $e($a['category']) ?></td><td><?= [0=>'No publicado',1=>'Publicado',2=>'Archivado'][(int)$a['state']] ?></td><td><a href="index.php?option=com_stgbuilder&amp;id=<?= (int)$a['id'] ?>">Editar composición</a></td></tr><?php endforeach; ?>
</tbody></table><p>Hasta 200 resultados recientes antes del filtro de permisos. Busca por título o identificador.</p>
<?php else: $id=(int)$this->article['id'];$v=(int)$this->row['revision']; ?>
<a href="index.php?option=com_stgbuilder">Volver a artículos</a>
<h2><?= $e($this->article['title']) ?> <small>#<?= $id ?></small></h2>
<p>Revisión <?= $v ?> · <?= $this->row['published']!==null?'Composición publicada':'Sin composición publicada' ?>. Publicar el diseño no modifica el estado del artículo Joomla.</p>
<form id="stgb-save" method="post" action="index.php?option=com_stgbuilder&amp;task=display.change">
<input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v ?>"><input type="hidden" name="operation" value="save"><?= HTMLHelper::_('form.token') ?>
<textarea hidden name="layout" id="stgb-layout"><?= $e($this->row['draft']) ?></textarea>
<div class="stgb-actions"><button type="button" class="btn btn-secondary" id="stgb-add">Añadir sección</button><button type="button" class="btn btn-secondary" id="stgb-export">Exportar JSON</button><label class="btn btn-secondary">Importar JSON <input id="stgb-import" type="file" accept=".json,application/json" hidden></label><button type="submit" class="btn btn-primary" id="stgb-submit">Guardar borrador</button><span id="stgb-status" role="status"></span></div>
<div class="stgb-work"><div><h3>Composición</h3><div id="stgb-sections"></div></div><div><h3>Vista previa local</h3><div id="stgb-preview"></div></div></div>
</form>
<?php if($this->canPublish): ?><form method="post" action="index.php?option=com_stgbuilder&amp;task=display.change" class="stgb-publish"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v ?>"><?= HTMLHelper::_('form.token') ?><button class="btn btn-success" name="operation" value="publish" <?= $v?'':'disabled' ?>>Publicar borrador guardado</button> <button class="btn btn-outline-secondary" name="operation" value="unpublish" <?= $this->row['published']!==null?'':'disabled' ?>>Retirar composición</button></form><?php endif; ?>
<h3>Historial</h3><table class="table"><thead><tr><th>Revisión</th><th>Operación</th><th>Fecha UTC</th><th>Usuario ID</th><th></th></tr></thead><tbody><?php foreach($this->history as $r): ?><tr><td><?= (int)$r['revision'] ?></td><td><?= $e(['save'=>'Borrador','publish'=>'Publicación','restore'=>'Restauración','unpublish'=>'Retiro'][$r['action']]??$r['action']) ?></td><td><?= $e($r['created']) ?></td><td><?= (int)$r['user_id'] ?></td><td><form method="post" action="index.php?option=com_stgbuilder&amp;task=display.change"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $v ?>"><input type="hidden" name="previous" value="<?= (int)$r['revision'] ?>"><?= HTMLHelper::_('form.token') ?><button class="btn btn-outline-secondary btn-sm" name="operation" value="restore">Recuperar como borrador</button></form></td></tr><?php endforeach; ?></tbody></table>
<?php endif; ?>
</div>
