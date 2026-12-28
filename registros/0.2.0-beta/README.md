# STG Builder 0.2.0-beta · 28 diciembre 2026

Paquete de pruebas para Joomla 5.4 con MySQL/MariaDB. Incluye com_stgbuilder y la plantilla stginstitucional. No contiene Joomla, credenciales ni datos de usuario. PHP 8.2 o posterior como objetivo de prueba. Verificar cada VM antes de instalar.

1. Copiar toda esta carpeta a la VM limpia. Ejecutar desde ella `sha256sum -c SHA256SUMS`. En PowerShell usar `Get-FileHash .\pkg_stgbuilder-0.2.0-beta.zip -Algorithm SHA256` y cotejar con la suma de origen. Un checksum detecta cambios, no autentica al autor.
2. Con un respaldo disponible, abrir Sistema → Instalar → Extensiones. Subir el ZIP completo sin descomprimir, o ejecutar desde la raíz de Joomla `php cli/joomla.php extension:install --path=/ruta/pkg_stgbuilder-0.2.0-beta.zip`.
3. Crear un artículo de prueba publicado con un texto nativo reconocible. Crear un enlace de menú de tipo Artículo único. Asignar al enlace el estilo stginstitucional en Sistema → Estilos del sitio. Conservar la plantilla global. Las posiciones disponibles son menu, top, breadcrumbs, above-content, below-content y footer.
4. Abrir Componentes → STG Builder, elegir el artículo y pulsar Diseño de ejemplo. Editar, duplicar, mover bloques, deshacer, recuperar, guardar y recargar. Publicar el borrador guardado. Visitar el enlace de menú en una sesión anónima. Probar una imagen local en images/ mediante el gestor de medios nativo.
5. Comprobar que un borrador nuevo queda oculto al público. Recuperar una revisión como borrador, guardar cambios si corresponde y volver a publicar. Retirar la composición para volver al artículo nativo. Las revisiones y la publicación Joomla son independientes.
6. Para usuarios limitados configurar permisos del componente y del artículo. Requiere acceso al componente y editar. Publicar o retirar requiere además editar estado en ambos. Verificar con cuentas separadas, categorías restringidas, artículo programado, bloqueo de artículo y dos sesiones concurrentes. Probar caché, enlaces SEF, móvil, teclado y lector de pantalla.
7. Para retirar el piloto, exportar diseños, respaldar tablas, retirar composiciones y reasignar los menús antes de desinstalar. Las tablas stgbuilder_layouts y stgbuilder_history permanecen. Una reinstalación sobre la misma base puede recuperar los diseños. No reutilizar IDs de artículos con datos de ensayo residuales.

## Resultados de laboratorio

Joomla 5.4.12 limpio, PHP CLI 8.4.27 y MariaDB 11.8.9. Instalación inicial y sucesivas reinstalaciones mediante CLI durante el desarrollo. La compilación archivada pasó reinstalación, carga de recursos del administrador, guardado, publicación, lectura anónima, separación de borrador, restauración y retirada con retorno al texto nativo. Se usó administrador de laboratorio, artículo sintético y estilo predeterminado de ensayo. Las pruebas HTTP no cubren todos los roles, asignación individual, navegación visual, caché ni Joomla 6. No hay certificación de seguridad ni autorización productiva.

## Prueba de navegador adicional

Chromium sin interfaz, con URL base de Joomla fijada en el laboratorio PHP CLI. Se verificó acceso al editor, inserción del diseño de ejemplo, duplicación, deshacer, rehacer, guardado, publicación y carga en una sesión anónima a 375 px con tres secciones y sin desplazamiento horizontal. Una ventana superpuesta de Joomla puede requerir cierre antes de usar el editor. Codespaces sigue pendiente de prueba en la infraestructura de GitHub.
