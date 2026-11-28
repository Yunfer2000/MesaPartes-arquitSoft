# Procedimiento de integración y despliegue

## 1. Flujo completo (CI/CD)

```mermaid
flowchart LR
    A["git push a main"] --> B["GitHub Actions<br/>PHPUnit + cobertura<br/>MySQL 8 · OpenAPI · Postman"]
    B --> C["imagen-produccion<br/>docker compose up --build<br/>Postman sobre Apache + MySQL"]
    C -- "todo en verde" --> D["Railway construye<br/>sistema/Dockerfile"]
    D --> E["Contenedor nuevo<br/>migraciones + cachés"]
    E -- "GET /up = 200" --> F["Railway cambia el tráfico<br/>a la versión nueva"]
    C -- "falla" --> X["No se publica"]
```

1. El desarrollador hace `git push` a `main`.
2. GitHub Actions ejecuta las pruebas del Sprint 2 y el trabajo **`imagen-produccion`**, que construye la imagen de producción, levanta el sistema con MySQL 8 y ejecuta la colección de Postman contra Apache.
3. Railway, con la opción **Wait for CI** activa, espera a que GitHub Actions termine en verde y construye la imagen con `sistema/Dockerfile`.
4. Al arrancar, el contenedor aplica migraciones y catálogos y prepara las cachés de Laravel.
5. Railway consulta `GET /up`. Si responde 200, envía el tráfico a la versión nueva; si no, mantiene la anterior.

## 2. Despliegue en Railway (primera vez)

1. Crear una cuenta en https://railway.com con la cuenta de GitHub.
2. **New Project → Deploy from GitHub repo** y elegir `Yunfer2000/MesaPartes-arquitSoft`.
3. En el servicio creado, **Settings**:
   - **Root Directory**: `/sistema`
   - **Railway Config File**: `/sistema/railway.json`
   - **Wait for CI**: activado
4. En el proyecto, **+ Create → Database → MySQL**. Railway crea el servicio `MySQL`.
5. En el servicio de la aplicación, pestaña **Variables**, cargar las variables de [Configuración](03-configuracion.md) (con `${{MySQL.MYSQLHOST}}` y las demás referencias).
6. Clic derecho en el servicio → **Attach volume** con la ruta `/var/www/html/storage/app`.
7. **Settings → Networking → Generate Domain** (puerto `8080`). `APP_URL` toma ese dominio solo con `${{RAILWAY_PUBLIC_DOMAIN}}`.
8. Esperar el despliegue (pestaña **Deployments**) y abrir el dominio.

## 3. Instalación en cualquier PC con Docker Compose

Requisito: Docker Desktop.

```powershell
git clone https://github.com/Yunfer2000/MesaPartes-arquitSoft.git
cd MesaPartes-arquitSoft/sistema
docker compose up -d --build
```

Abrir http://localhost:8080. Para apagarlo: `docker compose down` (los datos quedan en los volúmenes; `docker compose down -v` los borra).

## 4. Instalación en el hosting institucional

| Si el hosting... | Procedimiento |
|---|---|
| Admite Docker (VPS) | El mismo `docker compose up -d --build`, con un proxy HTTPS (Nginx o Caddy) delante, `TRUSTED_PROXIES` y `APP_STAFF_DOMAIN` con el subdominio del personal |
| Es hosting compartido con PHP 8.4 y MySQL | Subir el código con `vendor/` (`composer install --no-dev`), apuntar el dominio a `public/`, crear `.env` con las variables de [Configuración](03-configuracion.md), ejecutar `php artisan migrate --seed --force` y las cachés `config:cache`, `route:cache`, `view:cache` |

## 5. Actualizar o volver atrás

| Acción | Cómo |
|---|---|
| Publicar una versión nueva | `git push` a `main`; el flujo del punto 1 la publica sola |
| Volver a la versión anterior | Railway → **Deployments** → versión anterior → **Redeploy** |
| Ver errores | Railway → servicio → **Logs** (Laravel escribe en `stderr`) |
| Ejecutar un comando de Laravel | Railway → servicio → **⋮ → Shell** (o `railway ssh`) y `php artisan ...` |

## 6. Prueba de carga sobre producción

En GitHub: **Actions → CI - Mesa de Partes Virtual → Run workflow**, marcar **Ejecutar la prueba de carga k6**. El trabajo `imagen-produccion` levanta la imagen de producción y ejecuta `pruebas/k6/carga-api.js` contra Apache (con los límites de la API elevados solo para esa prueba). El resumen queda en la página del trabajo y en el artefacto `resultados-produccion`.
