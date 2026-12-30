#!/usr/bin/env bash
# Copia exclusivamente fuente propia en un directorio temporal del contenedor y ejecuta pruebas.
set -euo pipefail
repo="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
lab="${1:-$HOME/proyectos/stg-lab}"
cd "$lab"
# Seleccionar sólo el contenedor web del laboratorio STG.
container="$(docker ps --filter 'name=^/ddev-stg-lab-web$' --format '{{.Names}}')"
if [[ $(printf '%s\n' "$container" | grep -c .) != 1 ]]; then echo 'No se encontró exactamente un contenedor web STG Lab.' >&2; exit 1; fi
temp="$(docker exec "$container" mktemp -d /tmp/stgb-test.XXXXXXXX)"
trap 'docker exec "$container" rm -rf -- "$temp"' EXIT
docker cp "$repo/component" "$container:$temp/"
docker cp "$repo/template" "$container:$temp/"
docker cp "$repo/tests" "$container:$temp/"
docker exec "$container" sh -c 'find "$1/component" "$1/template" -name "*.php" -print0 | xargs -0 -n1 php -l && php "$1/tests/layout.php" && node --check "$1/component/media/js/workspace.js" && node --check "$1/component/media/js/runtime.js" && node --check "$1/component/media/js/studio.js" && node --check "$1/component/media/js/theme.js" && node --check "$1/component/media/js/migration.js"' sh "$temp"
