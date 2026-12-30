# STG Studio 0.4.2-alpha

Hotfix de 0.4.1: normaliza el ID ausente o nulo antes de abrir o previsualizar estilos Joomla. Las acciones de escritura reciben 0 si falta ID y rechazan la operación; una revisión ausente se trata como -1, no como revisión válida. Se preservan los datos, la asignación de estilos y los diseños existentes.

Incluye prueba de regresión con entrada Joomla simulada, sin ID, con null y con ID explícito. Ejecutar `bash laboratorio/pruebas-ddev.sh` antes de actualizar. Verificar SHA-256. Instalar sobre la versión previa en DDEV y comprobar apertura de Plantilla, selector de estilo, vista previa y persistencia de un estilo piloto.

El objetivo central de sustitución transparente de YOOtheme consta en `docs/alcance-studio.md`. No se ha alcanzado todavía. No activar STG en producción ni cambiar la plantilla predeterminada sin migración y validación integral en una VM aislada.

No se modifica el esquema de la base de datos.
