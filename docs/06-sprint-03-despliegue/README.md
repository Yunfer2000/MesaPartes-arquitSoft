# Sprint 3: Despliegue de la solución en un entorno de producción

En el Sprint 2 la arquitectura (monolito en capas con MVC y capa de servicios) se implementó y se validó con pruebas. En este sprint el sistema se **empaqueta como imagen Docker de producción** y se **publica en la nube**: la aplicación en **Render** (servicio web con Docker y HTTPS) y la base de datos en **TiDB Cloud** (servicio administrado compatible con MySQL 8), con despliegue continuo desde GitHub. Además, cualquier persona puede instalarlo en su PC con un solo comando (Docker Compose).

## URL del sistema desplegado

| Recurso | Dirección |
|---|---|
| Portal público | https://mesa-partes-virtual.onrender.com |
| Portal del personal | https://mesa-partes-virtual.onrender.com/ingresar |
| Documentación de la API (Swagger) | https://mesa-partes-virtual.onrender.com/api-docs |
| Estado del servicio | https://mesa-partes-virtual.onrender.com/up |

Usuarios de demostración (contraseña `password`): `admin@demo.test`, `mesadepartes@demo.test`, `secretaria@demo.test` y `direccion@demo.test`.

> El plan gratuito de Render suspende el servicio tras 15 minutos sin visitas; la primera visita después tarda cerca de un minuto en responder.

## Qué se entrega

| Entregable que pide el sprint | Dónde está |
|---|---|
| Proyecto integrado y desplegado, con URL pública | Render (URL arriba) y la instalación local con [`sistema/docker-compose.yml`](../../sistema/docker-compose.yml) |
| Plataforma de despliegue: proveedor y componentes | [Plataforma y componentes](01-plataforma-y-componentes.md) |
| Arquitectura implementada y diagramas C4 actualizados | [Arquitectura desplegada (C4)](02-arquitectura-desplegada-c4.md) |
| Configuración del sistema | [Configuración](03-configuracion.md) |
| Procedimiento de integración y despliegue | [Integración y despliegue](04-integracion-y-despliegue.md) |
| Repositorio con código, documentación, configuración y scripts | [`sistema/Dockerfile`](../../sistema/Dockerfile), [`sistema/docker/`](../../sistema/docker), [`sistema/docker-compose.yml`](../../sistema/docker-compose.yml) y [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml) |
| Evidencias del sistema en funcionamiento | [Evidencias](05-evidencias.md) |

## Archivos de despliegue agregados al repositorio

| Archivo | Para qué sirve |
|---|---|
| `sistema/Dockerfile` | Construye la imagen de producción en dos etapas: dependencias con Composer y servidor Apache + PHP 8.4 con OPcache |
| `sistema/docker/apache.conf` | Sitio de Apache que sirve solo la carpeta `public/` |
| `sistema/docker/php.ini` | OPcache y límites de subida de adjuntos (10 MB) |
| `sistema/docker/entrypoint.sh` | Arranque: puerto, espera a la base de datos, migraciones, catálogos, cachés de Laravel y Apache |
| `sistema/.dockerignore` | Deja fuera de la imagen `.env`, `vendor`, pruebas y archivos locales |
| `sistema/docker-compose.yml` | Instalación completa (aplicación + MySQL 8) con un solo comando |
| `sistema/railway.json` | Configuración alternativa para publicar la misma imagen en Railway |
| `.github/workflows/ci.yml` | Trabajo `imagen-produccion`: construye la imagen, levanta el sistema y ejecuta el flujo de integración |
