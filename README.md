# Una Barbería Muy Chimbita | Laboratorio 8

Copia académica del backend de la barbería. Laravel sirve la API, MySQL 8.4 guarda las citas y Adminer permite comprobar los registros. Docker Compose usa su propia red y su propio volumen. Los puertos publicados solo escuchan en 127.0.0.1. El proyecto usa datos ficticios y desactiva las integraciones de WhatsApp y correo externo.

## Iniciar en una Mac con Docker Desktop o con Docker Engine

Desde la raíz del repositorio:

```sh
bash lab/preparar-entorno.sh
docker compose up -d --build --wait
docker compose ps
docker compose logs --tail=25 api
curl -i http://127.0.0.1:18080/api/v1/salud
```

El script crea `.env` a partir de `.env.example` y genera una clave de Laravel y una firma JWT de prueba. Compose crea la base de datos, aplica migraciones e inserta un barbero y un servicio ficticios. No hace falta instalar PHP, Composer, MySQL ni npm en el equipo.

## Probar una cita

Importe `lab/barberia-lab8.postman_collection.json` en Postman Desktop. Ejecute **Salud**, **Iniciar sesión** y **Crear cita** en ese orden. La colección conserva el token en una variable temporal de la colección. Use una fecha de lunes a sábado con una franja libre. El barbero y servicio tienen ID 1 en una base nueva.

Abra [Adminer](http://127.0.0.1:18081). Seleccione MySQL, servidor `db` y use los valores ficticios `DB_USER`, `DB_PASSWORD` y `DB_NAME` de `.env.example`. Consulte:

```sql
SELECT id, client_name, appointment_date, appointment_time, status
FROM appointments
WHERE client_name = 'Cliente ficticio Lab 8';
```

`docker compose down` conserva el volumen `datos-db`. `docker compose down -v` lo elimina junto con las citas de prueba. El siguiente `up` vuelve a crear el esquema y los datos iniciales.

## Imágenes y evidencias

`bash lab/verificar-docker.sh` ejecuta las comprobaciones de Docker, registra salidas en `lab/evidencias/` y elimina únicamente los contenedores, la red y los volúmenes creados por esa ejecución. Docker Hub y las capturas de Postman, Adminer y GitHub se comprueban en sus respectivas aplicaciones.

`Dockerfile` separa Composer de la imagen de ejecución. `Dockerfile.simple` conserva las herramientas de construcción para comparar tamaño. Las dos imágenes ejecutan PHP como `app` (UID 1001).

El flujo `Imagen` solo publica paquetes en el repositorio aislado `lamorenoco-star/barberia-lab8` al recibir una etiqueta `v*`. La versión del laboratorio es `v0.8.0`; la misma compilación actualiza `latest`.

```sh
docker pull ghcr.io/lamorenoco-star/barberia-lab8:v0.8.0
docker run --rm -d --name barberia-lab8-ghcr -p 127.0.0.1:18084:8080 ghcr.io/lamorenoco-star/barberia-lab8:v0.8.0
curl -i http://127.0.0.1:18084/api/v1/salud
docker stop barberia-lab8-ghcr
```
