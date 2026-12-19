ARG PHP_IMAGE=drupal:11-php8.5-fpm-alpine
FROM ${PHP_IMAGE}
# phpredis für den Redis-Cache-Backend (Standard: an). Ohne Erweiterung fällt settings.php
# automatisch auf den Datenbank-Cache zurück. Abschalten: INSTALL_PHPREDIS=0 (z. B. ohne Alpine-Mirror).
ARG INSTALL_PHPREDIS=1
RUN if [ "$INSTALL_PHPREDIS" = "1" ]; then \
      apk add --no-cache --virtual .build $PHPIZE_DEPS \
      && pecl install redis && docker-php-ext-enable redis \
      && apk del .build; \
    fi
COPY php.ini /usr/local/etc/php/conf.d/zz-dc.ini
USER www-data
