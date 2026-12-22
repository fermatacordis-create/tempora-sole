#!/usr/bin/env bash
# Crea dist/tempora-<versión>.zip, instalable desde Plugins > Añadir > Subir.
# Si falta la revisión anual de calendarios, el ZIP sale como «borrador»: no se entrega.
# Con --wporg, la copia para WordPress.org: sin traducciones (las da translate.wordpress.org)
# ni el código que las carga.
set -euo pipefail
cd "$(dirname "$0")/.."
wporg=0; [ "${1:-}" = "--wporg" ] && wporg=1

version=$(sed -n 's/^ \* Version: *//p' adapters/wordpress/tempora.php)
name="tempora-$version"
php bin/check-calendars.php || name="$name-borrador"

stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/tempora/adapters/wordpress" dist
cp -r adapters/wordpress/{tempora.php,uninstall.php,readme.txt,languages} LICENSE "$stage/tempora/"
cp -r adapters/wordpress/{src,includes,assets} "$stage/tempora/adapters/wordpress/"
cp -r src packs data "$stage/tempora/"
if [ "$wporg" = 1 ]; then
    name="${name/tempora-/tempora-sole-}"
    rm -rf "$stage/tempora/languages"
    sed -i -e '/^\/\/ wporg:strip-start/,/^\/\/ wporg:strip-end/d' -e '/^ \* Domain Path:/d' "$stage/tempora/tempora.php"
    ! grep -q "load_plugin_textdomain\|Domain Path" "$stage/tempora/tempora.php"
    # En WordPress.org la carpeta se llama como el slug.
    mv "$stage/tempora" "$stage/tempora-sole"
fi

rm -f "dist/$name.zip"
(cd "$stage" && zip -qr - tempora*) > "dist/$name.zip"
echo "dist/$name.zip"
