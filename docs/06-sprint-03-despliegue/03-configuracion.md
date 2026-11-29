# Configuración del sistema en producción

El sistema se configura **solo con variables de entorno**. El archivo `.env` no se sube al repositorio ni entra en la imagen (lo excluye `.dockerignore`). En Render las variables se cargan en la pestaña **Environment** del servicio; en Docker Compose están en `docker-compose.yml`.

## 1. Variables de la aplicación

| Variable | Valor en Render | Valor en Docker Compose | Para qué sirve |
|---|---|---|---|
| `APP_NAME` | `Mesa de Partes Virtual` | igual | Nombre en páginas y PDF |
| `APP_ENV` | `production` (ya viene en la imagen) | igual | Modo producción |
| `APP_DEBUG` | `false` (ya viene en la imagen) | igual | No mostrar errores internos al público |
| `APP_KEY` | Clave generada con `php artisan key:generate --show` | Se genera sola si falta | Cifra sesiones y cookies. Es secreta |
| `APP_URL` | `https://mesa-partes-virtual.onrender.com` | `http://localhost:8080` | Enlaces absolutos, QR y Swagger |
| `APP_STAFF_DOMAIN` | sin definir | vacío | Sin valor: el personal entra por `/ingresar`. En el hosting institucional se pone el subdominio |
| `TRUSTED_PROXIES` | `*` | no se usa | Confía en el proxy HTTPS de Render para generar enlaces `https://` |
| `DEMO_USUARIOS` | `true` | `true` | Crea los usuarios `@demo.test` para la demostración. En el instituto se pone `false` |
| `LOG_CHANNEL` | `stderr` (ya viene en la imagen) | igual | Los registros se ven en la pestaña Logs de Render |
| `PORT` | La asigna Render (10000) | `8080` | Puerto en el que escucha Apache |
| `MIGRAR_AL_INICIAR` | `true` (por defecto) | igual | Aplica migraciones y catálogos al arrancar |

## 2. Variables de la base de datos

| Variable | Valor en Render (TiDB Cloud) | Valor en Docker Compose |
|---|---|---|
| `DB_CONNECTION` | `mysql` | `mysql` |
| `DB_HOST` | `gateway01.us-east-1.prod.aws.tidbcloud.com` | `db` |
| `DB_PORT` | `4000` | `3306` |
| `DB_DATABASE` | `mesa_partes` | `mesa_partes` |
| `DB_USERNAME` | usuario de TiDB (`<prefijo>.root`) | `mesa_user` |
| `DB_PASSWORD` | contraseña generada en TiDB (secreta) | `${DB_PASSWORD:-mesa_secreto}` |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` | no se usa |

TiDB Cloud exige conexión cifrada (TLS). `MYSQL_ATTR_SSL_CA` apunta a los certificados raíz que ya trae la imagen Docker; con ellos PDO cifra la conexión y valida el certificado del servidor.

## 3. Sesiones, caché, colas y correo

| Variable | Valor | Motivo |
|---|---|---|
| `SESSION_DRIVER` | `database` | Las sesiones sobreviven a reinicios del contenedor |
| `CACHE_STORE` | `database` | Caché del catálogo de tipos de documento compartida y persistente |
| `QUEUE_CONNECTION` | `sync` | Las tareas se ejecutan en la misma petición (no hay un proceso de colas aparte) |
| `MAIL_MAILER` | `log` | Los correos se registran en el log hasta configurar el SMTP institucional |

## 4. Límites de la API (por minuto)

| Variable | Valor | Protege |
|---|---|---|
| `API_LIMITE_GENERAL` | `60` | Todas las rutas de la API |
| `API_LIMITE_CONSULTAS` | `10` | Consulta de expedientes por número y DNI |
| `API_LIMITE_VERIFICACIONES` | `30` | Verificación de documentos por código |
| `API_LIMITE_TOKENS` | `5` | Emisión de tokens (intentos de inicio de sesión) |

## 5. Configuración del servidor (en la imagen)

| Archivo | Ajuste | Valor |
|---|---|---|
| `docker/php.ini` | OPcache | activo, 128 MB, 20,000 archivos, sin revisar cambios en disco |
| `docker/php.ini` | Subida de archivos | `upload_max_filesize=12M`, `post_max_size=14M` (adjuntos de hasta 10 MB) |
| `docker/php.ini` | Memoria | `memory_limit=256M` (generación de PDF y Excel) |
| `docker/apache.conf` | Raíz pública | Solo `public/`; el código y `.env` quedan fuera del alcance web |
| Render (Settings) | Verificación de salud | `GET /up`; Render solo envía tráfico a una versión nueva cuando responde 200 |

## 6. Secretos

| Secreto | Dónde vive | Nunca en |
|---|---|---|
| `APP_KEY` | Variables de Render | Repositorio, capturas o documentos |
| Contraseña de la base | Generada en TiDB Cloud y guardada solo en Render | Repositorio, capturas o documentos |
| Usuarios de demostración | Solo con `DEMO_USUARIOS=true`; contraseña conocida, solo para la demostración | Instalación real del instituto |
