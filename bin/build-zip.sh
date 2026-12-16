#!/usr/bin/env bash
# Crea dist/tempora-<versión>.zip, instalable desde Plugins > Añadir > Subir.
set -euo pipefail
cd "$(dirname "$0")/.."

version=$(sed -n 's/^ \* Version: *//p' adapters/wordpress/tempora.php)
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/tempora/adapters/wordpress" dist
cp adapters/wordpress/tempora.php "$stage/tempora/"
cp -r adapters/wordpress/src adapters/wordpress/includes "$stage/tempora/adapters/wordpress/"
cp -r src packs "$stage/tempora/"

rm -f "dist/tempora-$version.zip"
(cd "$stage" && zip -qr - tempora) > "dist/tempora-$version.zip"
echo "dist/tempora-$version.zip"
