# STG Studio 0.4.0-alpha — candidato retirado

**No instalar.** CI detectó una regresión de renderizado de video; corregida en 0.4.1-alpha. Se conserva por trazabilidad.

Incremento independiente a partir de 0.3.0-alpha. Laboratorio Joomla 5.4, PHP 8.3, MariaDB 10.11. No instalar en producción sin validación.

## Alcance implementado
- Escritorio a pantalla completa dentro de sesión administrativa Joomla, con navegación propia, paneles laterales ocultables, vista de página o contenido, escalado de los anchos reales del iframe y control de borrador/publicación/historial.
- Gestor visual de estilos STG: colores, tamaños, fuentes locales de sistema, cabecera, navegación, logo, pie, separación y ancho. Persiste únicamente las claves STG en el estilo nativo de Joomla seleccionado y comprueba revisión y permisos. No asigna estilos ni cambia plantilla predeterminada.
- Plantilla usa los mismos tokens, CSS y renderizador que la vista previa. Cabecera y pie de esta última son una maqueta de la estructura visual; los módulos, enlaces de navegación y asignaciones reales se prueban en el frontend de Joomla.
- Biblioteca de cuatro composiciones sintéticas. Arrastre de secciones y bloques, controles de diseño de elementos, proporciones de columnas, altura y fondo, imágenes en colecciones, entradas reordenables, animaciones de entrada y visibilidad.
- Seis nuevos elementos: cuadrícula, galería, noticias de una categoría Joomla, lista, video y acordeón múltiple. Video local MP4/WebM o enlace HTTPS/local; no iframes de proveedores. Las noticias se limitan a artículos publicados, nivel de acceso público, categoría habilitada y fechas; títulos, metadescripción e imagen de introducción, sin ejecutar plugins ni contenido incrustado. Se debe verificar en Joomla los casos de ACL y fecha.
- Conversión offline ampliada y modo lote para exportaciones propias. No importa automáticamente a Joomla ni promete equivalencia visual. Cada borrador requiere revisión de advertencias.

## Actualización
Desde el repositorio ejecutar `bash laboratorio/pruebas-ddev.sh` con DDEV activo. Verificar SHA-256 del ZIP. Respaldar base y archivos antes de instalar. Entrar al componente STG Builder: la navegación "Plantilla" abre el editor global si el rol tiene acceso a com_templates. Mantener Cassiopeia predeterminada; asignar stginstitucional a un menú piloto usando los estilos Joomla.

## Validación
- Ejecutar `php tests/layout.php`, `python3 tests/inventory.py`, `python3 tests/conversion.py`, `python3 build.py` y las verificaciones Node de los cuatro scripts.
- Prueba manual de pantalla completa, anchuras de pantalla, paneles, presets, drag, edición, historial y renderizado.
- Cambiar colores y cabecera del estilo piloto, guardar, comprobar frontend del menú asignado, comprobar que otro estilo Joomla no cambia. Probar conflicto de revisión y usuario sin permiso de com_templates.
- Probar publicación de una composición antigua, contenidos dinámicos con categorías públicas/restringidas y fechas futuras/vencidas, URLs y HTML malicioso; probar dispositivo móvil y navegación de teclado.
- El test opcional `python3 tests/studio_browser.py` usa Playwright y un endpoint simulado; instalar Chromium para ejecutarlo. No sustituye la prueba Joomla.

No se han publicado contenidos de referencia institucional, credenciales, archivos de producción o configuraciones privadas.
