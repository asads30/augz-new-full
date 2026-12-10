# Локальная разработка: код монтируется томом, сервер — php artisan serve.
# Debian, а не Alpine: сидеры используют GLOB_BRACE, которого нет в musl.
FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev libzip-dev zip unzip git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo pdo_pgsql gd zip bcmath \
    && rm -rf /var/lib/apt/lists/*
# Лимиты загрузки: по умолчанию PHP пускает файлы только до 2 МБ, а админка принимает фото до 30 МБ,
# PDF книг до 100 МБ, вложения жалоб до 10 МБ. Внешний предел всё равно задаёт nginx (client_max_body_size).
RUN printf "memory_limit=512M\nupload_max_filesize=100M\npost_max_size=110M\n" > /usr/local/etc/php/conf.d/app.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
CMD ["sh", "-c", "composer install --no-interaction && php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
