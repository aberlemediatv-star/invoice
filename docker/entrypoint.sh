#!/bin/sh
set -e

cd /var/www/html

# Writable paths (volume mounts may reset ownership). SQLite lives under database/;
# without write access, CACHE_STORE=database and sessions fail with "readonly database".
mkdir -p database
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true
chmod -R ug+rwx storage bootstrap/cache database 2>/dev/null || true
if [ -f database/database.sqlite ]; then
  chown www-data:www-data database/database.sqlite 2>/dev/null || true
  chmod 664 database/database.sqlite 2>/dev/null || true
fi

# Never run migrations or seeders here — connect to an existing database as-is.
if [ "${RUN_ARTISAN_CACHES:-1}" = "1" ]; then
  php artisan config:cache || true
  php artisan route:cache || true
  php artisan view:cache || true
fi

exec "$@"
