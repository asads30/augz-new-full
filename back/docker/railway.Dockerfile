# Railway / одиночный контейнер: FrankenPHP (Caddy + PHP 8.4) отдаёт Laravel без отдельного nginx.
FROM dunglas/frankenphp:php8.4

RUN install-php-extensions pdo_pgsql gd zip bcmath intl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

COPY docker/railway-entrypoint.sh /railway-entrypoint.sh
RUN chmod +x /railway-entrypoint.sh

ENV SERVER_NAME=":8080" PHP_INI_SCAN_DIR=":/usr/local/etc/php/conf.d" APP_ENV=production
RUN printf "memory_limit=512M\nupload_max_filesize=100M\npost_max_size=110M\n" > /usr/local/etc/php/conf.d/app.ini

EXPOSE 8080
CMD ["/railway-entrypoint.sh"]
