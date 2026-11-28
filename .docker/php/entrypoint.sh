#!/bin/sh
# Runs before php-fpm: creates the JWT key pair once and applies migrations.
# The healthcheck in compose.yaml waits for /tmp/app-ready, so nginx only starts
# once the app can actually serve requests.
set -eu

if [ "${1:-}" = php-fpm ]; then
    rm -f /tmp/app-ready
    php bin/console lexik:jwt:generate-keypair --skip-if-exists --no-interaction
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    touch /tmp/app-ready
fi

exec docker-php-entrypoint "$@"
