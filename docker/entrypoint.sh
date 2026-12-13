#!/bin/sh
set -e

php /var/www/html/database/seed.php

exec "$@"
