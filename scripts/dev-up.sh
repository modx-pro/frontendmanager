#!/usr/bin/env bash
# Starts the dev environment: MODX + MySQL in Docker, then installs the
# transport package from this checkout.
#
#   scripts/dev-up.sh                     MODX 2.8.8 on PHP 7.4, http://localhost:8080
#   MODX_VERSION=3.2.4-pl PHP_VERSION=8.2 HTTP_PORT=8081 scripts/dev-up.sh
set -euo pipefail
cd "$(dirname "$0")/.."

docker compose up -d --build

echo "[dev] Waiting for the php container ..."
ready=0
for i in $(seq 1 60); do
    if docker compose exec -T php php -v >/dev/null 2>&1; then
        ready=1
        break
    fi
    sleep 2
done
if [ "$ready" != 1 ]; then
    echo "[dev] The php container did not start:" >&2
    docker compose logs php >&2
    exit 1
fi
docker compose exec -T php php -v | head -1

docker compose exec -T php bash /src/docker/ensure-modx.sh
docker compose exec -T php php /src/docker/install-package.php
# The build runs as root: Apache needs to write its cache and package files.
docker compose exec -T php bash -c 'chown -R www-data:www-data "$MODX_ROOT/core/cache" "$MODX_ROOT/core/packages"' \
    || echo "[dev] Could not change the owner of the MODX cache"

echo "[dev] Up: http://localhost:${HTTP_PORT:-8080}/ (admin / AdminAdmin1)"
