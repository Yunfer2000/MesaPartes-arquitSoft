# Procedimiento de integración y despliegue

## 1. Flujo completo (CI/CD)

```mermaid
flowchart LR
    A["git push a main"] --> B["GitHub Actions<br/>PHPUnit + cobertura<br/>MySQL 8 · OpenAPI · Postman"]
    B --> C["imagen-produccion<br/>docker compose up --build<br/>Postman sobre Apache + MySQL"]
    C -- "todo en verde" --> D["Render construye<br/>sistema/Dockerfile"]
    D --> E["Contenedor nuevo<br/>migraciones en TiDB + cachés"]
    E -- "GET /up = 200" --> F["Render cambia el tráfico<br/>a la versión nueva"]
    C -- "falla" --> X["No se publica"]
```

1. El desarrollador hace `git push` a `main`.
2. GitHub Actions ejecuta las pruebas del Sprint 2 y el trabajo **`imagen-produccion`**, que construye la imagen de producción, levanta el sistema con MySQL 8 y ejecuta la colección de Postman contra Apache.
3. Render, con **Auto-Deploy: After CI Checks Pass**, espera a que GitHub Actions termine en verde y construye la imagen con `sistema/Dockerfile`.
4. Al arrancar, el contenedor aplica las migraciones y los catálogos en TiDB Cloud y prepara las cachés de Laravel.
5. Render consulta `GET /up`. Si responde 200, envía el tráfico a la versión nueva; si no, mantiene la anterior.

## 2. Base de datos en TiDB Cloud (primera vez)

1. Crear una cuenta en https://tidbcloud.com.
2. **Create Resource → Starter** (gratuito), proveedor AWS, región N. Virginia (us-east-1), nombre `mesa-partes-bd`, límite de gasto 0.
3. En **SQL Editor** ejecutar `CREATE DATABASE mesa_partes;`.
4. **Connect** (tipo Public, General) → **Generate Password** y anotar host, puerto 4000, usuario y contraseña.

## 3. Aplicación en Render (primera vez)

1. Entrar a https://dashboard.render.com con GitHub y autorizar el repositorio `MesaPartes-arquitSoft`.
2. **New → Web Service**, con:
   - **Name**: `mesa-partes-virtual`
   - **Language**: Docker, **Branch**: main, **Region**: Oregon
   - **Root Directory**: `sistema`
   - **Instance Type**: Free
3. **Environment Variables**: las de [Configuración](03-configuracion.md), con los datos de TiDB.
4. **Advanced**: **Health Check Path** `/up` y **Auto-Deploy** `After CI Checks Pass`.
5. **Deploy web service** y esperar el estado **Live**.

## 4. Instalación en cualquier PC con Docker Compose

Requisito: Docker Desktop.

```powershell
git clone https://github.com/Yunfer2000/MesaPartes-arquitSoft.git
cd MesaPartes-arquitSoft/sistema
docker compose up -d --build
```

Abrir http://localhost:8080. Si el puerto 8080 está ocupado, antes de levantarlo ejecutar `$env:APP_PUERTO = "8090"` y abrir http://localhost:8090. Para apagarlo: `docker compose down` (los datos quedan en los volúmenes; `docker compose down -v` los borra).

## 5. Instalación en el hosting institucional

| Si el hosting... | Procedimiento |
|---|---|
| Admite Docker (VPS) | El mismo `docker compose up -d --build`, con un proxy HTTPS (Nginx o Caddy) delante, `TRUSTED_PROXIES` y `APP_STAFF_DOMAIN` con el subdominio del personal |
| Es hosting compartido con PHP 8.4 y MySQL | Subir el código con `vendor/` (`composer install --no-dev`), apuntar el dominio a `public/`, crear `.env` con las variables de [Configuración](03-configuracion.md), ejecutar `php artisan migrate --seed --force` y las cachés `config:cache`, `route:cache`, `view:cache` |

## 6. Actualizar o volver atrás

| Acción | Cómo |
|---|---|
| Publicar una versión nueva | `git push` a `main`; el flujo del punto 1 la publica sola |
| Volver a la versión anterior | Render → **Events** → versión anterior → **Rollback** |
| Ver errores | Render → **Logs** (Laravel escribe en `stderr`) |
| Volver a publicar sin cambios | Render → **Manual Deploy → Deploy latest commit** |

## 7. Prueba de carga sobre la imagen de producción

En GitHub: **Actions → CI - Mesa de Partes Virtual → Run workflow**, marcar **Ejecutar la prueba de carga k6**. El trabajo `imagen-produccion` levanta la imagen de producción y ejecuta `pruebas/k6/carga-api.js` contra Apache (con los límites de la API elevados solo para esa prueba). El resumen queda en la página del trabajo y en el artefacto `resultados-produccion`.
