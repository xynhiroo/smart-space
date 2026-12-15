#!/bin/sh
set -e

# Sinkronkan aset public (termasuk Vite build) ke volume yang dibagikan dengan Nginx
if [ -d /var/www/html/public-dist ]; then
    rm -rf /var/www/html/public/build
    cp -rf /var/www/html/public-dist/. /var/www/html/public/
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

if [ "${APP_ENV:-local}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
