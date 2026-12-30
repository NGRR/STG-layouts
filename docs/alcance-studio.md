# Contrato funcional de STG Studio

Objetivo: sustituir la dependencia del constructor comercial en Joomla para los flujos de la STG, mediante motor, interfaz y estilos propios. Referencias funcionales públicas: https://yootheme.com/features y https://yootheme.com/docs/joomla ; no copiar su interfaz, software ni activos.

## Objetivo central: sustitución transparente de la plantilla activa

El producto se considerará apto para sustituir YOOtheme en el sitio STG cuando una instalación y migración controladas, seguidas de la asignación del estilo STG, mantengan la experiencia institucional aprobada: estructura visual, contenidos, rutas, menús, módulos, fuentes dinámicas, interacciones, comportamiento móvil y funcionamiento editorial sin depender del constructor anterior. La interfaz de administración será propia; la referencia de fidelidad es el sitio institucional autorizado, no la interfaz comercial.

**No se considera cumplido por instalar el ZIP, ni por poder abrir el editor, ni por convertir un JSON parcialmente.** El cambio debe ser reversible y conservar los datos originales.

Criterios de aceptación, previos a activar STG como plantilla predeterminada:

1. Inventariar todos los estilos, asignaciones de menú, módulos, posiciones, rutas, layouts de artículos y plantillas de contexto. Cada dependencia debe quedar migrada, reemplazada o documentada como exclusión aprobada.
2. Convertir y validar el universo de composiciones; ninguna advertencia no resuelta que afecte una ruta activa. Mantener identificadores, publicación, acceso, campos, relaciones y URLs, sin editar destructivamente el contenido original.
3. Comparar capturas de referencia institucional y del clon migrado en escritorio, tableta y móvil. Revisar jerarquía, textos, colores, tamaños, imágenes, espaciados, menús, cabecera, pie, grids y comportamiento responsive. Las diferencias pertinentes requieren aprobación explícita, no se ocultan con un porcentaje global.
4. Comprobar las rutas públicas y de acceso restringido, búsquedas, formularios, noticias, galerías, video, contenido dinámico, calendarios, menús, módulos, errores y redirecciones. Validar ACL, seguridad, accesibilidad y rendimiento.
5. Ejecutar el cambio en una VM de prueba aislada, con copia de archivos, base y snapshot verificados; sin modificar producción. Probar la reversión a la plantilla anterior y el retorno de su contenido. No reactivar software comprometido como procedimiento automático de recuperación.
6. Promover sólo tras validación técnica y visual humana y autorización de Seguridad/Operaciones. El reemplazo final debe poder efectuarse como un cambio de plantilla controlado, sin rediseñar manualmente cada página.

Estado actual: 0.5.x es un prototipo de laboratorio. La fidelidad integral de la web STG está **pendiente**, y la conversión offline es parcial. No debe asignarse como plantilla predeterminada en producción.

| Área | Criterio de aceptación | Estado 0.5 |
|---|---|---|
| Aplicación de diseño | Aprovechar todo el viewport, navegar entre proyectos, distinguir cambios de contenido y de estilo | Escritorio, páginas y estilos implementados; edición integrada desde artículo pendiente |
| Estilo del sitio | Tokens globales, tipografía, color, espacio, botones, variantes, identidad, estilos por asignación | Tokens básicos nativos, color secundario y propiedades comunes; biblioteca y componentes más avanzados pendientes |
| Regiones persistentes | Diseñar cabecera, pie, navegación, submenús, zonas de módulos y versiones móviles visualmente | Cabecera y pie configurables parcialmente; menú/módulo nativo, falta composición completa |
| Plantillas por contexto | Asignar diseños por categoría, tipo de vista, página de búsqueda, error, idioma; evaluar precedencia y condiciones | Pendiente; motor por artículo implementado |
| Editor estructural | Secciones con varias filas, columnas de anchura variable por breakpoint, bloques anidados, orden y reutilización | Secciones, filas múltiples, hasta seis columnas, anchos y propiedades responsive; anidación profunda y proporciones fijas pendientes |
| Catálogo de elementos | Texto enriquecido sanitizado, medios, botones, paneles, colecciones, acordeones, pestañas, galerías, video, mapas, iconos, tablas, gráficos, formularios y módulos | 24 tipos, HTML editorial sanitizado y módulo por ID limitado a módulos Joomla permitidos; sin equivalencia semántica completa |
| Biblioteca | Guardar y compartir diseños, secciones y presets; exportar/importar formatos versionados | Presets iniciales y JSON; biblioteca persistente pendiente |
| Datos Joomla | Fuentes de artículos, categorías, etiquetas, campos, autores, fechas, relaciones y repetición de diseños; ACL | Listado público limitado por categoría; demás fuentes pendientes |
| Multimedia | Selección y carga autorizada, recorte, texto alternativo, lightbox, slideset, galerías, video | Rutas locales, enlaces al gestor Joomla, video local y elementos de imagen; carga integrada y lightbox pendientes |
| Interacciones | Animaciones, sticky, filtros, scroll, transiciones, efectos de fondo, navegación móvil | Animaciones básicas, cabecera sticky, pestañas y slides; resto pendiente |
| Migración | Detectar e inventariar layouts, convertir sin perder datos, informar diferencias, conservar original, probar equivalencia visual y funcional | Inventario, conversión offline y preflight/staging por lote sin publicación; remapeo dinámico, Widgetkit y verificación real pendientes |
| Calidad | WCAG, responsive real, rendimiento, ACL/CSRF, validación, auditoría, recuperación, regresiones | Controles y pruebas iniciales; no certificado |
| Extensibilidad | API de elementos y fuentes, traducciones y actualizaciones reproducibles | Pendiente |

Criterio transversal: no promover una versión por número de controles, sino por escenarios completos que puedan ejecutarse con datos de laboratorio y recuperación probada. Los datos privados no ingresan al repositorio.
