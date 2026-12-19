# Production image of the qr-code service: PHP-FPM on port 9000, behind a web server that
# speaks FastCGI. Settings come from the environment.
FROM php:8.4.29-fpm-alpine3.25@sha256:59e30273cbfe476a1f9aa44a99f5ea7f4b121d1fb5879dad4d0440d331692e58 AS runtime

# gd draws the PNG codes. Alpine ships security fixes before the base image is rebuilt; the
# scan in the pipeline checks the result (exceptions in .trivyignore.yaml).
RUN apk upgrade --no-cache \
    && apk add --no-cache icu-libs libzip libpng freetype \
    && apk add --no-cache --virtual .build-deps icu-dev libzip-dev libpng-dev freetype-dev \
    && docker-php-ext-configure gd --with-freetype \
    && docker-php-ext-install intl zip gd opcache \
    && apk del .build-deps \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php/production.ini "$PHP_INI_DIR/conf.d/zz-production.ini"


FROM runtime AS dependencies

COPY --from=composer:2.11.4@sha256:d301f89c4b4af25be5c735b80cac42e3caaa06c638006b10fa81ab39c4d92646 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader \
    && php artisan l5-swagger:generate


FROM runtime

WORKDIR /var/www/html
COPY --from=dependencies /var/www/html .
# The code stays read-only for PHP, whatever modes it had on the building machine.
RUN chown root:root . \
    && chmod -R go-w . \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr

USER www-data
EXPOSE 9000
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD php -r 'exit(@fsockopen("127.0.0.1", 9000) ? 0 : 1);'
CMD ["php-fpm"]
