#!/usr/bin/env bash
# Runs INSIDE the php container. Installs MODX from the official zip via CLI
# setup, unless an installed tree already exists at $MODX_ROOT.
set -euo pipefail

MODX_ROOT="${MODX_ROOT:-/work/modx/}"
MODX_ROOT="${MODX_ROOT%/}"
VER="${MODX_VERSION:-2.8.8-pl}"

if [ -f "${MODX_ROOT}/config.core.php" ] && [ -f "${MODX_ROOT}/core/config/config.inc.php" ] && [ -z "${FORCE_INSTALL:-}" ]; then
    echo "[dev] MODX ${VER} already installed at ${MODX_ROOT}, skipping."
    exit 0
fi

CACHE=/work/cache
mkdir -p "${CACHE}" "${MODX_ROOT}"
ZIP="${CACHE}/modx-${VER}-pl.zip"
if [ ! -f "${ZIP}" ]; then
    echo "[dev] Downloading modx-${VER}-pl.zip ..."
    curl -fsSL -o "${ZIP}" "https://modx.s3.amazonaws.com/releases/${VER%-pl}/modx-${VER}.zip"
fi

TMP="/work/unzip-tmp"
rm -rf "${TMP}" "${MODX_ROOT:?}"/*
mkdir -p "${TMP}" "${MODX_ROOT}"
unzip -q "${ZIP}" -d "${TMP}"
cp -a "${TMP}/modx-${VER}/." "${MODX_ROOT}/"
rm -rf "${TMP}"

sed \
    -e "s#__MYSQL_HOST__#${MYSQL_HOST:-mysql}#g" \
    -e "s#__MYSQL_DATABASE__#${MYSQL_DATABASE:-modx}#g" \
    -e "s#__MYSQL_ROOT_PASSWORD__#${MYSQL_ROOT_PASSWORD:-root}#g" \
    -e "s#__MODX_ROOT__#${MODX_ROOT}#g" \
    /src/docker/config.xml.tmpl > "${MODX_ROOT}/setup/config.xml"

echo "[dev] Installing MODX ${VER} (CLI) ..."
cd "${MODX_ROOT}"
php setup/index.php --installmode=new --config="${MODX_ROOT}/setup/config.xml"

test -f "${MODX_ROOT}/core/config/config.inc.php"
test -f "${MODX_ROOT}/config.core.php"
if [ -f "${MODX_ROOT}/ht.access" ] && [ ! -f "${MODX_ROOT}/.htaccess" ]; then
    cp "${MODX_ROOT}/ht.access" "${MODX_ROOT}/.htaccess"
fi
chown -R www-data:www-data "${MODX_ROOT}" 2>/dev/null || true
echo "[dev] MODX installed."
