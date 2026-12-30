# Contrato de propiedades y migración de STG Studio 0.5

Referencias funcionales públicas: [constructor](https://yootheme.com/docs/joomla/page-builder), [secciones](https://yootheme.com/docs/joomla/sections), [filas](https://yootheme.com/docs/joomla/rows), [elementos](https://yootheme.com/docs/joomla/elements), [catálogo](https://yootheme.com/docs/joomla/element-library), [plantillas](https://yootheme.com/docs/joomla/templates), [contenido dinámico](https://yootheme.com/docs/joomla/dynamic-content). Implementación e interfaz independientes. La referencia visual es el diseño institucional autorizado.

| Grupo | Alcance en 0.5 | Pendiente para equivalencia |
|---|---|---|
| Sección | Varias filas, paleta global, relleno y supresión por lado vertical, ancho, altura, fondo local, posición y ajuste, tono, animación de entrada | Color personalizado, gradientes, video de fondo, efectos parallax, mezcla, solape, altura exacta |
| Fila | 1–6 columnas, cuadrícula de 12 unidades, columnas iguales (incluido 5), escritorio y tableta, apilamiento, gaps horizontal/vertical, alineación vertical, márgenes, divisores | Fracciones variables en quintos, medidas fijas y automáticas, orden por viewport, todos los breakpoints |
| Columna | Orden, contenido, anchos en fila, mover y duplicar | Fondo y relleno propios, sticky, condición, layout anidado |
| Elemento | Alineación, tamaño, márgenes, ancho máximo, alineación del bloque, superficies, movimiento, visibilidad, proporciones de imagen | Posicionamiento libre, breakpoint de cada propiedad, editor HTML WYSIWYG, estilo fino, CSS declarado revisado |
| Encabezado | H1–H6 semántico separado del tamaño, decoración, color | Variantes tipográficas completas |
| Tarjetas/colecciones | Imagen arriba/lateral/abajo, color de tarjeta, grilla responsive por 3 tamaños, título, texto enriquecido, metadato, enlace | Controles de campos, filtros, enlaces avanzados, animaciones por entrada, lightbox |
| Botones | Principales, secundarios, contorno, texto y ancho completo | Grupos con iconos, destino de enlace y diálogos avanzados |
| Contenido editorial | HTML reconstruido: tablas, textos, rótulos, imágenes locales, enlaces, modales sencillos, detalles | CSS arbitrario deliberadamente no ejecutado; anclas entre bloques, embeds, widgets y clases especiales requieren revisión |
| Joomla | Fuente pública por categoría, módulos por ID de tipos permitidos según contexto | Widgetkit, asignaciones de plantilla por contexto y contenido dinámico general |
| Operación | Importación JSON propia, preflight de identidad, staging de nuevos borradores sin publicar o sobrescribir | Validación end-to-end en clon, comparación visual y publicación controlada posterior |

## Migración

1. Mantener copia privada, snapshot y versión anterior. Ejecutar el inventario/conversor sobre la referencia autorizada fuera de Git.
2. Generar un bundle privado nuevo: `python3 migration/batch.py ARCHIVO --bundle /ruta/privada/migracion.json`.
3. En clon Joomla con los mismos artículos, abrir STG Studio → Migración e iniciar comprobación. Cada artículo requiere ID, categoría y alias idénticos y ninguna composición previa. Un fallo de esquema se registra por entrada; identidades duplicadas bloquean el bundle.
4. Confirmar preparación. Sólo crea borradores, no cambia artículo, publicación, estilo activo o plantilla predeterminada.
5. Revisar avisos privados por artículo mediante `--output /ruta/privada/nueva` (salida separada). Los recuentos de avisos no son un porcentaje de fidelidad. No publicar ni activar masivamente antes de la comparación visual y funcional.
6. Probar páginas, navegación, formularios, módulos y permisos en el clon. Documentar excepciones y reversión. El laboratorio Joomla limpio no tiene los mismos IDs y debe rechazar esas entradas.

El paquete es un candidato alfa. No se ha validado la equivalencia visual con una VM institucional ni se ha comprometido una sustitución automática.
