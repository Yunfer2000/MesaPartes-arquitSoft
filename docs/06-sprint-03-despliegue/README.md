# Sprint 3: Despliegue de la solución en un entorno de producción

En el Sprint 2 la arquitectura (monolito en capas con MVC y capa de servicios) se implementó y se validó con pruebas. En este sprint el sistema se **empaqueta como imagen Docker de producción** y se **publica en la nube (Railway)** con una URL pública, una base de datos MySQL 8 administrada y despliegue continuo desde GitHub. Además, cualquier persona puede instalarlo en su PC con un solo comando (Docker Compose).

## URL del sistema desplegado

| Recurso | Dirección |
|---|---|
| Portal público | https://DOMINIO.up.railway.app |
| Portal del personal | https://DOMINIO.up.railway.app/ingresar |
| Documentación de la API (Swagger) | https://DOMINIO.up.railway.app/api-docs |
| Estado del servicio | https://DOMINIO.up.railway.app/up |

> Reemplazar `DOMINIO` por el dominio que genera Railway (ver [Integración y despliegue](04-integracion-y-despliegue.md)).

Usuarios de demostración (contraseña `password`): `admin@demo.test`, `mesadepartes@demo.test`, `secretaria@demo.test` y `direccion@demo.test`.

## Qué se entrega

| Entregable que pide el sprint | Dónde está |
|---|---|
| Proyecto integrado y desplegado, con URL pública | Railway (URL arriba) y la instalación local con [`sistema/docker-compose.yml`](../../sistema/docker-compose.yml) |
| Plataforma de despliegue: proveedor y componentes | [Plataforma y componentes](01-plataforma-y-componentes.md) |
| Arquitectura implementada y diagramas C4 actualizados | [Arquitectura desplegada (C4)](02-arquitectura-desplegada-c4.md) |
| Configuración del sistema | [Configuración](03-configuracion.md) |
| Procedimiento de integración y despliegue | [Integración y despliegue](04-integracion-y-despliegue.md) |
| Repositorio con código, documentación, configuración y scripts | [`sistema/Dockerfile`](../../sistema/Dockerfile), [`sistema/docker/`](../../sistema/docker), [`sistema/docker-compose.yml`](../../sistema/docker-compose.yml), [`sistema/railway.json`](../../sistema/railway.json) y [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml) |
| Evidencias del sistema en funcionamiento | [Evidencias](05-evidencias.md) |

## Archivos de despliegue agregados al repositorio

| Archivo | Para qué sirve |
|---|---|
| `sistema/Dockerfile` | Construye la imagen de producción en dos etapas: dependencias con Composer y servidor Apache + PHP 8.4 con OPcache |
| `sistema/docker/apache.conf` | Sitio de Apache que sirve solo la carpeta `public/` |
| `sistema/docker/php.ini` | OPcache y límites de subida de adjuntos (10 MB) |
| `sistema/docker/entrypoint.sh` | Arranque: puerto, espera a MySQL, migraciones, catálogos, cachés de Laravel y Apache |
| `sistema/.dockerignore` | Deja fuera de la imagen `.env`, `vendor`, pruebas y archivos locales |
| `sistema/docker-compose.yml` | Instalación completa (aplicación + MySQL 8) con un solo comando |
| `sistema/railway.json` | Configuración de Railway: construir con el Dockerfile, verificar `/up` y reiniciar ante fallos |
| `.github/workflows/ci.yml` | Nuevo trabajo `imagen-produccion`: construye la imagen, levanta el sistema y ejecuta el flujo de integración |
