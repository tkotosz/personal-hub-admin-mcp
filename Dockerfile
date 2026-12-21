FROM dunglas/frankenphp:1.14.2-php8.5-alpine AS dependencies
COPY --from=composer:2.10@sha256:2cf275428757e5435a667bfc0d038b14520ca02be2b1b70d44a05c8c19e2de48 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-plugins --no-scripts --prefer-dist --no-progress --no-interaction
COPY src src
RUN composer dump-autoload --no-dev --no-plugins --classmap-authoritative

FROM dunglas/frankenphp:1.14.2-php8.5-alpine
ENV APP_ENV=prod
WORKDIR /app
COPY --from=dependencies /app /app
COPY operations operations
COPY public public
COPY config config
COPY bin/manifest bin/manifest
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN mkdir -p var && chown -R www-data:www-data /data/caddy /config/caddy var
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=10s --retries=3 CMD wget -q -O /dev/null http://127.0.0.1:8080/health || exit 1
