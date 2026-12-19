#!/usr/bin/env bash
# Runs INSIDE the php container. Installs MODX from the official zip via CLI
# setup, unless an installed tree of the requested version already exists at
# $MODX_ROOT. Switching versions needs a fresh database: docker compose down -v.
set -euo pipefail

MODX_ROOT="${MODX_ROOT:-/work/modx/}"
MODX_ROOT="${MODX_ROOT%/}"
VER="${MODX_VERSION:-2.8.8-pl}"

case "$MODX_ROOT" in
    /work/*) ;;
    *) echo "[dev] Refusing to use MODX_ROOT outside /work: $MODX_ROOT" >&2; exit 1 ;;
esac

if [ -f "${MODX_ROOT}/config.core.php" ] && [ -f "${MODX_ROOT}/core/config/config.inc.php" ] && [ -z "${FORCE_INSTALL:-}" ]; then
    installed="$(cat "${MODX_ROOT}/.modx-version" 2>/dev/null || echo unknown)"
    if [ "$installed" = "$VER" ]; then
        echo "[dev] MODX ${VER} already installed at ${MODX_ROOT}, skipping."
        exit 0
    fi
    echo "[dev] MODX ${installed} is installed at ${MODX_ROOT}, but MODX ${VER} was requested." >&2
    echo "[dev] Run 'docker compose down -v' first: the database belongs to the installed version." >&2
    exit 1
fi

bash /src/_build/ci/modx-download.sh "$MODX_ROOT" /work/cache
bash /src/_build/ci/modx-config.sh "$MODX_ROOT"

echo "[dev] Installing MODX ${VER} (CLI) ..."
php "${MODX_ROOT}/setup/index.php" --installmode=new --config="${MODX_ROOT}/setup/config.xml"

test -f "${MODX_ROOT}/core/config/config.inc.php"
test -f "${MODX_ROOT}/config.core.php"
echo "$VER" > "${MODX_ROOT}/.modx-version"
if [ -f "${MODX_ROOT}/ht.access" ] && [ ! -f "${MODX_ROOT}/.htaccess" ]; then
    cp "${MODX_ROOT}/ht.access" "${MODX_ROOT}/.htaccess"
fi
chown -R www-data:www-data "${MODX_ROOT}" 2>/dev/null || true
echo "[dev] MODX installed."
