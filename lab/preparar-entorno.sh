#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
if [[ -e .env ]]; then
  printf '%s\n' 'Se conserva el .env existente.'
  exit 0
fi
app_key="$(openssl rand -base64 32)"
jwt_secret="$(openssl rand -hex 32)"
sed -e "s|^APP_KEY=$|APP_KEY=base64:$app_key|" \
    -e "s|^JWT_SECRET=$|JWT_SECRET=$jwt_secret|" .env.example > .env
printf '%s\n' 'Entorno ficticio preparado.'
