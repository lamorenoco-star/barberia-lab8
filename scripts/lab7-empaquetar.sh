#!/usr/bin/env bash
set -euo pipefail

npm run build
test -s public/build/manifest.json

stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT

# git archive incluye solo archivos versionados de los directorios de ejecución.
git archive HEAD -- app artisan bootstrap composer.json composer.lock config database \
    public resources routes storage deploy/caddy/cloudflare_ips.caddy .env.example README.md | tar -xf - -C "$stage"
mkdir -p "$stage/public/build" build
cp -R public/build/. "$stage/public/build/"
tar -czf build/aplicacion.tar.gz -C "$stage" .
