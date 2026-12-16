#!/usr/bin/env bash
# Crea dist/tempora-moodle-<versión>.zip, instalable desde Administración del sitio > Extensiones > Instalar.
set -euo pipefail
cd "$(dirname "$0")/.."

version=$(sed -n "s/^\$plugin->release = '\(.*\)';/\1/p" adapters/moodle/version.php)
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/tempora" dist
cp -r adapters/moodle/. "$stage/tempora/"
cp -r src "$stage/tempora/engine"

rm -f "dist/tempora-moodle-$version.zip"
(cd "$stage" && zip -qr - tempora) > "dist/tempora-moodle-$version.zip"
echo "dist/tempora-moodle-$version.zip"
