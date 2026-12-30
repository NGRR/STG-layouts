# STG Layouts

Editor de composiciones y plantilla independiente para Joomla 5.4. Versión de laboratorio con código propio y datos sintéticos.

[Paquete 0.3.0-alpha y registro de pruebas](registros/0.3.0-alpha/) · [Descargar ZIP](registros/0.3.0-alpha/pkg_stgbuilder-0.3.0-alpha.zip) · [Versión anterior](registros/0.2.0-beta/)

## Joomla en el navegador

En la rama dev/joomla-lab, usar Code → Codespaces → Create codespace. La configuración prepara Debian, PHP y MariaDB en el contenedor y obtiene Joomla 5.4.12 desde downloads.joomla.org con SHA-256 fijado para reproducibilidad. El primer arranque crea un sitio vacío e instala el paquete. El arranque depende de que estén disponibles la descarga y los repositorios Debian. No subir archivos de la institución. Mantener el puerto 8080 privado. Codespaces puede consumir cuota.

Desde Puertos abrir 8080 y añadir /administrator/ a la URL. Usuario editorlab. Consultar la clave aleatoria únicamente en la terminal del contenedor con `cat /root/stg-password`. No compartir la clave ni la URL con tokens. Crear un artículo y seguir el registro de pruebas. Si el proxy interfiere con HTTPS o redirecciones, comprobar encabezados y configurar el proxy de confianza sólo dentro del laboratorio. Servidor PHP de desarrollo, sin reescritura Apache. El sitio y la base se descartan al reconstruir el contenedor. Exportar antes los diseños de prueba. No activar visibilidad pública.

## Alcance

Dieciséis bloques de texto plano, título, portada, cita, acordeón, separador, tarjetas, imagen local, enlace, documento, gráfico de barras tabla, pestañas, diapositivas de texto, botón y espacio. Secciones de hasta tres columnas, reordenación, duplicado, deshacer/rehacer en memoria, vista previa responsive del renderizador PHP, inspector contextual, importación/exportación JSON, historial de revisiones y publicación independiente por artículo. No hay carga de scripts desde diseños ni API pública de personalización. Cada bloque se procesa en PHP mediante reglas fijas y escape de salida.

El formato instalable conserva el contrato version 1 del alfa STG Builder. El prototipo de investigación schemaVersion del Hito 0 usa una estructura distinta. No intercambiar formatos. El inventario offline `python3 migration/inventory.py ARCHIVO` cuenta estructuras JSON directas o incrustadas en comentarios HTML sin mostrar valores. El conversor experimental en migration/convert.py procesa exportaciones propias offline y requiere revisar su informe. No convierte automáticamente un sitio completo. No se incluyen aún consultas dinámicas de colecciones, composición global de archivos de categoría, estilos avanzados, formularios integrados ni equivalencia completa con constructores comerciales.

## Desarrollo

En DDEV ejecutar `bash laboratorio/pruebas-ddev.sh` desde este repositorio. Ejecutar `php tests/layout.php`, `node --check component/media/js/workspace.js` `python3 tests/inventory.py` y `python3 build.py`. Los ZIP se generan en dist. No reemplazar registros existentes al publicar una versión nueva. Añadir carpeta con versión nueva, ZIP, suma y resultados de pruebas. No hay despliegue automático.

Antes de promover una versión, probar la matriz de roles y CSRF sobre el entorno autorizado, revisar cambios, generar SBOM de la distribución y del entorno, realizar SAST y DAST autorizado, validar recuperación y obtener aprobación humana de Seguridad y Operaciones. Revisar avisos de Joomla, PHP, MariaDB y la imagen base cada semana y tras avisos urgentes. Renovar el ZIP y hash de Joomla tras validar su procedencia. A medio plazo probar Joomla 6, eliminar llamadas obsoletas, probar actualización de esquema con copia reversible y medir rendimiento con catálogos grandes. La IA sólo revisa cambios saneados y avisos públicos, sin credenciales ni despliegue.
