# syntax=docker/dockerfile:1.7

# ==============================================================================
# 1. Base PHP-FPM con todas las extensiones requeridas por SIGPRO-BCP
# ==============================================================================
FROM php:8.3-fpm-alpine AS base

WORKDIR /var/www/html

RUN apk add --no-cache \
        bash \
        curl \
        freetype \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libzip \
        oniguruma \
        sqlite-libs \
        tzdata \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libzip-dev \
        oniguruma-dev \
        sqlite-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        gd \
        intl \
        opcache \
        pdo_mysql \
        pdo_sqlite \
        zip \
    && apk del .build-deps

ENV TZ=America/Lima
COPY docker/php.ini /usr/local/etc/php/conf.d/99-sigpro.ini

# ==============================================================================
# 2. Dependencias PHP (Composer sin paquetes dev)
# ==============================================================================
FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# ==============================================================================
# 3. Compilación de assets React + Vite + Wayfinder
# ==============================================================================
FROM base AS assets

RUN apk add --no-cache nodejs npm

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor

RUN php artisan package:discover --ansi \
    && npm run build

# ==============================================================================
# 4. Imagen final de aplicación (PHP-FPM, Queue y Scheduler)
# ==============================================================================
FROM base AS app

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /var/www/html/public/build ./public/build

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# ==============================================================================
# 5. Imagen Caddy (HTTPS automático y archivos estáticos)
# ==============================================================================
FROM caddy:2-alpine AS web

COPY --from=assets /var/www/html/public /var/www/html/public
COPY docker/Caddyfile /etc/caddy/Caddyfile

EXPOSE 80 443 443/udp
