# Arquitectura implementada y diagramas C4 actualizados

## 1. Arquitectura implementada

La arquitectura no cambia respecto del Sprint 1 y del Sprint 2: es un **monolito en capas** con el patrón **MVC y una capa de servicios**. Lo que se agrega en este sprint es la forma en que ese monolito se ejecuta en producción.

| Capa | Carpeta | Qué hace en producción |
|---|---|---|
| Presentación | `app/Http` (controladores, middleware, requests, resources) y `resources/views` | Atiende las peticiones que Apache entrega a `public/index.php` |
| Negocio | `app/Services`, `app/Policies` | Reglas de los casos de uso (registrar, recepcionar, derivar, atender, verificar) |
| Datos | `app/Models` (Eloquent) | Lee y escribe en la base TiDB Cloud (compatible con MySQL 8) por una conexión TLS |
| Infraestructura | `Dockerfile`, `docker/`, `docker-compose.yml` | Empaqueta, configura y arranca el sistema |

## 2. C4 Nivel 1: Contexto (sin cambios)

El sistema sigue relacionándose con los mismos actores y sistemas externos del [Nivel 1](../04-modelo-c4/Nivel1-Diagrama-de-Contexto-del-Sistema.md). En producción los correos quedan registrados en el log (`MAIL_MAILER=log`) hasta configurar el SMTP institucional.

## 3. C4 Nivel 2: Contenedores en producción

```mermaid
flowchart TB
    PUB["Administrado y público<br/><i>Persona · sin cuenta</i>"]
    PER["Personal del instituto<br/><i>Persona · con cuenta y rol</i>"]
    CLI["Cliente de la API<br/><i>Postman, k6 u otro sistema</i>"]

    subgraph RD[Render · región Oregon]
        EDGE["Proxy de Render<br/><i>HTTPS · certificado automático</i><br/>mesa-partes-virtual.onrender.com"]
        APP["Aplicación web<br/><i>Contenedor Docker · Apache 2.4 + PHP 8.4 + Laravel 13</i><br/>Portal público, portal del personal,<br/>API REST v1, Swagger, PDF y QR"]
        VOL[("Archivos<br/><i>storage/app del contenedor</i><br/>PDF, ZIP e imágenes")]
    end
    subgraph TD[TiDB Cloud · AWS us-east-1]
        DB[("Base de datos<br/><i>TiDB Starter · compatible con MySQL 8</i><br/>expedientes, usuarios, sesiones,<br/>caché y tokens")]
    end

    PUB -- "Usa · HTTPS 443" --> EDGE
    PER -- "Usa · HTTPS 443 · /ingresar" --> EDGE
    CLI -- "JSON · HTTPS 443 · /api/v1" --> EDGE
    EDGE -- "HTTP · puerto PORT<br/>X-Forwarded-Proto" --> APP
    APP -- "PDO MySQL sobre TLS<br/>gateway01...tidbcloud.com:4000" --> DB
    APP -- "Lee y escribe archivos" --> VOL
```

## 4. Diagrama de despliegue

Muestra los nodos físicos o virtuales, qué se ejecuta en cada uno y cómo llega el código desde el repositorio hasta producción.

```mermaid
flowchart LR
    DEV["PC del desarrollador<br/><i>VS Code · Git · PHP 8.4</i>"]

    subgraph GH[GitHub]
        REPO["Repositorio<br/>Yunfer2000/MesaPartes-arquitSoft<br/>rama main"]
        CI["GitHub Actions<br/><i>ci.yml</i><br/>PHPUnit · MySQL · OpenAPI ·<br/>Postman · imagen Docker"]
    end

    subgraph RD[Render · Oregon]
        BUILD["Constructor<br/><i>docker build · sistema/Dockerfile</i>"]
        subgraph NODO1[Web Service mesa-partes-virtual]
            CONT["Contenedor<br/>php:8.4-apache<br/>iniciar → migrate → apache2"]
        end
    end
    subgraph TD[TiDB Cloud · AWS us-east-1]
        MYSQL[("TiDB Starter<br/>compatible con MySQL 8")]
    end

    NAV["Navegador<br/><i>PC o celular</i>"]

    DEV -- "git push" --> REPO
    REPO -- "dispara" --> CI
    REPO -- "webhook al terminar CI" --> BUILD
    BUILD -- "imagen nueva" --> CONT
    CONT -- "4000 · TLS" --> MYSQL
    NAV -- "HTTPS" --> CONT
```

## 5. Diagrama de despliegue local (Docker Compose)

La misma imagen se ejecuta en cualquier PC con Docker, con la base en un segundo contenedor.

```mermaid
flowchart LR
    NAV["Navegador<br/>http://localhost:8080"]
    subgraph PC[PC con Docker Desktop · docker compose]
        APP["mesa-partes-app<br/><i>imagen del Dockerfile</i><br/>puerto 8080"]
        DB[("mesa-partes-db<br/><i>mysql:8.0</i>")]
        V1[("volumen archivos")]
        V2[("volumen datos-mysql")]
    end
    NAV --> APP
    APP -- "db:3306" --> DB
    APP --- V1
    DB --- V2
```

## 6. Flujo de integración entre componentes

Ejemplo del caso de uso **Consultar expediente** desde la API, tal como se ejecuta en producción:

```mermaid
sequenceDiagram
    autonumber
    participant C as Cliente (Postman o navegador)
    participant P as Proxy HTTPS de Render
    participant A as Apache + PHP (contenedor)
    participant L as Laravel (rutas, middleware, servicio)
    participant M as TiDB Cloud (MySQL 8)

    C->>P: POST https://mesa-partes-virtual.onrender.com/api/v1/consultas {numero, numero_documento}
    P->>A: HTTP al puerto PORT con X-Forwarded-Proto: https
    A->>L: public/index.php
    L->>L: TrustProxies, límite de peticiones, validación (FormRequest)
    L->>M: SELECT expediente y movimientos (servicio ConsultaExpediente)
    M-->>L: filas
    L-->>A: 200 JSON (SeguimientoResource)
    A-->>P: respuesta
    P-->>C: 200 JSON por HTTPS
```

## 7. Decisiones de despliegue

| N.° | Decisión | Motivo |
|---|---|---|
| D1 | Imagen Docker con Apache en lugar de `php artisan serve` | Servidor de producción con varios procesos y OPcache |
| D2 | Construcción en dos etapas | La imagen final no lleva Composer ni dependencias de desarrollo |
| D3 | Migraciones al arrancar el contenedor | Cada versión publicada deja la base al día sin pasos manuales |
| D4 | Configuración solo por variables de entorno | El mismo contenedor sirve para Render, Docker Compose y el hosting institucional; no se suben secretos al repositorio |
| D5 | Confiar en el proxy de la plataforma (`TRUSTED_PROXIES`) | Laravel genera enlaces `https://` correctos detrás del proxy |
| D6 | Conexión cifrada a la base (`MYSQL_ATTR_SSL_CA`) | La base está en otro proveedor; los datos viajan por TLS validando el certificado |
| D7 | Portal del personal en `/ingresar` del mismo dominio (`APP_STAFF_DOMAIN` sin definir) | El dominio de Render no tiene subdominio propio; en el hosting institucional se activa el subdominio |
