# P12: immutable Alpine/PHP base; runtime writes limited to Laravel/Caddy directories.
FROM dunglas/frankenphp:1.14.1-php8.4.28-alpine@sha256:ea2f9583764127c80e7d1889cacc8ac88a7b112fd237d71cb1270ede51b285c4

RUN apk upgrade --no-cache \
    && install-php-extensions \
    pdo_mysql \
    pdo_pgsql \
    pcntl \
    opcache \
    zip \
    intl

COPY --from=composer:2.11.3@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY --chown=root:root composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-autoloader \
    --no-scripts \
    --no-interaction \
    --prefer-dist

COPY --chown=root:root . .
RUN set -eu; \
    composer dump-autoload --optimize --no-dev --no-interaction; \
    id www-data >/dev/null; \
    mkdir -p storage bootstrap/cache /config/caddy /data/caddy; \
    chown -R www-data:www-data storage bootstrap/cache /config/caddy /data/caddy; \
    chmod -R u=rwX,g=rX,o= storage bootstrap/cache /config/caddy /data/caddy; \
    capabilities="$(getcap /usr/local/bin/frankenphp)"; \
    if [ -n "$capabilities" ]; then setcap -r /usr/local/bin/frankenphp; fi

USER www-data:www-data
EXPOSE 8000
CMD ["frankenphp", "php-server", "--listen", ":8000", "--root", "public/", "--access-log"]
