# syntax=docker/dockerfile:1

# ---- 1. PHP dependencies (production only, optimised autoloader) ------------------------------
# Pinned to the same PHP minor as the runtime: the `composer` image tracks the newest PHP and would resolve
# dependencies that do not support 8.2.
FROM php:8.2-cli-alpine AS vendor
RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-interaction

# ---- 2. Runtime image ---------------------------------------------------------------------
FROM php:8.2-fpm-alpine AS app

RUN apk add --no-cache $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql opcache pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS \
    && rm -rf /tmp/pear

COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-respect.ini
COPY deploy/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
RUN mkdir -p storage/framework/cache storage/framework/views storage/framework/sessions storage/logs bootstrap/cache public/images \
    && chown -R www-data:www-data storage bootstrap/cache public/images

USER www-data
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

HEALTHCHECK --interval=15s --timeout=3s --start-period=20s --retries=3 \
    CMD php-fpm -t >/dev/null 2>&1 || exit 1
