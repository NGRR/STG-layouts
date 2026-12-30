# Contrato funcional de STG Studio

Objetivo: sustituir la dependencia del constructor comercial en Joomla para los flujos de la STG, mediante motor, interfaz y estilos propios. Referencias funcionales públicas: https://yootheme.com/features y https://yootheme.com/docs/joomla ; no copiar su interfaz, software ni activos.

| Área | Criterio de aceptación | Estado 0.4 |
|---|---|---|
| Aplicación de diseño | Aprovechar todo el viewport, navegar entre proyectos, distinguir cambios de contenido y de estilo | Escritorio, páginas y estilos implementados; edición integrada desde artículo pendiente |
| Estilo del sitio | Tokens globales, tipografía, color, espacio, botones, variantes, identidad, estilos por asignación | Tokens básicos nativos; biblioteca y componentes más avanzados pendientes |
| Regiones persistentes | Diseñar cabecera, pie, navegación, submenús, zonas de módulos y versiones móviles visualmente | Cabecera y pie configurables parcialmente; menú/módulo nativo, falta composición completa |
| Plantillas por contexto | Asignar diseños por categoría, tipo de vista, página de búsqueda, error, idioma; evaluar precedencia y condiciones | Pendiente; motor por artículo implementado |
| Editor estructural | Secciones con varias filas, columnas de anchura variable por breakpoint, bloques anidados, orden y reutilización | Secciones y columnas con proporciones, elementos, historial y presets; filas múltiples y anidación pendientes |
| Catálogo de elementos | Texto enriquecido sanitizado, medios, botones, paneles, colecciones, acordeones, pestañas, galerías, video, mapas, iconos, tablas, gráficos, formularios y módulos | 22 tipos, sin equivalencia semántica completa; HTML enriquecido y módulos pendientes |
| Biblioteca | Guardar y compartir diseños, secciones y presets; exportar/importar formatos versionados | Presets iniciales y JSON; biblioteca persistente pendiente |
| Datos Joomla | Fuentes de artículos, categorías, etiquetas, campos, autores, fechas, relaciones y repetición de diseños; ACL | Listado público limitado por categoría; demás fuentes pendientes |
| Multimedia | Selección y carga autorizada, recorte, texto alternativo, lightbox, slideset, galerías, video | Rutas locales, enlaces al gestor Joomla, video local y elementos de imagen; carga integrada y lightbox pendientes |
| Interacciones | Animaciones, sticky, filtros, scroll, transiciones, efectos de fondo, navegación móvil | Animaciones básicas, cabecera sticky, pestañas y slides; resto pendiente |
| Migración | Detectar e inventariar layouts, convertir sin perder datos, informar diferencias, conservar original, probar equivalencia visual y funcional | Inventario y conversión parcial offline; remapeo dinámico, módulo Widgetkit y migración por lote a Joomla pendientes |
| Calidad | WCAG, responsive real, rendimiento, ACL/CSRF, validación, auditoría, recuperación, regresiones | Controles y pruebas iniciales; no certificado |
| Extensibilidad | API de elementos y fuentes, traducciones y actualizaciones reproducibles | Pendiente |

Criterio transversal: no promover una versión por número de controles, sino por escenarios completos que puedan ejecutarse con datos de laboratorio y recuperación probada. Los datos privados no ingresan al repositorio.
