# Backend - Sistema Web de Control de Rutas y Transporte de Carga

Backend de **LogiTrans Express**, construido con una arquitectura de **microservicios** en **PHP 8, Slim Framework 4, Eloquent ORM, Composer y MySQL**. Cada microservicio tiene su propia base de datos y expone una API REST que responde en JSON. La documentación de cada endpoint está en [ENDPOINTS.md](ENDPOINTS.md).

## Microservicios

Todos los endpoints, excepto el login, exigen el token de sesión en la cabecera `Authorization: Bearer <token>`:

| Microservicio | Responsabilidad | URL Base | Base de Datos |
| :--- | :--- | :--- | :--- |
| `ms-auth` | Login, logout y validación de token | `http://127.0.0.1:8081` | `ms_auth` |
| `ms-conductores` | CRUD, búsqueda y estado de conductores | `http://127.0.0.1:8082` | `ms_conductores` |
| `ms-vehiculos` | CRUD, búsqueda y estado de vehículos | `http://127.0.0.1:8083` | `ms_vehiculos` |
| `ms-rutas` | Rutas y programación de viajes | `http://127.0.0.1:8084` | `ms_rutas` |
| `ms-viajes` | Seguimiento, novedades e historial | `http://127.0.0.1:8085` | `ms_viajes` |

## Estructura del Proyecto

```text
parcial_final/
├── backend/
│   ├── database/                   # Scripts .sql de cada base de datos
│   ├── ms_auth/
│   ├── ms_conductores/
│   ├── ms_vehiculos/
│   ├── ms_rutas/
│   └── ms_viajes/
│       ├── app/
│       │   ├── Base/
│       │   │   ├── cors.php        # Cabeceras CORS
│       │   │   └── database.php    # Conexiones Eloquent
│       │   ├── Controllers/        # Lógica de negocio y validaciones
│       │   ├── Models/             # Modelos Eloquent
│       │   └── Presentation/
│       │       ├── Middleware/     # AuthMiddleware: validación del token
│       │       ├── Repositories/   # Reciben la petición y responden JSON
│       │       └── Routers/        # endpoints.php: definición de rutas
│       ├── public/index.php        # Punto de entrada
│       └── composer.json
├── ENDPOINTS.md                    # Documentación de la API
└── README.md
```

## Ejecución

1. En phpMyAdmin crear las bases `ms_auth`, `ms_conductores`, `ms_vehiculos`, `ms_rutas` y `ms_viajes`, e importar en cada una su `.sql`.
2. En cada microservicio instalar las dependencias (`vendor/` no se sube al repositorio):
   ```bash
   composer install
   ```
3. Levantar cada microservicio en su propia terminal:
   ```bash
   cd backend/ms_auth        && php -S 127.0.0.1:8081 -t public
   cd backend/ms_conductores && php -S 127.0.0.1:8082 -t public
   cd backend/ms_vehiculos   && php -S 127.0.0.1:8083 -t public
   cd backend/ms_rutas       && php -S 127.0.0.1:8084 -t public
   cd backend/ms_viajes      && php -S 127.0.0.1:8085 -t public
   ```

MySQL se conecta con `root` sin contraseña, la configuración por defecto de XAMPP. Si se usa otra, se cambia en `app/Base/database.php`.

Usuarios de prueba: `admin` / `admin123` y `logistica` / `logistica123`.
