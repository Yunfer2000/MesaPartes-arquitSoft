# Plataforma de despliegue y componentes

## 1. Proveedor elegido

| Aspecto | Decisión |
|---|---|
| Proveedor | **Railway** (plataforma como servicio, PaaS), región de EE. UU. |
| Forma de despliegue | Contenedor Docker construido desde el `Dockerfile` del repositorio |
| Base de datos | Servicio **MySQL 8** de Railway, en la misma red privada que la aplicación |
| Archivos adjuntos | **Volumen persistente** de Railway montado en `storage/app` |
| HTTPS | Certificado TLS automático en el dominio `*.up.railway.app` |
| Integración con GitHub | Cada push a `main` vuelve a construir y publicar el sistema |

## 2. Por qué Railway

| Criterio | Railway | Alternativa considerada |
|---|---|---|
| Ejecuta el mismo contenedor que se prueba en local y en CI | Sí, usa el `Dockerfile` | Hosting compartido: no admite contenedores |
| MySQL 8 incluido (la base de producción del proyecto) | Sí, en el mismo proyecto | Render: solo PostgreSQL administrado; MySQL requiere un proveedor aparte |
| Despliegue continuo desde GitHub | Sí, al hacer push | VPS propio: hay que programarlo a mano |
| HTTPS y dominio público sin configurar | Sí | VPS propio: hay que instalar certificado |
| Costo para la demostración académica | Plan de prueba con crédito gratuito | Nube grande (AWS, Azure): configuración y costo mayores |

El destino final del sistema es el hosting institucional del instituto. La misma imagen Docker (o los pasos de [Integración y despliegue](04-integracion-y-despliegue.md)) sirve para ese servidor, por lo que Railway es el entorno de producción de esta etapa sin atar el sistema a un proveedor.

## 3. Componentes desplegados

| Componente | Tecnología | Dónde se ejecuta | Responsabilidad |
|---|---|---|---|
| Aplicación web (servicio `mesa-partes`) | Apache 2.4 + PHP 8.4 (OPcache) + Laravel 13 | Contenedor Docker en Railway | Portal público, portal del personal, API REST v1, Swagger, PDF, QR y Excel |
| Base de datos (servicio `MySQL`) | MySQL 8 | Servicio administrado de Railway | Expedientes, movimientos, usuarios, áreas, sesiones, caché y tokens de la API |
| Almacenamiento de archivos | Volumen persistente | Montado en `/var/www/html/storage/app` | PDF, ZIP e imágenes de los trámites y respuestas |
| Proxy y certificado HTTPS | Borde de Railway | Delante del contenedor | Termina HTTPS y reenvía al puerto `PORT` del contenedor |
| Integración continua | GitHub Actions | Servidores de GitHub | Pruebas, cobertura, contrato OpenAPI, Postman e imagen de producción |
| Repositorio | GitHub | `Yunfer2000/MesaPartes-arquitSoft` | Código, documentación, configuración y scripts |

## 4. Componentes de la imagen Docker

| Capa | Contenido |
|---|---|
| Base | `php:8.4-apache` (Debian) |
| Extensiones de PHP | `pdo_mysql`, `zip`, `gd` (con JPEG y FreeType) y `opcache` |
| Módulos de Apache | `rewrite` (rutas de Laravel) y `headers` |
| Código | Aplicación Laravel con dependencias de producción (`composer install --no-dev`) y autoload optimizado |
| Arranque | `docker/entrypoint.sh`: migraciones, catálogos, `config:cache`, `route:cache`, `view:cache` y Apache en primer plano |

El servidor de desarrollo (`php artisan serve`) que se usó en el Sprint 2 atiende pocas peticiones a la vez. En producción lo reemplaza Apache con varios procesos y OPcache, que guarda el código PHP ya compilado en memoria.
