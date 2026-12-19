#!/usr/bin/env bash
# Downloads and unpacks MODX into a directory.
# Usage: modx-download.sh <modx-root> [cache-dir]
# MODX_VERSION selects the release, e.g. 2.8.8-pl.
set -euo pipefail

root="${1:?MODX root is required}"
cache="${2:-${TMPDIR:-/tmp}}"
version="${MODX_VERSION:-2.8.8-pl}"
release="${version%-pl}"
zip="${cache}/modx-${version}.zip"

mkdir -p "$cache" "$root"
if [ ! -f "$zip" ]; then
    # Download to a temp file: an interrupted download must not be reused.
    curl -fsSL -o "${zip}.tmp" "https://modx.s3.amazonaws.com/releases/${release}/modx-${version}.zip"
    mv "${zip}.tmp" "$zip"
fi

tmp="$(mktemp -d)"
unzip -q "$zip" -d "$tmp"
cp -a "${tmp}/modx-${version}/." "$root/"
rm -rf "$tmp"
