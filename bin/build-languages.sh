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
