#!/bin/sh
set -eu

case "${PORT:-10000}" in
  ''|*[!0-9]*) echo "PORT debe ser numérico." >&2; exit 1 ;;
esac

mkdir -p "${UPLOADS_DIR:-/var/data/uploads}"
if [ ! -f "${UPLOADS_DIR:-/var/data/uploads}/.htaccess" ]; then
  cp /usr/local/share/zenit-upload/.htaccess "${UPLOADS_DIR:-/var/data/uploads}/.htaccess"
fi
if [ ! -f "${UPLOADS_DIR:-/var/data/uploads}/index.html" ]; then
  cp /usr/local/share/zenit-upload/index.html "${UPLOADS_DIR:-/var/data/uploads}/index.html"
fi
chown -R www-data:www-data "${UPLOADS_DIR:-/var/data/uploads}"

sed "s/__PORT__/${PORT:-10000}/g" /etc/apache2/zenit-site.conf.template > /etc/apache2/sites-available/000-default.conf
exec "$@"
