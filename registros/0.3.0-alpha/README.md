# STG Layouts 0.3.0-alpha — incremento de laboratorio

Base: 0.2.0-beta, commit 3b10141. Entorno objetivo: Joomla 5.4, PHP 8.3, MariaDB 10.11, DDEV. Sin código, estilos ni librerías de terceros procedentes de la plantilla anterior. Sin datos institucionales privados.

## Cambios
- Superficie de edición con árbol jerárquico, lienzo y propiedades contextuales.
- Arrastre de elementos entre columnas; alternativa de teclado mediante selector de destino y controles subir/bajar; duplicación, eliminación, undo/redo.
- Vista previa POST autenticada, sin persistencia, con ACL de artículo y CSRF; usa el mismo renderizador PHP, CSS y runtime de frontend. Iframe sin ejecución de scripts; enlaces deshabilitados y selección contextual.
- Anchos de contenido 390/768/1440 px y ajuste al espacio disponible, útiles para probar composición (no reproducen cabecera, menús ni chrome de Joomla).
- Propiedades declarativas de sección: fondo, espaciado, separación, apilamiento y ancho estrecho.
- Cuatro nuevos elementos: botón, espaciador, pestañas y diapositivas de texto con navegación. Sin autoplay ni animaciones de slideshow aún.
- Se mantienen las tablas y esquemas de publicación/revisión del prototipo. Las nuevas propiedades son opcionales: 0.3 acepta documentos 0.2; volver a 0.2 exige restaurar respaldo previo si se han guardado propiedades nuevas.
- El paquete sigue siendo un incremento alpha experimental, no un reemplazo completo ni una certificación de seguridad.

## Validación local antes de instalar
Desde la raíz del repo con DDEV activo:
```bash
node --check component/media/js/workspace.js
node --check component/media/js/runtime.js
python3 build.py
sha256sum dist/pkg_stgbuilder-0.3.0-alpha.zip
```
Si Node no está instalado en WSL, usar el Node de DDEV. Ejecutar pruebas PHP en el contenedor según laboratorio/pruebas-ddev.sh. Guardar el snapshot y exportar DB y archivos antes de la actualización. Mantener Cassiopeia predeterminada y asignar la plantilla experimental exclusivamente al menú piloto.

## Prueba manual obligatoria
1. Verificar que el paquete original 0.2.0 y el artículo de prueba se encuentran respaldados.
2. Instalar el ZIP. Abrir el artículo desde Componentes → STG Builder; comprobar estilos y JS.
3. Cargar diseño de ejemplo y comprobar lienzo. Cambiar fondo, espaciado y apilamiento. Probar los cuatro anchos, drag and drop, duplicación y deshacer/rehacer.
4. Seleccionar un bloque desde la vista previa; editar el inspector. Verificar imagen local real, pestañas con flechas/Inicio/Fin y diapositivas de texto.
5. Guardar, recargar, publicar, verificar sesión anónima y retirar composición; conservar artículo nativo.
6. Probar 0.2 JSON, JSON inválido, texto con etiquetas, enlaces no permitidos, artículo de acceso restringido, token ausente/incorrecto y conflicto de revisión.
7. Comprobar logs, ausencia de llamadas externas, y navegación a 390 px. No certificar equivalencia hasta comparar con el contrato autorizado.

## Alcance pendiente
Integración directa en pantalla de edición de artículos, gestor de medios integrado, estilos globales, filas anidadas, animaciones completas, fuentes dinámicas Joomla, menús y layouts globales, Widgetkit, STGForms, mapeo e importación masiva YOOtheme, accesibilidad y seguridad completas. No se incluyen los archivos de referencia institucionales en el repositorio público.
