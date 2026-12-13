# HelpDesk ESPEU — Avance Acumulado (Hasta Parte 04: Frontend, Vistas y Estilos)

Documentación progresiva del proyecto **HelpDesk ESPEU**, cubriendo el backend completo (inicialización, base de datos, API y servicios) más las vistas principales, estilos y scripts base del frontend.

---

## 1. Inicialización Base y Configuración (`01_inicializacion_base`)
- Dependencias (`composer.json`, `.env.example`), configuración (`app.php`, `database.php`), enrutamiento público (`index.php`, `router.php`, `.htaccess`), helpers y middlewares (`AuthMiddleware`, `RoleMiddleware`).

## 2. Base de Datos y Modelos (`02_database_y_modelos`)
- Scripts de MongoDB (`init_indexes.php`, `seed.php`, `export_json.php`), exportaciones JSON y modelos (`BaseModel`, `UsuarioModel`, `ActivoModel`, `TicketModel`).

## 3. API y Servicios Backend (`03_api_y_servicios_backend`)
- Rutas REST (`src/Routes/api.php`), controladores (`Auth`, `Usuario`, `Activo`, `Ticket`, `Dashboard`, `Reporte`) y servicios (`AuthService`, `SlaService`, `QrService`, `AnalyticsService`, `PdfService`).

## 4. Frontend, Vistas y Estilos (`04_frontend_vistas_y_estilos`)
- **Vistas Principales (`public/`)**:
  - `login.php`: Pantalla de inicio de sesión.
  - `dashboard.php`: Panel analítico con tarjetas de resumen y gráficos.
  - `tickets.php`: Gestión, creación, filtrado y seguimiento de tickets.
  - `activos.php`: Inventario y administración de activos TI.
  - `tecnicos.php`: Gestión de técnicos y carga de trabajo.
- **Estilos (`public/assets/css/`)**: `app.css` con diseño responsivo y semáforos SLA sobre Bootstrap 5.
- **JavaScript Base (`public/assets/js/`)**: `api.js` (cliente HTTP `fetch`), `layout.js` (navegación y sesión) y `login.js` (autenticación).
