# One image for every environment. compose.yaml passes APP_ENV from the env file
# it was started with (make up ENV=dev|prod); a plain `docker build .` gives dev.
# The environment-specific steps live in .docker/php/build.sh.
FROM php:8.4-fpm-alpine

ARG APP_ENV=dev
# disable_dotenv: Symfony never reads .env* files in a container, not even ones
# bind-mounted in dev. Every variable comes from compose.yaml, the same in dev and prod.
ENV APP_ENV=${APP_ENV} \
    APP_RUNTIME_OPTIONS='{"disable_dotenv":true}' \
    COMPOSER_HOME=/tmp/composer

RUN apk add --no-cache unzip icu-libs libsodium \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libsodium-dev linux-headers \
    && docker-php-ext-install -j"$(nproc)" intl opcache pdo_mysql sodium pcntl \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY .docker/php/${APP_ENV}.ini $PHP_INI_DIR/conf.d/zz-app.ini
COPY --chmod=755 .docker/php/build.sh /usr/local/bin/app-build
COPY --chmod=755 .docker/php/entrypoint.sh /usr/local/bin/app-entrypoint

WORKDIR /app

# Dependencies first, so this layer stays cached until composer.lock changes.
COPY composer.json composer.lock symfony.lock ./
RUN app-build deps

COPY . .
RUN app-build app

USER www-data

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]
