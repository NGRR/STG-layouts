# STG Layouts

Editor de composiciones y plantilla independiente para Joomla 5.4. Versión de laboratorio con código propio y datos sintéticos.

[Paquete 0.5.0-alpha y registro de pruebas](registros/0.5.0-alpha/) · [Descargar ZIP](registros/0.5.0-alpha/pkg_stgbuilder-0.5.0-alpha.zip) · [Versiones anteriores](registros/)

## Joomla en el navegador

En la rama dev/joomla-lab, usar Code → Codespaces → Create codespace. La configuración prepara Debian, PHP y MariaDB en el contenedor y obtiene Joomla 5.4.12 desde downloads.joomla.org con SHA-256 fijado para reproducibilidad. El primer arranque crea un sitio vacío e instala el paquete. El arranque depende de que estén disponibles la descarga y los repositorios Debian. No subir archivos de la institución. Mantener el puerto 8080 privado. Codespaces puede consumir cuota.

Desde Puertos abrir 8080 y añadir /administrator/ a la URL. Usuario editorlab. Consultar la clave aleatoria únicamente en la terminal del contenedor con `cat /root/stg-password`. No compartir la clave ni la URL con tokens. Crear un artículo y seguir el registro de pruebas. Si el proxy interfiere con HTTPS o redirecciones, comprobar encabezados y configurar el proxy de confianza sólo dentro del laboratorio. Servidor PHP de desarrollo, sin reescritura Apache. El sitio y la base se descartan al reconstruir el contenedor. Exportar antes los diseños de prueba. No activar visibilidad pública.

## Objetivo central
Sustitución transparente de la plantilla activa tras migración validada: conservar diseño institucional, rutas, contenido, navegación, módulos, funciones y permisos sin depender del constructor previo. No se considera alcanzado en 0.5.x; probar únicamente en laboratorio. [Criterios de aceptación](docs/alcance-studio.md).

## STG Studio
El componente abre el escritorio de diseño a pantalla completa. La sección Plantilla edita parámetros del estilo nativo stginstitucional seleccionado, sin cambiar sus asignaciones. Páginas administra diseños de artículos. Los menús y módulos enlazan a la administración nativa de Joomla mientras se implementan los constructores de regiones y plantillas por contexto.
Ejecutar `python3 migration/batch.py ARCHIVO` para simular la conversión de un respaldo propio con content.json; `--output DIRECTORIO_PRIVADO_NUEVO` produce borradores y advertencias localmente. Nunca almacenar ese directorio en el repositorio público.
Consultar [matriz funcional](docs/alcance-studio.md) antes de promover una versión.

## Alcance

Veinticuatro bloques de texto plano, título, portada, cita, acordeón, separador, tarjetas, imagen local, enlace, documento, gráfico de barras tabla, pestañas, diapositivas, botón, espacio, cuadrícula, galería, noticias, lista, video y acordeón múltiple. Secciones de múltiples filas con hasta seis columnas, reordenación, duplicado, deshacer/rehacer en memoria, vista previa responsive del renderizador PHP, inspector contextual, importación/exportación JSON, historial de revisiones y publicación independiente por artículo. No hay carga de scripts desde diseños ni API pública de personalización. Cada bloque se procesa en PHP mediante reglas fijas y escape de salida; el HTML editorial se reconstruye con una lista permitida. Los módulos compatibles se resuelven únicamente en el contexto de página y con asignaciones Joomla vigentes. Los bloques migrados pueden contener estilos aproximados y avisos. No se ejecutan hojas de estilo o scripts importados.

El formato instalable conserva el contrato version 1 del alfa STG Builder. El prototipo de investigación schemaVersion del Hito 0 usa una estructura distinta. No intercambiar formatos. El inventario offline `python3 migration/inventory.py ARCHIVO` cuenta estructuras JSON directas o incrustadas en comentarios HTML sin mostrar valores. El conversor experimental en migration/convert.py procesa exportaciones propias offline y requiere revisar su informe. No convierte automáticamente un sitio completo. Exportación privada de borradores por lote con `python3 migration/batch.py ARCHIVO --bundle RUTA_PRIVADA_NUEVA.json`. En Studio → Migración, primero comprobar identidad de artículo (ID, categoría, alias), revisar advertencias y preparar exclusivamente nuevos borradores. No se cambia la plantilla activa ni se publican diseños. Se incluye una fuente limitada de artículos públicos por categoría; no se incluyen aún fuentes dinámicas generales, composición global de archivos de categoría, estilos avanzados, formularios integrados ni equivalencia completa con constructores comerciales.

## Desarrollo

En DDEV ejecutar `bash laboratorio/pruebas-ddev.sh` desde este repositorio. Ejecutar `php tests/layout.php`, `node --check component/media/js/workspace.js` `python3 tests/inventory.py` y `python3 build.py`. Los ZIP se generan en dist. No reemplazar registros existentes al publicar una versión nueva. Añadir carpeta con versión nueva, ZIP, suma y resultados de pruebas. No hay despliegue automático.

Antes de promover una versión, probar la matriz de roles y CSRF sobre el entorno autorizado, revisar cambios, generar SBOM de la distribución y del entorno, realizar SAST y DAST autorizado, validar recuperación y obtener aprobación humana de Seguridad y Operaciones. Revisar avisos de Joomla, PHP, MariaDB y la imagen base cada semana y tras avisos urgentes. Renovar el ZIP y hash de Joomla tras validar su procedencia. A medio plazo probar Joomla 6, eliminar llamadas obsoletas, probar actualización de esquema con copia reversible y medir rendimiento con catálogos grandes. La IA sólo revisa cambios saneados y avisos públicos, sin credenciales ni despliegue.

[Catálogo de propiedades y compatibilidad](docs/propiedades-y-migracion.md).
