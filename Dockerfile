# syntax=docker/dockerfile:1.7

# -----------------------------------------------------------------------------
# Stage 1: Base PHP 8.4 FPM runtime with extensions and production configs
# -----------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS php_base

RUN apk add --no-cache \
    fcgi \
    su-exec \
    tzdata

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
    bcmath \
    exif \
    gd \
    intl \
    opcache \
    pcntl \
    pdo_mysql \
    pdo_sqlite \
    redis \
    zip

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-production.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/php/zz-www.conf /usr/local/etc/php-fpm.d/zz-www.conf

WORKDIR /var/www/html

# -----------------------------------------------------------------------------
# Stage 2: Composer production dependencies
# -----------------------------------------------------------------------------
FROM php_base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --optimize-autoloader

# -----------------------------------------------------------------------------
# Stage 3: Frontend Vite / Tailwind asset build
# -----------------------------------------------------------------------------
FROM node:24-slim AS assets

WORKDIR /app

COPY .npmrc package*.json ./
RUN if [ -f package-lock.json ]; then \
        npm ci --no-audit --no-fund; \
    else \
        npm install --no-audit --no-fund --ignore-scripts; \
    fi

COPY vite.config.js ./
COPY resources/ resources/
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN mkdir -p storage/framework/views && npm run build

# -----------------------------------------------------------------------------
# Stage 4: Production PHP application image (FPM, Queue, Scheduler)
# -----------------------------------------------------------------------------
FROM php_base AS app

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /var/www/html/vendor ./vendor

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && php artisan package:discover --ansi \
    && rm -f /usr/bin/composer \
    && mkdir -p \
        storage/app/public \
        storage/app/private \
        storage/fonts \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# -----------------------------------------------------------------------------
# Stage 5: Production Nginx web server with baked static assets
# -----------------------------------------------------------------------------
FROM nginx:1.27-alpine AS nginx

WORKDIR /var/www/html

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public ./public

RUN ln -sfn ../storage/app/public /var/www/html/public/storage

EXPOSE 80
