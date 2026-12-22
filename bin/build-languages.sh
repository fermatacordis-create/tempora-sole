#!/usr/bin/env bash
# Rehace languages/: la plantilla para traducir y los archivos que lee WordPress. Necesita Docker.
set -euo pipefail
cd "$(dirname "$0")/.."
out=$(mktemp -d); chmod 777 "$out"; trap 'rm -rf "$out"' EXIT
cp adapters/wordpress/languages/*.po "$out/"; chmod 666 "$out"/*
wp() { docker run --rm -v "$PWD:/src:ro" -v "$out:/out" -e HOME=/tmp wordpress:cli-php8.2 wp "$@"; }
wp i18n make-pot /src/adapters/wordpress /out/tempora.pot --domain=tempora --slug=tempora
wp i18n update-po /out/tempora.pot /out
wp i18n make-mo /out /out
wp i18n make-php /out /out
cp "$out"/* adapters/wordpress/languages/

# Los demás sistemas comparten un solo catálogo: el de las pantallas que usan. Lo ya traducido para WordPress se aprovecha.
web=$(mktemp -d); chmod 777 "$web"; src=$(mktemp -d); chmod 755 "$src"; trap 'rm -rf "$out" "$web" "$src"' EXIT
rm -rf "$out"/*; mkdir -p adapters/web/languages
for screen in common campaigns hours front admin wizard templates coming; do cp "adapters/wordpress/includes/$screen.php" "$src/"; done
cp adapters/web/src/functions.php "$src/"
cp adapters/web/languages/*.po "$out/" 2>/dev/null || cp adapters/wordpress/languages/*.po "$out/"
chmod 666 "$out"/*
web() { docker run --rm -v "$src:/src:ro" -v "$out:/out" -e HOME=/tmp wordpress:cli-php8.2 wp "$@"; }
web i18n make-pot /src /out/tempora.pot --domain=tempora --slug=tempora --package-name=Tempora
web i18n update-po /out/tempora.pot /out
for po in "$out"/*.po; do
    [ -f "adapters/wordpress/languages/$(basename "$po")" ] && php bin/fill-po.php "$po" "adapters/wordpress/languages/$(basename "$po")"
done
web i18n make-php /out /out
cp "$out"/*.pot "$out"/*.po "$out"/*.l10n.php adapters/web/languages/

# Moodle lleva los suyos en PHP: aquí salen su .pot y sus .po.
php bin/moodle-po.php
