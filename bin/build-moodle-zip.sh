#!/usr/bin/env bash
# Crea dist/tempora-moodle-<versión>.zip, instalable desde Administración del sitio > Extensiones > Instalar.
set -euo pipefail
cd "$(dirname "$0")/.."

version=$(sed -n "s/^\$plugin->release = '\(.*\)';/\1/p" adapters/moodle/version.php)
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/tempora" dist
cp -r adapters/moodle/. "$stage/tempora/"
php bin/build-engine.php "$stage/tempora/engine" "$version"
# Un archivo que PHP no entiende tumba el campus de quien lo instale: así no sale.
while IFS= read -r -d '' php; do php -l "$php" >/dev/null || { echo "No se empaqueta: error en ${php#"$stage"/}" >&2; exit 1; }; done < <(find "$stage" -name '*.php' -print0)

rm -f "dist/tempora-moodle-$version.zip"
(cd "$stage" && zip -qr - tempora) > "dist/tempora-moodle-$version.zip"
echo "dist/tempora-moodle-$version.zip"
