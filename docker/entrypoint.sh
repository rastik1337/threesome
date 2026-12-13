#!/bin/sh
set -e

rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

PORT="${PORT:-80}"
sed -i "s/^Listen [0-9]\+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/public/uploads/avatars /var/www/html/public/uploads/photos
chown -R www-data:www-data /var/www/html/public/uploads 2>/dev/null || true

php /var/www/html/database/seed.php

exec "$@"
