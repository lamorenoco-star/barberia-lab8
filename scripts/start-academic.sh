#!/bin/sh
set -eu
# Clon limpio: genera claves efímeras dentro del contenedor si .env.example las deja vacías.
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi
if [ -z "${JWT_SECRET:-}" ]; then
    JWT_SECRET="$(php -r 'echo bin2hex(random_bytes(32));')"
fi
export APP_KEY JWT_SECRET
php artisan migrate --force
php artisan db:seed --class=LaboratorioDockerSeeder --force
exec php artisan serve --host=0.0.0.0 --port=8080
