# syntax=docker/dockerfile:1
#
# Production image for Coolify. One image, three roles (see docker-compose.yml):
#   app        -> Nginx + PHP-FPM (default command)
#   horizon    -> php artisan horizon
#   scheduler  -> php artisan schedule:work
#
# Base: serversideup/php (PHP 8.4, Debian, non-root www-data, OPcache, healthchecks,
# Laravel "autorun" for migrations/caching on boot). https://serversideup.net/open-source/docker-php/

ARG PHP_IMAGE=serversideup/php:8.4-fpm-nginx-bookworm
ARG NODE_IMAGE=node:22-alpine

############################################
# base: PHP runtime + extensions + mysql client
############################################
FROM ${PHP_IMAGE} AS base

USER root

# Bundled with the image: pdo_mysql, redis, zip, pcntl, posix, opcache, mbstring, curl, xml.
# Added here:
#   gd     -> thumbnails / image optimisation (Media jobs)
#   intl    -> Laravel Number/locale helpers
#   bcmath  -> laravel/ai, spatie packages
#   exif    -> image orientation
#   ftp     -> league/flysystem-ftp (storage disks)
# poppler-utils -> pdftotext, reads the PDF documents uploaded to the bot's knowledge base.
# mariadb client (Debian "default-mysql-client") -> BackupService uses mysqldump / mysql via exec().
RUN install-php-extensions gd intl bcmath exif ftp \
    && apt-get update \
    && apt-get install -y --no-install-recommends default-mysql-client poppler-utils \
    && rm -rf /var/lib/apt/lists/*

USER www-data

############################################
# vendor: composer dependencies (no dev)
############################################
FROM base AS vendor

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-interaction \
        --no-progress

############################################
# assets: Vite / React build
############################################
FROM ${NODE_IMAGE} AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.ts tsconfig.json ./
COPY resources ./resources
COPY public ./public
# vite.config.ts aliases `ziggy-js` to vendor/tightenco/ziggy
COPY --from=vendor /var/www/html/vendor/tightenco/ziggy ./vendor/tightenco/ziggy

RUN npm run build

############################################
# production
############################################
FROM base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PHP_OPCACHE_ENABLE=1 \
    HEALTHCHECK_PATH=/up

COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Startup hook: idempotent ProductionSeeder after migrations (web container only).
COPY --chmod=755 docker/entrypoint.d/99-production-seed.sh /etc/entrypoint.d/99-production-seed.sh

# Optimised autoloader + package discovery (providers guard against a missing DB).
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
                storage/framework/views storage/logs bootstrap/cache \
    && rm -f public/hot

EXPOSE 8080
