# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Étape 1 : compilation des assets front (Vite + Tailwind)
# ---------------------------------------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
RUN npm run build

# ---------------------------------------------------------------------------
# Étape 2 : dépendances PHP (sans dev, autoloader optimisé)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

# ---------------------------------------------------------------------------
# Étape 3 : image finale
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS app

# pdo_mysql : base de données. intl/zip/bcmath : dépendances courantes de Laravel.
# gd : manipulation d'images. pcntl : requis par queue:work pour gérer les signaux.
#
# Les bibliothèques de compilation sont regroupées dans un paquet virtuel et
# supprimées ensuite. Sans cela, `apk del icu-dev` emporterait aussi icu-libs
# et l'extension intl ne se chargerait plus au démarrage.
RUN apk add --no-cache \
        nginx \
        supervisor \
        gettext \
        icu-libs \
        libzip \
        libpng \
        freetype \
        libjpeg-turbo \
    && apk add --no-cache --virtual .build-deps \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        freetype-dev \
        libjpeg-turbo-dev \
        libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        intl \
        zip \
        bcmath \
        gd \
        pcntl \
        opcache \
    && apk del --no-network .build-deps

# L'image php-fpm ne contient pas composer : on récupère le binaire de l'étape
# précédente pour pouvoir régénérer l'autoloader une fois le code copié.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-pawflow.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/10-opcache.ini
COPY docker/nginx/default.conf /etc/nginx/nginx-site.template
COPY docker/supervisor/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

# L'étape vendor a tourné sans le code applicatif : ni l'autoloader optimisé ni
# le manifeste des paquets n'ont pu être générés. Le shell d'Alpine est busybox,
# sans expansion d'accolades : les dossiers sont listés un par un.
RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && composer run-script post-autoload-dump --no-interaction \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8080

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
