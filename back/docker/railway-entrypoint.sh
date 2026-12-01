#!/bin/sh
set -e
cd /app

# storage — постоянный том: создаём структуру Laravel, если том пустой
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
         storage/app/public storage/app/private bootstrap/cache
[ -L public/storage ] || ln -s /app/storage/app/public public/storage

php artisan config:cache
php artisan route:cache
php artisan migrate --force

# первый запуск: демо-данные сайта (новости, страницы, руководство и т.д.)
if [ "$SEED_ON_EMPTY" = "true" ] && [ "$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tail -1)" = "0" ]; then
  php artisan db:seed --force
fi

exec frankenphp php-server --listen ":${PORT:-8080}" --root public/
