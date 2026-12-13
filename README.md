# Una Barbería Muy Chimbita · Prototipo académico 1.0

[![CI Laravel](https://github.com/lamorenoco-star/barberia-lab8/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/lamorenoco-star/barberia-lab8/actions/workflows/ci.yml)

**Ingeniería de Software II · Universidad Nacional de Colombia · 2026-II**

Copia académica aislada de la barbería. Resuelve la necesidad de consultar servicios y horarios, registrar reservas sin choques y consultar la agenda con permisos distintos por rol. No se conecta con el sitio ni con los clientes reales de producción.

## Ejecutar desde un clon limpio

Requisitos: Git y Docker Desktop/Engine con Compose. En una terminal:

```bash
git clone https://github.com/lamorenoco-star/barberia-lab8.git
cd barberia-lab8
cp .env.example .env
docker compose up --build
```

Cuando MySQL y el backend estén saludables, abrir **http://127.0.0.1:18080/academico.html**. No requiere npm, Composer ni MySQL instalados en el host. Las migraciones y el seeder se ejecutan automáticamente. Para comprobar los servicios desde otra terminal, `docker compose ps` y `curl -i http://127.0.0.1:18080/api/v1/salud`. Para detener sin borrar datos: `docker compose down`.

### Demo sin información real

| Rol | Correo ficticio | Permisos |
|---|---|---|
| Barbero | `barbero.lab8@example.test` | Catálogo, disponibilidad, reservas propias, agenda propia. |
| Administrador | `admin.lab8@example.test` | Catálogo, disponibilidad, reservas y agenda global. |

La contraseña de ambas cuentas es el valor **ficticio** de `LAB8_PASSWORD` en el `.env.example`. No usarla fuera de este prototipo. La aplicación carga un barbero, un administrador y un servicio de corte por $25.000 COP.

1. Ingresar como barbero. Seleccionar servicio y una fecha no dominical; consultar horarios (HU01).
2. Seleccionar una franja y registrar un nombre/teléfono ficticios (HU02). El backend valida el horario y rechaza duplicados.
3. Consultar la agenda; pulsar **Agenda global (solo admin)** para observar HTTP 403. Cerrar sesión, ingresar como administrador y consultar la agenda global (HU03).

## Arquitectura y aislamiento

Laravel 12 / PHP, cliente HTML/JS servido desde el mismo backend, API REST JSON con Bearer JWT, Eloquent y MySQL 8.4; Compose coordina los servicios. Se reutiliza la transacción de reserva existente en vez de crear otro esquema de citas.

```mermaid
flowchart LR
  Browser[Cliente web /academico.html] -->|HTTP :18080| API[Laravel API :8080\nPHP no root]
  API -->|PDO MySQL :3306| DB[(MySQL 8.4)]
  DB --- Vol[(Volumen datos-db)]
  Adminer[Adminer local :18081] --> DB
```

El Dockerfile usa dos etapas: Composer instala dependencias de producción en `build`; `runtime` instala PDO MySQL y ejecuta como usuario `app` (UID 1001). Compose espera el healthcheck de MySQL antes de migrar/sembrar. Puertos de host publicados solo en loopback, red y volumen propios del proyecto. No se publica MySQL en el host. WhatsApp y correo externo están deshabilitados mediante configuración ficticia. No ejecutar comandos sobre otros proyectos.

## Variables .env de demostración

| Variable | Uso |
|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Base académica MySQL y accesos ficticios locales. |
| `APP_KEY`, `JWT_SECRET` | Vacías en ejemplo; el arranque genera claves aleatorias efímeras. Pueden configurarse en `.env` local para conservar sesión/token entre reinicios. |
| `LAB8_PASSWORD` | Contraseña ficticia de ambas cuentas solo para demo. |
| `LAB8_API_PORT`, `LAB8_ADMINER_PORT` | Puertos de la copia local; 18080 y 18081. |

`.env`, bases locales, llaves y artefactos no se versionan. No se necesita ningún secreto de producción. Nunca copiar un `.env` de la barbería real.

## Pruebas y CI

PHP 8.3/8.4 con extensiones PDO SQLite, mbstring, bcmath, etc., Composer, SQLite y Xdebug para cobertura:

```bash
composer install
bash lab/preparar-entorno.sh
php artisan test --filter=PrototypeFinalTest
composer test:ci
```

| Historia | Prueba en `tests/Feature/PrototypeFinalTest.php` |
|---|---|
| HU01 consultar catálogo y disponibilidad | `test_hu01_consulta_catalogo_y_horarios` |
| HU02 crear reserva y validar datos y conflicto | `test_hu02_crea_cita_valida_y_rechaza_duplicada` |
| HU03 consultar agenda y aplicar permiso admin | `test_hu03_consulta_agenda_y_403_para_barbero` |
| Autenticación y acceso no autorizado | `test_autenticacion_invalida_y_rutas_protegidas` |

`CI Laravel` ejecuta el conjunto de PHPUnit, cobertura Clover/HTML, conserva los artefactos `reportes-php-*`, construye Docker y arranca Compose con MySQL, y verifica las tres historias por HTTP con `lab/smoke-prototipo.py`. No publica imágenes en PR/push ordinario. Los checks de pruebas y Docker deben estar verdes antes de integrar en `main`.

Tras iniciar Compose se puede verificar también: `python3 lab/smoke-prototipo.py`. Este script usa datos ficticios, envía peticiones HTTP y verifica persistencia y autorización. Ejecutarlo sobre una base de demostración limpia o con horarios disponibles.

## Alcance y entrega

Pendientes fuera del MVP: turnos por llegada, inventario y punto de venta, nómina, notificaciones externas, encuestas y experiencia completa del cliente público. Se conservan las funcionalidades históricas; no forman parte del flujo evaluado.

- [Repositorio académico](https://github.com/lamorenoco-star/barberia-lab8)
- [Ejecuciones CI](https://github.com/lamorenoco-star/barberia-lab8/actions)
- [Versión de entrega `v1.0.0`](https://github.com/lamorenoco-star/barberia-lab8/releases/tag/v1.0.0).
- El workflow `Imagen` publica en GHCR cuando se etiqueta una versión y crea la release después del smoke test de la imagen.
- [PR de demostración bloqueado por la puerta de calidad](https://github.com/lamorenoco-star/barberia-lab8/pull/2) (no integrar).
- [CI del MVP y cobertura](https://github.com/lamorenoco-star/barberia-lab8/actions/runs/49037202469).
- [Validación de navegador y Kubernetes](https://github.com/lamorenoco-star/barberia-lab8/actions/runs/49038702175).

### Capturas reales del flujo

Estas imágenes fueron generadas por Chromium en el workflow `Evidencias académicas`; se utilizaron exclusivamente datos ficticios.

| Inicio de sesión | Catálogo y horarios |
| --- | --- |
| ![Inicio de sesión](docs/evidencias/01-login.png) | ![Catálogo y disponibilidad](docs/evidencias/02-catalogo-horarios.png) |

| Reserva persistida | Barbero sin permiso (403) |
| --- | --- |
| ![Reserva y agenda](docs/evidencias/03-reserva-agenda.png) | ![Acceso denegado 403](docs/evidencias/04-barbero-403.png) |

![Agenda global disponible para el administrador](docs/evidencias/05-agenda-administrador.png)

### Kubernetes (bonificación)

El workflow `Evidencias académicas` crea un clúster kind de CI, carga la imagen académica, aplica `k8s/academico.yaml` y comprueba el flujo HTTP con MySQL. Los dos deployments deben estar `Running`, el PVC `mysql-datos` en `Bound` y las tres historias operativas. Los datos y credenciales son ficticios y se generan en el clúster temporal; no se conecta a producción. Los artefactos `evidencias-kubernetes` y `evidencias-navegador` contienen el estado real y las capturas.
