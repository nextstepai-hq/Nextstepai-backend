# Production Laravel container
FROM php:8.2-fpm-bookworm AS runtime

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx supervisor curl libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    libzip-dev libonig-dev libssl-dev zip git build-essential autoconf pkg-config \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" mbstring exif pcntl bcmath gd zip

RUN pecl install mongodb && docker-php-ext-enable mongodb

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-req=ext-mongodb

COPY . .
COPY php.ini /usr/local/etc/php/conf.d/99-nextstep.ini
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/nextstep.conf

RUN mkdir -p /app/storage/logs /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R ug+rwx /var/lib/nginx /var/log/nginx

EXPOSE 8000

CMD ["/bin/sh", "-c", "mkdir -p /app/storage/app/public && php artisan storage:link --force && sed -i \"s/{{PORT}}/${PORT:-8000}/g\" /etc/nginx/conf.d/default.conf && /usr/bin/supervisord -c /etc/supervisor/supervisord.conf"]
