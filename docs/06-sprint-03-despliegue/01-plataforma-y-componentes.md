# Plataforma de despliegue y componentes

## 1. Proveedores elegidos

| Aspecto | Decisión |
|---|---|
| Aplicación web | **Render**, servicio web (*Web Service*) con entorno **Docker**, región Oregon (EE. UU.) |
| Base de datos | **TiDB Cloud Starter**, base administrada **compatible con MySQL 8**, región AWS N. Virginia (us-east-1) |
| Forma de despliegue | Render construye el contenedor con el `Dockerfile` del repositorio (carpeta `sistema/`) |
| HTTPS | Certificado TLS automático de Render en `mesa-partes-virtual.onrender.com` |
| Conexión a la base | MySQL por TLS (puerto 4000), validando el certificado con los certificados raíz de la imagen |
| Integración con GitHub | Render vuelve a publicar cada push a `main` después de que GitHub Actions termina en verde |

## 2. Por qué esta combinación

| Criterio | Render + TiDB Cloud | Alternativas evaluadas |
|---|---|---|
| Ejecuta el mismo contenedor que se prueba en local y en CI | Sí, Render construye el `Dockerfile` | Hosting compartido: no admite contenedores |
| Base compatible con MySQL 8 (la base del proyecto) | Sí, TiDB habla el protocolo MySQL; Laravel usa el mismo controlador `mysql` | Render solo ofrece PostgreSQL administrado |
| Costo para la demostración académica | Plan gratuito en ambos, sin tarjeta | Railway y Aiven: planes de pago al terminar la prueba |
| Despliegue continuo desde GitHub | Sí, con espera a que pase el CI | VPS propio: hay que programarlo a mano |
| HTTPS y dominio público | Automáticos | VPS propio: instalar y renovar certificado |

Limitaciones del plan gratuito: Render suspende el servicio tras 15 minutos sin visitas (la primera visita después tarda cerca de un minuto) y no ofrece disco persistente, por lo que los adjuntos subidos se pierden al publicar una versión nueva; los datos de la base no se pierden. En el hosting institucional, o con un plan de pago, se monta un volumen en `storage/app`.

El destino final del sistema es el hosting institucional. La misma imagen Docker sirve para ese servidor, por lo que el sistema no queda atado a un proveedor.

## 3. Componentes desplegados

| Componente | Tecnología | Dónde se ejecuta | Responsabilidad |
|---|---|---|---|
| Aplicación web (`mesa-partes-virtual`) | Apache 2.4 + PHP 8.4 (OPcache) + Laravel 13 | Contenedor Docker en Render | Portal público, portal del personal, API REST v1, Swagger, PDF, QR y Excel |
| Base de datos (`mesa-partes-bd`) | TiDB Cloud Starter (compatible con MySQL 8) | Servicio administrado en AWS | Expedientes, movimientos, usuarios, áreas, sesiones, caché y tokens de la API |
| Almacenamiento de archivos | Disco del contenedor (`storage/app`) | Render | PDF, ZIP e imágenes de los trámites y respuestas |
| Proxy y certificado HTTPS | Borde de Render | Delante del contenedor | Termina HTTPS y reenvía al puerto `PORT` del contenedor |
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
