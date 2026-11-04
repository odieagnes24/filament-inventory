# syntax=docker/dockerfile:1

ARG PHP_VERSION=8.4
ARG NODE_VERSION=24

###############################################################################
# 1. Front-end assets (Vite + Tailwind)
###############################################################################
FROM node:${NODE_VERSION}-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources

RUN npm run build

###############################################################################
# 2. Shared PHP runtime (extensions needed by the app)
###############################################################################
FROM serversideup/php:${PHP_VERSION}-fpm-nginx AS php-base

USER root

# Filament requires ext-intl. The base image already ships pdo_mysql, pcntl,
# opcache, redis and zip.
RUN install-php-extensions intl

###############################################################################
# 3. PHP dependencies (Composer)
###############################################################################
FROM php-base AS vendor

USER root
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-autoloader \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

###############################################################################
# 4. Runtime image
###############################################################################
FROM php-base AS app

USER root
WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Never ship the Vite dev-server marker or local build artefacts.
RUN rm -f public/hot public/fonts-manifest.dev.json

# The runtime directories are git-ignored, so make sure they exist and are
# writable by the unprivileged web user.
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

# Publish Filament's JS/CSS and the storage symlink into the image so it is
# immutable at runtime. Package discovery is normally a Composer script, which
# we skipped in the vendor stage.
RUN php artisan package:discover --ansi \
    && php artisan filament:assets \
    && php artisan storage:link

ENV HEALTHCHECK_PATH=/up \
    SSL_MODE=off \
    TRUSTED_PROXY=local \
    PHP_OPCACHE_ENABLE=1

EXPOSE 8080
