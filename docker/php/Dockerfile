# Rama 8.3 con correcciones de seguridad publicadas el 21-10-2026.
FROM php:8.3.36-fpm-alpine

RUN apk add --no-cache icu-libs libzip libpng libjpeg-turbo freetype libpq poppler-utils oniguruma \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev postgresql-dev oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip gd bcmath mbstring opcache \
    && apk del .build-deps

RUN { \
  echo 'opcache.enable=1'; \
  echo 'opcache.memory_consumption=128'; \
  echo 'opcache.max_accelerated_files=10000'; \
  echo 'opcache.validate_timestamps=1'; \
  echo 'opcache.revalidate_freq=2'; \
  echo 'expose_php=Off'; \
  echo 'upload_max_filesize=6M'; \
  echo 'post_max_size=8M'; \
  echo 'memory_limit=256M'; \
  echo 'max_execution_time=60'; \
  echo 'display_errors=Off'; \
  echo 'log_errors=On'; \
} > /usr/local/etc/php/conf.d/zz-djibr.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
