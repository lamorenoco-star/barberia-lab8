#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

docker info --format '{{.ServerVersion}}' >/dev/null
bash lab/preparar-entorno.sh
mkdir -p lab/evidencias
out="$(mktemp -d "$(pwd)/lab/evidencias/ejecucion.XXXXXX")"
run="barberia-lab8-prueba-$$"
web="$run-web"
pg="$run-pg"
red="$run-red"
vol="$run-datos"
api="$run-api"
imagen="$run:multi"
simple="$run:simple"
export LAB8_API_PORT=18086 LAB8_ADMINER_PORT=18087
export BUILDKIT_PROGRESS=plain
compose=(docker compose -p "$run")
cleanup() {
  docker rm -fv "$web" "$pg" "$api" >/dev/null 2>&1 || true
  docker volume rm "$vol" >/dev/null 2>&1 || true
  docker network rm "$red" >/dev/null 2>&1 || true
  "${compose[@]}" down -v >/dev/null 2>&1 || true
}
trap cleanup EXIT

{ docker version; docker compose version; } | tee "$out/E1.txt"
docker run --rm hello-world | tee "$out/E2-hello-world.txt"

docker run -d -p 127.0.0.1:18085:80 --name "$web" nginx:alpine
wait_http() {
  curl --fail --silent --show-error --retry 25 --retry-delay 1 --retry-connrefused --retry-all-errors "$@"
}
wait_http http://127.0.0.1:18085/ >/dev/null
{ docker ps --filter "name=^/$web$"; docker logs "$web"; } 2>&1 | tee "$out/E3.txt"
docker exec "$web" sh -c 'echo "<h1>Grupo 7</h1>" > /usr/share/nginx/html/index.html'
wait_http http://127.0.0.1:18085/ | tee "$out/E4-modificada.html"
docker rm -f "$web"
docker run -d -p 127.0.0.1:18085:80 --name "$web" nginx:alpine
wait_http http://127.0.0.1:18085/ | tee "$out/E4-recreada.html"
grep -q 'Welcome to nginx' "$out/E4-recreada.html"
docker rm -f "$web"

docker build -t "$imagen" . 2>&1 | tee "$out/E7-build.txt"
docker run -d -p 127.0.0.1:18085:8080 --name "$api" "$imagen"
{ docker ps --filter "name=^/$api$"; wait_http -i http://127.0.0.1:18085/api/v1/salud; } | tee "$out/E7-salud.txt"
docker build -f Dockerfile.simple -t "$simple" . 2>&1 | tee "$out/E8-build.txt"
docker image ls "$run" | tee "$out/E8-tamanos.txt"

cache_context="$(mktemp -d)"
health=app/Http/Controllers/Api/HealthController.php
tar -cf - --exclude='./vendor' --exclude='./.git' --exclude='./.env' --exclude='./lab' . | tar -xf - -C "$cache_context"
printf '\n// Cambio de código para comprobar la caché de Docker.\n' >> "$cache_context/$health"
docker build -t "$run:cache" "$cache_context" 2>&1 | tee "$out/E9-cache.txt"
docker exec "$api" whoami | tee "$out/E9-usuario.txt"
docker rm -f "$api"
rm -rf "$cache_context"

docker network create "$red"
docker volume create "$vol"
pg_wait() {
  for attempt in {1..60}; do
    docker exec "$pg" pg_isready -h 127.0.0.1 -U postgres >/dev/null 2>&1 && return
    sleep 1
  done
  return 1
}
pg_start() {
  docker run -d --name "$pg" --network "$red" --network-alias pg \
    -e POSTGRES_PASSWORD=clave-ficticia-lab8 "$@" postgres:17
  pg_wait
}
pg_sql() {
  docker exec "$pg" psql -v ON_ERROR_STOP=1 -U postgres -c "$1"
}
insert="CREATE TABLE equipo(id int, nombre text); INSERT INTO equipo VALUES (1, 'Portatil');"
pg_start -v "$vol:/var/lib/postgresql/data"
pg_sql "$insert"
docker rm -fv "$pg"
pg_start -v "$vol:/var/lib/postgresql/data"
pg_sql 'SELECT * FROM equipo;' | tee "$out/E10.txt"
docker rm -fv "$pg"
pg_start
pg_sql "$insert"
docker rm -fv "$pg"
pg_start
if pg_sql 'SELECT * FROM equipo;' 2>&1 | tee "$out/E11.txt"; then
  printf '%s\n' 'La tabla debía desaparecer al recrear el contenedor.'
  exit 1
fi
grep -q 'does not exist' "$out/E11.txt"
docker run --rm --network "$red" postgres:17 pg_isready -h pg | tee "$out/E12.txt"
docker rm -fv "$pg"
docker volume rm "$vol"
docker network rm "$red"

"${compose[@]}" up -d --build --wait
{ "${compose[@]}" ps; "${compose[@]}" logs --tail=20 api; } | tee "$out/E14.txt"
base="http://127.0.0.1:$LAB8_API_PORT"
sql() {
  "${compose[@]}" exec -T db sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysql --batch --skip-column-names -u "$MYSQL_USER" -D "$MYSQL_DATABASE" -e "$1"' sh "$1"
}
next_monday="$("${compose[@]}" exec -T api php -r 'echo date("Y-m-d", strtotime("next monday"));')"
password="$(sed -n 's/^LAB8_PASSWORD=//p' .env)"
login="$(curl -fsS "$base/api/v1/login" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  --data "{\"email\":\"barbero.lab8@example.test\",\"password\":\"$password\"}")"
token="$(printf '%s' "$login" | "${compose[@]}" exec -T api php -r 'echo json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR)["token"];')"
test -n "$token"
barber="$(sql "SELECT id FROM users WHERE email = 'barbero.lab8@example.test'")"
service="$(sql "SELECT id FROM services WHERE name = 'Corte Laboratorio 8'")"
{
  printf 'POST /api/v1/login → HTTP 200 (token omitido)\n'
  curl -fsi "$base/api/v1/citas" -H "Authorization: Bearer $token" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' \
    --data "{\"barber_id\":$barber,\"service_id\":$service,\"client_name\":\"Cliente ficticio $run\",\"client_phone\":\"3000000000\",\"appointment_date\":\"$next_monday\",\"appointment_time\":\"10:00\"}"
  printf '\n'
  sql "SELECT id, client_name, status FROM appointments WHERE client_name = 'Cliente ficticio $run'"
} | tee "$out/E15-validacion-api.txt"
count_sql="SELECT COUNT(*) FROM appointments WHERE client_name = 'Cliente ficticio $run'"
{
  printf 'Citas antes de down: %s\n' "$(sql "$count_sql")"
  "${compose[@]}" down
  "${compose[@]}" up -d --wait
  count="$(sql "$count_sql")"
  printf 'Citas después de down y up: %s\n' "$count"
  test "$count" = 1
  "${compose[@]}" down -v
  "${compose[@]}" up -d --wait
  count="$(sql "$count_sql")"
  printf 'Citas después de down -v y up: %s\n' "$count"
  test "$count" = 0
} 2>&1 | tee "$out/E16.txt"
printf 'Evidencias: %s\n' "$out"
