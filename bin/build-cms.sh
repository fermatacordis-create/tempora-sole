#!/usr/bin/env bash
# Crea en dist/ el ZIP de cada sistema. Uso: bin/build-cms.sh [prestashop] [drupal] [joomla] [magento] [typo3] [opencart]   (sin nada: todos)
set -euo pipefail
cd "$(dirname "$0")/.."
php bin/check-calendars.php || draft=-borrador
draft=${draft:-}
stage=$(mktemp -d); trap 'rm -rf "$stage"' EXIT
mkdir -p dist

pack() { # carpeta, archivo
    # Un archivo que PHP no entiende tumba la web de quien lo instale: así no sale.
    local php; while IFS= read -r -d '' php; do php -l "$php" >/dev/null || { echo "No se empaqueta: error en ${php#"$stage"/}" >&2; exit 1; }; done < <(find "$d" \( -name '*.php' -o -name '*.inc' \) -print0)
    rm -f "dist/$2.zip"; (cd "$1" && zip -qr - .) > "dist/$2.zip"; echo "dist/$2.zip"
}
license() { cp LICENSE "$1/"; }

for cms in "${@:-prestashop drupal joomla magento typo3 opencart}"; do for cms in $cms; do
    d="$stage/$cms"; mkdir -p "$d"
    case "$cms" in
    prestashop)
        v=$(sed -n "s/.*this->version = '\(.*\)';/\1/p" adapters/prestashop/tempora.php)
        cp -r adapters/prestashop "$d/tempora"; license "$d/tempora"
        php bin/build-engine.php "$d/tempora/engine" "$v"
        # PrestaShop pide un index.php en cada carpeta, para que nadie las liste.
        find "$d/tempora" -type d -exec cp adapters/prestashop/index.php {}/index.php \;
        pack "$d" "tempora-prestashop-$v$draft" ;;
    drupal)
        v=$(sed -n "s/^version: '\(.*\)'/\1/p" adapters/drupal/tempora.info.yml)
        cp -r adapters/drupal "$d/tempora"; cp LICENSE "$d/tempora/LICENSE.txt"
        php bin/build-engine.php "$d/tempora/engine" "$v"
        pack "$d" "tempora-drupal-$v$draft" ;;
    joomla)
        v=$(sed -n 's/.*<version>\(.*\)<\/version>/\1/p' adapters/joomla/pkg_tempora.xml)
        cp -r adapters/joomla "$d/all"; mkdir "$d/pkg"; license "$d/pkg"
        php bin/build-engine.php "$d/all/com_tempora/admin/engine" "$v"
        mv "$d/all/com_tempora/admin/engine/assets" "$d/all/com_tempora/media"
        mkdir "$d/all/com_tempora/admin/engine/assets"; cp "$d/all/com_tempora/media/front.css" "$d/all/com_tempora/admin/engine/assets/"
        # Joomla solo instala los archivos que su lista nombra. El buscador de productos es de las tiendas.
        for f in "$d/all/com_tempora/media"/*; do f=$(basename "$f"); [ "$f" = picker.js ] || grep -q "<filename>$f</filename>" "$d/all/com_tempora/tempora.xml" || { echo "No se empaqueta: falta $f en com_tempora/tempora.xml" >&2; exit 1; }; done
        for part in com_tempora plg_system_tempora; do (cd "$d/all/$part" && zip -qr - .) > "$d/pkg/$part.zip"; done
        cp "$d/all/pkg_tempora.xml" "$d/all/script.php" "$d/pkg/"
        pack "$d/pkg" "tempora-joomla-$v$draft" ;;
    magento)
        v=$(sed -n 's/.*"version": "\(.*\)",/\1/p' adapters/magento/composer.json)
        m="$d/app/code/NotoriusVision/Tempora"; mkdir -p "$(dirname "$m")"; cp -r adapters/magento "$m"; license "$m"
        php bin/build-engine.php "$m/engine" "$v"
        # Al compilar (modo producción), Magento abre cada .php del módulo y guarda las clases del motor en su
        # configuración, y luego la tienda no arranca. Con otra terminación no las mira.
        find "$m/engine/src" "$m/engine/web" -name '*.php' ! -name functions.php -exec sh -c 'mv "$1" "${1%.php}.inc"' _ {} \;
        sed -i "s/strlen(\$prefix))) \. '\.php'/strlen(\$prefix))) . '.inc'/" "$m/engine/boot.php"; grep -q "'\.inc'" "$m/engine/boot.php"
        mkdir -p "$m/view/base"; cp -r "$m/engine/assets" "$m/view/base/web"
        find "$m/engine/assets" -type f ! -name front.css -delete
        pack "$d" "tempora-magento-$v$draft" ;;
    typo3)
        v=$(sed -n 's/.*"version": "\(.*\)",/\1/p' adapters/typo3/composer.json)
        # Sin carpeta dentro: TYPO3 lee la clave de la extensión en el nombre del archivo.
        cp -r adapters/typo3/. "$d/"; license "$d"
        php bin/build-engine.php "$d/engine" "$v"
        cp "$d/engine/assets/"* "$d/Resources/Public/"
        find "$d/engine/assets" -type f ! -name front.css -delete
        pack "$d" "tempora_$v$draft" ;;
    opencart)
        v=$(sed -n 's/.*"version": "\(.*\)",/\1/p' adapters/opencart/v4/install.json)
        php bin/build-engine.php "$d/engine" "$v"
        mkdir "$d/pub"; cp "$d/engine/assets/"* "$d/pub/"; find "$d/engine/assets" -type f ! -name front.css -delete
        mkdir -p "$d/out/opencart-4" "$d/out/opencart-3" "$d/4/system/library/tempora" "$d/4/catalog/view/tempora" "$d/3/upload/system/library/tempora" "$d/3/upload/catalog/view/javascript/tempora"
        cp -r adapters/opencart/v4/. "$d/4/"; cp -r adapters/opencart/v3/. "$d/3/upload/"
        for part in 4 3/upload; do cp -r "$d/engine" LICENSE adapters/opencart/{OpenCartHost,TemporaPrices,TemporaCart}.php "$d/$part/system/library/tempora/"; done
        cp "$d/pub/"* "$d/4/catalog/view/tempora/"; cp "$d/pub/"* "$d/3/upload/catalog/view/javascript/tempora/"
        for n in 4 3; do (cd "$d/$n" && zip -qr - .) > "$d/out/opencart-$n/tempora.ocmod.zip"; done
        cp adapters/opencart/README.txt LICENSE "$d/out/"
        pack "$d/out" "tempora-opencart-$v$draft" ;;
    *) echo "No conozco «$cms»" >&2; exit 1 ;;
    esac
done; done
