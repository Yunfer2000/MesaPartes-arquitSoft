# Evidencias del despliegue

## 1. Sistema en producción (Render + TiDB Cloud)

| Comprobación | Resultado |
|---|---|
| URL pública | https://mesa-partes-virtual.onrender.com |
| Despliegue en Render | **Deploy succeeded**; la verificación `GET /up` responde 200 cada 5 segundos |
| Base de datos | Migraciones y catálogos aplicados en TiDB Cloud por conexión TLS |
| Portal público | ![Portal público](capturas/portal-publico.png) |
| Inicio de sesión del personal en `/ingresar` | ![Panel del administrador](capturas/panel-admin.png) |
| Consulta de un trámite por N° de expediente y DNI | ![Consulta de trámite](capturas/consulta-tramite.png) |
| Swagger en `/api-docs` | ![Swagger](capturas/swagger.png) |
| Panel de Render con el despliegue | ![Render](capturas/render-despliegue.png) |
| Panel de TiDB Cloud con la base | ![TiDB Cloud](capturas/tidb-base.png) |

## 2. Imagen de producción probada con Docker Compose

| Comprobación | Resultado |
|---|---|
| Construcción de la imagen en una PC con Windows y Docker Desktop | Correcta; sistema en `http://localhost:8090` |
| Arranque | MySQL listo por su healthcheck, migraciones y catálogos aplicados, usuarios de demostración creados |
| `/up`, `/`, `/ingresar`, `/api-docs`, `/api/v1/tipos-documento` | 200 en todas |
| Enlaces detrás de un proxy HTTPS (`X-Forwarded-Proto: https`) | Swagger apunta a `https://.../docs/openapi.yaml` |
| 3,000 peticiones a la API con 50 clientes simultáneos | 0 errores, 226 peticiones por segundo, p95 de 267 ms |
| 3,000 peticiones a la API con 200 clientes simultáneos | 0 errores, 225 peticiones por segundo, p95 de 991 ms |

![Docker Compose local](capturas/docker-compose-local.png)

## 3. Integración continua

![GitHub Actions](capturas/github-actions.png)

| Trabajo de GitHub Actions | Resultado |
|---|---|
| Pruebas PHPUnit y cobertura (SQLite) | 165 pruebas aprobadas |
| Pruebas sobre MySQL 8 | Ver la captura de GitHub Actions |
| Contrato OpenAPI | Ver la captura de GitHub Actions |
| Postman (Newman) | Ver la captura de GitHub Actions |
| Imagen de producción e integración (Docker Compose + Postman sobre Apache) | Ver la captura de GitHub Actions |
