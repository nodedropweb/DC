ARG PHP_IMAGE=drupal:11-php8.3-fpm-alpine
FROM ${PHP_IMAGE}
# phpredis für den Redis-Cache-Backend; MySQL/MariaDB-Treiber (pdo_mysql) ist im Basisimage enthalten.
RUN apk add --no-cache --virtual .build $PHPIZE_DEPS \
 && pecl install redis \
 && docker-php-ext-enable redis \
 && apk del .build
COPY php.ini /usr/local/etc/php/conf.d/zz-dc.ini
USER www-data
