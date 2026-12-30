<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use STG\Component\Stgbuilder\Administrator\Service\Layout;
use STG\Component\Stgbuilder\Administrator\Service\Theme;
$e=Layout::esc(...);$id=(int)($this->row['id']??0);$v=$this->values;
$groups=[
 'Identidad'=>['brand'=>'Nombre institucional','logo'=>'Logo local (images/...)','footer_note'=>'Texto del pie'],
 'Paleta'=>['accent'=>'Principal','on_accent'=>'Texto sobre principal','secondary'=>'Secundario','on_secondary'=>'Texto sobre secundario','ink'=>'Texto','paper'=>'Fondo','soft'=>'Fondo suave'],
 'Tipografía y espacio'=>['font'=>'Texto','heading_font'=>'Títulos','base_size'=>'Tamaño de texto','width'=>'Ancho máximo','radius'=>'Redondeo','section_gap'=>'Separación de secciones'],
 'Cabecera y navegación'=>['header'=>'Fondo','header_text'=>'Texto','header_layout'=>'Composición','nav'=>'Alineación del menú','sticky'=>'Cabecera fija'],
 'Pie de página'=>['footer'=>'Fondo','footer_text'=>'Texto']
];
?>
<div class="stgb-admin stgb-studio stgb-theme-studio" data-stgb-studio>
<header class="stgb-studio-top">
 <a class="stgb-brandmark" href="index.php?option=com_stgbuilder">STG<span>studio</span></a>
 <nav class="stgb-area-nav"><a href="index.php?option=com_stgbuilder">Páginas</a><a aria-current="page" href="index.php?option=com_stgbuilder&amp;view=theme">Plantilla</a><?php if(\Joomla\CMS\Factory::getApplication()->getIdentity()->authorise('core.admin','com_stgbuilder')): ?><a href="index.php?option=com_stgbuilder&amp;view=migration">Migración</a><?php endif ?><a href="index.php?option=com_menus&amp;view=menus">Menús</a><a href="index.php?option=com_modules&amp;view=modules">Módulos</a></nav>
 <div class="stgb-studio-end"><a class="stgb-exit" href="index.php?option=com_templates&amp;view=styles&amp;client_id=0">Estilos Joomla ↗</a><a class="stgb-exit" href="index.php">Salir al administrador</a></div>
</header>
<?php if(!$id): ?><div class="stgb-empty"><h1>Plantilla no instalada</h1><p>Instala el paquete STG y crea un estilo de stginstitucional desde Joomla.</p></div>
<?php else: ?>
<form method="post" action="index.php?option=com_stgbuilder&amp;task=display.themeSave" id="stgb-theme-form" class="stgb-studio-form">
 <input type="hidden" name="style_id" value="<?= $id ?>"><input type="hidden" name="revision" value="<?= $e(hash('sha256',(string)$this->row['params'])) ?>"><?= HTMLHelper::_('form.token') ?>
 <div class="stgb-studio-toolbar"><div><strong>Diseño global</strong><span class="stgb-subtitle"><?= $e($this->row['title']) ?> · <?= $this->row['home']==='1'?'Predeterminado':'Asignaciones de Joomla' ?></span></div>
 <label class="stgb-style-select">Estilo <select id="stgb-style-switch"><?php foreach($this->styles as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id']===$id?'selected':'' ?>><?= $e($s['title']) ?> #<?= (int)$s['id'] ?></option><?php endforeach ?></select></label>
 <span class="stgb-toolbar-spacer"></span><span id="stgb-theme-status" role="status">Sin cambios</span><button class="stgb-primary" type="submit">Guardar estilo</button></div>
 <div class="stgb-theme-work"><aside class="stgb-theme-controls">
 <?php foreach($groups as $group=>$fields): ?><details open class="stgb-setting-group"><summary><?= $e($group) ?></summary>
 <?php foreach($fields as $k=>$title): ?><label class="stgb-field <?= in_array($k,Theme::COLORS,true)?'stgb-color-field':'' ?>"><span><?= $e($title) ?></span>
 <?php if(isset(Theme::CHOICES[$k])): ?><select name="theme[<?= $e($k) ?>]"><?php foreach(Theme::CHOICES[$k] as $value=>$label): ?><option value="<?= $e((string)$value) ?>" <?= (string)$value===$v[$k]?'selected':'' ?>><?= $e($label) ?></option><?php endforeach ?></select>
 <?php elseif(in_array($k,Theme::COLORS,true)): ?><input type="color" name="theme[<?= $e($k) ?>]" value="<?= $e($v[$k]) ?>"><output><?= $e($v[$k]) ?></output>
 <?php else: ?><input type="text" maxlength="1000" name="theme[<?= $e($k) ?>]" value="<?= $e($v[$k]) ?>"><?php endif ?></label><?php endforeach ?>
 </details><?php endforeach ?>
 <p class="stgb-muted">Este estilo modifica sus páginas asignadas al guardar. Las asignaciones, menús y módulos siguen bajo control de Joomla.</p>
 </aside><section class="stgb-canvas"><div class="stgb-canvas-bar"><span>Plantilla · contenido de muestra</span><div class="stgb-devices" role="group" aria-label="Ancho de vista previa"><button type="button" data-width="fit" aria-pressed="true">Ajustar</button><button type="button" data-width="1440" aria-pressed="false">1440</button><button type="button" data-width="768" aria-pressed="false">768</button><button type="button" data-width="390" aria-pressed="false">390</button></div></div><div class="stgb-frame-wrap"><iframe id="stgb-theme-preview" title="Vista previa de plantilla" sandbox="allow-same-origin" data-css="<?= $e(Uri::root().'media/com_stgbuilder/css/render.css') ?>" data-site-css="<?= $e(Uri::root().'templates/stginstitucional/css/site.css') ?>"></iframe></div><div class="stgb-preview-status" id="stgb-theme-preview-status" role="status"></div></section></div>
</form>
<?php endif ?>
</div>
