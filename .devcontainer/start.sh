#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
root=/var/www/stg-lab
install -d -o mysql -g mysql /run/mysqld
if ! mariadb-admin ping --silent; then
  mariadbd --user=mysql --skip-networking --socket=/run/mysqld/mysqld.sock >/tmp/stg-db.log 2>&1 &
  for i in {1..60}; do if mariadb-admin ping --silent; then break; fi; sleep 1; done
fi
mariadb-admin ping --silent
if [ ! -f "$root/configuration.php" ]; then
  test ! -e "$root"
  mkdir -p "$root"
  unzip -q /opt/joomla.zip -d "$root"
  DBPASS=$(openssl rand -hex 24)
  (umask 077; openssl rand -hex 18 >/root/stg-password)
  mariadb <<SQL
CREATE DATABASE stglab CHARACTER SET utf8mb4;
CREATE USER 'stglab'@'localhost' IDENTIFIED BY '$DBPASS';
GRANT ALL ON stglab.* TO 'stglab'@'localhost';
SQL
  php "$root/installation/joomla.php" install -n --site-name="STG Laboratorio" --admin-user=Laboratorio --admin-username=editorlab --admin-password="$(cat /root/stg-password)" --admin-email=test@example.org --db-host=localhost --db-user=stglab --db-pass="$DBPASS" --db-name=stglab --db-prefix=lab_
fi
# Joomla CLI server derives the base URL from the request path unless pinned.
origin=http://127.0.0.1:8080
if [[ -n "${CODESPACE_NAME:-}" ]]; then
  origin="https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
fi
[[ "$origin" =~ ^https://[a-zA-Z0-9.-]+$ || "$origin" == http://127.0.0.1:8080 ]] || exit 1
sed -i "s|live_site = '[^']*';|live_site = '$origin';|" "$root/configuration.php"
(cd registros/0.2.0-beta && sha256sum -c SHA256SUMS)
php "$root/cli/joomla.php" extension:install --path="$PWD/registros/0.2.0-beta/pkg_stgbuilder-0.2.0-beta.zip"
chown -R www-data:www-data "$root"
if ! curl -fsS http://127.0.0.1:8080/ >/dev/null 2>&1; then
  nohup runuser -u www-data -- php -d memory_limit=256M -d upload_max_filesize=8M -d post_max_size=10M -S 127.0.0.1:8080 -t "$root" >/tmp/stg-web.log 2>&1 </dev/null &
fi
echo 'Puerto privado 8080 · /administrator/ · editorlab · contraseña local en /root/stg-password'
