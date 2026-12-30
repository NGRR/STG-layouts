# STG Builder 0.5.0-alpha

Candidato para laboratorio, upgrade sobre 0.4.2. Incluye la corrección de apertura de Plantilla. No activar en producción.

- Secciones con varias filas, hasta seis columnas, proporciones, gaps y márgenes.
- Propiedades editoriales y visuales ampliadas, HTML reconstruido, módulo permitido por identidad.
- Conversión offline de layouts y preflight/creación de borradores en lote, sin publicar ni sustituir el estilo activo.
- Paleta secundaria y animaciones de entrada.

[Contrato y límites](../../docs/propiedades-y-migracion.md). [Criterios de aceptación](../../docs/alcance-studio.md).

En Joomla 5.4 de laboratorio, tomar snapshot, comprobar el SHA-256, instalar el paquete por el gestor de extensiones y abrir STG Builder. Probar primero un artículo ficticio. Ejecutar `bash laboratorio/pruebas-ddev.sh` desde el repositorio. La migración de datos reales se realiza sólo en una VM aislada con la identidad de artículos preservada; el conversor no transmite datos.

Pruebas locales: conversión sintética, inventario, sintaxis JavaScript, XML y estructura de ZIP. La validación PHP se ejecuta por GitHub Actions y DDEV. No se ha completado la validación de navegador ni de VM institucional.
