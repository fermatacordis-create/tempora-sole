#!/usr/bin/env bash
# Rehace languages/: la plantilla para traducir y los archivos que lee WordPress. Necesita Docker.
set -euo pipefail
cd "$(dirname "$0")/.."
out=$(mktemp -d); chmod 777 "$out"; trap 'rm -rf "$out"' EXIT
cp adapters/wordpress/languages/*.po "$out/"; chmod 666 "$out"/*
wp() { docker run --rm -v "$PWD:/src:ro" -v "$out:/out" -e HOME=/tmp wordpress:cli-php8.2 wp "$@"; }
wp i18n make-pot /src/adapters/wordpress /out/tempora-sole.pot --domain=tempora-sole --slug=tempora-sole
wp i18n update-po /out/tempora-sole.pot /out
wp i18n make-mo /out /out
wp i18n make-php /out /out
cp "$out"/* adapters/wordpress/languages/

# Los demás sistemas comparten un solo catálogo: el de las pantallas que usan. Lo ya traducido para WordPress se aprovecha.
web=$(mktemp -d); chmod 777 "$web"; src=$(mktemp -d); chmod 755 "$src"; trap 'rm -rf "$out" "$web" "$src"' EXIT
rm -rf "$out"/*; mkdir -p adapters/web/languages
for screen in common campaigns hours front admin wizard templates coming; do cp "adapters/wordpress/includes/$screen.php" "$src/"; done
cp adapters/web/src/functions.php "$src/"
# Aquí los archivos siguen llamándose tempora-*.po; el dominio de las pantallas es tempora-sole.
cp adapters/web/languages/*.po "$out/"
chmod 666 "$out"/*
web() { docker run --rm -v "$src:/src:ro" -v "$out:/out" -e HOME=/tmp wordpress:cli-php8.2 wp "$@"; }
web i18n make-pot /src /out/tempora.pot --domain=tempora-sole --slug=tempora --package-name=Tempora
web i18n update-po /out/tempora.pot /out
for po in "$out"/*.po; do
    wpo="adapters/wordpress/languages/$(basename "$po" | sed 's/^tempora-/tempora-sole-/')"
    [ -f "$wpo" ] && php bin/fill-po.php "$po" "$wpo"
done
web i18n make-php /out /out
cp "$out"/*.pot "$out"/*.po "$out"/*.l10n.php adapters/web/languages/

# Moodle lleva los suyos en PHP: aquí salen su .pot y sus .po.
php bin/moodle-po.php
