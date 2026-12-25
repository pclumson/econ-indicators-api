FROM docker.io/library/composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative

FROM docker.io/dunglas/frankenphp:1-php8.5
RUN install-php-extensions pdo_pgsql opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /app
COPY --from=vendor /app /app
RUN php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache /data /config
ENV SERVER_NAME=:8080 LOG_CHANNEL=stderr
USER www-data
EXPOSE 8080
HEALTHCHECK CMD curl -fsS http://localhost:8080/up || exit 1
