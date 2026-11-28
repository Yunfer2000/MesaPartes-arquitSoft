# Evidencias del despliegue

## 1. Sistema en producción (Railway)

| Comprobación | Resultado |
|---|---|
| URL pública | https://DOMINIO.up.railway.app |
| `GET /up` | (completar: 200) |
| Portal público, formulario y consulta | (completar con captura) |
| Inicio de sesión del personal en `/ingresar` | (completar con captura) |
| Swagger en `/api-docs` | (completar con captura) |
| Panel de Railway con los servicios `mesa-partes` y `MySQL` | (completar con captura) |

Las capturas se guardan en `docs/06-sprint-03-despliegue/capturas/`.

## 2. Imagen de producción probada con Docker Compose

Prueba hecha con `docker compose up -d` (aplicación Apache + PHP 8.4 y MySQL 8):

| Comprobación | Resultado |
|---|---|
| Arranque | MySQL listo por su healthcheck, migraciones y catálogos aplicados, usuarios de demostración creados |
| `/up`, `/`, `/ingresar`, `/api-docs`, `/api/v1/tipos-documento` | 200 en todas |
| Token de la API con `admin@demo.test` | Emitido |
| Enlaces detrás de un proxy HTTPS (`X-Forwarded-Proto: https`) | Swagger apunta a `https://.../docs/openapi.yaml` |
| 3,000 peticiones a la API con 50 clientes simultáneos | 0 errores, 226 peticiones por segundo, p95 de 267 ms |
| 3,000 peticiones a la API con 200 clientes simultáneos | 0 errores, 225 peticiones por segundo, p95 de 991 ms |

Con el servidor de desarrollo del Sprint 2 el p95 había sido de 6.15 s con 2,000 usuarios; con Apache y OPcache el tiempo de respuesta baja de forma clara con la misma máquina.

## 3. Integración continua

| Trabajo de GitHub Actions | Resultado |
|---|---|
| Pruebas PHPUnit y cobertura (SQLite) | 165 pruebas aprobadas |
| Pruebas sobre MySQL 8 | (completar) |
| Contrato OpenAPI | (completar) |
| Postman (Newman) | (completar) |
| Imagen de producción e integración (Docker Compose + Postman sobre Apache) | (completar) |
| Prueba de carga k6 sobre la imagen de producción (a pedido) | (completar) |
