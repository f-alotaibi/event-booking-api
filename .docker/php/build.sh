#!/bin/sh
# Build steps that differ per environment, run by the Dockerfile:
#   app-build deps   install Composer dependencies
#   app-build app    finish the image once the source is copied in
set -eu

case "$1-$APP_ENV" in
    deps-prod)
        composer install --no-interaction --no-scripts --no-autoloader --prefer-dist --no-progress --no-dev
        ;;
    deps-*)
        composer install --no-interaction --no-scripts --no-autoloader --prefer-dist --no-progress
        ;;
    app-prod)
        rm -rf tests phpunit.dist.xml
        composer dump-autoload --no-dev --classmap-authoritative
        # Doctrine and the router read these while warming up; nothing connects to them.
        DATABASE_URL="mysql://build:build@127.0.0.1:3306/build?serverVersion=8.4.0" \
        DEFAULT_URI=http://localhost \
            php bin/console cache:warmup
        ;;
    app-*)
        composer dump-autoload
        ;;
    *)
        echo "usage: app-build deps|app" >&2
        exit 1
        ;;
esac

if [ "$1" = app ]; then
    mkdir -p var config/jwt
    chown -R www-data:www-data var config/jwt
    rm -rf "$COMPOSER_HOME"
fi
