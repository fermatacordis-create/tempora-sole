#!/usr/bin/env bash
# Crea dist/tempora-<versión>.zip, instalable desde Plugins > Añadir > Subir.
# Si falta la revisión anual de calendarios, el ZIP sale como «borrador»: no se entrega.
set -euo pipefail
cd "$(dirname "$0")/.."

version=$(sed -n 's/^ \* Version: *//p' adapters/wordpress/tempora.php)
name="tempora-$version"
php bin/check-calendars.php || name="$name-borrador"

stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/tempora/adapters/wordpress" dist
cp -r adapters/wordpress/{tempora.php,uninstall.php,readme.txt,languages} LICENSE "$stage/tempora/"
cp -r adapters/wordpress/{src,includes,assets} "$stage/tempora/adapters/wordpress/"
cp -r src packs data "$stage/tempora/"

rm -f "dist/$name.zip"
(cd "$stage" && zip -qr - tempora) > "dist/$name.zip"
echo "dist/$name.zip"
