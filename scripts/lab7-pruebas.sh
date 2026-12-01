#!/usr/bin/env bash
set -euo pipefail

reportes=build/reportes
rm -rf -- "$reportes"
mkdir -p "$reportes"
php -d memory_limit=512M -d xdebug.mode=coverage vendor/bin/phpunit \
    --log-junit "$reportes/phpunit.xml" \
    --coverage-clover "$reportes/clover.xml" \
    --coverage-html "$reportes/cobertura" \
    --coverage-text \
    --fail-on-warning
php scripts/lab7-cobertura.php "$reportes/clover.xml" 80
